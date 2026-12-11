#!/usr/bin/env python3
"""Drive the production Christmas landing-page seed in a headed browser.

The operator logs in manually (WordPress.com SSO / 2FA / Jetpack Protect
stay with them — automated sign-in is blocked by the site); this script
then, in the SAME session:
  1. uploads dist/conexao-commemorative.zip (1.2.0, update in place);
  2. opens Tools -> Christmas Landing Pages Seed and captures the dry-run plan;
  3. downloads the pre-write JSON snapshot to the evidence folder;
  4. clicks Apply (create-missing-only) and captures the result;
  5. re-opens the screen and captures the verification table;
  6. checks /natal/ and /en/christmas/ over HTTP.

Writes ONLY through the landing seed screen's own nonce+capability handlers.
Prints no credentials. Exit 0 only when every step's evidence was captured.
"""
import json
import pathlib
import re
import sys
import time

from playwright.sync_api import sync_playwright

BASE = "https://conexaobr.ie"
ROOT = pathlib.Path(__file__).resolve().parents[3]
ZIP_PATH = ROOT / "dist" / "conexao-commemorative.zip"
OUT = pathlib.Path(__file__).resolve().parent
SEED_PAGE = f"{BASE}/wp-admin/tools.php?page=conexao-commemorative-landing-seed"


def text_of(page):
    return re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", page.content()))


def wait_logged_in(page):
    print("Waiting for manual login (complete the WordPress.com login in the browser)...", flush=True)
    for _ in range(240):
        if "wp-login.php" not in page.url and "wordpress.com/log-in" not in page.url:
            return True
        time.sleep(5)
    return False


def main():
    if not ZIP_PATH.exists():
        print(f"FAIL: ZIP missing: {ZIP_PATH}", file=sys.stderr)
        return 2

    with sync_playwright() as p:
        ctx = p.chromium.launch_persistent_context(
            "/tmp/conexao-prod-profile",
            headless=False,
            args=["--window-size=1400,1000", "--start-maximized"],
        )
        page = ctx.pages[0] if ctx.pages else ctx.new_page()
        page.goto(f"{BASE}/wp-login.php?jetpack-sso-show-default-form=1", wait_until="domcontentloaded", timeout=90000)
        page.bring_to_front()
        page.wait_for_timeout(2000)
        page.screenshot(path=str(OUT / "probe-login-window.png"))
        if not wait_logged_in(page):
            print("FAIL: login not completed within 20 minutes", file=sys.stderr)
            ctx.close()
            return 2
        print(f"Logged in. URL: {page.url[:120]}", flush=True)

        # 1. Upload plugin ZIP (update in place).
        page.goto(f"{BASE}/wp-admin/plugin-install.php?tab=upload", wait_until="domcontentloaded", timeout=90000)
        page.set_input_files("input[type=file]", str(ZIP_PATH))
        page.click("#install-plugin-submit")
        page.wait_for_load_state("domcontentloaded", timeout=120000)
        body = text_of(page)
        print("upload_result:", "Plugin updated successfully" in body or "updated successfully" in body.lower(), flush=True)
        (OUT / "02-upload-result.txt").write_text(body[:4000], encoding="utf-8")

        # 2. Seed screen: dry-run plan (render is the dry run; also click Preview).
        page.goto(SEED_PAGE, wait_until="domcontentloaded", timeout=90000)
        plan_text = text_of(page)
        (OUT / "03-production-dry-run.txt").write_text(plan_text[:8000], encoding="utf-8")
        print("seed_page_title_ok:", "Christmas Landing Pages Seed" in plan_text, flush=True)

        page.get_by_role("button", name=re.compile("Preview")).first.click()
        page.wait_for_load_state("domcontentloaded", timeout=90000)
        print("after_preview_url:", page.url[:160], flush=True)

        # 3. Snapshot download (pre-write).
        with page.expect_download(timeout=60000) as dl:
            page.get_by_role("button", name=re.compile("Download pre-write snapshot")).first.click()
        download = dl.value
        snap_path = OUT / "04-production-pre-write-snapshot.json"
        download.save_as(str(snap_path))
        snap = json.loads(snap_path.read_text(encoding="utf-8"))
        print(f"snapshot_pages: {list((snap.get('pages') or {}).keys())}", flush=True)

        # 4. Apply.
        page.get_by_role("button", name=re.compile("Apply — create missing landing pages")).first.click()
        page.wait_for_load_state("domcontentloaded", timeout=120000)
        applied_text = text_of(page)
        (OUT / "05-production-apply-result.txt").write_text(applied_text[:8000], encoding="utf-8")
        print("after_apply_url:", page.url[:160], flush=True)
        print("applied_notice:", "Applied:" in applied_text, flush=True)

        # 5. Verification capture (fresh render after apply).
        page.goto(SEED_PAGE, wait_until="domcontentloaded", timeout=90000)
        verify_text = text_of(page)
        (OUT / "06-production-verification.txt").write_text(verify_text[:12000], encoding="utf-8")

        # 6. HTTP checks.
        for label, path in (("natal", "/natal/"), ("christmas-en", "/en/christmas/")):
            page.goto(f"{BASE}{path}", wait_until="domcontentloaded", timeout=90000)
            page.wait_for_timeout(1500)
            html = page.content()
            print(f"{label}: journey={'ce-christmas-journey' in html} status_url={page.url[:80]}", flush=True)
            (OUT / f"07-production-{label}.html").write_text(html[:20000], encoding="utf-8")

        ctx.close()
    print("DONE", flush=True)
    return 0


if __name__ == "__main__":
    sys.exit(main())
