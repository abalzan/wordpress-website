# IOMST Importer Documentation

## Source Overview

- **Source Key**: `iomst`
- **Display Name**: `IOMST — Irish Online Markets & Events`
- **Type**: website
- **Discovery URL**: `https://iomst.ie/wp-json/wp/v2/events`
- **Status**: inactive by default

## Geographic Scope

### Republic of Ireland (26 counties)

The IOMST source includes all eligible public events across the Republic of Ireland:

- Carlow, Cavan, Clare, Cork, Donegal, Dublin
- Galway, Kerry, Kildare, Kilkenny, Laois, Leitrim
- Limerick, Longford, Louth, Mayo, Meath, Monaghan
- Offaly, Roscommon, Sligo, Tipperary, Waterford, Westmeath
- Wexford, Wicklow

### Northern Ireland (excluded)

All six Northern Ireland counties are explicitly excluded:
- Antrim, Armagh, Down, Fermanagh, Tyrone, Derry/Londonderry

### Alias Handling
- `Derry` and `Londonderry` are treated as aliases for the same Northern Ireland county
- Both are excluded, not mapped to Republic counties

### Exclusion Rules
- Records classified as `Outside of Ireland` are skipped
- Records with missing or ambiguous geographical scope are reported and held
- Events with genuinely ambiguous geography are not guessed or inferred

## REST Discovery and Pagination

- **Endpoint**: `https://iomst.ie/wp-json/wp/v2/events?per_page=100`
- **Pagination**: Sequential page fetching using `X-WP-Total` and `X-WP-TotalPages` headers
- **Page Validation**: Every expected page must be received; record count must reconcile with total
- **Unique IDs**: Duplicate REST IDs are collapsed; canonical slugs are verified
- **Published Status**: Only records with `publish` status are considered
- **Pagination Boundary**: HTML pagination (`/events/page/2/`) is not used as the primary mechanism
- **Rate Limiting**: Approximately 0.5–1 second between page requests
- **Incomplete Enumeration**: A partial REST walk must never hide previously imported events

## 32-County Canonicalization

- The source uses the canonical list of 26 Republic of Ireland county slugs
- County values are normalized and validated against the approved ROI list
- Northern Ireland county names (Antrim, Armagh, Down, Fermanagh, Tyrone, Derry, Londonderry) are excluded
- The `normalize_county_slug()` method handles source county name variations
- Derry/Londonderry aliases are explicitly excluded, not mapped to ROI counties

## Date Authority

- **Authoritative Fields**: `acf.start_date` and `acf.end_date` in `YYYYMMDD` format
- **Timezone**: Europe/Dublin for determining current date eligibility
- **Date Handling**: Europe/Dublin timezone used at execution time
- **Missing Start Date**: Events with missing or invalid start dates are skipped
- **Missing End Date**: End date preserved as missing; single-day event semantics used
- **TBA/TBC**: Invalid unless an authoritative date subsequently exists in structured source
- **No UTC Conversion**: Dates are never converted to UTC
- **Europe/Dublin Boundary**: Current date determined at Europe/Dublin timezone at execution time

## Location Handling

- **Source Location Fields**: `acf.location` (may contain venue, town, street address, Eircode, Google Maps anchor, multiple venues)
- **HTML Parsing**: Safe HTML parsing and text extraction; HTML entities handled
- **Map Links**: Explicit Google Maps URLs are preserved; not generated from incomplete addresses
- **Multiple Venues**: Meaningful source text preserved without falsely choosing one venue
- **Malformed Map Links**: Malformed or ambiguous map links are omitted and logged
- **No Address Generation**: Address fields are not generated from incomplete data
- **No County Inference**: County is not inferred from town or Eircode unless verified by normalizer

## Category Mapping

- **Source Labels**: `type_of_events[]` and `acf.type_of_market` (17 observed event types)
- **Mapping Rules**:
  1. Map only known source labels to existing `conexao_category` terms
  2. Map only to existing appropriate categories
  3. Do not automatically create taxonomy terms
  4. Do not guess an unknown label
  5. Log unknown categories clearly
  6. Do not discard valid event solely because category is unmapped (model permits empty category)
- **Monthly/Weekly Labels**: These describe scheduling type, not event category
- Do not map recurrence labels blindly into event categories
- Do not expand them into recurring occurrences
- Each REST record remains one event identity

## Attendee vs Trade Link Rules

- **`acf.website`**: NOT automatically an attendee-registration URL
- **Vendor/Trade Links**: Must NEVER be stored as attendee registration/ticket metadata
  - `Apply to Trade`, `Become a Trader`, `Exhibitor Portal`, `vendor application forms`
  are never stored as attendee registration
- **Attendee Links**: Only populated when link explicitly represents attendee-facing booking/registration
- **No Attendee Link**: Left empty when no attendee link available
- **Canonical URL**: Preserved independently as `_event_url`

## Source Identity

- **`_event_source`**: `iomst`
- **`_event_source_id`**: IOMST REST post ID as string
- **Composite Identity**: `iomst:{REST_ID}`
- **Identity Preservation**: Exact source REST ID, source slug, canonical REST `link`, source URL
- **ID Usage**: IOMST source identifier, NOT local WordPress post ID
- **Idempotency**: Rerunning import resolves existing source identity rather than creating new post

## Content and Copyright Boundary

### Factual Fields (potentially importable)
- Event title, start date, end date
- Source-supplied county, venue/location, address/Eircode
- Explicitly mapped category
- Canonical IOMST URL
- Attendee URL, only where clearly identified

### Do NOT Import
- Promotional descriptions, full HTML content
- Photographs, logos, PDFs, promotional graphics
- Ticket terms, third-party marketing copy
- Featured images (do not download)
- Claim IOMST permission has been obtained

### Rights Review Gate
- Subject to operator rights review before local real import or production transfer
- If source terms create unresolved uncertainty, flag as Stage C rights-review gate

## Rate Limiting
- REST pagination in bounded sequential requests
- Approximately 0.5–1 second between page requests
- 1–2 seconds between detail requests (if detail enrichment used)
- Shared retry/backoff mechanism
- Shared request budget
- Detail enrichment only for eligible candidates (filtered by valid date and geography first)
- Reasonable detail-page cap set; incomplete enumeration surfaced accurately

## Error Handling
- One malformed detail page must not abort remaining records
- Failed REST page marks entire enumeration incomplete
- Failed enumeration never hides previously imported events
- Malformed detail page HTML handled safely
- Source HTTP errors and transient DNS/TLS errors handled with retry/backoff

## Incomplete Enumeration Safeguards
- Partial REST walk must never hide previously imported events
- Enumeration incomplete status reported accurately
- No absence-based missing-event reconciliation
- Failed REST page marks entire enumeration incomplete

## Deduplication
- IOMST REST post ID used as primary source identity
- Store `_event_source = iomst` and `_event_source_id = {REST ID}`
- Composite: `iomst:{REST_ID}`
- Rerunning import resolves existing source identity
- Different REST IDs remain separate events
- Recurring market/fair records with distinct source IDs remain separate

## Update Strategy
- Source remains inactive by default
- Operator activates source in wp-admin when ready for import
- Dry-run mode prints create/update/skip decisions
- No production writes or activation persisted

## Local-Only Operating Procedure
- Source registered and tested in local development environment
- Live dry-run performed against production REST API (no writes)
- Results reported with per-event table (PASS/SKIP/AMBIGUOUS)
- Idempotency verified by running dry-run twice
- Source deactivated after dry-run; configuration restored

## Source Activation Procedure
- Source registered with `status = inactive`
- Operator activates via wp-admin when ready
- Live dry-run performed before any production transfer
- Rights review gate before production deployment
- Manual production transfer decided by operator

## Known Limitations
- Northern Ireland counties explicitly excluded (26 ROI counties only)
- No detail-page enrichment during enumeration (REST fields only)
- Category mapping limited to known source labels
- Link classification based on label text, not destination verification
- Content copyright boundary requires operator rights review
- Detailed description, image, and PDF import not performed
- Rights review required before production deployment

