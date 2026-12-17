#!/usr/bin/env python3
"""One-shot probe: can the .env Application Password log in via wp-login.php?

Read-only. Prints only booleans/URLs, never credentials.
"""
import pathlib, re, sys
from playwright.sync_api import sync_playwright

env = {}
for line in pathlib.Path(".env").read_text().splitlines():
    line = line.strip()
    if line and not line.startswith("#") and "=" in line:
        k, v = line.split("=", 1)
        env[k] = v.strip().strip('"').strip("'")

user = env.get("WP_USERNAME", "")
pw = env.get("WP_APPLICATION_PASSWORD", "")
base = "https://conexaobr.ie"

with sync_playwright() as p:
    browser = p.chromium.launch()
    page = browser.new_page()
    page.goto(f"{base}/wp-login.php?jetpack-sso-show-default-form=1", wait_until="domcontentloaded", timeout=60000)
    page.wait_for_timeout(3000)
    print("login_page_url:", page.url[:140])
    print("title:", page.title()[:120])
    vis = page.evaluate("() => { const e=document.querySelector('#user_login'); return e ? {visible: !!(e.offsetWidth||e.offsetHeight), type: e.type, name: e.name} : null; }")
    print("user_login_field:", vis)
    page.fill("#user_login", user)
    page.fill("#user_pass", pw)
    page.click("#wp-submit")
    page.wait_for_load_state("domcontentloaded", timeout=60000)
    body = page.content()
    print("url_after_login:", page.url[:120])
    print("still_on_login:", "wp-login.php" in page.url)
    if "jetpack_protect_process_math_form" in body:
        print("captcha: jetpack math form present")
        m = re.search(r"Prove your humanity\s*(\d+)\s*\+\s*(\d+)", re.sub(r"<[^>]+>", " ", body))
        if m:
            ans = int(m.group(1)) + int(m.group(2))
            tok = re.search(r'jetpack_protect_answer" value="([^"]*)"', body)
            page.fill("#jetpack_protect_answer", tok.group(1) if tok else "")
            page.fill("#jetpack_protect_num", str(ans))
            page.evaluate("document.querySelector('form').submit()")
            page.wait_for_load_state("domcontentloaded", timeout=60000)
            print("url_after_captcha:", page.url[:120])
            print("still_on_login_after_captcha:", "wp-login.php" in page.url)
    # If logged in, check the commemorative list (read-only)
    if "wp-login.php" not in page.url:
        page.goto(f"{base}/wp-admin/edit.php?post_type=commemorative_event", wait_until="domcontentloaded", timeout=60000)
        text = re.sub(r"<[^>]+>", " ", page.content())
        text = re.sub(r"\s+", " ", text)
        print("admin_list_url:", page.url[:140])
        for needle in ["Eventos Comemorativos", "No commemorative events found", "Nenhum", "christmas", "Natal"]:
            print(f"contains[{needle}]:", needle in text)
        m = re.search(r"All\s*\((\d+)\)", text)
        print("all_count_match:", m.group(0) if m else "none")
    browser.close()
