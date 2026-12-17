# Plan — Unified background event cleanup

| | |
|---|---|
| **Task title** | Unified background Event Cleanup admin operation |
| **Date** | 2026-12-15 |
| **Author / agent** | Codex |
| **Branch** | current working branch |
| **Repository baseline (starting SHA)** | 15f729a |
| **Applicable skill(s)** | `wp-repository`, `wp-add-admin-screen`, `wp-security-review`, `wp-testing`, `wp-update-docs` |
| **Plan status** | approved |

## 1. Scope

Replace the Event Cleanup page's per-record controls with one confirmed
`Run Complete Cleanup` action. Queue the existing resumable cleanup runner on
WordPress Cron, process events and durable attachment work in bounded batches,
automatically delete only provably orphaned event-owned media, and render
aggregated queued/running/completed/issue/failure status with progress.

## 2. Explicit non-goals

No changes to public event routes/templates, event creation/editing, importer
fetching/reconciliation, event scheduling rules, unrelated post types, mobile
code, production content, deployment, or a new queue dependency. Existing
legacy handler methods may remain for compatibility, but no individual retry,
dismiss, or attachment-review controls will be rendered on the normal page.

## 3. Relevant authoritative documents

`AGENTS.md`; `docs/engineering-standard.md` §§0, 4.2, 5.2, 8, 14;
`docs/testing.md`; `docs/plugins/conexao-event-importer.md` (cleanup ownership
and current semantics); `docs/releases.md` (production constraints);
`docs/templates/report.md` and the selected repository skills.

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | Repository orientation, admin screen, security review, testing, docs update |
| **Its preconditions** | Existing cleanup runner/lock reviewed; local Docker stack already running; no production write authorised |
| **Its guardrails that bind this task** | Capability + nonce on writes; fail closed on uncertain media; no GET mutation; bounded idempotent batches; exact verification output; docs/report/evidence under their canonical directories |
| **Its verification commands** | Targeted cleanup suite, component PHP layer, full runner, `lint.sh`, script/runtime gates, registry/docs checks |
| **Its evidence location** | `docs/evidence/2026-12-15-event-cleanup/` |

## 4. Current-state findings

The existing page exposes event retry/dismiss and attachment-review actions and
the main action calls `Conexao_Event_Cleanup_Run::start()`, which processes one
batch synchronously before redirecting. The runner already has durable run
state, a keyset cursor, an option-row lock with fencing, bounded failure
records, and retry queues. It deliberately enqueues attachments for manual
review rather than deleting them. There is no cleanup Cron hook. The current
code's historical `fence_check_failed` cause was a mixed-case run ID being
lowercased by `sanitize_key()` in the lock while the run state retained the
original ID; the case-preserving validation fix is already in the baseline.

Baseline component run on the existing isolated local stack: 49 PHP suites,
43 passed, 5 failed, 4,469 assertions passed and 17 failed. The failures were
pre-existing environment/data debt (cleanup batch memory exhaustion, IOMST
autoload mismatch, partial enrichment, source pagination, town data, plus a
blocked operator-isolation sub-check); the full output was captured in the
working run and will be compared after implementation.

## 5. Proposed approach

Extend the existing cleanup runner with a queue-only initialization path and a
Cron worker path. The admin POST only validates capability and nonce, creates a
durable queued run, acquires the existing lock, arms one single Cron event, and
redirects. Each worker invocation rechecks ownership/fencing, processes a
bounded event/attachment batch, checkpoints state, and arms the next event;
the browser is never part of execution. A status-only privileged AJAX read may
refresh the page, but closing the page cannot stop the worker.

Use the existing attachment-review queue as the durable handoff between event
deletion and media cleanup, changing its meaning for the complete operation to
an internal cleanup queue while preserving its existing storage/locking API.
Queue provenance records the source event and relation. The worker rechecks
WordPress attachment ownership, importer provenance, featured-image use,
event-banner use, post content, and all other post meta before calling
`wp_delete_attachment( $id, true )`; any uncertain/shared attachment is
resolved as preserved, and technical failures remain aggregated and retried
within a cap. Existing failed event records are promoted into the unified retry
queue at the next complete run, never dismissed or marked successful without a
real deletion.

Rejected options: Action Scheduler (not bundled and would add a dependency), a
browser-driven loop (violates the requirement), a new cleanup engine (duplicates
the existing runner), and deletion of arbitrary event meta IDs (unsafe because
the current content model defines only banner/featured ownership and parented
attachments as explicit event media).

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/plugins/conexao-event-importer/includes/class-event-cleanup-run.php` | Add queue/worker scheduling state, progress/summary fields, failed-record promotion, attachment batch processing integration | Existing orchestration owner |
| `wp-content/plugins/conexao-event-importer/includes/class-event-cleanup.php` | Expose safe attachment resolution/deletion and expand explicit event-owned attachment discovery | Existing cleanup safety owner |
| `wp-content/plugins/conexao-event-importer/includes/class-event-cleanup-attachment-review.php` | Add idempotent internal resolution/failure checkpoint methods | Existing durable attachment queue owner |
| `wp-content/plugins/conexao-event-importer/includes/class-event-cleanup-admin.php` | Replace long page with unified admin UI; add queue/status handlers and remove normal individual controls | Existing page owner |
| `wp-content/plugins/conexao-event-importer/conexao-event-importer.php` | Register Cron worker hook and status assets data | Existing plugin bootstrap |
| `wp-content/plugins/conexao-event-importer/assets/admin.js` | Poll read-only cleanup status and update progress card | Existing importer admin asset |
| `wp-content/plugins/conexao-event-importer/assets/admin.css` | Simplified cleanup card/progress/summary styles | Existing importer admin asset |
| `wp-content/plugins/conexao-event-importer/tests/test-event-cleanup-background.php` | Regression tests for queueing, duplicate prevention, resume, media safeguards, and fence identity | Executable contract |
| `docs/plugins/conexao-event-importer.md` | Document background architecture, eligibility, media safeguards, and failure summary | Canonical plugin facts |
| `docs/plans/2026-12-15-event-cleanup-background.md` | This plan | Required change record |
| `docs/reports/2026-12-15-event-cleanup-background.md` | Completion report | Required handoff |
| `docs/evidence/2026-12-15-event-cleanup/*` | Machine evidence | Required verification record |

## 7. Files explicitly expected NOT to change

`wp-content/themes/conexao-br-irlanda/`, `wp-content/plugins/conexao-event-runtime/`,
all import source/normalizer files, public event templates/routes, `plugins.json`,
`compose.yaml`, the Flutter/mobile repository, production state, and secrets.

## 8. Content / data impact

- Records created / updated / deleted: runtime operation deletes only eligible event posts and attachments proven exclusively owned; it updates cleanup options/queues. No production operation is run here.
- Portable identifier strategy: no cross-environment identifiers are introduced; local post/attachment IDs are used only inside the local WordPress queue provenance and are never exported.
- This is a privileged destructive content operation, so the admin path is explicit, confirmed, nonce/capability gated, resumable, and fail closed on uncertainty. The normal page is read-only.
- PT content changed? No language policy or Polylang data is changed.

## 9. Route / HTTP impact

- No public routes or REST contracts. One existing admin page gets a simplified render; one privileged AJAX read is added only for admin status refresh.
- No redirects beyond the existing admin-post redirect.
- No sitemap impact.
- No public HTTP acceptance rows; an admin markup/security regression is covered in-process and by static inspection where no authenticated browser harness exists.

## 10. Polylang / English impact

No translated records, taxonomies, URLs, caches, canonical, hreflang, or
completeness gates are affected. PT remains immutable.

## 11. Security impact

- `manage_options` is checked on render, queue POST, status AJAX, and Cron entry points where applicable.
- Queue POST and any state-changing admin handlers use dedicated nonces; status polling uses an AJAX nonce and capability check.
- All request input is sanitized; output is escaped; SQL remains prepared or uses WP APIs.
- No public REST endpoint, secret, credential, or production target is added.

## 12. Performance impact

Work moves out of the admin request into bounded Cron batches. Attachment checks
remain conservative and may query content/meta, but only for queued media and
never load the entire candidate set. The admin page renders counts only; JS
polling is read-only and stops on terminal status.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **no** |
| Will a deploy, upload or activation happen? | **no** |
| Who performs it, and how? | No production operator action in this task |
| What verifies production? | Not in scope; local tests and code review only |

## 14. Test plan

- Add a discovered in-process cleanup-background suite with no-pending, queued,
  duplicate, interrupted/resumed, failed, shared-media, orphan-media, and fence
  identity cases.
- Extend cleanup runner/media assertions where needed.
- No new public acceptance matrix.
- Run targeted suite directly, then `--only conexao-event-importer`, PHP layer,
  full runner, lint, script/runtime gates, and docs/registry checks.
- Pass means zero new failures versus baseline, all new assertions pass, no
  unrelated post/media is deleted, and the admin output contains one main action
  with no individual action labels.

## 15. Acceptance matrix plan

No public URL rows. Admin screen verification is an authenticated local
capability check; if the browser/login harness is unavailable it will be
reported as not tested, not inferred.

## 16. Rollback plan

Revert the code/docs commit. This does not restore events or media already
deleted by an operator after deployment; WordPress backups are the recovery
source. Before any production operation, maintainers must snapshot the affected
records through the documented admin/release process.

## 17. Documentation plan

Update `docs/plugins/conexao-event-importer.md` in its cleanup sections and add
the plan/report/evidence records. No procedure is moved out of a skill.

## 18. Release implications

No release or deployment is in scope. The plugin header version is not bumped
unless the repository's release procedure explicitly requires it during a later
release.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| A shared attachment is deleted | Low | importer provenance + parent/provenance + featured/banner/content/meta checks; preserve on uncertainty |
| Cron event is lost | Medium | durable run state, next-event scheduling, status shows queued/running; worker can be re-armed by the explicit admin action |
| Stale worker deletes after lock reclaim | Low | existing row-lock/fence token verification and regression test |
| Attachment queue grows beyond one batch | Medium | bounded queue processing and resumable state |
| Scope creep into importer/public event behaviour | Medium | explicit non-goals and changed-file boundary |

## 20. Verification gates

1. New cleanup-background suite: 0 failures.
2. `./scripts/lint.sh`, script/runtime checks, docs drift, and registry check pass or are reported with exact limitations.
3. Component and full test comparisons introduce no new failures.

## 21. Completion criteria

The unified action is implemented in the existing plugin, all privileged paths
are guarded, background work is durable and bounded, media safety is proven by
tests, normal UI is aggregated, docs/report/evidence are recorded, no
production/mobile scope is touched, and all available verification outputs are
reported honestly.
