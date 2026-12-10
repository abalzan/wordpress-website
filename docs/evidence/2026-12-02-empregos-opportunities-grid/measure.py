#!/usr/bin/env python3
"""measure.py — real-browser measurement of the /empregos/ opportunities grid.

## What it does

Opens the LOCAL Docker WordPress (`CONEXAO_TEST_BASE_URL`, default
``http://localhost:8080``) in Chromium through Playwright and records, for every
requested viewport width, the *computed* geometry of the unified "Oportunidades
de emprego" grid (`.empregos-opportunities-grid`):

  - the used `grid-template-columns` track list and its column count;
  - the column / row gap actually applied;
  - how many cards sit in the first row, their widths, and the row heights;
  - horizontal overflow (`documentElement.scrollWidth` vs the viewport width)
    and any card whose content overflows its own box (clipped text).

It also records, for the same route, the light/dark computed paint of the first
agency card (background, border, title colour) and of the two small pills, so a
layout-only change can be proven not to have touched the card design.

Two more sections exist so a change can be proven *scoped*:

  - ``regression``: the first archive grid of the neighbouring archives
    (/cursos/, /eventos/, /guias/, /blog/, /lazer/, /apoiadores/) at the
    documented breakpoints — unchanged before/after;
  - ``sibling``: the "Onde procurar emprego" band on the same page
    (`.empregos-job-resources-grid`), which must keep its own layout.

## Usage

    python3 docs/evidence/2026-12-02-empregos-opportunities-grid/measure.py \
        --label before --out before.json

Exit codes: 0 measurement written, 2 environment unavailable (never a pass).
A production base URL is refused before any socket opens.
"""

from __future__ import annotations

import argparse
import json
import os
import sys
import urllib.error
import urllib.parse
import urllib.request
from datetime import datetime, timezone

BASE_URL = os.environ.get("CONEXAO_TEST_BASE_URL", "http://localhost:8080").rstrip("/")
HEIGHT = 900
WIDTHS = [320, 360, 390, 430, 768, 1024, 1200, 1280, 1440]
JOB_ROUTES = ["/empregos/", "/en/empregos/"]
REGRESSION_ROUTES = ["/cursos/", "/eventos/", "/guias/", "/blog/", "/lazer/", "/apoiadores/"]
REGRESSION_WIDTHS = [1440, 1200, 1024, 768, 390]

MAIN_GRID = ".empregos-opportunities-grid"
SIBLING_GRID = ".empregos-job-resources-grid"

MEASURE_JS = """
(sel) => {
  const grid = document.querySelector(sel);
  if (!grid) { return null; }
  const cs = getComputedStyle(grid);
  const box = grid.getBoundingClientRect();
  const cards = Array.from(grid.children).filter(
    (el) => el.matches('article, .event-card')
  );
  const rects = cards.map((el) => el.getBoundingClientRect());
  const round = (n) => Math.round(n);
  const rows = [];
  rects.forEach((r) => {
    const top = round(r.top);
    const row = rows.find((entry) => entry.top === top);
    if (row) { row.cards.push(r); } else { rows.push({ top: top, cards: [r] }); }
  });
  const firstRow = rows.length ? rows[0].cards : [];
  return {
    selector: sel,
    display: cs.display,
    gridTemplateColumns: cs.gridTemplateColumns,
    columnCount: cs.gridTemplateColumns.split(' ').filter(Boolean).length,
    columnGap: cs.columnGap,
    rowGap: cs.rowGap,
    gridWidth: round(box.width),
    cardCount: cards.length,
    rowCount: rows.length,
    firstRowCards: firstRow.length,
    firstRowWidths: Array.from(new Set(firstRow.map((r) => round(r.width)))),
    minCardWidth: rects.length ? Math.min(...rects.map((r) => round(r.width))) : 0,
    maxCardWidth: rects.length ? Math.max(...rects.map((r) => round(r.width))) : 0,
    rowHeights: rows.slice(0, 3).map((row) =>
      Math.round(Math.max(...row.cards.map((r) => r.height)))
    ),
    cardOverflow: cards.some((el) => el.scrollWidth > el.clientWidth + 1),
    overflowRight: rects.some((r) => round(r.right) > round(box.right) + 1)
  };
}
"""

OVERFLOW_JS = """
() => ({
  scrollWidth: document.documentElement.scrollWidth,
  bodyScrollWidth: document.body.scrollWidth,
  clientWidth: document.documentElement.clientWidth,
  innerWidth: window.innerWidth
})
"""


FIRST_ARCHIVE_GRID_JS = """
() => {
  const grid = document.querySelector('.events-grid, .archive-grid');
  if (!grid) { return null; }
  const cs = getComputedStyle(grid);
  const box = grid.getBoundingClientRect();
  const cards = Array.from(grid.children).filter(
    (el) => el.matches('article, .event-card, .archive-card, .provider-card, .leisure-card')
  );
  return {
    className: grid.className,
    display: cs.display,
    gridTemplateColumns: cs.gridTemplateColumns,
    columnCount: cs.gridTemplateColumns.split(' ').filter(Boolean).length,
    cardCount: cards.length,
    width: Math.round(box.width)
  };
}
"""

THEME_PROBE_JS = """
() => {
  const read = (sel, props) => {
    const el = document.querySelector(sel);
    if (!el) { return null; }
    const cs = getComputedStyle(el);
    const out = {};
    props.forEach((p) => { out[p] = cs.getPropertyValue(p); });
    return out;
  };
  return {
    card: read('.empregos-opportunities-grid .agency-card', [
      'background-color', 'border-color', 'border-radius', 'color'
    ]),
    title: read('.empregos-opportunities-grid .agency-card-title a', ['color', 'font-size', 'font-weight']),
    typePill: read('.empregos-opportunities-grid .opportunity-card-type', [
      'background-color', 'color'
    ]),
    flagPill: read('.empregos-opportunities-grid .agency-card-flag--perm', [
      'background-color', 'color'
    ]),
    cta: read('.empregos-opportunities-grid .agency-card-cta', ['color', 'border-color'])
  };
}
"""


def assert_local_only() -> None:
    host = urllib.parse.urlparse(BASE_URL).hostname or ""
    if host not in ("localhost", "127.0.0.1", "::1"):
        print(f"REFUSED: {BASE_URL} is not a local base URL", file=sys.stderr)
        raise SystemExit(2)


def site_is_up() -> bool:
    try:
        with urllib.request.urlopen(BASE_URL + "/empregos/", timeout=10) as response:
            return response.status == 200
    except (urllib.error.URLError, OSError):
        return False


def measure_route(page, path, widths):
    route = {"path": path, "widths": {}}
    for width in widths:
        page.set_viewport_size({"width": width, "height": HEIGHT})
        page.goto(BASE_URL + path, wait_until="networkidle")
        record = {
            "main": page.evaluate(MEASURE_JS, MAIN_GRID),
            "sibling": page.evaluate(MEASURE_JS, SIBLING_GRID),
            "document": page.evaluate(OVERFLOW_JS),
        }
        record["horizontalScroll"] = (
            record["document"]["scrollWidth"] > record["document"]["clientWidth"]
        )
        route["widths"][str(width)] = record
    return route



def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--label", default="unlabelled", help="stage label written into the JSON")
    parser.add_argument("--out", required=True, help="output JSON path")
    args = parser.parse_args()

    assert_local_only()
    if not site_is_up():
        print(f"UNAVAILABLE: no local site at {BASE_URL}", file=sys.stderr)
        return 2

    try:
        from playwright.sync_api import sync_playwright
    except ImportError:
        print("UNAVAILABLE: playwright is not installed", file=sys.stderr)
        return 2

    result = {
        "label": args.label,
        "baseUrl": BASE_URL,
        "capturedAt": datetime.now(timezone.utc).isoformat(timespec="seconds"),
        "viewports": WIDTHS,
        "routes": {},
        "regression": {},
        "themes": {},
    }

    with sync_playwright() as playwright:
        try:
            browser = playwright.chromium.launch()
        except Exception as error:  # noqa: BLE001 - environment failure, reported not swallowed
            print(f"UNAVAILABLE: chromium could not launch: {error}", file=sys.stderr)
            return 2
        context = browser.new_context(viewport={"width": 1440, "height": HEIGHT})
        page = context.new_page()

        for path in JOB_ROUTES:
            result["routes"][path] = measure_route(page, path, WIDTHS)

        for path in REGRESSION_ROUTES:
            entry = {"path": path, "widths": {}}
            for width in REGRESSION_WIDTHS:
                page.set_viewport_size({"width": width, "height": HEIGHT})
                page.goto(BASE_URL + path, wait_until="networkidle")
                entry["widths"][str(width)] = {
                    "firstGrid": page.evaluate(FIRST_ARCHIVE_GRID_JS),
                    "document": page.evaluate(OVERFLOW_JS),
                }
            result["regression"][path] = entry

        # Light / dark paint of the card design on the Jobs page (1440px).
        # Each theme gets its own context so the pre-paint theme-detection
        # snippet resolves it from the start, exactly like a real visitor —
        # setting `data-theme` after load does not reproduce the resolved
        # theme (the header snippet and main.js own `color-scheme` too).
        for theme in ("light", "dark"):
            theme_context = browser.new_context(
                viewport={"width": 1440, "height": HEIGHT}, color_scheme=theme
            )
            theme_page = theme_context.new_page()
            theme_page.goto(BASE_URL + "/empregos/", wait_until="networkidle")
            result["themes"][theme] = theme_page.evaluate(THEME_PROBE_JS)
            result["themes"][theme]["resolvedAttribute"] = theme_page.evaluate(
                "() => document.documentElement.getAttribute('data-theme')"
            )
            theme_context.close()

        browser.close()

    with open(args.out, "w", encoding="utf-8") as handle:
        json.dump(result, handle, indent=2, ensure_ascii=False)
        handle.write("\n")

    print(f"wrote {args.out}")
    for path, route in result["routes"].items():
        counts = ", ".join(
            f"{width}px="
            + (
                str(route["widths"][str(width)]["main"]["columnCount"])
                if route["widths"][str(width)]["main"]
                else "n/a"
            )
            for width in WIDTHS
            if str(width) in route["widths"]
        )
        print(f"  {path} columns: {counts}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
