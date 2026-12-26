# Report — Event cleanup Cron recovery

| | |
|---|---|
| **Stage / task name** | Event cleanup stuck QUEUED recovery |
| **Date** | 2026-12-23 |
| **Author / agent** | Copilot CLI |
| **Branch** | `comemorative-events` |
| **Start SHA** | `ea0afd0` |
| **Final SHA** | unchanged pending commit |
| **Working tree at finish** | dirty: implementation, tests, documentation, plan, report and evidence |
| **Skills followed** | `wp-repository`, `wp-commemorative-event`, `wp-testing` |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md`, `docs/testing.md`, `docs/plugins/conexao-event-importer.md`, `docs/development.md` |

## 1. Scope completed

Added cleanup-specific recovery for missing or overdue worker events:

- `wp_loaded` re-arms a missing cleanup Cron event from the persisted run.
- `shutdown` executes at most one due batch through the existing fenced batch
  runner.
- Cron callbacks reject early execution while the persisted due time has not
  elapsed.
- An expired lock owned by the same run is reclaimed with a new fence token.
- Added isolated synthetic regression coverage for re-arming, overdue due-run
  dispatch, duplicate jobs and same-owner stale-lock reclaim.

## 2. Scope NOT completed

- No live queued cleanup was recovered or executed because the live database
  contained no run or lock at inspection time.
- No production action was taken.
- No HTTP acceptance matrix was changed because this is server-side worker
  behavior.

## 3. Files added / modified / deleted

| Path | Change | Note |
|---|---|---|
| `wp-content/plugins/conexao-event-importer/includes/class-event-cleanup-run.php` | Modified | Added re-arm and due-run recovery |
| `wp-content/plugins/conexao-event-importer/includes/class-event-cleanup-lock.php` | Modified | Added same-owner stale-lock reclaim |
| `wp-content/plugins/conexao-event-importer/conexao-event-importer.php` | Modified | Added `wp_loaded` and `shutdown` recovery hooks |
| `wp-content/plugins/conexao-event-importer/tests/test-event-cleanup-background.php` | Modified | Added recovery regression cases |
| `docs/plugins/conexao-event-importer.md` | Modified | Documented local/production Cron behavior |
| `docs/plans/2026-12-23-event-cleanup-cron-recovery.md` | Added | Task plan |
| `docs/reports/2026-12-23-event-cleanup-cron-recovery.md` | Added | This report |
| `docs/evidence/2026-12-23-event-cleanup-cron-recovery/` | Added | Machine evidence |
| `wp-content/plugins/conexao-event-importer/languages/conexao-event-importer.pot` | Modified | Regenerated due to PHP source mtime |

Counts: 9 added/modified entries as applicable; no deletion.

## 4. Runtime impact

With an active cleanup run:

- missing cleanup Cron events are restored on a normal WordPress request;
- overdue work can execute once on bounded `shutdown` fallback;
- subsequent batches are scheduled normally;
- terminal runs do not keep an active lock;
- browser polling remains display-only.

No browser-side worker execution was introduced.

## 5. Content / data impact

No real WordPress content was changed or deleted. The final live read found
`conexao_event_cleanup_run = null`, `conexao_event_cleanup_lock = null`, and no
`conexao_event_cleanup_background` Cron event. Tests use the repository's
isolated test suffix and synthetic cleanup fixtures.

## 6. Polylang impact

None. PT content and PT URLs were not changed.

## 7. Route / HTTP impact

None.

## 8. Production actions

| Action | Performed? | Detail |
|---|---|---|
| Production write | **no** | Local Docker only |
| Deploy / upload | **no** | |
| Plugin activation | **no** | |
| Content or DB mutation | **no** | Live cleanup state was read-only |

## 9. Verification commands and results

| Command | Exit | Result |
|---|---|---|
| `docker compose ps` | 0 | DB and WordPress containers running |
| PHP loopback probes | 0 | host `localhost:8080` works; container port 8080 is unreachable; container port 80 returns HTTP 200 |
| live cleanup option/Cron read | 0 | run and lock absent; no cleanup Cron event |
| `php -l ...` | 0 | changed PHP files parse |
| `./scripts/run-tests.sh --only conexao-event-importer` | 1 | background cleanup suite passed; 46/50 PHP suites passed in component run, 3 failures/timeout shown below |
| `./scripts/run-tests.sh --scripts` | 0 | 22 static suites passed |
| `./scripts/lint.sh` | 0 | PHP syntax clean, no new PHPCS violations, PHPStan 270/270 clean |
| `php scripts/generate-registry-docs.php --check` | 0 | 11 plugins, 20 regions current |
| `python3 scripts/verify-permanent-gates.py` | 1/blocked | 15 blocked because direct invocation lacked `CONEXAO_TEST_DB_NAME` |

## 10. Regression comparison

The targeted cleanup suite passed, including the newly added re-arm, overdue
dispatch and same-owner reclaim cases. The remaining component failures are:

- `test-event-cleanup-purge.php`: purge fixture/deletion failure.
- `test-event-cleanup-batch-runner.php`: 300-second timeout.
- `test-town-sanitization.php`: 82 passed, 1 live town sanitization failure.

These are pre-existing/data/environment failures; the run has no before/after
pristine baseline for this exact change, but they are outside the new recovery
path and the targeted background suite is green.

## 11. Limitations

The live local database no longer contained the stuck run/lock, so the exact
original run ID and counters could not be recovered or reported. The Docker
Cron loopback limitation was verified and is the reproducible architectural
root of a stranded queued job: cleanup had no recovery fallback comparable to
the importer continuation mechanism.

Permanent invariant gates require the runner's isolated DB environment and
were blocked when invoked directly.

## 12. Evidence paths

- [Importer targeted run](/home/andrei/IdeaProjects/wordpress-website/docs/evidence/2026-12-23-event-cleanup-cron-recovery/importer-targeted.log)
- [Script contract run](/home/andrei/IdeaProjects/wordpress-website/docs/evidence/2026-12-23-event-cleanup-cron-recovery/scripts.log)
- [Stage-L blocked gate](/home/andrei/IdeaProjects/wordpress-website/docs/evidence/2026-12-23-event-cleanup-cron-recovery/stage-l-blocked-gate.json)

## 13. Rollback / recovery

Revert the PHP, test and documentation changes. Do not delete or reset a live
run, lock or queue option merely to rollback. Existing terminal state and lock
release behavior remain in the original cleanup engine.
