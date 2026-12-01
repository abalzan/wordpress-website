import json, sys
from playwright.sync_api import sync_playwright

BASE = "http://localhost:8080"
out = {}

with sync_playwright() as pw:
    browser = pw.chromium.launch()
    ctx = browser.new_context(viewport={"width": 1280, "height": 900})
    page = ctx.new_page()

    # 1. default archive
    page.goto(BASE + "/cursos/", wait_until="load")
    page.wait_for_timeout(500)
    out["initial_cards"] = page.locator(".provider-card").count()
    out["links"] = page.eval_on_selector_all(
        ".provider-card-link",
        "els => els.map(e => ({href: e.getAttribute('href'), target: e.getAttribute('target'), rel: e.getAttribute('rel')}))")
    out["empty_p"] = page.eval_on_selector_all(
        ".provider-card p", "els => els.filter(e => !e.textContent.trim()).length")
    out["desc_paragraphs"] = page.locator(".provider-card .provider-card-excerpt").count()
    out["filter_links"] = page.eval_on_selector_all(
        ".providers-filter-bar .events-filter-link",
        "els => els.map(e => ({t: e.textContent.trim(), href: e.getAttribute('href'), cur: e.getAttribute('aria-current')}))")

    # 2. infinite scroll: scroll to the bottom and wait for appended cards
    before = page.locator(".provider-card").count()
    for _ in range(6):
        page.evaluate("() => window.scrollTo(0, document.body.scrollHeight)")
        page.wait_for_timeout(900)
    after = page.locator(".provider-card").count()
    out["infinite_scroll"] = {"before": before, "after": after,
                              "url": page.url,
                              "sentinel": page.locator(".infinite-scroll__sentinel").count()}

    # 3. category filter
    page.goto(BASE + "/cursos/?categoria=cursos-online", wait_until="load")
    page.wait_for_timeout(400)
    out["filter"] = {
        "url": page.url,
        "cards": page.locator(".provider-card").count(),
        "categories": page.eval_on_selector_all(
            ".provider-card-category", "els => [...new Set(els.map(e => e.textContent.trim()))]"),
        "active": page.eval_on_selector_all(
            ".events-filter-link.is-active", "els => els.map(e => e.textContent.trim())"),
        "desc_paragraphs": page.locator(".provider-card .provider-card-excerpt").count(),
    }

    # 4. pagination page 2
    resp = page.goto(BASE + "/cursos/page/2/", wait_until="load")
    page.wait_for_timeout(400)
    out["page2"] = {
        "status": resp.status,
        "cards": page.locator(".provider-card").count(),
        "desc_paragraphs": page.locator(".provider-card .provider-card-excerpt").count(),
        "empty_p": page.eval_on_selector_all(".provider-card p", "els => els.filter(e => !e.textContent.trim()).length"),
        "pagination": page.locator(".conexao-pagination").count(),
    }
    page.screenshot(path="/tmp/cursos-after/page2-1280.png", full_page=False)

    # 5. EN archive (B2)
    resp = page.goto(BASE + "/en/cursos/", wait_until="load")
    page.wait_for_timeout(400)
    out["en"] = {
        "status": resp.status,
        "url": page.url,
        "cards": page.locator(".provider-card").count(),
        "categories": page.eval_on_selector_all(
            ".provider-card-category", "els => [...new Set(els.map(e => e.textContent.trim()))]"),
        "desc_paragraphs": page.locator(".provider-card .provider-card-excerpt").count(),
        "desc_sample": page.eval_on_selector_all(
            ".provider-card-excerpt", "els => els.slice(0,2).map(e => e.textContent.trim())"),
        "empty_p": page.eval_on_selector_all(".provider-card p", "els => els.filter(e => !e.textContent.trim()).length"),
    }
    page.screenshot(path="/tmp/cursos-after/en-1280.png", full_page=False)

    browser.close()

print(json.dumps(out, indent=2, ensure_ascii=False))
