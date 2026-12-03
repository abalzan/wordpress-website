import json
from playwright.sync_api import sync_playwright

JS = r"""
() => {
  const card = document.querySelector('.provider-card');
  const cs = (sel) => { const e = card.querySelector(sel); return e ? getComputedStyle(e) : null; };
  const rgb = (s) => (s.match(/\d+(\.\d+)?/g) || []).slice(0,3).map(Number);
  const cardCs = getComputedStyle(card);
  const body = cs('.provider-card-body');
  const cat = cs('.provider-card-category');
  const title = cs('.provider-card-title');
  const exc = cs('.provider-card-excerpt');
  const det = cs('.provider-card-detail');
  const cta = cs('.provider-card-cta');
  const logo = cs('.provider-card-logo');
  const foot = getComputedStyle(card.querySelector('.provider-card-footer'));
  const cardBg = rgb(cardCs.backgroundColor);
  return {
    theme: document.documentElement.getAttribute('data-theme'),
    cardBg,
    bodyBg: rgb(body.backgroundColor).length === 3 && body.backgroundColor !== 'rgba(0, 0, 0, 0)' ? rgb(body.backgroundColor) : cardBg,
    catFg: rgb(cat.color), catBg: rgb(cat.backgroundColor),
    titleFg: rgb(title.color),
    excFg: rgb(exc.color),
    detFg: rgb(det.color),
    ctaFg: rgb(cta.color), ctaBg: cta.backgroundColor,
    logoBg: rgb(logo.backgroundColor),
    divider: foot.borderTopColor,
  };
}
"""

def lum(c):
    def f(v):
        v = v / 255
        return v / 12.92 if v <= 0.03928 else ((v + 0.055) / 1.055) ** 2.4
    r, g, b = [f(x) for x in c]
    return 0.2126 * r + 0.7152 * g + 0.0722 * b

def ratio(a, b):
    la, lb = lum(a), lum(b)
    hi, lo = max(la, lb), min(la, lb)
    return round((hi + 0.05) / (lo + 0.05), 2)

res = {}
with sync_playwright() as pw:
    br = pw.chromium.launch()
    for theme in ("light", "dark"):
        ctx = br.new_context(viewport={"width": 1440, "height": 900})
        page = ctx.new_page()
        if theme == "dark":
            page.add_init_script("localStorage.setItem('conexao-theme','dark')")
        page.goto("http://localhost:8080/cursos/", wait_until="load")
        page.wait_for_timeout(400)
        d = page.evaluate(JS)
        out = {"theme": d["theme"], "computed": d, "contrast": {
            "description vs card": ratio(d["excFg"], d["cardBg"]),
            "title vs card": ratio(d["titleFg"], d["cardBg"]),
            "category vs badge": ratio(d["catFg"], d["catBg"]),
            "location vs card": ratio(d["detFg"], d["cardBg"]),
            "cta vs card": ratio(d["ctaFg"], d["cardBg"]),
        }}
        res[theme] = out
        ctx.close()
    br.close()
print(json.dumps(res, indent=2))
