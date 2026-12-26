# Report — Diagnose and fix WordPress CI failures

| | |
|---|---|
| **Stage / task name** | CI pipeline failure repairs |
| **Date** | 2026-12-23 |
| **Author / agent** | Copilot |
| **Branch** | `comemorative-events` |
| **Start SHA** | `db03b452e0f95f2154c94a312926d02f6b68e911` |
| **Final implementation SHA** | `c8216dc6bbb2df5ced619b58a1defe278f4af1b2` |
| **Working tree at finish** | Clean after the report-only follow-up commit |
| **Skills followed** | `wp-repository`, `wp-testing`, `wp-write-in-process-test`, `wp-commemorative-event`, `wp-security-review` |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md`, `docs/testing.md`, `docs/commemorative-events.md`, `docs/plugins/conexao-event-importer.md`, `docs/routing.md` |

## 1. Scope completed

Repaired the initial failures from PR #17 and the additional acceptance failures
that surfaced on rerun:

- Regenerated both affected POT catalogues with the documented generator;
  existing `.po` and `.mo` translations were untouched.
- Kept the cleanup status option inside its owner class. The admin/bootstrap
  callers now obtain the unchanged AJAX action identifier through the owner.
- Corrected expired importer test fixtures; importer enrichment and pagination
  behavior did not require a runtime change.
- Made commemorative asset tests deterministic with an injected no-event clock,
  while retaining active-package, homepage-hero, ambient-placement and unrelated
  route assertions.
- Removed calendar-dependent HTTP absence assumptions, made anonymous query
  checks compare with the ordinary public baseline, and corrected the event and
  leisure archive selectors.
- Added this completion report.

The changes do not weaken tests or CI gates.

## 2. Scope NOT completed

No deploy, production operation, merge, or mobile-repository work was performed.
All requested implementation and verification work was completed.

## 3. Files added / modified / deleted

Relative to the starting SHA, the implementation commit changed 18 files:
2 added and 16 modified. This report is the subsequent documentation-only
addition; no files were deleted.

| Path | Change | Note |
|---|---|---|
| `docs/architecture.md`, `docs/plugins/README.md`, `docs/plugins/conexao-event-importer.md`, `docs/project-inventory.md` | Modified | Generated registry version metadata for importer 1.10.3 |
| `docs/evidence/2026-12-23-stage-l/gate.json` | Added | Records baseline Stage L results on the starting SHA; not the final CI result |
| `docs/plans/2026-12-23-ci-pipeline-fixes.md` | Added | Scope, findings, and verification plan |
| `tests/acceptance/matrices/commemorative.json`, `tests/acceptance/matrices/routing.json`, `tests/acceptance/verify-commemorative-http.py` | Modified | Schedule-aware checks and correct archive selectors |
| `wp-content/plugins/conexao-event-importer/conexao-event-importer.php`, `includes/class-event-cleanup-admin.php`, `includes/class-event-cleanup.php`, `tests/test-event-cleanup-background.php` | Modified | Owner-mediated cleanup action access; preserve wire identifier |
| `wp-content/plugins/conexao-event-importer/languages/conexao-event-importer.pot` | Modified | Generated catalogue freshness |
| `wp-content/plugins/conexao-event-importer/tests/test-partial-enrichment-preservation.php`, `tests/test-source-pagination-completeness.php` | Modified | Future-dated fixtures for the tests' intended contracts |
| `wp-content/themes/conexao-br-irlanda/languages/conexao-br-irlanda.pot` | Modified | Generated catalogue freshness and extracted hero strings |
| `wp-content/themes/conexao-br-irlanda/tests/test-commemorative-gate-assets.php` | Modified | Deterministic inactive and active asset-plan/enqueue regression coverage |
| `docs/reports/2026-12-23-ci-pipeline-fixes.md` | Added | This completion report |

**Final totals including this report:** 3 added, 16 modified, 0 deleted.
The `wp-content/` changes are the two generated catalogues, cleanup owner
accessors/version metadata, and the focused importer/theme tests.

## 4. Runtime impact

The cleanup admin/bootstrap code now obtains the stable action string from the
cleanup owner rather than duplicating the protected option identifier. The
AJAX action and nonce values remain byte-for-byte compatible. The importer
patch version changed from 1.10.2 to 1.10.3.

No importer enrichment, pagination, commemorative scheduling, route, or
production-content behavior changed. The asset tests now control event time
explicitly; the HTTP acceptance assertions account for legitimately active
scheduled events.

## 4a. Scope integrity

| Check | Result |
|---|---|
| No production write, deploy, upload or activation | Confirmed |
| No production content, Polylang or database change | Confirmed |
| Application behavior change | Limited to owner-mediated cleanup identifier access; public identifier preserved |
| No Flutter/mobile repository accessed | Confirmed |
| No `.env` or secret change | Confirmed |

## 5. Content / data impact

No production records were created, updated, or deleted. Test fixtures use the
isolated test database. No production content write or migration occurred.

## 6. Polylang impact

No translation records, translated taxonomies, or Polylang links were changed.
PT content and identity are unchanged; no EN records were created. The
translation-completeness gate passed with 23 assertions and 290 entries
allowlisted by the existing documented policy.

## 7. Route / HTTP impact

No route, redirect, canonical, hreflang, or sitemap behavior changed. Four
existing acceptance assertions were corrected to target the actual event and
leisure filter roots. The final acceptance run passed all 5 suites and 447
assertions.

## 8. Production actions

| Action | Performed? | Detail |
|---|---|---|
| Production write | **no** | |
| Deploy / upload | **no** | |
| Plugin activation | **no** | |
| Content or DB mutation | **no** | Tests used CI's isolated database |

## 9. Verification commands and results

| Command / run | Exit | Result |
|---|---:|---|
| `./scripts/i18n-check.sh` | 0 | 3 checks passed; generated catalogue freshness and extracted strings verified |
| `./scripts/run-tests.sh --scripts` | 0 | 22 suites passed, 0 failed |
| `./scripts/run-tests.sh --scripts-runtime` (CI) | 0 | 7 suites passed, 0 failed |
| `./scripts/lint.sh` | 0 | 617 PHP files syntax-clean; no new PHPCS baseline violations; PHPStan clean on 270 files |
| Focused partial-enrichment suite (CI) | 0 | 42 assertions passed, 0 failed |
| Focused pagination-completeness suite (CI) | 0 | 24 assertions passed, 0 failed |
| Focused commemorative asset gate suite (CI) | 0 | 29 assertions passed, 0 failed |
| PR CI run [51357996216](https://github.com/abalzan/wordpress-website/actions/runs/51357996216) | 0 | All four jobs passed on implementation SHA `c8216dc6bbb2df5ced619b58a1defe278f4af1b2` |
| Push CI run [51357977273](https://github.com/abalzan/wordpress-website/actions/runs/51357977273) | 0 | All four jobs passed on the same implementation SHA |

### Numeric test results

- In-process PHP: **173 suites total, 173 passed, 0 failed; 13,595 assertions
  passed, 0 failed**.
- HTTP acceptance: **5 suites, 447 assertions passed, 0 failed**. The suites
  covered commemorative behavior, event occurrence, English guides, release
  behavior, and routing.
- Stage L: **15 gates passed, 0 failed, 0 blocked; 343 assertions passed,
  0 failed; 0 violations**.
- Script contracts: **22 static suites passed, 0 failed**; the separate PHP-backed
  CI check had **7 suites passed, 0 failed**.

### Static analysis

`./scripts/lint.sh` passed: 617 PHP files parsed, no new PHPCS baseline
violations, and PHPStan completed cleanly for 270 files. CI ShellCheck and
release-integrity jobs also passed.

### Script-contract results

The local `./scripts/run-tests.sh --scripts` and CI PHP-backed script checks
passed with the counts above. The i18n freshness check was not suppressed.

### Release / build results

Release-integrity validation passed in CI. A production release or deployment
was not in scope.

## 10. Failure proofs / negative tests

The initial CI run failed the translation-freshness and option-isolation
contracts and reported importer fixture and commemorative gate failures. The
baseline Stage L evidence in
`docs/evidence/2026-12-23-stage-l/gate.json` records results from the starting
SHA and confirms the asset gate's pre-fix state. No additional temporary
fault-injection test was run.

## 11. Regression comparison

| | Before | After |
|---|---|---|
| Failing in-process suites | 13 enrichment failures, 3 pagination failures, and 4 commemorative asset failures were reported | 173 suites passed, 0 failed |
| Failing assertion count | Initial PHP run: 13,551 passed, 20 failed | 13,595 passed, 0 failed |
| Failing script-contract suites | Catalogue freshness and cleanup-option isolation failed | 22 static suites and 7 runtime suites passed |
| Failing acceptance assertions | Initial PR rerun exposed calendar assumptions and four stale filter selectors | 447 assertions passed, 0 failed |

The final failing lists are empty. The importer implementation itself was not
changed: test dates had expired before the CI run, so eligible source events
were filtered out and an expected test array entry was absent. The
commemorative no-event case now uses an injected inactive clock; active event
coverage remains. Initial HTTP assertions also assumed Christmas could not be
active on the run date and used selectors absent from the event/leisure
archives.

## 12. Known pre-existing failures

The local Stage L evidence generated on starting SHA
`db03b452e0f95f2154c94a312926d02f6b68e911` has status `fail` against the
pre-fix checkout. It is retained as baseline evidence, not represented as a
post-fix result. The successful final Stage L result is from the CI run above.
No remaining pre-existing failure was observed in the final CI runs.

## 13. Limitations

No production verification was possible or attempted; production is explicitly
out of scope. The local baseline Stage L run reflects the starting checkout and
local content state; final post-fix verification instead used the deterministic
CI synthetic site, where the full integration and permanent-gate suites passed.

## 14. Evidence paths

- `docs/evidence/2026-12-23-stage-l/gate.json` — baseline Stage L output on the
  starting SHA. It intentionally records the failing pre-fix state.
- [PR CI run 51357996216](https://github.com/abalzan/wordpress-website/actions/runs/51357996216)
  — final implementation verification, including uploaded integration evidence
  and Stage L `gate.json`.
- [Push CI run 51357977273](https://github.com/abalzan/wordpress-website/actions/runs/51357977273)
  — matching push-triggered verification.

## 15. Documentation updated

Generated plugin version metadata was refreshed in the registry-derived
documents listed in §3. The plan and this report record the task; no enduring
procedure was moved.

## 16. Rollback / recovery

Revert the task commits on `comemorative-events`; do not reset or rewrite branch
history. No production content or data rollback is required.

## 17. Final status

**Final status: PASS**

Focused local checks passed, and both final implementation CI workflows passed
all required gates; Stage L reported 15/15 gates and zero violations. PR #17
remains open and unmerged, and no CI gate was weakened.
