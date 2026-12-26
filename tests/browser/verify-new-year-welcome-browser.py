#!/usr/bin/env python3
"""New Year homepage welcome — real-browser regression (opt-in, read-only).

Not part of `./scripts/run-tests.sh`: like the other `tests/browser/verify-*`
scripts it is an explicitly invoked, evidence-producing check. It loads the LOCAL
site only (`CONEXAO_TEST_BASE_URL`, default http://localhost:8080), performs GET
requests and writes screenshots plus one JSON report into the directory you give
it. A production host is refused outright. Nothing is written to WordPress.

What this proves (real Chromium, real click, real keyboard):

  1. a fresh eligible tab session opens the New Year welcome as a real top-layer
     modal, with the approved heading and the event CTA;
  2. clicking **Fechar** closes the dialog, records the existing tab-session key
     `ce_new_year_welcome_dismissed_v1`, and leaves NO welcome promotion behind:
     no `.ce-new-year-welcome__band`, no fallback card, no visible wrapper and no
     layout gap under the homepage hero;
  3. reloading the homepage in the same tab does not reopen the popup and shows
     no promotional card;
  4. navigating away and returning does not display the band or the popup;
  5. a brand-new tab session is eligible again;
  6. the signed private preview auto-opens the same modal, closing it never
     writes the public dismissal key, and a reload shows it again;
  7. the no-JavaScript fallback card remains visible and usable;
  8. desktop/mobile and light/dark render without console errors.

Negative control: the probe is run against a page where a `.ce-new-year-welcome__band`
element is injected and made visible; the same visibility check MUST report it, so
the suite cannot pass vacuously.

Usage:
    python3 tests/browser/verify-new-year-welcome-browser.py --out DIR
"""

from __future__ import annotations

import argparse
import json
import os
import re
import sys
from urllib.parse import urlparse

from playwright.sync_api import sync_playwright

BASE_URL = os.environ.get("CONEXAO_TEST_BASE_URL", "http://localhost:8080").rstrip("/")
PRODUCTION_HOSTS = ("conexaobr.ie", "www.conexaobr.ie", "conexaobr.com", "wordpress.com")
USERNAME = os.environ.get("WP_USERNAME", "test")
PASSWORD = os.environ.get("WP_TEST_USER_PASSWORD", "test")

SESSION_KEY = "ce_new_year_welcome_dismissed_v1"
DIALOG = ".ce-new-year-welcome__dialog"
ROOT = ".ce-new-year-welcome[data-ce-welcome]"
CLOSE = "[data-ce-welcome-close]"
BAND = ".ce-new-year-welcome__band"
FALLBACK = "[data-ce-welcome-fallback]"

PASSED = 0
FAILED = 0


def check(condition: bool, label: str) -> bool:
    """Record one assertion."""
    global PASSED, FAILED
    if condition:
        PASSED += 1
        print(f"  PASS: {label}")
    else:
        FAILED += 1
        print(f"  FAIL: {label}")
    return bool(condition)


def watch(page) -> dict:
    """Collect console errors, page errors and failed requests for one page."""
    observed = {"console": [], "pageerror": [], "requestfailed": []}

    page.on(
        "console",
        lambda message: observed["console"].append(f"{message.type}: {message.text}")
        if message.type in ("error", "warning")
        else None,
    )
    page.on("pageerror", lambda error: observed["pageerror"].append(str(error)))
    page.on("requestfailed", lambda request: observed["requestfailed"].append(request.url))

    return observed


def real_errors(observed: dict) -> dict:
    """Separate this page's own errors from pre-existing missing uploads."""
    return {
        "console": [message for message in observed["console"] if "Failed to load resource" not in message],
        "pageerror": list(observed["pageerror"]),
        "requestfailed": [url for url in observed["requestfailed"] if "/wp-content/uploads/" not in url],
    }


def state(page) -> dict:
    """Read the welcome's live state without touching it."""
    return page.evaluate(
        """() => {
            const dialog = document.querySelector('.ce-new-year-welcome__dialog');
            const root = document.querySelector('.ce-new-year-welcome[data-ce-welcome]');
            const close = document.querySelector('[data-ce-welcome-close]');
            const band = document.querySelector('.ce-new-year-welcome__band');
            const fallback = document.querySelector('[data-ce-welcome-fallback]');
            const trigger = document.querySelector('[data-ce-welcome-preview-open]');
            const hero = document.querySelector('.hero-section');
            const visible = (el) => !!el && !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length);
            const rect = (el) => {
                if (!el) return null;
                const r = el.getBoundingClientRect();
                return { y: Math.round(r.y), bottom: Math.round(r.bottom), h: Math.round(r.height) };
            };
            return {
                present: !!dialog,
                isModal: dialog ? dialog.matches(':modal') : false,
                hasOpen: dialog ? dialog.hasAttribute('open') : false,
                state: document.documentElement.getAttribute('data-ce-welcome-state'),
                preview: root ? root.hasAttribute('data-ce-welcome-preview') : false,
                closeHidden: close ? close.hasAttribute('hidden') : null,
                closeVisible: visible(close),
                bandPresent: !!band,
                bandVisible: visible(band),
                fallbackVisible: visible(fallback),
                triggerVisible: visible(trigger),
                wrapperVisible: visible(root),
                bodyPosition: document.body.style.position,
                key: (() => { try { return sessionStorage.getItem('ce_new_year_welcome_dismissed_v1'); } catch (e) { return 'ERR'; } })(),
                title: (document.querySelector('.ce-new-year-hero__title') || {}).textContent || '',
                ctaHref: document.querySelector('.ce-new-year-hero__cta')
                    ? document.querySelector('.ce-new-year-hero__cta').getAttribute('href')
                    : '',
                hero: rect(hero),
                heroPaddingBottom: hero ? getComputedStyle(hero).paddingBottom : null,
            };
        }"""
    )


def login(page) -> bool:
    """Authenticate through the real wp-login.php form."""
    page.goto(f"{BASE_URL}/wp-login.php", wait_until="domcontentloaded")
    page.fill("#user_login", USERNAME)
    page.fill("#user_pass", PASSWORD)
    page.click("#wp-submit")
    page.wait_for_load_state("domcontentloaded")

    return "wp-login.php" not in page.url


def find_preview_url(page) -> str:
    """Take the signed preview link the engine prints in the event editor."""
    page.goto(
        f"{BASE_URL}/wp-admin/edit.php?post_type=commemorative_event&post_status=all",
        wait_until="domcontentloaded",
    )

    ids = sorted(set(re.findall(r"post=(\d+)&(?:amp;)?action=edit", page.content())))

    for post_id in ids:
        page.goto(f"{BASE_URL}/wp-admin/post.php?post={post_id}&action=edit", wait_until="domcontentloaded")
        match = re.search(
            r"https?://[^\"'<> ]*\?[^\"'<> ]*conexao_preview=new_year[^\"'<> ]*",
            page.content(),
        )

        if match:
            return match.group(0).replace("&#038;", "&").replace("&amp;", "&")

    return ""


def shot(page, out_dir: str, name: str) -> None:
    """Capture a screenshot into the evidence directory."""
    page.screenshot(path=os.path.join(out_dir, name))


def public_flow(browser, out_dir: str) -> dict:
    """The public homepage: open, dismiss, reload, return, fresh session."""
    print("\n== A: public homepage welcome ==")
    result: dict = {}

    context = browser.new_context(viewport={"width": 1440, "height": 900})
    page = context.new_page()
    observed = watch(page)
    page.goto(f"{BASE_URL}/", wait_until="networkidle")

    try:
        page.wait_for_function(
            "() => document.querySelector('.ce-new-year-welcome__dialog')?.matches(':modal')",
            timeout=5000,
        )
        opened = True
    except Exception:  # noqa: BLE001 - a timeout is a failed assertion below
        opened = False

    page.wait_for_timeout(300)
    initial = state(page)
    result["initial"] = initial
    shot(page, out_dir, "desktop-light-before.png")

    check(opened, "public: the welcome opens with no user gesture")
    check(initial["isModal"] is True, "public: the dialog is a real top-layer modal")
    check(initial["state"] == "open", f"public: the open state is claimed ({initial['state']})")
    check(initial["bandPresent"] is False, "public: no post-dismissal band exists in the DOM")
    check(initial["fallbackVisible"] is False, "public: the fallback card is hidden while the modal is open")
    check(initial["closeVisible"] is True, "public: the close control is revealed")
    check("Dois países, um novo começo" in initial["title"], f"public: the approved heading renders ({initial['title'].strip()})")
    check(initial["ctaHref"].endswith("/eventos/"), f"public: the CTA keeps its configured destination ({initial['ctaHref']})")
    check(initial["bodyPosition"] == "fixed", "public: the background scroll is locked while open")

    page.locator(CLOSE).click()
    page.wait_for_timeout(400)
    after = state(page)
    result["after_dismissal"] = after
    shot(page, out_dir, "desktop-light-after.png")

    check(after["isModal"] is False, "dismiss: clicking Fechar closes the modal")
    check(after["hasOpen"] is False, "dismiss: the dialog carries no open attribute")
    check(after["state"] == "dismissed", f"dismiss: the dismissed state is recorded ({after['state']})")
    check(after["key"] == "1", f"dismiss: the existing tab-session key is written ({after['key']})")
    check(after["bandPresent"] is False, "dismiss: no promotional band exists")
    check(after["bandVisible"] is False, "dismiss: no promotional band is visible")
    check(after["fallbackVisible"] is False, "dismiss: no fallback card appears")
    check(after["wrapperVisible"] is False, "dismiss: the welcome wrapper has no layout footprint")
    check(after["bodyPosition"] != "fixed", "dismiss: the scroll lock is released")
    check(
        after["hero"] == initial["hero"] and after["heroPaddingBottom"] == initial["heroPaddingBottom"],
        f"dismiss: the homepage hero geometry is unchanged — no gap ({initial['hero']} / {after['hero']})",
    )

    page.reload(wait_until="networkidle")
    page.wait_for_timeout(400)
    reloaded = state(page)
    result["after_reload"] = reloaded
    shot(page, out_dir, "desktop-light-reload.png")

    check(reloaded["isModal"] is False, "reload: the popup does not reopen in the same tab")
    check(reloaded["state"] == "dismissed", f"reload: the dismissed state persists ({reloaded['state']})")
    check(reloaded["key"] == "1", "reload: the tab-session key persists")
    check(reloaded["bandVisible"] is False, "reload: no promotional band appears")
    check(reloaded["fallbackVisible"] is False, "reload: no fallback card appears")
    check(reloaded["wrapperVisible"] is False, "reload: the wrapper still has no layout footprint")

    page.goto(f"{BASE_URL}/eventos/", wait_until="networkidle")
    page.wait_for_timeout(250)
    page.goto(f"{BASE_URL}/", wait_until="networkidle")
    page.wait_for_timeout(400)
    returned = state(page)
    result["after_return"] = returned

    check(returned["isModal"] is False, "return: navigating away and back does not reopen the popup")
    check(returned["bandVisible"] is False, "return: no promotional band appears")
    check(returned["fallbackVisible"] is False, "return: no fallback card appears")
    check(returned["wrapperVisible"] is False, "return: the wrapper still has no layout footprint")

    errors = real_errors(observed)
    result["errors"] = errors
    check(not errors["console"], "public: no console error or warning")
    check(not errors["pageerror"], "public: no uncaught page error")
    check(not errors["requestfailed"], "public: no failed request")

    context.close()

    # A brand-new tab session is eligible again.
    context = browser.new_context(viewport={"width": 1440, "height": 900})
    page = context.new_page()
    page.goto(f"{BASE_URL}/", wait_until="networkidle")

    try:
        page.wait_for_function(
            "() => document.querySelector('.ce-new-year-welcome__dialog')?.matches(':modal')",
            timeout=5000,
        )
        fresh = True
    except Exception:  # noqa: BLE001
        fresh = False

    result["fresh_session"] = fresh
    check(fresh, "fresh session: a new tab session is eligible again")
    context.close()

    return result


def viewport_flow(browser, out_dir: str) -> dict:
    """Mobile + dark theme: the same dismissal contract."""
    print("\n== B: mobile dark theme ==")
    result: dict = {}

    context = browser.new_context(
        viewport={"width": 390, "height": 844},
        color_scheme="dark",
    )
    page = context.new_page()
    observed = watch(page)
    page.goto(f"{BASE_URL}/", wait_until="networkidle")

    try:
        page.wait_for_function(
            "() => document.querySelector('.ce-new-year-welcome__dialog')?.matches(':modal')",
            timeout=5000,
        )
        opened = True
    except Exception:  # noqa: BLE001
        opened = False

    page.wait_for_timeout(300)
    initial = state(page)
    result["initial"] = initial
    shot(page, out_dir, "mobile-dark-before.png")

    check(opened, "mobile: the welcome opens")
    check(initial["isModal"] is True, "mobile: the dialog is a real top-layer modal")
    check(initial["bandPresent"] is False, "mobile: no post-dismissal band exists")

    page.locator(CLOSE).click()
    page.wait_for_timeout(400)
    after = state(page)
    result["after_dismissal"] = after
    shot(page, out_dir, "mobile-dark-after.png")

    check(after["isModal"] is False, "mobile: clicking Fechar closes the modal")
    check(after["state"] == "dismissed", f"mobile: the dismissed state is recorded ({after['state']})")
    check(after["key"] == "1", "mobile: the tab-session key is written")
    check(after["bandVisible"] is False, "mobile: no promotional band is visible")
    check(after["fallbackVisible"] is False, "mobile: no fallback card appears")
    check(after["wrapperVisible"] is False, "mobile: the wrapper has no layout footprint")
    check(
        after["hero"] == initial["hero"],
        f"mobile: the hero geometry is unchanged — no gap ({initial['hero']} / {after['hero']})",
    )

    page.reload(wait_until="networkidle")
    page.wait_for_timeout(400)
    reloaded = state(page)
    result["after_reload"] = reloaded
    shot(page, out_dir, "mobile-dark-reload.png")

    check(reloaded["isModal"] is False, "mobile reload: the popup does not reopen")
    check(reloaded["bandVisible"] is False, "mobile reload: no promotional band appears")
    check(reloaded["wrapperVisible"] is False, "mobile reload: the wrapper has no layout footprint")

    errors = real_errors(observed)
    result["errors"] = errors
    check(not errors["console"], "mobile: no console error or warning")
    check(not errors["pageerror"], "mobile: no uncaught page error")

    context.close()

    return result


def preview_flow(browser, out_dir: str) -> dict:
    """Signed private preview: auto-open, no public dismissal, reload reopens."""
    print("\n== C: signed private preview ==")
    result: dict = {}

    context = browser.new_context(viewport={"width": 1440, "height": 900})
    page = context.new_page()

    if not login(page):
        check(False, "preview: the local test administrator can log in")
        context.close()
        return result

    preview = find_preview_url(page)

    if not preview:
        check(False, "preview: the event editor prints a signed preview link")
        context.close()
        return result

    check(True, "preview: the event editor prints a signed preview link")

    page.goto(preview, wait_until="networkidle")
    page.wait_for_timeout(500)
    initial = state(page)
    result["initial"] = initial

    check(initial["preview"] is True, "preview: the template marks the view as a private preview")
    check(initial["isModal"] is True, "preview: the preview auto-opens the same modal")
    check(initial["state"] == "preview", f"preview: the preview state is claimed ({initial['state']})")
    check(initial["bandPresent"] is False, "preview: no post-dismissal band exists")
    check(initial["fallbackVisible"] is False, "preview: no fallback card sits in the flow")

    page.keyboard.press("Escape")
    page.wait_for_timeout(400)
    after = state(page)
    result["after_escape"] = after

    check(after["isModal"] is False, "preview: Escape dismisses the modal")
    check(after["state"] == "preview", f"preview: closing returns to the preview state ({after['state']})")
    check(after["key"] is None, "preview: closing NEVER writes the public dismissal key")
    check(after["bandVisible"] is False, "preview: no promotional band appears")
    check(after["fallbackVisible"] is False, "preview: no fallback card appears")

    page.reload(wait_until="networkidle")
    page.wait_for_timeout(500)
    reloaded = state(page)
    result["after_reload"] = reloaded

    check(reloaded["isModal"] is True, "preview reload: the popup auto-opens again")
    check(reloaded["key"] is None, "preview reload: the public dismissal key stays untouched")

    context.close()

    return result


def no_javascript_flow(browser, out_dir: str) -> dict:
    """No JavaScript: the fallback card remains the usable state."""
    print("\n== D: no JavaScript fallback ==")
    result: dict = {}

    context = browser.new_context(viewport={"width": 390, "height": 844}, java_script_enabled=False)
    page = context.new_page()
    page.goto(f"{BASE_URL}/", wait_until="load")
    page.wait_for_timeout(250)

    nojs = {
        "dialog_visible": page.locator(DIALOG).is_visible(),
        "fallback_visible": page.locator(FALLBACK).is_visible(),
        "close_visible": page.locator(CLOSE).is_visible(),
        "band_present": page.locator(BAND).count() > 0,
        "cta_href": page.get_attribute(f"{FALLBACK} .ce-new-year-welcome__fallback-cta", "href"),
        "heading": page.locator(".ce-new-year-welcome__fallback-title").inner_text(),
    }
    result["no_javascript"] = nojs
    shot(page, out_dir, "no-javascript-390x844.png")

    check(nojs["dialog_visible"] is False, "no-js: the dialog stays closed")
    check(nojs["fallback_visible"] is True, "no-js: the compact fallback card is visible")
    check(nojs["close_visible"] is False, "no-js: no dead close control is offered")
    check(nojs["band_present"] is False, "no-js: no promotional band exists")
    check("Dois países, um novo começo" in nojs["heading"], f"no-js: the fallback heading is real server text ({nojs['heading']})")
    check(nojs["cta_href"].endswith("/eventos/"), f"no-js: the fallback CTA keeps its destination ({nojs['cta_href']})")

    context.close()

    return result


def negative_control(browser) -> dict:
    """Prove the band probe can fail: inject a visible band and re-measure."""
    print("\n== E: negative control ==")
    result: dict = {}

    context = browser.new_context(viewport={"width": 1440, "height": 900})
    page = context.new_page()
    page.goto(f"{BASE_URL}/", wait_until="networkidle")
    page.wait_for_timeout(300)

    page.evaluate(
        """() => {
            const band = document.createElement('div');
            band.className = 'ce-new-year-welcome__band';
            band.textContent = 'injected band';
            document.body.appendChild(band);
        }"""
    )
    page.wait_for_timeout(100)
    injected = state(page)
    result["injected"] = injected

    check(injected["bandPresent"] is True, "negative control: the probe sees an injected band")
    check(injected["bandVisible"] is True, "negative control: the probe reports the injected band as visible")

    context.close()

    return result


def main() -> int:
    """Run every phase and write screenshots + one JSON report."""
    parser = argparse.ArgumentParser(description="New Year homepage welcome browser verification.")
    parser.add_argument(
        "--out",
        default=os.path.join("docs", "evidence", "2026-12-26-new-year-welcome-dismissal"),
    )
    args = parser.parse_args()

    host = (urlparse(BASE_URL).hostname or "").lower()

    if any(marker in host for marker in PRODUCTION_HOSTS):
        print("REFUSED: this verifier never runs against production.")
        return 2

    out_dir = os.path.abspath(args.out)
    os.makedirs(out_dir, exist_ok=True)

    print(f"base url: {BASE_URL}")
    print(f"evidence: {out_dir}")

    report: dict = {"base_url": BASE_URL, "phases": {}}

    with sync_playwright() as playwright:
        browser = playwright.chromium.launch()
        report["browser"] = f"chromium {browser.version}"
        print(f"browser: {report['browser']}")

        report["phases"]["public"] = public_flow(browser, out_dir)
        report["phases"]["mobile_dark"] = viewport_flow(browser, out_dir)
        report["phases"]["preview"] = preview_flow(browser, out_dir)
        report["phases"]["no_javascript"] = no_javascript_flow(browser, out_dir)
        report["phases"]["negative_control"] = negative_control(browser)

        browser.close()

    report["passed"] = PASSED
    report["failed"] = FAILED
    report["status"] = "pass" if FAILED == 0 else "fail"

    with open(os.path.join(out_dir, "browser-verification.json"), "w", encoding="utf-8") as handle:
        json.dump(report, handle, indent=2, ensure_ascii=False)

    print(f"\n{PASSED} passed, {FAILED} failed")
    print(f"{report['status'].upper()}: {FAILED} failure(s)")

    return 0 if FAILED == 0 else 1


if __name__ == "__main__":
    sys.exit(main())
