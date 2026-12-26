# IOMST transport, discovery, taxonomy, and rights observations

## Transport and discovery

- `GET https://iomst.ie/events/` returned HTTP 200 HTML. It is server-rendered
  WordPress/Elementor markup with a Beautiful Taxonomy Filters form and an
  AJAX/numeric-pagination configuration.
- The live snapshot contained 7 event cards. `GET /events/page/2/` returned
  HTTP 200 but no event cards and the same canonical listing URL. A cached public
  view observed during the audit advertised pages 1–6, so HTML pagination is not
  a completeness proof.
- `GET https://iomst.ie/wp-json/` returned HTTP 200 and exposed the WordPress
  REST API. `/wp-json/wp/v2/types` exposed `events` with REST base `events` and
  a separate `markets` CPT.
- `GET /wp-json/wp/v2/events?per_page=100` returned `X-WP-Total: 2199` and
  `X-WP-TotalPages: 22`. All 22 pages were fetched with a bounded page loop and
  0.5–0.7 seconds between list requests. The resulting 2,199 IDs and slugs were
  unique and every record had status `publish`.
- The source REST records contain structured ACF fields, but no dedicated
  attendee-ticket, registration, price, time, recurrence, cancellation, or
  accessibility field was observed. `website` is the strongest structured
  candidate for an external event site; page content can contain additional
  links and must be label-classified.
- `/wp-json/wp/v2/markets` is a separate 418-record CPT and was not included.

## Taxonomy and location vocabulary

The public form exposes 33 `locations` terms (displayed as counties), 17
`type_of_events` terms, and 12 month terms. The event taxonomy includes
Agricultural, Car boot, Christmas, Event, Exhibition, Fair, Festival, Halloween,
Market, Monthly, four monthly-week variants, Multiple Dates, Show, and Weekly.

The source county vocabulary includes Republic of Ireland counties plus Antrim,
Armagh, Derry, Down, Fermanagh, Londonderry, and Tyrone. It also exposes
“Outside of Ireland” in the public source’s broader location vocabulary in some
contexts. The repository location normalizer currently approves Republic of
Ireland counties only; Northern Ireland coverage therefore needs an explicit
domain decision and must not be silently coerced.

Location values range from a town only, through venue/address/Eircode, to
multiple venues. Some are HTML fragments with a Google Maps anchor; one sampled
record had a malformed `href` containing location text. Preserve only
source-supplied address/map data and fail or leave fields empty when parsing is
ambiguous.

## Date, identity, and lifecycle observations

- REST ACF dates are `YYYYMMDD`; the detail pages visibly repeat the dates as
  `DD/MM/YYYY`. All 16 sampled pages matched both start and end dates exactly.
- No event JSON-LD `Event` object was found in the 16 sampled pages; the page
  JSON-LD was site/navigation metadata. REST ACF plus labelled visible fields are
  the date authority, not publication/modified timestamps.
- The strongest source identity is the REST post `id`, scoped as `iomst:{id}`.
  Slugs and canonical URLs are useful secondary identity/reference fields.
  Repeated titles occur across distinct records and dates, including recurring
  market/fair series; title-only deduplication would be unsafe.
- Filter candidates locally with `(end_date or start_date) >= 2026-12-14` in
  Europe/Dublin. The audit found 121 current/future-or-active records. The
  existing shared importer date filter can apply its date-only end-of-day rule.
- Four published records had no start date. They must be rejected/observed as
  invalid, never treated as future. A failed or partial REST walk must not allow
  source-missing reconciliation.

## Terms and republishing boundary

The events page says listings are supplied for independent organisers, that IOMST
does not receive payment for them, and that IOMST takes no responsibility for
the events. It directs visitors to organisers’ contact details.

The [Terms of Use](https://iomst.ie/terms-conditions/) state that IOMST and/or
its licensors own the site material and reserve intellectual-property rights.
They permit personal viewing/printing subject to restrictions and prohibit
republishing, selling/renting/sub-licensing, reproducing/copying, and
redistributing content unless specifically made for redistribution. The audit
therefore recommends a factual-metadata/reference-link import only: title,
dates, source-supplied location, reviewed category, and canonical/source links.
Do not copy descriptions, photographs, logos, PDFs, or promotional text without
an explicit rights decision. The site’s disclaimer is not permission to mirror
third-party event material.

## Rate-limit and operator observations

- `robots.txt` returned HTTP 200 and disallowed administrative/private paths,
  but did not specify a crawl delay. It identifies the public sitemap URLs.
- `sitemap_index.xml` exposes an `events-sitemap.xml` family and a separate
  `markets-sitemap.xml`; this corroborates separate content types but is not the
  preferred structured enumerator.
- Observed headers identify nginx/PHP-style hosting and proxy-cache metadata;
  no specific hosting provider or rate limit was inferred. The future handler
  should use 1–2 seconds between detail requests, shared retry/budget logic,
  bounded page counts, and detail enrichment only for eligible records or
  missing fields. A full 2,199-detail crawl every run is not justified.

