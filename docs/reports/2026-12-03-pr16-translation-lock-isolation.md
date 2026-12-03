# Report — PR #16 translation automation lock-test isolation

| | |
|---|---|
| **Stage / task name** | Diagnose and isolate the PR #16 translation automation lock test |
| **Date** | 2026-12-03 |
| **Author / agent** | Copilot |
| **Branch** | `feature/modern-editorial-redesign` |
| **Start SHA** | `78899bf763c4f74388573f937e56ca4dd2a3e593` |
| **Final SHA** | `78899bf763c4f74388573f937e56ca4dd2a3e593` (uncommitted worktree) |
| **Working tree at finish** | dirty — the 6 modified files, plan, report and evidence listed below |
| **Skills followed** | `wp-repository`, `wp-testing`, `wp-security-review` |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md`, `docs/testing.md`, `docs/plugins/conexao-translation-automation.md`, the three skills above |

## 1. Scope completed

- Reclassified all six suites that acquire or release the singleton
  `Lock::OPTION` as `SERIAL`. The three previously eligible for parallel
  execution were the admin-trigger, apply-safety and trigger suites; batch, lock
  and model-a were already serial by default.
- The admin-trigger test now asserts its test DB identity and clean lock state
  before attempting `run_other_owner`. Its failure-only diagnostic reports
  row presence/count, JSON/schema validity, version, age/TTL/staleness, unique
  index, cache state, SQL outcome and DB-error state; it does not print the raw
  stored value or clear an existing owner.
- Lock acquisition now returns failure-only details for the exact initial
  INSERT return and whether it was a database error. The database arbitration,
  unique-option ownership, stale reclamation, compare-and-swap release and
  production safety behavior were not weakened.
- Regression coverage proves clean acquisition, live contention without owner
  replacement, original-owner release, the real admin trigger's refusal while
  the lock is live, cache invalidation, and fail-closed database errors. Existing
  malformed/unknown-version and bounded stale-reclaim cases remain covered.
- Updated the plugin and test-model docs, including suite counts from
  `scripts/run-tests.sh --list`.

### Diagnosis and confidence

The failed CI assertion is consistent with the test harness allowing
lock-mutating suites to overlap: a valid live owner makes the initial INSERT
lose, and acquisition must correctly return `LOCKED`. The same PR head had a
later integration run that passed without a code change, which supports an
intermittent test-state collision rather than a deterministic production lock
defect.

The exact row, owner, raw bytes and SQL return from the failed ephemeral CI
database cannot be recovered: CI destroyed that database after the job, and its
log did not record those diagnostics. Therefore the specific owner and whether
that attempt returned `LOCKED` versus a storage error are **not proven**. In the
local isolated DB inspected during diagnosis, the lock row was absent, the
unique `option_name` index existed, no stale option-cache entry was present, and
there was no DB error. A local pre-fix run also passed, consistent with the
intermittent nature of the failure.

## 2. Scope NOT completed

- No new GitHub Actions run tested these local changes. No commit or push was
  made, and PR #16 was not merged.
- The complete local runner did not finish green: it reported two theme suites
  failing because their expected pilot/synthetic event fixtures were absent
  from this local test DB. The theme was not changed. The same-head
  pre-change CI integration run passed.
- HTTP acceptance was blocked before issuing requests because the local web
  server's database did not match `CONEXAO_TEST_DB_NAME`.
- A fresh ephemeral local database was not created. Repeated focused runs used
  the already isolated local test database and each run asserted a clean lock
  precondition.
- The required plan was written retrospectively after implementation. This
  process deviation is recorded in the [plan](../plans/2026-12-03-pr16-translation-lock-isolation.md);
  it does not imply pre-change approval.

## 3. Files added / modified / deleted

| Path | Change | Note |
|---|---|---|
| `scripts/run-tests.sh` | modified | Six lock-touching suites are serial |
| `wp-content/plugins/conexao-translation-automation/includes/class-conexao-translation-automation-lock.php` | modified | Failure-only insert result and DB-error details |
| `wp-content/plugins/conexao-translation-automation/tests/test-automation-admin-trigger.php` | modified | Clean isolated state check, safe diagnostics, live-lock admin-path proof |
| `wp-content/plugins/conexao-translation-automation/tests/test-automation-lock.php` | modified | Cache and DB-error regression coverage |
| `docs/plugins/conexao-translation-automation.md` | modified | Lock test coverage and serial contract |
| `docs/testing.md` | modified | Current classification counts and lock serialization rationale |
| `docs/plans/2026-12-03-pr16-translation-lock-isolation.md` | added | Retrospective plan |
| `docs/reports/2026-12-03-pr16-translation-lock-isolation.md` | added | This report |
| `docs/evidence/2026-12-03-pr16-translation-lock/` | added | Command output transcripts |
| `docs/evidence/2026-12-03-stage-l/gate.json` | added | Stage L machine report |

**11 added, 6 modified, 0 deleted.** The three `wp-content/` changes are the
lock implementation and its two tests; no theme, route, translation-stage or
event-importer code changed.

## 4. Runtime impact

No intended request behavior changed. The lock still uses the database's
unique `option_name` as its concurrency arbiter, and live owners cannot be
overwritten. The new `storage` details are neither logged nor persisted.
Callers map lock failures to their existing outcome/reason or `lock_status`;
the admin safe-result boundary does not expose the new diagnostic structure.

The observable change is in test scheduling: lock-mutating suites no longer
overlap.

## 4a. Scope integrity

| Check | Result |
|---|---|
| No production write, deploy, upload or activation | Confirmed |
| No production content, Polylang or database change | Confirmed |
| No unrelated application behavior change | No theme, route, translation-stage or event-importer code changed |
| No Flutter/mobile repository accessed | Confirmed |
| No `.env` or secret change | Confirmed; credential values were not read or recorded |

## 5. Content / data impact

No production records were created, updated or deleted. Test lock state was
written only to the isolated local test DB. The admin test isolates and restores
its audit option and refuses to delete a lock it did not create.

## 6. Polylang impact

No translation or language behavior changed. PT/EN records, relationships,
routes and cache policy are untouched. Stage L's translation-completeness gate
passed with 0 failed assertions and 0 violations; 1,076 documented allowlisted
items remained allowlisted.

## 7. Route / HTTP impact

No route, redirect, canonical, hreflang or sitemap change. HTTP acceptance
did not run because the local server database failed the runner's identity
check; **no request was sent**.

## 8. Production actions

| Action | Performed? | Detail |
|---|---|---|
| Production write | **no** | |
| Deploy / upload | **no** | |
| Plugin activation | **no** | |
| Content or DB mutation | **no** | Test-only lock writes were confined to the isolated local test DB |

## 9. Verification commands and results

| Command | Exit | Result |
|---|---:|---|
| `./scripts/run-tests.sh --only conexao-translation-automation` | 0 | Run twice: each **17/17 suites, 1,904 assertions passed, 0 failed** |
| `./scripts/run-tests.sh` | 1 | PHP **167 total, 165 passed, 2 failed**; **13,280 passed, 46 failed** assertions. Script contracts **22/22 passed**. Acceptance **blocked**, 0 requests sent. |
| `./scripts/run-tests.sh --scripts-static` | 0 | **22/22 suites passed** |
| `./scripts/run-tests.sh --scripts-runtime` | 0 | **7/7 suites passed** |
| `./scripts/lint.sh` | 0 | PHP syntax clean in 605 files; no new PHPCS violations; PHPStan level 5 clean in 264 files |
| `CONEXAO_TEST_DB_NAME=conexao_stage05_test_5bd9ece5c032 CONEXAO_TEST_DB_USER=conexao_test CONEXAO_TEST_SHARED_DB_NAME=wordpress python3 scripts/verify-permanent-gates.py` | 0 | Stage L **15/15 gates**, **309 assertions passed**, 0 failed, 0 violations; 1,076 documented allowlisted items |
| `./scripts/run-tests.sh --list` | 0 | **167** PHP suites: 70 parallel, 96 serial, 1 manual |
| `bash -n scripts/run-tests.sh` | 0 | Shell syntax clean |
| `git diff --check` | 0 | No whitespace errors |

The failed local PHP suites were
`theme/conexao-br-irlanda/test-stage41-rest-language.php` (185 passed, 37
failed) and `theme/conexao-br-irlanda/test-stage32-bilingual.php` (41 passed, 9
failed). Their output shows missing expected event/pilot records and associated
Polylang REST metadata. The test sources declare a pilot/synthetic dataset
prerequisite; this local DB was not seeded during the task. This is classified
as **local fixture/environment limitation**, not as a code regression. No
theme changes were made, and a pre-change Actions run on the same SHA passed
the integration job.

The first standalone Stage L invocation omitted `CONEXAO_TEST_DB_USER` and
failed before the PHP gates ran. It was rerun with the explicit isolated DB
identity above and passed; both invocation logs are retained.

### Numeric test results

- Translation automation plugin group: **17 suites, 17 passed, 0 failed;
  1,904 assertions passed, 0 failed**, on each of two runs.
- Complete PHP layer: **167 suites, 165 passed, 2 failed;
  13,280 assertions passed, 46 failed**. The two failures are the local
  fixture-dependent theme suites named above.
- Stage L: **15 gates passed, 0 failed, 0 blocked; 309 assertions passed,
  0 failed; 0 violations**.

### HTTP acceptance

**0 suites, 0 rows, 0 assertions**. The runner reported that the HTTP server's
database did not match the isolated test DB and sent no request.

### Static analysis

`./scripts/lint.sh` passed PHP syntax, PHPCS baseline comparison and PHPStan
level 5. PHPCS reported 2,792 legacy errors / 2,385 warnings in 263 files
against its 2,871 / 2,488 baseline; no new violation was introduced.

### Script-contract results

Static: **22/22 passed**. Runtime: **7/7 passed**.

### Release / build results

Not in scope; no release or build artifact was created.

## 10. Failure proofs / negative tests

| Proof | Result |
|---|---|
| Second lock acquisition while first owner is live | Refused; outcome is `LOCKED`, SQL INSERT result is `0`, first `run_id` unchanged |
| Admin trigger while another owner holds the lock | Refused through the real trigger; original owner remains unchanged |
| Original lock owner releases | Passed |
| Stale option-cache entries | A live database lock remains held and discoverable |
| Database INSERT error | Returns `UNAVAILABLE`, exact SQL result is `false`, DB-error flag is true; never reports successful acquisition |
| Malformed/unknown schema and stale-reclaim safety | Existing focused lock regression cases passed |

No real concurrent process or timing race was introduced. The intermittent
CI failure was addressed by removing overlapping suite execution, not by
weakening or bypassing the lock.

## 11. Regression comparison

| | Before | After |
|---|---|---|
| Original CI lock assertion | [Run `46978085468`](https://github.com/abalzan/wordpress-website/actions/runs/46978085468) failed at `a competing run can take the site-wide lock` | Both local focused group runs pass |
| Same-head CI retry | [Run `46978099449`](https://github.com/abalzan/wordpress-website/actions/runs/46978099449) passed before these changes | No new Actions run after these changes |
| Translation automation suites | CI failure was reported in admin-trigger; local clean-state reproduction did not fail | 17/17 suites pass twice, 1,904 assertions each |
| Full local PHP layer | No comparable pre-change full local baseline captured | 165/167 pass; two fixture-dependent theme suites fail |
| HTTP acceptance | Not a comparison | Blocked by DB identity mismatch; no requests sent |

The before/after failure lists are not directly comparable because the full local
baseline was not captured before editing. The same-head successful CI retry
shows the original failure was intermittent but does not verify this fix.

## 12. Known pre-existing / environmental failures

- The local Stage 4.1 REST-language and Stage 3.2 bilingual theme tests require
  the pilot/synthetic event dataset. Their expected events were absent in the
  local isolated DB. They were not changed or fixed as unrelated scope.
- The local HTTP service remained connected to the shared DB, so acceptance
  correctly refused to send requests to it.
- The failing CI run's lock record was ephemeral; exact lock owner, bytes,
  cache value and SQL outcome at that instant are unavailable.

## 13. Limitations

- No post-change GitHub Actions run is available because the work remains local
  and unpushed. Do not treat the pre-change same-head passing run as confirmation
  of these edits.
- The complete local test command exited 1 on two fixture-dependent theme
  suites; acceptance was blocked. Thus the whole repository contract is not
  reported as fully verified, despite the focused, static, lint and Stage L
  checks passing.
- Local test-group repetition used the same isolated test DB, not a newly
  provisioned ephemeral DB.
- The exact failed-CI lock storage state could not be inspected after workflow
  cleanup.
- The pre-change plan requirement was missed and the plan is explicitly
  retrospective.

## 14. Evidence paths

- [Focused automation group](../evidence/2026-12-03-pr16-translation-lock/automation-plugin-group.txt)
- [Repeated focused automation group](../evidence/2026-12-03-pr16-translation-lock/automation-plugin-group-repeat.txt)
- [Full suite transcript](../evidence/2026-12-03-pr16-translation-lock/full-suite.txt)
- [Static script contracts](../evidence/2026-12-03-pr16-translation-lock/scripts-static.txt)
- [Runtime script contracts](../evidence/2026-12-03-pr16-translation-lock/scripts-runtime.txt)
- [Lint](../evidence/2026-12-03-pr16-translation-lock/lint.txt)
- [Corrected Stage L run](../evidence/2026-12-03-pr16-translation-lock/stage-l-rerun.txt)
- [Initial Stage L invocation missing DB user](../evidence/2026-12-03-pr16-translation-lock/stage-l.txt)
- [Stage L machine report](../evidence/2026-12-03-stage-l/gate.json)

## 15. Documentation updated

| Document | Change |
|---|---|
| [Plugin documentation](../plugins/conexao-translation-automation.md) | Lock regression coverage, clean-state behavior and serial rule; `_Last verified_` updated |
| [Testing model](../testing.md) | Current suite counts and shared-lock classification rationale; `_Last verified_` updated |
| [Plan](../plans/2026-12-03-pr16-translation-lock-isolation.md) | Scope, impacts and the retrospective planning deviation |

No procedure was moved to a new skill.

## 16. Rollback / recovery

Revert only the six modified implementation/test/documentation files and remove
the task-specific plan, report and evidence if the fix is rejected. This
requires no production or content rollback. Do not delete a lock or reset a
database as rollback.

## 17. Final status

**Final status: PASS WITH LIMITATION**

The focused lock/plugin regression group passed twice, Stage L and the
static/runtime/lint gates passed, but local fixture-dependent theme failures,
blocked acceptance and the lack of a post-change Actions run prevent a claim of
full verification.

_Last verified: 2026-12-03 by the PR #16 translation lock-test isolation report_
