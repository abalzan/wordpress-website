#!/usr/bin/env python3
"""band-measure.py — focused measurement of the "Onde procurar emprego" band.

Measures `.empregos-job-resources-grid` on `/empregos/` and `/en/empregos/` at
the nine requested widths plus the two breakpoint boundaries, recording the used
grid tracks, card widths, row heights, overflow and the sibling directory grid
(so the two grids on the same page can be compared in one record).

Local site only (`CONEXAO_TEST_BASE_URL`, default ``http://localhost:8080``);
a production host is refused.

    python3 docs/evidence/2026-12-02-empregos-opportunities-grid/band-measure.py \
        --label before --out 11-band-before.json

Exit codes: 0 written, 2 environment unavailable.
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
WIDTHS = [320, 360, 390, 430, 768, 769, 800, 1024, 1199, 1200, 1280, 1440]
ROUTES = ["/empregos/", "/en/empregos/"]
BAND = ".empregos-job-resources-grid"
DIRECTORY = ".empregos-opportunities-grid"

MEASURE_JS = """
(sel) => {
  const grid = document.querySelector(sel);
  if (!grid) { return null; }
  const cs = getComputedStyle(grid);
  const box = grid.getBoundingClientRect();
  const cards = Array.from(grid.children).filter((el) => el.matches('article, .event-card'));
  const rects = cards.map((el) => el.getBoundingClientRect());
  const round = (n) => Math.round(n);
  const tops = Array.from(new Set(rects.map((r) => round(r.top))));
  const firstRow = rects.filter((r) => round(r.top) === tops[0]);
  return {
    columns: cs.gridTemplateColumns.split(' ').filter(Boolean).length,
    tracks: cs.gridTemplateColumns,
    columnGap: cs.columnGap,
    rowGap: cs.rowGap,
    gridWidth: round(box.width),
    cards: cards.length,
    rows: tops.length,
    firstRowCards: firstRow.length,
    firstRowWidths: Array.from(new Set(firstRow.map((r) => round(r.width)))),
    rowHeights: tops.slice(0, 3).map((top) =>
      Math.round(Math.max(...rects.filter((r) => round(r.top) === top).map((r) => r.height)))
    ),
    cardOverflow: cards.some((el) => el.scrollWidth > el.clientWidth + 1)
  };
}
"""


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--label", default="unlabelled")
    parser.add_argument("--out", required=True)
    args = parser.parse_args()

    host = urllib.parse.urlparse(BASE_URL).hostname or ""
    if host not in ("localhost", "127.0.0.1", "::1"):
        print(f"REFUSED: {BASE_URL} is not a local base URL", file=sys.stderr)
        return 2
    try:
        with urllib.request.urlopen(BASE_URL + "/empregos/", timeout=10) as response:
            if response.status != 200:
                raise OSError("not 200")
    except (urllib.error.URLError, OSError):
        print(f"UNAVAILABLE: no local site at {BASE_URL}", file=sys.stderr)
        return 2

    from playwright.sync_api import sync_playwright

    result = {"label": args.label, "baseUrl": BASE_URL, "routes": {}}
    with sync_playwright() as playwright:
        browser = playwright.chromium.launch()
        for path in ROUTES:
            entry = {}
            for width in WIDTHS:
                page = browser.new_page(viewport={"width": width, "height": 900})
                page.goto(BASE_URL + path, wait_until="load")
                entry[str(width)] = {
                    "band": page.evaluate(MEASURE_JS, BAND),
                    "directory": page.evaluate(MEASURE_JS, DIRECTORY),
                    "horizontalScroll": page.evaluate(
                        "() => document.documentElement.scrollWidth > document.documentElement.clientWidth"
                    ),
                }
                page.close()
            result["routes"][path] = entry
        browser.close()

    with open(args.out, "w", encoding="utf-8") as handle:
        json.dump(result, handle, indent=2, ensure_ascii=False)
        handle.write("\n")
    print(f"wrote {args.out}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
