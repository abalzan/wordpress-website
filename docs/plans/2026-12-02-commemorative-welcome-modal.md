# Plan — the homepage welcome dialog for every seasonal commemorative package

| | |
|---|---|
| **Task title** | Make `valentines_day`, `st_patricks_day`, `easter` (and `mothers_day`) present their homepage hero as the SAME welcome dialog `new_year`/`christmas` use, instead of an inline band, without regressing any existing package |
| **Date** | 2026-12-02 |
| **Author / agent** | AI coding agent (Cline) |
| **Branch** | `feature/modern-editorial-redesign` |
| **Repository baseline (starting SHA)** | `7aed8d441bd59cbdc167fc67743f3761c4106612` (working tree already carried the previous preview fix) |
| **Applicable skill(s)** | `wp-commemorative-event`, `wp-frontend-perf`, `wp-http-acceptance-matrix`, `wp-testing`, `wp-update-docs` |
| **Plan status** | approved (derived from the task brief) |

## 1. Scope

Four registered packages (`valentines_day`, `st_patricks_day`, `easter`, `mothers_day`)
render their `homepage_hero` placement as a plain server-rendered band in the normal
document flow. The signed administrator preview therefore shows the hero card inline
beneath the homepage hero — the reported defect — and no celebration in that group ever
gets the modal interaction that `christmas` and `new_year` already ship.

The work is to give those four packages **the same welcome-dialog contract**, through
**one shared implementation** in the existing framework (`homepage-hero.php` shell +
`assets/js/commemorative.js` + `assets/css/commemorative.css`), with each package
keeping its own artwork, palette, copy, motif and motion. No new engine, package,
placement, route, CPT, meta key, endpoint, scheduler or modal framework.

## 2. Explicit non-goals

- No change to preview authorisation, its signature, its cache bypass, or its
  "persists nothing" contract.
- No change to any event record, schedule, enabled flag, date, priority or window.
- No change to `halloween` (absolute overlay + navigation surprises) or to
  `christmas`/`new_year` (their own working welcome implementations stay byte-identical).
- No redesign of any package: same heading, copy, CTA, destination, artwork, palette,
  animations and ambient decoration.
- No new plugin-side feature; `wp-content/plugins/**` stays byte-identical.
- Not touching the Flutter/mobile repository, production, `plugins.json` or CI gates.

## 3. Relevant authoritative documents

`AGENTS.md`; `docs/engineering-standard.md` (§0, §2, §3, §8); `docs/commemorative-events.md`
(§1 dispatch, §2 presentation rules, §4 preview, §6 gates); `docs/plugins/conexao-commemorative.md`
(preview contract); `docs/commemorative-content.md` (§1 briefs — the `Modules` field);
`docs/themes/conexao-br-irlanda.md` (welcome controller + styles tables);
`docs/testing.md`; `docs/routing.md` (unchanged, consulted).

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-commemorative-event` (with `wp-testing` for the new gates) |
| **Its preconditions** | Git state recorded (branch/HEAD/worktree/stash); local stack inspected and reused; no new engine/resolver/scheduler/route; this plan exists |
| **Its guardrails that bind this task** | Reuse the registry/dispatcher/controller; preview follows the signed contract and persists nothing; no borrowed cadence or dismissal key; a modal is a real `showModal()` dialog, never an inline `<dialog open>`; package assets stay scoped; reduced motion respected; PT content immutable |
| **Its verification commands** | `./scripts/run-tests.sh --only conexao-commemorative`, `--only conexao-br-irlanda`, `--scripts`, `--acceptance`, `python3 scripts/verify-permanent-gates.py`, `./scripts/lint.sh` |
| **Its evidence location** | `docs/evidence/2026-12-02-welcome-modal/` |


## 4. Current-state findings

Recorded by reading the code and the rendered previews, not by assumption:

- `christmas/hero.php` and `new_year/hero.php` render their hero **once** inside a
  `<dialog>` that ships CLOSED, plus a compact fallback card, and promote it with
  `showModal()` from `createWelcome()` in their own package script.
- `valentines_day/hero.php`, `st_patricks_day/hero.php`, `easter/hero.php` and
  `mothers_day/hero.php` render a plain `.ce-hero` band. Their own docblocks say so
  explicitly ("No modal, no dismissal state, no JavaScript dependency").
- The shared shell `template-parts/commemorative/homepage-hero.php` is the one place
  every `homepage_hero` placement goes through, and it currently renders only
  `<div class="ce-hero-shell">…content…</div>`.
- The shared framework `assets/js/commemorative.js` already owns the cross-package
  capabilities (reduced motion, session counters, the ambient scheduler and
  `measureTopObstruction()`), so it is the documented home for a shared controller.
- `assets/css/commemorative.css` owns the placement wrapper, hero shell, ambient layer,
  focus ring and reduced-motion backstop — the documented home for shared chrome.
- The four affected packages keep the flow-band override (`position: relative`), which is
  still required: the no-JS fallback card must paint above the hero's absolutely
  positioned photograph.

**Root cause.** The defect is architectural, not visual: those four packages never
adopted the welcome contract. Their `homepage_hero` placement content template emits a
band, the shell has no dialog mode, no controller claims the node and no CSS state
machine exists — so the browser lays the card out as ordinary page content. That is why
the preview showed a large card under the hero.

## 5. Proposed approach

1. **One shell, two modes.** `homepage-hero.php` gains a `welcome` mode, activated by a
   per-placement declaration in the registry (`options.welcome`, already a preserved key
   in `conexao_commemorative_validate_package()`). In that mode the shell renders the
   root, the parse-time capability guard, the CLOSED `<dialog>`, the shared close control
   and the compact fallback card — and includes the SAME package content template exactly
   once inside the dialog. No second copy of any celebration.
   Rejected: a per-package dialog template (four copies of the same contract), and a
   CSS-only `position: fixed` workaround (leaves the card in the flow, no inertness, no
   focus containment, no dismissal).
2. **One controller in the existing framework.** `assets/js/commemorative.js` gains
   `createWelcomeDialog()`, an extraction of the proven New Year controller (state
   machine, `showModal()`, scroll lock/restore, focus restore, top-obstruction measurement
   through the shared helper, tab-session dismissal, preview auto-open with no dismissal
   write, idempotent claim, fail-closed). Each affected package script calls it with its
   own selector — no package ships a second `showModal()`.
   Rejected: copying the controller into four package files (four identical 400-line
   copies); migrating `christmas`/`new_year` in this change (behaviour-preserving refactor
   that must not be mixed with a behaviour change, and their controllers are
   regression-locked by 19 + 12 Node cases — recorded as a follow-up).
3. **One chrome, per-package identity.** `assets/css/commemorative.css` gains the
   `.ce-welcome` component (closed-dialog neutralisation, pending state, top-layer card
   pinned below the measured obstruction, `::backdrop` with a lighter preview tint,
   ≥ 44 px close control, fallback card visibility per state, phone layout, reduced
   motion). Each package stylesheet supplies only its own surface/ink/backdrop tokens, so
   the popup is native to each celebration.
4. **Regression coverage** in the existing layers: a CSS/registry-contract section in
   `test-commemorative-packages.php`, a per-package modal-markup section in
   `test-commemorative-admin-preview.php`, one Node runtime suite for the shared
   controller registered in the existing gate tuple, an extra authenticated assertion per
   package in `verify-commemorative-http.py`, and the browser diagnostic extended to the
   affected packages.

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `.../template-parts/commemorative/homepage-hero.php` | welcome branch + shared guard/dialog/close/fallback | One shell for both presentations |
| `.../inc/commemorative-presentations.php` | `options.welcome` on the four `homepage_hero` placements | Declare the contract, no new mechanism |
| `.../assets/js/commemorative.js` | new `createWelcomeDialog()` + `bootWelcomeDialogs()` | Shared controller, one source of truth |
| `.../assets/css/commemorative.css` | new `.ce-welcome` component | Shared chrome |
| `.../assets/js/presentations/{valentines_day,st_patricks_day,easter,mothers_day}/*.js` | boot the shared welcome | Claim the node |
| `.../assets/css/presentations/{...}.css` | welcome identity tokens only | Keep each celebration's surface |
| `.../template-parts/commemorative/{...}/hero.php` | `id` on the copy paragraph | `aria-describedby` target |
| `.../tests/test-commemorative-packages.php` | new sections | Registry + CSS contract |
| `.../tests/test-commemorative-admin-preview.php` | per-package modal markup | The reported defect |
| `tests/node/homepage-welcome.test.js` | **new** | Runtime proof of the shared controller |
| `tests/scripts/verify-commemorative-runtime.py` | register the new Node file | Existing gate tuple |
| `tests/acceptance/verify-commemorative-http.py` | welcome markup per package | HTTP proof |
| `scripts/diagnostics/commemorative-browser-review.py` | modality probe for the four | Browser evidence |
| `docs/commemorative-events.md`, `docs/commemorative-content.md`, `docs/themes/conexao-br-irlanda.md` | status/brief/table corrections | Documentation drift |
| `docs/plans/...`, `docs/reports/...`, `docs/evidence/...` | this plan, the report, the evidence | Repository process |

## 7. Files explicitly expected NOT to change

`wp-content/plugins/**`, `plugins.json`, `compose.yaml`, `.github/**`, `docs/routing.md`,
every event record in the database, `christmas/**` (hero, CSS, JS), `new_year/**` (hero,
CSS, JS), `halloween/**`, and the `conexao-commemorative` engine and its tests.

## 8. Content / data impact

- Records created / updated / deleted: **none** (the suites create and hard-delete their
  own `[TEST]` records).
- Portable identifiers only: the registry and the tests use package slugs and
  `_ce_event_key`; the dismissal key is derived from the event key, never a post ID.
- Does this write content? **No.** PT content changed? **No.**

## 9. Route / HTTP impact

- Routes added/removed/changed: **none**. Redirects: none. Sitemap: unchanged.
- `tests/acceptance/matrices/commemorative.json` unchanged (unauthenticated rows must
  keep proving a preview URL is inert without a session).

## 10. Polylang / English impact

- Translated types affected: none (no content, no meta).
- PT immutable: **yes**. B1/B2: unchanged (the preview key is language-independent; the
  dialog renders the localised copy the package already resolves).
- Language-scoped cache keys: unchanged; preview still bypasses caches.

## 11. Security impact

- Capabilities, nonces and `_ce_ts` semantics: **unchanged**.
- No new request parameter, endpoint, REST route or SQL. No secrets.
- The welcome presents an already-authorised placement; a visitor still receives nothing
  from a preview URL.
- Escaping: the shell escapes every attribute and label it prints (`esc_attr`,
  `esc_html`); the markup contains no user input.

## 12. Performance impact

- Queries: none added. Files: no new asset handle and no new request — the controller
  lives in the already-conditional shared framework and the chrome in the
  already-conditional shared stylesheet.
- Zero commemorative bytes on ordinary routes preserved (no active event gives no
  placement, which gives no assets).

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **no** |
| Will a deploy, upload or activation happen? | **no** |
| Who performs it, and how (production has no SSH/WP-CLI)? | Nobody; out of scope |
| What is the verification of the production result? | None claimed; local verification only |

## 14. Test plan

- In-process: new sections in `test-commemorative-packages.php` (registry
  `options.welcome` for exactly the four packages, the shared CSS state machine, and
  "no package ships its own `showModal()`") and in
  `test-commemorative-admin-preview.php` (per package: one `<dialog>`, no `open`
  attribute, the package marker inside it, the preview attribute, the fallback present).
- Node: **new** `tests/node/homepage-welcome.test.js`, registered in
  `verify-commemorative-runtime.py` with a declared minimum case count.
- Acceptance: the authenticated preview layer asserts the welcome markup per package.
- Browser: `scripts/diagnostics/commemorative-browser-review.py` extended, then run.
- Pass criteria: every commemorative suite reports `N passed, 0 failed`; the two
  pre-existing in-process failures and the one pre-existing script-contract failure keep
  exactly their current counts.

## 15. Acceptance matrix plan

No matrix row changes. The authenticated layer of `verify-commemorative-http.py` gains,
per affected package: `data-ce-welcome` present, `<dialog` present with no `open`
attribute, and the package's own hero marker inside the dialog.

## 16. Rollback plan

Revert the touched files: the change is PHP templates, CSS, JS, tests and docs only.
Nothing is persisted, so no data rollback is required. Captured before the change:
branch, HEAD, `git status`, stash count (9) and the baseline suite counts.

## 17. Documentation plan

| Document | Change |
|---|---|
| `docs/commemorative-events.md` | §2: the welcome hero list becomes six packages; the flow-band bullet explains the dialog mode |
| `docs/commemorative-content.md` | §1.4–§1.7 `Modules`: "Homepage band" becomes "Homepage welcome dialog + site-wide ambient" |
| `docs/themes/conexao-br-irlanda.md` | the welcome tables gain the shared shell/controller/styles rows |
| `docs/reports/...` | the completion report |

## 18. Release implications

No version bump and no release: no plugin change, no build-artifact change,
`plugins.json` untouched.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| The shared card changes an existing package's look | Medium | Chrome is scoped to `.ce-welcome`; identity comes from the package's own tokens; before/after screenshots |
| A visitor loses the always-visible band | **Intended** | This is the requested behaviour: the welcome opens once per tab session and leaves nothing inline after dismissal; the no-JS fallback card keeps the content reachable |
| Regressing `new_year`/`christmas`/`halloween` | Low | Their files are untouched; every layer re-runs them |
| The dialog inherits band chrome | Medium | The shared `.ce-welcome__dialog.is-welcome-open .ce-hero` rule outranks the package band rules |

## 20. Verification gates

1. `./scripts/run-tests.sh --php --only conexao-commemorative` → 7/7 suites, 0 failed.
2. `./scripts/run-tests.sh --php --only conexao-br-irlanda` → commemorative suites green;
   the overall failing list identical to the baseline.
3. `./scripts/run-tests.sh --scripts` (including the Node runtime gate).
4. `CONEXAO_TEST_DB_NAME=... ./scripts/run-tests.sh --acceptance` → 0 failed.
5. `python3 scripts/verify-permanent-gates.py` → only the recorded pre-existing failure.
6. `./scripts/lint.sh` → no new violations; registry gate clean.
7. Browser: `python3 scripts/diagnostics/commemorative-browser-review.py` → 0 failed.

## 21. Completion criteria

Every affected package opens its hero as a real modal popup in the signed administrator
preview (and, for a visitor, once per tab session), with its own identity intact, nothing
rendered inline beneath the homepage hero, `halloween`/`christmas`/`new_year` unchanged,
no security check weakened, nothing persisted, and real numbers in the report.
