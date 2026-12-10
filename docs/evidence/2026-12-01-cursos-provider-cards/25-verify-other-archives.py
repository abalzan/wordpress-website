import json
from playwright.sync_api import sync_playwright

out = {}
with sync_playwright() as pw:
    br = pw.chromium.launch()
    for path in ("/eventos/", "/guias/", "/blog/", "/lazer/"):
        ctx = br.new_context(viewport={"width": 1440, "height": 900})
        page = ctx.new_page()
        page.goto("http://localhost:8080" + path, wait_until="load")
        page.wait_for_timeout(400)
        out[path] = page.evaluate("""() => {
            const g = document.querySelector('.events-grid, .archive-grid');
            if (!g) return null;
            const cs = getComputedStyle(g);
            return {grid: cs.gridTemplateColumns, gap: cs.gap,
                    cards: g.children.length,
                    firstCardClass: g.children[0] ? g.children[0].className : null,
                    radius: g.children[0] ? getComputedStyle(g.children[0]).borderRadius : null};
        }""")
        ctx.close()
    br.close()
print(json.dumps(out, indent=2))
