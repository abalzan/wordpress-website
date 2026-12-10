#!/usr/bin/env python3
"""Rendered check for the four seasonal commemorative bands.

WHAT THIS PROVES
  The real server-rendered band markup (produced through the theme dispatcher by
  an in-process renderer) and the real package stylesheets were loaded in
  Chromium next to the local site's own styles, at desktop / tablet / narrow
  mobile widths, in both site themes, with reduced motion and with JavaScript
  disabled, and that:

    - the chosen srcset candidate is never wider than the 832 px master and the
      rendered CSS width is never wider than the chosen file (no upscaling);
    - the band never overflows horizontally, 320 px included;
    - the image keeps its 16:9 box (no layout shift: width/height are on it);
    - the drawn motif mark is present and hidden from assistive technology while
      the artwork carries a localised alt;
    - the band renders and reads with JavaScript disabled.

WHAT THIS DOES NOT PROVE
  Live event dispatch. No `commemorative_event` record exists in the local
  database, so the band is injected into the real page instead of being selected
  by the engine. Production WordPress.com is never contacted.

Usage: python3 render-harness.py [--out DIR]
"""

from __future__ import annotations

import argparse
import json
import pathlib
import re

from playwright.sync_api import sync_playwright

HERE = pathlib.Path(__file__).resolve().parent
REPO = HERE.parents[2]
THEME = REPO / "wp-content" / "themes" / "conexao-br-irlanda"
BASE_URL = "http://localhost:8080"
VIEWPORTS = (("desktop", 1280, 900), ("tablet", 834, 1112), ("mobile", 320, 640))
PACKAGES = ("easter", "st_patricks_day", "valentines_day", "mothers_day")

MEASURE_JS = """() => {
    const img = document.querySelector('#ce-artwork-harness img');
    const band = document.querySelector('#ce-artwork-harness .ce-hero');
    if (!img || !band) { return {missing: true}; }
    const rect = img.getBoundingClientRect();
    return {
        missing: false,
        dpr: window.devicePixelRatio,
        current_src: img.currentSrc,
        natural: [img.naturalWidth, img.naturalHeight],
        rendered: [Math.round(rect.width * 100) / 100, Math.round(rect.height * 100) / 100],
        ratio_error: Math.abs((rect.width / rect.height) - (832 / 467)),
        alt: img.getAttribute('alt'),
        has_sizes: img.hasAttribute('sizes'),
        intrinsic_attrs: [img.getAttribute('width'), img.getAttribute('height')],
        loading: img.getAttribute('loading'),
        doc_scroll_width: document.documentElement.scrollWidth,
        doc_client_width: document.documentElement.clientWidth,
        band_scroll_width: band.scrollWidth,
        band_client_width: band.clientWidth,
        motif_mark_hidden: !!document.querySelector(
            '#ce-artwork-harness svg[aria-hidden="true"][focusable="false"]'
        ),
        image_visible: rect.width > 0 && rect.height > 0,
    };
}"""

INJECT_JS = """([slug, markup, theme]) => {
    document.documentElement.setAttribute('data-theme', theme);
    document.body.classList.add('ce-active', 'ce-package-' + slug, 'ce-placement-homepage-hero');
    const host = document.createElement('div');
    host.id = 'ce-artwork-harness';
    host.innerHTML = markup;
    const header = document.querySelector('.site-header') || document.querySelector('header');
    if (header && header.parentElement) {
        header.insertAdjacentElement('afterend', host);
    } else {
        document.body.prepend(host);
    }
}"""


def evaluate_metrics(metrics: dict, slug: str, locale: str, theme: str, viewport: str, failures: list) -> dict:
    metrics.update({"package": slug, "locale": locale, "theme": theme, "viewport": viewport})

    if metrics.get("missing"):
        failures.append(f"{slug}/{viewport}/{locale}: band not found")
        return metrics

    # `naturalWidth` of a `w`-descriptor image is the density-corrected slot, not the
    # file width, so the candidate's real width is read from the chosen URL.
    match = re.search(r"-(\d+)\.webp", metrics["current_src"] or "")
    metrics["candidate_width"] = int(match.group(1)) if match else None
    dpr = metrics["dpr"]

    if not metrics["candidate_width"]:
        failures.append(f"{slug}/{viewport}: no sized candidate was chosen ({metrics['current_src']})")
    else:
        if metrics["candidate_width"] > 832:
            failures.append(f"{slug}/{viewport}: candidate {metrics['candidate_width']}px exceeds the 832 px master")
        needed = metrics["rendered"][0] * dpr
        if needed > metrics["candidate_width"]:
            failures.append(
                f"{slug}/{viewport}: {needed:.0f} device px needed but the candidate is "
                f"{metrics['candidate_width']}px (upscaled)"
            )
        if metrics["rendered"][0] > 832:
            failures.append(f"{slug}/{viewport}: rendered at {metrics['rendered'][0]}px CSS, wider than the master")

    if metrics["doc_scroll_width"] > metrics["doc_client_width"]:
        failures.append(f"{slug}/{viewport}: horizontal overflow {metrics['doc_scroll_width']} > {metrics['doc_client_width']}")
    if metrics["ratio_error"] > 0.01:
        failures.append(f"{slug}/{viewport}: image is not 16:9 ({metrics['ratio_error']:.3f})")
    if not metrics["image_visible"]:
        failures.append(f"{slug}/{viewport}: image has no box")
    if not metrics["motif_mark_hidden"]:
        failures.append(f"{slug}/{viewport}: drawn motif mark missing or announced")
    if not metrics["alt"]:
        failures.append(f"{slug}/{viewport}: alt text missing")

    return metrics


def main() -> int:
    parser = argparse.ArgumentParser()
    parser.add_argument("--out", default=str(HERE))
    args = parser.parse_args()

    out = pathlib.Path(args.out)
    out.mkdir(parents=True, exist_ok=True)

    bundle = json.loads((HERE / "band-bundle.json").read_text(encoding="utf-8"))
    bands = {(band["package"], band["locale"]): band["markup"] for band in bundle["bands"]}
    stylesheets = [THEME / "assets" / "css" / "commemorative.css"] + [
        THEME / "assets" / "css" / "presentations" / f"{slug}.css" for slug in PACKAGES
    ]

    report: dict = {"base_url": BASE_URL, "checks": [], "nojs": [], "requests": []}
    failures: list = []

    with sync_playwright() as playwright:
        browser = playwright.chromium.launch()

        for viewport_name, width, height in VIEWPORTS:
            for slug in PACKAGES:
                theme = "dark" if viewport_name == "mobile" and slug in ("easter", "mothers_day") else "light"
                context = browser.new_context(viewport={"width": width, "height": height}, device_scale_factor=1)
                page = context.new_page()
                observed: list = []
                page.on(
                    "response",
                    lambda response, observed=observed: observed.append(f"{response.status} {response.url}")
                    if "/assets/images/presentations/" in response.url
                    else None,
                )

                page.goto(BASE_URL + "/", wait_until="load")
                for stylesheet in stylesheets:
                    page.add_style_tag(path=str(stylesheet))

                page.evaluate(INJECT_JS, [slug, bands[(slug, "pt_BR")], theme])
                page.wait_for_function(
                    "() => { const img = document.querySelector('#ce-artwork-harness img');"
                    " return img && img.complete && img.naturalWidth > 0; }",
                    timeout=20000,
                )

                report["checks"].append(
                    evaluate_metrics(page.evaluate(MEASURE_JS), slug, "pt_BR", theme, viewport_name, failures)
                )
                report["requests"].append({"package": slug, "viewport": viewport_name, "urls": observed})

                page.screenshot(path=str(out / f"{slug}-{viewport_name}-{theme}.png"), clip={"x": 0, "y": 0, "width": width, "height": height})
                context.close()

        # High-DPR pass: proves the 832 w candidate is chosen when it is actually
        # needed, and that even then nothing is upscaled.
        for viewport_name, width, height in (("desktop-retina", 1280, 900), ("mobile-retina", 320, 640)):
            for slug in PACKAGES:
                context = browser.new_context(
                    viewport={"width": width, "height": height},
                    device_scale_factor=2,
                )
                page = context.new_page()
                page.goto(BASE_URL + "/", wait_until="load")
                for stylesheet in stylesheets:
                    page.add_style_tag(path=str(stylesheet))
                page.evaluate(INJECT_JS, [slug, bands[(slug, "pt_BR")], "light"])
                page.wait_for_function(
                    "() => { const img = document.querySelector('#ce-artwork-harness img');"
                    " return img && img.complete && img.naturalWidth > 0; }",
                    timeout=20000,
                )
                report["checks"].append(
                    evaluate_metrics(page.evaluate(MEASURE_JS), slug, "pt_BR", "light", viewport_name, failures)
                )
                page.screenshot(path=str(out / f"{slug}-{viewport_name}.png"), clip={"x": 0, "y": 0, "width": width, "height": height})
                context.close()

        # English copy and alt text, with reduced motion, at one phone width.
        for slug in PACKAGES:
            context = browser.new_context(viewport={"width": 390, "height": 844}, reduced_motion="reduce")
            page = context.new_page()
            page.goto(BASE_URL + "/", wait_until="load")
            for stylesheet in stylesheets:
                page.add_style_tag(path=str(stylesheet))
            page.evaluate(INJECT_JS, [slug, bands[(slug, "en_GB")], "light"])
            page.wait_for_function(
                "() => { const img = document.querySelector('#ce-artwork-harness img');"
                " return img && img.complete && img.naturalWidth > 0; }",
                timeout=20000,
            )
            report["checks"].append(
                evaluate_metrics(page.evaluate(MEASURE_JS), slug, "en_GB", "light", "reduced-motion-390", failures)
            )
            page.screenshot(path=str(out / f"{slug}-en-reduced-motion-390.png"))
            context.close()

        # Dark theme, phone width, every package: the packages must keep their copy
        # readable on their own surface when the site theme flips.
        for slug in PACKAGES:
            context = browser.new_context(viewport={"width": 390, "height": 844})
            page = context.new_page()
            page.goto(BASE_URL + "/", wait_until="load")
            for stylesheet in stylesheets:
                page.add_style_tag(path=str(stylesheet))
            page.evaluate(INJECT_JS, [slug, bands[(slug, "pt_BR")], "dark"])
            page.wait_for_function(
                "() => { const img = document.querySelector('#ce-artwork-harness img');"
                " return img && img.complete && img.naturalWidth > 0; }",
                timeout=20000,
            )
            report["checks"].append(
                evaluate_metrics(page.evaluate(MEASURE_JS), slug, "pt_BR", "dark", "dark-390", failures)
            )
            page.screenshot(path=str(out / f"{slug}-dark-390.png"))
            context.close()

        # No JavaScript: a static harness with the CSS inlined, scripting disabled.
        inline_css = "\n".join(stylesheet.read_text(encoding="utf-8") for stylesheet in stylesheets)
        for slug in PACKAGES:
            document = (
                '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8">'
                f"<title>{slug} no-JS harness</title><style>body{{margin:0}}"
                f"{inline_css}</style></head><body class=\"ce-active ce-package-{slug} "
                f"ce-placement-homepage-hero\">{bands[(slug, 'pt_BR')]}</body></html>"
            )
            harness_path = out / f"nojs-{slug}.html"
            harness_path.write_text(document, encoding="utf-8")

            context = browser.new_context(viewport={"width": 375, "height": 812}, java_script_enabled=False)
            page = context.new_page()
            page.goto(harness_path.as_uri(), wait_until="load")
            page.wait_for_timeout(400)
            page.screenshot(path=str(out / f"{slug}-nojs-375.png"))
            image_count = page.locator(".ce-hero img").count()
            heading_count = page.locator(".ce-hero h2").count()
            report["nojs"].append({"package": slug, "images": image_count, "headings": heading_count})

            if image_count != 1 or heading_count != 1:
                failures.append(f"{slug}/nojs: expected one image and one heading, got {image_count}/{heading_count}")

            context.close()

        browser.close()

    report["failures"] = failures
    report["result"] = "PASS" if not failures else "FAIL"
    (out / "render-report.json").write_text(json.dumps(report, indent=2, ensure_ascii=False), encoding="utf-8")

    for failure in failures:
        print("FAIL:", failure)
    print(f"rendered checks: {len(report['checks'])}, no-JS checks: {len(report['nojs'])}, failures: {len(failures)}")
    return 0 if not failures else 1


if __name__ == "__main__":
    raise SystemExit(main())

