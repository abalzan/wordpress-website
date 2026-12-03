#!/usr/bin/env python3
"""Ad-hoc browser check for the newsletter-band removal (2026-12-02).

Read-only. Opens the LOCAL homepage in Chromium (Playwright) at desktop, tablet
and mobile widths and asserts:

  1. `.newsletter-section` / `.newsletter-*` are absent from the live DOM;
  2. the jobs band and the quote band touch (no gap, no spacer element between
     them) and no empty element sits between them;
  3. both bands still paint their own background, so the join is a real surface
     change and not a blank strip;
  4. every other homepage band plus the footer is still on the page.

It writes nothing to WordPress and refuses any non-local base URL.
"""

import sys
from playwright.sync_api import sync_playwright

BASE = "http://localhost:8080"
assert BASE.startswith("http://localhost"), "local stack only"

VIEWPORTS = [
    ("desktop", 1440, 900),
    ("tablet", 768, 1024),
    ("mobile", 375, 812),
]

PROBE = """
() => {
  const q = (s) => document.querySelector(s);
  const box = (el) => { if (!el) return null; const r = el.getBoundingClientRect();
    return {top: Math.round(r.top + window.scrollY), bottom: Math.round(r.bottom + window.scrollY),
            left: Math.round(r.left), width: Math.round(r.width), height: Math.round(r.height)}; };
  const jobs = q('.section--jobs');
  const quote = q('.quote-section');
  const newsletterNodes = document.querySelectorAll('[class*="newsletter"]').length;
  const between = [];
  if (jobs && quote) {
    let n = jobs.nextElementSibling;
    while (n && n !== quote) {
      between.push({tag: n.tagName, cls: n.className, text: (n.textContent || '').trim().slice(0, 40),
                    box: box(n)});
      n = n.nextElementSibling;
    }
  }
  const style = (el, p) => el ? getComputedStyle(el)[p] : null;
  return {
    newsletterNodes: newsletterNodes,
    present: {
      hero: !!q('.hero-section'), quick: !!q('.quick-access-section'),
      featured: !!q('.section--featured'), help: !!q('.help-section'),
      latest: !!q('.section--latest-news'), events: !!q('.section--events'),
      jobs: !!jobs, quote: !!quote, footer: !!q('footer'),
    },
    jobsBox: box(jobs), quoteBox: box(quote),
    jobsBg: style(jobs, 'backgroundColor'), quoteBg: style(quote, 'backgroundColor'),
    jobsPadBottom: style(jobs, 'paddingBottom'), quotePadTop: style(quote, 'paddingTop'),
    between: between,
    docHeight: Math.round(document.documentElement.scrollHeight),
    overflowX: document.documentElement.scrollWidth - document.documentElement.clientWidth,
  };
}
"""

checks = 0
failures = []


def check(cond, message):
    global checks
    checks += 1
    if cond:
        print(f"  PASS: {message}")
    else:
        print(f"  FAIL: {message}")
        failures.append(message)
    return cond


def main():
    with sync_playwright() as p:
        browser = p.chromium.launch()
        for path in ("/", "/en/"):
            for label, w, h in VIEWPORTS:
                page = browser.new_page(viewport={"width": w, "height": h})
                resp = page.goto(BASE + path, wait_until="load")
                page.wait_for_timeout(300)
                d = page.evaluate(PROBE)
                tag = f"{path} {label} {w}x{h}"
                print(f"\n== {tag} ==")
                check(resp is not None and resp.status == 200, f"{tag}: status 200")
                check(d["newsletterNodes"] == 0,
                      f"{tag}: no newsletter node in the rendered DOM ({d['newsletterNodes']})")
                check(all(d["present"].values()),
                      f"{tag}: every remaining band and the footer render ({d['present']})")
                if d["jobsBox"] and d["quoteBox"]:
                    gap = d["quoteBox"]["top"] - d["jobsBox"]["bottom"]
                    check(gap == 0, f"{tag}: jobs and quote bands touch (gap={gap}px)")
                    check(d["between"] == [],
                          f"{tag}: nothing sits between them ({d['between']})")
                    check(d["jobsBg"] != d["quoteBg"],
                          f"{tag}: surfaces still differ ({d['jobsBg']} -> {d['quoteBg']})")
                    check(d["jobsPadBottom"] not in ("0px", "") and d["quotePadTop"] not in ("0px", ""),
                          f"{tag}: each band keeps its own padding "
                          f"(jobs {d['jobsPadBottom']}, quote {d['quotePadTop']})")
                else:
                    check(False, f"{tag}: jobs and quote bands exist")
                check(d["overflowX"] == 0, f"{tag}: no horizontal overflow ({d['overflowX']}px)")

                # Dark theme: the band left both themes together, so the two
                # surviving neighbours must still repaint under data-theme=dark.
                if label == "desktop":
                    page.evaluate("document.documentElement.setAttribute('data-theme','dark')")
                    # Long enough for the theme's background-color transition to settle.
                    page.wait_for_timeout(900)
                    dark = page.evaluate(PROBE)
                    check(dark["newsletterNodes"] == 0,
                          f"{tag} dark: still no newsletter node ({dark['newsletterNodes']})")
                    check(all(dark["present"].values()),
                          f"{tag} dark: every band and the footer still render")
                    check(dark["jobsBg"] != d["jobsBg"],
                          f"{tag} dark: jobs band repaints for dark ({d['jobsBg']} -> {dark['jobsBg']})")
                    check(dark["quoteBg"] != d["quoteBg"],
                          f"{tag} dark: quote band repaints for dark ({d['quoteBg']} -> {dark['quoteBg']})")
                    check(dark["jobsBg"] != dark["quoteBg"],
                          f"{tag} dark: the two surfaces still differ in dark "
                          f"({dark['jobsBg']} -> {dark['quoteBg']})")
                    check(dark["quoteBox"]["top"] - dark["jobsBox"]["bottom"] == 0,
                          f"{tag} dark: bands still touch "
                          f"(gap={dark['quoteBox']['top'] - dark['jobsBox']['bottom']}px)")
                    page.evaluate("document.documentElement.removeAttribute('data-theme')")

                page.screenshot(path=f"/tmp/newsletter-removal{path.replace('/', '-') or '-'}{w}.png",
                                full_page=False)
                page.close()
        browser.close()


main()
print(f"\n{checks} assertions, {len(failures)} failed")
if failures:
    for f in failures:
        print("FAIL:", f)
    sys.exit(1)
sys.exit(0)
