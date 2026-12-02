# Report — commemorative signed administrator preview, every implemented package

| | |
|---|---|
| **Stage / task name** | Fix + prove the signed administrator preview for `new_year`, `st_patricks_day`, `easter`, `valentines_day` (and `mothers_day`), without regressing `halloween`/`christmas` |
| **Date** | 2026-12-02 |
| **Author / agent** | AI coding agent (Cline) |
| **Branch** | `feature/modern-editorial-redesign` |
| **Start SHA** | `7aed8d441bd59cbdc167fc67743f3761c4106612` |
| **Final SHA** | unchanged — **no commit was made** (not authorised by the task; the work is in the working tree) |
| **Working tree at finish** | dirty, by design: 14 modified files + 4 new files, all listed in §3 |
| **Skills followed** | `wp-commemorative-event`, `wp-frontend-perf`, `wp-http-acceptance-matrix`, `wp-testing`, `wp-update-docs` |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md`, `docs/commemorative-events.md`, `docs/plugins/conexao-commemorative.md`, `docs/commemorative-content.md`, `docs/themes/conexao-br-irlanda.md`, `docs/testing.md`, `docs/routing.md` |

## 1. Scope completed

1. **Root cause found and fixed** for the preview failures — §4 of the plan and §12 below.
2. Every implemented commemorative package with a calendar record now renders its own
   experience under the existing signed preview, on the homepage and an internal page,
   with only its own CSS/JS, and the New Year welcome modal now opens as a real,
   correctly framed `showModal()` dialog.
3. `halloween` and `christmas` behave exactly as before (same markup, same assets, same
   interaction model; verified in every layer).
4. The **missing regression coverage** was added in the existing layers: a new
   in-process preview suite, a CSS-contract section, a Node runtime test, the HTTP
   acceptance layer extended to all six event keys, and the browser diagnostic
   generalised to all six.
5. Documentation drift corrected (`docs/commemorative-events.md`,
   `docs/themes/conexao-br-irlanda.md`).
6. Plan and evidence recorded: `docs/plans/2026-12-02-commemorative-admin-preview.md`,
   `docs/evidence/2026-12-02-admin-preview/`.

## 2. Scope NOT completed

| Not done | Why |
|---|---|
| No commit, push, deploy, release or production action | Not authorised; production is out of scope by policy |
| No change to the `conexao-commemorative` plugin | The engine and preview authorisation were correct; the defect was presentation-only |
| No `wp i18n make-pot` regeneration | Pre-existing catalogue staleness (§12); unrelated to this change and WP-CLI is unavailable locally |
| No mobile (Flutter) change | Out of scope by repository policy |
| No automated contrast/tab-order suite for the New Year card beyond the browser review | The browser review asserts the modal opens, is inside the viewport, sits below the notice, and closes/reopens correctly; a dedicated axe/a11y pass is not part of the existing commemorative layers |
| No WebKit/Safari run | Playwright's Chromium is what every existing browser script here uses |

## 3. Files added / modified / deleted

**3 added, 14 modified, 0 deleted.**

| Path | Change | Note |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/assets/css/presentations/st_patricks_day.css` | modified | Flow band `position: static` → `relative` (+ the reasoning in the comment) |
| `…/assets/css/presentations/valentines_day.css` | modified | same |
| `…/assets/css/presentations/easter.css` | modified | same |
| `…/assets/css/presentations/mothers_day.css` | modified | same (identical latent defect, not in the report's list but the same bug) |
| `…/assets/css/presentations/new_year.css` | modified | Flow band fixed; **complete welcome-dialog contract** added; landing-page rules scoped to `.ce-landing` |
| `…/assets/js/presentations/new_year/new_year.js` | modified | Reveals the close control on open, measures the top obstruction, wires the preview trigger, sets state `dismissed` for an already-dismissed session |
| `…/assets/js/commemorative.js` | modified | New **shared** `measureTopObstruction()` (exported with `TOP_OBSTRUCTION_SELECTORS`) |
| `…/assets/css/commemorative.css` | modified | Comment only: the framework's positioning/`z-index` requirement for flow bands |
| `…/tests/test-commemorative-packages.php` | modified | New sections: "A flow band must stay positioned", "The New Year welcome dialog ships the whole state machine" |
| `…/tests/test-commemorative-admin-preview.php` | **added** | The missing preview-lifecycle suite (389 assertions) |
| `tests/node/new-year-welcome.test.js` | **added** | 12 runtime cases for the New Year welcome controller |
| `tests/scripts/verify-commemorative-runtime.py` | modified | Registers the new Node file in the existing gate tuple (`min_cases: 12`) |
| `tests/acceptance/verify-commemorative-http.py` | modified | Authenticated preview layer loops all six event keys |
| `scripts/diagnostics/commemorative-browser-review.py` | modified | Per-package preview rows + a real visibility/modality probe |
| `docs/commemorative-events.md` | modified | §2: two welcome packages; the flow-band stacking rule |
| `docs/themes/conexao-br-irlanda.md` | modified | New Year welcome section; "only package with a user-controlled feature" corrected |
| `docs/plans/2026-12-02-commemorative-admin-preview.md` | **added** | Task plan (from `docs/templates/plan.md`) |
| `docs/evidence/2026-12-02-admin-preview/*` | **added** | Evidence (§14) — machine output + screenshots |

Nothing outside `wp-content/themes/conexao-br-irlanda/`, `tests/`, `scripts/diagnostics/`
and `docs/` changed. `wp-content/plugins/**` is **byte-identical**.

## 4. Runtime impact

**Yes — two presentation fixes and one contract completion. No data or scheduling
change.**

1. The four seasonal bands and the New Year band now paint **above** the homepage hero
   photograph instead of behind it. This is the visibility fix: `position: relative`
   instead of `position: static` (flow geometry is identical — no offsets are set).
2. The New Year welcome now renders the documented modal contract: a closed dialog is
   never painted, the open card is pinned below the admin bar / preview notice / sticky
   header, a real `::backdrop` is drawn, the fallback card is hidden in every wired
   state, the close control is revealed on open (≥ 44 px) and hidden on settle, and a
   session that already dismissed the welcome sets state `dismissed` instead of letting
   the parse-time guard reveal the fallback card.
3. A visitor-facing change of exactly one kind is included and intended: a previously
   dismissed New Year welcome no longer re-shows its fallback card on later page views
   in the same tab session — the documented "nothing is left behind after dismissal"
   contract.

Everything else is behaviour-neutral: the engine, the preview authorisation, the cache
bypass and the yearly resolution are untouched, and `halloween`/`christmas` markup and
interaction are unchanged.

## 4a. Scope integrity

| Check | Result |
|---|---|
| No production write, deploy, upload or activation | **confirmed** — no production host was contacted; every script refuses `conexaobr.ie` |
| No production content, Polylang or database change | **confirmed** — no content script ran; the only DB writes are the suite's temporary `[TEST]` records, deleted by the suite |
| No Flutter/mobile repository accessed | **confirmed** |
| No `.env` or secret change | **confirmed** — `git status` shows no `.env`/secret file |

## 5. Content / data impact

**None.** No record was created, updated or deleted outside the test suite's own
temporary `[TEST] Preview …` records (created and hard-deleted inside
`test-commemorative-admin-preview.php`, which asserts both that they are gone and that
every record's meta is byte-identical before and after a preview). The six real event
records (`46100`–`46111`) were only read. PT content is untouched.

## 6. Polylang impact

- **PT immutable**: yes — no title, slug, meta or translation was written.
- EN records created: **0**. The preview works in EN through the same `_ce_event_key`,
  and the new suite asserts the previewed event, package, placements and localised copy
  resolve identically under a forced `en_GB` locale (`conexao_current_locale` filter) —
  copy location and language never cross.
- Completeness gate: unchanged (the gate that failed here is `i18n_freshness`, not
  completeness; see §12).

## 7. Route / HTTP impact

- Routes added/removed/changed: **none**. Redirects: none. Sitemap: unchanged.
- The `/guias/` internal-page preview is exercised per package and renders the ambient
  placement only, never the homepage hero.
- `tests/acceptance/matrices/commemorative.json` is unchanged: every matrix row is
  unauthenticated and must keep proving a preview URL is inert without a session (it
  does — 11 rows, all passing).

## 8. Production actions

| Action | Performed? | Detail |
|---|---|---|
| Production write | **no** | |
| Deploy / upload | **no** | |
| Plugin activation | **no** | |
| Content or DB mutation | **no** | |

Production is WordPress.com (no SSH, no WP-CLI, no filesystem, no database). Whether the
live site serves these packages correctly is **NOT VERIFIED** here and needs a
separately authorised production check after release.


## 9. Verification commands and results

| Command | Exit | Result |
|---|---|---|
| `./scripts/run-tests.sh --php --only conexao-commemorative` | 0 | 7/7 suites, 260 assertions, 0 failed |
| `./scripts/run-tests.sh --php --only conexao-br-irlanda` | 1 | 78 suites, 76 passed, **2 pre-existing failures**; 5 172 passed / 46 failed |
| `./scripts/run-tests.sh --scripts` | 1 | 21 static suites, 20 passed, **1 pre-existing failure** (`verify-i18n-freshness.py`) |
| `python3 tests/acceptance/verify-commemorative-http.py` | 0 | **97 passed, 0 failed** |
| `python3 scripts/diagnostics/commemorative-browser-review.py --out …` | 0 | **111 passed, 0 failed** (Chromium 151) |
| `node --test tests/node/new-year-welcome.test.js` | 0 | **12 passed, 0 failed** |
| `python3 tests/scripts/verify-commemorative-runtime.py` | 0 | gate `pass`, 128 cases |
| `python3 scripts/verify-permanent-gates.py` | 1 | 15 gates, **14 passed, 1 failed** — `i18n_freshness`, classified **1 pre-existing, 0 new** |
| `./scripts/lint.sh` | 0 | syntax clean, **no new PHPCS violations**, PHPStan level 5 clean |
| `php scripts/generate-registry-docs.php --check` | 0 | registry OK: 11 plugins, 20 generated regions current |

`verify-permanent-gates.py` needs `CONEXAO_TEST_DB_USER` in the environment in this
local stack; without it the harness refuses 12 gates with
`CONEXAO_TEST_DB_USER is required` and reports them as `fail`. With it set, the run
above is the real result. That harness detail is recorded as a limitation (§13), not as
a product failure.

### Numeric test results

**In-process PHP, plugin layer:** 7 suites total, 7 passed, 0 failed; **260 assertions
passed, 0 failed**.

**In-process PHP, theme layer:** 78 suites total, 76 passed, 2 failed; **5 172
assertions passed, 46 failed**. The two failing suites and all 46 failing assertions are
the pre-existing pair in §12 — identical names and identical counts before and after
this change.

New/changed suites, individually re-run:

| Suite | Assertions |
|---|---|
| `test-commemorative-admin-preview.php` (**new**) | **389 passed, 0 failed** |
| `test-commemorative-packages.php` (+2 sections) | 312 passed, 0 failed |
| `test-commemorative-presentation-dispatch.php` | 129 passed, 0 failed |
| `test-commemorative-seasonal-packages.php` | 251 passed, 0 failed |
| `test-commemorative-christmas-welcome.php` | 145 passed, 0 failed |

### HTTP acceptance

1 suite (`verify-commemorative-http`), 11 matrix rows + the authenticated preview layer,
**97 assertions passed, 0 failed** — six event keys × 13 assertions plus the shared
rows. Matrix used: `tests/acceptance/matrices/commemorative.json` (unchanged).

### Static analysis

`./scripts/lint.sh`: PHP syntax clean over 605 files; PHPCS (WordPress-Extra +
WordPress-Docs + PHPCompatibilityWP) **2 792 errors / 2 383 warnings in 263 files**
against a baseline of 2 871 / 2 488 — no new violations, debt paid down in 13 sniffs;
PHPStan level 5: **no errors**.

### Script-contract results

`./scripts/run-tests.sh --scripts`: **21 static suites, 20 passed, 1 failed**
(`verify-i18n-freshness.py`, pre-existing — §12). The Node gate
`commemorative_ambient_runtime` reports **128 cases passed, 0 failed**, now including the
12 New Year cases.

### Release / build results

**Not in scope** — no plugin changed, `plugins.json` is untouched, no artifact was built
and no release was recorded.

## 10. Failure proofs / negative tests

| Proof | Result |
|---|---|
| The browser probe distinguishes "present" from "visible" | Before the fix, `document.elementFromPoint()` at the band's centre returned `img.hero-background-img` for `st_patricks_day`/`valentines_day`/`easter`; after the fix it returns the band's own copy element (`P.ce-shamrock-hero__copy`, `P.ce-heart-hero__copy`, `P.ce-easter-hero__copy`). Both readings were captured during the work. |
| Preview authorisation still refuses | `test-commemorative-admin-preview.php` proves logged-out, missing nonce, invalid nonce, wrong-key nonce, unknown key, subscriber (no `manage_options`) and administrator-without-`edit_post` all resolve nothing. |
| A visitor gets nothing | The same signed URL served anonymously renders no banner and injects no preview event (asserted in PHP **and** in the acceptance layer, per package). |
| The Node welcome test can fail | It caught a real defect during this work: a dismissed session left the page state at the guard's value, so the guard revealed the fallback card. The case failed, the controller was fixed, the case passes. |
| The CSS gate can fail | The `position: static` assertion fails if a flow package is reverted to the defective value (checked while writing the gate; the value is `assert_not_contains('position: static;')` inside the band block). |


## 11. Regression comparison

Same environment, same commands, before and after:

| | Before | After |
|---|---|---|
| Failing in-process suites (theme) | 2 — `test-stage41-rest-language.php`, `test-stage32-bilingual.php` | 2 — **the same two** |
| Failing assertion count (theme) | 46 (37 + 9) | **46 (37 + 9)** |
| Passing assertions (theme) | 4 752 | **5 172** (+420) |
| In-process suites (theme) | 77 | 78 (+1, the new preview suite) |
| Failing script-contract | 1 — `verify-i18n-freshness.py` | **the same one** |
| Failing acceptance assertions | (layer covered Halloween only) | **0 of 97** |
| Browser review | (one package, no visibility probe) | **0 of 111 across six packages** |

The diff of the failing lists is **empty**. No test was weakened, removed or allowlisted
to obtain this result.

## 12. Known pre-existing failures

| Failure | What it is | Proof it is not ours |
|---|---|---|
| `theme/…/test-stage41-rest-language.php` — 37 assertions | REST collection/detail language negotiation against the local Polylang stack (`link`, `meta`, `?lang=xx` cases) | Fails identically before (37) and after (37); no file it exercises was touched |
| `theme/…/test-stage32-bilingual.php` — 9 assertions | Bilingual content fixtures in the local test DB | Fails identically before (9) and after (9) |
| `tests/scripts/verify-i18n-freshness.py` | `conexao-br-irlanda.pot` (2026-12-01 21:02) is older than `front-page.php` (2026-12-02 13:49) **by mtime only** | `front-page.php` is unmodified (`git status` clean, `git diff HEAD` empty); the gate compares mtimes, so this is a working-tree artefact. It names a file this change never touched, and the permanent-gate runner classifies the violation as `pre_existing: 1, new: 0` |
| `i18n_freshness` in `verify-permanent-gates.py` | the same mtime condition | same; the gate report itself records `1 pre-existing, 0 new` |

## 13. Limitations

- **Production was not touched and is not verified.** Whether production serves these
  packages correctly after a release is `NOT VERIFIED`; it needs a separately authorised
  production check (WordPress.com: no CLI, no filesystem, no DB).
- **`verify-permanent-gates.py` needs `CONEXAO_TEST_DB_USER` in this local stack.**
  Without it, 12 gates fail with `CONEXAO_TEST_DB_USER is required` (a harness refusal,
  not a violation). The recorded run sets it. This is a local-harness gap, not something
  this change caused.
- **One browser engine.** Chromium 151 (Playwright). WebKit/Safari was not run, so
  `::backdrop`, `dvh` and `:modal` behaviour is verified in Chromium only.
- **The New Year modal was not re-run at 320/390 px** in this pass; its phone layout is
  CSS-only (`≤ 640 px` stacked, `dvh` + safe-area insets) and the 390 px landing rows
  still pass.
- **`_ce_ts` has no validity semantics.** It is the cache-buster; the time limit is the
  WordPress nonce's. The new suite asserts exactly that, so it cannot be mistaken for an
  expiry rule later.
- **The theme's `conexao_commemorative_resolution()` memo** is keyed by (clock,
  preview-flag), not by the previewed event — correct for one request, but it forces the
  test suite to give each simulated request its own clock. Documented in the suite.

## 14. Evidence paths

`docs/evidence/2026-12-02-admin-preview/`

| File | Proves |
|---|---|
| `browser-review.json`, `browser-review.log` | The Chromium review: 111 assertions, 0 failed — per-package banner, placement, assets, visibility/modality, the New Year modal contract, reduced motion |
| `preview-homepage-{halloween,christmas,new_year,st_patricks_day,valentines_day,easter}.png` | What an administrator actually sees for each package |
| `verify-commemorative-http.log` | 97 acceptance assertions, 0 failed (11 matrix rows + six authenticated preview rows) |
| `theme-php-suites.log` | 78 theme suites / 5 172 assertions, the two pre-existing failures named |
| `plugin-php-suites.log` | 7 engine suites / 260 assertions, all green (the engine is unchanged) |
| `script-suites.log` | 21 static suites, incl. the Node runtime gate at 128 cases |
| `permanent-gates.log` | 15 gates, 14 pass, 1 pre-existing (`i18n_freshness`, `0 new`) |
| `lint.log` | PHP syntax + PHPCS baseline + PHPStan level 5 |
| `permanent-gates.log` (same directory) | The complete gate aggregate for this run, including the `pre_existing: 1, new: 0` classification of `i18n_freshness`. No `gate.json` is committed, because the aggregate is `FAIL` only for that pre-existing condition and a dated failing artifact would misrepresent this change. |

## 15. Documentation updated

No procedure moved out of a document into a skill.

| Document | Change |
|---|---|
| `docs/commemorative-events.md` | §2: the welcome hero is `christmas` **and** `new_year`; new bullet stating that an in-flow band must stay `position: relative` (never `static`), naming the affected packages and the gates |
| `docs/themes/conexao-br-irlanda.md` | "the only package with a user-controlled feature" → two packages; new subsection **"The New Year welcome — the same contract, its own identity"** |
| `docs/plans/2026-12-02-commemorative-admin-preview.md` | new plan (scope, non-goals, findings, approach + rejected options, impacts, risks, gates) |
| `docs/reports/2026-12-02-commemorative-admin-preview.md` | this report |

## 16. Rollback / recovery

Revert the working-tree changes (`git checkout -- <the 14 modified paths>`) and delete
the added source files (and this plan/report/evidence if not wanted). **No data rollback
is needed** — nothing was persisted. Rollback does not remove the pre-existing failures in
§12 and does not undo anything in production (nothing was sent there).


## 17. Final status

**Final status: PASS WITH LIMITATION**

Every verification layer that exists in this repository ran and passed for this change —
PHP (both components), the script/Node layer, HTTP acceptance, the Chromium browser
review, lint and the registry gate — with the only failures being the recorded
pre-existing ones (`0 new`). The limitations are that production, WebKit and a 320 px
modal pass were not verified here (§13).

### Answers the task explicitly asked for

1. **Root cause.** The preview *mechanism* was correct and event-agnostic: the engine
   printed a valid signed link for all six events, honoured it, resolved the right record,
   and the theme planned the right package, placements and assets. The failure was
   **presentation**:
   - The five in-flow band packages overrode the framework's `position: absolute;
     z-index: 20` with `position: static`. `z-index` does not apply to a static box, so the
     band was painted *under* the homepage hero's own `position: absolute; z-index: 0`
     photograph: present in the DOM, invisible on screen.
   - `new_year.css` had **no dialog rules at all** (an empty
     `.ce-new-year-welcome__dialog { }`), so its welcome opened unstyled at the viewport
     origin — over the admin bar and the preview notice — with the compact fallback card
     still in the flow (duplicate content) and the close control never revealed. In
     addition the package's landing-page block re-declared the same `.ce-new-year-hero*`
     classes, so the dialog inherited the dark landing treatment: a near-white heading on
     a light card.
2. **Why Halloween and Christmas worked.** `halloween` never overrides the framework's
   positioning, so it stays an absolute overlay above the hero photo. `christmas` renders
   nothing inline — its hero exists only inside a `showModal()` dialog (top layer) plus a
   fallback card that every wired state hides — so neither depended on the stacking of a
   static in-flow box.
3. **Files modified** — §3.
4. **Fixes.**
   - `position: relative` (not `static`) for the in-flow bands of `new_year`,
     `st_patricks_day`, `valentines_day`, `easter` and `mothers_day`, with the reason
     documented in `commemorative.css` and gated by `test-commemorative-packages.php`.
   - The complete New Year welcome contract: dialog chrome/backdrop/top-layer framing,
     the six page states, fallback visibility, ≥ 44 px close control revealed on open,
     phone/desktop layout, dark-theme copy, and the card pinned below the admin bar /
     preview notice / sticky header via the **shared** `measureTopObstruction()`.
   - The landing page's `.ce-new-year-hero*` declarations scoped to `.ce-landing`, ending
     the class collision.
   - The dismissed-session state, so a returning visitor never sees the fallback card.
   - The missing regression coverage (in-process, CSS contract, Node, acceptance,
     browser) and the two documentation corrections.
5. **Package status.**

   | Package | Event record | Registered | Templates + assets | Fully implemented | Signed preview |
   |---|---|---|---|---|---|
   | `halloween` | yes | yes | yes | yes | **works (unchanged)** |
   | `christmas` | yes | yes | yes | yes | **works (unchanged)** |
   | `new_year` | yes | yes | yes | yes | **works (fixed)** |
   | `st_patricks_day` | yes | yes | yes | yes | **works (fixed)** |
   | `valentines_day` | yes | yes | yes | yes | **works (fixed)** |
   | `easter` | yes | yes | yes | yes | **works (fixed)** |
   | `mothers_day` | no record yet | yes | yes | yes | in-process proof only (same defect fixed preventively) |

   Nothing was marked "implemented" to make a test pass: all seven already declared
   `status => 'implemented'` and all seven carry real templates and assets. The gap that
   was real — and is now closed — is that four of them were **implemented but not
   previewable**, which no test detected because no test covered the preview lifecycle
   through the theme dispatcher.
6. **Automated tests** — §9/§10: plugin 7 suites / 260 assertions; theme 78 suites /
   5 172 assertions; new preview suite 389 assertions; acceptance 97 assertions; Node 12
   cases inside the 128-case runtime gate; lint, permanent gates and registry gate as
   listed.
7. **Browser tests actually completed** — Chromium 151, 1440×900, signed preview for all
   six packages: banner rendered, package identity rendered, its own hero template
   rendered, only its own CSS/JS requested, no horizontal overflow, and the package's own
   element is what the browser is actually painting at the placement (the assertion that
   would have caught the original defect); plus the New Year modal opening as a real
   `:modal`, sitting below the preview notice, closing without writing
   `ce_new_year_welcome_dismissed_v1`, reopening on reload, and no ambient decoration under
   reduced motion. **111 assertions, 0 failed.**
8. **Not completed** — production verification, WebKit/Safari, and a 320 px modal pass;
   see §13.
9. **Halloween and Christmas remain functional** — identical markup assertions, identical
   asset handles, identical dismiss behaviour, and green in the PHP, acceptance and browser
   layers before and after.
10. **Security and visitor behaviour not weakened** — the preview still requires a
    logged-in user with `manage_options` **and** `edit_post` on the canonical record
    **and** a valid per-key nonce; `_ce_ts` remains a cache-buster only; the same URL is
    inert anonymously; a preview persists nothing (record meta byte-identical, status
    untouched, `_ce_enabled`/`_ce_priority` untouched); no public query parameter can
    activate an event or a package (`commemorative_no_public_activation` passes); ordinary
    routes still ship zero commemorative bytes
    (`commemorative_no_asset_without_event` passes).

_Last verified: 2026-12-02 by the commemorative administrator-preview fix (numbers in §9
are the real output of the commands listed there)._

