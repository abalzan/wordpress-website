#!/usr/bin/env python3
"""verify-filters-pagination.py — real-browser filter + pagination proof.

## Why

The grid-column change is CSS-only, so the risk it introduces is *layout*
regression, not behaviour. This script proves the behaviour around the grid is
untouched, on the LOCAL site only (`CONEXAO_TEST_BASE_URL`, default
``http://localhost:8080``; a production host is refused):

  1. the results count line renders and the directory renders one card grid;
  2. clicking a real "Tipo de oportunidade" filter link navigates to a real
     filtered URL, keeps the grid populated, and keeps the desktop three-column
     contract;
  3. the active-filter chip still removes that one dimension;
  4. server-side pagination still renders a `?pagina=2` link, page 2 returns
     different cards, and pagination URLs preserve an active filter
     (`?tipo=…&pagina=2`);
  5. the same holds on the English page (`/en/empregos/`).

Usage (writes a JSON record):

    python3 docs/evidence/2026-12-02-empregos-opportunities-grid/verify-filters-pagination.py \
        --out docs/evidence/2026-12-02-empregos-opportunities-grid/05-filters-pagination.json

Exit codes: 0 every check passed, 1 a check failed, 2 environment unavailable.
"""

from __future__ import annotations

import argparse
import json
import os
import sys
import urllib.error
import urllib.parse
import urllib.request

BASE_URL = os.environ.get("CONEXAO_TEST_BASE_URL", "http://localhost:8080").rstrip("/")
ROUTES = ["/empregos/", "/en/empregos/"]
VIEWPORT = {"width": 1440, "height": 1000}

CARD_SELECTOR = ".empregos-opportunities-grid > article"

STATE_JS = """
(sel) => {
  const grid = document.querySelector('.empregos-opportunities-grid');
  const cards = Array.from(document.querySelectorAll(sel));
  const count = document.querySelector('.agency-filters-count');
  const pagination = Array.from(document.querySelectorAll('.conexao-pagination a'));
  return {
    url: location.pathname + location.search,
    cards: cards.length,
    firstCardId: cards.length ? cards[0].id : null,
    countText: count ? count.textContent.trim().replace(/\\s+/g, ' ') : null,
    columns: grid ? getComputedStyle(grid).gridTemplateColumns.split(' ').length : 0,
    chips: document.querySelectorAll('.agency-filters-chip').length,
    pageLinks: pagination.map((a) => a.getAttribute('href')).filter(Boolean)
  };
}
"""


def local_only() -> None:
    host = urllib.parse.urlparse(BASE_URL).hostname or ""
    if host not in ("localhost", "127.0.0.1", "::1"):
        print(f"REFUSED: {BASE_URL} is not a local base URL", file=sys.stderr)
        raise SystemExit(2)


def reachable() -> bool:
    try:
        with urllib.request.urlopen(BASE_URL + "/empregos/", timeout=10) as response:
            return response.status == 200
    except (urllib.error.URLError, OSError):
        return False


def run_route(page, path, checks):
    page.goto(BASE_URL + path, wait_until="networkidle")
    base = page.evaluate(STATE_JS, CARD_SELECTOR)
    checks.append(
        {
            "check": f"{path}: base render",
            "pass": base["cards"] > 0 and base["columns"] == 3 and bool(base["countText"]),
            "observed": base,
        }
    )

    # 2. Click the first real "Tipo de oportunidade" option (never "Todas").
    page.click(".agency-filters-dropdown [data-dropdown-trigger]")
    page.click('.agency-filters-dropdown-panel a.agency-filters-dropdown-link[href*="?tipo="]')
    page.wait_for_load_state("networkidle")
    filtered = page.evaluate(STATE_JS, CARD_SELECTOR)
    checks.append(
        {
            "check": f"{path}: tipo filter navigates to a working filtered grid",
            "pass": "tipo=" in filtered["url"]
            and filtered["cards"] > 0
            and filtered["columns"] == 3
            and filtered["chips"] >= 1,
            "observed": filtered,
        }
    )

    # 3. The active-filter chip removes exactly that dimension.
    page.click(".agency-filters-chip")
    page.wait_for_load_state("networkidle")
    cleared = page.evaluate(STATE_JS, CARD_SELECTOR)
    checks.append(
        {
            "check": f"{path}: active-filter chip removes the filter",
            "pass": "tipo=" not in cleared["url"] and cleared["cards"] > 0 and cleared["chips"] == 0,
            "observed": cleared,
        }
    )

    # 4. Server-side pagination: page 2 renders different cards and keeps filters.
    page.goto(BASE_URL + path, wait_until="networkidle")
    page1 = page.evaluate(STATE_JS, CARD_SELECTOR)
    next_links = [href for href in page1["pageLinks"] if "pagina=2" in href]
    if not next_links:
        checks.append(
            {
                "check": f"{path}: pagination renders a page-2 link",
                "pass": False,
                "observed": {"pageLinks": page1["pageLinks"]},
            }
        )
        return
    page.goto(next_links[0], wait_until="networkidle")
    page2 = page.evaluate(STATE_JS, CARD_SELECTOR)
    checks.append(
        {
            "check": f"{path}: page 2 returns different cards",
            "pass": page2["cards"] > 0
            and page2["columns"] == 3
            and page2["firstCardId"] != page1["firstCardId"],
            "observed": {"page1First": page1["firstCardId"], "page2First": page2["firstCardId"], "page2Cards": page2["cards"]},
        }
    )

    page.click(".agency-filters-dropdown [data-dropdown-trigger]")
    page.click('.agency-filters-dropdown-panel a.agency-filters-dropdown-link[href*="?tipo="]')
    page.wait_for_load_state("networkidle")
    filtered_links = [
        href
        for href in page.evaluate(STATE_JS, CARD_SELECTOR)["pageLinks"]
        if "pagina=2" in href
    ]
    if not filtered_links:
        checks.append(
            {
                "check": f"{path}: filtered pagination keeps ?tipo= in the page-2 URL",
                "pass": False,
                "observed": {"filteredPageLinks": []},
            }
        )
        return
    page.goto(filtered_links[0], wait_until="networkidle")
    filtered_page2 = page.evaluate(STATE_JS, CARD_SELECTOR)
    checks.append(
        {
            "check": f"{path}: filtered pagination keeps ?tipo= in the page-2 URL",
            "pass": "tipo=" in filtered_page2["url"]
            and "pagina=2" in filtered_page2["url"]
            and filtered_page2["cards"] > 0
            and filtered_page2["columns"] == 3,
            "observed": {"url": filtered_page2["url"], "cards": filtered_page2["cards"]},
        }
    )


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--out", required=True, help="output JSON path")
    args = parser.parse_args()

    local_only()
    if not reachable():
        print(f"UNAVAILABLE: no local site at {BASE_URL}", file=sys.stderr)
        return 2

    try:
        from playwright.sync_api import sync_playwright
    except ImportError:
        print("UNAVAILABLE: playwright is not installed", file=sys.stderr)
        return 2

    checks = []
    with sync_playwright() as playwright:
        try:
            browser = playwright.chromium.launch()
        except Exception as error:  # noqa: BLE001 - environment failure, reported not swallowed
            print(f"UNAVAILABLE: chromium could not launch: {error}", file=sys.stderr)
            return 2
        context = browser.new_context(viewport=VIEWPORT)
        page = context.new_page()
        for path in ROUTES:
            run_route(page, path, checks)
        browser.close()

    with open(args.out, "w", encoding="utf-8") as handle:
        json.dump({"baseUrl": BASE_URL, "checks": checks}, handle, indent=2, ensure_ascii=False)
        handle.write("\n")

    failed = [check for check in checks if not check["pass"]]
    for check in checks:
        print(("PASS  " if check["pass"] else "FAIL  ") + check["check"])
    print(f"\n{len(checks) - len(failed)} passed, {len(failed)} failed")
    return 0 if not failed else 1


if __name__ == "__main__":
    raise SystemExit(main())
