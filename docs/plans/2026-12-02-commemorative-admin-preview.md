# Plan — signed administrator preview for every implemented commemorative package

| | |
|---|---|
| **Task title** | Make the signed administrator preview work for `new_year`, `st_patricks_day`, `easter` and `valentines_day` without regressing `halloween`/`christmas` |
| **Date** | 2026-12-02 |
| **Author / agent** | AI coding agent (Cline) |
| **Branch** | `feature/modern-editorial-redesign` |
| **Repository baseline (starting SHA)** | `7aed8d441bd59cbdc167fc67743f3761c4106612` |
| **Applicable skill(s)** | `wp-commemorative-event`, `wp-frontend-perf`, `wp-http-acceptance-matrix`, `wp-testing`, `wp-update-docs` |
| **Plan status** | approved (derived from the task brief) |

## 1. Scope

Make the existing signed administrator preview (`?conexao_preview=<event_key>` +
`_wpnonce` + `_ce_ts`) actually *display* the selected package for all six
implemented events that have records, and keep it displaying exactly as it does
today for `halloween` and `christmas`. The preview authorisation code is **not**
changed. The work is: restore the stacking of the in-flow homepage band, complete
the New Year welcome-dialog presentation contract, and add the missing regression
coverage (PHP, HTTP acceptance, browser, Node runtime) that would have caught both.

## 2. Explicit non-goals

- No new endpoint, query parameter, nonce, capability, scheduler, placement,
  package, route, CPT, meta key or parallel presentation engine.
- No change to preview authorisation, its signature, its cache bypass, or its
  "persists nothing" contract.
- No change to any event record, schedule, enabled flag, date, priority or window.
- No redesign of any package's artwork, copy, palette or motion language.
- No conversion of the seasonal bands (`st_patricks_day`, `valentines_day`,
  `easter`, `mothers_day`) into popups: they are in-flow bands by design.
- Not touching the Flutter/mobile repository, production, `plugins.json`, or CI gates.

## 3. Relevant authoritative documents

`AGENTS.md`; `docs/engineering-standard.md` (§0, §8, §13.2); `docs/commemorative-events.md`
(§2 welcome contract, §4 preview, §6 gates); `docs/plugins/conexao-commemorative.md`
(preview contract); `docs/commemorative-content.md` (§1 briefs, §4 calendar);
`docs/themes/conexao-br-irlanda.md` (welcome controller + styles tables);
`docs/testing.md`; `docs/routing.md` (unchanged, consulted).

## 3a. Skill workflow

| | |
|---|---|

## 4. Current-state findings

Recorded by running the code, not by reading it:

- Baseline: theme PHP 77 suites → **75 passed / 2 failed** (4 752 assertions
  passed, 46 failed; the failures are `test-stage41-rest-language.php` 37 and
  `test-stage32-bilingual.php` 9, both pre-existing and unrelated). Plugin PHP
  7 suites → **7 passed**, 260 assertions.
- Every one of the six event records exists, is `publish`, `_ce_enabled = 1`, and
  the engine prints a signed preview link for each in the editor.
- Server-side, **all six** previews already resolve correctly: banner rendered,
  `ce-package--<slug>`, `homepage_hero` + `site_wide_ambient` planned, and only
  that package's CSS/JS requested (verified by an authenticated HTTP probe).
- In a real Chromium, however: `st_patricks_day`, `valentines_day` and `easter`
  render their band **behind** the homepage hero photograph
  (`document.elementFromPoint()` at the band's centre returns
  `img.hero-background-img`), and `new_year`'s welcome dialog opens unstyled at the
  viewport origin, overlapping the admin bar, with a near-invisible heading and a
  duplicate in-flow fallback card. `halloween` and `christmas` render correctly.
- Cause: the framework lifts `homepage_hero` with `position:absolute; z-index:20`;
  each flow-band package overrides the wrapper to `position: static` (so the band
  takes its own room) and on a static box `z-index` is inert, so the hero's own
  `position:absolute; z-index:0` background paints above it. `new_year.css` also
  re-declares the `.ce-new-year-hero*` classes for its landing page, which then
  styles the dialog's hero with the dark landing treatment, and its
  `.ce-new-year-welcome__dialog` rule is empty.
- The theme dispatcher's preview path had **no test at all**: `includes/functions.php`
  cites a `test-commemorative-presentation-dispatch.php` "preview context resolves
  the package" case that does not exist.

## 5. Proposed approach

1. **Keep the band in the flow, restore its stacking.** Change the flow override in
   the four affected package stylesheets from `position: static` to
   `position: relative`, which keeps the band exactly where it is today and makes
   the framework's `z-index: 20` apply. Rejected: making the band `absolute` again
   (it would overlay the hero copy — the packages were deliberately made in-flow);
   changing the shared shell to compensate (leaves the package declaring a rule it
   cannot honour, and hides the defect instead of fixing it); a new stacking helper
   (a new mechanism for a one-word defect).
2. **Complete the New Year welcome presentation** in `new_year.css`, following the
   documented state machine (`data-ce-welcome-state`: absent/pending/open/dismissed/
   fallback/preview) with New Year's own selectors and `--ce-ny-*` tokens, and scope
   the landing-page rules under `.ce-landing` so the dialog and the landing page stop
   sharing conflicting declarations.
3. **Pin the New Year card below the obstructions** (admin bar, sticky header,
   signed-preview notice) by measuring them, as the documented contract requires.
   The measurement goes into the **shared** framework (`commemorative.js`) as
   `measureTopObstruction()`; New Year writes its own
   `--ce-new-year-welcome-obstruction-top`. `christmas.js` is left byte-identical
   (its behaviour is regression-locked by its own Node suite).
4. **Regression coverage** in the existing layers: a new in-process theme suite for
   the whole preview lifecycle across all six packages (authorisation matrix,
   resolution, dispatch, assets, markup per package), a CSS-contract assertion for
   the flow/stacking rule, an acceptance-script loop over all six event keys, a
   generalised browser-diagnostic review, and one Node runtime test for the New Year
   welcome controller (registered in the existing gate tuple).

| **Skill** | `wp-commemorative-event` (with `wp-testing` for the new gates) |
| **Its preconditions** | Git state recorded (branch/HEAD/worktree/stash); local stack inspected and reused; no new engine/resolver/scheduler/route; this plan exists |
| **Its guardrails that bind this task** | Reuse the registry/dispatcher/controller; preview follows the signed contract and persists nothing; no borrowed cadence or dismissal key; a modal is a real `showModal()` dialog; package assets stay scoped; reduced motion respected; PT content immutable |
| **Its verification commands** | `./scripts/run-tests.sh --only conexao-commemorative`, `--only conexao-br-irlanda`, `--scripts`, `--acceptance`, `python3 scripts/verify-permanent-gates.py`, `./scripts/lint.sh` |
| **Its evidence location** | `docs/evidence/2026-12-02-admin-preview/` |


## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `.../assets/css/presentations/st_patricks_day.css` | `position: static` → `relative` + comment | Band was painted behind the hero photo |
| `.../assets/css/presentations/valentines_day.css` | same | same |
| `.../assets/css/presentations/easter.css` | same | same |
| `.../assets/css/presentations/mothers_day.css` | same | identical latent defect |
| `.../assets/css/presentations/new_year.css` | same + welcome-dialog contract + `.ce-landing` scoping | Dialog unstyled, heading invisible, duplicate card |
| `.../assets/js/presentations/new_year/new_year.js` | measure obstruction, wire preview trigger | Card must sit below admin bar/banner/header |
| `.../assets/js/commemorative.js` | new `measureTopObstruction()` export | Shared home for the measurement |
| `.../assets/css/commemorative.css` | comment stating the positioning requirement | Prevent recurrence at the source |
| `.../tests/test-commemorative-admin-preview.php` | **new** | The missing preview regression suite |
| `.../tests/test-commemorative-packages.php` | new CSS-contract section | Flow stacking + New Year state machine |
| `tests/node/new-year-welcome.test.js` + `tests/scripts/verify-commemorative-runtime.py` | **new** test + gate entry | Runtime proof of the welcome controller |
| `tests/acceptance/verify-commemorative-http.py` | loop all six event keys | HTTP proof per package |
| `scripts/diagnostics/commemorative-browser-review.py` | generalise + per-package visibility | Browser evidence per package |
| `docs/commemorative-events.md`, `docs/themes/conexao-br-irlanda.md` | status/welcome corrections | Documentation drift |
| `docs/plans/…`, `docs/reports/…`, `docs/evidence/…` | this plan, the report, the machine evidence | Repository process |

## 7. Files explicitly expected NOT to change

`wp-content/plugins/conexao-commemorative/**` (the engine, preview authorisation and
cache are correct and must stay byte-identical), `plugins.json`, `compose.yaml`,
`.github/**`, `docs/routing.md`, every event record in the database,
`assets/js/presentations/christmas/christmas.js`, `halloween.css` (Halloween keeps its
absolute overlay), `docs/commemorative-content.md` briefs (no copy changes).

## 8. Content / data impact

- Records created / updated / deleted: **none**. The in-process suite creates and
  deletes its own temporary `[TEST]` records, exactly as the engine's preview suite
  already does.
- Portable identifier strategy: the preview link and the tests use `_ce_event_key`,
  never a post ID or a slug.
- Does this write content? **No.** No dry-run/apply cycle is needed.
- PT content changed? **No.**

## 9. Route / HTTP impact

- Routes added/removed/changed: **none**.
- Redirects: none. Sitemap: unchanged.
- HTTP matrix rows: no matrix rows change (they are unauthenticated). The
  *authenticated* layer of `tests/acceptance/verify-commemorative-http.py` grows from
  one event key to six.

## 10. Polylang / English impact

- Translated types affected: none (no content, no meta).
- PT immutable: **yes**.
- B1/B2: unchanged; the preview works in PT and EN through the existing
  `conexao_commemorative_preview` key, which is language-independent by design.
- Language-scoped cache keys: unchanged (preview still bypasses caches).
- Completeness gate: not affected (`0` expected, unchanged).

## 11. Security impact

- Capabilities checked: `manage_options` + `edit_post` on the canonical record,
  **unchanged** (asserted by the existing plugin suite, which must stay green).
- Nonces: unchanged; `_wpnonce` + per-key action and the `_ce_ts` cache-buster stay.
- Sanitisation/escaping: unchanged; the new CSS/JS touches no user input.
- SQL: none added (WP APIs only). REST surface: none. Secrets: none.

## 12. Performance impact

- Queries: none added. `measureTopObstruction()` reads cached layout from three
  selectors, once on open plus `load`/`fonts.ready`/`resize` while open.
- Caching: unchanged. Assets: unchanged files and handles, no new request; zero

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **no** |
| Will a deploy, upload or activation happen? | **no** |
| Who performs it, and how (production has no SSH/WP-CLI)? | Nobody; out of scope |
| What is the verification of the production result? | None claimed; local verification only |

## 14. Test plan

- In-process: **new** `theme/conexao-br-irlanda/tests/test-commemorative-admin-preview.php`
  (preview authorisation matrix, resolution for published/disabled/draft/out-of-window,
  package dispatch + assets + markup for all six packages, homepage vs internal route,
  PT/EN copy, "preview persists nothing"); plus a new CSS-contract section in
  `test-commemorative-packages.php`.
- Node: **new** `tests/node/new-year-welcome.test.js`, registered in
  `verify-commemorative-runtime.py` with a declared minimum case count.
- Acceptance: authenticated layer looped over the six event keys.
- Browser: `scripts/diagnostics/commemorative-browser-review.py` extended and run.
- Registry drift: not applicable (`plugins.json` untouched) — the check still runs.
- Pass criteria: every commemorative suite reports `N passed, 0 failed`; the two
  pre-existing failures stay exactly as they are (counts compared); the acceptance and
  browser scripts report 0 failed.

## 15. Acceptance matrix plan

No `matrices/commemorative.json` row changes: every row there is unauthenticated and
must keep proving that a preview URL is inert without a session. The new assertions
live in the authenticated layer of `verify-commemorative-http.py` and assert, per
event key: preview returns 200, `data-preview="1"` present, `ce-package--<slug>`
present, `ce-placement--homepage_hero` present, only that package's stylesheet handle
present, the package's own hero marker present, and the same query on `/guias/`
showing the ambient placement only.

## 16. Rollback plan

Revert the commit(s): the change is CSS/JS/tests/docs only. Nothing persisted, so no
data rollback is required. Captured before the change: branch, HEAD, `git status`,
stash count (9), and the baseline suite counts above.

## 17. Documentation plan

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/commemorative-events.md` | §2: a welcome hero is `christmas` **and** `new_year`; state the flow-band stacking rule | — |
| `docs/themes/conexao-br-irlanda.md` | package-content row and the welcome tables name the New Year dialog, its styles and controller | — |
| `docs/reports/…` | the completion report | — |

## 18. Release implications

No version bump and no release in scope: no plugin changes, no build artifact change,
`plugins.json` untouched.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| The `position: relative` change shifts a band's layout | Low — `relative` with no offsets is flow-identical | Browser rasters before/after at 1440 px and 390 px |
| The new New Year CSS changes the landing page | Medium | Landing declarations are only *scoped* to `.ce-landing`, never edited |
| Touching Christmas indirectly | Low | `christmas.js`/`christmas.css` untouched; Christmas re-run in every layer |
| Scope creep into redesigning the packages | Medium | The brief fixes copy/art; only stacking and dialog chrome change |

## 20. Verification gates

1. `./scripts/run-tests.sh --only conexao-commemorative --php` → 7/7 suites, 0 failed.
2. `./scripts/run-tests.sh --only conexao-br-irlanda --php` → all commemorative suites
   green; overall failures identical to the baseline (2 suites).
3. `./scripts/run-tests.sh --scripts` (includes the Node runtime gate with the new case).
4. `CONEXAO_TEST_DB_NAME=… ./scripts/run-tests.sh --acceptance` → 0 failed.
5. `python3 scripts/verify-permanent-gates.py` → all gates pass.
6. `./scripts/lint.sh` → no new violations; `php scripts/generate-registry-docs.php --check` → no drift.
7. Browser: `python3 scripts/diagnostics/commemorative-browser-review.py` → 0 failed.

## 21. Completion criteria

Every implemented, recorded commemorative event can be inspected by an authorised
administrator through the existing signed preview, on the homepage and an internal
page, in PT and EN, with only its own package assets — with `halloween` and
`christmas` unchanged, no security check weakened, no persisted change, and real
numbers in the report.

  commemorative bytes on ordinary routes preserved.
