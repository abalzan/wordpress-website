# Plan — Event cleanup Cron recovery

| | |
|---|---|
| **Task title** | Recover stuck event cleanup workers reliably |
| **Date** | 2026-12-23 |
| **Author / agent** | Copilot CLI |
| **Branch** | `comemorative-events` |
| **Repository baseline (starting SHA)** | `ea0afd0` |
| **Applicable skill(s)** | `wp-repository`, `wp-commemorative-event`, `wp-testing` |
| **Plan status** | completed |

## 1. Scope

Diagnose the event-cleanup queued state and add server-side recovery equivalent
to the existing importer continuation mechanism. The change will re-arm lost
cleanup Cron events on `wp_loaded`, execute due cleanup work on a bounded
`shutdown` fail-safe, and preserve the existing lock/fence/run-state contracts.

## 2. Explicit non-goals

- No production write, deploy, activation or data deletion.
- No cleanup in browser JavaScript or AJAX polling.
- No changes to commemorative presentation, PT content, routes or Polylang
  data.
- No new engine, plugin, CPT, REST route or recurring busy loop.
- No blind reset or deletion of the existing run, lock or queue options.

## 3. Relevant authoritative documents

- `AGENTS.md`
- `docs/engineering-standard.md`
- `docs/testing.md`
- `docs/plugins/conexao-event-importer.md`
- `docs/development.md`

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-repository` with `wp-commemorative-event` and `wp-testing` |
| **Its preconditions** | Branch/worktree checked; local stack reused; no production action |
| **Its guardrails** | Existing engine only; isolated test data; server-side workers; preserve fencing |
| **Its verification commands** | targeted importer suite, full test contract, lint |
| **Its evidence location** | `docs/evidence/2026-12-23-event-cleanup-cron-recovery/` |

## 4. Current-state findings

The live local database currently has no default `conexao_event_cleanup_run`
or `conexao_event_cleanup_lock` option and no cleanup hook event. The cleanup
hook is registered and the plugin is active. `DISABLE_WP_CRON` and
`ALTERNATE_WP_CRON` are undefined. The site URL is
`http://localhost:8080`; from inside the WordPress container
`localhost:8080/wp-cron.php` is unreachable, while `localhost:80/wp-cron.php`
returns HTTP 200. This means the existing cleanup mechanism has no cleanup
equivalent of the proven importer `wp_loaded`/`shutdown` recovery triggers.

## 5. Proposed approach

Add three narrowly scoped recovery methods to `Conexao_Event_Cleanup_Run`:
`rearm_missing()` re-arms one persisted active run from run state,
`run_due()` executes at most one due batch through the existing
`run_background_batch()` path, and the existing Cron callback remains the
primary trigger.

Register `wp_loaded` recovery and a `shutdown` due-run fallback in the plugin
bootstrap. The due check is clock-guarded and lock-fenced, and does not run
ordinary work while no job is active or not yet due.

Options rejected:
- Browser/AJAX execution: violates server-side and destructive-operation
  requirements.
- Direct lock deletion or status reset: would discard run ownership and
  progress.
- A recurring timer or busy loop: unnecessary and operationally unsafe.

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/plugins/conexao-event-importer/includes/class-event-cleanup-run.php` | Add due-run/re-arm recovery and guard early Cron fires | Reliable server-side recovery |
| `wp-content/plugins/conexao-event-importer/conexao-event-importer.php` | Register `wp_loaded` and `shutdown` cleanup fallbacks | Docker and lost-Cron recovery |
| `wp-content/plugins/conexao-event-importer/includes/class-event-cleanup-lock.php` | Renew stale or same-owner lock safely | Preserve/fence recovery |
| `wp-content/plugins/conexao-event-importer/tests/test-event-cleanup-background.php` | Add recovery dispatch and Cron tests | Executable contract |
| `docs/plugins/conexao-event-importer.md` | Document cleanup Cron fallback | Maintainer knowledge |

## 7. Files explicitly expected NOT to change

- Production content or database options
- Theme files
- `plugins.json`
- Polylang or routing data
- Browser cleanup logic used for destructive work

## 8. Content / data impact

- Records created / updated / deleted: none outside isolated test fixtures
- Portable identifier strategy: run IDs remain opaque cleanup IDs; test data
  uses isolated option suffixes and tracked synthetic posts
- Does this write content? **No in implementation or verification**
- PT content changed? **No**

## 9. Route / HTTP impact

- No routes or redirects change.

## 10. Polylang / English impact

- None.

## 11. Security impact

- Recovery remains server-side; no new endpoint or nonce.
- Existing capability and lock/fence protections remain unchanged.
- Cron callback performs no request-superglobal work.

## 12. Performance impact

- `wp_loaded` performs one persisted-state read and one scheduled-event lookup
  only while an active cleanup exists.
- `shutdown` performs the same bounded check and executes only if due.
- No recurring loop or browser polling change.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **No** |
| Will a deploy, upload or activation happen? | **No** |
| Who performs it, and how? | Not applicable |
| Production verification? | Not applicable |

## 14. Test plan

- Update `test-event-cleanup-background.php` for queued/running transition,
  missing event re-arm, overdue due-run dispatch and actual Cron callback.
- Extend existing batch-runner tests for stale same-owner reclaim and duplicate
  lock ownership.
- Targeted: `./scripts/run-tests.sh --only conexao-event-importer`
- Full: `./scripts/run-tests.sh`
- Lint: `./scripts/lint.sh`

## 15. Acceptance matrix plan

No HTTP matrix changes.

## 16. Rollback plan

Revert the changed PHP/docs files. No content or test fixture rollback is
expected. Preserve any existing run/lock options because the implementation
never deletes them outside terminal completion.

## 17. Documentation plan

Update `docs/plugins/conexao-event-importer.md` with the two server-side
triggers and Docker loopback requirement.

## 18. Release implications

- Plugin version bump may be needed per its own header if implementation is
  delivered as a component change; registry facts do not change.
- No release or artifact build in this task.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| shutdown fallback executes too eagerly | Low | Check active state, due timestamp and lock |
| recovery races normal Cron | Low | Fence/lease and CAS ensure one owner |
| stale lock gets renewed incorrectly | Low | Same-owner stale lease renews atomically |
| scope creep into cleanup behavior | Low | Reuse existing batch and lock APIs only |

## 20. Verification gates

1. Targeted importer suite passes.
2. Full three-layer runner passes or failures match the baseline.
3. PHP lint/PHPCS/PHPStan passes.

## 21. Completion criteria

The existing `comemorative-events` branch is preserved; no production state is
modified; one due run executes through the worker path; missing Cron events are
re-armed; lock fencing remains enforced; and real test results are reported.
