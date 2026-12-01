# Plan — Seasonal campaign packages: Easter, St Patrick's Day, Valentine's Day / Dia dos Namorados, Mother's Day / Dia das Mães

| | |
|---|---|
| **Task title** | Four new commemorative experience packages + two identity defects in `new_year` |
| **Date** | 2026-12-01 |
| **Author / agent** | AI agent (Cline), acting as creative director / brand designer / frontend engineer |
| **Branch** | `feature/modern-editorial-redesign` |
| **Repository baseline (starting SHA)** | `b4e5ad253d6a32e262a42c8ad2366daf10c05443` |
| **Applicable skill(s)** | `wp-commemorative-event`, `wp-frontend-perf`, `wp-testing`, `wp-update-docs` |
| **Plan status** | approved (implemented in this change set) |

## 1. Scope

Give the site four new, individually art-directed seasonal campaigns — Easter, St
Patrick's Day, Valentine's Day / Dia dos Namorados, and Mother's Day / Dia das Mães —
using the **existing** engine, the **existing** theme registry and dispatcher, the
**existing** placement catalogue and the **existing** shared ambient scheduler.

Concretely: four registry definitions carrying the full seven-field brief, four
code-drawn signature motifs, four hero templates, four ambient markers, four package
stylesheets, four package scripts, one new in-process suite, the package-contract
suite updated, and the canonical playbooks, calendar and watchlist brought back in
line with reality.

Two `new_year` defects found during the inspection are also fixed, because they sit
inside the same contract:

1. its four design tokens were **byte-identical to `christmas`**, so the two
   identities were not distinguishable at a glance — which the brief explicitly
   forbids ("St Patrick's Day should not look like New Year");
2. `createAmbientDecoration()` existed but nothing ever passed it to the shared
   scheduler, so the New Year ambient layer never ran on any page.

## 2. Explicit non-goals

- **No landing pages** for the four new packages. The empty-landing-page rule
  (`commemorative-content.md` §3.7) requires at least three real, non-duplicative
  modules; none of these occasions has them yet without duplicating the events
  archive. The rule is respected, not waived.
- **No new scheduling rule or engine change** for the two Mother's Day dates. Adding
  one is an architecture expansion needing separate approval; the approved path is
  `fixed_annual` + an annually updated `_ce_date`.
- **No event records created.** This repository has no production write authority and
  content writes follow the six-step dry-run contract, so creating the
  `commemorative_event` records is deliberate editorial work in wp-admin, scheduled by
  the calendar in `commemorative-content.md` §4.
- **No modal welcome** for the four new packages. Christmas and New Year already own the
  "hero presented as a welcome" pattern; copying a 500-line modal controller four times
  would duplicate the one thing that must stay single, and an inline band needs no
  dismissal state at all.
- **Refused adjacent work**: no redesign of Halloween or Christmas; no changes to
  `front-page.php`, `header.php`, `plugins.json`, the plugin, routing, the sitemap or
  the Flutter repository; no refactor of the shared `commemorative.js` or
  `commemorative.css`.
## 3. Relevant authoritative documents

`AGENTS.md`; `docs/engineering-standard.md` (§0 change-safety); `docs/commemorative-events.md`;
`docs/plugins/conexao-commemorative.md`; `docs/commemorative-content.md`;
`docs/themes/conexao-br-irlanda.md`; `docs/routing.md`; `docs/testing.md`;
`docs/templates/plan.md`; `docs/templates/report.md`. One owner per fact: the **engine
contract** is the plugin doc, the **theme registry/dispatcher** is
`commemorative-events.md` + `inc/commemorative-presentations.php`, the **package
briefs/calendar** are `commemorative-content.md`, and **plugin-level facts** are
`plugins.json` only — the two registries are never conflated.

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `.agents/skills/wp-commemorative-event/SKILL.md` |
| **Its preconditions** | Record branch/HEAD/worktree/stash first; stay inside the existing engine + theme registry; confirm the brief rather than assuming copy/artwork/schedule; inspect the running stack before using it; a task-specific plan exists |
| **Its guardrails that bind this task** | No new engine/resolver/scheduler/plugin/route/CPT/meta key/endpoint/activation path/timer; the theme owns presentation only; never copy another package's animation cadence; ambient decoration is decorative (`aria-hidden`, `pointer-events: none`, no focusable node); real `showModal()` dialogs only; zero commemorative bytes without an event; preview persists nothing; existing artwork/copy is not redesigned without an explicit request |
| **Its verification commands** | `./scripts/run-tests.sh --only conexao-br-irlanda --php`, `./scripts/run-tests.sh --scripts`, `python3 scripts/verify-permanent-gates.py`, `php scripts/generate-registry-docs.php --check`, `./scripts/lint.sh` |
| **Its evidence location** | `docs/evidence/2026-12-01-seasonal-packages/` |

## 4. Current-state findings (verified, not assumed)

- `conexao_commemorative_package_definitions()` registered **six** packages: three
  `implemented` (`halloween`, `christmas`, **`new_year`**) and three `planned` with
  empty placement maps (`st_patricks_day`, `valentines_day`, `easter`). The
  documentation claimed only **two** were implemented — already stale.
- **No `mothers_day` package existed at all**, and no `mothers_day` / `dia_das_maes`
  string existed anywhere in `wp-content/`.
- The scheduler supports exactly four rules: `fixed_annual`, `variable_annual`
  (`easter` only), `window`, `one_off`. Neither Mother's Day date is expressible as a
  formula by any of them.
- `new_year`'s tokens equalled `christmas`'s four values exactly:
  `#1b2447 / #b34a37 / #d9a441 / #fdf7ee`.
- `new_year.js` exported `createAmbientDecoration` but `boot()` only booted the welcome
  dialog; only `christmas.js` called `shared.bootAmbientPlacement()`.
- Baseline `./scripts/run-tests.sh --only conexao-br-irlanda --php`: 72 suites,
  **67 passed / 5 failed**, 4180 assertions passed / 57 failed. Three of those five
  failures are pre-existing and unrelated (`test-stage41-rest-language`,
  `test-stage7-hero-sponsors`, `test-stage32-bilingual`); the other two are the
  commemorative contract suites this change necessarily updates.

## 5. Proposed approach

**Chosen:** four new *presentation packages* in the theme, each with its own motif,
palette, typographic direction, composition and motion, all rendering through the one
existing dispatcher and the one existing ambient scheduler.

Key decisions and the options rejected:

| Decision | Rejected alternative | Why |
|---|---|---|
| Inline SVG motifs in `motif.php` partials (as `christmas/star.php` and `halloween/pumpkin.php` do) | Raster WebP art per package | Established convention; costs no network request, cannot ship a missing asset, scales to 24 px, and is verifiable in-process |
| Hero band **static in the flow**, overriding `.ce-placement--homepage_hero` per package exactly as `new_year` does | Absolute overlay like Halloween's card | An overlay over the site hero would bury the real hero; the band must add room, not cover it |
| One package, two occasions, occasion chosen by `_ce_event_key` | Two near-identical packages | The brief asks for a *shared* identity with *distinct* copy; one package + two records is exactly that, and the engine already supports per-record `_ce_heading`/`_ce_subheading`/`_ce_cta_*` overrides |
| `fixed_annual` + annual editor update for both Mother's Day dates | `variable_annual` + Easter lead-in | Wrong in most years and collides with `easter`; explicitly forbidden by the task |
| Ambient factories per package, timing in the shared scheduler | A new per-package scheduler | One shared scheduler is the convention; a second is architecturally forbidden |
| Per-package private `--ce-xx-*` art tokens with hard fallbacks | Reusing `--ce-secondary` for text | Measured contrast: `--ce-secondary` is ~3.6–4.3:1 on three of the new surfaces, below 4.5:1 for small bold text |
## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `inc/commemorative-presentations.php` | 4 definitions added/completed, `new_year` tokens changed, docblock corrected | The one registry and dispatcher |
| `template-parts/commemorative/{easter,st_patricks_day,valentines_day,mothers_day}/{motif,hero,ambient}.php` | 12 new files | Artwork, band and ambient marker per package |
| `assets/css/presentations/{easter,st_patricks_day,valentines_day,mothers_day}.css` | 4 new files | Token mirrors + package-scoped presentation |
| `assets/css/presentations/new_year.css` | Token mirrors and fallbacks updated; silver token added | Registry ↔ CSS parity |
| `assets/js/presentations/{easter,st_patricks_day,valentines_day,mothers_day}/*.js` | 4 new files | Ambient decoration factories only |
| `assets/js/presentations/new_year/new_year.js` | `bootAmbient()` added and called from `boot()` | Fixes the dead ambient layer |
| `tests/test-commemorative-packages.php` | Count, implemented list, whole-set distinctness | The package contract |
| `tests/test-commemorative-seasonal-packages.php` | New suite | Event-specific proof for the four packages |
| `docs/commemorative-content.md` | Status table, §1.3–1.7 briefs, calendar, Mother's Day scheduling note, watchlist | The content contract |
| `docs/commemorative-events.md` | Implemented-package paragraph | Facts |
| `docs/themes/conexao-br-irlanda.md` | Package-content row | Theme internals |
| `docs/plans/…`, `docs/reports/…` | New | Repository convention |

## 7. Files explicitly expected NOT to change

`wp-content/plugins/**` (no engine change is needed or permitted);
`front-page.php` and `header.php` (the dispatcher is already called generically);
`assets/js/commemorative.js` and `assets/css/commemorative.css` (the shared framework is
reused, not edited); `template-parts/commemorative/halloween/**` and `.../christmas/**`
(existing identities preserved); `plugins.json`; `compose.yaml`;
`.github/workflows/**`; anything under `scripts/`.

## 8. Content / data impact

- Records created / updated / deleted: **none**. No `commemorative_event` record is
  created by this change; the four packages render nothing until an editor creates the
  records, which is the designed behaviour ("registering an identity is not a claim that
  it is implemented").
- Portable identifier strategy: the templates key off `_ce_event_key` substrings, never a
  post ID. Suggested keys: `easter`, `st_patricks_day`, `valentines_day`,
  `dia_dos_namorados`, `mothering_sunday`, `dia_das_maes`.
- Does this write content? **No.** The six-step contract does not apply.
- PT content changed? **No.**

## 9. Route / HTTP impact

- Routes added, removed or changed: **none**. No new page, CPT, rewrite or query var.
- Redirects: none. Sitemap: unchanged (no landing page was added).
- HTTP matrix rows: none added — the four packages render nothing without a matching
  event record, so an assertion would pass vacuously. The in-process suite renders the
  real templates instead, which is the stronger proof for this change.

## 10. Polylang / English impact

- Translated post types / taxonomies: none touched.
- PT immutable: **yes**.
- B1/B2 behaviour, canonical, hreflang, language switcher: unchanged.
- Language-scoped cache keys: unchanged.
- Completeness gate: unchanged (no records created).
- Every new user-facing string is a `__()` call in the theme text domain with a
  **hand-written PT and EN version**, not a mechanical translation; the two
  dual-occasion packages write each occasion's copy independently.
## 11. Security impact

- Capabilities checked: none added (no admin surface, no write path, no AJAX/REST).
- Nonces: none added.
- Sanitisation / escaping: every dynamic value is `esc_html`/`esc_attr`/`esc_url`; the
  motif partials sanitise their `id` argument with `sanitize_html_class`; the JS SVG is a
  static string constant with no interpolation.
- SQL: none. REST surface: unchanged. Secrets: none.

## 12. Performance impact

- Queries: **zero** added. The templates read only the event value object the engine
  already resolved.
- Caching: no new keys.
- Assets: **+4 CSS and +4 JS files, all conditionally enqueued** — each loads only when
  its own package's placement renders. **No image request at all** (artwork is inline
  SVG). With no active event, ordinary routes still ship zero commemorative bytes; the
  gate `commemorative_no_asset_without_event` is unmodified.
- Expected measurable improvement: none claimed; the goal is no regression.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **no** |
| Will a deploy, upload or activation happen? | **no** |
| Who performs it, and how (production has no SSH/WP-CLI)? | Nobody in this change. A release is a separate, authorised task (`wp-release-deploy`); the event records are created by an editor in wp-admin |
| What is the verification of the production result? | Out of scope. Nothing was released, so nothing production-side is claimed |

## 14. Test plan

- In-process suites: `tests/test-commemorative-packages.php` (updated contract) and the
  new `tests/test-commemorative-seasonal-packages.php`.
- Acceptance rows: none (no route change).
- Script contract: `./scripts/run-tests.sh --scripts` must stay green (it includes the
  Node runtime gate for the shared ambient scheduler).
- Registry drift: `plugins.json` unchanged, so `generate-registry-docs.php --check` must
  still be clean.
- Numeric pass: **0 failed assertions** in both commemorative suites, and a failing-suite
  list identical to the recorded baseline (3 pre-existing failures).

## 15. Acceptance matrix plan

No rows — see §9. Adding one would encode a vacuous pass.

## 16. Rollback plan

Revert as one unit: delete the 12 template files, 4 CSS files, 4 JS files and the new
test; restore `inc/commemorative-presentations.php`,
`assets/css/presentations/new_year.css`, `assets/js/presentations/new_year/new_year.js`
and `tests/test-commemorative-packages.php` from git. Rollback does **not** cover
restoring `new_year`'s previously dead ambient layer, nor the documentation. No content,
database or production state is involved.

## 17. Documentation plan

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/commemorative-content.md` | Status table, §1.3–1.7 briefs, calendar rows, Mother's Day scheduling note + dates, watchlist rows | — |
| `docs/commemorative-events.md` | Implemented-package paragraph (§1) | — |
| `docs/themes/conexao-br-irlanda.md` | Package-content row | — |
| `docs/plans/…`, `docs/reports/…` | New, from the canonical templates | — |

## 18. Release implications

- Component version bumps: **none** (no release in scope).
- Artifact allowlist: unaffected (`plugins.json` untouched).
- A release is **not** in scope.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| Scope creep into a general "holiday template" refactor | medium | Each package keeps its own composition and motif; no shared layout abstraction was extracted |
| A hard-coded date assumption creeping into code | low | No template reads a clock; dates live only in `commemorative-content.md` and in editor-managed records |
| Contrast regression on a new palette | medium | Every text colour was measured; three palettes needed a private darker kicker token |
| The static-overlay override shifting page layout | low | Server-rendered at final size (no post-load shift); mirrors the shipped `new_year` pattern |
| Duplicated ambient controller source | medium | Four ~40-line factories following the documented per-package factory convention; the scheduler itself is not duplicated |
| Breaking Halloween or Christmas | low | Neither package's templates, CSS or JS were edited; both suites re-run |

## 20. Verification gates

1. `./scripts/run-tests.sh --only conexao-br-irlanda --php` — both commemorative suites green.
2. `./scripts/run-tests.sh --scripts` — static contract + Node runtime gates green.
3. `python3 scripts/verify-permanent-gates.py` — all permanent gates green.
4. `php scripts/generate-registry-docs.php --check` — no drift.
5. `./scripts/lint.sh` — no new PHPCS/PHPStan violations.
6. `node --check` on the five touched package scripts.

## 21. Completion criteria

Per `docs/engineering-standard.md` §14 and the `wp-commemorative-event` definition of
done: brief, calendar and watchlist updated; package mapping confirmed against the theme
registry only; PT/EN copy verified with no language crossing; artwork and alt text
documented; ambient decoration proven decorative and cadence-compliant with no borrowed
cadence; no new engine/route/CPT/meta key; tests with real numbers; baseline comparison
recorded; report written from the template; no production write; git state captured
before and after.
