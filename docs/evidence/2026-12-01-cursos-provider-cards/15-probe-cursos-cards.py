import json, os, sys
from playwright.sync_api import sync_playwright

LABEL = sys.argv[1] if len(sys.argv) > 1 else "run"
BASE = sys.argv[2] if len(sys.argv) > 2 else "http://localhost:8080"
OUT = f"/tmp/cursos-{LABEL}"
os.makedirs(OUT, exist_ok=True)
WIDTHS = [320, 360, 375, 390, 430, 768, 1024, 1280, 1440]

JS = r"""
() => {
  const r = (el) => { if (!el) return null; const b = el.getBoundingClientRect();
    return {x: Math.round(b.x), y: Math.round(b.y), w: Math.round(b.width), h: Math.round(b.height)}; };
  const cards = [...document.querySelectorAll('.provider-card')];
  return {
    scrollWidth: document.scrollingElement.scrollWidth,
    clientWidth: document.scrollingElement.clientWidth,
    grid: (() => { const g = document.querySelector('.courses-page .events-grid');
      if (!g) return null; const cs = getComputedStyle(g);
      return {cols: cs.gridTemplateColumns, gap: cs.gap, rect: r(g)}; })(),
    cards: cards.map((c) => {
      const img = c.querySelector('.provider-card-logo-img');
      const titleEl = c.querySelector('.provider-card-title');
      let descParent = null, descText = '';
      const p = c.querySelector('.provider-card-excerpt');
      const probe = c.querySelector('h2, h3');
      if (p) { descParent = p.tagName.toLowerCase() + '.' + p.className; descText = p.textContent.trim().slice(0, 40); }
      else if (probe) { let n = probe.nextSibling;
        while (n) { if (n.nodeType === 3 && n.textContent.trim().length > 20) {
            descParent = 'TEXT_NODE_AFTER_' + probe.tagName.toLowerCase();
            descText = n.textContent.trim().slice(0, 40); break; }
          n = n.nextSibling; } }
      return {
        id: c.id, rect: r(c),
        radius: getComputedStyle(c).borderRadius,
        bg: getComputedStyle(c).backgroundColor,
        border: getComputedStyle(c).borderTopColor,
        shadow: getComputedStyle(c).boxShadow,
        logo: r(c.querySelector('.provider-card-logo')),
        logoBg: (() => { const l = c.querySelector('.provider-card-logo'); return l ? getComputedStyle(l).backgroundColor : null; })(),
        img: r(img), imgFit: img ? getComputedStyle(img).objectFit : null,
        imgNatural: img ? img.naturalWidth + 'x' + img.naturalHeight : null,
        imgSrc: img ? img.getAttribute('src').split('/').pop() : null,
        category: r(c.querySelector('.provider-card-category')),
        categoryText: (() => { const e = c.querySelector('.provider-card-category'); return e ? e.textContent.trim() : null; })(),
        title: r(titleEl), titleText: titleEl ? titleEl.textContent.trim() : null,
        titleTag: titleEl ? titleEl.tagName.toLowerCase() : null,
        descParent, descText, desc: r(c.querySelector('.provider-card-excerpt')),
        descClamp: (() => { const d = c.querySelector('.provider-card-excerpt'); return d ? getComputedStyle(d).webkitLineClamp : null; })(),
        footer: r(c.querySelector('.provider-card-footer')),
        meta: r(c.querySelector('.provider-card-meta')),
        cta: r(c.querySelector('.provider-card-cta')),
        bodyRect: r(c.querySelector('.provider-card-body')),
        emptyP: [...c.querySelectorAll('p')].filter((p) => !p.textContent.trim()).length,
        extraBreaks: c.querySelectorAll('.provider-card-body > br').length,
      };
    }),
  };
}
"""

report = {}
with sync_playwright() as pw:
    browser = pw.chromium.launch()
    for width in WIDTHS:
        for theme in ("light", "dark"):
            ctx = browser.new_context(viewport={"width": width, "height": 900}, device_scale_factor=1)
            page = ctx.new_page()
            if theme == "dark":
                page.add_init_script("localStorage.setItem('conexao-theme','dark')")
            page.goto(BASE + "/cursos/", wait_until="load")
            page.wait_for_timeout(400)
            page.evaluate("() => window.scrollTo(0, document.body.scrollHeight)")
            page.wait_for_timeout(600)
            page.evaluate("() => window.scrollTo(0, 0)")
            page.wait_for_timeout(300)
            data = page.evaluate(JS)
            data["theme"] = page.evaluate("() => document.documentElement.getAttribute('data-theme')")
            report[f"{theme}-{width}"] = data
            page.screenshot(path=f"{OUT}/{theme}-{width}.png", full_page=True)
            ctx.close()
    browser.close()

with open(f"{OUT}/measure.json", "w") as fh:
    json.dump(report, fh, indent=2, ensure_ascii=False)

for key, d in report.items():
    cards = d["cards"]
    print("\n== %s == theme=%s cards=%d sw/cw=%d/%d grid=%s" % (
        key, d.get("theme"), len(cards), d["scrollWidth"], d["clientWidth"],
        d["grid"]["cols"] if d["grid"] else None))
    print("   heights:", sorted({c["rect"]["h"] for c in cards}))
    print("   cta bottoms:", sorted({c["cta"]["y"] + c["cta"]["h"] for c in cards if c["cta"]}))
    print("   title tops:", sorted({c["title"]["y"] for c in cards if c["title"]}))
    print("   desc tops:", sorted({c["desc"]["y"] for c in cards if c["desc"]}))
    print("   desc parents:", sorted({str(c["descParent"]) for c in cards}))
    print("   empty p:", sorted({c["emptyP"] for c in cards}), "breaks:", sorted({c["extraBreaks"] for c in cards}))
    print("   img boxes:", sorted({(c["img"]["w"], c["img"]["h"]) for c in cards if c["img"]}))
    print("   logo boxes:", sorted({(c["logo"]["w"], c["logo"]["h"]) for c in cards if c["logo"]}))
