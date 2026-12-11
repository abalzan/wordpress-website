# Report — Christmas "One Christmas, Two Skies" experience enhancement

| | |
|---|---|
| **Stage / task name** | Make the existing Christmas commemorative system visible: compact homepage band after popup dismissal, restrained ambient, chaptered landing narrative, production landing pages |
| **Date** | 2026-12-10 |
| **Author / agent** | AI agent (Copilot SDK in VS Code) |
| **Branch** | `comemorative-events` |
| **Start SHA** | `4304614d4b38c9624ed44f503fe4f794149b5185` (clean tree; 3 pre-existing stashes untouched) |
| **Final SHA** | `4304614` — **no commit was made by this task** (not authorised) |
| **Working tree at finish** | dirty, entirely by this task: 23 modified + 4 new paths (see §3) |
| **Skills followed** | `wp-commemorative-event` (primary), `wp-add-admin-screen`, `wp-content-change`, `wp-production-operations`, `wp-testing`, `wp-update-docs` |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md`, `docs/commemorative-events.md`, `docs/commemorative-content.md`, `docs/plugins/conexao-commemorative.md`, `docs/themes/conexao-br-irlanda.md`, `docs/testing.md`, `docs/routing.md`, `docs/releases.md` |

## 1. Scope completed

1. **Audit (§12)** — the complete Christmas implementation was traced end to
   end and probed live, locally and in production (read-only).
2. **Homepage band** — after a tab-session dismissal of the welcome popup, a
   compact band (shared star, heading, invitation line, same CTA, no artwork)
   is now visible in the flow under the hero content. Visible ONLY in the
   `dismissed` state; every other state (no-JS, `pending`, `open`, `fallback`,
   signed preview) is unchanged. The popup itself is untouched.
3. **Ambient restraint** — removed the hero snowfall + star-twinkle infinite
   overlays and reduced the ambient factory to the shared star only (shared
   scheduler, calm energy 60–120 s / cap 3 unchanged). Also fixed the journey
   star pulse to fire when the thread star itself becomes visible (it
   previously fired unseen below the fold).
4. **Landing chapters** — the existing journey/threads/closing composition now
   carries the five-chapter narrative (Ch.1 Two Countries Two Skies, Ch.2
   Under the Brazilian Sky, Ch.3 Under the Irish Sky, Ch.4 Where Our
   Traditions Meet, Ch.5 One Christmas One Star) with the approved closing
   message, PT + EN, server-rendered.
5. **Production landing seed screen** — new `Conexao_Commemorative_Landing_Admin`
   (Tools → Christmas Landing Pages Seed): Preview → Snapshot → Apply →
   Verify, `manage_options` + per-action nonces, create-missing-only,
   conflict-refusing, run-audited. Plugin bumped 1.1.0 → 1.2.0; ZIP rebuilt
   (`dist/conexao-commemorative.zip`) and release manifest regenerated.
6. **Docs** — brief (§1.2), events doc, theme internals, plugin doc and
   scripts inventory updated; `.pot` catalogues regenerated; registry docs
   regenerated.

## 2. Scope NOT completed

| Not done | Why |
|---|---|
| **Production deploy + landing-page creation** | Automated wp-admin sign-in is blocked by Jetpack Protect ("Sign-in blocked") and WordPress.com SSO shows a human check. The headed drive script is ready at `docs/evidence/2026-12-10-christmas-two-skies/production-landing-drive.py` — run it, log in manually, and it uploads the ZIP, previews, snapshots, applies and verifies. Until then production `/natal/` stays 404 and the popup CTA falls back to `/eventos/`. |
| Theme deploy to production | Separate release; the production popup already resolves its CTA to `/natal/` once the pages exist. The band/chapters/restraint ship with the next theme release. |
| No commit/push | Not authorised. |
| Landing-dispatch browser script | Refused to run without a minted signed-preview cookie/nonce in the environment (by design); the in-process landing suite (99 assertions) covers dispatch precedence. |
| WebKit/Safari | Chromium only (Playwright default here). |
| HTTP acceptance layer | Not run in this session; browser + in-process evidence substituted. Recorded as a limitation, not a pass. |

## 3. Files added / modified / deleted

**4 added, 23 modified, 0 deleted** (plus generated registry regions in 4 docs).

| Path | Change | Note |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/template-parts/commemorative/christmas/hero.php` | modified | Compact band node + invitation copy; snowfall/twinkle divs removed |
| `wp-content/themes/conexao-br-irlanda/assets/css/presentations/christmas.css` | modified | Band styles (dismissed-only); §8b/§8c/§8d overlays removed; chapter kickers; pulse selector extended to thread star |
| `wp-content/themes/conexao-br-irlanda/assets/js/presentations/christmas/christmas.js` | modified | Ambient factory → star only; pulse observed on the thread star |
| `wp-content/themes/conexao-br-irlanda/template-parts/commemorative/christmas/ambient.php` | modified | Star asset only |
| `wp-content/themes/conexao-br-irlanda/template-parts/commemorative/christmas/journey.php` | modified | Chapter 1–3 labels |
| `wp-content/themes/conexao-br-irlanda/template-parts/commemorative/christmas/landing.php` | modified | Chapter 4–5 labels + closing message |
| `wp-content/themes/conexao-br-irlanda/tests/test-commemorative-christmas-welcome.php` | modified | Band contract (156 assertions) |
| `wp-content/themes/conexao-br-irlanda/tests/test-commemorative-christmas-journey.php` | modified | Chapters + star-only ambient (102) |
| `wp-content/themes/conexao-br-irlanda/tests/test-commemorative-landing-page.php` | modified | Chapter/closing assertions PT+EN (99) |
| `wp-content/themes/conexao-br-irlanda/languages/conexao-br-irlanda.pot` | modified | Regenerated |
| `wp-content/plugins/conexao-commemorative/includes/class-conexao-commemorative-landing-admin.php` | **added** | Production landing seed screen |
| `wp-content/plugins/conexao-commemorative/tests/test-commemorative-landing-admin.php` | **added** | New suite (30 assertions) |
| `wp-content/plugins/conexao-commemorative/conexao-commemorative.php` | modified | Require + version 1.2.0 |
| `wp-content/plugins/conexao-commemorative/includes/class-conexao-commemorative.php` | modified | Boot landing admin |
| `wp-content/plugins/conexao-commemorative/languages/conexao-commemorative.pot` | modified | Regenerated |
| `tests/node/christmas-micro-animations.test.js` | modified | Pulse targets thread star |
| `tests/browser/verify-christmas-micro-animations-browser.py` | modified | Pulse observes thread star |
| `docs/commemorative-content.md` | modified | §1.2 brief |
| `docs/commemorative-events.md` | modified | §2 welcome bullet |
| `docs/themes/conexao-br-irlanda.md` | modified | Christmas welcome rows |
| `docs/plugins/conexao-commemorative.md` | modified | Landing seed section |
| `scripts/README.md` | modified | Production path note |
| `docs/architecture.md`, `docs/plugins/README.md`, `docs/project-inventory.md` | modified | Generated registry regions (version) |
| `docs/plans/2026-12-10-christmas-two-skies-experience.md` | **added** | Task plan |
| `docs/reports/2026-12-10-christmas-two-skies-experience.md` | **added** | This report |
| `docs/evidence/2026-12-10-christmas-two-skies/` | **added** | Browser JSON + key screenshots + drive script |

Nothing outside the theme Christmas package, the commemorative plugin, tests
and docs changed. The engine (resolver/schedule/cache/preview/migration) is
byte-identical.

## 4. Runtime impact

**Yes — presentation change, requested and intended. No scheduling/data change.**

1. Homepage (Christmas window only): popup unchanged; after dismissal the
   compact band shows. No-JS visitors still get the fallback card. Signed
   preview still leaves nothing inline.
2. Ambient: one golden star at a time (was: star/snowflake/holly/bell/gift
   rotation + infinite hero snowfall/twinkle). Fewer animations, less motion.
3. Landing: chapter labels + new closing sentence; structure, modules and
   no-JS behaviour unchanged.
4. Plugin 1.2.0 adds one admin screen; no front-end behaviour change.

## 4a. Scope integrity

| Check | Result |
|---|---|
| No production write/deploy/activation | **confirmed** — production was only read (HTTP probes + blocked login attempts); no ZIP uploaded, no page created |
| No production content/Polylang/DB change | **confirmed** |
| No Flutter/mobile repository accessed | **confirmed** |
| No secrets committed | **confirmed** — credentials read from `.env` at runtime only; evidence contains none |
| No new engine/resolver/scheduler/plugin/package/placement/route/CPT/meta/endpoint/timer | **confirmed** |

## 5. Content / data impact

Local: none persisted (suites' own temp records aside; the landing-admin
suite creates pages only if missing and removes only its own). Production:
**none yet** — see §2. When applied: at most 2 pages created via the screen.

## 6. Polylang impact

- PT immutable: yes — no existing PT record written anywhere.
- New copy is locale-branched (`conexao_current_locale()`), PT and EN written
  separately; verified in-process (welcome/journey/landing suites) and in
  Chromium (PT + EN band screenshots).
- Landing pages (when created): PT canonical + linked EN via the screen.

## 7. Route / HTTP impact

None in code. Production gains `/natal/` + `/en/christmas/` when the screen
is applied (already the designed routes; live locally). Sitemap exclusion
unchanged.

## 8. Test results (real numbers)

| Layer | Command | Result |
|---|---|---|
| Plugin PHP | `./scripts/run-tests.sh --only conexao-commemorative --php` | **9 suites, 376 passed, 0 failed** (incl. new landing-admin: 30) |
| Theme PHP | `./scripts/run-tests.sh --only conexao-br-irlanda --php` | 78 suites: **64 passed, 14 failed** — identical failure set to the pre-change baseline (64/14, 175 assertion failures both runs; see §9). Christmas suites: welcome **156/0**, journey **102/0**, landing **99/0** (baseline 145/88/87) |
| Scripts | `./scripts/run-tests.sh --scripts` | **22 suites, 22 passed, 0 failed** |
| Lint | `./scripts/lint.sh` | **OK** (syntax + PHPCS baseline + PHPStan clean) |
| Registry | `php scripts/generate-registry-docs.php --check` | OK (11 plugins, 20 regions) |
| Permanent gates | `python3 scripts/verify-permanent-gates.py` (full test env) | 13/15 pass; 2 fail = baseline (see §9) |
| Browser welcome | `verify-christmas-welcome-browser.py` | PASS except the 6 out-of-window assertions, which fail because today (10 Dec) Christmas IS in window — the script's Phase A assumes an off-season date. All modal/dismissal/preview/no-JS/reduced-motion rows pass |
| Browser signature | `verify-christmas-signature-browser.py` | **PASS, 0 failures** (PT+EN, 320/390/768/1366, reduced motion) |
| Browser micro-animations | `verify-christmas-micro-animations-browser.py` | **PASS, 0 failures** (after the pulse fix) |
| Browser landing-dispatch | `verify-christmas-landing-dispatch-browser.py` | **BLOCKED** — needs minted preview cookie/nonce env (by design) |
| Node runtime | `node --test tests/node/christmas-micro-animations.test.js` | 14 pass, 0 fail |
| Production read-only | `scripts/verify-deploy.py --site https://conexaobr.ie` | 42 passed, 0 failed |

Visitor-journey coverage: first visit (popup opens — screenshot), dismissal
(band visible PT+EN — screenshots), CTA (→ `/natal/` locally), direct landing
access (PT+EN screenshots), language switch (separate PT/EN copy asserted),
mobile 390px + 320px (signature script), no-JS (fallback visible, band
hidden), reduced motion (signature + micro-animations scripts), off-window
(in-process suites with injected clocks; landing stays archival).

## 9. Baseline comparison

Pre-existing failures, **unchanged by this task** (verified by stashing all
changes and re-running): 14 theme suites (EN translation/completeness,
jobs slug, leisure location, stage41 REST, homepage shortcuts, polylang
foundation, stage32/33/45) + `test-commemorative-gate-assets.php` (4
violations: its "no-event" plan uses the real clock, and 10 Dec is inside
the Christmas window, so assets legitimately load — date-dependent, not a
regression) + permanent gates `translation_completeness` (guide EN missing)
and `commemorative_no_asset_without_event` (same date cause). Assertion
totals: baseline 5176 passed / 175 failed → after: 5213 passed / 175 failed
(+37 net new passing assertions, zero new failures).

## 10. Remaining admin configuration / deployment

1. Run `python3 docs/evidence/2026-12-10-christmas-two-skies/production-landing-drive.py`
   (headed Chromium; log in manually when prompted). It uploads
   `dist/conexao-commemorative.zip` (1.2.0), then Tools → Christmas Landing
   Pages Seed → Preview → Snapshot → Apply → Verify, and checks
   `/natal/` + `/en/christmas/`.
2. Or manually: Plugins → Add New → Upload `dist/conexao-commemorative.zip`
   → Replace active → Tools → Christmas Landing Pages Seed → Preview →
   Download snapshot → Apply.
3. Theme release (band/chapters/restraint) ships with the next theme deploy;
   until then production keeps today's popup-only homepage (with the CTA
   fixed to `/natal/` once step 1 lands the pages).
4. Optional follow-up (separate change): migrate Christmas/New Year onto the
   shared welcome controller (behaviour-preserving refactor, per 2026-12-02).

## 11. Git state

Branch `comemorative-events`, HEAD `4304614` (unchanged). Worktree dirty with
exactly the §3 paths. Pre-existing stashes untouched. No commit/push/deploy
performed. `dist/` artifacts are git-ignored build output.

## 12. Audit answer — why only the popup was visible

1. **By design (homepage):** the Christmas hero markup renders once inside a
   CLOSED `<dialog>`; the parse-time guard hides the fallback (`pending`),
   `createWelcome()` opens the modal once per tab session, and dismissal hid
   the fallback too — "nothing inline after dismissal" was an asserted
   contract. The journey exists only on the landing page; the ambient layer
   is a hidden marker firing one decoration every 60–120 s (cap 3/session).
2. **Production data gap (the real defect):** `/natal/` and `/en/christmas/`
   pages do not exist in production (404 / redirect), so the popup CTA fell
   back to `/eventos/` and the landing experience was unreachable. The local
   seed script is CLI-only and production has no CLI — hence the new admin
   screen.
3. Not caused by: missing registrations (all three placements registered),
   route matching (dispatcher verified live), assets (all present), event
   resolution (record active 10–25 Dec), or cache (no staleness observed).

**Components reused:** engine + resolver, theme registry + dispatcher,
`createWelcome()` controller, shared ambient scheduler, journey tabs
controller, landing shell + module engine, star motif, two-skies artwork,
seed-admin pattern. **Created:** compact band node, chapter labels, landing
admin screen + suite, drive script. **Removed:** snowfall/twinkle overlays,
non-star ambient motifs.
