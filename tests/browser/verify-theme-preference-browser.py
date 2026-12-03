#!/usr/bin/env python3
"""Browser acceptance: three-state theme preference (system / light / dark).

The theme control is the site's only `.theme-toggle`, and it lives in the footer
next to a `Usar tema do sistema` reset. This script verifies the contract end to
end in a real browser (Chromium via Playwright), on the local stack only:

  1. new visitor + OS light        -> light, preference=system, nothing stored;
  2. new visitor + OS dark         -> dark,  preference=system, nothing stored,
                                      and the body actually paints dark;
  3. manual light -> dark          -> stores "dark", dark theme, "Escuro" shown;
  4. manual dark -> light          -> stores "light", light theme, "Claro" shown;
  5. "Usar tema do sistema"        -> clears the key, follows the OS again;
  6. live OS change                -> applied only while no manual choice exists
                                      (manual wins), in both directions;
  7. manual preference after reload-> still applied on the first frame;
  8. manual preference across pages-> still applied after navigation;
  9. footer control at 1440/768/375-> one toggle, >=40px target, keyboard focus
                                      ring, both themes reachable;
 10. both themes on an archive route;
 11. a legacy stored 'system'     -> migrated to "no preference", follows the
                                       OS, key removed;
 12. a stored manual choice       -> wins over the OS, never overwritten;

 negative control                  -> an invalid stored value falls back to
                                      system (never to an unstyled page).

"Exactly one `.theme-toggle`, none in the header" is asserted on every page, so
a duplicate (or a leftover header copy) fails the run.

Nothing outside the local stack is touched: the script refuses to run against a
production host, writes no content and reads no credentials.

Run from the repository root (the local stack must be up):

  python3 tests/browser/verify-theme-preference-browser.py --base-url http://localhost:8080

`--screenshots DIR` additionally captures the routes/viewports it checked.
"""

from __future__ import annotations

import argparse
import json
import os
import sys

from urllib.parse import urlparse

from playwright.sync_api import sync_playwright

PRODUCTION_HOSTS = ("conexaobr.ie", "conexaobr.com", "wpcom", "wordpress.com")

PASSED = 0
FAILED = 0

VIEWPORTS = (
    (1440, 900, "desktop"),
    (768, 1000, "tablet"),
    (375, 800, "mobile"),
)


def check(name, ok, detail=""):
    """Record one PASS/FAIL line."""
    global PASSED, FAILED
    if ok:
        PASSED += 1
        print("[PASS] " + name + ((" — " + detail) if detail else ""))
    else:
        FAILED += 1
        print("[FAIL] " + name + ((" — " + detail) if detail else ""))


def state(page):
    """The theme contract as the page exposes it to CSS, JS and AT."""
    return page.evaluate(
        """() => ({
            theme: document.documentElement.getAttribute('data-theme'),
            preference: document.documentElement.getAttribute('data-theme-preference'),
            stored: (() => { try { return localStorage.getItem('conexao-theme'); } catch (e) { return 'ERR'; } })(),
            colorScheme: document.documentElement.style.colorScheme,
            visibleState: [...document.querySelectorAll('.footer-theme-state-value')]
                .filter(el => el.offsetParent !== null).map(el => el.textContent.trim()),
            toggles: document.querySelectorAll('.theme-toggle').length,
            headerToggles: document.querySelectorAll('.main-header .theme-toggle').length,
            pressed: document.querySelector('.theme-toggle')
                ? document.querySelector('.theme-toggle').getAttribute('aria-pressed') : null,
            resetPressed: document.querySelector('[data-theme-reset]')
                ? document.querySelector('[data-theme-reset]').getAttribute('aria-pressed') : null
        })"""
    )


def body_bg(page):
    """The painted body colour (proves the tokens, not just the attribute)."""
    return page.evaluate("() => getComputedStyle(document.body).backgroundColor")


def assert_single_toggle(page, label):
    """One toggle in the DOM, and never in the header."""
    st = state(page)
    check(
        label + ": exactly one .theme-toggle, none in the header",
        st["toggles"] == 1 and st["headerToggles"] == 0,
        "toggles=%s header=%s" % (st["toggles"], st["headerToggles"]),
    )


def shot(page, directory, name):
    """Capture a screenshot when --screenshots was given."""
    if not directory:
        return
    os.makedirs(directory, exist_ok=True)
    page.screenshot(path=os.path.join(directory, name))


def run(base_url, screenshots=None):
    """Execute the scenario matrix against a running local site."""
    home = base_url.rstrip("/") + "/"

    with sync_playwright() as pw:
        browser = pw.chromium.launch()

        # --- 1. New visitor, OS light ------------------------------------
        ctx = browser.new_context(color_scheme="light", viewport={"width": 1440, "height": 900})
        page = ctx.new_page()
        page.goto(home, wait_until="load")
        st = state(page)
        check(
            "1. new visitor + OS light -> light, system, nothing stored",
            st["theme"] == "light" and st["preference"] == "system" and st["stored"] is None,
            json.dumps(st),
        )
        check(
            "1b. indicator shows Sistema and the reset is marked pressed",
            st["visibleState"] == ["Sistema"] and st["resetPressed"] == "true",
            json.dumps(st["visibleState"]),
        )
        assert_single_toggle(page, "1c. home")
        light_bg = body_bg(page)
        shot(page, screenshots, "01-os-light-1440.png")
        ctx.close()

        # --- 2. New visitor, OS dark -------------------------------------
        ctx = browser.new_context(color_scheme="dark", viewport={"width": 1440, "height": 900})
        page = ctx.new_page()
        page.goto(home, wait_until="load")
        st = state(page)
        check(
            "2. new visitor + OS dark -> dark, system, nothing stored",
            st["theme"] == "dark" and st["preference"] == "system" and st["stored"] is None,
            json.dumps(st),
        )
        dark_bg = body_bg(page)
        check("2b. the dark theme really paints a dark body", dark_bg != light_bg, "light=%s dark=%s" % (light_bg, dark_bg))
        shot(page, screenshots, "02-os-dark-1440.png")
        ctx.close()

        # Scenario 3 starts from a LIGHT OS context so the first click is
        # light -> dark (scenario 2's context was OS dark).
        ctx = browser.new_context(color_scheme="light", viewport={"width": 1440, "height": 900})
        page = ctx.new_page()
        page.goto(home, wait_until="load")

        # --- 3. Manual light -> dark -------------------------------------
        page.locator(".theme-toggle").scroll_into_view_if_needed()
        page.locator(".theme-toggle").click()
        st = state(page)
        check(
            "3. manual light -> dark stores 'dark' and shows Escuro",
            st["theme"] == "dark"
            and st["preference"] == "dark"
            and st["stored"] == "dark"
            and st["visibleState"] == ["Escuro"]
            and st["pressed"] == "true",
            json.dumps(st),
        )

        # --- 7. Persist across a reload ----------------------------------
        page.reload(wait_until="load")
        st = state(page)
        check(
            "7. manual preference survives a reload",
            st["theme"] == "dark" and st["preference"] == "dark" and st["stored"] == "dark",
            json.dumps(st),
        )

        # --- 8. Persist across navigation --------------------------------
        page.goto(base_url.rstrip("/") + "/blog/", wait_until="load")
        st = state(page)
        check(
            "8. manual preference survives navigation to another page",
            st["theme"] == "dark" and st["preference"] == "dark",
            json.dumps(st),
        )
        assert_single_toggle(page, "8b. blog")

        # --- 6a. An OS change must not override a manual choice -----------
        page.emulate_media(color_scheme="light")
        page.wait_for_timeout(150)
        st = state(page)
        check("6a. an OS change does not override a manual choice", st["theme"] == "dark", json.dumps(st))


        # --- 5. Back to system -------------------------------------------
        page.locator("[data-theme-reset]").click()
        page.wait_for_timeout(100)
        st = state(page)
        check(
            "5. 'Usar tema do sistema' clears the key and follows the OS again",
            st["stored"] is None
            and st["preference"] == "system"
            and st["theme"] == "light"
            and st["visibleState"] == ["Sistema"],
            json.dumps(st),
        )

        # --- 6b/6c. Live OS changes while in system mode -------------------
        page.emulate_media(color_scheme="dark")
        page.wait_for_timeout(250)
        st = state(page)
        check("6b. a live OS change to dark applies immediately (system mode)", st["theme"] == "dark", json.dumps(st))
        page.emulate_media(color_scheme="light")
        page.wait_for_timeout(250)
        st = state(page)
        check("6c. a live OS change back to light applies immediately", st["theme"] == "light", json.dumps(st))

        # --- 4. Manual in both directions ---------------------------------
        page.locator(".theme-toggle").click()
        st = state(page)
        check("4. manual light -> dark stores 'dark'", st["theme"] == "dark" and st["stored"] == "dark", json.dumps(st))
        page.locator(".theme-toggle").click()
        st = state(page)
        check(
            "4b. manual dark -> light stores 'light' and shows Claro",
            st["theme"] == "light" and st["stored"] == "light" and st["visibleState"] == ["Claro"],
            json.dumps(st),
        )

        # --- 10. Both themes on an archive route --------------------------
        page.goto(base_url.rstrip("/") + "/eventos/", wait_until="load")
        page.locator("[data-theme-reset]").click()
        page.wait_for_timeout(100)
        assert_single_toggle(page, "10. eventos")
        shot(page, screenshots, "10-eventos-light-1440.png")
        page.emulate_media(color_scheme="dark")
        page.wait_for_timeout(250)
        shot(page, screenshots, "10-eventos-dark-1440.png")
        check(
            "10b. the archive route follows both themes",
            state(page)["theme"] == "dark" and body_bg(page) != light_bg,
        )
        ctx.close()

        # --- 9. The footer control at desktop / tablet / mobile -----------
        for width, height, label in VIEWPORTS:
            ctx = browser.new_context(color_scheme="light", viewport={"width": width, "height": height})
            page = ctx.new_page()
            page.goto(home, wait_until="load")
            page.locator(".footer-theme").scroll_into_view_if_needed()
            group = page.locator(".footer-theme").bounding_box()
            toggle = page.locator(".theme-toggle").bounding_box()
            in_view = page.evaluate(
                """() => {
                    const r = document.querySelector('.theme-toggle').getBoundingClientRect();
                    return r.left >= 0 && r.right <= innerWidth && r.width >= 40 && r.height >= 40;
                }"""
            )
            page.locator(".theme-toggle").focus()
            outline = page.evaluate(
                "() => getComputedStyle(document.querySelector('.theme-toggle')).outlineStyle + ' ' + "
                "getComputedStyle(document.querySelector('.theme-toggle')).outlineWidth"
            )
            shot(page, screenshots, "09-footer-%s-%s.png" % (label, width))
            page.locator(".theme-toggle").click()
            dark = state(page)["theme"] == "dark"
            page.locator("[data-theme-reset]").click()
            light = state(page)["theme"] == "light"
            check(
                "9. footer control usable at %spx (%s)" % (width, label),
                bool(group)
                and in_view
                and toggle["width"] >= 40
                and toggle["height"] >= 40
                and dark
                and light
                and "solid 3px" in outline,
                "group=%s toggle=%s focus=%s" % (group, toggle, outline),
            )
            ctx.close()

        # --- No flash: the attribute is right before DOMContentLoaded -----
        ctx = browser.new_context(color_scheme="dark")
        page = ctx.new_page()
        page.add_init_script(
            """
            window.__firstTheme = null;
            document.addEventListener('readystatechange', function () {
                if (window.__firstTheme === null) {
                    window.__firstTheme = document.documentElement.getAttribute('data-theme');
                }
            }, true);
            """
        )
        page.goto(home, wait_until="domcontentloaded")
        first = page.evaluate("() => window.__firstTheme")
        check("6f. data-theme is already correct at the first readystatechange", first == "dark", str(first))
        ctx.close()


        # --- Negative control: an invalid stored value must not break -----
        # A tampered value must fall back to SYSTEM, not be written into
        # data-theme (which would match no CSS and could show an unstyled page).
        ctx = browser.new_context(color_scheme="dark")
        page = ctx.new_page()
        page.add_init_script("try { localStorage.setItem('conexao-theme', 'purple'); } catch (e) {}")
        page.goto(home, wait_until="load")
        st = state(page)
        check(
            "negative control: an invalid stored value falls back to system",
            st["theme"] == "dark" and st["preference"] == "system",
            json.dumps(st),
        )
        check(
            "negative control 2: the invalid value is migrated away (key removed)",
            st["stored"] is None,
            json.dumps(st),
        )
        ctx.close()

        # --- 11. Legacy explicit 'system' migrates to "no preference" ------
        # An older build could persist the word "system". It must not survive as
        # an override: the key is removed and the OS preference is followed.
        for os_scheme, expected in (("dark", "dark"), ("light", "light")):
            ctx = browser.new_context(color_scheme=os_scheme)
            page = ctx.new_page()
            page.add_init_script("try { localStorage.setItem('conexao-theme', 'system'); } catch (e) {}")
            page.goto(home, wait_until="load")
            st = state(page)
            check(
                "11. legacy stored 'system' + OS %s -> follows the OS (%s), key removed"
                % (os_scheme, expected),
                st["theme"] == expected
                and st["preference"] == "system"
                and st["stored"] is None
                and st["visibleState"] == ["Sistema"],
                json.dumps(st),
            )
            ctx.close()

        # --- 12. A manual choice is never converted to system on load ------
        ctx = browser.new_context(color_scheme="light")
        page = ctx.new_page()
        page.add_init_script("try { localStorage.setItem('conexao-theme', 'dark'); } catch (e) {}")
        page.goto(home, wait_until="load")
        st = state(page)
        check(
            "12. a stored manual 'dark' wins over OS light and is not overwritten",
            st["theme"] == "dark"
            and st["preference"] == "dark"
            and st["stored"] == "dark"
            and st["visibleState"] == ["Escuro"],
            json.dumps(st),
        )
        ctx.close()

        browser.close()


def main(argv=None):
    """Parse arguments, refuse production, run the matrix."""
    parser = argparse.ArgumentParser(description="Three-state theme preference browser acceptance (local only).")
    parser.add_argument(
        "--base-url",
        default=os.environ.get("CONEXAO_SITE_URL", "http://localhost:8080"),
        help="Local base URL (default: $CONEXAO_SITE_URL or http://localhost:8080).",
    )
    parser.add_argument(
        "--screenshots",
        default="",
        help="Optional directory for the captured screenshots (nothing is written by default).",
    )
    args = parser.parse_args(argv)

    host = (urlparse(args.base_url).hostname or "").lower()
    if any(marker in host for marker in PRODUCTION_HOSTS):
        print("REFUSED: %s looks like a production host; this verifier is local-only." % args.base_url)
        return 2

    print("theme preference browser acceptance")
    print("  base url: %s" % args.base_url)
    print("  screenshots: %s" % (args.screenshots or "(not captured)"))
    print("")

    run(args.base_url, args.screenshots or None)

    print("")
    print("%d passed, %d failed" % (PASSED, FAILED))
    return 0 if FAILED == 0 else 1


if __name__ == "__main__":
    sys.exit(main())

