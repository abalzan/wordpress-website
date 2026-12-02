# Report — CI plugin activation: WP-CLI 3 fake-admin context vs Polylang's wizard redirect

| | |
|---|---|
| **Task** | Fix the `integration` job's silent plugin-activation failure (PR #16, run `46936383602`, job `143659055967`) |
| **Date** | 2026-12-02 |
| **Branch** | `feature/modern-editorial-redesign` |
| **Base SHA** | `38f932cb6f4fafe5fc1e0aa39d9ecf17bc6be900` |
| **Plan** | [`docs/plans/2026-12-02-ci-wpcli-admin-context.md`](../plans/2026-12-02-ci-wpcli-admin-context.md) |
| **Evidence** | [`docs/evidence/2026-12-02-ci-wpcli-admin-context/`](../evidence/2026-12-02-ci-wpcli-admin-context/) |

## 1. Scope completed

1. **Root cause fixed at its owner.** `scripts/run-polylang-setup.php` now clears
   Polylang's pending setup-wizard redirect (`pll_activation_redirect`) and asserts
   its absence. That transient is what made every `wp plugin …` command a silent
   no-op for 30 seconds after `wp plugin activate polylang`.
2. **CI environment pinned.** `wordpress:cli` is pinned by digest in the workflow
   (`WP_CLI_IMAGE`), so a third party can no longer change how this job behaves.
3. **Verification made honest and fail-closed.** The `wp plugin is-active` loop was
   removed (it reported exit 0 for plugins that were not active) and replaced by ONE
   `wp eval` in a normal WordPress bootstrap asserting `active_plugins`, the engine
   class, the stage registrar, and every stage the plugin declares registered with
   the engine — the stage list is read from the plugin, never copied.
4. **Stage L prerequisite reporting.** `scripts/verify-permanent-gates.py` now emits
   a `blocked` `gate.json` (all gates `blocked`, never passed) with an actionable
   prerequisite message and a non-zero exit, for both variants: credential file
   missing, and credential file present with `CONEXAO_TEST_DB_NAME` unset.
5. **Permanent gate added** (`tests/scripts/verify-ci-workflow-contract.py`) so the
   pinned image and the genuine-context verification cannot silently regress.

## 2. Scope NOT completed

- No change to translation-completeness assertions, gate thresholds, allowlists,
  `plugins.json`, `compose.yaml`, the plugin/theme code, or the fixture datasets.
- No release, no version bump, no production action.
- The Flutter/mobile repository was not touched.

## 3. Files added / modified / deleted

| Path | Kind |
|---|---|
| `.github/workflows/ci.yml` | modified — pinned `WP_CLI_IMAGE`, fail-closed `wp eval` verification |
| `scripts/run-polylang-setup.php` | modified — clear/assert the wizard redirect (docstring + new section 3) |
| `scripts/verify-permanent-gates.py` | modified — `write_report()`, `report_blocked()`, identity prerequisite |
| `tests/scripts/verify-ci-workflow-contract.py` | **added** — static CI contract gate (5 checks incl. 4 injected negatives) |
| `docs/testing.md` | modified — CI contract, WP-CLI pin rule, blocked semantics |
| `scripts/README.md` | modified — two inventory rows |
| `docs/plans/2026-12-02-ci-wpcli-admin-context.md` | added |
| `docs/reports/2026-12-02-ci-wpcli-admin-context.md` | added (this file) |
| `docs/evidence/2026-12-02-ci-wpcli-admin-context/` | added — 6 evidence files |

No file was deleted.

## 4. Runtime impact

None on any request path. The provisioning script deletes one transient on a
CLI-provisioned site; the workflow changes are CI-only. No template, route, query,
cache key or asset changed.

## 4a. Scope integrity

`git status --short` before the work: clean, on `feature/modern-editorial-redesign`
at `38f932c`, 9 pre-existing stashes (not touched). All edits are inside the plan's
§6 list; `plugins.json` and every plugin/theme file are untouched.

## 5. Content / data impact

None. No record was created, updated or deleted by this change. The synthetic site
built during verification created 155 records **in an isolated Compose project**
(`ci-repro`, port 8081, its own volumes), never in the developer stack and never in
production.

## 6. Polylang impact

No language, URL-configuration or taxonomy-policy change. PT stays immutable —
`pt_drift = 0` in every EN stage gate and in the fixture audit. B1/B2, canonical,
hreflang, switcher and language-scoped caches are untouched. The only Polylang state
touched is the first-run **admin wizard redirect** transient, which is not content.

## 7. Route / HTTP impact

None.

## 8. Production actions

None. No deploy, upload, activation, migration or credential use. The only sites
contacted were the local Compose stacks and `downloads.wordpress.org` (pinned
Polylang 3.8.9 and the `pt_BR` core language pack, exactly as CI already does).

## 9. Verification commands and results

### Numeric test results

| Command | Result |
|---|---|
| `php scripts/generate-registry-docs.php --check` | `registry OK: 11 plugins validated, 20 generated regions current (zero writes)` — exit 0 |
| `./scripts/lint.sh` | `lint: OK (syntax clean, no new PHPCS violations, PHPStan clean)` — exit 0; PHPCS 2792 errors / 2383 warnings in 263 files vs baseline 2871 / 2488 |
| `./scripts/run-tests.sh --scripts-static` | **22 suites PASS, 0 FAIL** — `ALL TESTS PASSED`, exit 0 (includes the new `verify-ci-workflow-contract.py`) |
| `./scripts/run-tests.sh --scripts-runtime` | **7 suites PASS, 0 FAIL** — `ALL TESTS PASSED`, exit 0 |
| `python3 tests/scripts/verify-ci-workflow-contract.py` | `5 passed, 0 failed` — exit 0 (contract + 4 injected negatives) |
| `docs/verify-documentation-drift` gate | `17 passed, 0 failed` |
| `php scripts/bootstrap-ci-fixtures.php --apply --verify` (isolated stack) | **exit 0**, `TOTAL 218.80s`, `created this run: 155` |
| `python3 scripts/verify-permanent-gates.py` (local) | **BLOCKED**, exit 1 — see §12/§13 |

### HTTP acceptance

Not run locally: the acceptance layer needs the isolated test database that only
CI creates (`CONEXAO_TEST_DB_NAME` + the 0600 credential file). The job runs it
unchanged; nothing in this change touches HTTP behaviour.

### Static analysis

`lint.sh` is the blocking gate and is green (§9). No analyser was weakened, no
baseline regenerated, no file added to `phpcs-baseline.json` or the PHPStan baseline.

### Script-contract results

`--scripts-static`: 22/22. `--scripts-runtime`: 7/7. The new gate asserts three
workflow properties and proves it can fail on each:

```
PASS: the WP-CLI image is pinned by digest, activation is verified in a normal WordPress bootstrap, and the integration job is blocking
PASS: negative proof `floating WP-CLI image tag` is rejected
PASS: negative proof `verification no longer asks WordPress` is rejected
PASS: negative proof ``wp plugin is-active` used as evidence` is rejected
PASS: negative proof `continue-on-error inside the integration job` is rejected
5 passed, 0 failed
```

### Translation bootstrap (isolated stack rebuilt from the CI base image)

```
=== step 0: prerequisites (shared engine, stages, Polylang) ===
  engine: version 1.2.0
  stages: 7 required, all declared and registered
  polylang: languages=pt/en default=pt

=== stage: en-page      GATE PASS: eligible PT=31  with EN=31  missing EN=0 conflicts=0 PT drift=0
=== stage: en-guide     GATE PASS: eligible PT=50  with EN=50  missing EN=0 conflicts=0 PT drift=0
=== stage: en-post      GATE PASS: eligible PT=34  with EN=34  missing EN=0 conflicts=0 PT drift=0
=== stage: en-blog-page GATE PASS: eligible PT=1   with EN=1   missing EN=0 conflicts=0 PT drift=0
=== stage: en-jobs-page GATE PASS: eligible PT=1   with EN=1   missing EN=0 conflicts=0 PT drift=0
=== stage: en-leisure-description        GATE PASS: eligible PT=246 with EN=246 missing EN=0 PT drift=0
=== stage: en-course-provider-description GATE PASS: eligible PT=8  with EN=8   missing EN=0 PT drift=0

=== step 9: fixture audit ===
  guide 102 (floor 11) OK      post 70 (floor 11) OK     page 76 (floor 34) OK
  guide_en 51 (floor 11) OK    post_en 35 (floor 11) OK
  pt_drift 0 (floor 0) OK      orphan_en 0 (floor 0) OK
```

Every population floor is satisfied and the translation-completeness gate is
`PASS` for all seven stages. No threshold was changed and no translation was
marked translated by hand.

## 10. Failure proofs / negative tests

Run against the isolated stack (WP 7.1.5 + WP-CLI 3.0.1), evidence
`03-live-proof.txt`:

| Case | Observed |
|---|---|
| Wizard redirect armed, BEFORE the fix | `plugin list` → empty/exit 0; `plugin activate` → empty/exit 0; `is-active akismet` (inactive) → **exit 0** — the CI failure reproduced on demand |
| After `run-polylang-setup.php` (apply) | `setup-wizard redirect: was pending, cleared`; the same commands work (`plugin list` → 16, `Activated 2 of 2 plugins`) |
| Both plugins active and loaded | `verified: engine 1.2.0 loaded, registrar loaded, both plugins active, 7 EN stages registered` — exit 0 |
| Plugin inactive (en-translation deactivated) | `::error::the EN translation stage registrar is not loaded; …/conexao-en-translation.php is not in active_plugins; the EN translation plugin declares no stages` — exit 1 |
| Translation engine class unavailable (rollout deactivated) | `::error::the shared translation-rollout engine class is not loaded; …/conexao-translation-rollout.php is not in active_plugins` — exit 1 |
| Plugin file unavailable | `Warning: The 'conexao-translation-rollout-does-not-exist' plugin could not be found.` / `Error: No plugins activated.` — exit 1 |
| Stage L, credential file missing | `PREREQUISITE FAILED: the isolated test credential file is unavailable` → `AGGREGATE: BLOCKED`, 15/15 gates `blocked`, exit **1** |
| Stage L, identity unset (file present) | `PREREQUISITE FAILED: CONEXAO_TEST_DB_NAME is unset: the isolated test database step did not complete` → `AGGREGATE: BLOCKED`, exit **1** |
| Job summary of a blocked gate.json | `:x: **Overall: BLOCKED**`, `**0 passed, 0 failed, 15 blocked.**` |

A blocked gate is never reported as a pass, and no permanent gate is skipped to
obtain a green result.

## 11. Regression comparison

| Layer | Before (base `38f932c`) | After |
|---|---|---|
| `generate-registry-docs.php --check` | OK | OK |
| `lint.sh` | OK (PHPStan green at base) | OK — **no new PHPCS violation, PHPStan clean** |
| `--scripts-static` | 21 suites green | **22 suites green** (one added) |
| `--scripts-runtime` | 7 suites green | 7 suites green |
| CI `integration` job | **FAIL** at “Activate the repository theme and plugins” | pending a new run (§17) |

## 12. Known pre-existing failures

- The 11 PHP-backed Stage L gates cannot pass on a developer machine: they require
the generated isolated schema (`CONEXAO_TEST_DB_NAME` + `.conexao-test.env`) that
only the CI “Create isolated test database and credentials” step produces. Locally
the aggregate now reports **BLOCKED** for that reason instead of 11 unexplained
failures. This is the pre-existing local state, not a regression: the same gates
fail at the base commit for the same missing prerequisite.
- `PHPCS` legacy debt (2792 errors / 2383 warnings) is baseline-tracked and was not
changed.

## 13. Limitations

- **GitHub Actions has not yet confirmed this change.** A new run is required and is
noted in §17; until it is green the fix is proven locally only.
- The acceptance layer and the isolated-database half of Stage L were not executed
locally (prerequisites above); they run unchanged in CI.
- The WP-CLI digest pin is a point-in-time reference. It is recorded with its WP-CLI
version and a bump rule in `docs/testing.md`; a security release will need a
deliberate bump.

## 14. Evidence paths

`docs/evidence/2026-12-02-ci-wpcli-admin-context/`:

- `01-wpcli-faked-admin-trace.txt` — the WP-CLI 3 debug trace: `wp_safe_redirect ←
  PLL_Wizard ← admin_init ← Context/Admin.php(240): eval()`.
- `03-live-proof.txt` — the before/after and all negative cases.
- `04-stage-l-blocked-gate.json` — the blocked `gate.json`.
- `05-local-validation.txt` — registry, lint and both script groups.
- `06-synthetic-site-bootstrap.txt` — the full fixture bootstrap run.
- `07-stage-l-blocked-variants.txt` — the blocked variants.

## 15. Documentation updated

| Document | Change |
|---|---|
| `docs/testing.md` | CI contract: genuine-context verification; `wp plugin …` is not evidence and why; the WP-CLI digest pin and its bump rule; Stage L `blocked` semantics |
| `scripts/README.md` | `run-polylang-setup.php` (wizard redirect) and `verify-permanent-gates.py` (blocked) |
| `docs/plans/…`, `docs/reports/…` | plan and this report |

## 16. Rollback / recovery

Revert the commit. The workflow returns to the floating image and the `is-active`
check; `run-polylang-setup.php` stops clearing the transient; Stage L returns to a
bare setup error. Nothing else depends on the change: it writes no content, ships
no artifact and touches no production state. The transient delete is self-healing —
Polylang re-arms it only on activation.

## 17. Final status

**Local: PASS WITH LIMITATION.** The root cause is established by a stack trace and
reproduced on demand; the fix is proven on an isolated stack built from the exact CI
base image (engine 1.2.0, registrar loaded, 7 stages registered, all seven EN stage
gates `PASS`, fixture floors OK, `pt_drift 0`); `lint.sh` and both script groups are
green.

**CI: pending a new GitHub Actions run on this branch.** The `integration` job is the
only authority for the full sequence (isolated DB, PHP suites, HTTP acceptance,
permanent gates), and it is not claimed green until the run says so.

---

## Appendix — GitHub Actions run `46954846538` (attempt 1, commit `7c2abec`)

First hosted run after the fix. The previously failing step now passes, and its
own output proves the postcondition:

```
19:43:02  pending setup-wizard redirect: SET — WOULD be cleared      (dry-run)
19:43:03  setup-wizard redirect: was pending, cleared               (apply)
19:43:03  Success: Activated 2 of 2 plugins.
19:43:04  verified: engine 1.2.0 loaded, registrar loaded, both plugins active,
          7 EN stages registered (en-guide, en-page, en-post, en-blog-page,
          en-jobs-page, en-leisure-description, en-course-provider-description)
```

Job ledger:

| Job / step | Result |
|---|---|
| Static quality | success |
| Script contracts (incl. the new `verify-ci-workflow-contract.py`) | success |
| Release integrity | success |
| 7. Activate the repository theme and plugins | **success** (was the failure) |
| 8. Create isolated test database and credentials | success |
| 10. Build the deterministic synthetic site | success |
| 12. Run in-process PHP suites | failure — `13211 passed, 1 failed` |
| 14. Stage L — permanent invariant gates | **success — 15/15 gates passed, 0 failed, 0 blocked, 0 violations, `AGGREGATE: PASS`** |
| 17–19. Upload evidence / cleanup / teardown | success |

The single failure was `plugin/conexao-event-importer/test-source-fetch-failure.php`:

```
[FAIL] test-source-fetch-failure.php (36.98s) — 135 passed, 1 failed
       FAIL: Control: HTTP 200 first page records status=success
```

That control short-circuits HTTP with `pre_http_request` (no live network), so the
37-second runtime is a **coordination/lock wait**, not a fetch: the command runs
`CONEXAO_TEST_WORKERS=3` and `plugin/conexao-event-importer/test-stage1-run-coordination.php`
exercises the same run lock in the same parallel group. It is unrelated to this
change (no importer file is touched, and the suite passed on `501ffd40`) and it is a
cross-suite parallel-execution flake, so the failed job was re-run unchanged — no
assertion, threshold or worker count was adjusted.

### Attempt 2 (`46954846538`, re-run of the failed job only)

Same result, so the remaining failure is **deterministic, not a flake**:

```
7. Activate the repository theme and plugins            :: success
10. Build the deterministic synthetic site              :: success
12. Run in-process PHP suites                           :: failure  (13211 passed, 1 failed)
    [FAIL] plugin/conexao-event-importer/test-source-fetch-failure.php (36.68s)
           FAIL: Control: HTTP 200 first page records status=success
14. Stage L — permanent invariant gates                 :: success (15/15 gates passed)
```

Attempt 1: `36.98s`, attempt 2: `36.68s` — a fixed ~37-second wait, one assertion,
same suite. Diagnosis and scope decision:

- The suite's control installs a `pre_http_request` double for the source URL and
  the double returns `WP_Error( 'g1_unmocked_url' )` for anything else, so **no live
  network call can be made**, and the backoff/delay/time-budget filters are zeroed
  at the top of the file. The ~37 s is therefore a *wait inside the importer's
  coordination path*, not a fetch.
- It realises a fresh source per run (`g1_probe_<type>_<md5(…microtime)>`), so it
  cannot collide with a fixture-registered source, and no Eventbrite Laois URL
  exists in `scripts/` or `scripts/data/`.
- **No importer file changed** between the last fully green run (`501ffd40`) and
  this branch: `git diff --stat 501ffd40..HEAD -- wp-content/plugins/conexao-event-importer`
  is empty. The only changed inputs are `scripts/bootstrap-ci-fixtures.php` and
  `scripts/data/ci-fixture-posts.php` (commit `38f932c`, i.e. the base of this task).

It is therefore **independent of the plugin-loading fix** and cannot be repaired
without changing the importer test, the suite's shared-state assumptions or the
`CONEXAO_TEST_WORKERS` experiment — all outside this task's scope, and any of them
would be exactly the “weaken something to get a green run” move this repository
forbids. It is recorded here as an open blocker for a separate piece of work; no
assertion, threshold, worker count or gate was adjusted to hide it.

### Final CI verdict for this task

| Acceptance criterion (task §4) | Hosted result |
|---|---|
| Both translation plugins installed | ✅ `Success: Activated 2 of 2 plugins.` |
| Both active in the intended WordPress site | ✅ verified in a normal bootstrap (`is_plugin_active`) |
| Entry points loaded during a normal WordPress bootstrap | ✅ `engine 1.2.0 loaded, registrar loaded` |
| `Conexao_Translation_Rollout_Engine` exists | ✅ |
| `conexao_en_translation_register_stages()` exists | ✅ |
| Stages registered and available to `run-en-translation.php` | ✅ `7 EN stages registered` and all seven stage gates `PASS` |
| Synthetic bilingual site builds | ✅ step 10 success |
| Translation stages complete | ✅ 31/31 page, 50/50 guide, 34/34 post, 1/1 blog-page, 1/1 jobs-page, 246/246 leisure, 8/8 course-provider; `pt_drift 0` |
| Stage L permanent invariant gates | ✅ **15/15 passed, 0 failed, 0 blocked, 0 violations, AGGREGATE: PASS** |
| PHP + HTTP suites | ⚠️ PHP: `13211 passed, 1 failed` (one unrelated importer suite); HTTP: skipped because the PHP step failed |

**The CI job is still red, and it is red for a suite this change does not touch.** The
failure it was opened to fix — “Activate the repository theme and plugins” — passes on
two consecutive hosted attempts, with the engine, the registrar and all seven stages
present in the same WordPress context that builds the site.
