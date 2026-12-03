# Plan — Isolate PR #16 translation automation lock tests

> **Retrospective plan.** This document was prepared after implementation; the
> required pre-change plan step was missed. It records the actual scope and
> verification contract without implying prior approval.

| | |
|---|---|
| **Task title** | Diagnose and fix the PR #16 translation automation lock-test failure |
| **Date** | 2026-12-03 |
| **Author / agent** | Copilot |
| **Branch** | `feature/modern-editorial-redesign` |
| **Repository baseline (starting SHA)** | `78899bf763c4f74388573f937e56ca4dd2a3e593` |
| **Applicable skill(s)** | `wp-repository`, `wp-testing`, `wp-security-review` |
| **Plan status** | draft (retrospective; pre-change planning was missed) |

## 1. Scope

Fix the test harness and focused regression coverage for the failing
`test-automation-admin-trigger.php` assertion without weakening the production
site-wide translation lock. The shared-lock suites must not overlap; the
admin-trigger suite must report a useful, safe failure state rather than
deleting an unknown lock; lock tests must continue to prove contention,
ownership, fail-closed storage handling, and cache behavior.

## 2. Explicit non-goals

- Do not clear, steal, or weaken a production lock; do not change lock ownership,
  database arbitration, compare-and-swap release, or stale reclamation.
- Do not change translation stages, rollout behavior, English content,
  Polylang relationships, routes, themes, event importer behavior, or release
  gates.
- Do not touch production, `master`, or the Flutter/mobile repository; do not
  merge PR #16 or push a change.

## 3. Relevant authoritative documents

| Fact | Owner |
|---|---|
| Scope and non-negotiable safety rules | `AGENTS.md`, `docs/engineering-standard.md` §0 |
| Test-layer and suite-classification contract | `docs/testing.md` |
| Lock and plugin behavior | `docs/plugins/conexao-translation-automation.md` |
| Security workflow for database-backed behavior | `.agents/skills/wp-security-review/SKILL.md` |

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-repository`, `wp-testing`, `wp-security-review` |
| **Preconditions** | Confirm requested feature branch/head, worktree/stashes, local stack and isolated DB identity before editing. |
| **Guardrails** | Preserve the singleton DB lock, fail closed, do not clear foreign state, and never write production. |
| **Verification commands** | Focused automation suites, full `./scripts/run-tests.sh`, Stage L, lint, static/runtime contracts, and `git diff --check`. |
| **Evidence location** | `docs/evidence/2026-12-03-pr16-translation-lock/` |

## 4. Current-state findings

- The failing test attempts a clean acquisition but does not reset or assert
  clean test state first. The lock is a single fixed option name, so any other
  live owner correctly makes the initial INSERT lose.
- The admin-trigger, apply-safety and trigger suites were eligible for parallel
  execution despite touching that shared lock. The test runner therefore
  permitted overlapping lock owners.
- The available local isolated test database initially had no lock row, a
  unique `option_name` index, no cached lock entry, and no DB error. A local
  pre-fix run did not reproduce the CI failure. The failed CI job's ephemeral
  database row and SQL result were not preserved, so its exact owner/value or
  INSERT result cannot be recovered.
- Existing production lock logic already uses database arbitration and
  ownership-aware handling; it must remain intact.

## 5. Proposed approach

Make every suite that acquires or clears `Lock::OPTION` serial. Have the
admin-trigger test fail with safe diagnostic fields when its isolated DB is not
clean, never deleting an existing owner. Add failure-only INSERT result and DB
error classification, and focused tests for live-lock ownership, cache
invalidation, and database failure. Keep the lock algorithm and its safety
contract unchanged.

Rejected: test-only forced clearing (can delete another live owner's lock);
per-stage lock keys or weaker acquisition (break the singleton contract);
cache-based arbitration (not atomic); and noisy production logging (unneeded).

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `scripts/run-tests.sh` | Classify all six shared-lock suites SERIAL | Prevent test-suite overlap on one lock option |
| `wp-content/plugins/conexao-translation-automation/includes/class-conexao-translation-automation-lock.php` | Add safe failure-only storage diagnostics | Distinguish duplicate acquisition from database failure |
| `wp-content/plugins/conexao-translation-automation/tests/test-automation-admin-trigger.php` | Assert clean isolated lock state; show diagnostics only on failure | Make the initial acquisition deterministic without deleting state |
| `wp-content/plugins/conexao-translation-automation/tests/test-automation-lock.php` | Extend regression coverage | Prove contention, ownership, cache and DB failure guarantees |
| `docs/plugins/conexao-translation-automation.md`, `docs/testing.md` | Document behavior and serialization | Keep test and lock contracts discoverable |
| `docs/plans/…`, `docs/reports/…`, `docs/evidence/…` | Record scope and results | Repository workflow |

## 7. Files explicitly expected NOT to change

- `master`, production, `plugins.json`, all theme files, translation stage
  implementations, event-importer code, fixture bootstrap, and unrelated test
  suites.
- No production lock-cleanup mechanism or new endpoint.

## 8. Content / data impact

- Records created / updated / deleted: none; tests use the isolated test DB.
- Portable identifier strategy: not applicable.
- Production content write: no.
- PT content changed: no.

## 9. Route / HTTP impact

No route, redirect, canonical, sitemap or HTTP acceptance changes; no matrix
rows required.

## 10. Polylang / English impact

No translated content, taxonomy, language policy, language cache, or completeness
gate changes. PT remains immutable.

## 11. Security impact

No capabilities, nonces, REST surface, secrets, or production options change.
Database acquisition behavior remains unchanged. Failure details are limited to
the outcome, row/schema state, SQL return classification, and DB-error flag;
credentials and raw lock contents are not printed.

## 12. Performance impact

No request-path queries or assets change. Only test suites are serialized,
increasing test wall time slightly. Failure-only diagnostics do not add a
production log stream.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **no** |
| Will a deploy, upload or activation happen? | **no** |
| Who performs it, and how? | Nobody; this is local test/harness work. |
| Production verification | Not applicable. |

## 14. Test plan

- Run the admin-trigger and lock suites, then the translation automation
  component group and full PHP layer.
- Run static/runtime script-contract checks, `./scripts/lint.sh`, Stage L with
  explicit isolated DB identity, and `git diff --check`.
- Pass numerically: all focused tests pass repeatedly; full PHP layer has zero
  failed suites/assertions; no permanent invariant regressions.
- Check for a newer Actions run, but do not claim CI confirmation unless a new
  workflow run actually tests this change.

## 15. Acceptance matrix plan

No request-visible behavior changes; no acceptance matrix rows.

## 16. Rollback plan

Revert only the listed lock test, runner classification, and directly related
documentation changes. No production/database reversal is needed; do not delete
or reset shared test data to roll back.

## 17. Documentation plan

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/plugins/conexao-translation-automation.md` | Lock-test coverage and serial execution rule | None |
| `docs/testing.md` | Shared-lock suite classification rationale | None |

## 18. Release implications

No version bump, artifact allowlist change, or release; no plugin behavior
contract changes.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| A foreign stale/live test lock makes the admin test fail | Low | Report safe row/schema diagnostics; never clear unknown ownership |
| SERIAL classification increases test duration | Low | Scope serialization to the six suites that touch the same lock |
| Scope expands into production lock redesign | Medium | Preserve the existing algorithm and assert the unchanged ownership contract |

## 20. Verification gates

1. Focused admin-trigger and lock suites pass, including failure-safe
   diagnostics and ownership checks.
2. Translation automation group and full `./scripts/run-tests.sh` pass.
3. Lint, static/runtime contracts, Stage L, and `git diff --check` pass.
4. Report GitHub Actions status only from an actual new run.

## 21. Completion criteria

The existing site-wide lock contract remains intact; tests cannot race over its
singleton state; focused and applicable full validation results are reported
with real numbers; no production action occurs; CI status is not overstated.

_Last verified: 2026-12-03 by the PR #16 lock-test isolation implementation review_
