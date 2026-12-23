# Report — IOMST Stage B implementation

| | |
|---|---|
| **Stage / task name** | Complete local IOMST importer with Republic-only geographic scope |
| **Date** | 2026-12-20 |
| **Author / agent** | Copilot |
| **Branch** | `comemorative-events` |
| **Start SHA** | `c0d192c088288fe075ea2c7f700774b37d47c17e` |
| **Final SHA** | `c0d192c088288fe075ea2c7f700774b37d47c17e` (uncommitted worktree) |
| **Working tree at finish** | Dirty by design; the files listed in §3 are the task changes. |
| **Skills followed** | `wp-repository`, `wp-testing`, `wp-write-in-process-test`, `wp-update-docs` |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md`, `docs/README.md`, `docs/testing.md`, `docs/content-model.md`, the importer/plugin docs and test harness guidance |

## 1. Scope completed

- Implemented the IOMST public Events CPT REST handler, complete sequential
  pagination checks, stable REST-ID identity, ACF date handling, explicit
  category mapping, and record-level geography hold diagnostics.
- Reused the existing 26-county Republic registry. All six Northern Ireland
  counties, including Derry/Londonderry aliases, Outside of Ireland, missing or
  ambiguous counties, and ambiguous/mixed/multi-county locations are excluded
  or held without town, postcode, or address inference.
- Registered the source as inactive by default. Vendor/application links and
  unlabeled website links are not promoted to attendee links. Incomplete source
  location data opts out of automatic map-URL generation.
- Updated the implementation plan, source/plugin documentation, documentation
  index, and generated translation catalogue.

## 2. Scope NOT completed

- No live IOMST request or full importer dry-run was performed. The source was
  not activated, even locally; all IOMST HTTP tests use mocked responses.
- The default all-repository test contract and HTTP acceptance layer were not
  run. The importer component run reported unrelated failures and was captured
  before the IOMST test-isolation fix; the focused IOMST suite was rerun after
  that fix.
- No production access, activation, deploy, content import, or production
  verification was performed.

## 3. Files added / modified / deleted

**4 added, 10 modified, 0 deleted.**

| Path | Change | Note |
|---|---|---|
| `wp-content/plugins/conexao-event-importer/includes/sources/class-iomst-source.php` | Implemented IOMST REST enumeration, field mapping, Republic-only eligibility and hold logging. | No county-registry additions. |
| `wp-content/plugins/conexao-event-importer/includes/class-event-sources.php` | Added inactive-by-default IOMST source entry. | No source activation. |
| `wp-content/plugins/conexao-event-importer/includes/class-event-importer.php` | Routed IOMST to its handler and honors source map-generation opt-out. | Existing sources retain default behavior. |
| `wp-content/plugins/conexao-event-importer/includes/class-event-normalizer.php` | Preserves optional map-generation policy. | Additive source-specific policy. |
| `wp-content/plugins/conexao-event-importer/conexao-event-importer.php` | Loads the IOMST handler. | Version remains `1.10.2`; local-only tooling. |
| `wp-content/plugins/conexao-event-importer/tests/test-iomst-importer.php` | Added mocked REST, mapping, identity, date and geographic contract coverage; uses isolated test log storage. | 93 assertions pass in the final focused run. |
| `wp-content/plugins/conexao-event-importer/languages/conexao-event-importer.pot` | Regenerated through the supported i18n script. | Importer catalogue is fresh. |
| `docs/importers/iomst-importer.md` | Documents geographic policy, mapping and operational limits. | Clarifies no live run occurred. |
| `docs/plugins/conexao-event-importer.md` | Adds the source to the plugin documentation. | Generated registry regions were not hand-edited. |
| `docs/README.md` | Adds the IOMST importer reference to the specialist index. | Index updated. |
| `docs/plans/2026-12-20-iomst-stage-b-implementation.md` | Records scope, impacts and verification plan. | Plan corrected as findings evolved. |
| `docs/reports/2026-12-20-iomst-stage-b-implementation.md` | This completion report. |  |
| `docs/evidence/2026-12-20-iomst-stage-b/01-verification-summary.json` | Curated command and result summary. |  |
| `docs/evidence/2026-12-20-stage-l/gate.json` | Output from the attempted direct permanent-gate command. | Generated status is `blocked`; outside the original plan's evidence folder. |

## 4. Runtime impact

The importer can now enumerate IOMST Events when an operator explicitly
activates the source. It remains inactive by default. For IOMST only, automatic
map-URL generation is disabled unless an existing map URL is already present.
The shared county registry and the behavior of sources that do not opt out are
unchanged. No live IOMST run was performed to verify external availability.

## 4a. Scope integrity

| Check | Result |
|---|---|
| No production write, deploy, upload or activation | Confirmed. |
| No production content, Polylang or database change | Confirmed. |
| No Flutter/mobile repository accessed | Confirmed. |
| No `.env` or secret change | Confirmed; the test credential was staged temporarily in the local WordPress container for the focused suite and removed by cleanup. |
| No county-registry change | Confirmed; no diff in the shared county registry. |

## 5. Content / data impact

No IOMST event records were created, updated or deleted. The focused PHP suite
used the repository's isolated test database and process-specific test log
store; it did not send a provider request or import content.

## 6. Polylang impact

None. PT content, EN content, language relationships, taxonomies and
completeness gates were not changed. No language records were created or
updated.

## 7. Route / HTTP impact

No site routes, redirects, canonical URLs, hreflang, sitemap behavior or
request-visible site behavior changed. The handler consumes IOMST's existing
public API when run; no live source request was made, and no HTTP acceptance
suite was applicable or run.

## 8. Production actions

| Action | Performed? | Detail |
|---|---|---|
| Production write | **no** |  |
| Deploy / upload | **no** |  |
| IOMST source activation | **no** | It remains inactive by default. |
| IOMST content import | **no** |  |
| Production content or database mutation | **no** |  |

## 9. Verification commands and results

| Command | Exit | Result |
|---|---:|---|
| `./scripts/run-tests.sh --list` | 0 | Discovered `plugin/conexao-event-importer/test-iomst-importer.php`. |
| Focused suite through `scripts/conexao-test-exec.sh` using the restricted isolated test DB account | 0 | `IOMST Importer: 93 passed, 0 failed`; mocked provider responses only. |
| `php -l wp-content/plugins/conexao-event-importer/tests/test-iomst-importer.php` | 0 | No syntax errors. |
| `./scripts/lint.sh` | 0 | PHP syntax clean across 617 files; no new PHPCS violations; PHPStan level 5 clean across 270 files. |
| `./scripts/i18n-make-pot.sh conexao-event-importer` | 0 | `regenerated=1, skipped=0, failed=0`. |
| `php scripts/generate-registry-docs.php --check` | 0 | 11 plugins validated; 20 generated regions current. |
| `python3 tests/scripts/verify-agent-governance.py` | 0 | 390 passed, 0 failed. |
| `./scripts/run-tests.sh --scripts` | 1 | 22 suites: 20 passed, 2 failed; see below. |
| `./scripts/run-tests.sh --only conexao-event-importer` | 1 | Intermediate run: 50 suites, 44 passed, 5 failed, 1 WordPress bootstrap failure; 4,469 assertions passed, 17 failed. The IOMST failure in this run was the test's attempt to isolate a protected live log option; that was corrected and the focused suite then passed. |
| `python3 scripts/verify-permanent-gates.py` | blocked | Direct invocation lacked `CONEXAO_TEST_DB_NAME`; all 15 recorded gates were blocked. See generated `gate.json`. |
| `python3 tests/scripts/verify-documentation-drift.py` | 0 | 17 passed, 0 failed; includes registry, script-convention and agent-governance checks. |
| `git diff --check` | 0 | No whitespace errors. |

The first direct focused-test wrapper attempt exited 1 because it omitted the
shared-database identifier required by the harness. It was corrected using the
local Compose database identity and rerun successfully; the temporary
container-side test credential copy was removed afterward.

### Numeric test results

- Final focused IOMST suite: **93 passed, 0 failed**.
- Intermediate importer component run: **50 suites, 44 passed, 5 failed, 1
  bootstrap failure; 4,469 assertions passed, 17 failed**. This was not rerun
  after the isolated-log-store test fix.
- HTTP acceptance: **not run**; no site route changed.

The intermediate importer failures were:

- `test-event-cleanup-batch-runner` — 512 MB PHP memory exhaustion.
- `test-iomst-importer` — protected test-store isolation setup; corrected and
  focused rerun passed.
- `test-partial-enrichment-preservation` — 29 passed, 13 failed.
- `test-source-pagination-completeness` — 21 passed, 3 failed.
- `test-town-sanitization` — 82 passed, 1 failed.

`test-operator-log-isolation` had one WordPress bootstrap failure. The four
non-IOMST failures and the bootstrap failure were not baseline-compared.

### Static analysis

`./scripts/lint.sh` passed: `php -l` checked 617 PHP files, PHPCS reported no
new violations against the existing baseline, and PHPStan level 5 reported no
errors across 270 files.

### Script-contract results

`./scripts/run-tests.sh --scripts`: **22 suites, 20 passed, 2 failed**:

1. `verify-i18n-freshness.py`: the untouched theme POT is older than its
   commemorative Christmas hero template. The importer POT was regenerated and
   is no longer the reported stale catalogue.
2. `verify-operator-log-isolation.py`: reports four existing cleanup-option
   references in the importer entry point and cleanup admin class. Those exact
   references are present at `HEAD`; neither cleanup area was changed here.

No before-run script-contract baseline was captured, so these failures are not
claimed as baseline-proven.

### Release / build

Not in scope.

## 10. Failure proofs / negative tests

The focused suite verifies excluded NI counties and aliases, Outside of Ireland,
missing/ambiguous/mixed/multi-county records, non-inferred town-only data, and
failed continuation pagination. These assertions passed. A deliberate revert
of the implementation to demonstrate a failing negative-control run was not
performed.

## 11. Regression comparison

| | Before | After |
|---|---|---|
| Failing in-process suites | Not captured. | Intermediate importer run had 5 failed suites and 1 bootstrap failure; the IOMST suite was fixed and passed separately at 93/0. |
| Failing assertion count | Not captured. | Intermediate importer run: 17 failed assertions; final focused IOMST run: 0 failed. |
| Failing script-contract | Not captured. | 2 of 22 suites failed. |
| Failing acceptance assertions | Not run. | Not run. |

A failing-suite diff cannot be produced because no pre-change test run was
captured. The component run was not repeated after the focused test fix.

## 12. Known pre-existing failures

No repository-wide failure is classified as proven pre-existing without a
before-run comparison. The operator-log-isolation references were verified in
`HEAD`, and the theme catalogue/template are untouched by this diff; these
observations establish that the findings are outside the changed lines, not a
full baseline test proof. The other failures in the intermediate component run
were not independently baseline-verified and were left unchanged.

## 13. Limitations

- No default full test run or HTTP acceptance run; the full repository was not
  validated.
- The permanent-gate command was blocked when run directly without the isolated
  database name. It was not rerun through the WordPress test runner.
- The importer component run was not repeated after correcting the IOMST test
  isolation setup; its other failures remain unclassified against a baseline.
- No deliberate revert/negative-control test, live IOMST request, live dry-run,
  production action or deployment verification was performed.

## 14. Evidence paths

- `docs/evidence/2026-12-20-iomst-stage-b/01-verification-summary.json` —
  curated command outcomes and numeric results.
- `docs/evidence/2026-12-20-stage-l/gate.json` — blocked output from the direct
  permanent-gate invocation.

## 15. Documentation updated

Updated `docs/README.md`, `docs/importers/iomst-importer.md`, and
`docs/plugins/conexao-event-importer.md`; their `_Last verified_` lines were
updated. The importer procedure remains in the plugin documentation and skill
workflows; no procedure was moved.

## 16. Rollback / recovery

Revert the IOMST handler registration/routing, source default, map-generation
opt-out, tests, generated importer catalogue, and related documentation. No
IOMST content or production state needs rollback. The generated Stage L
`gate.json` records a blocked check and can be removed with the rest of this
unmerged evidence after the report is pruned.

## 17. Final status

**Final status: PASS WITH LIMITATION**

The IOMST implementation and focused contract test are complete and pass, but
the repository-wide/component verification is incomplete and has outstanding
failures that were not baseline-compared.

_Last verified: 2026-12-20 by IOMST Stage B implementation_
