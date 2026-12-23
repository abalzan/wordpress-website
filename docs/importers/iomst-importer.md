# IOMST Importer

## Source contract

- **Source key**: `iomst`
- **Display name**: IOMST — Irish Online Markets & Events
- **Source type**: website
- **Endpoint**: the public `/wp-json/wp/v2/events` Events CPT only; the separate
  Markets CPT is out of scope.
- **Default status**: inactive. Enabling the source requires an explicit local
  operator action.
- **Fetch mode**: sequential REST pagination; no HTML discovery or detail-page
  enrichment.

The handler uses the shared request budget, response reuse, retry/backoff, and
the importer completeness signal. It validates `X-WP-Total` and
`X-WP-TotalPages`, every expected page size, published status, and unique
positive REST IDs. Missing or inconsistent pagination metadata, a malformed
page, repeated/missing IDs, or a failed page makes the enumeration incomplete.
Incomplete enumeration cannot authorize absence-based reconciliation.

## Geographic scope

Only events positively established as being within the Republic of Ireland are
eligible. The handler reuses `Conexao_Data_Model_Counties`, the authoritative
26-county registry; it does not add terms or county support.

- Include all 26 Republic counties.
- Exclude Antrim, Armagh, Down, Fermanagh, Tyrone, and Derry/Londonderry.
  `Derry` and `Londonderry` are aliases for the same excluded Northern Ireland
  county.
- Exclude records classified as `Outside of Ireland`.
- Missing, unknown, or ambiguous county data is logged with the event ID and
  held; a town, postcode, address, or venue is never used to infer a county.
- For multiple locations, every component must explicitly identify an approved
  Republic county (for example, `County Cork` or `Co. Cork`), and each named
  county must agree with the source county field. A town name alone is not
  county evidence. Otherwise the event is held for review. Even when all
  locations are proven Republic locations, a multi-county record is held
  because the shared event model stores only one county per event.
- An explicit Northern Ireland county name or alias in location text is
  excluded even if the source county field claims a Republic county.

Held records are not returned to the content importer. The run log includes a
record-level warning and a summary by hold reason, so operators can review them
without turning an ambiguous listing into an event.

## Data mapping

| IOMST field | Importer field | Rule |
|---|---|---|
| REST `id` | `source_id` | Decimal REST ID string; stable identity is `iomst:{id}`. |
| REST `link` | `url` / `source_url` | HTTPS `iomst.ie` `/events/` permalink only. |
| REST `title.rendered` | `title` | Plain factual title; no body copy. |
| ACF `start_date` | `start_date` | Authoritative `YYYYMMDD`; validate and convert to date-only `Y-m-d` without UTC conversion. |
| ACF `end_date` | `end_date` | Same date contract; invalid or missing end date remains empty. |
| ACF `county` | `county` | Normalize only through the shared 26-county registry. |
| ACF `location` | `location` | Source-supplied text only; no address is inferred and automatic map-URL generation is disabled for this source. |
| ACF `type_of_market` / REST `type_of_events` | `category` | Explicit allowlist only; scheduling labels and unknown labels are not mapped. A mapped category is forwarded only if its term already exists; no term is created. |
| ACF `website`, `how_to_apply_to_trade` | — | Not copied. The source has no labeled attendee-ticket field and the shared event contract has no attendee-ticket property. Trade/vendor/application URLs are never stored as attendee links. |

The source date values are calendar dates interpreted in Europe/Dublin and are
preserved as date-only values. The shared importer applies its date eligibility
filter using the configured WordPress timezone, which must remain
`Europe/Dublin` for this source's agreed boundary behavior.

The importer does not copy descriptions, promotional HTML, photographs, logos,
PDFs, price, organizer copy, or ticket terms. The source canonical URL remains
separate from any external attendee or vendor link.

## Categories

Explicit source labels reviewed for mapping are Agricultural, Car boot,
Christmas, Christmas Festival, Christmas fair, Event, Exhibition, Fair,
Festival, Halloween, Market, and Show. The mapping is intentionally partial.
Monthly, Weekly, Multiple Dates, and related scheduling labels are not event
categories and are not expanded into occurrences. Unknown labels remain
uncategorized and are never used to create taxonomy terms.

## Rights and operating boundary

Only factual metadata and the canonical source URL are considered. No source
content is copied beyond those fields, and this implementation does not claim
that IOMST or event organizers granted republication permission. Rights review
remains a gate before any content transfer or production use.

This source is implemented for local operation and read-only dry runs only.
This change does not activate IOMST, run a live import, write event content,
deploy, or access production.

_Last verified: 2026-12-20 by IOMST Stage B implementation_
