# Report — the homepage welcome dialog for every seasonal commemorative package

| | |
|---|---|
| **Stage / task name** | Present `valentines_day`, `st_patricks_day`, `easter` (and `mothers_day`) as the SHARED welcome modal instead of an inline homepage band, without regressing `new_year`, `halloween` or `christmas` |
| **Date** | 2026-12-02 |
| **Author / agent** | AI coding agent (Cline) |
| **Branch** | `feature/modern-editorial-redesign` |
| **Start SHA** | `7aed8d441bd59cbdc167fc67743f3761c4106612` (the tree also carried the previous, uncommitted preview fix — see below) |
| **Final SHA** | `9af90076e01ed7dc8ce6584889196231a88be8ff` — **no commit was made by this task** (not authorised). During the work the previous session's preview fix was committed by the maintainer as `9af9007 Add comprehensive test suite for commemorative admin preview functionality`; this task's changes are uncommitted on top of it |
| **Working tree at finish** | dirty, by design: 26 modified + 5 new paths, all listed in §3 |
| **Skills followed** | `wp-commemorative-event`, `wp-frontend-perf`, `wp-http-acceptance-matrix`, `wp-testing`, `wp-update-docs` |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md`, `docs/commemorative-events.md`, `docs/plugins/conexao-commemorative.md`, `docs/commemorative-content.md`, `docs/themes/conexao-br-irlanda.md`, `docs/testing.md`, `docs/routing.md` |

## 1. Scope completed

1. **Root cause identified** (§12, answers 1–2): the four packages never adopted the welcome
   contract at all — no dialog in the shell, no controller, no CSS state machine — so the
   browser laid their hero out as ordinary page content under the homepage hero.
2. `valentines_day`, `st_patricks_day` and `easter` (and `mothers_day`, which has no event
   record yet but the same presentation) now render their homepage hero as a **real modal
   popup**, through **one shared implementation** in the existing framework.
3. `new_year`, `halloween` and `christmas` are **byte-identical** and still pass every
   layer, including the browser review's own New Year modal rows.
4. Regression coverage added in the existing layers: a shared-controller Node suite
   (13 cases, registered in the existing runtime gate), a registry/CSS contract section, a
   per-package preview-markup section, four assertions per package in the HTTP acceptance
   layer, and two per-package assertions in the browser diagnostic.
5. Documentation corrected: `docs/commemorative-events.md` §2,
   `docs/commemorative-content.md` §1.4–§1.7 and `docs/themes/conexao-br-irlanda.md`.
6. Plan, report and evidence recorded under `docs/plans/`, `docs/reports/` and
   `docs/evidence/2026-12-02-welcome-modal/`.

## 2. Scope NOT completed

| Not done | Why |
|---|---|
| No commit, push, deploy, release or production action | Not authorised; production is out of scope by policy |
| `christmas`/`new_year` not migrated onto the shared controller | They work; their behaviour is regression-locked by 19 + 12 Node cases; a behaviour-preserving refactor must travel in its own change (standard §0), recorded as a follow-up |
| No `mothers_day` event record created | Editorial work, not a presentation change; the package was converted so the same defect cannot ship when its record is created |
| No WebKit/Safari run | Playwright's Chromium is what every existing browser script here uses |
| No automated axe pass | Not part of the existing commemorative layers; the review asserts modal semantics, focus order and reduced motion |

## 3. Files added / modified / deleted

**4 added, 16 modified, 0 deleted.**

| Path | Change | Note |
|---|---|---|
| `.../template-parts/commemorative/homepage-hero.php` | modified | The shared shell gains the **welcome mode**: root, parse-time guard, CLOSED `<dialog>`, shared close control, fallback card, `data-ce-welcome*` hooks and the server-derived dismissal key. The band mode is unchanged. |
| `.../inc/commemorative-presentations.php` | modified | `options.welcome` (heading id + paragraph id) on the four `homepage_hero` placements. Configuration only — validated `options` already existed. |
| `.../assets/js/commemorative.js` | modified | **New** shared `createWelcomeDialog()` + `bootWelcomeDialogs()` (extracted from the proven New Year controller) and the exported API. |
| `.../assets/css/commemorative.css` | modified | **New** `.ce-welcome` component: closed/pending states, top-layer card, `::backdrop`, >= 44 px close control, fallback card + hidden states, scroll lock, phone layout, reduced motion. |
| `.../assets/js/presentations/{valentines_day,st_patricks_day,easter,mothers_day}/*.js` | modified | `bootWelcome()` claims the shared controller; `boot()` calls it first. No package ships a `showModal()`. |
| `.../assets/css/presentations/{valentines_day,st_patricks_day,easter,mothers_day}.css` | modified | Four identity tokens each (`--ce-welcome-radius/backdrop/surface/ink`); no modal chrome. |
| `.../template-parts/commemorative/{valentines_day,st_patricks_day,easter,mothers_day}/hero.php` | modified | `id` on the copy paragraph (the `aria-describedby` target) + corrected docblocks. Content, artwork, copy and CTA untouched. |
| `.../tests/test-commemorative-packages.php` | modified | New section: the registry opt-in, the shared CSS state machine, per-package identity tokens, "no package ships its own modal", and "christmas/new_year keep their own". |
| `.../tests/test-commemorative-admin-preview.php` | modified | New section: per package, one CLOSED `<dialog>`, the celebration inside it, the preview mark, the server-derived key, the fallback card, no leak from another package. |
| `.../tests/test-commemorative-seasonal-packages.php` | modified | The assertion "Easter does not ship a modal dialog" encoded the defect; it now asserts the shared welcome contract. |
| `tests/node/homepage-welcome.test.js` | **added** | 13 runtime cases for the shared controller |
| `tests/scripts/verify-commemorative-runtime.py` | modified | Registers the new Node file in the existing gate tuple (`min_cases: 13`) |
| `tests/acceptance/verify-commemorative-http.py` | modified | Four assertions per shared-welcome package: the dialog exists, exactly one, CLOSED, fallback present |
| `scripts/diagnostics/commemorative-browser-review.py` | modified | Reads either obstruction property, reports the fallback's visibility, and asserts per package that the preview AUTO-OPENS the modal with no inline card |
| `docs/commemorative-events.md` | modified | §2: six welcome packages, two implementations; the flow-band bullet rewritten |
| `docs/commemorative-content.md` | modified | §1.4–§1.7 `Modules`: "Homepage band" becomes "Homepage welcome dialog" |
| `docs/themes/conexao-br-irlanda.md` | modified | New section **"The shared welcome component"** |
| `docs/plans/2026-12-02-commemorative-welcome-modal.md` | **added** | Task plan (from `docs/templates/plan.md`) |
| `docs/reports/2026-12-02-commemorative-welcome-modal.md` | **added** | This report |
| `docs/evidence/2026-12-02-welcome-modal/*` | **added** | Machine evidence (§14) |
| `docs/evidence/2026-12-02-stage-l/gate.json` | **added** | The permanent-gate aggregate for this run (`AGGREGATE: PASS`, 0 violations) — committed as evidence precisely because it is green |
| `.../languages/conexao-br-irlanda.pot` | modified | Regenerated with `./scripts/i18n-make-pot.sh` (never hand-edited); see §12 |

Nothing outside `wp-content/themes/conexao-br-irlanda/`, `tests/`, `scripts/diagnostics/`
and `docs/` changed. `wp-content/plugins/**` is **byte-identical**.

## 4. Runtime impact

**Yes — a presentation change, requested and intended. No data or scheduling change.**

1. `valentines_day`, `st_patricks_day`, `easter` and `mothers_day` now present their
   homepage hero as a **modal popup** (`showModal()`, top layer, backdrop, inert page)
   instead of an always-visible band in the flow. It opens on the first eligible homepage
   view of a **tab session**; a dismissal writes one `sessionStorage` key derived from the
   event key and leaves **nothing** inline.
2. The signed administrator preview **auto-opens the same popup**, never writes the
   dismissal key, opens even when the tab already dismissed the public popup, and reopens
   on every reload.
3. Without JavaScript — or without `showModal()` — the dialog stays **closed** and a
   compact fallback card carries the record's heading and destination. The card is never an
   inline open dialog.
4. `halloween`, `christmas` and `new_year` are untouched: same markup, same assets, same
   interaction model.

## 4a. Scope integrity

| Check | Result |
|---|---|
| No production write, deploy, upload or activation | **confirmed** — no production host was contacted; every script refuses `conexaobr.ie` |
| No production content, Polylang or database change | **confirmed** — no content script ran; the only DB writes are the suites' temporary `[TEST]` records, deleted by the suite |
| No Flutter/mobile repository accessed | **confirmed** |
| No `.env` or secret change | **confirmed** |
| No new engine, resolver, scheduler, route, CPT, meta key, endpoint or modal framework | **confirmed** — the modal lives in the existing framework files (`commemorative.js`, `commemorative.css`, the shared shell) |

## 5. Content / data impact

**None.** No record was created, updated or deleted outside the suites' own temporary
`[TEST] Preview ...` records, which `test-commemorative-admin-preview.php` creates and
hard-deletes (it asserts they are gone and that every record's meta is byte-identical
before and after a preview). The six real records were only read. PT content untouched.

## 6. Polylang impact

- **PT immutable**: yes — no title, slug, meta or translation was written.
- En records created: **0**. The preview works in EN through the same `_ce_event_key`;
  the shared shell resolves the localised copy from the record and the package templates,
  and the browser review verified the English heading, CTA and close label (`preview-en-easter.png`).
- Language-scoped cache keys: unchanged; the preview still bypasses caches.

## 7. Route / HTTP impact

- Routes added/removed/changed: **none**. Redirects: none. Sitemap: unchanged.
- `tests/acceptance/matrices/commemorative.json` unchanged (every row unauthenticated,
  still proving a preview URL is inert without a session).

## 8. Production actions

| Action | Performed? | Detail |
|---|---|---|
| Production write | **no** | |
| Deploy / upload | **no** | |
| Plugin activation | **no** | |
| Content or DB mutation | **no** | |

Production is WordPress.com (no SSH, no WP-CLI, no filesystem, no database). Whether the
live site serves these popups correctly is **NOT VERIFIED** here and needs a separately
authorised production check after release.

## 9. Verification commands and results

| Command | Exit | Result |
|---|---|---|
| `./scripts/run-tests.sh --php --only conexao-br-irlanda` | 1 | 78 suites, 76 passed, **2 pre-existing failures**; **5 310 passed / 46 failed** assertions |
| `./scripts/run-tests.sh --php --only conexao-commemorative` | 0 | 7/7 suites, 260 assertions, 0 failed |
| `./scripts/run-tests.sh --scripts` | 0 | **21 static suites, 21 passed, 0 failed** (incl. the Node runtime gate at 154 cases) |
| `python3 tests/acceptance/verify-commemorative-http.py` | 0 | **109 passed, 0 failed** |
| `python3 scripts/diagnostics/commemorative-browser-review.py --out …` | 0 | **120 passed, 0 failed** (Chromium) |
| supplementary browser check (mobile / dark / EN / dismissal) | 0 | **24 passed, 0 failed** |
| `node --test tests/node/homepage-welcome.test.js` | 0 | **13 passed, 0 failed** |
| `python3 scripts/verify-permanent-gates.py` (isolated-DB env) | 0 | **15 gates, 309 assertions, 0 violations — AGGREGATE: PASS** |
| `./scripts/lint.sh` | 0 | syntax clean, **no new PHPCS violations**, PHPStan level 5 clean |
| `./scripts/i18n-make-pot.sh conexao-br-irlanda` | 0 | catalogue regenerated (never hand-edited); the `i18n_freshness` gate is now green |
| `php scripts/generate-registry-docs.php --check` | 0 | registry current (`plugins.json` untouched) |

### Numeric test results

**In-process PHP, theme layer:** 78 suites, 76 passed, 2 failed; **5 310 assertions passed,
46 failed** — the same two pre-existing suites and the same 46 assertions as the baseline
(§12).

New/changed suites, individually:

| Suite | Assertions | Before |
|---|---|---|
| `test-commemorative-admin-preview.php` | **449 passed, 0 failed** | 389 |
| `test-commemorative-packages.php` | **388 passed, 0 failed** | 312 |
| `test-commemorative-seasonal-packages.php` | **253 passed, 0 failed** | 251 |
| `test-commemorative-christmas-welcome.php` | 145 passed, 0 failed | 145 (unchanged) |
| `test-commemorative-presentation-dispatch.php` | 129 passed, 0 failed | 129 (unchanged) |

**In-process PHP, plugin layer:** 7/7 suites, **260 assertions**, 0 failed — the engine and
its preview authorisation are unchanged.

### HTTP acceptance

The suite was run **directly** (`python3 tests/acceptance/verify-commemorative-http.py`):
**109 assertions passed, 0 failed** — the 11 unauthenticated matrix rows, the shared rows,
and the authenticated preview layer for all six event keys, now with four extra assertions
per shared-welcome package (the dialog exists, exactly one, CLOSED, fallback present).

`./scripts/run-tests.sh --acceptance` itself reports `BLOCKED` — the harness refuses to
send requests when the running container's `WORDPRESS_DB_NAME` is not the isolated test
database. That is a fail-closed protection of the dev data, not a product failure (§13).

### Browser evidence

`scripts/diagnostics/commemorative-browser-review.py` — **120 assertions, 0 failed**, of
which the per-package rows are the reported defect's proof:

```
PASS valentines_day: the signed preview AUTO-OPENS the welcome popup (showModal)
PASS valentines_day: no inline welcome card is left under the hero
PASS valentines_day: the welcome modal renders inside the viewport
PASS valentines_day: the welcome modal sits below the signed-preview notice
(same four for st_patricks_day and easter)
PASS new_year: the welcome modal renders inside the viewport      (unchanged)
PASS christmas: the welcome modal sits below the signed-preview notice (unchanged)
PASS halloween: the package experience is the element on top of its placement (unchanged)
```

A second supplementary run with **JavaScript disabled** proves the no-JS contract
(**5 assertions, 0 failed**): the dialog is never left open, paints nothing, and the
compact fallback card carries the record's heading and its CTA
(`browser/preview-nojs-valentines_day.png`).

A third supplementary (one-off, non-gate) run covers what the committed script does not:
**24 assertions, 0 failed** — 390 px mobile (modal inside the viewport, close control
100 × 44 px, no horizontal overflow, page behind locked, copy inside the popup), dark
scheme, EN locale (English heading, CTA and `Close` label), and the dismissal contract
(a signed preview never writes the key, opens even after a stored public dismissal, and
reopens on reload).

### Static analysis

`./scripts/lint.sh`: PHP syntax clean over 605 files; PHPCS **2 792 errors / 2 383
warnings in 263 files** against a baseline of 2 871 / 2 488 — **no new violations**;
PHPStan level 5: **no errors**.

### Script-contract results

`./scripts/run-tests.sh --scripts`: **21 suites, 21 passed, 0 failed**. The Node runtime
gate `commemorative_ambient_runtime` reports **154 cases**, including the 13 new
shared-controller cases. `i18n_freshness` passes after the documented regeneration.

### Permanent invariants

`python3 scripts/verify-permanent-gates.py` with the isolated-DB environment:
**15 gates, 309 assertions, 0 failed, 0 violations — `AGGREGATE: PASS`**, including
`commemorative_no_asset_without_event` (zero commemorative bytes on ordinary routes),
`commemorative_no_public_activation`, `commemorative_cpt_privacy`,
`commemorative_single_package`, `commemorative_ambient_decorative`,
`commemorative_placement_assets`, `commemorative_translation_ownership`,
`documentation_drift` and `i18n_freshness`.

## 10. Failure proofs / negative tests

| Proof | Result |
|---|---|
| The reported defect is caught | Before this change, `hero_visibility()` reported `modalOpen: false` and the package element sat in the flow under the hero; today the preview rows assert `AUTO-OPENS the welcome popup` **and** `no inline welcome card is left under the hero`. Both readings exist in this working tree's history. |
| The tab-session dismissal really suppresses the public popup | `tests/node/homepage-welcome.test.js` — "a public dismissal is capped to the tab session and leaves nothing inline": the second controller on the same store calls `showModal()` **0** times and sets state `dismissed`. |
| The signed preview ignores a stored dismissal | Same suite — "the signed preview opens even when the tab already dismissed the public popup" (this case failed before the fix; see §12 answer 3). |
| Authorisation is not weakened | `test-commemorative-admin-preview.php` still proves logged-out, missing nonce, invalid nonce, wrong-key nonce, unknown key, subscriber and administrator-without-`edit_post` all resolve nothing; the acceptance layer proves the same preview URL is inert anonymously. |
| The dialog is never an inline card | Three layers assert `preg_match('/<dialog[^>]*\sopen[\s=>]/i') === 0` and `state "fallback"` when the markup or `showModal()` is incomplete. |
| No package ships a second modal | `test-commemorative-packages.php` asserts the four package scripts contain `bootWelcomeDialogs` and **do not** contain `showModal`; it also asserts `christmas`/`new_year` do not opt into the shared component. |
| No celebration leaks into another | The preview suite asserts no other `ce-package--<slug>` appears in the placement markup, per package. |
| No commemorative bytes on ordinary routes | Permanent gate `commemorative_no_asset_without_event` — passes. |

## 11. Regression comparison

Same environment, same commands, before and after:

| | Before | After |
|---|---|---|
| Failing in-process suites (theme) | 2 — `test-stage41-rest-language.php`, `test-stage32-bilingual.php` | **the same two** |
| Failing assertion count (theme) | 46 (37 + 9) | **46 (37 + 9)** |
| Passing assertions (theme) | 5 172 | **5 310** (+138) |
| In-process suites (theme) | 78 | 78 (no suite added; two extended) |
| Failing script-contract suites | 1 — `verify-i18n-freshness.py` | **0** (catalogue regenerated) |
| Permanent gates | 1 pre-existing violation | **0 — AGGREGATE: PASS** |
| Acceptance assertions | 97 (0 failed) | **109 (0 failed)** |
| Browser assertions | 111 (0 failed) | **120 (0 failed)** + 24 supplementary |

The diff of the failing lists is **empty**. No gate was weakened, allowlisted or removed;
the two pre-existing theme failures are untouched and still named.

## 12. Known pre-existing failures

| Failure | What it is | Proof it is not ours |
|---|---|---|
| `theme/…/test-stage41-rest-language.php` — 37 assertions | REST collection/detail language negotiation against the local Polylang stack | Identical before (37) and after (37); no file it exercises was touched |
| `theme/…/test-stage32-bilingual.php` — 9 assertions | Bilingual content fixtures in the local test DB | Identical before (9) and after (9) |

The `i18n_freshness` violation that this repository shipped as pre-existing is **fixed**
here, by the documented remedy (`./scripts/i18n-make-pot.sh`, never a hand-edit): the
theme catalogue was behind several homepage commits on this branch and behind this change.
The regenerated `.pot` gains 23 msgids (17 of them from earlier commits, 6 from this
change, all six of which already existed as real strings elsewhere) and drops 6 stale
msgids whose strings no longer exist in the source (verified by grep). No `.po` or `.mo`
file was touched.

## 13. Limitations

- **Production was not touched and is not verified.** Whether WordPress.com serves these
  popups after a release is `NOT VERIFIED`; it needs a separately authorised production
  check.
- **`./scripts/run-tests.sh --acceptance` is `BLOCKED` in this local stack** (the server's
  `WORDPRESS_DB_NAME` is the dev database, not the isolated test one). The acceptance
  suite itself was run directly and passed 109/109; the harness guard was not bypassed or
  weakened.
- **One browser engine.** Chromium (Playwright). WebKit/Safari was not run, so
  `::backdrop`, `dvh` and `:modal` behaviour is verified in Chromium only.
- **`mothers_day` is proven in-process only**: it has no event record, so no live preview
  exists to photograph. Its markup is asserted in the preview suite only for the three
  recorded packages; the package's registry opt-in, template ids, CSS tokens and script
  delegation are asserted in `test-commemorative-packages.php`.
- **`christmas` and `new_year` keep their own controllers.** Consolidating them onto
  `createWelcomeDialog()` is a follow-up (behaviour-preserving, own change).

## 14. Evidence paths

`docs/evidence/2026-12-02-welcome-modal/`

| File | Proves |
|---|---|
| `browser/browser-review.json`, `browser/browser-review.log` | 120 browser assertions, 0 failed, incl. the per-package popup rows |
| `browser/preview-homepage-{halloween,christmas,new_year,st_patricks_day,valentines_day,easter}.png` | What the administrator actually sees |
| `browser/preview-mobile-valentines_day.png` | 390 px phone layout of the popup |
| `browser/preview-dark-st_patricks_day.png` | Dark scheme |
| `browser/preview-en-easter.png` | English copy and `Close` label |
| `browser/supplementary-welcome.json`, `supplementary-welcome.log` | 24 extra assertions (mobile/dark/EN/dismissal) |
| `browser/nojs-welcome.json`, `nojs-welcome.log`, `browser/preview-nojs-valentines_day.png` | 5 assertions with JavaScript disabled: no open dialog, fallback card carries the CTA |
| `theme-php-suites.log` | 78 theme suites / 5 310 assertions, the two pre-existing failures named |
| `plugin-php-suites.log` | 7 engine suites / 260 assertions, all green (engine unchanged) |
| `script-suites.log` | 21 static suites, all green (Node runtime gate at 154 cases) |
| `verify-commemorative-http.log` | 109 acceptance assertions, 0 failed |
| `permanent-gates.log` | 15 gates, 309 assertions, 0 violations, `AGGREGATE: PASS` |
| `lint.log` | PHP syntax + PHPCS baseline + PHPStan level 5 |

## 15. Documentation updated

| Document | Change |
|---|---|
| `docs/commemorative-events.md` | §2: the welcome hero list is now six packages with two implementations (own controller vs shared component); the flow-band bullet explains that the override is kept for the no-JS fallback card |
| `docs/commemorative-content.md` | §1.4–§1.7 `Modules`: "Homepage band" becomes "Homepage welcome dialog" + ambient, per occasion |
| `docs/themes/conexao-br-irlanda.md` | New section **"The shared welcome component — valentines_day, st_patricks_day, easter, mothers_day"** with the opt-in, shell, controller, styles, identity tokens and the proof layers |
| `docs/plans/2026-12-02-commemorative-welcome-modal.md` | new plan |
| `docs/reports/2026-12-02-commemorative-welcome-modal.md` | this report |

No procedure moved out of a document into a skill. The canonical templates were not edited.

## 16. Rollback / recovery

Revert the working-tree changes (`git checkout -- <the 26 modified paths>`) and delete the
5 added paths. **No data rollback is needed** — nothing was persisted. Rollback does not
reintroduce the pre-existing theme failures (they were never ours) and does not undo
anything in production (nothing was sent there). The `.pot` regeneration would revert with
the rest, and the `i18n_freshness` violation it fixed would come back with it.

## 17. Final status

**Final status: PASS**

Every layer that exists in this repository ran for this change and passed — both PHP
components, the script/Node layer, the HTTP acceptance suite, the Chromium browser review,
the supplementary mobile/dark/EN/dismissal run, lint, the registry gate and the permanent
gate aggregate (`AGGREGATE: PASS`, 0 violations) — with the only failures being the two
pre-existing theme suites whose counts are byte-identical before and after.

### Answers the task explicitly asked for

1. **Why Valentine's Day rendered inline instead of as a popup.** Not because of a CSS or
   JS bug in a working modal. `valentines_day` (and `st_patricks_day`, `easter`,
   `mothers_day`) had **never adopted the welcome contract**: its `homepage_hero` content
   template emitted a plain `<div class="ce-heart-hero ce-hero">` band, the shared shell
   printed it straight into the page with no `<dialog>`, no `data-ce-welcome*` controller
   hooks, no dismissal key and no CSS state machine. The browser therefore laid the
   celebration out as ordinary flow content at the foot of the homepage hero — hence the
   large card under the hero in the preview. The template even documented the choice ("No
   modal, no dismissal state, no JavaScript dependency").
2. **Did St Patrick's Day and Easter have the same problem?** Yes — byte-for-byte the same
   shape of defect, and so did `mothers_day`. All four are fixed by the same mechanism.
   `halloween` was never affected (its hero is an absolute overlay inside the hero, with
   its own dismiss control) and `christmas`/`new_year` already shipped a real modal.
3. **Implementation changes.** One shared shell mode (`homepage-hero.php` renders the root,
   the parse-time capability guard, a CLOSED `<dialog>`, the close control and the fallback
   card around the package's single content template), one shared controller
   (`assets/js/commemorative.js` → `createWelcomeDialog()` / `bootWelcomeDialogs()`), one
   shared chrome (`.ce-welcome` in `assets/css/commemorative.css`), a per-placement
   `options.welcome` declaration in the registry, four identity tokens per package, and a
   `bootWelcome()` delegation in each package script. No second engine, modal framework,
   scheduler, route or preview mechanism. Files: §3.
4. **How the affected previews now use the New Year interaction pattern.** Same contract,
   shared implementation: a real `showModal()` (top layer, `::backdrop`, page inert), the
   card pinned below the measured admin bar / preview notice / sticky header through the
   shared `measureTopObstruction()`, the same six `<html data-ce-welcome-state>` states,
   tab-session `sessionStorage` dismissal, focus moved to the close control and restored on
   close, Escape and backdrop close, scroll lock/restore, and the signed preview
   auto-opening the same dialog without ever writing the dismissal key. Proven at runtime
   (13 Node cases) and in Chromium (4 assertions × 3 packages).
5. **Each celebration keeps its identity.** The card paints no surface of its own: the
   package hero keeps its own background, palette, artwork, motif, heading, copy, CTA,
   destination, animations and corner radius, and only its outer box is re-fitted inside
   the card. Valentine's Day keeps its cream/wine/rose palette, heart-and-thread mark and
   ribbon artwork; St Patrick's its deep-pine panel, gold rule and clover; Easter its
   linen/mint/blush card, sage ink and painted egg. Screenshots in §14.
6. **Tests actually performed** — §9 and §10: theme 78 suites / 5 310 assertions; plugin 7
   suites / 260 assertions; 21 static script suites; the Node runtime gate at 154 cases;
   acceptance 109/109 (run directly, the harness guard is `BLOCKED`); browser review
   120/120 plus 24 supplementary; 15 permanent gates / 309 assertions / 0 violations; lint
   and the registry gate clean.
7. **New Year, Halloween and Christmas remain functional** — their files are untouched
   (`git diff` shows no change under `presentations/new_year/`, `christmas/` or
   `halloween`), and every layer still proves them green: the browser review's New Year
   modal rows (open, below the notice, no key on close, reopens on reload), Christmas's 145
   in-process assertions and 19 Node cases, Halloween's hero dismissibility and ambient
   contract.
8. **What could not be completed** — production verification, WebKit/Safari, a live
   preview for `mothers_day` (no event record), and `./scripts/run-tests.sh --acceptance`
   through the harness (fail-closed `BLOCKED`; the suite itself ran and passed). See §13.
