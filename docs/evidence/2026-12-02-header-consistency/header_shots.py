#!/usr/bin/env python3
"""Capture header screenshots (homepage vs internal pages) for evidence."""

import argparse
import os

from playwright.sync_api import sync_playwright

ROUTES = [("home", "/"), ("cursos", "/cursos/"), ("eventos", "/eventos/"), ("blog", "/blog/"), ("contato", "/contato/")]
VIEWPORTS = [(1440, 900), (390, 844)]


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("--base-url", default="http://localhost:8080")
    ap.add_argument("--outdir", required=True)
    args = ap.parse_args()
    os.makedirs(args.outdir, exist_ok=True)
    with sync_playwright() as p:
        browser = p.chromium.launch()
        for width, height in VIEWPORTS:
            for theme in ("light", "dark"):
                ctx = browser.new_context(viewport={"width": width, "height": height}, device_scale_factor=1)
                ctx.add_init_script("try{localStorage.setItem('conexao-theme','%s');}catch(e){}" % theme)
                page = ctx.new_page()
                for name, path in ROUTES:
                    page.goto(args.base_url + path, wait_until="domcontentloaded")
                    page.wait_for_timeout(250)
                    box = page.evaluate(
                        "() => { const h = document.querySelector('.site-header'); if (!h) return null;"
                        " const r = h.getBoundingClientRect(); return {x: 0, y: Math.max(0, r.y), width: window.innerWidth, height: Math.ceil(r.height) + 6}; }"
                    )
                    if not box:
                        continue
                    page.screenshot(path=os.path.join(args.outdir, f"header-{name}-{width}-{theme}.png"), clip=box)
                ctx.close()
        browser.close()
    print("shots written to", args.outdir)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
