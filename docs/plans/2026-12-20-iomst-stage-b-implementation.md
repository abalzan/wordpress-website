# Plan — Complete the IOMST event importer

| | |
|---|---|
| **Task title** | Complete IOMST Stage B source implementation |
| **Date** | 2026-12-20 |
| **Author / agent** | Copilot |
| **Branch** | `comemorative-events` |
| **Repository baseline (starting SHA)** | `c0d192c` |
| **Applicable skill(s)** | `wp-repository`, `wp-testing`, `wp-write-in-process-test`, `wp-update-docs` |
| **Plan status** | approved |

## 1. Scope

Complete the local IOMST public Events CPT source: register its handler and
inactive default, enumerate every REST page with the shared HTTP client and
fail-closed completeness signaling, map only factual fields into the shared
normalizer contract, and report Republic-only eligibility decisions. Reuse
`Conexao_Counties` for the fixed 26-county Republic registry. Implement
Europe/Dublin date-only handling, stable REST post ID identity, explicit
category mapping, and strict separation from unlabeled attendee or vendor links.
Repair and extend the IOMST tests and update its owning documentation. Keep
operation to local code and read-only dry-run only.

## 2. Explicit non-goals

- Do not add Northern Ireland counties, town/postcode inference, or a wider
  geographic registry.
- Do not use the separate `/markets` CPT or fetch detail pages.
- Do not import promotional descriptions, media, PDFs, or unverified links.
- Do not change reconciliation rules or the event schema; add only an
  opt-out for map-URL generation when a source marks location data incomplete.
- Do not activate IOMST, write event content, run a real import, or access
  production.
- Do not modify the Flutter/mobile repository or unrelated baseline issues.

## 3. Relevant authoritative documents

- `AGENTS.md` and `docs/engineering-standard.md` §§0, 2, 4, 5, 8, 9, 13, 14.
- `docs/content-model.md` for county and event data policy.
- `docs/testing.md` and `tests/bootstrap.php` for the in-process suite.
- `docs/plugins/conexao-event-importer.md` and `docs/importers/iomst-importer.md`.
- `docs/evidence/2026-12-14-stage-a-iomst-events-audit/` for the captured
  public-REST field and pagination observations.

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-repository`, with `wp-testing`, `wp-write-in-process-test`, and `wp-update-docs` |
| **Its preconditions** | Inspect stack, baseline, source contract, normalizer, county registry, test bootstrap, and audit evidence before edits. |
| **Its guardrails that bind this task** | No production access/write; no local content writes; dry-run only; incomplete enumeration cannot authorize reconciliation; report all ambiguous or excluded geography without guessing; do not extend county vocabulary. |
| **Its verification commands** | Focused importer PHP suite when isolated DB is available; `php -l` on changed PHP; `./scripts/lint.sh`; `./scripts/run-tests.sh --scripts`; registry/docs gates. |
| **Its evidence location** | `docs/evidence/2026-12-20-iomst-stage-b/` |

## 4. Current-state findings

- Baseline is `c0d192c` on `comemorative-events`; the worktree was clean.
- `class-iomst-source.php` exists but `fetch_events()` returns an empty list and
  `fetch_rest_page()` returns empty data.
- The IOMST handler is absent from the plugin bootstrap and importer factory;
  no IOMST default source is registered.
- The handler contains partial policy helpers, but its private normalization
  path does not match the shared raw-event contract. It guesses geographic
  eligibility from a short town blacklist and classifies links from URLs rather
  than source labels.
- `test-iomst-importer.php` directly calls the protected source normalizer,
  has a duplicate `acf` fixture key, and contains self-contained expected county
  values instead of asserting the shared registry.
- Captured Stage A audit reports 2,199 public Events CPT records across 22
  pages, all with published status; the separate markets CPT was out of scope.
- `docker compose ps` shows the existing local WordPress and DB containers
  running. `CONEXAO_TEST_DB_NAME` is not exported in the interactive shell, but
  the repository test runner loads the root `.env` and enforces the isolated
  database boundary before running PHP suites.

## 5. Proposed approach

Register a single `iomst` website source with an inactive default. Implement
bounded sequential paging against the public REST endpoint using
`Conexao_Source_Base::request_get()`, requiring valid pagination headers,
valid page payloads, unique positive REST IDs, and a count consistent with the
announced total. Any failed or inconsistent page marks enumeration incomplete;
do not present a partial collection as complete. Do not fetch detail pages.

Return raw events accepted by `Conexao_Event_Normalizer`, not pre-normalized
records. The importer will use the REST ID string as `source_id`, canonical
REST link as source URL, ACF `start_date`/`end_date` as `YYYYMMDD` date-only
values interpreted in Europe/Dublin, an explicit map of known source event
types to existing categories, and source-supplied location facts only.

Classify geographic scope using the source county field through the shared
county normalizer and require every represented location in a multi-location
record to explicitly mark a Republic county (for example, `County Cork` or
`Co. Cork`). Exclude all six NI counties plus
`Derry`/`Londonderry` aliases and `Outside of Ireland`. Missing county, unclear
or mixed locations, or unmatched county values become explicit skipped records
with reasons; never derive county from town, postcode, or address. Hold
multi-county records even when all locations are proven Republic locations,
because the shared event model stores one county per event. Ensure the shared
dry-run result exposes these source-level skip reasons rather than silently
dropping records.

The public REST response does not provide a labeled attendee-ticket field, and
the shared event contract has no attendee-ticket property. Do not copy ACF
`website` or trade/application URLs into any event link field; preserve only the
canonical IOMST event URL. Tests will stub REST responses and exercise
pagination, completeness, mapping, geography, link separation, inactive
registration, and shared normalizer behavior. Rejected options: expanding the
county registry (contradicts policy), guessing from town/postcode (not
evidence), silent filtering (not auditable), and importing custom normalized
fields outside the existing importer contract.

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/plugins/conexao-event-importer/includes/sources/class-iomst-source.php` | Implement REST walk, raw field mapping, geography gate, diagnostics, and source link/category helpers. | Core source handler. |
| `wp-content/plugins/conexao-event-importer/conexao-event-importer.php` | Require the IOMST handler. | Load the handler. |
| `wp-content/plugins/conexao-event-importer/includes/class-event-sources.php` | Add an inactive IOMST default. | Register source without enabling it. |
| `wp-content/plugins/conexao-event-importer/includes/class-event-importer.php` | Route IOMST source to its handler. | Connect source to engine. |
| `wp-content/plugins/conexao-event-importer/includes/class-event-normalizer.php` | Preserve the source's map-URL generation opt-out. | Avoid deriving map links from incomplete locations. |
| `wp-content/plugins/conexao-event-importer/languages/conexao-event-importer.pot` | Regenerate with the supported i18n script after PHP source changes. | Keep the plugin translation catalogue fresh. |
| `wp-content/plugins/conexao-event-importer/tests/test-iomst-importer.php` | Replace invalid direct-normalization tests with contract and mocked pagination tests. | Verify real integration behavior. |
| `docs/importers/iomst-importer.md` | Align claims with implemented fields, geographic gates, and dry-run status. | Keep operator guidance truthful. |
| `docs/plugins/conexao-event-importer.md` | Record the source registration/activation boundary if its source inventory owns it. | Maintainer-facing plugin contract. |
| `docs/README.md` | Add the IOMST importer reference to the specialist-document index. | Keep the documentation index complete. |
| `wp-content/plugins/conexao-event-importer/conexao-event-importer.php` | Increment component patch version if required by the release standard. | Keep plugin version aligned with behavior. |
| `docs/plans/2026-12-20-iomst-stage-b-implementation.md` | This pre-change plan; prune after merge per plan retention policy. | Required multi-file-work record. |
| `docs/reports/2026-12-20-iomst-stage-b-implementation.md` | Report actual changes, verification, limitations, and safety boundary. | Multi-file implementation reporting. |
| `docs/evidence/2026-12-20-iomst-stage-b/` | Store command outputs and numeric verification evidence. | Auditable verification. |

## 7. Files explicitly expected NOT to change

- `wp-content/plugins/conexao-data-model/includes/class-counties.php` — the
  existing Republic-only list is authoritative and must remain unchanged.
- `plugins.json` and generated registry tables — no plugin inventory or load
  order changes.
- `docs/routing.md`, public routes, theme templates, production data, and
  existing Event Runtime schema — not part of this source-only integration.
- Any production system, credentials, or Flutter/mobile project.

## 8. Content / data impact

- Records created / updated / deleted: **none**.
- Portable identifier strategy: source REST post ID, stored as a decimal string
  with source key `iomst`; never use a local WordPress post ID as identity.
- Does this write content? **No.** Do not run real import; dry-run only.
- PT content changed? **No.**

## 9. Route / HTTP impact

- Routes added, removed or changed: none; outbound read-only requests to the
  existing public IOMST REST endpoint only.
- Redirects needed: none.
- Sitemap coverage: none.
- HTTP matrix rows: none; the website's public routes are unchanged.

## 10. Polylang / English impact

- Translated post types / taxonomies affected: none.
- PT immutable: **Yes**.
- B1/B2, canonical, hreflang, language switcher, language-scoped cache: none.
- Completeness gate: no language rollout or completeness gate is changed.

## 11. Security impact

- Capabilities checked: none added; no privileged entry point added.
- Nonces added/changed: none.
- Sanitisation / escaping: sanitize source text and validate URL/date/category
  values before passing to the normalizer; no new output surface.
- SQL: no direct SQL; use existing WordPress APIs.
- REST surface change: none; this consumes an existing third-party public API.
- Secrets involved: none. No production URL default or local URL is added.

## 12. Performance impact

- Queries added or removed: no local query changes.
- Caching: use shared per-run response reuse and request budget; no transient.
- Assets or images: none.
- Measurable control: pagination bounded by the validated server-reported page
  count and importer outbound request budget; no detail fetches.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **No** |
| Will a deploy, upload or activation happen? | **No** |
| Who performs it, and how (production has no SSH/WP-CLI)? | No production operation is in scope. |
| What is the verification of the production result? | None; production is not accessed. |

## 14. Test plan

- In-process suite: `wp-content/plugins/conexao-event-importer/tests/test-iomst-importer.php`.
- Acceptance area / matrix rows: none; no site route changes.
- Script contract impact: none.
- Registry drift check: run; `plugins.json` must remain unchanged.
- Pass criteria: focused suite passes with 0 failures when isolated DB setup is
  available; every pagination/geography/identity/link behavior has an assertion.
  If the test DB remains unavailable, mark the suite blocked, not passed.

## 15. Acceptance matrix plan

Not applicable: this does not change request-visible site behavior or a local
WordPress route.

## 16. Rollback plan

Revert only the IOMST source registration, handler behavior, its focused tests,
and related documentation/version edits. The default remains inactive and no
event content is created or changed, so rollback needs no content reversal,
snapshot, or production operation.

## 17. Documentation plan

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/importers/iomst-importer.md` | Correct source behavior and geographic-only eligibility details to match code; explicitly state implementation/testing limitations. | `wp-content-change` and `wp-write-in-process-test` own operating procedures. |
| `docs/plugins/conexao-event-importer.md` | Document IOMST as registered and inactive by default. | `wp-repository` owns implementation/verification workflow. |
| `docs/reports/2026-12-20-iomst-stage-b-implementation.md` | Record actual outcome, evidence, and limitations; no standing rules. | None. |

## 18. Release implications

- Component version: patch bump from `1.10.2` if the versioning standard
  requires it; update the plugin header and version constant together.
- Artifact allowlist: unchanged, derived from `plugins.json`.
- Release: **not in scope**.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| REST pagination metadata is missing or changes during traversal. | Medium | Validate headers and count; mark incomplete and prevent absence reconciliation. |
| An event’s location text is insufficient to prove Republic-only coverage. | High | Skip with explicit reason; never infer or guess. |
| Link labels are not available in the public REST response. | Medium | Leave attendee URL empty; never promote `acf.website` without a qualifying label. |
| Test environment cannot safely run the in-process suite. | High | Do not configure/reset a DB implicitly; run non-mutating checks and report the blocker. |
| Scope expands into county registry, markets CPT, enrichment, or production readiness. | Low | Keep all such work explicitly out of scope. |

## 20. Verification gates

1. `./scripts/run-tests.sh --list` discovers the IOMST suite.
2. Focused importer PHP suite, only if the isolated DB prerequisite is already
   configured; otherwise report blocked.
3. `php -l` for each changed PHP file and `./scripts/lint.sh`.
4. `./scripts/run-tests.sh --scripts`.
5. `php scripts/generate-registry-docs.php --check`,
   `python3 scripts/verify-permanent-gates.py`, and
   `python3 tests/scripts/verify-agent-governance.py`.
6. Review `git diff --check`, status, and complete diff; confirm no event data,
   activation, production access, or county registry modification.

## 21. Completion criteria

- The IOMST source is wired, inactive by default, and uses the shared raw-event
  and normalizer contract.
- Complete enumeration is required; any failed or inconsistent page is
  explicitly incomplete and cannot reconcile absence.
- Republic-only inclusion is affirmative and fail-closed, and no NI county
  support or geographic guessing is introduced.
- Tests cover the requested safeguards and pass, or their environment blocker
  is explicitly reported.
- All relevant verification commands have real recorded outputs; unrun checks
  are reported as limitations, not success.
- Documentation reflects actual implementation; the final diff is limited to
  approved files.
- No production access, activation, real import, or content writes occurred.
