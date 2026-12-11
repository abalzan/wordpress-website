# Plan — Christmas "One Christmas, Two Skies" experience enhancement

| | |
|---|---|
| **Task title** | Make the existing Christmas commemorative system visible: compact homepage band after popup dismissal, restrained ambient, chaptered landing narrative, and the missing production landing pages |
| **Date** | 2026-12-10 |
| **Author / agent** | AI agent (Copilot SDK in VS Code) |
| **Branch** | `comemorative-events` |
| **Repository baseline (starting SHA)** | `4304614d4b38c9624ed44f503fe4f794149b5185` (clean tree; 3 pre-existing stashes untouched) |
| **Applicable skill(s)** | `wp-commemorative-event` (primary), `wp-add-admin-screen`, `wp-content-change`, `wp-production-operations`, `wp-testing`, `wp-update-docs` |
| **Plan status** | approved (user confirmed: compact band + production landing pages authorised 2026-12-10) |

## 1. Scope

Evolve the existing Christmas commemorative event from popup-only visibility
into the full "One Christmas, Two Skies" experience, reusing every existing
component:

1. **Homepage**: keep the welcome popup byte-for-byte in behaviour; after a
   tab-session dismissal, show a compact in-flow band (star, heading, one-line
   invitation, CTA to the landing page) instead of nothing. No-JS visitors keep
   the existing compact fallback card.
2. **Ambient**: restrain the Christmas package to the shared star only —
   remove the hero snowfall/twinkle overlays and the snowflake/holly/bell/gift
   ambient motifs. The shared scheduler, calm energy (60–120 s, cap 3) and
   reduced-motion behaviour are unchanged.
3. **Landing page**: give the existing journey/threads/closing composition an
   explicit five-chapter narrative (Two Countries Two Skies → Under the
   Brazilian Sky → Under the Irish Sky → Where Our Traditions Meet → One
   Christmas, One Star) with the user's closing message, PT + EN. No new
   modules, records or routes.
4. **Production**: add a wp-admin screen to `conexao-commemorative` that
   creates the missing `/natal/` + `/en/christmas/` landing pages
   (dry-run preview → JSON snapshot → idempotent apply → verify), deploy the
   plugin ZIP, apply it in production, and verify over HTTP.

## 2. Explicit non-goals

- No new engine, resolver, scheduler, plugin, package, placement, route, CPT,
  meta key, endpoint, activation path or timer.
- No change to the welcome popup's open/close/focus/scroll/preview contract,
  its dismissal key, or its copy/artwork.
- No change to the Christmas event record, schedule (fixed_annual 12-25,
  15-day lead-in → 10–25 December), priority or `_ce_*` meta.
- No interference with `new_year` or any other package; no migration of
  Christmas onto the shared welcome controller (separate behaviour-preserving
  refactor, per the 2026-12-02 report).
- No new landing modules or records; the five existing reuse-map modules stay.
- No production writes other than the two landing pages (plus the plugin ZIP
  upload that carries the admin screen). No theme deploy to production in
  this task — the theme change is verified locally and released separately;
  the production popup CTA already resolves to `/natal/` once the pages exist.

## 3. Relevant authoritative documents

`AGENTS.md`; `docs/engineering-standard.md` §0/§2/§3/§4.2/§5.2/§8/§9;
`docs/commemorative-events.md` (registry, dispatcher, welcome contract);
`docs/commemorative-content.md` §1.2 (Christmas seven-field brief) + §4
(calendar/watchlist); `docs/plugins/conexao-commemorative.md` (engine +
seed screen); `docs/themes/conexao-br-irlanda.md` (Christmas internals);
`docs/routing.md`; `docs/testing.md`; `docs/releases.md`; `scripts/README.md`.

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-commemorative-event` + `wp-add-admin-screen` + `wp-content-change` + `wp-production-operations` |
| **Its preconditions** | Audit first (done, §4); user decisions confirmed (compact band; production landing authorised); local stack inspected and reused (already running, healthy) |
| **Its guardrails that bind this task** | Reuse registry/dispatcher/scheduler; page-owned landing precedence; preview persists nothing; no public activation; zero commemorative bytes without an event (landing exception scoped); PT immutable; dry-run-first content writes |
| **Its verification commands** | `./scripts/run-tests.sh --only conexao-br-irlanda --php`, `./scripts/run-tests.sh --only conexao-commemorative --php`, `./scripts/run-tests.sh --scripts`, `./scripts/lint.sh`, browser scripts under `tests/browser/verify-christmas-*.py` |
| **Its evidence location** | `docs/evidence/2026-12-10-christmas-two-skies/` |

## 4. Current-state findings (verified 2026-12-10)

- **Registry complete.** `christmas` is `implemented` with all three
  placements (`homepage_hero`, `site_wide_ambient`, `landing_page` with
  `page_slugs pt=natal, en=christmas`), calm energy, shared-star motif, and
  existing templates/CSS/JS/artwork. Nothing is missing registration-side.
- **Dispatcher wired.** `front-page.php` renders `homepage_hero`,
  `footer.php` renders `site_wide_ambient`, `page-commemorative-landing.php`
  renders `landing_page` (page-owned context wins over event-driven).
- **Why only the popup is visible (by design, locked by tests):** the
  Christmas `hero.php` renders the whole hero ONCE inside a CLOSED `<dialog>`
  plus a compact fallback card. With JS, the parse-time guard hides the
  fallback (`pending`), `createWelcome()` opens the modal once per tab
  session, and dismissal sets state `dismissed` which hides the fallback too
  — "nothing is left inline" is an asserted contract
  (`test-commemorative-christmas-welcome.php`, `tests/node/christmas-welcome.test.js`,
  browser welcome script). The journey lives only on the landing page; the
  ambient layer is a hidden marker whose decorations appear one at a time,
  60–120 s apart, cap 3 — effectively invisible in a short visit.
- **Local data complete.** Dry-runs: events `create=0 skip=6` (christmas id
  124277); landing pages exist, published, opted-in, linked
  (`/natal/` 125982, `/en/christmas/` 125983). Live probes: homepage carries
  the welcome markup + ambient marker; `/natal/` and `/en/christmas/` render
  journey + threads + modules + closing in PT and EN.
- **Production gap (the real defect).** `https://conexaobr.ie/natal/` → 404;
  `/en/christmas/` → 301 to an unrelated event. The production popup renders
  (event record exists) but its CTA falls back to `/eventos/` ("Ver a agenda
  de Natal") because `conexao_commemorative_resolve_record('page','natal')`
  finds no page. The landing seed script is local-only
  (`production_capable: false`); the existing production seed admin screen
  covers event records only, not landing pages.
- **Ambient overreach.** The hero carries infinite snowfall + star-twinkle
  CSS overlays, and the ambient factory rotates star/snowflake/holly/bell/
  gift. The brief asks for restrained golden stars only.
- **Landing narrative.** Journey (two skies tabs), threads, five modules and
  closing already exist; chapter framing and the user's closing message are
  absent. Copy is locale-branched in-template (PT/EN separate strings).

## 5. Proposed approach

**Chosen:**

1. **Compact band in the `dismissed` state.** Add one band node to
   `christmas/hero.php` (star motif, heading, short invitation line, same CTA
   resolution as the modal). CSS shows it ONLY under
   `:root[data-ce-welcome-state="dismissed"]`. Every other state is
   byte-identical to today: no-JS/absent → fallback card only; `pending` →
   nothing (no flash, no layout shift before the modal); `open` → modal only;
   `fallback` → fallback card only; `preview` → nothing inline (preview
   contract preserved). The band reuses the existing hero artwork? No — to
   keep the "one image" modal contract and avoid a second download, the band
   is star + text only (the artwork stays exclusive to the modal). Band
   heading reuses the event heading; invitation line is new localised copy.
2. **Ambient restraint.** Delete the snowfall/twinkle overlay divs + CSS
   (§8c/§8d) and reduce `createStarDecoration()` to the star motif only;
   `ambient.php` keeps emitting only `data-ce-star-asset`. Shared scheduler
   untouched.
3. **Landing chapters.** Add chapter kickers/headings inside the existing
   `journey.php` (Ch.1 intro already the concept; Ch.2/Ch.3 panel titles get
   chapter labels) and `landing.php` (Ch.4 before threads, Ch.5 closing with
   the user's message, PT translation written naturally). Server-rendered;
   no-JS unchanged (both panels always in DOM).
4. **Production landing admin screen.** New
   `Conexao_Commemorative_Landing_Admin` in the plugin, mirroring
   `Seed_Admin`: Tools screen, `manage_options` + per-action nonces,
   `admin_post_` handlers (preview/snapshot/apply), plan/apply logic shared
   with the local script's definitions (single definition array in the
   plugin class; the local script keeps its CLI wrapper). Apply creates
   missing pages only, sets template + `_ce_landing_package`, sets/links
   Polylang languages, records a run for rollback, refuses on slug conflict.
   Plugin version bump 1.1.0 → 1.2.0. Deploy ZIP via wp-admin, run
   Preview → Snapshot → Apply, verify `/natal/` + `/en/christmas/` HTTP 200
   with journey markup and popup CTA pointing at `/natal/`.

**Rejected:**

- *Full hero band in flow after dismissal* — duplicates the modal artwork
  (second `<img>`, second heading/copy source), breaks the one-node contract
  and the asserted image/heading counts; user chose compact band.
- *Migrating Christmas to the shared welcome controller* — behaviour-
  preserving refactor must not mix with a behaviour change (standard §0);
  recorded as follow-up in the 2026-12-02 report.
- *Creating production pages by hand in the editor* — no dry-run, snapshot,
  idempotence or audit trail; the admin screen is the §0.12 pattern already
  proven by the events seed screen.
- *Opening REST for pages* — unnecessary; `admin_post_` suffices.

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/template-parts/commemorative/christmas/hero.php` | Compact band node + invitation copy | Homepage feature (§5.1) |
| `wp-content/themes/conexao-br-irlanda/assets/css/presentations/christmas.css` | Band styles (dismissed-only), remove §8c/§8d overlays | Visibility + restraint |
| `wp-content/themes/conexao-br-irlanda/assets/js/presentations/christmas/christmas.js` | Ambient factory → star only | Restraint |
| `wp-content/themes/conexao-br-irlanda/template-parts/commemorative/christmas/ambient.php` | Emit star asset only | Restraint |
| `wp-content/themes/conexao-br-irlanda/template-parts/commemorative/christmas/journey.php` | Chapter labels Ch.1–3 | Landing narrative |
| `wp-content/themes/conexao-br-irlanda/template-parts/commemorative/christmas/landing.php` | Ch.4 heading + Ch.5 closing message | Landing narrative |
| `wp-content/themes/conexao-br-irlanda/tests/test-commemorative-christmas-welcome.php` | Band contract assertions | Executable contract |
| `wp-content/themes/conexao-br-irlanda/tests/test-commemorative-christmas-journey.php` | Chapter assertions | Executable contract |
| `wp-content/plugins/conexao-commemorative/includes/class-conexao-commemorative-landing-admin.php` | New admin screen | Production pages |
| `wp-content/plugins/conexao-commemorative/conexao-commemorative.php` | Require + boot + version 1.2.0 | Wiring |
| `wp-content/plugins/conexao-commemorative/tests/test-commemorative-landing-admin.php` | New suite | Executable contract |
| `wp-content/themes/conexao-br-irlanda/languages/conexao-br-irlanda.pot` | Regenerate | New strings |
| `docs/commemorative-content.md` | Brief §1.2 modules/motion update | Owner doc |
| `docs/commemorative-events.md` | Welcome bullet update | Owner doc |
| `docs/themes/conexao-br-irlanda.md` | Christmas welcome/band rows | Owner doc |
| `docs/plugins/conexao-commemorative.md` | Landing screen section | Owner doc |
| `docs/plans/2026-12-10-christmas-two-skies-experience.md` | This plan | Governance |
| `docs/reports/2026-12-10-christmas-two-skies-experience.md` | Completion report | Governance |
| `docs/evidence/2026-12-10-christmas-two-skies/*` | Machine evidence | Governance |

## 7. Files explicitly expected NOT to change

`wp-content/plugins/conexao-commemorative/includes/*` (engine, resolver,
schedule, cache, preview, migration, seed-admin), `plugins.json`,
`inc/commemorative-presentations.php` (registry already complete),
`template-parts/commemorative/homepage-hero.php` (shared shell),
`assets/js/commemorative.js`, `assets/css/commemorative.css`, all other
packages, `front-page.php`, `footer.php`, routing/sitemap, `.github/workflows/`.

## 8. Content / data impact

- Local: none (tests only read; suites' own temp records aside).
- Production: creates at most 2 pages (`natal` PT, `christmas` EN) with
  template + `_ce_landing_package=christmas` + Polylang link. Never updates
  or deletes an existing page; slug conflict → refuse + report.
- Portable identifiers: page slugs + package slug; production IDs recorded
  only in the run audit option/evidence, never used as identity in code.
- Six-step contract: inventory (prod audit §4) → manifest (screen plan) →
  dry-run (Preview) → snapshot (JSON download) → idempotent apply → verify.
- PT content: the new PT page is created with the approved intro copy; no
  existing PT record is modified. PT immutable rule preserved.

## 9. Route / HTTP impact

- Routes added: none in code. Production gains `/natal/` and `/en/christmas/`
  as ordinary pages (already the designed routes; locally live).
- Redirects: none. Sitemap: landing pages stay excluded by the existing
  producer rule (theme sitemap gate unchanged).
- HTTP matrix: existing commemorative rows must stay green; the welcome
  browser script's dismissed-state assertions are updated to the band
  contract (band visible, fallback hidden).

## 10. Polylang / English impact

- Landing pages: PT canonical + linked EN, created by the screen; slug must
  match the registry `page_slugs` per language or nothing renders (fail-closed,
  already implemented).
- Theme copy: locale-branched strings via `conexao_current_locale()`; PT and
  EN written separately, never concatenated. `.pot` regenerated.
- PT immutable: yes — no existing PT title/slug/meta is written.
- Cache keys: unchanged (no new transients; page creation purges via the
  existing mechanisms).

## 11. Security impact

- Capabilities: `manage_options` on the Tools screen and every handler.
- Nonces: distinct `check_admin_referer` nonce per action
  (preview/snapshot/apply), mirroring `Seed_Admin`.
- No REST/AJAX surface; `admin_post_` is authenticated-only by construction.
- Escaping: all screen output escaped; page intro is fixed localised HTML
  from the definition array (same strings as the local seed script).
- Secrets: none in code/evidence; production credentials from environment
  only, never committed.

## 12. Performance impact

- Homepage: band markup is a few nodes, no image request (star is inline
  SVG); shown only post-dismissal. Removing snowfall/twinkle removes two
  infinite CSS animations from the modal.
- Landing: chapter labels are static text; no new queries or assets.
- Zero-bytes rule preserved: no state → no band; assets still conditional.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **yes** — 2 landing pages via the new admin screen, after Preview + snapshot |
| Will a deploy, upload or activation happen? | **yes** — updated `conexao-commemorative` ZIP (1.2.0) uploaded in wp-admin |
| Who performs it, and how (production has no SSH/WP-CLI)? | Agent drives wp-admin with environment credentials; maintainer can repeat from the same screen |
| What is the verification of the production result? | Screen verify view + HTTP 200 + journey markup on `/natal/` and `/en/christmas/` + popup CTA href check |

## 14. Test plan

- Update `test-commemorative-christmas-welcome.php` (band present once,
  dismissed-only CSS, counts unchanged: 1 dialog/img/h2/paragraph, links 2→3
  with band CTA same destination).
- Update `test-commemorative-christmas-journey.php` (chapter labels PT/EN).
- New `test-commemorative-landing-admin.php` (plan/apply idempotence,
  conflict refusal, capability+nonce refusal, snapshot shape).
- Node suites unchanged except ambient factory expectations if asserted.
- Browser: `verify-christmas-welcome-browser.py` (dismissed → band visible),
  `verify-christmas-landing-dispatch-browser.py`,
  `verify-christmas-signature-browser.py`,
  `verify-christmas-micro-animations-browser.py` (twinkle removal).
- Pass = suites print `N passed, 0 failed`, exit 0; lint clean; gates green.

## 15. Acceptance matrix plan

No new routes; existing commemorative HTTP rows re-run via
`./scripts/run-tests.sh --acceptance` if the local stack permits, else
recorded as limitation with the browser evidence as substitute.

## 16. Rollback plan

- Theme: revert the theme commit (band + restraint + chapters are additive/
  removable; fallback card remains the no-JS path either way).
- Production pages: trash/delete exactly the IDs recorded in the screen's
  run option; code rollback = re-upload previous plugin ZIP.
- Not covered: seeded page slugs (no resurrection guard needed — apply is
  create-missing-only and conflict-refusing), caches (self-healing).

## 17. Documentation plan

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/commemorative-content.md` | §1.2 brief: band + restraint + chapters | — |
| `docs/commemorative-events.md` | §2 welcome bullet: dismissed band | — |
| `docs/themes/conexao-br-irlanda.md` | Christmas welcome rows + behaviour table | — |
| `docs/plugins/conexao-commemorative.md` | Landing seed screen section | — |
| `scripts/README.md` | Note production path for landing seed script | — |

## 18. Release implications

- `conexao-commemorative` 1.1.0 → 1.2.0 (plugin header + constant).
- Theme version unchanged unless convention requires; artifact allowlist
  unchanged (same plugin, `build: true`).
- Production deploy in scope for the plugin ZIP only; theme release separate.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| Band visible in wrong state (flash before modal) | Medium | CSS gates on `dismissed` only; `pending`/`open`/`fallback`/`preview` keep today's rules; browser-verified |
| Production slug conflict (`/natal/` taken by non-landing page) | Low | Screen refuses on conflict, creates nothing; manual resolution |
| Scope creep into shared-controller migration | Medium | Explicit non-goal; Christmas controller untouched except ambient factory |
| Theme/plugin version skew in production during rollout | Low | Pages are data; old theme renders them via existing dispatcher once pages exist |

## 20. Verification gates

1. `./scripts/run-tests.sh --only conexao-br-irlanda --php` → 0 failed.
2. `./scripts/run-tests.sh --only conexao-commemorative --php` → 0 failed.
3. `./scripts/run-tests.sh --scripts` → 0 failed.
4. `./scripts/lint.sh` → clean.
5. `python3 scripts/verify-permanent-gates.py` → PASS.
6. Browser welcome/landing/signature/micro-animation scripts → PASS.
7. Production: `/natal/` + `/en/christmas/` HTTP 200 with journey markup;
   popup CTA href ends `/natal/`.

## 21. Completion criteria

Standard §14 + skill definition of done: brief updated, registry confirmed,
PT/EN verified, modal contract intact (band only post-dismissal), ambient
restrained on the shared scheduler, CTA language-aware, preview persists
nothing, tests with real numbers, browser matrix stated, report + evidence
recorded, production status explicit, git state captured, no unauthorised
commit/push.
