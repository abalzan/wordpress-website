#!/usr/bin/env python3
"""Measure the homepage header only, with web fonts settled (parity proof)."""

import json
import sys

from playwright.sync_api import sync_playwright

VIEWPORTS = [(1440, 900), (1366, 900), (1280, 900), (1024, 900), (768, 1000),
             (430, 900), (390, 844), (375, 812), (360, 800), (320, 740)]

JS = r"""() => {
  const r = (el) => { if (!el) return null; const b = el.getBoundingClientRect();
    return [Math.round(b.x*100)/100, Math.round(b.y*100)/100, Math.round(b.width*100)/100, Math.round(b.height*100)/100]; };
  const cs = (el, props) => { if (!el) return null; const s = getComputedStyle(el); return props.map(p => s.getPropertyValue(p)); };
  const visible = (el) => { if (!el) return false; const s = getComputedStyle(el); if (s.display==='none') return false;
    const b = el.getBoundingClientRect(); return b.width > 0 && b.height > 0; };
  const logo = Array.from(document.querySelectorAll('.site-header .site-logo-img')).filter(visible)[0] || document.querySelector('.site-header .logo img');
  const navUl = document.querySelector('.primary-navigation ul');
  const link = document.querySelector('.primary-navigation ul li a');
  const actions = document.querySelector('.header-actions');
  const search = document.querySelector('.header-search');
  const cta = document.querySelector('.header-actions .header-cta');
  const compact = document.querySelector('.header-actions .header-cta-compact');
  const toggle = document.querySelector('.mobile-menu-toggle');
  const lang = document.querySelector('.header-actions .language-switcher--desktop');
  const langMob = document.querySelector('.header-actions .language-switcher--mobile');
  const sh = document.querySelector('.site-header');
  return {
    header: r(document.querySelector('.main-header')),
    container: r(document.querySelector('.main-header .site-container')),
    logo: r(logo),
    logoBox: cs(logo, ['aspect-ratio','object-fit','max-height','height']),
    navUl: cs(navUl, ['gap','column-gap','justify-content','display']),
    link: cs(link, ['font-size','font-weight','color','min-height','padding-left','padding-right','letter-spacing']),
    linkBox: r(link),
    actions: r(actions),
    actionsStyle: cs(actions, ['gap','order','margin-left']),
    search: [visible(search), r(search)],
    searchField: r(document.querySelector('.header-search .search-field')),
    cta: [visible(cta), r(cta)],
    compact: [visible(compact), r(compact)],
    toggle: [visible(toggle), r(toggle)],
    lang: [visible(lang), visible(langMob), r(visible(lang) ? lang : (visible(langMob) ? langMob : null))],
    siteHeaderStyle: cs(sh, ['position','top','background-color','border-bottom-width','border-bottom-color','box-shadow','z-index']),
    order: Array.from(document.querySelector('.main-header .site-container').children).map(el => {
      const b = el.getBoundingClientRect();
      return [(el.className||'').split(' ')[0] || el.tagName.toLowerCase(), getComputedStyle(el).display, Math.round(b.x)];
    }),
    themeTogglesInHeader: document.querySelectorAll('.site-header .theme-toggle, .main-header .theme-toggle').length,
    stylesheets: Array.from(document.styleSheets).map(s => (s.href||'').split('/').pop().split('?')[0]).filter(n => n && n.endsWith('.css')),
  };
}"""


def main() -> int:
    out = sys.argv[1] if len(sys.argv) > 1 else "/tmp/home-parity.json"
    res = {}
    with sync_playwright() as p:
        browser = p.chromium.launch()
        for width, height in VIEWPORTS:
            for theme in ("light", "dark"):
                ctx = browser.new_context(viewport={"width": width, "height": height})
                ctx.add_init_script("try{localStorage.setItem('conexao-theme','%s');}catch(e){}" % theme)
                page = ctx.new_page()
                page.goto("http://localhost:8080/", wait_until="networkidle")
                page.evaluate("document.fonts.ready")
                page.wait_for_timeout(250)
                res[f"{width}-{theme}"] = page.evaluate(JS)
                ctx.close()
        browser.close()
    with open(out, "w") as fh:
        json.dump(res, fh, indent=1, sort_keys=True)
    print("wrote", out, "keys", len(res))
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
