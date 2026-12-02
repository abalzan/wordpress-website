# Report — conexao-event-importer: the healthy control's expired fixture date (CI `test-source-fetch-failure.php`)

| | |
|---|---|
| **Stage / task name** | Diagnose and fix the remaining GitHub Actions integration failure for PR #16 |
| **Date** | 2026-12-02 |
| **Author / agent** | Cline (AI agent) |
| **Branch** | `feature/modern-editorial-redesign` |
| **Start SHA** | `a0e55428cb567164e8ff4887098b8c0c03a8e2db` |
| **Final SHA** | one commit on this branch — `fix(tests): the G1 healthy-control fixture date must never expire` (identified by subject: this report lives in that commit, so amending changes its hash) |
| **Working tree at finish** | clean (this task's change only) |
| **Skills followed** | `wp-repository`, `wp-testing`, `wp-write-in-process-test`, `wp-update-docs` |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md` §0/§8/§9, `docs/testing.md`, `docs/templates/report.md` |

## 1. Scope completed

The failing assertion was `Control: HTTP 200 first page records status=success`
in `plugin/conexao-event-importer/test-source-fetch-failure.php`.

**Root cause: the fixture's calendar, not the importer.** Both synthetic
Eventbrite events carried the literal date `2026-12-01`. `Conexao_Event_Date_Filter`
treats a date-only event as running until 23:59 on its final day, so from
2026-12-02 00:00 Dublin onward both events were — correctly — `PAST`. The engine
recorded them as `skipped`, `Conexao_Import_Result::maybe_warn()` raised the status
from `success` to `warning`, and the control failed. `found` stayed 2 and
`fatal_errors` stayed empty, which is why the failure looked unexplained: only the
status assertion tripped.

Measured evidence from the pre-fix run (§9) — the double was intercepted once, the
parser extracted both events, and the past-event filter rejected them:

```
status=warning  found=2  created=0  skipped=2  failed=0  complete=true
- skipped | G1 probe event 0 | Would skip: the event has already ended (2026-12-01 23:59).
- skipped | G1 probe event 1 | Would skip: the event has already ended (2026-12-01 23:59).
```

Delivered: the fixture dates are derived (`g1_future_date()`), and the control now
proves interception, parsing, classification, `status=success`, `found=2`, no fatal
errors, a `success` Import History row and no cooldown — see §5.

## 2. Scope NOT completed

- No plugin/theme runtime file was changed, because no runtime defect existed.
- `.github/workflows/ci.yml` was not touched: no CI gate was weakened.
- The mapping of `2026-12-01` in `test-source-pagination-completeness.php` was left
  alone (it passes today because `found` counts parsed events before the date
  filter). Recorded in §12 as a latent rot risk, not a current failure.

## 3. Files added / modified / deleted

| Path | Change | Note |
|---|---|---|
| `wp-content/plugins/conexao-event-importer/tests/test-source-fetch-failure.php` | modified | derived fixture dates + 16 new control assertions + real-run history/cooldown/cleanup block |
| `docs/testing.md` | modified | new §Fixtures rule: fixture dates are derived; write-capable suites delete what they create |
| `docs/reports/2026-12-02-importer-control-fixture-date.md` | added | this report |

**1 added, 2 modified, 0 deleted.** One `wp-content/` file changed: a test file
only. No other area was touched.

## 4. Runtime impact

**None.** The change is confined to a test suite and documentation: no plugin, no
theme, no template, no script. Verified by `git diff --name-only` — the only
`wp-content/` path is `.../conexao-event-importer/tests/test-source-fetch-failure.php`.

## 4a. Scope integrity

| Check | Result |
|---|---|
| No production write, deploy, upload or activation | confirmed |
| No production content change or Polylang change | confirmed |
| No application behaviour change outside a test file | confirmed |
| No Flutter/mobile repository accessed | confirmed |
| No production host contacted (every request went to a `pre_http_request` double) | confirmed |

## 5. The fix and the regression coverage

1. `g1_future_date( $days_ahead = 45 )` derives a `Y-m-d` date from "now"; it is used
   by `g1_eventbrite_page_html()` and by the later-page fixture. The docblock records
   the expiry date and the exact symptom, so nobody re-introduces a literal.
2. The dry-run control now asserts, in order: one request issued (the double is
   intercepted), the request URL is the configured first-page URL, `status=success`,
   `found=2`, no fatal errors, `complete=true`, two events reached the per-event
   pipeline, both were classified for import, and zero were skipped.
3. A new real-run block ("a healthy first page is recorded as a success history row")
   proves what a dry run cannot — that the production path writes
   `Import History status=success, found=2, complete=true`, creates both events, and
   leaves the source eligible (no cooldown). It then deletes the events it created,
   so the suite stays repeatable.

The negative cases were **not** weakened: the 401/403/408/500/502/503 and transport
cases still assert `failed` with fatal-error evidence, and 429 still asserts
`rate_limited` with `complete=false` and `incomplete_reason=rate_limited`.


## 6. Focused test results

```
php wp-content/plugins/conexao-event-importer/tests/test-source-fetch-failure.php
  before: 135 passed, 1 failed   (FAIL: Control: HTTP 200 first page records status=success)
  after : 151 passed, 0 failed
```

Failure proof (§10) — the same suite with `g1_future_date()` forced back to
`2026-12-01`: **145 passed, 6 failed**, and the messages now name the cause:

```
FAIL: Control: HTTP 200 first page records status=success (got "warning")
FAIL: Control: both parsed events are classified for import (none was skipped) — expected 2, got 0
FAIL: Control: no event is skipped (a skipped event is a warning-severity outcome) — expected 0, got 2
FAIL: Control (real run): HTTP 200 first page records status=success (got "warning")
FAIL: Control (real run): both events are created
FAIL: Control (real run): Import History records status=success
```

## 7. Related importer test results

| Suite | Result |
|---|---|
| `test-source-fetch-contract.php` | 55 passed, 0 failed |
| `test-source-pagination-completeness.php` | 24 passed, 0 failed |
| `test-eventbrite-importer.php` | 68 passed, 0 failed |
| `test-eventbrite-rate-limit.php` | 87 passed, 0 failed |
| `test-eventbrite-checkpoint.php` | 91 passed, 0 failed |
| `test-request-retry-policy.php` | 59 passed, 0 failed |
| `test-request-reuse.php` | 53 passed, 0 failed |
| `test-stage1-run-coordination.php` | 47 passed, 0 failed |
| `test-source-not-found-reconciliation.php` | 57 passed, 0 failed |
| `test-import-history-dashboard.php` | 157 passed, 0 failed |
| `test-import-continuation.php` | 286 passed, 0 failed — after clearing a stale local test-DB lock, see §12 |

## 8. Full PHP layer and Stage L

`CONEXAO_TEST_TIMEOUT=900 ./scripts/run-tests.sh --php` — exit **1**, with this
summary (log `/tmp/full-php2.log`):

```
In-process PHP suites: 167 total, 164 passed, 2 failed
  WordPress bootstrap failures: 1
Assertions: 12982 passed, 46 failed
failing suites:
  - theme/conexao-br-irlanda/test-stage41-rest-language.php
  - theme/conexao-br-irlanda/test-stage32-bilingual.php
```

- This suite passed inside the layer:
  `plugin/conexao-event-importer/test-source-fetch-failure.php (42.81s) — 151 passed, 0 failed`.
- All 46 failing assertions belong to the two theme suites above, which are
  **pre-existing local baseline debt**: the same suites with the **identical counts**
  (185 passed / 37 failed and 41 passed / 9 failed) are recorded in five earlier
  reports (2026-11-29, 2026-11-30 ×2, 2026-12-01 ×2). Re-run on this session's
  **pristine tree** (`git checkout --` of my file): identical results —
  `185 passed, 37 failed` and `41 passed, 9 failed`. Their cause is data, not code:
  the local isolated database is a clone of the development database and lacks the
  EN-translation pilot fixtures that only the CI-only
  `scripts/bootstrap-ci-fixtures.php` builds.
- One suite was labelled `[BLOCKED] … WordPress bootstrap failed` by the runner:
  `plugin/conexao-event-importer/test-operator-log-isolation.php`. Its own output
  (printed under the BLOCKED line) shows it actually ran to completion —
  `390 passed, 1 failed` — and the runner matched a CHILD process's
  `conexao-test-bootstrap:` message, a runner classification false positive. The one
  failing assertion (I1) was storage hygiene: 24 orphaned per-process test option rows
  left by earlier killed/aborted runs in this local clone. They were swept with the
  documented exact-key procedure (`docs/testing.md`, "Orphaned test rows"), after
  which the suite passes: **286 passed, 0 failed**.

`CONEXAO_TEST_DB_NAME=… CONEXAO_TEST_DB_USER=conexao_test
CONEXAO_TEST_SHARED_DB_NAME=wordpress python3 scripts/verify-permanent-gates.py` —
exit **0**:

```
Gates: 15 total, 15 passed, 0 failed, 0 blocked
Assertions: 309 passed, 0 failed
Violations: 0 (0 pre-existing, 0 new)
AGGREGATE: PASS
```

identical to the CI-run Stage L result quoted in the task (15 gates, 309 assertions).


## 9. Verification commands and results

| Command | Exit | Result |
|---|---|---|
| `php -l .../test-source-fetch-failure.php` | 0 | no syntax errors |
| focused suite (isolated test DB, in the WordPress container) | 0 | 151 passed, 0 failed |
| failure-proof copy of the suite (expired fixture date) | 1 | 145 passed, 6 failed — proves the guard |
| the 11 related importer suites | 0 | see §7 |
| `./scripts/lint.sh` | 0 | syntax: 605 files, no parse errors; PHPCS 2792 errors / 2383 warnings vs baseline 2871 / 2488 (no new violations); PHPStan level 5, no errors |
| `./scripts/run-tests.sh --scripts-static` | 0 | 22 script-contract suites, 22 passed, `ALL TESTS PASSED` |
| `./scripts/run-tests.sh --php` | 1 | 167 suites: **164 passed, 2 failed**; 12,982 assertions passed, 46 failed — both failures are the pre-existing local-baseline theme suites (§8, §12); the importer suite itself passed 151/0 |
| `python3 scripts/verify-permanent-gates.py` | 0 | **Stage L: 15/15 gates, 309 assertions, 0 violations, `AGGREGATE: PASS`** |
| `./scripts/run-tests.sh --scripts-runtime` | 0 | 7 suites, 7 passed, `ALL TESTS PASSED` (incl. documentation drift 17/0) |

## 10. Failure proofs / negative tests

| Proof | Result |
|---|---|
| Forced expired fixture date → the new assertions fail | 145 passed, 6 failed, including "no event is skipped … got 2" |
| Malformed 200 first page still fails closed | PASS (unchanged case) |
| First-page 401/403/408/500/502/503 still `failed` with fatal evidence | PASS |
| First-page 429 still `rate_limited` with `complete=false` | PASS |
| 403 not retried (1 request), 429 retried (3 requests) | PASS |
| Leftover posts from the real-run block | 0 rows (`_event_source LIKE 'g1_probe_%'`) |
| Leftover source locks from this suite | 0 rows |

## 11. Regression comparison

| | Before | After |
|---|---|---|
| Failing in-process suites (this defect) | 1 (`test-source-fetch-failure.php`, 1 assertion) | 0 (151 passed, 0 failed) |
| Failing assertion count (this defect) | 1 | 0 |
| Failing script-contract | 0 | 0 |
| Remaining layer failures | 2 theme suites (pre-existing) | same 2, identical counts on a pristine tree (§8) |
| Failing acceptance assertions | not run (local server DB ≠ isolated test DB) | not run |

## 12. Known pre-existing failures

1. **`test-stage41-rest-language.php` (185 passed, 37 failed) and
   `test-stage32-bilingual.php` (41 passed, 9 failed)** — long-standing local
   baseline debt, documented in five earlier reports with these exact counts
   (2026-11-29, 2026-11-30 ×2, 2026-12-01 ×2). Cause: the local isolated database is a
   development-database clone without the EN-translation pilot fixtures that the
   CI-only `scripts/bootstrap-ci-fixtures.php` creates. Proof it is not mine: with my
   file reverted (`git checkout --`), both suites fail **identically** (same counts,
   same assertions); my change touches no theme file and no translation code.
2. **`test-import-continuation.php` was red in this local environment, unrelated to
   this change.** Its G18.1 case took the engine's `concurrent_import_in_progress`
   early return and then fataled on `array_filter( null )` at line 1147. Cause: a stale
   per-source lock left in the local test database by an earlier crashed run —
   `wp_options.conexao_event_import_lock_g18_probe_cork = 1800007200`. That suite drives
   a simulated clock at `1800000000`, so such a lock can never expire.
   Proof it is not mine: my file was reverted and the suite was re-run on the pristine
   tree, producing the **identical** failure (`G18.1 … got 0`, same fatal at line 1147);
   my change touches no continuation code and no option that suite writes. Deleting
   that one test-DB option row (disposable local state, not repo state) made the suite
   green: **286 passed, 0 failed**, and it passed again inside the full layer.
3. **24 orphaned per-process test option rows** in the local clone (from earlier
   killed/aborted runs, some predating this session) made
   `test-operator-log-isolation.php` fail its I1 storage-hygiene check. Swept with the
   documented exact-key procedure (§docs/testing.md, "Orphaned test rows"); the suite
   then passed 286/0. CI clones a fresh schema per run and never sees this.
4. `test-event-cleanup-batch-runner.php` needs more than the runner's default 300 s
   per-suite timeout on this host (`[TIMEOUT]` at 300.20 s in the first attempt). The
   layer was re-run with `CONEXAO_TEST_TIMEOUT=900`; the suite then passed in 303.69 s
   (226/0). This is a host-speed observation, not a test failure.
5. `test-source-pagination-completeness.php` still uses the literal `2026-12-01`. It
   passes because its assertions read `found`/`complete`/`source_not_found`, none of
   which the date filter changes — but it is the same latent rot, and the new §Fixtures
   rule in `docs/testing.md` is what should retire it.

## 13. Limitations

- CI confirmation: the fix was committed and pushed to
  `feature/modern-editorial-redesign`, which triggered workflow run
  **`46976525947`** (run 180, commit `bfeaf12…`) — **conclusion `success`**, all four
  jobs green, including **Integration tests (Docker WordPress + run-tests.sh)**, job
  `143805459026` (started 21:38:41Z, completed 21:46:32Z). The updated-CI question in
  the brief is therefore answered: the full workflow is green.
- The HTTP acceptance layer was not run locally: the local WordPress service is
  configured against the shared `wordpress` schema, and the acceptance runner refuses a
  base URL whose server database is not the isolated test database. No route changed;
  the acceptance matrix ran inside the CI integration job instead.
- The `--php` layer here runs on a slower host than the CI runner, so it was executed
  with `CONEXAO_TEST_TIMEOUT=900` instead of the 300 s default.
- The first Stage L invocation in this environment printed 11 gate failures with zero
  assertions because the aggregate forwards `CONEXAO_TEST_DB_USER` from the environment
  and this host does not export it (CI exports it in the isolated-database step). With
  the three documented variables supplied the aggregate is green; this is an invocation
  note, not a gate result.

## 14. Evidence paths

- `docs/evidence/2026-12-02-stage-l/gate.json` — refreshed by this session's Stage L
  run on this SHA: 15/15 gates, 309 assertions, 0 violations, `AGGREGATE: PASS`.
- Local logs (not committed) under `/tmp/`: focused suite, failure-proof copy, the 11
  related suites, the full layer and the pristine-tree proof. Every number quoted above
  is copied from those logs.

## 15. Documentation updated

| Document | Change |
|---|---|
| `docs/testing.md` §Fixtures | new "Fixture dates are derived, never literal" subsection (the rule, the 2026-12-02 incident, and the write-cleanup rule); `_Last verified:` refreshed to 2026-12-02 |

## 16. Rollback / recovery

`git checkout -- wp-content/plugins/conexao-event-importer/tests/test-source-fetch-failure.php docs/testing.md`
and delete this report. Rollback restores the CI failure; it cannot damage data, because
nothing outside a test file and a document changed.

## 17. Final status

**Final status: PASS**

Every gate this environment can run passed with real numbers: the focused suite 151/0,
the failure proof (6 targeted failures with an expired fixture date), all 11 related
importer suites, the full PHP layer (167 suites — the only remaining failures are the
two pre-existing local-baseline theme suites, byte-identical on a pristine tree),
Stage L 15/15 with 0 violations, lint and both script-contract layers. The confirming
GitHub Actions run **`46976525947`** on commit `bfeaf12…` completed with
**conclusion `success`** — all four jobs green, including the integration job
`143805459026` — so the complete workflow is green for PR #16's head.

| `git diff --check` | 0 | clean |
