# Report — IOMST events importer Stage A source audit

| | |
|---|---|
| **Stage / task name** | IOMST events importer — Stage A comprehensive source audit |
| **Date** | 2026-12-14 |
| **Author / agent** | Codex |
| **Branch** | current working branch |
| **Start SHA** | `74f276d` |
| **Final SHA** | `74f276d` at audit time |
| **Working tree at finish** | dirty only with the documentation/evidence additions listed below |
| **Skills followed** | `wp-repository` |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md`, `docs/README.md`, `docs/content-model.md`, `docs/routing.md`, `docs/testing.md`, importer documentation and source code |

## 1. Scope completed

This read-only audit inspected the existing `conexao-event-importer`, the public
IOMST events page and REST API, robots and sitemap signals, 2,199 public REST
records, taxonomy vocabulary, 16 real detail pages, and IOMST’s Terms of Use.
It produced the field/lifecycle/identity/rate-limit/rights assessment and the
requested single implementation decision.

The live snapshot is dated 2026-12-14 Europe/Dublin. No production WordPress
admin or content write was attempted.

## 2. Scope NOT completed

No importer, source registration, category mapping, runtime code, test, source
activation, event creation/update, image download, or production operation was
performed. Those are Stage B or later and require a separate approved plan.

## 2a. Source field mapping and implementation assessment

The existing importer does not currently register `iomst`. Its shared source
base, request pacing/retry/budget layer, normalizer, date filter, deduplicator,
upsert path, and complete-enumeration reconciliation guard are reusable. The
closest discovery pattern is the REST-plus-detail shape used by the Mondello
source; the closest paginated/detail HTML pattern is Heritage Week. A new
IOMST handler would need to reuse those seams rather than introduce another
engine.

| IOMST source field | Observed shape | Future importer destination / policy |
|---|---|---|
| REST `id` | Unique across 2,199 records | `_event_source_id` as source-scoped `iomst:{id}`; portable source identity. |
| `title.rendered` / detail H1 | Present | Event title, subject to normalizer sanitisation. |
| REST `link` / HTML canonical | Canonical detail URL; modern records use `/events/`, older records can use `/event/` | `_event_url` and `_event_source_url`; do not replace with an external organiser URL. |
| `acf.start_date`, `acf.end_date` | `YYYYMMDD`; no time field | `_event_date` and `_event_end_date`; interpret as Europe/Dublin date-only values. |
| `acf.location:` and `acf.county` | Plain text or HTML containing venue, address, Eircode, multiple venues, and sometimes a map anchor | Shared location/address normalizer; source-supplied values only. Preserve a supplied map URL; do not generate or guess an address. |
| `type_of_events[]` plus `acf.type_of_market` | Taxonomy IDs plus inconsistent display labels such as `Christmas Festival`, `Christmas fair`, `Event`, and `Market` | Reviewed explicit map to existing event categories; unknown labels are reported/held, never guessed or auto-created. |
| `acf.website` | 913/2,199 non-empty; typically organiser/event website | Candidate external attendee-information URL only when the page label supports it; it is not automatically registration. |
| Detail-page labelled links | Sample included public tickets, organiser announcements, exhibitor portals, and trade forms | Parse labels. Store attendee ticket/registration only for explicit attendee intent; keep vendor/trade forms separate and never use them as attendee registration. |
| `content.rendered` / page copy | Rich promotional descriptions and third-party material | Do not import in Stage B without an explicit rights decision. |
| `featured_media` | WordPress media reference | Do not download or mirror images in this stage; future use requires rights and media policy approval. |
| organiser, price, time, recurrence, cancellation, accessibility | No dedicated structured field observed | Leave empty unless a clearly labelled, reviewed source field is added; do not infer from marketing copy. |

The current importer has no dedicated raw ticket URL field in its normalizer or
write path, although the data model has `_event_registration` and `_event_cta`.
That is an implementation decision to resolve before Stage B, not permission to
put every external or trade URL into `_event_url`.

The repository’s approved county normalizer covers the Republic of Ireland, but
the IOMST vocabulary and sample include Northern Ireland counties and locations.
An implementation must either define supported coverage explicitly or preserve
those records as held/rejected; it must not map Antrim, Down, or similar values
to a Republic county.

## 3. Files added / modified / deleted

| Path | Change | Note |
|---|---|---|
| `docs/plans/2026-12-14-iomst-events-stage-a-audit.md` | added | Read-only plan. |
| `docs/reports/2026-12-14-iomst-events-stage-a-audit.md` | added | This audit report. |
| `docs/evidence/2026-12-14-stage-a-iomst-events-audit/README.md` | added | Evidence index. |
| `docs/evidence/2026-12-14-stage-a-iomst-events-audit/discovery-summary.json` | added | Inventory/count evidence. |
| `docs/evidence/2026-12-14-stage-a-iomst-events-audit/detail-sample.csv` | added | 16-page detail sample. |
| `docs/evidence/2026-12-14-stage-a-iomst-events-audit/transport-and-rights.md` | added | Transport, taxonomy, rights, and rate observations. |

**6 added, 0 modified, 0 deleted.** No `wp-content/` file changed.

## 4. Runtime impact

None. The diff contains only plan, report, and evidence documentation. No
WordPress behaviour, source list, route, post type, taxonomy, importer, or
production data changed.

## 4a. Scope integrity

| Check | Result |
|---|---|
| No production write, deploy, upload or activation | passed; no such command was run |
| No production content, Polylang or database change | passed; no WordPress runtime was accessed |
| No application behaviour change (`wp-content/` diff is empty) | passed; verified by final status/diff review |
| No Flutter/mobile repository accessed | passed |
| No `.env` or secret change | passed |

## 5. Content / data impact

None. The 2,199-record inventory was read from IOMST’s public REST API only; no
Conexão event records were created, updated, deleted, or reconciled.

## 6. Polylang impact

None. PT content is unchanged, no EN records were created, and no completeness
gate applies.

## 7. Route / HTTP impact

No repository route, redirect, canonical, hreflang, sitemap, or acceptance row
changed. The external source observations were:

- `https://iomst.ie/events/`: HTTP 200, 7 cards in the live snapshot.
- `https://iomst.ie/events/page/2/`: HTTP 200 but no cards in the live snapshot.
- `https://iomst.ie/wp-json/wp/v2/events?per_page=100`: HTTP 200,
  `X-WP-Total: 2199`, `X-WP-TotalPages: 22`.
- 16/16 selected detail URLs: HTTP 200.

## 8. Production actions

| Action | Performed? | Detail |
|---|---|---|
| Production write | **no** | Not authorised or attempted. |
| Deploy / upload | **no** | Not in scope. |
| Plugin activation | **no** | Not in scope. |
| Content or DB mutation | **no** | Not in scope. |

Production is WordPress.com with no SSH, WP-CLI, filesystem, or database access;
this audit does not claim production readiness.

## 9. Verification commands and results

| Command / activity | Exit | Result |
|---|---:|---|
| `git status --short` and `git log -1` | 0 | Clean baseline confirmed before work; baseline `74f276d`. |
| Public REST inventory, 22 pages at `per_page=100` | 0 | 2,199 records; 2,199 unique IDs; 2,199 unique slugs; 22/22 pages fetched. |
| Inventory field/count audit | 0 | All counts recorded in `discovery-summary.json`; 4 records missing start date. |
| Current/future date filter in Europe/Dublin | 0 | 121 records; start-date range 2026-11-04 through 2027-11-14. |
| 16 representative detail-page fetches | 0 | 16/16 HTTP 200. |
| API/detail date comparison | 0 | 16/16 exact start and end-date matches. |
| robots, sitemap, REST type/taxonomy and Terms fetches | 0 | Read-only HTTP observations recorded. |
| `git diff --check` | 0 | No whitespace errors in the documentation diff. |

### Numeric test results

In-process PHP: **0 suites run, 0 passed, 0 failed**; **0 assertions run**.
No production code changed, so the PHP runtime suite was not applicable.

### HTTP acceptance

Repository HTTP acceptance: **0 suites, 0 rows, 0 assertions**. This was an
external source audit, not a repository route change. The source probe results
are recorded above and in the evidence files.

### Static analysis

PHPCS/PHPStan/PHP syntax: **not run**; no PHP files changed and CI remains the
authoritative code gate.

### Script-contract results

`./scripts/run-tests.sh --scripts`: **not run**; no script or runtime contract
changed.

### Release / build results

Not in scope: no build, release artifact, deployment, or registry change.

## 10. Failure proofs / negative tests

No repository gate failure-proof suite was added because this stage adds no
executable gate. The audit did observe a meaningful negative source condition:
`/events/page/2/` returned HTTP 200 with no cards while the page’s cached/public
pagination presentation advertised additional pages. This is evidence against
using HTML pagination as the completeness authority.

## 11. Regression comparison

| | Before | After |
|---|---|---|
| In-process suites | unchanged | not run; no code change |
| Script-contract | unchanged | not run; no script change |
| Acceptance assertions | unchanged | not run; no route change |
| `wp-content/` diff | empty | empty |

The failing-list diff is empty because no executable suite was run and no
production code was changed.

## 12. Known pre-existing failures

None diagnosed for this documentation-only audit. The inconsistent external
HTML pagination is an IOMST source observation, not a repository failure.

## 13. Limitations

- The audit used public unauthenticated IOMST pages and API only. It did not
  access the Members Area, so it cannot establish whether the member listing is
  broader than the public REST CPT.
- Detail parsing was sampled at 16 pages, not all 2,199 records. The sample is
  sufficient to prove date agreement and field-shape variation, not every
  template variant.
- No formal permission or licence grant was obtained from IOMST or individual
  event organisers. The Terms of Use are therefore treated as a binding risk
  boundary for future implementation, not as permission to reproduce material.
- Northern Ireland county handling needs an explicit product/data-model decision.
- A future implementation must test the source’s changing ACF/taxonomy shape
  and must not assume current term IDs are permanent without verification.

## 14. Evidence paths

- `docs/evidence/2026-12-14-stage-a-iomst-events-audit/discovery-summary.json` —
  2,199-record inventory, 121 eligible records, field counts, missing dates,
  taxonomy counts, and separate-markets scope.
- `docs/evidence/2026-12-14-stage-a-iomst-events-audit/detail-sample.csv` —
  16 live detail pages with exact date matches and representative link/location
  variants.
- `docs/evidence/2026-12-14-stage-a-iomst-events-audit/transport-and-rights.md` —
  REST/HTML discovery findings, taxonomy/location boundaries, rights, and rate
  guidance.

## 15. Documentation updated

This Stage A plan/report/evidence set is the complete documentation change. No
existing owner document was changed because no source was adopted or implemented.

## 16. Rollback / recovery

Revert or remove the six documentation/evidence additions. No event, database,
production, media, or release rollback is necessary because none occurred.

## 17. Final status

**PASS WITH LIMITATION** — the requested read-only audit and evidence are
complete, while production/member-area rights and all-record detail coverage
remain intentionally outside Stage A.

## Decision

IMPLEMENTATION RECOMMENDED
