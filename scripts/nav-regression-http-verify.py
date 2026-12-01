#!/usr/bin/env python3
"""
Header/primary-navigation regression — HTTP verification.

Rendered-level companion to
wp-content/themes/conexao-br-irlanda/tests/test-nav-menu-regression.php
(logic level) for the regression documented in
CONEXAO_BR_HEADER_NAVIGATION_REGRESSION_REPORT.md.

Checks, per language and per viewport-relevant markup block:

  PT homepage / content page
    - primary nav renders the curated WordPress menu ("Menu Principal") with
      menu-item classes, in the canonical nine-item order
    - NO wp_page_menu page-list fallback (no bare `page_item` <li> in the nav)
  EN homepage / content pages
    - primary nav renders the English menu ("Main Menu") with the canonical
      EN nine-item labels and EN-language destinations
    - no page-list fallback either (safe empty fallback is reserved for
      genuinely unassigned locations, never a substitute for a valid menu)
    - language switcher still exposes PT (link to /) and EN (current)
  Header actions (PT + EN)
    - theme toggle, desktop + mobile search, hamburger toggle, full and
      compact "Anuncie Aqui" CTAs, language switcher

Usage:
  python3 scripts/nav-regression-http-verify.py [BASE_URL]

  BASE_URL defaults to http://localhost:8080

Read-only: performs GET requests only.
"""

import re
import sys
import urllib.request
from html import unescape

BASE = sys.argv[1] if len(sys.argv) > 1 else "http://localhost:8080"

passed = 0
failed = 0


def fetch(path: str) -> str:
    with urllib.request.urlopen(BASE + path, timeout=15) as resp:
        return resp.read().decode("utf-8", errors="replace")


def fetch_final(url: str):
    """GET url, following redirects; return (final_url, body)."""
    with urllib.request.urlopen(url, timeout=15) as resp:
        return resp.geturl(), resp.read().decode("utf-8", "replace")


def check(label: str, ok: bool, detail: str = "") -> None:
    global passed, failed
    if ok:
        passed += 1
        print(f"  PASS  {label}")
    else:
        failed += 1
        print(f"  FAIL  {label}" + (f" — {detail}" if detail else ""))


def block(html: str, start: str, end: str) -> str:
    i = html.find(start)
    if i < 0:
        return ""
    j = html.find(end, i)
    return html[i : j + len(end)] if j >= 0 else html[i : i + 8000]


NAV_START = '<nav id="site-navigation"'
NAV_END = "</nav>"
MOBILE_NAV_START = '<nav class="mobile-menu-nav"'
MOBILE_NAV_END = "</nav>"

# wp_page_menu emits <li class="page_item page-item-N"> with NO menu-item
# class on the li. WordPress core *also* appends page_item classes to real
# post-type menu items, so the fallback signature is specifically a page_item
# li that lacks menu-item — matched here as a bare `class="page_item` start.
PAGE_LIST_LI = re.compile(r'<li class="page_item[^"]*"\s')

CANONICAL = [
    "Início",
    "Apoiadores",
    "Guias",
    "Eventos",
    "Cursos",
    "Lazer e turismo",
    "Empregos",
    "Blog",
    "Contato",
]

CANONICAL_EN = [
    "Home",
    "Sponsors",
    "Guides",
    "Events",
    "Courses",
    "Leisure & Tourism",
    "Jobs",
    "Blog",
    "Contact",
]


def nav_labels(nav_html: str) -> list:
    anchors = re.findall(r'<a href="[^"]*"[^>]*>([^<]+)</a>', nav_html)
    return [unescape(a.strip()) for a in anchors]


print(f"=== Header/nav regression HTTP verification — {BASE} ===\n")

# --- PT homepage -------------------------------------------------------
html = fetch("/")
nav = block(html, NAV_START, NAV_END)
print("[PT homepage /]")
check("PT home: primary nav renders a wp_nav_menu list", 'id="primary-menu"' in nav)
check("PT home: nav uses menu-item classes", "menu-item " in nav)
check("PT home: no wp_page_menu page-list fallback in nav", not PAGE_LIST_LI.search(nav))
labels = nav_labels(nav)
check(
    "PT home: canonical nine-item curated order",
    labels == CANONICAL,
    f"got {labels}",
)
check("PT home: Início is marked current (aria-current)", bool(re.search(r'<a href="[^"]*"[^>]*aria-current="page"[^>]* class="nav-link">Início</a>', nav)))
check("PT home: language switcher shows PT current + EN link", 'is-current" aria-current="true" lang="pt-BR">PT<' in html and 'hreflang="en"' in html)
check("PT home: mobile drawer nav renders the curated menu", all(t in block(html, MOBILE_NAV_START, MOBILE_NAV_END) for t in CANONICAL))

# --- EN homepage -------------------------------------------------------
html = fetch("/en/")
nav = block(html, NAV_START, NAV_END)
print("\n[EN homepage /en/]")
check("EN home: /en/ renders", bool(html))
check("EN home: primary nav renders a wp_nav_menu list", 'id="primary-menu"' in nav)
check("EN home: nav uses menu-item classes", "menu-item " in nav)
check("EN home: no wp_page_menu page-list fallback in nav", not PAGE_LIST_LI.search(nav))
labels = nav_labels(nav)
check(
    "EN home: canonical nine-item EN order",
    labels == CANONICAL_EN,
    f"got {labels}",
)
check("EN home: Home is marked current (aria-current)", bool(re.search(r'<a href="[^"]*"[^>]*aria-current="page"[^>]* class="nav-link">Home</a>', nav)))
# Every EN navigation destination must stay in the /en/ URL space. Blog is an
# approved B2 destination (/en/blog/ renders the PT posts under the EN URL), so
# it no longer leaves /en/. Jobs has a real linked EN translation (/en/jobs/).
B1_ALLOWED_PT = ()
en_urls = re.findall(r'<a href="([^"]*)"', nav)
check(
    "EN home: no EN nav destination leaves /en/",
    all(
        u.startswith(BASE)
        and (
            u[len(BASE) :].rstrip("/") in ("/en", "")
            or u[len(BASE) :].startswith("/en/")
            or u[len(BASE) :].rstrip("/") in B1_ALLOWED_PT
        )
        for u in en_urls
    ),
    f"got {en_urls}",
)
jobs_hrefs = [u for u in en_urls if "jobs" in u.lower() or "empregos" in u.lower()]
check("EN home: Jobs nav item points at an /en/ destination", bool(jobs_hrefs) and all(u.startswith(BASE + "/en/") for u in jobs_hrefs), f"got {jobs_hrefs}")
check("EN home: Jobs nav item is NOT the PT /empregos/", all(u.rstrip("/") != BASE + "/empregos" for u in jobs_hrefs), f"got {jobs_hrefs}")
check("EN home: language switcher shows EN current + PT link", 'is-current" aria-current="true" lang="en">EN<' in html and 'hreflang="pt-BR"' in html)
check("EN home: mobile drawer nav renders the EN menu", all(t in unescape(block(html, MOBILE_NAV_START, MOBILE_NAV_END)) for t in CANONICAL_EN))

# --- EN nav destination end-to-end language context (follow every link) ----
print("\n[EN nav destination language context - followed links]")
en_pairs = [(unescape(t.strip()), u) for u, t in re.findall(r'<a href="([^"]*)"[^>]*>([^<]+)</a>', nav)]
for title, href in en_pairs:
    if not href.startswith(BASE):
        continue
    try:
        final, body = fetch_final(href)
    except Exception as exc:  # noqa: BLE001
        check(f"EN nav '{title}': request succeeds", False, str(exc))
        continue
    lang_match = re.search(r'<html[^>]*\blang="([^"]*)"', body)
    lang = lang_match.group(1) if lang_match else "?"
    in_en = final.startswith(BASE + "/en/") or final.rstrip("/") == BASE + "/en"
    check(f"EN nav '{title}': final URL stays in /en/", in_en, f"final={final}")
    check(f"EN nav '{title}': resulting document language is EN", lang.lower().startswith("en"), f"lang={lang} final={final}")
    if title == "Jobs":
        check("EN nav 'Jobs': does NOT land on the Portuguese /empregos/", final.rstrip("/") != BASE + "/empregos", f"final={final}")

# --- PT content page ---------------------------------------------------
html = fetch("/contato/")
nav = block(html, NAV_START, NAV_END)
print("\n[PT content page /contato/]")
check("PT content page: curated nav present", "menu-item " in nav and not PAGE_LIST_LI.search(nav))

# --- EN content page ---------------------------------------------------
html = fetch("/en/contact/")
nav = block(html, NAV_START, NAV_END)
print("\n[EN content page /en/contact/]")
check("EN content page: /en/ single renders", bool(html))
check("EN content page: curated EN nav present", "menu-item " in nav and not PAGE_LIST_LI.search(nav))
check("EN content page: EN labels render", all(t in unescape(nav) for t in CANONICAL_EN))
check("EN content page: language switcher shows EN current + PT link", 'is-current" aria-current="true" lang="en">EN<' in html and 'hreflang="pt-BR"' in html)

html = fetch("/en/about-us/")
nav = block(html, NAV_START, NAV_END)
print("\n[EN content page /en/about-us/]")
check("EN content page: /en/about-us/ renders", bool(html))
check("EN content page: no page-list fallback", not PAGE_LIST_LI.search(nav))
check("EN content page: curated EN nav present", "menu-item " in nav)

# --- Header actions (both languages) -----------------------------------
print("\n[Header actions]")
for path in ("/", "/en/"):
    html = fetch(path)
    tag = "PT" if path == "/" else "EN"
    footer_at = html.find('id="colophon"')
    toggle_at = html.find('class="theme-toggle"')
    checks = {
        "logo": 'class="logo"' in html,
        # One toggle, and it is in the footer: the control moved out of the
        # header in the three-state theme change (test-theme-preference.php).
        "exactly one theme toggle": html.count('class="theme-toggle"') == 1,
        "theme toggle inside the footer": footer_at > 0 and toggle_at > footer_at,
        "no theme toggle in the header": 'class="header-actions"' in html
        and html.find('class="theme-toggle"') > html.find('class="header-actions"'),
        "footer system reset": 'class="footer-theme-reset"' in html,
        "desktop search": "header-search-field" in html,
        "mobile search": "mobile-search-field" in html,
        "hamburger toggle": "mobile-menu-toggle" in html,
        "full Anuncie Aqui CTA": 'class="header-cta"' in html,
        "compact Anuncie Aqui CTA": 'class="header-cta-compact"' in html,
        "drawer Anuncie Aqui CTA": 'class="mobile-menu-cta"' in html,
        "language switcher": "language-switcher" in html,
    }
    for name, ok in checks.items():
        check(f"{tag} {path}: {name} present", ok)

print(f"\n{passed} passed, {failed} failed.\n")
sys.exit(0 if failed == 0 else 1)
