#!/usr/bin/env python3
"""Measure the shared header on every route / viewport / theme (read-only)."""

from __future__ import annotations

import argparse
import json
import sys
from urllib.parse import urlparse

from playwright.sync_api import sync_playwright

PRODUCTION_HOSTS = ("conexaobr.ie", "conexaobr.com", "wpcom", "wordpress.com")

ROUTES = (
    ("home", "/"),
    ("cursos", "/cursos/"),
    ("eventos", "/eventos/"),
    ("empregos", "/empregos/"),
    ("blog-archive", "/blog/"),
    ("guias", "/guias/"),
    ("apoiadores", "/apoiadores/"),
    ("lazer", "/lazer/"),
    ("contato", "/contato/"),
    ("anuncie", "/anuncie/"),
    ("sobre", "/sobre/"),
    ("en-cursos", "/en/cursos/"),
)

VIEWPORTS = (
    (1440, 900, "desktop-1440"),
    (1366, 900, "desktop-1366"),
    (1280, 900, "desktop-1280"),
    (1024, 900, "tablet-1024"),
    (768, 1000, "tablet-768"),
    (430, 900, "mobile-430"),
    (390, 844, "mobile-390"),
    (375, 812, "mobile-375"),
    (360, 800, "mobile-360"),
    (320, 740, "mobile-320"),
)

JS_MEASURE = r"""
() => {
  const out = {};
  const px = (v) => v === null || v === undefined ? null : Math.round(parseFloat(v) * 100) / 100;
  const rect = (el) => {
    if (!el) return null;
    const r = el.getBoundingClientRect();
    return { x: px(r.x), y: px(r.y), w: px(r.width), h: px(r.height) };
  };
  const cs = (el, props) => {
    if (!el) return null;
    const s = getComputedStyle(el);
    const o = {};
    props.forEach((p) => { o[p] = s.getPropertyValue(p); });
    return o;
  };
  const visible = (el) => {
    if (!el) return false;
    const s = getComputedStyle(el);
    if (s.display === 'none' || s.visibility === 'hidden') return false;
    const r = el.getBoundingClientRect();
    return r.width > 0 && r.height > 0;
  };

  const siteHeader = document.querySelector('.site-header');
  const mainHeader = document.querySelector('.main-header');
  const container = document.querySelector('.main-header .site-container');

  out.siteHeader = rect(siteHeader);
  out.siteHeaderStyle = cs(siteHeader, ['background-color', 'position', 'top', 'box-shadow', 'border-bottom-width', 'border-bottom-color', 'z-index']);
  out.mainHeader = rect(mainHeader);
  out.mainHeaderStyle = cs(mainHeader, ['padding-top', 'padding-bottom']);
  out.container = rect(container);
  out.containerStyle = cs(container, ['display', 'justify-content', 'align-items', 'gap', 'column-gap', 'row-gap', 'min-height', 'width', 'max-width']);

  const logos = Array.from(document.querySelectorAll('.site-header .site-logo-img')).filter(visible);
  out.logo = logos.length ? rect(logos[0]) : rect(document.querySelector('.site-header .logo img'));
  out.logoVisibleCount = logos.length;
  out.logoStyle = logos.length ? cs(logos[0], ['aspect-ratio', 'object-fit', 'max-height', 'height', 'width']) : null;

  const nav = document.querySelector('.primary-navigation');
  const navUl = document.querySelector('.primary-navigation ul');
  const links = Array.from(document.querySelectorAll('.primary-navigation ul li a'));
  const activeLink = document.querySelector('.primary-navigation ul li.current-menu-item > a, .primary-navigation ul li.current-menu-parent > a, .primary-navigation ul li.current-menu-ancestor > a, .primary-navigation ul li.current_page_item > a, .primary-navigation ul li.current_page_parent > a, .primary-navigation ul li.current_page_ancestor > a');
  out.navVisible = visible(nav);
  out.nav = rect(nav);
  out.navStyle = cs(navUl, ['gap', 'column-gap', 'justify-content']);
  out.linkCount = links.length;
  out.linkStyle = links.length ? cs(links[0], ['font-size', 'font-weight', 'font-family', 'color', 'letter-spacing', 'padding-left', 'padding-right', 'min-height', 'text-transform']) : null;
  out.linkRects = links.map((a) => ({ text: a.textContent.trim(), ...rect(a) }));
  out.activeText = activeLink ? activeLink.textContent.trim() : null;
  out.activeStyle = activeLink ? cs(activeLink, ['color', 'font-weight']) : null;
  out.activeHref = activeLink ? activeLink.getAttribute('href') : null;

  const actions = document.querySelector('.header-actions');
  out.actions = rect(actions);
  out.actionsStyle = cs(actions, ['display', 'gap', 'column-gap', 'order', 'margin-left']);

  const hamburger = document.querySelector('.mobile-menu-toggle');
  out.hamburgerVisible = visible(hamburger);
  out.hamburger = rect(hamburger);
  out.hamburgerStyle = cs(hamburger, ['display', 'order', 'width', 'height', 'border-radius', 'border-width', 'background-color']);

  const langDesk = document.querySelector('.header-actions .language-switcher--desktop');
  const langMob = document.querySelector('.header-actions .language-switcher--mobile');
  out.langDesktopVisible = visible(langDesk);
  out.langMobileVisible = visible(langMob);
  const langVisible = visible(langDesk) ? langDesk : (visible(langMob) ? langMob : null);
  out.lang = rect(langVisible);
  const langItem = langVisible ? langVisible.querySelector('a.language-switcher-item') : null;
  out.langItemStyle = cs(langItem, ['color', 'background-color', 'font-size', 'min-width', 'min-height']);
  const langCurrent = langVisible ? langVisible.querySelector('.language-switcher-item.is-current') : null;
  out.langCurrentText = langCurrent ? langCurrent.textContent.trim() : null;
  out.langCurrentStyle = cs(langCurrent, ['color', 'background-color']);

  const search = document.querySelector('.header-search');
  out.searchVisible = visible(search);
  out.search = rect(search);
  out.searchStyle = cs(search, ['display', 'position', 'height', 'padding-left', 'border-radius', 'border-width', 'background-color']);
  const field = document.querySelector('.header-search .search-field');
  out.searchField = rect(field);
  out.searchFieldStyle = cs(field, ['width', 'height', 'padding-left', 'border-radius', 'font-size', 'background-color', 'color', 'border-width']);
  const icon = document.querySelector('.header-search .header-search-icon');
  out.searchIcon = rect(icon);
  out.searchIconStyle = cs(icon, ['position', 'left', 'top', 'transform', 'color']);

  const cta = document.querySelector('.header-actions .header-cta');
  out.ctaVisible = visible(cta);
  out.cta = rect(cta);
  out.ctaStyle = cs(cta, ['background-color', 'color', 'font-size', 'font-weight', 'padding-left', 'padding-right', 'min-height', 'border-radius', 'box-shadow']);

  const compact = document.querySelector('.header-actions .header-cta-compact');
  out.compactVisible = visible(compact);
  out.compact = rect(compact);
  out.compactStyle = cs(compact, ['background-color', 'color', 'width', 'height', 'min-height', 'border-radius']);

  const kids = container ? Array.from(container.children) : [];
  out.rowChildren = kids.map((el) => {
    const s = getComputedStyle(el);
    return { cls: (el.className || '').split(' ')[0] || el.tagName.toLowerCase(), order: s.order, display: s.display, x: Math.round(el.getBoundingClientRect().x) };
  });

  out.headerThemeToggles = document.querySelectorAll('.site-header .theme-toggle, .main-header .theme-toggle').length;
  out.footerThemeToggles = document.querySelectorAll('.site-footer .theme-toggle, .footer-theme .theme-toggle').length;

  out.theme = document.documentElement.getAttribute('data-theme');
  out.preference = document.documentElement.getAttribute('data-theme-preference');
  out.stylesheets = Array.from(document.styleSheets)
    .map((s) => (s.href || '').split('/').pop().split('?')[0])
    .filter((n) => n && n.endsWith('.css'));
  out.docScrollWidth = document.documentElement.scrollWidth;
  out.docClientWidth = document.documentElement.clientWidth;
  return out;
}
"""

DRAWER_JS = r"""
() => {
  const px = (v) => Math.round(parseFloat(v) * 100) / 100;
  const rect = (el) => { if (!el) return null; const r = el.getBoundingClientRect(); return { x: px(r.x), w: px(r.width), h: px(r.height) }; };
  const content = document.querySelector('#mobile-menu .mobile-menu-content');
  const drawerSearch = document.querySelector('.mobile-menu-search-field');
  const cta = document.querySelector('.mobile-menu-cta');
  const navLink = document.querySelector('.mobile-menu li a');
  const overlay = document.querySelector('#mobile-menu');
  return {
    overlayVisible: overlay ? getComputedStyle(overlay).display !== 'none' : false,
    content: rect(content),
    contentBg: content ? getComputedStyle(content).backgroundColor : null,
    search: rect(drawerSearch),
    searchFontSize: drawerSearch ? getComputedStyle(drawerSearch).fontSize : null,
    cta: rect(cta),
    ctaBg: cta ? getComputedStyle(cta).backgroundColor : null,
    ctaColor: cta ? getComputedStyle(cta).color : null,
    navLink: rect(navLink),
    navLinkFontSize: navLink ? getComputedStyle(navLink).fontSize : null,
    navLinkColor: navLink ? getComputedStyle(navLink).color : null,
  };
}
"""


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument("--base-url", default="http://localhost:8080")
    ap.add_argument("--out", default="/tmp/header-probe.json")
    ap.add_argument("--single-post", action="store_true", help="also probe a blog post and a guide single")
    ap.add_argument("--drawer", action="store_true", help="also measure the mobile drawer at 390px")
    ap.add_argument("--fonts", action="store_true", help="wait for web fonts + network idle before measuring")
    ap.add_argument("--routes", default="", help="comma separated route names to probe (default: all)")
    args = ap.parse_args()

    host = (urlparse(args.base_url).hostname or "").lower()
    if any(h in host for h in PRODUCTION_HOSTS):
        print("refusing to probe a production host", file=sys.stderr)
        return 2

    results = []
    with sync_playwright() as p:
        browser = p.chromium.launch()
        for width, height, vp_name in VIEWPORTS:
            for theme in ("light", "dark"):
                ctx = browser.new_context(viewport={"width": width, "height": height})
                ctx.add_init_script("try{localStorage.setItem('conexao-theme', '%s');}catch(e){}" % theme)
                page = ctx.new_page()
                routes = list(ROUTES)
                if args.routes:
                    wanted = {r.strip() for r in args.routes.split(",") if r.strip()}
                    routes = [r for r in routes if r[0] in wanted]
                if args.single_post and width == 1440:
                    page.goto(args.base_url + "/blog/", wait_until="domcontentloaded")
                    href = page.evaluate(
                        "() => { const a = document.querySelector('.post-card a[href], .archive-card a[href], article a[href]'); return a ? a.getAttribute('href') : null; }"
                    )
                    if href:
                        routes.append(("blog-single", urlparse(href).path))
                    page.goto(args.base_url + "/guias/", wait_until="domcontentloaded")
                    href = page.evaluate(
                        "() => { const a = document.querySelector('.archive-card a[href], article a[href]'); return a ? a.getAttribute('href') : null; }"
                    )
                    if href:
                        routes.append(("guia-single", urlparse(href).path))
                for name, path in routes:
                    if args.fonts:
                        page.goto(args.base_url + path, wait_until="networkidle")
                        page.evaluate("document.fonts.ready")
                        page.wait_for_timeout(200)
                    else:
                        page.goto(args.base_url + path, wait_until="domcontentloaded")
                        page.wait_for_timeout(120)
                    data = page.evaluate(JS_MEASURE)
                    data.update({"route": name, "path": path, "viewport": vp_name,
                                 "width": width, "requestedTheme": theme})
                    results.append(data)
                if args.drawer and width == 390:
                    for name, path in (("home", "/"), ("cursos", "/cursos/")):
                        page.goto(args.base_url + path, wait_until="domcontentloaded")
                        if page.locator(".mobile-menu-toggle").count():
                            page.locator(".mobile-menu-toggle").first.click()
                            page.wait_for_timeout(400)
                            results.append({"route": name + "-drawer", "path": path, "viewport": vp_name,
                                            "width": width, "requestedTheme": theme,
                                            "drawer": page.evaluate(DRAWER_JS)})
                            page.keyboard.press("Escape")
                            page.wait_for_timeout(300)
                ctx.close()
        browser.close()

    with open(args.out, "w") as fh:
        json.dump(results, fh, indent=1)

    print(f"{'viewport':13s} {'theme':5s} {'route':13s} {'hdrH':>5s} {'contW':>6s} {'logo':>9s} "
          f"{'navfs':>6s} {'gap':>4s} {'act':>4s} {'search':>6s} {'cta':>4s} {'active':>10s}")
    for r in results:
        if r.get("drawer"):
            continue
        logo = r.get("logo") or {}
        link = r.get("linkStyle") or {}
        navs = r.get("navStyle") or {}
        act = r.get("activeStyle") or {}
        print(f"{r['viewport']:13s} {r['theme']:5s} {r['route']:13s} "
              f"{(r.get('mainHeader') or {}).get('h', '-'):>5} "
              f"{(r.get('container') or {}).get('w', '-'):>6} "
              f"{str(int(logo.get('w', 0))) + 'x' + str(int(logo.get('h', 0))):>9s} "
              f"{str(link.get('font-size', '-')):>6s} {str(navs.get('gap', '-')):>4s} "
              f"{('y' if r.get('ctaVisible') else 'n'):>4s} "
              f"{('y' if r.get('searchVisible') else 'n'):>6s} "
              f"{str(r.get('activeText') or '-')[:9]:>10s} {str(act.get('color', '-'))[:9]:>9s}")
    print(f"\nwrote {len(results)} measurements to {args.out}")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
