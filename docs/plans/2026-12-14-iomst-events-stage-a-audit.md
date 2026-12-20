# Plan — IOMST events importer Stage A source audit

| | |
|---|---|
| **Task title** | IOMST events importer — Stage A comprehensive source audit |
| **Date** | 2026-12-14 |
| **Author / agent** | Codex |
| **Branch** | current working branch |
| **Repository baseline (starting SHA)** | `74f276d` |
| **Applicable skill(s)** | `wp-repository` |
| **Plan status** | approved for read-only audit |

## 1. Scope

Audit the existing event-importer architecture and the public IOMST events
source at [iomst.ie/events](https://iomst.ie/events/), including its REST API,
taxonomy model, robots/sitemap signals, a live inventory, and 16 representative
detail pages. Produce a source-field mapping, feasibility assessment, evidence,
and the single requested decision.

## 2. Explicit non-goals

- Do not add or register `iomst` in the importer.
- Do not edit `wp-content/`, `plugins.json`, runtime code, tests, or production
  configuration.
- Do not create, update, activate, delete, or reconcile WordPress events.
- Do not access the production WordPress.com admin or use credentials.
- Do not download or republish IOMST photos, descriptions, logos, or other
  promotional material.

## 3. Relevant authoritative documents

- `AGENTS.md`
- `docs/engineering-standard.md`
- `docs/README.md`
- `docs/content-model.md`
- `docs/routing.md`
- `docs/testing.md`
- `docs/importers/mondello-park-importer.md`
- `docs/importers/motorsport-ireland.md`
- `docs/importers/ivvcc-importer.md`
- `wp-content/plugins/conexao-event-importer/`

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-repository` |
| **Its preconditions** | Inspect status and baseline; read the governing standard and docs index; inspect the existing engine before proposing a new source. |
| **Its guardrails that bind this task** | Read-only external audit; no production writes; no runtime change; evidence and report under `docs/`. |
| **Its verification commands** | `git diff --check`, `git status --short`, targeted live HTTP/API audit commands. |
| **Its evidence location** | `docs/evidence/2026-12-14-stage-a-iomst-events-audit/` |

## 4. Current-state findings

The repository already has a reusable source contract, polite HTTP fetch/retry
behaviour, request budgets, completeness/reconciliation guards, date filtering,
normalisation, deduplication, source-scoped export, and admin-controlled source
activation. Existing website sources remain inactive unless explicitly enabled.
The baseline is clean at `74f276d`.

The likely implementation shape is a new source handler using the shared base,
not a second importer engine. No implementation is part of this Stage A plan.

## 5. Proposed approach

If Stage B is approved, enumerate the public WordPress REST `events` CPT in
bounded pages, verify the declared total and page count, filter locally using
the source `acf.start_date`/`acf.end_date` values in Europe/Dublin, then detail-
enrich only eligible records when a field is absent from REST. Use the source
REST post `id` as the portable source identity (`iomst:{id}`), preserve the
canonical IOMST URL as the source URL, and use only explicit source-supplied
values.

Rejected options for implementation:

- HTML pagination as the primary enumerator: the current page advertises an
  AJAX/numeric paginator but `/events/page/2/` currently returns no cards,
  despite cached public views advertising six pages.
- County × type × month crawling: overlapping filter combinations make a
  complete walk harder to prove and amplify requests.
- `/markets` as an implicit second source: it is a separate CPT with 418
  records and would expand scope beyond the requested `/events/` source.
- Member-area access or login automation: it is outside public, unauthenticated
  source scope and would introduce credentials and additional rights questions.
- Automatic category guessing: source taxonomy labels require an explicit
  reviewed mapping to the site’s event categories.

## 5a. Geographic scope correction — Republic of Ireland only

Stage B implementation and testing must include only the 26 counties in
`Conexao_Counties::COUNTIES`. It must exclude Antrim, Armagh, Down, Fermanagh,
Tyrone, Derry and Londonderry. Derry and Londonderry are aliases for the same
excluded Northern Ireland county and must never be normalized into the
repository county registry.

The IOMST handler must reuse `Conexao_Counties::normalize()` as the sole county
normalizer. It must not infer a county from a town, postcode, venue, address,
Eircode or incomplete location text. Missing, empty and ambiguous county values
must be reported and skipped. Records classified as Outside of Ireland must be
skipped. Mixed or multi-location records are included only when every location
can be established as within the Republic; a mixed Republic/Northern Ireland
record is held for review.

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `docs/plans/2026-12-14-iomst-events-stage-a-audit.md` | Add | Audit plan and non-goals. |
| `docs/reports/2026-12-14-iomst-events-stage-a-audit.md` | Add | Narrative audit and decision. |
| `docs/evidence/2026-12-14-stage-a-iomst-events-audit/*` | Add | Reproducible live-source counts, transport observations, and detail sample. |

## 7. Files explicitly expected NOT to change

All `wp-content/`, `plugins.json`, `compose.yaml`, `.github/`, scripts, tests,
production settings, secrets, and the Flutter/mobile repository remain
untouched.

## 8. Content / data impact

- Records created / updated / deleted: none.
- Portable identifier strategy for future implementation: source REST `id`,
  stored as a string and scoped by source `iomst`; never a local WordPress ID.
- Does this write content? No. The six-step content-write contract is not
  invoked.
- PT content changed? No.

## 9. Route / HTTP impact

No repository route, redirect, sitemap, or acceptance-matrix row changes. The
audit reads public IOMST HTTP endpoints only.

## 10. Polylang / English impact

None. No event records or translations are written.

## 11. Security impact

No application endpoint, capability, nonce, SQL, secret, or REST surface is
changed. External requests are read-only and unauthenticated.

## 12. Performance impact

No runtime query, cache, asset, or image impact. The proposed future source
should use the shared request budget/retry layer, one bounded REST walk, and
1–2 seconds between detail requests rather than fetching every historical detail
page on every run.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **no** |
| Will a deploy, upload or activation happen? | **no** |
| Who performs it, and how? | nobody in Stage A |
| What is the verification of the production result? | not applicable; production is not accessed |

## 14. Test plan

No production writes or source activation are included. Stage B verification
must cover all 26 Republic counties, every Northern Ireland exclusion alias,
Outside of Ireland records, missing and ambiguous county values, mixed and
multi-location records, and the rule that town/postcode/address text does not
infer a county. Verification is the live source audit, evidence capture,
`git diff --check`, targeted in-process tests, and a final scope review.

## 15. Acceptance matrix plan

No repository acceptance rows are added. The audit evidence must show successful
HTTP/API access, a 15+ detail-page sample, date agreement, inventory counts,
identity observations, taxonomy/location observations, and the rights/rate-limit
constraints.

## 16. Rollback plan

Delete or revert only the three documentation/evidence additions. No content,
database, production, or artifact rollback is needed because none is touched.

## 17. Documentation plan

Add the Stage A plan, report, and evidence. No owner document is changed because
this is an audit of a not-yet-adopted source; Stage B would update the importer
documentation and source registry only after implementation is approved.

## 18. Release implications

No version bump, build, release ZIP, deployment, or registry change is in scope.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| The public HTML listing is partial or changes shape | high | Use REST enumeration, verify totals, and fail incomplete rather than reconcile. |
| IOMST changes ACF names or taxonomy IDs | medium | Verify field presence and vocabulary on every run; keep a reviewed mapping. |
| Northern Ireland counties do not fit the repository’s approved county model | high | Exclude them explicitly; never add them to the county registry or coerce them into a Republic county. |
| A trade application link is mistaken for attendee registration | high | Parse labels and keep trade/application links separate from attendee links. |
| Rights restrictions are ignored | medium | Import factual metadata and canonical links only pending operator/rights review. |
| Scope expands into importer refactoring during Stage A | medium | Keep all `wp-content/` and runtime files unchanged. |

## 20. Verification gates

1. Live inventory: 2,199 unique REST event records across 22 pages; 121
   current/future-or-active records as of 2026-12-14 Europe/Dublin.
2. Detail sample: 16/16 HTTP 200 pages and 16/16 exact API-to-visible-date
   matches.
3. Repository scope: no `wp-content/` diff and `git diff --check` passes.

## 21. Completion criteria

The audit report, evidence, limitations, and exactly one requested decision are
present; no runtime or production state changes; the final diff is reviewed and
the evidence contains the real counts used by the report.

