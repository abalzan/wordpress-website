#!/usr/bin/env python3
"""capture.py — screenshots of the /empregos/ opportunities grid, per viewport.

Writes one PNG per viewport into the directory of this script (local site only;
a production host is refused). Used as the human-comparable record next to the
numeric measurements in 01-before.json / 02-after.json.

    python3 docs/evidence/2026-12-02-empregos-opportunities-grid/capture.py \
        --prefix after

Exit codes: 0 written, 2 environment unavailable.
"""

from __future__ import annotations

import argparse
import os
import sys
import urllib.error
import urllib.parse
import urllib.request

BASE_URL = os.environ.get("CONEXAO_TEST_BASE_URL", "http://localhost:8080").rstrip("/")
HERE = os.path.dirname(os.path.abspath(__file__))
SHOTS = [
    ("desktop-1440", 1440),
    ("desktop-1200", 1200),
    ("tablet-1024", 1024),
    ("tablet-800", 800),
    ("mobile-390", 390),
    ("mobile-320", 320),
]


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--prefix", default="after")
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

    with sync_playwright() as playwright:
        browser = playwright.chromium.launch()
        for label, width in SHOTS:
            context = browser.new_context(viewport={"width": width, "height": 900})
            page = context.new_page()
            page.goto(BASE_URL + "/empregos/", wait_until="networkidle")
            # Late image loads reflow the sections above the directory, so
            # settle first and re-anchor the scroll right before the shot.
            page.wait_for_timeout(800)
            page.evaluate(
                """() => {
                  const title = document.querySelector('.empregos-opportunities-title');
                  if (!title) { return; }
                  const top = title.getBoundingClientRect().top + window.scrollY - 90;
                  window.scrollTo({ top: Math.max(0, top), behavior: 'instant' });
                }"""
            )
            page.wait_for_timeout(400)
            path = os.path.join(HERE, f"06-{args.prefix}-{label}.png")
            page.screenshot(path=path)
            print(f"wrote {path}")
            context.close()

        # One dark-mode desktop frame, resolved through the real pre-paint path.
        context = browser.new_context(viewport={"width": 1440, "height": 900}, color_scheme="dark")
        page = context.new_page()
        page.goto(BASE_URL + "/empregos/", wait_until="networkidle")
        page.wait_for_timeout(800)
        page.evaluate(
            """() => {
              const title = document.querySelector('.empregos-opportunities-title');
              if (!title) { return; }
              const top = title.getBoundingClientRect().top + window.scrollY - 90;
              window.scrollTo({ top: Math.max(0, top), behavior: 'instant' });
            }"""
        )
        page.wait_for_timeout(400)
        path = os.path.join(HERE, f"06-{args.prefix}-dark-1440.png")
        page.screenshot(path=path)
        print(f"wrote {path}")
        browser.close()
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
