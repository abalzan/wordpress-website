# Plan — Diagnose and fix WordPress CI failures

| | |
|---|---|
| **Task title** | Diagnose and fix WordPress CI failures |
| **Date** | 2026-12-23 |
| **Author / agent** | Copilot |
| **Branch** | `comemorative-events` |
| **Repository baseline (starting SHA)** | `db03b452e0f95f2154c94a312926d02f6b68e911` |
| **Applicable skill(s)** | `wp-repository`, `wp-testing`, `wp-write-in-process-test`, `wp-commemorative-event`, `wp-security-review` |
| **Plan status** | approved |

## 1. Scope

Repair the genuine failures from GitHub Actions run
`51326422537` on PR #17: regenerate the stale theme POT; keep the cleanup
status option identifier confined to its owner while preserving AJAX and nonce
compatibility; correct time-dependent Heritage Week test fixtures; and make the
commemorative asset gate explicitly test a no-event clock plus active placements
and their real enqueue path. After the first fixes, address the newly exposed
HTTP acceptance failures by making the synthetic no-event baseline
date-independent, comparing anonymous preview requests with normal public
output, and correcting stale filter selectors. Run focused and repository CI
checks, commit and push to the existing branch, then verify the PR workflow
without merging.

## 2. Explicit non-goals

- Do not alter CI workflow steps, skip tests, relax gates, or add allowlists.
- Do not change importer enrichment or pagination behavior unless a targeted
  rerun demonstrates a real implementation defect after correcting stale test
  dates.
- Do not change commemorative scheduling, production content, routes,
  translations, plugin registry, or deploy/publish anything.
- Do not merge PR #17 or force-push/rewrite the branch.
- Do not touch the Flutter/mobile repository.

## 3. Relevant authoritative documents

- `AGENTS.md` and `docs/engineering-standard.md` §§0, 8, 9, 14, 15.
- `docs/testing.md` owns test-layer and permanent-gate semantics.
- `docs/commemorative-events.md` owns placement and conditional-asset behavior.
- `docs/plugins/conexao-event-importer.md` owns importer and operator-state
  boundaries.
- `.github/workflows/ci.yml` owns the CI execution topology; it is inspected,
  not changed.
- `scripts/i18n-make-pot.sh` is the documented catalogue generator.

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-repository`, with `wp-testing`, `wp-write-in-process-test`, `wp-commemorative-event`, and `wp-security-review` for affected areas |
| **Its preconditions** | Confirmed clean branch, read the failed run logs, workflow, implementation, existing test contracts, and repository standards. Local Docker stack is already running. |
| **Its guardrails that bind this task** | Preserve test gates and behavior; use the isolated test DB only; keep cleanup state access in its owner; no production writes; test active and inactive placement paths. |
| **Its verification commands** | Targeted importer/theme suites; `./scripts/run-tests.sh --scripts`; `./scripts/lint.sh`; `python3 scripts/verify-permanent-gates.py`; `./scripts/run-tests.sh`; CI workflow after push. |
| **Its evidence location** | `docs/evidence/2026-12-23-stage-l/` |

## 4. Current-state findings

- The worktree is clean and `HEAD`/`origin/comemorative-events` both point to
  `db03b452e0f95f2154c94a312926d02f6b68e911`; PR #17 is open and unmerged.
- The failed workflow's release-integrity and static-quality jobs passed.
  Script contracts reported 20/22 suites passing; catalogue freshness and
  cleanup-option isolation failed.
- The PHP run reported 13 failures in partial-enrichment preservation, 3 in
  pagination completeness, and 4 in commemorative asset gating (13,551 passed,
  20 failed). The Stage L summary reported 13/15 gates passing, with 315
  assertions passed and 5 failed; the stale i18n item was baseline-labelled,
  while the 7 commemorative asset violations were new.
- Both importer test files use December 12, 2026 listing dates. The Heritage
  Week implementation correctly drops reliably ended events; the CI run was
  December 23, 2026, explaining zero parsed events and the dependent undefined
  array key. The pagination traversal and incomplete-enumeration guards are
  present in the implementation.
- The no-event asset assertion called `conexao_commemorative_build_plan()`
  without an injected clock. The CI fixture had Christmas active on December
  23, so it measured a valid active plan rather than a no-event plan. Existing
  placement-asset coverage uses November 6, 2026 as a no-event control.
- The cleanup status store already has owner-only `status_option()` reads and
  writes. The static isolation scan also detects the legacy AJAX/nonce string
  because it is identical to the protected option identifier and is repeated
  in the admin/bootstrap files.
- The new PR run `51349831174` passed static, release and quality checks but
  exposed HTTP acceptance assumptions: the synthetic seeder left Christmas
  enabled on December 23, so event-free rows and the anonymous-preview
  assertion treated a valid public presentation as preview activation. Four
  partner-showcase rows also expected the guide filter class on event/leisure
  archives, whose actual roots are `data-event-filters` and
  `data-leisure-filters`.
  - The first deterministic-fixture implementation used IDs from the migration
    plan. Because PT and EN records share `_ce_event_key`, that plan's ID can
    resolve to the translation; it caused `_ce_enabled` to appear on EN and
    failed the existing Polylang ownership suites. The fixture bootstrap now
    resolves each key through the repository's canonical-record lookup and
    verifies canonical language before writing.
- The theme POT predates the Christmas hero source. The repository documents
  regeneration through `scripts/i18n-make-pot.sh`; `.po`/`.mo` translations
  will not be edited.

## 5. Proposed approach

Keep runtime importer and pagination semantics unchanged if corrected test
fixtures pass. Generate future listing dates relative to the test clock in the
two importer suites. Pin the no-event asset test to the known inactive date;
add checks that the active Halloween plan includes its homepage hero and
site-wide ambient placements, enqueues the selected package's assets, and
does not enqueue commemorative assets on an unrelated route. Add a cleanup
owner method for the stable legacy AJAX/nonce action identifier and use it in
both registration and localization, keeping the exact wire value unchanged.
Regenerate the theme POT with the repository generator and verify the hero
strings and freshness gate.

Rejected: changing live source filtering, pagination, asset lifecycle, or
workflow gates based only on tests whose fixtures were not in the intended
state. The evidence shows these would alter correct runtime behavior without
addressing the demonstrated root cause.

For HTTP acceptance, keep the production seeder's enabled defaults unchanged.
After it creates the canonical commemorative records, the synthetic-site
bootstrap will disable only records marked as created by that migration and
fail closed if the fixture set is incomplete. This leaves the real preview
engine testable for disabled records while making ordinary no-event routes
independent of CI's calendar date. Compare anonymous signed-preview output with
the ordinary public homepage so a genuinely active public event is not mistaken
for an unauthorized preview. Correct stale route-matrix selectors to the
actual event and leisure filter roots; retain their filter-presence checks.

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/languages/conexao-br-irlanda.pot` | Generator output only | Restore gettext catalogue freshness |
| `wp-content/plugins/conexao-event-importer/languages/conexao-event-importer.pot` | Generator output only | Keep extracted source references fresh after the owner method addition |
| `wp-content/plugins/conexao-event-importer/includes/class-event-cleanup.php` | Add stable AJAX action accessor | Keep protected identifier owned by cleanup class |
| `wp-content/plugins/conexao-event-importer/includes/class-event-cleanup-admin.php` | Use owner accessor for hook and nonce | Preserve legacy endpoint while removing external literal |
| `wp-content/plugins/conexao-event-importer/conexao-event-importer.php` | Use owner accessor for localized action/nonce and bump patch version | Preserve browser contract and satisfy the PR version-bump gate |
| `wp-content/plugins/conexao-event-importer/tests/test-partial-enrichment-preservation.php` | Use future listing dates | Keep the event eligible while testing field ownership |
| `wp-content/plugins/conexao-event-importer/tests/test-source-pagination-completeness.php` | Use future listing dates | Test pages without expiry filtering |
| `wp-content/themes/conexao-br-irlanda/tests/test-commemorative-gate-assets.php` | Establish deterministic no-event and active enqueue cases | Prevent seasonal data from invalidating the gate |
| `scripts/bootstrap-ci-fixtures.php` | Disable migration-seeded commemorative fixtures for the synthetic no-event baseline | Keep HTTP acceptance independent of run date without changing production seeding |
| `tests/acceptance/verify-commemorative-http.py` | Compare anonymous signed-preview output with ordinary public output | Permit legitimate active event rendering while still rejecting preview activation |
| `tests/acceptance/matrices/routing.json` | Use actual event/leisure filter-root selectors in four partner rows | Preserve filter assertions with selectors present on those archives |
| `scripts/README.md`, `docs/testing.md` | Document deterministic event-free synthetic baseline | Keep fixture and test-layer contracts discoverable |
| `wp-content/plugins/conexao-event-importer/tests/test-event-cleanup-background.php` | Assert stable AJAX action compatibility if needed | Protect the existing endpoint contract |
| `docs/architecture.md`, `docs/plugins/README.md`, `docs/plugins/conexao-event-importer.md`, `docs/project-inventory.md` | Regenerate registry-owned version metadata | Keep generated component inventories synchronized with the required patch bump |
| `docs/reports/2026-12-23-ci-pipeline-fixes.md` | Completion report | Record evidence and limitations |
| `docs/evidence/2026-12-23-stage-l/` | Permanent-gate output | Preserve machine evidence |

## 7. Files explicitly expected NOT to change

- `.github/workflows/ci.yml`, gate/verifier implementations, and permanent
  gate baselines.
- `class-heritage-week-source.php`, `class-event-importer.php`, and
  `class-event-normalizer.php`, unless targeted tests disprove the current
  documented behavior.
- `plugins.json`, content records, production data, `.po`/`.mo` translations,
  route definitions, and release/deploy files.

## 8. Content / data impact

- Records created / updated / deleted: none in production. The synthetic-site
  bootstrap disables only canonical commemorative fixtures already recorded as
  seeded by the migration; no other event records are changed.
- Portable identifier strategy: no cross-environment record identifiers are
  introduced.
- Content write: no application content change or migration.
- PT content changed: no.

## 9. Route / HTTP impact

- Routes added, removed or changed: none.
- Redirects and sitemap coverage: none. Four existing acceptance assertions
  now use the actual event/leisure filter roots; no filter is added or removed.
- The cleanup AJAX action remains byte-for-byte compatible.

## 10. Polylang / English impact

- Translated post types / taxonomies affected: none.
- PT immutable: yes.
- B1/B2, canonical, hreflang, language switcher, cache keys, completeness
  gates: no impact.

## 11. Security impact

- Capabilities checked: unchanged (`manage_options` remains required).
- Nonces added/changed: none; existing nonce action remains the same string.
- Sanitisation / escaping and SQL: unchanged.
- REST surface and secrets: none.

## 12. Performance impact

- Queries/caching: unchanged.
- Assets: no runtime asset changes; gate assertions exercise route/package
  conditions and active enqueues.
- Expected measurable improvement: no application performance change.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **no** |
| Will a deploy, upload or activation happen? | **no** |
| Who performs it, and how? | Not applicable |
| What is the verification of the production result? | Not applicable; production is out of scope |

## 14. Test plan

- In-process importer suites: partial-enrichment preservation and source
  pagination completeness.
- In-process theme suite: commemorative asset gate, with no-event and active
  plan/enqueue cases.
- Script contracts: all static checks, including i18n freshness and operator
  log isolation.
- HTTP acceptance: commemorative and routing suites against the synthetic
  no-event fixture state.
- Quality and gates: `./scripts/lint.sh` and Stage L permanent invariants.
- Full CI-equivalent integration and the PR workflow after push.
- Pass means zero failures, no newly introduced permanent violations, and the
  complete GitHub Actions workflow concludes successfully.

## 15. Acceptance matrix plan

No HTTP-visible behavior or routes change. The existing no-event and
partner-placement rows remain; their test baseline and selectors are corrected
to match the deterministic fixture state and rendered archive markup.

## 16. Rollback plan

Revert the task commits on `comemorative-events`; do not reset or rewrite branch
history. This restores the stale POT and original tests/accessor use. No
production data or content needs rollback.

## 17. Documentation plan

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/plans/2026-12-23-ci-pipeline-fixes.md` | Pre-change scope, findings, and gates | `wp-repository` / `wp-testing` |
| `scripts/README.md`, `docs/testing.md` | Synthetic commemorative baseline behavior | `wp-testing` |
| `docs/reports/2026-12-23-ci-pipeline-fixes.md` | Final outcomes and real verification numbers | `wp-repository` / `wp-testing` |

No enduring runtime behavior changes; canonical test documentation records the
synthetic commemorative baseline and its acceptance semantics.

## 18. Release implications

- Component version bump: `conexao-event-importer` 1.10.2 → 1.10.3, required
  because the plugin bootstrap is modified and CI validates version bumps.
- Artifact allowlist: unchanged.
- Release/deployment: not in scope.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| A fixture still expires or becomes environment-date-sensitive | Low | Compute event dates relative to the test clock; rerun the suites |
| Existing endpoint action changes while hiding the option literal | Low | Keep one stable value in the owner and assert hook compatibility |
| Fix expands into unrelated importer or commemorative refactoring | Medium | Preserve implementation when evidence identifies only stale test state |

## 20. Verification gates

1. Targeted in-process importer/theme suites and `./scripts/run-tests.sh --scripts`.
2. `./scripts/lint.sh`, `python3 scripts/verify-permanent-gates.py`, and
   `./scripts/run-tests.sh`.
3. GitHub Actions run on the pushed PR branch: all jobs successful; PR remains
   open and unmerged.

## 21. Completion criteria

Complete only when the catalogue is fresh, the cleanup identifier stays in its
owner, no-event plans/enqueues are empty, active placement assets remain
correct, the importer suites pass without weakened expectations, all applicable
repository checks pass, and the PR workflow succeeds without merge or deploy.
