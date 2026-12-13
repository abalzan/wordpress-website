# Conexão BR Irlanda Theme

- **Path**: `wp-content/themes/conexao-br-irlanda/`
- **Version**: 1.0.1
- **Status**: Active (only theme in repository)
- **Parent theme**: None (standalone custom theme)

## Purpose

Modern community portal theme for Conexão BR Irlanda. Features a green/orange palette, responsive layout, full Gutenberg support, built-in SEO, and shared template components.

## Template Files

| File | Route | Description |
|------|-------|-------------|
| `front-page.php` | `/` | Homepage with full-bleed hero image, quick access cards, sections |
| `archive.php` | CPT archives | Shared archive for all 6 CPTs |
| `single-leisure.php` | `/lazer/{slug}/` | Dedicated leisure/tourism detail template. Phase 3A internal navigation: the header category chips link to the Lazer category filter (`/lazer/?categoria=slug` via `conexao_leisure_category_filter_url()`), the county in the location line links to the location filter (`/lazer/?county=slug` via `conexao_leisure_county_filter_url()`; towns have no filter and stay as display text), and the "Outros lugares relacionados" section is an internal-only hub: `conexao_leisure_related_internal_destinations()` (`inc/leisure.php`) returns up to 3 same-county eligible internal destinations, supplemented by same-category when short, excluding the current post and every record with an external destination (classified via the canonical `conexao_leisure_external_url()` in `inc/seo/redirects.php` — externally redirected records are never recommended). Each related card shows clickable category + county. When no eligible results exist the whole section is hidden. Phase 3B: the "Localização" block is fully conditional — it never renders as an empty section (town/county, verified address and links appear only when present; the heading is "Localização e Contato" only when address/website data exists, otherwise "Localização") — and the map link resolves through `conexao_leisure_map_url()` (`inc/leisure.php`): existing `_leisure_map_url`/verified address first, otherwise a deterministic Google Maps search URL derived at render time from title+town+county (official `?api=1&query=` scheme — no API key, no geocoding, no remote requests, no embed; descriptive `aria-label` "Ver localização de {nome} no mapa"). Authoritative display links ("Site oficial" / "Ver no Discover Ireland" / "Mais informações") render via `conexao_leisure_authoritative_links()` (`inc/leisure.php`) only on internal pages — the helper is gated on the canonical `conexao_leisure_external_url()` classification, so adding a display link never triggers the external redirect (the `_leisure_internal_page` meta flag, registered in conexao-data-model and edited via conexao-admin-ux, is the only redirect/display decoupling signal). The stale practical-notes message is truthful: it links to the official site / Discover Ireland / verification source only when a real link exists, otherwise it shows a neutral "Informações podem estar desatualizadas..." note Phase 3C: a "Próximos eventos" section (`.leisure-single-events`) renders ONLY on internal pages, built from the existing cached upcoming-event list (`Conexao_Event_Query::upcoming_events()` via `conexao_event_upcoming_ids()`) intersected by the destination's `conexao_county` term via `conexao_leisure_related_events()` (`inc/leisure.php`) — no second event-query system and no per-page transient; the runtime occurrence ordering is preserved; up to 3 cards reuse the EXISTING event-card component (same date / Hoje / Amanhã / recurrence labels and accessibility); the section renders nothing (never an empty "Nenhum evento encontrado") when the county has no upcoming events. Practical-attribute resolution is shared with the archive card via `conexao_leisure_attributes()` (`inc/leisure.php`), which normalizes the mutually exclusive environment attributes through `conexao_leisure_normalize_environment_attributes()` — when `Interior + exterior` is assigned, `Interior`/`Exterior` never render alongside it (card and single page cannot disagree). The hero image is served responsively via `conexao_leisure_hero_image()` (`inc/leisure.php`) using the WordPress responsive-image infrastructure — a WP-generated `srcset` (768/1024/1536/2048px proportional rungs) with explicit `sizes`, still eager with `fetchpriority="high"` because it is the LCP image, and kept in a constant 2:1 box via `object-fit: cover`. Internal leisure singles emit `TouristAttraction` JSON-LD (inc/seo/schema.php) containing only actually-stored name/description/image/place — never opening hours, price, ratings, reviews, accessibility or geo coordinates — gated so externally-redirected pages never receive it |
| `single-sponsor.php` | `/apoiadores/{slug}/` | Dedicated Parceiro detail template: back link, portrait image (left column) beside name/description/“Entre em contato” buttons (right column) on desktop; single-column stack below 769px |
| `single.php` | `/{cpt}/{slug}/` | Single post for all other CPTs |
| `page.php` | `/{slug}/` | Static pages |
| `page-empregos.php` | `/empregos/` | Jobs Landing page — portrait image + editable body + optional "Mais informações" CTA |
| `page-landing.php` | specific pages | Landing page template |
| `home.php` | `/blog/` | Blog archive |
| `search.php` | `/search/` | Search results |
| `404.php` | 404 | 404 page |
| `header.php` | All | Site header, nav, mobile menu. The header hosts the "Anuncie Aqui" CTA in three responsive forms — full-text `.header-cta` (>1024px), compact `.header-cta-compact` in the mobile/tablet top bar (≤1024px; labelled ≥480px, 48px icon pill below), and the full-text drawer instance `.mobile-menu-cta` — all pointing to `/anuncie/`. In dark mode all three keep a white label + upload icon on the unchanged orange accent (the shared accent-CTA rule in `dark-mode.css` pins them). |
| `footer.php` | All | Site footer. Also renders the site's **only** theme control (`.footer-theme` inside `.footer-brand`): a `Sistema` / `Claro` / `Escuro` state word, the `.theme-toggle` moon/sun button (manual light/dark) and the `Usar tema do sistema` reset (`data-theme-reset`). The state word is switched by CSS from `data-theme-preference`, which the pre-paint snippet in `header.php` writes. |
| `sidebar.php` | All | Sidebar widget area |
| `comments.php` | Posts | Comments template |
| `searchform.php` | Search | Search form template |

## Template Parts (`template-parts/`)

| File | Used On |
|------|---------|
| `archive-header.php` | All CPT archives |
| `event-card.php` | Events archive grid — card banner carries the date badge (`12 / SET / SÁB`, Portuguese JAN–DEZ weekdays; multi-day via `_event_end_date` as `12-15` or `até 4 OUT`; subtle `Hoje`/`Amanhã` chip only for same/next-day events). Recurring events (Step 4): the badge adds a concise recurrence label (`Toda quarta-feira`, or the suffix-less multi-day form `Toda segunda e quarta`) and, when the series has an end date, a small uppercase `até D MMM` range line — badge is capped at `calc(100% - 32px)` so long labels wrap, never overflow. The `Hoje` chip for recurring events is decided by `Conexao_Event_Recurrence::occurs_on_date()` (one-time events keep the raw date comparison, so their output is unchanged). The visual badge is `aria-hidden`; the card body holds a sr-only `<time>` with the full date sentence (now suffixed `— <recurrence label>` for recurring events). Time (unchanged `_event_time`) is the first detail row; no duplicated inline date |
| `event-filters.php` | Events archive filter widget (event-only, Lazer/Empregos widget standard, AND-combined dimensions: `?county=` counties + `?cidade=` towns + `?categoria=` categories used by published events). Desktop: hyperlink dropdowns (disclosure pattern: a trigger button with `aria-expanded` + `aria-controls` over a named group of plain hyperlinks; options keep their native link role and the active one is marked `aria-current="true"` — never `role="option"` — active dot + selected value on the trigger, client-side search for long option lists), active-filter chips (real hyperlinks that remove one filter), "Limpar filtros" and a `role="status"` result-count line. Mobile: full-width "Filtrar" button (active-count badge) opening the same modal bottom-sheet pattern as Lazer (radio fieldsets, search for long lists, focus trap, Escape/backdrop close, focus return; a radio change applies immediately by navigating to the clean filtered URL). County → City cascade: town options are scoped to the selected county via `conexao_get_event_towns()`; switching county clears a town from another county so combinations can never be invalid. Every option is a real hyperlink built through the shared `conexao_event_filter_url()` helper (changing one dimension never drops the others, page cursor resets, URLs stay shareable/refresh-safe). Filtered zero results render the shared `.event-filters-empty` state with a "Limpar filtros" reset (see `template-parts/content-none.php`). Styling: `.event-filters-*` in `main.css` + `dark-mode.css` (39c) |
| `course-filters.php` | Cursos archive filter bar (course-only: `?categoria=` provider categories from `_provider_category` meta; renders nothing when no categories exist). STAGE 9: each option renders `$cat['label']` — the **canonical** `name`/`slug` pair (the stored Portuguese value and its `sanitize_title()`) still drives the URL and the `?categoria=` meta_query, so the filter is byte-identical in both languages; only the visible text is language-aware (EN via `conexao_provider_category_label()`). The PT output is unchanged |
| `guide-filters.php` | Guias archive filter bar (`?categoria=` conexao_category terms used by published guides) |
| `event-preview.php` | Homepage events section — compact preview; recurring events append a small italic recurrence label (`Toda quarta-feira`) to the date/time meta line (`·`-separated), via `conexao_event_recurrence_label()` |
| `featured-sponsors.php` | Homepage Featured Parceiros overlay inside the hero; renders nothing when no supporter is featured |
| `job-resources.php` | "Onde procurar emprego" — reusable external job-site cards reusing the Event card classes; data from `conexao_job_resources()` in `inc/job-resources.php`, filterable via `conexao_job_resources`. The cards are managed in wp-admin under **Empregos → Onde procurar emprego** (`conexao-job-resources` submenu, stored in the `conexao_job_resources` option; the built-in Jobs.ie / Indeed / IrishJobs defaults apply until first save). Rendered on the Empregos landing (`page-empregos.php` calls it between the page's landing content and the unified opportunities directory; the call was restored 2026-10-12 after commit `a035ce0` had disabled it). Each card's title, banner and "Acessar" CTA open the external site in a new tab with `rel="noopener noreferrer"`. (The homepage uses the separate compact preview below.) Grid: `.events-grid empregos-job-resources-grid` takes its COLUMN contract from `main.css` under the section scope (`.empregos-job-resources .events-grid`: 3-up ≥1200px, 2-up ≤1199px, 1-up ≤768px, `minmax(0, 1fr)` tracks, `clamp(20px, 2vw, 28px)` gap — the same numbers as the "Oportunidades de emprego" directory above), never from the shared `.events-grid` rule that `editorial.css` owns; gated by `tests/test-empregos-opportunities-grid.php`. |
| `employment-opportunities.php` | Empregos landing — the UNIFIED "Oportunidades de emprego" directory: recruitment agencies, official public-sector recruitment portals and Employment Permit-history employers in ONE shared, filterable grid. All cards reuse the Event card classes with narrow type modifiers (`.agency-card` / `.public-sector-card` / `.permit-employer-card`) and a small non-color type label. Data + filter state from `inc/employment-opportunities.php` (`conexao_employment_opportunities_filter_state()`), which reuses the per-type data helpers in `inc/recruitment-agencies.php` / `inc/permit-employers.php`. One filter toolbar (Tipo de oportunidade / Área de trabalho / Localização / Tipo de contrato) — see the Unified directory filters feature below. Above the filters sits ONE compact safety/permit notice (`.empregos-opportunities-notice`, consolidated from the former separate warning boxes) carrying the scam/payment warning, the agency-fee warning, the historical-only Employment Permit caveat (never current sponsorship) and the official rules link; the work-right reminder follows as a visually subordinate secondary sentence. Employers with `exception` permit status (e.g. Nua Healthcare) render as normal permit-history cards — the compact notice is the single Employment Permit explanation, and no separate exception block is displayed. Agency WRC licence numbers stay in the admin data — the card shows a simple "Licenciada" indicator only when a licence is present. Grid: the cards live in `.empregos-opportunities-grid` and take their COLUMN contract from `main.css` under the section scope (`.empregos-opportunities .events-grid`: 3-up ≥1200px, 2-up ≤1199px, 1-up ≤768px, `minmax(0, 1fr)` tracks, `clamp(20px, 2vw, 28px)` gap) — never from the shared `.events-grid` rule, which `editorial.css` (later) owns for the archives; gated by `tests/test-empregos-opportunities-grid.php`. Supersedes the former three separate sections (`recruitment-agencies.php`, `public-sector-jobs.php`, `permit-employers.php` template parts, removed) |
| `job-resources-preview.php` | Homepage `.section--jobs` slot ("Onde procurar emprego" — compact, text-only subset of the SAME `conexao_job_resources()` data used by the Empregos landing; first 3 resources only, no images/JS, cards reuse the Event card classes with `.jobs-home-grid` alignment tweaks in `main.css`) |
| `hero-events.php` | Retained; no longer rendered (hero uses committed full-bleed asset) |
| `leisure-card.php` | Lazer archive grid. STAGE 7: the `.leisure-card-excerpt` description source is language-aware via `conexao_leisure_card_excerpt()` (inc/i18n/fallback.php) — PT keeps the exact `get_the_excerpt()` pipeline; EN renders the authored `_leisure_excerpt_en` description when present, otherwise the approved B2 fallback (PT description). The 18-word `wp_trim_words()` + `esc_html()` presentation is identical in both languages. |
| `leisure-filters.php` | Lazer archive filter bar (desktop + mobile). Desktop: "Encontre o que fazer" heading, substantial (220–280px) Localização/Tipo dropdowns sharing the grid's horizontal rhythm (trigger shows the selected value while active), a client-side location search inside the Localização popover (filters the server-rendered options; no extra request), active-filter chip row (each chip a real hyperlink that removes that filter), "Limpar filtros" (only when active) and a result-count line read from the main query's `found_posts` (no extra query). Mobile: the mobile hierarchy re-orders the shared markup with CSS (flex `order` in the ≤768px block of `leisure.css`) so it reads: "Encontre o que fazer" heading, full-width "Filtrar" button (with active-count badge), active-filter chips, result count. The "Filtrar" button opens a modal bottom sheet of always-visible radio sections ("Localização", "Tipo" — only terms actually in use; the Localização section gets the same client-side search as the desktop popover when the list is long, and no search UI when it is short) with a sticky [Limpar] footer; the [Mostrar resultados] button is hidden while the instant-filter enhancement is active (class `leisure-mobile-form--instant` added by `main.js`) and remains only as the no-JS fallback. Radios apply immediately on selection — any selection auto-closes the sheet (focus returns to the "Filtrar" trigger, so the user lands directly on the filtered results); the sheet can be reopened to stack another filter (selections are preserved): the results wrapper (`data-leisure-results`, added in `archive.php`), chips, result count, "Filtrar" trigger badge and URL (`?county=`/`?categoria=`, unchanged scheme) are updated in place from a fetched server render of the target URL, with one abortable request per selection ("Atualizando..." while in flight, no flashing) and the infinite scroll re-bound to the swapped pagination so it keeps loading filtered pages; state is server-rendered from the URL and never reset on reopen; the sheet traps focus and returns it to the "Filtrar" button on close. On mobile the chip row and "Limpar filtros" also run through the same instant pipeline (chip/clear taps apply in place, and focus moves to the next chip — or the "Filtrar" trigger when cleared — instead of `<body>`), while desktop keeps those controls as plain hyperlinks with their original native navigation. The swapped `[data-leisure-results]` wrapper (in `archive.php`) contains the grid + pagination or — for a zero-result filter — the no-results empty state, so both render paths stay stable for the fetch+swap pipeline. |
| `provider-card.php` | Course providers archive/grid. STAGE 8: the `.provider-card-excerpt` description source is language-aware via `conexao_provider_card_excerpt()` (inc/i18n/fallback.php) — PT keeps the exact `get_the_excerpt()` pipeline; EN renders the authored `_provider_excerpt_en` description when present, otherwise the approved B2 fallback (PT description). The 20-word `wp_trim_words()` + `esc_html()` presentation is identical in both languages. STAGE 9: `.provider-card-category` is likewise language-aware via `conexao_provider_category_label()` — PT renders the stored `_provider_category` verbatim, EN renders the English presentation label, an unknown value passes through unchanged and is still `esc_html()`-escaped. The stored meta is never rewritten. Location, logo, external `_provider_url`, the `target="_blank" rel="noopener noreferrer"` link and the "Ver cursos" CTA are unchanged by either stage. **Card anatomy (2026-12-01):** one `<span class="provider-card-category">` → heading → ONE `<p class="provider-card-excerpt">` (rendered only when non-empty) → `<div class="provider-card-footer">` wrapping the location row and the CTA, with the whole card still a single link. `docs/frontend.md` owns the layout/CSS contract; `tests/test-course-provider-card-structure.php` gates it |
| `quick-access-card.php` | Homepage quick access grid |
| `quote-section.php` | Quote/testimonial section |
| `share-buttons.php` | Blog posts + Guias singles — canonical "Compartilhar" component (`.share-buttons`: Facebook, X, LinkedIn, Copiar link), rendered after the article content via `conexao_share_buttons()` (supports `post` and `guide`). Jetpack/WordPress.com's duplicate sharing output (`sharing_display` on `the_content`/`the_excerpt`) is removed in `inc/performance.php` (`conexao_disable_jetpack_sharing()`), so this is the only share UI on articles. Copy-link behavior lives in `assets/js/main.js` (`.share-copy` + `data-copy-url`), styling in `main.css`/`dark-mode.css` |
| `pagination.php` | Archive pagination |
| `content-none.php` | Empty state / no results |

## Visual layer per route

Two mutually exclusive stylesheets sit at the end of the cascade, and
`inc/assets.php` decides which one a request gets:

| Route | Layer | Owns |
|---|---|---|
| Front page (`is_front_page()`) | `assets/css/home.css` | The previous (live) homepage presentation: two-column hero + Featured Apoiadores composition, the mobile section hierarchy, and the footer/theme-control parity the shared footer needs on that route |
| Every other route | `assets/css/editorial.css` | The editorial palette, spacing and component treatments, re-pointing the shared semantic tokens for both themes |

Both depend on `dark-mode.css`, so they are always last. **Never enqueue both**:
the editorial layer re-points the shared semantic tokens globally, which would
leak into the restored homepage. Home-only rules belong in `home.css` (which
never loads elsewhere); site-wide rules belong in `main.css`/`editorial.css`.
Gates: `tests/test-homepage-restored-layout.php` (the switch, the restored
sections and the dynamic data paths), `tests/test-homepage-shortcut-consolidation.php`
(the Acesso Rápido / Precisa de ajuda? split), `tests/test-stage7-hero-sponsors.php`.

## Homepage Hero

The front-page hero follows the full-bleed overlay composition documented in
[`docs/frontend.md`](../frontend.md#homepage-hero): the committed Ireland
photograph fills the background behind the copy and, when available, the
Featured Parceiros carousel. Quick Access follows the hero directly.

- **Assets**: committed project files output in `front-page.php` via `get_template_directory_uri()` inside a responsive `<picture>` in `.hero-background`. Desktop fallback `<img>`: `conexaobr_Hero_image.png` (2057×764). Desktop WebP source (≥769px): two-candidate `srcset` — `conexaobr_Hero_image-1600.webp` (1600×594, q88, ≈140 KB) + `conexaobr_Hero_image.webp` master (2057×764, q88, ≈225 KB), `sizes="100vw"` (DPR-1 desktops get the 1600w derivative, ~85 KiB saved; see docs/frontend.md). Mobile sources (≤768px): `conexaobr_Hero_image_mobile.webp` (900×500, q85, ≈100 KB — sized for DPR-2 phones) with PNG fallback (1683×935) — both 1.8:1. Resolves identically in local and production (no Media Library / localhost URL).
- **Composition and responsive behavior**: the front page loads `assets/css/home.css` (see "Visual layer per route" below), which owns the two-column hero + Featured Parceiros composition and the responsive copy/sponsor overlay of the previous (live) presentation; `assets/css/main.css` keeps the compact mobile carousel controls contained. Other routes load `assets/css/editorial.css`. The `width`/`height` attributes on each `<source>`/`<img>` are truthful intrinsic metadata only; CSS fully determines the rendered box.
- **Accessibility**: the `<img>` is decorative (`alt=""`, `aria-hidden`); the `<section>` has an `aria-label`.
- **Performance**: `loading="eager"` + `fetchpriority="high"` (LCP). The two media-matched `rel="preload" as="image" fetchpriority="high"` hints for the mobile/desktop hero WebP are hardcoded at the very top of `header.php` (front page only, ahead of the inline theme-init script, so the LCP fetch is the first resource hint in the head); `conexao_hero_preload()` in `inc/assets.php` is kept unhooked for reference and mirrors the same markup. The desktop hint's plain `href` fallback points at the existing **1600w derivative**, not the 2057w master, on purpose: Firefox's speculative loader can take that fallback even when `media="(min-width: 769px)"` does not match, so a mobile cold/private load can be made to fetch a desktop hero it will never display — pointing the fallback at the smaller asset bounds that waste (~137 KiB instead of ~220 KiB) without touching the authoritative `imagesrcset` ladder, and without server-side viewport detection (which would need a `Vary` key and a per-viewport cache entry). The `<picture>` markup stays the single source of responsive selection, and this is a cost bound, not a fix for the Firefox behaviour. Gate: `tests/test-hero-preload-fallback.php`; rationale: `docs/frontend.md` §"Firefox speculative-loader fallback". The Google Fonts stylesheet is loaded non-render-blocking (async-CSS `media="print" onload` pattern + `<noscript>` fallback; see `conexao_fonts_non_blocking()` in `inc/assets.php`) — it previously blocked first paint and caused the mobile hero's ~1.06 s LCP element render delay. The fonts `preconnect` hints are kept, but the redundant cross-origin `preload as="style"` hint for Google Fonts was removed (it sat ahead of the LCP image preload in the head and competed for the first network slot); the non-blocking stylesheet plus `font-display:swap` already handle the font load.

The hero background is **not** a Customizer setting — the `conexao_hero_image` Media control was removed (the green text-safe zone and castle/family/flags are part of the fixed asset). Only `conexao_hero_title` / `conexao_hero_subtitle` remain customisable.

### Seasonal Halloween welcome

`template-parts/halloween-hero.php` renders the seasonal presentation only
when `ocons_get_primary_active()` selects an enabled Halloween occasion. It
does not calculate dates or add another activation path. The presentation
starts hidden so the ordinary hero remains available without JavaScript;
`assets/js/main.js` reveals it unless the visitor dismissed it in the current
tab session. The session key includes the occasion ID and occurrence year, so
dismissal neither disables the occasion nor carries forward to another year.

While open, a centered welcome card sits above a darkened, moonlit hero
backdrop. This de-emphasizes the sponsor carousel while open and makes the
hero content inert for pointer, keyboard, and assistive-technology
interaction. Closing hides the presentation, restores the hero, and returns
focus to the first hero CTA when the close button held focus. Sponsor data and
carousel behavior are unchanged.

The scene uses original inline SVG bat silhouettes with articulated wings and
a carved, warmly lit pumpkin. Bat flight and wing movement use lightweight CSS
animations that stop under `prefers-reduced-motion: reduce`. Greeting,
supporting copy, CTA, and close label follow the current Polylang locale. See
the dated Halloween report for the responsive and browser verification record.

The presentation and temporary navigation-effect layer use a Halloween-scoped
semantic palette in `main.css`, with dark values in `dark-mode.css`. The
existing root `data-theme` attribute selects a warm cream/deep-plum light
treatment or a midnight-plum/warm-amber dark treatment. Inline pumpkin artwork
and active CSS effects inherit those values directly; the toggle changes colors
in place without a second theme state, animation restart, or change to the
session-only welcome dismissal. The witch retains its locally stored SVG and
warm outline, with CSS rim lighting for separation against both themes. **The
light/dark treatment rules here are the contract.**

The header navigation marker is emitted only while the existing occasion
engine selects Halloween. Eligible same-origin navigation effects use a
one-shot, expiring tab-session handoff and resume only the remaining portion of
their effect-specific animation. The bat, pumpkin and ghost remain 1,000 ms;
the rare witch is a 3,000 ms, left-to-right flight, with a 3,500 ms handoff
expiry. Four restrained CSS sparkles follow the witch. Its locally stored SVG
(`assets/images/halloween/witch-broom.svg`) is requested only when selected.
The existing single-active-effect guard prevents overlap, link activation is
not delayed, and reduced motion prevents persistence and replay and hides the
witch. The handoff does not share the welcome-card dismissal state. **These
timings are the contract**, asserted by `test-seasonal-halloween-nav-effects.php`.

The same initializer also owns sparse, spontaneous mobile appearances; it does
not add another seasonal system. It requires the existing Halloween marker,
waits 20–30 seconds before the first visible surprise and 25–35 seconds between
completed effects, and uses the existing bat/pumpkin/ghost artwork plus the
local witch SVG. Bounded viewport candidates account for safe-area insets and
reject visible content and controls; a dense screen is allowed to skip an
appearance. The one timer pauses across hidden/ineligible states, direct
navigation remains higher priority, the welcome dismissal stays independent,
and theme changes remain CSS-only. Reduced motion suppresses scheduling and
animation. Full behavior is in the
[frontend contract](../frontend.md#occasional-mobile-appearances); **the cadence
above is the contract**, asserted by the seasonal theme tests.

## Commemorative presentation framework (r10 Stages 4–6)

The Halloween block above is now ONE package inside a small presentation framework.
The system contract lives in [`docs/commemorative-events.md`](../commemorative-events.md);
this section is the theme-internals map.

| Piece | Where |
|---|---|
| Package registry + placement catalogue + dispatcher + conditional enqueue + preview banner | `inc/commemorative-presentations.php` |
| Landing-page content modules (records by slug, upcoming events) | `inc/commemorative-modules.php` |
| Shared components | `template-parts/commemorative/{homepage-hero,ambient-layer,landing-page}.php`, `template-parts/commemorative/modules/module.php` |
| Package content | `template-parts/commemorative/halloween/`, `christmas/` (hero, ambient, landing, plus the reusable `star` motif and the `journey` signature scene), `new_year/` (welcome hero, ambient, five-chapter landing, Shared Light and reusable `spark` motif), and `st_patricks_day/`, `valentines_day/`, `easter/`, `mothers_day/` (hero, ambient, a code-drawn `motif.php` and the supplied 16:9 hero artwork) |
| Shared framework assets | `assets/css/commemorative.css`, `assets/js/commemorative.js` |
| Package assets | `assets/css/presentations/*.css`, `assets/js/presentations/*`, `assets/images/presentations/*` |
| Landing page template | `page-commemorative-landing.php` (assigned template + `_ce_landing_package`) |

- `front-page.php` and `header.php` no longer contain any holiday identity: the
  homepage calls `conexao_commemorative_render_placement( 'homepage_hero' )`, the
  footer calls the ambient placement, and the generic client marker is printed on
  `wp_body_open`.
- Halloween's presentation CSS, JS and art were **moved out of `main.css`,
  `dark-mode.css` and `main.js`** into `assets/css/presentations/halloween.css`,
  `assets/js/presentations/halloween/halloween.js` and
  `assets/images/presentations/halloween/decorations/`. The global bundles shrank by
  ~24 KB of JS and ~19 KB of CSS and no longer contain the word `halloween`.
- Every asset is conditional on the placement that needs it, so a request with no
  active commemorative event ships **no** commemorative bytes.
- The four seasonal packages (`st_patricks_day`, `valentines_day`, `easter`,
  `mothers_day`) render their approved 16:9 artwork as a real `<img srcset>` inside
  the placement's own content template: 832 w and 640 w WebP candidates, intrinsic
  `width="832" height="467"`, `loading="lazy"`, `decoding="async"` and a localised
  `alt`, with package CSS capping the rendered width at 420 CSS px so the file is
  never upscaled. The drawn `motif.php` stays in the band as the `aria-hidden`
  kicker mark, and no heading, sentence or button is ever baked into the image.
  Because the `<img>` is inline in the placement content, it can only be requested
  when that placement renders — the conditional-loading rule is unchanged.

### The Christmas signature scene (theme internals)

`christmas` and `new_year` are the two packages with a user-controlled feature, so
their internals are worth knowing before touching either:

| Piece | Where | Contract |
|---|---|---|
| Shared star motif | `template-parts/commemorative/christmas/star.php` | Code-drawn SVG (8-point star, optional light trails). Decorative by default (`aria-hidden`, `focusable="false"`); a unique `id` per instance keeps the gradient ids from colliding. Never a raster cut-out of the panorama. |
| **Homepage welcome** | `template-parts/commemorative/christmas/hero.php` | The hero is rendered **once**, inside a native `<dialog>` that ships **CLOSED** — a server-rendered `open` would be a non-modal in-flow card (the broken bottom banner this contract forbids). A **compact fallback card** (heading + the same landing CTA, no artwork) ships visible by default and covers no-JS / no-`showModal()` / failed-open; it is hidden in every state a wired controller owns — `pending`, `open`, `dismissed` and the closed signed preview — so no card ever sits in the hero flow while the modal is operating (the never-revealed **preview trigger** markup stays in that card for hand use). A **compact band** (shared star, heading, one invitation line, same CTA — no artwork) is visible ONLY in the `dismissed` state, keeping a permanent homepage door into the experience after the popup closes. One dialog, one `<img>`, one `<h2>`, one modal paragraph, three links to the SAME destination (modal CTA + fallback CTA + band CTA) — the modal never has a second copy of the artwork. |
| Welcome controller | `assets/js/presentations/christmas/christmas.js` → `createWelcome()` | Opens on the first eligible homepage view of a **tab session** (`showModal()`), locks the background scroll (`position: fixed` + negative `top`), restores focus and the exact scroll offset on close, and writes `sessionStorage['ce_christmas_welcome_dismissed_v1']` **only on dismissal, never from a signed preview**. The card opens at the **top of the screen**: `open()` measures `#wpadminbar`, `.site-header` and `.conexao-preview-banner`, writes `--ce-xmas-welcome-obstruction-top` on the dialog (re-measured on `load`, `fonts.ready` and `resize` while open, cleared on settle) and the stylesheet pins the card below that frame — horizontally centred, never vertically centred. The **signed preview auto-opens the same modal** (an editor sees the exact visitor experience) while its close never writes the dismissal key, so a reload shows the popup again. No timer, interval, `requestAnimationFrame`, cookie, `localStorage`, network request, analytics or date computation. The page states live on `<html data-ce-welcome-state>`: `pending` (parse-time guard) → `open` / `dismissed` / `fallback` / `preview` (`preview` = closed signed preview, nothing inline). Claiming a root is idempotent (`data-ce-welcome-claimed`), so a repeated boot never adds listeners or opens twice. Fails closed: no dialog, no close control or no `showModal()` keeps the dialog closed and leaves the fallback card — never an inline dialog, never a dead button. A `showModal()` that throws lands in the same `fallback` state. Proven by `tests/node/christmas-welcome.test.js` (19 cases) and the in-process suite. |
| Welcome styles | `assets/css/presentations/christmas.css` §11 | Scoped to this package only (no global `dialog`/overlay rule). The closed dialog is `display:none`; `.is-welcome-open` draws the card in the browser's top layer with a visible `::backdrop` and pins it to the **top** of the screen (`inset: var(--ce-xmas-welcome-frame-top) 0 auto 0`, where the frame is `max(16px, env(safe-area-inset-top), var(--ce-xmas-welcome-obstruction-top))`) — horizontally centred by `margin-inline: auto`, never vertically centred. The signed preview's own mark on the dialog lightens only its backdrop (`rgba(8, 12, 34, 0.45)` vs the public 66%) so the notice above the card stays readable. The fallback card is visible by default and hidden by the `pending` / `open` / `dismissed` / `preview` states. `dvh` + `env(safe-area-inset-*)`, stacked on phones, two columns on desktop, internal scrolling on short viewports, a gold CTA with sufficient contrast in both site themes, and reduced motion removes every entrance transform. The hero reserves **no** padding: the placement is `position: static` in flow for this package at every width, so with JavaScript the welcome node is empty and the hero keeps its exact original geometry. |
| Signature scene | `template-parts/commemorative/christmas/journey.php` | Both skies are server-rendered in full (heading, paragraph, three details, nuance note) from ONE two-key data structure. The tab control ships inside a `hidden` container and **no** tab roles are emitted, so a visitor without JavaScript reads both skies and never meets an unusable control. |
| Scene controller | `assets/js/presentations/christmas/christmas.js` → `createJourney()` | Upgrades that pair into a WAI-ARIA tabs widget (roles, `aria-controls`/`aria-labelledby`, `aria-selected`, roving tabindex, Arrow/Home/End, focus follow). It creates **no** timer, interval, storage entry, request or analytics event; an incomplete scene fails closed and is left as plain markup. Proven at runtime by `tests/node/christmas-journey.test.js`. |
| Artwork | `assets/images/presentations/christmas/two-skies/` | Six WebP derivatives of the three supplied GPT Images panoramas, served through `<img srcset>` with intrinsic width/height. The multi-megabyte PNG masters are deliberately **not** shipped. The ambient `decorations/star.svg` is the only other image request. |
| Per-language copy | the package templates | Copy is resolved with `$ce_english ? __( … ) : __( … )` (the package's existing convention) so the English page is never left showing Portuguese headings while a `.pot` regeneration is pending. |

Nothing is reserved server-side for the welcome any more: with JavaScript the
placement is an empty wrapper (closed dialog + hidden fallback), so the hero keeps
its exact original geometry, and without JavaScript the compact fallback card joins
the normal flow under the hero content — it can never cover the copy or the
sponsor carousel. The band that used to sit in the hero (and the
`padding-bottom: clamp(286px, …)` that reserved its height) is gone.

#### The homepage welcome — display, frequency and failure behaviour

| Question | Answer |
|---|---|
| Where does it appear? | Only where the dispatcher already renders the Christmas `homepage_hero` placement — the front page, while the event is window-eligible. Landing pages, internal pages, other packages and no-event states render nothing and load no Christmas asset. |
| When does it open? | Immediately on the first eligible view of a **tab session**, as soon as the deferred package script runs (`document.readyState === "interactive"`). No scroll, hover, timer or second gesture. |
| How often? | Once per tab session. Dismissal writes `ce_christmas_welcome_dismissed_v1` to `sessionStorage`; a reload, or returning from the landing page, does not reopen it. A **new** session is eligible again. Nothing is persisted beyond the tab: no cookie, option, post meta, account or remote store. |
| What if storage is denied? | Every access is guarded; the dismissal falls back to a per-document in-memory flag and the page keeps working. |
| What after dismissal? | The dialog stays closed and the fallback stays hidden; the **compact band** becomes visible (`data-ce-welcome-state="dismissed"`) — star, heading, invitation line and CTA in the flow under the hero content, with no artwork and no reserved `.hero-section` height beyond its own box. The close control hides again. |
| What without JavaScript / if the script fails? | The dialog stays CLOSED (never an inline card) and the compact fallback card is visible: the heading and the landing CTA in the flow under the hero content. The parse-time guard sets `data-ce-welcome-state="pending"` only when `showModal()` really exists (hiding the fallback before first paint), and its `DOMContentLoaded` fallback reveals the fallback to state `fallback` if the controller never claims it — a controller that arrives later legitimately overrides that state, so the hand-off never races. |
| What in the signed private preview? | The template marks BOTH the root and the dialog with `data-ce-welcome-preview="1"`. The controller then **auto-opens the same modal** as the public view — no click, no trigger — while its close never reads or writes `ce_christmas_welcome_dismissed_v1`, so a reload (or a preview opened after a public dismissal) shows the popup again. The card is pinned below the preview notice, the WordPress admin bar and the sticky header through the measured `--ce-xmas-welcome-obstruction-top`, and the preview-only backdrop tint keeps the notice readable above the card. Closing leaves state `preview`: nothing in the hero flow, no card, no trigger. Preview authorisation, signatures and WordPress data are untouched; `ConexaoChristmas.openWelcome()` remains available to drive it programmatically. |
| What about the old `[data-ce-reveal]` hooks? | `template-parts/commemorative/homepage-hero.php` still ships a `<noscript>` block for `[data-ce-reveal]` / `[data-ce-dismiss]`. Those hooks are real for **Halloween** and have always been inert for Christmas (the Christmas hero never carried them), so the welcome ships its own explicit contract above instead of relying on them. |

### The New Year welcome — the same contract, its own identity

`new_year` delivers the same welcome contract with its **own** selectors, tokens,
storage key and copy voice. It is a separate presentation, not a copy of Christmas:

| Piece | Where | Contract |
|---|---|---|
| Homepage welcome | `template-parts/commemorative/new_year/hero.php` | The welcome is rendered ONCE inside a `<dialog>` that ships **CLOSED** (`data-ce-welcome-dialog`), plus a compact fallback card (`[data-ce-welcome-fallback]`), the package-scoped post-dismissal band and a never-auto-revealed preview trigger. The band uses `new_year-hero-840.webp`, the exact localized "Two Countries, One New Beginning" / "Dois países, um novo começo" heading, a short invitation and a direct CTA to `/en/new-year/` or `/ano-novo/`; it ignores an event-specific CTA override. Both the root and the dialog carry `data-ce-welcome-preview="1"` under a signed preview. |
| Welcome controller | `assets/js/presentations/new_year/new_year.js` → `createWelcome()` | Opens once per tab session, reveals the close control on open, locks/restores the scroll, restores focus and writes `sessionStorage['ce_new_year_welcome_dismissed_v1']` **only on a public dismissal — never from a signed preview**. A dismissed session sets state `dismissed`, hiding the fallback and revealing the band; revisiting the homepage in the same tab keeps that state without another storage mechanism. |
| Top obstruction | `assets/js/commemorative.js` → `measureTopObstruction()` (SHARED) | The card lives in the top layer, which paints above the admin bar, the sticky header and the signed-preview notice. The controller writes the measured bottom edge to `--ce-new-year-welcome-obstruction-top` on the dialog (re-measured on `load`, `fonts.ready`, `resize` and `orientationchange` while open, cleared on settle), and the stylesheet pins the card below `max(16px, env(safe-area-inset-top), var(--ce-new-year-welcome-obstruction-top))`. The measurement lives in the shared framework so no package ships a second implementation. |
| Welcome styles | `assets/css/presentations/new_year.css` §4, §8 | Neutralises the closed dialog, hides it in `pending`, draws `.is-welcome-open` in the top layer with a `::backdrop` (lighter under the signed preview), styles the ≥ 44 px close control, sizes the card with `dvh` + safe-area insets, stacks it on phones, and gates the compact thumbnail band on the existing dismissed state. State selectors name the New Year welcome root and package classes; preview and open states never reveal the band. The no-JS/no-dialog fallback remains a working landing-page link. **§3 (the landing composition) is scoped to `.ce-landing`**, because the landing page reuses the same `.ce-new-year-hero*` element classes: unscoped, its dark landing treatment restyled the welcome card and left the heading near-white on a light card. |
| Landing journey | `template-parts/commemorative/new_year/landing.php` | A five-chapter bilingual, archival journey: the supplied postcard artwork; a five-step new-beginning timeline; balanced Brazil/Ireland celebrations; existing job/course/guide/event modules and language-aware pathways; and a closing invitation. It reads no event schedule, so it remains useful outside the event window. |
| Shared Light | `template-parts/commemorative/new_year/shared-light.php`, `assets/js/presentations/new_year/new_year.js` → `createSharedLight()` | The server-rendered message is the usable no-JavaScript fallback; JavaScript reveals a native button and a one-shot, user-initiated light effect. Reduced motion omits particles. No storage, timer loop, network or tracking. |
| Runtime proof | `tests/node/new-year-welcome.test.js` (12 cases), `tests/node/new-year-shared-light.test.js` (5 cases) | Covers welcome dismissal/preview/fallback behavior and Shared Light activation, repeat-safety, reduced motion and incomplete markup. |

The in-flow **band** this package renders outside the dialog is `position: relative`,
never `static`: the shared framework's `z-index: 20` only applies to a positioned box,
and the homepage hero's own absolutely positioned photograph would otherwise paint
over the band — the defect that made this package's signed preview look like a banner
with no experience (`docs/commemorative-events.md` §2).

### The shared welcome component — `valentines_day`, `st_patricks_day`, `easter`, `mothers_day`

These four packages present their homepage hero as the **same** welcome dialog, through
one implementation instead of four copies. The package supplies the celebration; the
framework supplies the modal.

| Piece | Where | Contract |
|---|---|---|
| Opt-in | `inc/commemorative-presentations.php` → the placement's `options.welcome` | `labelledby` and `describedby` name the package's own heading and paragraph ids. Absent option = the package keeps whatever presentation it had (Christmas, New Year, Halloween). Validated `options` are already preserved by `conexao_commemorative_validate_package()`, so this is configuration, not a new mechanism. |
| Homepage welcome | `template-parts/commemorative/homepage-hero.php` (the shared shell) | Renders the root (`class="ce-welcome" data-ce-welcome data-ce-welcome-key="ce_welcome_dismissed_<event_key>"`), the parse-time capability guard, the `<dialog data-ce-welcome-dialog>` shipping **CLOSED**, the `[data-ce-welcome-close]` control and the `[data-ce-welcome-fallback]` card — around the package's own single content template, included once. `data-ce-welcome-preview="1"` on the root and the dialog under a signed preview. The **dismissal key is derived from the event key**, so the two occasions that share one visual identity keep separate tab sessions. |
| Welcome controller | `assets/js/commemorative.js` → `createWelcomeDialog()` (SHARED) | The whole interaction: `showModal()`, the scroll lock and exact restore, focus restore, the measured top obstruction through `measureTopObstruction()`, the tab-session dismissal, the preview auto-open that never writes the dismissal key, the idempotent claim (`data-ce-welcome-claimed`), and fail-closed behaviour when the markup or the modal API is incomplete. Package scripts only call `bootWelcomeDialogs({selector})`; **no package ships its own `showModal()`**. The page states are the same six (`pending`, `open`, `dismissed`, `fallback`, `preview`, absent). |
| Welcome styles | `assets/css/commemorative.css` §5 | Neutralises the closed dialog, hides it in `pending`, draws `.is-welcome-open` in the top layer (pinned to the **top**, never vertically centred, `dvh` + safe-area + `--ce-welcome-obstruction-top`), a real `::backdrop` (lighter under the signed preview), the ≥ 44 px translucent close control over the card's top-right corner, the fallback card and its hidden states, `html.ce-welcome-locked`, the phone layout and the reduced-motion path. The component paints **no surface of its own**: the package hero keeps its own background, palette, artwork and composition inside the card (only its outer box is re-fitted, and its top padding reserves the strip the close control floats over). |
| Package identity | `assets/css/presentations/<package>.css` | Only four tokens: `--ce-welcome-radius`, `--ce-welcome-backdrop`, and — for the no-JS fallback card — `--ce-welcome-surface` and `--ce-welcome-ink`. Nothing else about the modal is per-package. |
| Runtime proof | `tests/node/homepage-welcome.test.js` (12 cases) | Opens once; the server-rendered key is the key that is written; the preview auto-opens and never writes it (a reload opens it again); a public dismissal caps the tab session and leaves nothing inline; the obstruction is measured and cleared; incomplete markup, a missing `showModal()` and a throwing storage all fail closed without breaking the page; Escape and a genuine backdrop click close; a click inside the card does not; the trigger drives the same modal; a repeated boot claims nothing twice; no root means no controller. |
| Rendering proof | `tests/test-commemorative-admin-preview.php`, `tests/test-commemorative-packages.php`, `tests/acceptance/verify-commemorative-http.py`, `scripts/diagnostics/commemorative-browser-review.py` | Exactly one CLOSED `<dialog>` per preview, the celebration inside it, its own assets and no other package's, the preview mark, the fallback card, and — in Chromium — that the popup is really a `:modal` inside the viewport below the preview notice with no inline card left behind. |

**Christmas and New Year deliberately keep their own implementations** for now: they were
built first, their behaviour is regression-locked by 19 and 12 Node cases, and migrating
them onto `createWelcomeDialog()` is a behaviour-preserving refactor that must travel in
its own change (`.agents/skills/wp-commemorative-event/SKILL.md`), not mixed into a
presentation change.


## Homepage Parceiros Carousel

The Featured Parceiros carousel is rendered once inside `.hero-sponsors` in the
homepage hero, above the full-bleed image and before Quick Access. The
data-gated panel includes the visible heading and reusable template part
`template-parts/featured-sponsors.php`. It is a responsive, dependency-free
carousel over the **existing sponsor data model** — no new content type, no
duplicated supporter data:

- **Data source**: `conexao_get_featured_sponsors()` (`inc/sponsors.php`). Only sponsors with **Parceiro em destaque** (`_sponsor_featured = 1`) appear; ordering uses **Ordem de exibição** (`_sponsor_display_order`) ascending with a title tiebreaker so equal values never shuffle between loads. Sponsors without an order value sort last. Editing a supporter in wp-admin updates the section automatically (transient-cached under `conexao_home_sponsors`, language-scoped by `conexao_lang_cache_key()` as `conexao_home_sponsors_pt` / `_en`, invalidated on save). On `/en/`, the secondary query follows the approved B2 rule: published EN sponsors plus published PT sponsors with no published EN translation, with PT masters replaced by linked EN translations so one identity renders once.
- **Link behavior**: every tile navigates INTERNALLY to the Parceiro detail page (`/apoiadores/{slug}/`, rendered by `single-sponsor.php`) — the carousel stays visually clean with no social icons over the Hero image. The official website and all other channels are offered as contact buttons on the detail page instead.
- **Placement**: `front-page.php` conditionally renders one `.hero-sponsors` panel inside `.hero-content--with-sponsors`; the carousel is a sibling of `.hero-copy` and remains outside `.hero-background`. The panel is omitted when no featured sponsors exist. Quick Access is the next section, while the lower `.section--sponsors` strip remains after the newsletter.
- **Markup** (`template-parts/featured-sponsors.php`): scroll-snap track (`.sponsors-carousel-viewport` > `.sponsors-carousel-list` > `.sponsors-slide`) with one large sponsor card (`.sponsor-tile`) visible at a time, on a light editorial card surface; each tile is an internal link to the Parceiro detail page. Each slide's visual is a single responsive `<img>` built by `conexao_sponsor_carousel_image()` from the Parceiro's ONE canonical image (`_sponsor_image`, **Imagem do Parceiro**) — the same asset serves desktop and mobile, with no `<picture>` source switching between different sponsor images. The `large` size plus srcset/sizes candidates keep artwork crisp at the enlarged display scale while WordPress serves appropriately sized derivatives; truthful intrinsic width/height metadata is carried, and one alt (attachment alt → sponsor name fallback) means screen readers announce the supporter exactly once. Missing artwork falls back gracefully (canonical → legacy `_sponsor_mobile_image` → `_sponsor_desktop_image` → `_sponsor_logo` → featured image) and a record with no usable image renders the SVG placeholder instead of a broken image.
- **Responsive**: EXACTLY ONE sponsor per view on every breakpoint — each slide fills the carousel edge-to-edge so no neighbour is partially visible. The editorial card is portrait (3:4); `object-fit: contain` keeps the full artwork visible without cropping or distortion. Small translucent prev/next arrows sit inside the artwork; pagination dots remain accessible and wrap within the overlay panel on narrow screens. With a single featured supporter the adaptive static mode hides the controls.
- **Card treatment**: semantic tokens declared once on the component root (`.sponsors-carousel--hero`: `--sponsor-surface`, `--sponsor-border`, `--sponsor-border-hover`, `--sponsor-accent`, `--sponsor-text`, `--sponsor-shadow`, `--sponsor-shadow-hover`) drive every card/arrow rule — no color literals repeated per rule. Light mode: very light warm neutral surface (`#fcfbf7`), subtle translucent green border, soft deep-green shadow, dark neutral caption text, and a slim inset Conexão-green accent line along the top edge (`.sponsor-tile::before`) as the only brand accent. Dark mode: `dark-mode.css` redefines ONLY these tokens — deep translucent dark-green surface, subtle light border, high-contrast light text, soft shadow with a faint green glow. Sponsor artwork is never recolored; the card frames it.
- **Autoplay**: featured homepage carousel only, 10-second interval implemented in `main.js` as a single `setTimeout` chain per carousel (never `setInterval`; timer id doubles as the armed flag). The first sponsor stays visible a full 10 seconds after load; each automatic advance re-arms the next full interval. Autoplay pauses while the user hovers (only where `(hover: hover)` matches), focuses anything inside, presses/touches the component, or the tab is hidden, and resumes from a fresh full interval when engagement ends. Manual navigation (buttons, arrow keys, Home/End) and user swipes/drags restart the countdown instead of triggering an immediate follow-up advance (programmatic autoplay scrolls are excluded via an `autoScrolling` flag). `prefers-reduced-motion: reduce` disables autoplay entirely (checked live, manual navigation still works); static mode (everything fits) never autoplays.
- **Adaptive**: when every tile fits without scrolling, JS adds `.is-static` — arrows hide and the row centers (simple layout instead of a pointless carousel); wrap-around prev/next only when scrollable.
- **Accessibility**: `aria-roledescription="carousel"`/`"slide"`, per-slide "Parceiro X de Y" labels, keyboard support on the track (arrows/Home/End), labelled buttons, visible focus states, polite live region announcing position (also updated by autoplay advances), reduced-motion aware autoplay.
- **Styles**: shared carousel rules in `main.css`, the hero overlay and responsive layout in `editorial.css`, and existing dark-mode token overrides in `dark-mode.css`.

## Homepage Últimas Novidades Section

The "Últimas novidades" section (`front-page.php`, between Featured Content and Próximos Eventos — where the removed "Guia em Destaque" section used to sit) surfaces the 3 newest **Blog posts only**, answering "what's new?" (distinct from "Mais Lidos", which answers "what's popular?" — the two must not be merged):

- **Data source**: `conexao_latest_blog_posts( 3 )` (inc/queries.php) — a single bounded `WP_Query` over `post` (Blog) only, `orderby date DESC`, `ignore_sticky_posts`, `no_found_rows`. Guias, Eventos, Cursos, Lazer, Empregos and Apoiadores are intentionally excluded. Post IDs are transient-cached under `conexao_home_latest` for 5 minutes and invalidated on save/delete (`conexao_homepage_cache_invalidate()`), so publishing a new post makes it appear without a manual purge.
- **Rendering**: the cached ID list is re-fetched with `post__in` + `orderby post__in` (preserves newest-first order) and rendered with the existing `.post-card` component inside the existing `.cards-grid` (auto-fill `minmax(300px, 1fr)` → 3 columns on desktop, 1 per row on mobile) — same image treatment (`conexao-card` size, `loading="lazy"`, `sizes="(max-width: 768px) 92vw, 380px"`), `.post-card-categories` wrapper, 15-word excerpt and date/reading-time meta as the Featured Content sidebar cards. The header reuses the standard `.section-header` pattern with a "Ver todos" `.section-link` to `/blog/`. The section renders nothing while there are no posts.
- **Mobile ordering**: `.section--latest-news` is slotted after `.help-section` (order 6) in the "Homepage Mobile Hierarchy" block in `main.css`; Jobs/Newsletter/Quote renumber to 7/8/9.
- **Dark mode / accessibility**: no new CSS surfaces — `.section--gray` and `.post-card` are already themed in `dark-mode.css`; the section uses `<section aria-labelledby>` + `<h2>` and the cards' existing link/focus patterns.

## Editorial presentation layer (`assets/css/editorial.css`)

Since 2026-11-29 the theme's visual identity (Premium Minimalist + Editorial
Magazine) lives in ONE additive stylesheet, `assets/css/editorial.css`, enqueued
LAST on every route EXCEPT the front page (`conexao-editorial`, depending on
`conexao-dark-mode`). It declares the editorial palette +
spacing/type/radius tokens, re-points the shared semantic tokens for BOTH themes
(`:root:not([data-theme="dark"])` and `:root[data-theme="dark"]`, so it cannot
leak across themes), and restyles the existing component classes. `main.css`,
`header-nav.css`, `dark-mode.css`, `design-system.css`, `leisure.css` and
`sponsor.css` are **not edited** by it — their pins in the UI-convergence suites
stay valid. See [`docs/frontend.md`](../frontend.md) §"The editorial layer" for
the token table, the cascade contract and the accent semantics.

The **front page is the exception** (2026-12-01): it loads
`assets/css/home.css` instead, restoring the previous (live) homepage
presentation. See "Visual layer per route" above.

**Scope boundary — content, never chrome (2026-12-02).** The **shared header** is
excluded from that remit. `.site-header` / `.main-header`, the logo box, the
primary navigation, the language switcher, the search, the "Anuncie Aqui" CTAs and
the mobile drawer are owned by `header-nav.css` alone, on top of the classic token
layer (`design-system.css`, `main.css`, `dark-mode.css`). No route-scoped or
page-specific layer may declare a header selector: `editorial.css` used to
re-declare the header while loading last on every non-front-page route, which is
why the header had a different height, container width, logo box, type scale,
search treatment and mobile control order page by page. `editorial.css` §6 now
states the boundary and `tests/test-header-shared-consistency.php` fails if a
header selector returns to any route or page layer.

The header still **consumes the shared semantic tokens** (`--color-*`), so it
follows the active route's palette in light and dark exactly like every other
component; what is route-independent is its geometry, spacing, type and behaviour.
The one geometry token that must also be route-independent is the container width:
`main.css` declares `--conexao-container-base` (1200px, written once) and the
header row reads it, because `editorial.css` re-points `--conexao-container` to its
wider 1240px content measure for page bodies.


## Homepage quick access and the help panel (restored 2026-12-01)

The homepage presents its destinations in **two surfaces built from one source**
(`$quick_access_cards` in `front-page.php`):

- **Acesso Rápido** — every card except the help subset: Lazer, Empregos,
  Eventos, Educação, Parceiros, Blog, Guias. `Parceiros` and `Guias` are
  `mobile_only`, so they are in the markup but displayed only on phones;
- **Precisa de ajuda?** — the five help destinations (Moradia, Documentos,
  Saúde, Benefícios, Finanças) rendered as shortcut chips by
  `template-parts/help-shortcut-card.php`. `$help_shortcut_keys` is the single
  list that decides membership, and the same key drives both surfaces, so a
  destination can never drift between them — and it can never appear in both.

The editorial redesign had merged the two into one eight-tile band and retired
the help panel; the homepage restoration brought the split back. The footer's
**Explore** column keeps the full navigation set, so nothing is unreachable.

- The contract is pinned by `tests/test-homepage-shortcut-consolidation.php`
  (seven band destinations in order, five help shortcuts in order, no overlap,
  no duplicates, and the footer destinations stay reachable, in both languages).
- `tests/test-homepage-restored-layout.php` pins the section order, the visual
  layer switch and the dynamic data paths of the restored page.

## CSS Architecture

Loaded in order via `inc/assets.php`:

1. **Google Fonts** — Inter + Poppins (external, non-render-blocking)
2. **design-system.css** — Design tokens, typography, buttons, cards, filters, page headers, empty states, focus, responsive, reduced motion
3. **header-nav.css** - Header layout, primary nav, mobile menu, search. **Single owner of the shared header**: the row, logo box, navigation, search, "Anuncie Aqui" CTAs and mobile drawer are declared here and nowhere else; the route layers (`home.css`, `editorial.css`) and the page layers (`leisure.css`, `sponsor.css`) declare no header selector (`tests/test-header-shared-consistency.php`)
4. **main.css** — Hero, sections, grids, cards, footer, responsive breakpoints
5. **leisure.css** — Leisure archive + single layout (archive/single/taxonomy only)
6. **sponsor.css** — Apoiador single layout + contact buttons (per-platform icon accents; single Apoiador only)
7. **dark-mode.css** — `[data-theme="dark"]` overrides
8. **one visual layer, mutually exclusive** —
   **`home.css`** on the front page (restored previous/live homepage
   presentation), **`editorial.css`** on every other route (the editorial
   visual generation). Both depend on `dark-mode.css`, so they always load last.

Versioning: `filemtime()` for cache busting (see `conexao_asset_version()` in `inc/assets.php`).



7 files, loaded in order via `functions.php`:

1. **Google Fonts** — Inter + Poppins (external)
2. **design-system.css** — Design tokens, typography, buttons, cards, filters, page headers, empty states, focus, responsive, reduced motion
3. **header-nav.css** — Header layout, primary nav, mobile menu, search
4. **main.css** — Hero, sections, grids, cards, footer, responsive breakpoints
5. **leisure.css** — Leisure archive + single layout
6. **sponsor.css** — Apoiador single layout + contact buttons (per-platform icon accents)
7. **dark-mode.css** — `[data-theme="dark"]` overrides

Versioning: `filemtime()` for cache busting (see `conexao_asset_version()` in `inc/assets.php`).

## JavaScript

Single file: `assets/js/main.js` (deferred, no dependencies).

Features:
- Theme preference (three states: `system` default / `light` / `dark`; `localStorage['conexao-theme']` holds only a manual choice, the key is removed for system; resolved pre-paint in `header.php`, live OS listener in `main.js`). The single `.theme-toggle` and the `Usar tema do sistema` reset live in **`footer.php`** (`.footer-theme` inside `.footer-brand`); the header renders no theme control.
- Mobile menu (full-screen overlay, focus trap, submenu toggles)
- Mobile search overlay
- Copy-to-clipboard buttons
- Leisure filters (desktop dropdowns + mobile "Filtrar" bottom sheet: always-visible radio sections, client-side location search for long lists, immediate apply on selection with in-place result swap — any selection auto-closes the sheet and returns focus to the "Filtrar" trigger; the sheet can be reopened to stack another filter (selections are preserved); focus trap, Escape/backdrop close, focus return)
- Directory filter widgets (`initDirectoryFilters` in main.js — one shared implementation of the Leisure filter interaction; every widget built on the `data-dropdown` / `data-mobile-*` contract reuses it): the /empregos/ agency directory (`initAgencyFilters` — see `template-parts/employment-opportunities.php`, `inc/employment-opportunities.php` and `inc/recruitment-agencies.php`) — server-side, URL-driven filtering of the unified "Oportunidades de emprego" directory via `?tipo=` (`agency` / `public_sector` / `permit_history` — canonical resource types; `permit_history` matches the structured `has_permit_history` flag from `_employer_permit_status`, never a visible card label), `?area=` (canonical `_agency_job_types` keys), `?localizacao=` (canonical location slugs normalized from `_agency_location` via `conexao_recruitment_agency_locations()` — "Nacional" matches every specific location; unknown segments are ignored) and `?contrato=` (`temporario`/`permanente` from the flag meta). AND logic between dimensions, single selection per dimension. The area/localização/contrato options derive from the agencies actually on display (an area/location/contract type with no agency is never offered; invalid URL values fail safe to "no filter"); those three dimensions apply only where structured data exists (the agencies), so when a single non-agency type is selected their dropdowns/fieldsets are hidden (active values still show as removable chips). Desktop: four hyperlink dropdowns with "Tipo de oportunidade" first (disclosure pattern: `aria-expanded` + `aria-controls` trigger over a named group of plain hyperlinks, active option marked `aria-current="true"` — never `role="option"` — active dot + selected value on the trigger, client-side search in the Localização popover), active-filter chips (real hyperlinks that remove one filter), "Limpar filtros" and a `role="status"` result-count line ("X oportunidades encontradas"). Mobile: full-width "Filtrar" button (active-count badge) opening the same modal bottom-sheet pattern as Lazer (radio fieldsets with "Tipo de oportunidade" first, client-side location search for long lists, focus trap, Escape/backdrop close, focus return); a radio change applies immediately by navigating to the clean filtered URL (empty "Todas"/"Todos" values stripped, `#empregos-opportunities-title` anchor preserved so the user lands on the directory; the legacy `#empregos-agencies-title`, `#empregos-public-sector-title` and `#empregos-permit-employers-title` anchors still resolve). Filter URLs land back on the directory; refresh, back/forward and shared URLs work natively (existing `/empregos/?area=…` bookmarks keep working unchanged); zero results render an accessible empty state ("Nenhuma oportunidade encontrada com esses filtros.") with a "Limpar filtros" reset. Styling: `.agency-filters-*` in `main.css` + `dark-mode.css` (39b) — leisure.css is not loaded on /empregos/, so the patterns are mirrored, not shared.
- Eventos archive filter (`initEventFilters`, same `initDirectoryFilters` contract as the agency directory — see `template-parts/event-filters.php`): server-side, URL-driven filtering of `/eventos/` via the event dimensions `?county=` (Localização), `?cidade=` (Cidade) and `?categoria=` (Categoria) — single-select per dimension, AND-combined (`?county=laois&cidade=portlaoise` = Laois AND Portlaoise), option URLs built through `conexao_event_filter_url()` (full state preserved, page cursor resets). Desktop: three hyperlink dropdowns (disclosure pattern: a trigger button with `aria-expanded` + `aria-controls` over a named group of plain hyperlinks — the options keep their native link role and the active one is marked `aria-current="true"`, never `role="option"` — active dot + selected value on the trigger, client-side search in the Localização/Cidade popovers when the option list is long), active-filter chips, "Limpar filtros" and a `role="status"` result count. Mobile: "Filtrar" bottom sheet (radio fieldsets + search; a radio change applies immediately by navigating to the clean filtered URL, empty "Todas"/"Todos" values stripped) — the County → City cascade stays server-side, so a county change re-renders the scoped town list and no invalid County + City combination can be built from the UI. Styling: `.event-filters-*` in `main.css` + `dark-mode.css` (39c).
- Parceiros carousel (homepage Featured Parceiros hero panel: scroll-snap track, arrows, keyboard nav, adaptive static mode, 10-second autoplay with pause-on-interaction and reduced-motion support)
- Infinite scroll (`initInfiniteScroll`) — progressive enhancement on the Blog (`/blog/`), Guias (`/guias/`), Lazer (`/lazer/`), **Eventos (`/eventos/`)** and **Cursos (`/cursos/`)** archives, plus the Blog's own category-filtered views (`/blog/?categoria=slug`), and the unified Empregos directory (`/empregos/` — a static page, so pagination there is a hand-rendered `?pagina=N` component over the already-filtered merged opportunities array in `template-parts/employment-opportunities.php`: 24 cards per page, stable `id="opp-{key}"` per card, pagination URLs preserve every active filter, filter links never carry `pagina`). Grids are tagged `data-infinite-scroll` in `home.php`/`archive.php`; the JS reads the next-page URL from the server-rendered `.conexao-pagination` component, fetches the real `/page/N/` URL (so `?categoria=`/`?county=` filters and main-query ordering are preserved by construction), parses the document, dedupes by `id="post-{ID}"`, and appends the cards via an IntersectionObserver sentinel (no scroll listeners). One request at a time; `history.pushState` per loaded page; `aria-live="polite"` loading state; manual "Tentar novamente" retry on error; observer disconnects at the end of pagination. A `pageshow` (bfcache) guard resets an in-flight request abandoned by back/forward navigation so scrolling continues where it stopped. Without JavaScript the numeric pagination keeps rendering and working — it is only hidden via the `.conexao-pagination--infinite-hidden` class when the enhancement initializes.
- Manual Load More (`initLoadMore`) — explicit "Carregar mais" button; **no archive currently uses it** (Cursos was the last one and was retagged to infinite scroll). The handler stays in `main.js` and binds to any grid tagged `data-load-more` in `archive.php`; the mechanism is otherwise identical to infinite scroll (next-page URL read from the server-rendered pagination component, real `/page/N/` fetch, `id="post-{ID}"` dedupe, append-only). The button is disabled with a "Carregando..." label while the request is active, announces "Mais N cursos carregados." via an `aria-live="polite"` status region, has a visible `:focus-visible` outline, is re-enabled by a `pageshow` (bfcache) guard after back/forward cache restore, and is removed with a "Você chegou ao fim." note when no further page exists. Without JavaScript the numeric pagination keeps working untouched. (Eventos was retagged to infinite scroll.)
- Lazer location services (`initLeisureProximity` + `assets/js/leisure-proximity.js`) — proximity ordering + distance estimates on `/lazer/` and `/en/lazer/`; the service starts automatically and there is **no in-header control** since the 2026-11-05 cleanup (see the dedicated section below).

## Lazer location services (proximity ordering + distance estimates)

Progressive-enhancement feature on the Lazer archive only. `/lazer/` renders
**no location control**: the archive header is the shared archive header every
other listing page renders, and nothing is injected into it at runtime. The
service **starts by itself on page load** — one `getCurrentPosition()` call per
page load — so the browser's own permission prompt is the only interaction. A
visitor who allows it gets attractions ordered globally nearest-first, with an
estimated straight-line distance on each geolocated card; a visitor who declines
(or whose browser times out or cannot geolocate) keeps the server-rendered
order, the filters and the pagination untouched plus **one** friendly note.

The transient notes (the "Ordenado por proximidade" note and the failure message)
are inserted **directly above the results grid**, never inside `.page-header`, so
the archive header stays identical to every other archive header.

> **History.** Until 2026-11-05 the request was gated behind an in-header
> "Mostrar distância de mim" button. That button was removed as a UI cleanup and
> the automatic start keeps the feature working without any control — see
> the proximity opt-in control is gone; distance starts automatically.

**Files**

| File | Role |
|---|---|
| `assets/js/leisure-proximity.js` | Pure helpers: Haversine distance, locale-aware formatting, global ordering, geolocation outcome classification, batch cursor. Loaded only on the leisure archive; Node-testable (see `tests/js/test-leisure-proximity.mjs`). |
| `assets/js/main.js` → `initLeisureProximity()` | DOM orchestration: the automatic one-shot geolocation start, dataset fetch, atomic list swap, proximity batch loading, distance insertion, friendly failure message, scroll/focus preservation. The in-header opt-in control was removed on 2026-11-05; the service starts on its own. |
| `inc/leisure-location.php` | The two read-only REST endpoints, the shared query-args builder, the JS config payload and the `conexao-leisure-location` body class. |
| `inc/archive-query.php` → `conexao_leisure_archive_tax_query()` | The **single** interpreter of the Lazer county/category/attribute filters, used by both the archive query and the endpoints. |
| `inc/i18n.php` | The JS strings (failure message, distance template, proximity note, screen-reader announcement). `leisureDistanceControl`, `leisureLocationExplanation` and `leisureLocationLoading` remain in the catalogue — the control markup they labelled was removed on 2026-11-05 — and the retry label reuses the existing `retry` key. |
| `assets/css/leisure.css` | `.leisure-card-distance`, `.leisure-proximity-error`, `.leisure-proximity-note` (existing muted-text tokens; dark mode inherited). The `.leisure-proximity-control` / `.leisure-proximity-toggle` / `.leisure-proximity-explanation` rules were removed with the control on 2026-11-05. |

**Scope.** `initLeisureProximity()` returns immediately unless the page is the
leisure archive: it requires `window.ConexaoLeisureLocation` (injected by
`inc/assets.php` only when `is_post_type_archive('leisure')`) **and** the
`conexao-leisure-location` body class. No other page requests location.

**Permission experience.** The header renders no explanation and no control, so
the browser's own permission prompt is the only interaction: the archive starts
`navigator.geolocation.getCurrentPosition()` **once per page load** with
`{ enableHighAccuracy: false, timeout: 10000, maximumAge: 0 }` — approximate
precision (all a straight-line estimate needs) and a guaranteed-fresh fix, so a
reload after moving gets a new position. `watchPosition()` is never used and
there is no automatic retry loop (one attempt per page load; reloading is the
retry). A refusal leaves the page untouched.

If the browser cannot geolocate at all (`unsupported`) or the page is not a
secure context (`insecure`), the enhancement returns inert before any request can
be attempted — no prompt and no note.

**Display table.** Distances are straight-line (great-circle) estimates, never
road distance or travel time, and are rounded before the unit boundary is
applied:

| Distance | Display |
|---|---|
| below 1 km | metres, nearest 10 — `850 m de você` |
| 1 km – 10 km | kilometres, one decimal — `2,4 km de você` |
| 10 km and above | whole kilometres — `24 km de você` / `125 km de você` |

The unit symbols are identical in PT and EN; only the number
grouping/separator follows the active locale (`Intl.NumberFormat`). The label is
neutral (`%s de você`), so it never reads as a driving distance.

**Endpoint contracts** (public, read-only, no authentication required — they
serve public attraction data and accept no visitor coordinates):

`GET /wp-json/conexao/v1/leisure-coordinates`

| Param | Notes |
|---|---|
| `county`, `categoria`, `atributo` | The active Lazer filter state (same shapes the filter bar produces), normalised by the shared filter builder. |
| `lang` | Requested language slug, validated against Polylang's registered languages; falls back to the current/default language. |

Response: `{ lang, count, items: [ { id, lat, lng, index } ] }`, where `index`
is the **original archive position**, `lat`/`lng` are numbers or `null`
(attractions without coordinates are always included) and no editorial
provenance is present. The set mirrors the archive query exactly: published
`leisure` posts, the shared filter clause, the archive ordering and the B2
language scope.

`GET /wp-json/conexao/v1/leisure-cards?ids=1,2,3`

| Param | Notes |
|---|---|
| `ids` | Required. Comma-separated positive integers, de-duplicated, ≤ 50 (`conexao_leisure_location_max_batch()`). Invalid values answer **400**. |
| `county`, `categoria`, `atributo`, `lang` | Same as above; requested IDs outside the matching set are dropped. |

Response: `{ ids, count, html }`. `ids` is the requested order (filtered to the
matching set) and `html` is the server-rendered `template-parts/leisure-card.php`
markup for those IDs **in that order** — there is no second card renderer.
Drafts, private posts and other post types can never be returned. No new cache
is introduced: each request runs one bounded `posts_per_page => -1` ID query
(meta cache primed) over the matching set.

**Global sorting.** After a successful position, the complete dataset is sorted
by `sortByProximity()`: valid-coordinate attractions ascending by distance,
ties broken by the original archive index, then attractions without
coordinates appended in their original relative order. Nothing is removed. If
no attraction has coordinates the page keeps its default order.

**Infinite scroll integration.** `initInfiniteScroll()` gained a loader
indirection: a `null` loader is the original `/page/N/` behaviour (unchanged),
and proximity mode installs its own loader via
`grid.conexaoInfiniteScroll.takeOver()`. Both reuse the **same**
status/sentinel/observer UI, the same retry button and the same
end-of-results note. A generation counter discards an in-flight `/page/N/`
fetch that resolves after a proximity take-over, so server-ordered cards can
never be appended to a proximity-ordered grid. Proximity batches never
`pushState`; on activation the page URL is reset to the archive URL so no
misleading `/page/N/` URL is left behind.

**Transition.** The initial server-rendered cards stay visible and usable while
location, the dataset and the first batch load. The first batch is built in a
detached fragment and the grid is replaced only once it has been fetched and
validated (atomic — no partial or duplicated content). Scroll position and
keyboard focus are restored from an anchor captured before the swap.

**Failure handling.** A refused permission, an unavailable/timeout position, or a
dataset/first-batch failure shows ONE friendly, non-technical message
(`leisureLocationUnavailable` — "Não foi possível obter sua localização. Você
pode continuar explorando as atrações normalmente.") in a `role="status"`
`aria-live="polite"` region and never stacks a second message; the original
cards and the default infinite scroll are kept, so browsing never depends on the
permission. (The "Tentar novamente" relabel belonged to the removed control; the
retry label `retry` stays in the catalogue for a future trigger.) No technical
error is ever surfaced. A later batch failure keeps the already-loaded proximity
cards, shows the standard error/retry UI and leaves the cursor unchanged, so
retrying requests the identical slice — no skipped and no duplicated IDs.
Successfully activated proximity mode is never reverted.

**Privacy.** The visitor's coordinates live only in the
`initLeisureProximity()` closure. They are never sent to WordPress, never
stored (no cookie, no localStorage, no visitor meta) and never used as a query
parameter. The endpoints have no coordinate input. No analytics or tracking is
attached to them, and no precise coordinate is logged.

**Accessibility.** Distances are visible text (`2,4 km de você`); the failure
message is a `role="status"`/`aria-live="polite"` region and both transient notes
sit above the results grid (`<p>` before the card grid), so nothing is announced
from inside the header; a single `aria-live="polite"` region announces "Atrações
ordenadas por proximidade." once when proximity ordering activates. Focus inside
the list is preserved across the swap, individual distances are not announced,
and no animation is introduced (so `prefers-reduced-motion` needs no special
case). The "Ordenado por proximidade" note never appears when location is denied
or unavailable. The archive header contributes no interactive control (the
`<button>` opt-in was removed on 2026-11-05), so the Lazer header's focus order is
identical to every other archive header.


## Custom WordPress Integration

### `functions.php`

Key functionality includes:

| Function | Purpose |
|----------|---------|
| `conexao_theme_setup()` | Theme supports, nav menus, content width |
| `conexao_enqueue_scripts()` | CSS/JS asset loading |
| `conexao_content_archive_query()` | `pre_get_posts` — archive ordering and filtering; on `/eventos/` feeds the recurrence-aware ordered ID list from the event runtime (`Conexao_Event_Query` via `conexao_event_upcoming_ids()`) with `post__in` + `orderby post__in`, keeping pagination/load-more and the `?cidade=`/`?categoria=` filters intact; legacy date-meta path when the runtime is inactive |
| `conexao_event_upcoming_ids()` | Shared ordered upcoming/recurring event ID list (thin wrapper over the event runtime's `Conexao_Event_Query`; used by the archive, hero widget, homepage events section, 404 and landing pages) |
| `conexao_event_display_date()` | Card display date: next occurrence for recurring events, stored `_event_date` otherwise |
| `conexao_event_is_recurring()` | Whether an event is a weekly recurring series (thin wrapper over `Conexao_Event_Recurrence::recurrence_type()`; false when the runtime is inactive) |
| `conexao_event_recurrence_label()` | Concise Portuguese recurrence label: `Toda quarta-feira` (single day, full `-feira` form) / `Toda segunda e quarta`, `Toda segunda, quarta e sexta` (multi-day drops `-feira`); empty string for one-time events. ISO weekday numbers → names mapping only; never exposes CSV or meta keys |
| `conexao_event_recurrence_end()` | Validated series end date (Y-m-d) or null when open-ended (thin wrapper over `Conexao_Event_Recurrence::recurrence_end()`) |

**Recurrence presentation** (Step 4): event cards (`template-parts/event-card.php`)
show a concise label (`Toda quarta-feira`, or the suffix-less multi-day form
`Toda segunda e quarta`) and, when the series has an end date, a small uppercase
`até D MMM` range line. The `Hoje`/`Amanhã` chip for recurring events is decided
by `Conexao_Event_Recurrence::occurs_on_date()` (one-time events keep the raw
date comparison, so their output is unchanged). The compact homepage preview
(`template-parts/event-preview.php`) appends the same recurrence label to the
date/time meta line. All recurrence logic lives in the runtime class; templates
only map ISO weekday numbers to Portuguese names — raw CSV and meta keys never
reach the markup.
| `conexao_get_terms_for_post_type()` | Filter-context term resolution |
| `conexao_get_provider_categories()` | Dynamic provider category discovery. STAGE 9: the secondary `get_posts()` goes through the shared `conexao_b2_widen_query_args()` boundary, so an EN request widens the B2 `course_provider` query to `lang => en,pt` and the `/en/cursos/` filter bar renders (previously Polylang narrowed it to English, it matched zero PT providers and no bar appeared). Each row carries the canonical `name`/`slug` (unchanged, they drive the URL and the `?categoria=` meta_query) plus a presentation `label` |
| `conexao_homepage_query()` | Transient-cached homepage queries |
| `conexao_homepage_cache_invalidate()` | Transient invalidation on save |
| `conexao_relabel_posts_to_blog()` | Label override: "Posts" → "Blog" |
| `conexao_modify_primary_nav_items()` | Nav item insertion/removal (priority 20) |
| `conexao_normalize_primary_nav_sections()` | Nav binding + active state (priority 25) |
| `conexao_bind_section_object()` | Binds a nav section to its canonical object; page sections resolve the current language’s LINKED Polylang translation (so EN Jobs binds to `/en/empregos/`). The Jobs section is page-backed (`path = empregos`) because the `job` CPT has `has_archive = false` — see CONEXAO_BR_EN_NAV_LANGUAGE_CONTEXT_FIX_REPORT.md |
| `conexao_posts_page_url( $target_slug )` | Language-aware URL of the posts page (Blog). Returns a real linked translation when one exists, otherwise the language home + the posts page path (`/blog/` → `/en/blog/`) — the approved B2 destination. Blog is allowlisted in `conexao_b2_page_allowlist()`; once the linked EN posts page exists (Stage 5) the EN Blog is a real English archive |
| `conexao_resolve_posts_page_request( $query_vars )` / `conexao_mark_posts_page_query( $query )` | Stage 5: resolve the posts-page request in the REQUESTED language. The posts page path is shared by both languages, so WordPress' language-blind page lookup would return the Portuguese page for `/en/blog/`; the request filter hands WordPress the posts page of the current language, and the query filter restores posts-archive semantics (`is_home` + `is_posts_page`, no `page_id`) so pagination and `?categoria=` keep working. Default-language requests are untouched |
| `conexao_resolve_shared_slug_page_request( $query_vars )` | Resolves a **shared-slug page** request in the requested language. WordPress' `pagename` lookup is language-blind, so when the PT and EN records of one page deliberately share a `post_name` (`/empregos/` ↔ `/en/empregos/` and `/newsletter/` ↔ `/en/newsletter/`, the shape `/blog/` already used) it returns the PT record and the B1 rule 302s the EN URL back to PT. This hands WordPress the explicit `page_id` of the record in the requested language. No-op unless the request is a non-default language, the path is a single page slug held by **more than one** published page, and those two records are a **linked Polylang pair** — so a unique-slug page, a CPT slug, an unpaired duplicate and every Portuguese request are untouched. Gated by `tests/test-en-jobs-shared-slug.php`, alongside the plugin-side shared-slug permit contract `wp-content/plugins/conexao-en-translation/tests/test-shared-slug-newsletter.php` |
| `conexao_fix_nav_active_states()` | Active state conflict resolution |
| `conexao_popular_posts()` | "Mais Lidos" query (ranks by `_conexao_view_count` recorded in `inc/post-views.php`) |
| `conexao_latest_blog_posts()` | "Últimas novidades" homepage query — 3 newest Blog posts by publication date (transient-cached under `conexao_home_latest`) |
| `conexao_maybe_count_view()` / `conexao_record_view()` | Server-side view counting for "Mais Lidos" (see `inc/post-views.php`) |
| `conexao_sponsor_image_id()` | Resolves a Parceiro's canonical Imagem do Parceiro attachment ID with legacy fallbacks (mobile → desktop → logo → featured) |
| `conexao_sponsor_carousel_image()` | Builds the carousel slide's responsive `<img>` from the single canonical Parceiro image (same asset desktop + mobile) |
| `conexao_get_featured_sponsors()` | Featured Parceiros for the homepage carousel (transient-cached) |
| `conexao_sponsor_archive_ordered_ids()` | Ordered Parceiro post IDs for `/apoiadores/` (same `_sponsor_display_order` field as the hero; no-order supporters newest first; applied via `post__in` + `orderby => post__in` to the whole set — the directory is a single page, so no page-local slice exists) |
| `conexao_sponsor_contact_rows()` | Merges `_sponsor_link` + `_sponsor_contacts` into ordered, deduplicated display rows for the detail page |
| `conexao_contact_label()` / `conexao_contact_icon()` | Frontend label + inline-SVG icon per contact type (reuses existing brand paths) |
| `conexao_customize_register()` | Customizer sections (colors, social, hero [title/subtitle only], footer) |
| `conexao_accent_insensitive_posts_search()` / `conexao_accent_insensitive_posts_orderby()` | `posts_search` / `posts_search_orderby` filters — makes the main public search accent-insensitive over post_title, post_excerpt and post_content via an explicit `COLLATE utf8mb4_unicode_ci` on each LIKE comparison (see `inc/search.php`) |

### Image Sizes

| Size | Width x Height | Crop |
|------|---------------|------|
| `conexao-card` | 400 × 300 | Hard |
| `conexao-hero` | 1200 × 600 | Hard |
| `conexao-thumb` | 200 × 150 | Hard |
| `conexao-event-banner` | 640 × 360 | Hard |
| `conexao-provider-logo` | 320 × 180 | Soft |
| `conexao-job-portrait` | 1080 × 1920 | Soft |

**Responsive `sizes` hints (below-the-fold cards).** Templates that render
card thumbnails pass an explicit `sizes` attribute matched to the actual
rendered card width, instead of relying on WordPress's default
`(max-width: Wpx) 100vw, Wpx` hint. The default hint makes DPR-2 browsers
compute a needed width larger than the hard-cropped derivative, causing the
browser to download the uncropped full-size original (for event images this
was a multi-hundred-KiB portrait source displayed inside a 16:9 card).
Current hints:

- `event-preview-img` (homepage "Próximos Eventos"):
  `(max-width: 480px) 76px, (max-width: 768px) 92px, 320px` — capped at 320px
  so the DPR-2 need stays ≤640 device px and the browser always picks the
  640×360 `conexao-event-banner` crop.
- `event-card-banner-img` (`event-card.php`):
  `(max-width: 768px) 85vw, 320px` — same 640px-ceiling rationale.
- Featured article (`front-page.php`): `(max-width: 1024px) 92vw, 66vw`.
- Featured sidebar cards (`front-page.php`): `(max-width: 768px) 92vw, 380px`.

All below-the-fold card images keep `loading="lazy"`; the Hero `<picture>`
stays eager with `fetchpriority="high"`.

The `conexao-job-portrait` size is used by the Empregos (Jobs) artwork: the job

single template (`single.php`, job branch) and the `/empregos/` Jobs Landing
page (`page-empregos.php`). Job/landing artwork is authored vertically for
Instagram Stories (9:16 preferred, 2:3 acceptable); the soft crop fits the
image inside the box without cropping, so portrait compositions are preserved
in full and legacy landscape images render at their own natural ratio (never
distorted). Sources already smaller than the box fall back to the original
file, so existing Jobs need no thumbnail regeneration. Editors see a format
hint under the Featured Image box via the `admin_post_thumbnail_html` filter:
`conexao_job_featured_image_hint()` (jobs) and
`conexao_empregos_featured_image_hint()` (landing page).

### Empregos Landing page (`page-empregos.php` + `inc/empregos-landing.php`)

The `/empregos/` URL is a normal WordPress page (the `job` CPT archive is
disabled; single job posts keep their `/empregos/{slug}/` URLs). The page is
rendered by `page-empregos.php` as a clean information hub:

```
Empregos
  ↳ Portrait image   (featured image — conexao-job-portrait, Instagram-style)
  ↳ Jobs information (editable page body)
  ↳ Instagram / county guidance
  ↳ [ Ver vagas no Instagram ]  (optional; hidden when no link is set)
  ↳ Oportunidades de emprego  (unified opportunities directory)
```

- **Editing**: everything is managed from wp-admin (Páginas → Empregos): title,
  portrait featured image, body content, plus the optional CTA link.
- **CTA link**: `inc/empregos-landing.php` registers the `_empregos_link` page
  meta and renders a minimal "Jobs — Link" metabox. The button label is
  "Ver vagas no Instagram". When the URL is empty the button is not output at
  all; when external it opens in a new tab.
- **«Vagas» / “Openings” preview section — removed (rendering only)**: the
  Stage 6 section that listed the `job` records on the landing pages is **no
  longer rendered, in either language** (both landings share this template, so
  `/empregos/` and `/en/empregos/` are covered by the same removal; the page now goes
  straight from the Instagram CTA to the unified opportunities directory).
  Nothing was deleted: the job records stay in the database, the language-aware
  query `conexao_empregos_current_jobs()` (`inc/empregos-landing.php`) — the
  published jobs in the current language (PT jobs on `/empregos/`, EN jobs on
  `/en/empregos/`, plus the approved B2 set while a job remains untranslated; never
  both languages of one identity), with a language-scoped transient flushed on
  job save/delete — is retained and still exercised by
  `tests/test-job-en-translation.php`, and the section styles stay in `main.css`
  (`.empregos-jobs*`). Restore the section by re-adding the rendering block; see
  the comment in `page-empregos.php`.
- **Breadcrumb language awareness (Stage 6)**:
  `conexao_empregos_page_url()` returns the linked translation's URL on a
  non-default-language request (the EN Jobs crumb on an EN job detail points at
  `/en/empregos/`, not `/empregos/`); on Portuguese it is byte-identical to before.
- **Layout/CSS**: `main.css` — desktop uses a two-column portrait+text grid;
  mobile (≤768px) stacks into a single natural column. Colours come entirely
  from the design-system tokens, so light and dark mode are automatic.

#### Bilingual content standard (Stage 8)

`/empregos/` and `/en/empregos/` are rendered by the SAME template from the SAME
data, and every user-facing string is resolved for the requested language. The
Jobs page is the reference implementation of the bilingual standard (the Blog
established it); the design, layout, components and filter values are identical
in both languages.

| Layer | Where it is resolved | Rule |
|---|---|---|
| Page body | The linked EN page record (the `en-page` / `en-blog-page` / `en-jobs-page` stage data of `conexao-en-translation`) | Real English content in a real translation record — never a template hardcode. The PT page is never written (PT gate `pt_changed = 0`). |
| Job records | `conexao_empregos_current_jobs()` (Polylang) | Language-aware job listing: EN record when published and linked, otherwise the approved B2 set; one identity is never shown twice and translated/untranslated content is never mixed. **Not rendered on the landing since the Stage 6 «Vagas»/“Openings” preview section was removed** (rendering only — the query, the records and the CSS are retained). |
| Work areas | `Conexao_Data_Model_Agency::job_types()` | The canonical **keys** are the language-neutral filter identity (`?area=warehouse`); only the **labels** are gettext-wrapped. Desktop and mobile read the same array, so their wording cannot diverge. |
| Locations | `conexao_recruitment_agency_location_display()` | Real Irish place names are byte-identical in both languages; only the generic coverage words (`Nacional` → "Nationwide") and the country exonym (`Irlanda` → "Ireland") are UI labels. An unrecognised value is returned exactly as stored. |
| Employer descriptors | `conexao_permit_employer_sector_display()` / `…_roles_display()` | Authored free text is normalized to a canonical key, then rendered through gettext. Unknown values pass through unchanged; the stored data and the Portuguese page are never modified. |
| UI chrome | gettext (`languages/en_US.po`) | Filter labels, result count, empty states, warnings, CTA and every accessibility string. Official names, URLs, phone numbers, place names, years and the `Employment Permit` / `Department of Enterprise` references are never translated. |
| Dates | `conexao_localized_date_format()` (`option_date_format`) + `conexao_localize_post_date()` (`get_the_date`) | The site's Portuguese `date_format` embeds the literal `de` connectors, so the locale switch alone produced `25 de August de 2026`. The format is now resolved per language through the catalog; the default language is byte-identical. |
| Read time | `conexao_reading_time_text()` | Existing gettext plural (`_n`), no manual language branch. |
| Content-type labels | `conexao_content_type_label()` (2026-09-27) | `register_post_type()` labels are **literal strings** and WordPress never translates them, so a template echoing `$post_type_object->labels->singular_name` shows the Portuguese label on every language (this is how "Guia Prático" leaked onto `/en/`). This helper runs the registered label through gettext with the theme domain and falls back to the registered label when no catalogue entry exists, so no post type can lose its label. Presentation layer only — the CPT registration is never modified, so wp-admin, REST and the pt_BR source of truth are untouched. PT is byte-identical because `pt_BR` is an identity catalogue. Distinct from `conexao_cpt_label()` (`inc/seo/schema.php`), which returns **plural** labels for SEO breadcrumbs. |

Filter **values** are never translated: `?area=warehouse`, `?contrato=temporario`,
`?localizacao=nacional`, `?tipo=agency` are stable slugs in both languages, and
only the visible label changes.

Verification:

```bash
php wp-content/themes/conexao-br-irlanda/tests/test-jobs-en-language.php   # source-level contract
python3 scripts/jobs-en-language-verify.py --base http://localhost:8080   # rendered output
```

### Employment Opportunities data + filter layer (`inc/employment-opportunities.php`)

Shared module backing the unified /empregos/ directory. It gives every
employment resource one normalized representation with a canonical
`resource_type`, plus the unified directory's filter state:

- `agency` — the `recruitment_agency` CPT. Normalizing reuses the existing
  helpers (areas from `_agency_job_types` canonical keys via
  `conexao_recruitment_agency_area_keys()`, locations via the
  `conexao_recruitment_agency_locations()` registry, `temporario`/
  `permanente` from the flag booleans, `licensing_status` = `'licensed'`
  only when `_agency_wrc_licence` is present). Displayability follows the
  existing render rule (no `_agency_website` → no item).
- `public_sector` — `conexao_public_sector_jobs()`. No areas/locations/
  contract values are invented.
- `permit_history` — the `permit_employer` CPT. `has_permit_history` comes
  exclusively from `_employer_permit_status` via
  `conexao_permit_employer_status()`: `verified` AND `exception` are TRUE
  (both mean verified HISTORICAL DETE evidence; an exception record only
  adds the employer's current-position statement), `unverified` is FALSE.
  It never means "currently sponsoring" and no separate sponsor flag
  exists. Employers carry no areas/contract/licensing data and their
  free-text `_employer_location` stays a display string in `meta`.

Common item shape: `key` (`{type}:{ID|slug}`, unique — the collection
deduplicates), `title`, `url`, `resource_type`, `areas`, `locations`,
`contract_types`, `has_permit_history`, `description`, `phone`,
`licensing_status`, `meta` (per-type card-UI display data), `_source`
(original WP_Post/array). Fields without meaning for a type stay empty.

API: `conexao_employment_opportunities( $resource_types = array() )` (shared
collection, agency order), `conexao_employment_opportunities_filtered(
$area, $location, $contrato, $tipo = '' )` (AND logic — agency matching
delegates to `conexao_recruitment_agency_matches_filters()`, non-agency
items never match a non-empty area/location/contrato filter), the three
`conexao_employment_opportunity_from_*()` normalizers, and
`conexao_employment_opportunities_filter_state()` — the unified directory's
single filter entry point. It reads `?tipo=` (validated against the
canonical `conexao_employment_opportunity_types()`; `permit_history`
additionally requires the structured `has_permit_history` flag), the
existing `?area=`/`?localizacao=`/`?contrato=` dimensions (validated and
matched exactly like the agency directory, so existing URLs keep working),
derives the option lists from the displayable collection (area/location/
contract options only where structured data exists — the agencies), and
returns the filtered items plus all option lists for the template.


### Search (`inc/search.php`)

Makes the main public search accent-insensitive while preserving WordPress's
native search behavior (same WHERE clause over `post_title`, `post_excerpt`
and `post_content`, same relevance ordering). Stored content is never modified —
e.g. a page titled "Benefícios" stays "Benefícios"; it is the comparison
expression that changes.

The `posts_search` (WHERE) and `posts_search_orderby` (relevance ranking)
filters rewrite each search `LIKE` comparison so **both sides** are first
re-interpreted as raw bytes (`USING binary`) and then as utf8mb4, compared
under an explicit accent-insensitive collation at query time:

```sql
CONVERT(CONVERT(wp_posts.post_title USING binary) USING utf8mb4)
  COLLATE utf8mb4_unicode_ci
  LIKE CONVERT(CONVERT('%beneficios%' USING binary) USING utf8mb4)
```

`utf8mb4_unicode_ci` is the project's configured collation (see `compose.yaml`
`WORDPRESS_DB_COLLATION`) and is accent-insensitive for all Portuguese
characters (á, à, â, ã, ä, é, ê, í, ó, ô, õ, ö, ú, ü, ç and uppercase). It is
universally available (MySQL 5.6+/8.x, MariaDB).

**Why both sides go through `USING binary` — production root cause.** The
production WordPress.com host declares the `wp_posts` columns as latin1
(UpdraftPlus dumps: `DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci`; see
`scripts/restore-updraft-db.sh`) while the stored bytes are genuine UTF-8
("Saúde" = `5361C3BA6465`), and the WordPress connection itself uses latin1.

History of the three implementations:

1. Bare `wp_posts.post_title COLLATE utf8mb4_unicode_ci` → MySQL rejected the
   whole query (`ERROR 1253: COLLATION 'utf8mb4_unicode_ci' is not valid for
   CHARACTER SET 'latin1'`), WordPress swallowed the error, and every `?s=`
   search returned an empty result set — even ASCII terms such as `dublin`.
2. Single-sided `CONVERT(wp_posts.post_title USING utf8mb4)` → the COLLATE
   became valid, but `CONVERT` converts **from the declared charset
   (latin1)**, re-encoding the already-UTF-8 bytes into mojibake
   ("SaÃºde"), so unaccented patterns *still* never matched. Production kept
   returning results only for ASCII-only text.
3. Current two-sided byte re-interpretation (above): `USING binary` is
   byte-transparent, so the second `CONVERT` re-interprets the *stored/sent*
   bytes as utf8mb4 — the exact text — on both the column and the pattern
   literal (which is also sent as UTF-8 bytes over the latin1 connection).
   Verified against a byte-faithful production copy with a latin1 session:
   `saude` → 27 SQL matches (plain `LIKE`: 1), accented `saúde` → 5, and full
   front-end search works (`scripts/charset-migration/artifacts/
   search-fix-*`). The expression is also a no-op wrapper on utf8mb4 columns
   + utf8mb4 connections, so it behaves identically before and after any
   future storage migration.

- Scope: main public search only (`is_search` + `is_main_query`, not in
  `is_admin()`). Archive filters, the event importer's `_event_status` gating,
  admin searches and secondary `WP_Query` searches are untouched.
- The `?s=` search URL is preserved — no custom endpoint, no JS filtering, no
  external search service.
- The transformation is idempotent (safe against re-entry) and only touches
  `wp_posts.{post_title|post_excerpt|post_content}` immediately before a
  `(NOT )?LIKE`, so single terms, multiple terms, quoted phrases, exclusion
  terms and the native relevance ordering all behave exactly like WordPress
  native search, just accent-insensitive.
- Performance: a single `preg_replace` on a short SQL fragment per search
  request — no extra DB queries and no PHP loop over posts. Native search uses
  a leading-wildcard `LIKE` (no index possible), so the `CONVERT` wrapper adds
  no meaningful overhead.
- The collation is overridable via the `conexao_search_collation` filter.

### Parceiros Directory (`/apoiadores/` in `archive.php` + `single-sponsor.php`)

Intentionally simple partner showcase — no search, no category filters, no user-facing sort controls (the partner count is small; browsing cards IS the experience). The card order is NOT publication date: **`/apoiadores/` follows the same editor-curated ordering as the homepage Featured Parceiros carousel** — "Ordem de exibição" (`_sponsor_display_order`) ascending first, then supporters without an order value newest published first. Editing the field in wp-admin moves a supporter immediately; no code change is required for new supporters (they land in the second group at the right position automatically). **The directory is a single page**: the whole ordered set is rendered at once and no pagination is generated (see the archive bullets below), so growing the partner count can never hide a supporter behind a second page.

**Archive (`archive.php`, sponsor branch):**
- Header: shared `archive-header.php` with eyebrow "Parceiros da Comunidade" (complements the h1 "Parceiros" instead of repeating it), title, and description "Conheça os negócios que apoiam a comunidade brasileira na Irlanda." (from `conexao_archive_description()` in `inc/seo/titles.php`).
- Ordering: `conexao_sponsor_archive_ordered_ids()` (`inc/sponsors.php`) computes the full ordered post-ID list — supporters with `_sponsor_display_order` first (ascending; ties by title ascending, then post ID — same tiebreaker the homepage carousel uses), then supporters without a value by `post_date` DESC (newest first, post ID DESC tiebreak). The main query is fed this list via `post__in` + `orderby => post__in` (the same mechanism the events archive uses), so the editor-curated global order is the rendered order. Numeric `0` is a valid order value, never treated as empty.
- Single page (no pagination): the sponsor branch of `conexao_content_archive_query()` (`inc/archive-query.php`) sets the WordPress unlimited-result configuration on the archive's own main query (`posts_per_page = -1` + `nopaging = true`, never a magic page size) for every non-feed request. Every published Parceiro therefore renders on `/apoiadores/`, the shared `template-parts/pagination.php` component renders nothing (the query reports one page), and there is no Next/Previous, numbered or load-more control. `/apoiadores/page/N/` (N > 1) has no view and keeps returning **404** (`conexao_sponsor_archive_no_paged_view()`, `template_redirect`); `/apoiadores/feed/` keeps the WordPress `posts_per_rss` contract. The same query layer serves `/en/apoiadores/`. Regression proof: `tests/test-sponsor-archive-single-page.php`.
- Cards reuse the shared `archive-card` in `archive-grid` (3 columns desktop → 1 mobile), plus:
  - Portrait image: `conexao_sponsor_carousel_image()` (canonical "Imagem do Parceiro", sponsor title as alt fallback) in a 3:4 `object-fit: contain` frame (`.post-type-archive-sponsor` rules in `main.css`) — lazy-loaded, srcset/sizes/width/height, never cropped or stretched.
  - Lightweight body: optional category pill, business name (the title link carries the accessible name), trimmed excerpt (omitted when empty), and an `archive-card-cta` link ("Conhecer o Parceiro") — a real link to the Parceiro detail page, independently clickable and keyboard/touch accessible without JavaScript, pinned to the card bottom via `margin-top: auto`).
  - Internal navigation only: `.archive-card--clickable` affordances are a right-arrow image chip and title arrow (`→`) — NOT an external-link icon — because the card opens the Parceiro detail page where description and every configured contact channel live. No contact buttons on the card.
- Empty state (`content-none.php` sponsor branch): "Nenhum parceiro cadastrado ainda." / "Em breve, novos negócios estarão apoiando nossa comunidade."

**Detail page (`single-sponsor.php`):** unchanged structure — portrait image (LCP, eager) → name → category/county → description → "Entre em contato" buttons rendered ONLY for configured channels (via `conexao_sponsor_contact_rows()`, which folds in the legacy `_sponsor_link` website first). Dark mode and mobile behavior are token-driven (see `assets/css/sponsor.css` and the "Parceiro single" section of `dark-mode.css`).

**Deliberately out of scope:** search, user-facing filters/sort controls, contact buttons on cards, pagination (the directory is one page by design), and any directory navigation — do not add them while the partner count is small. (The card ORDER is editor-controlled via "Ordem de exibição", as documented above; "sorting" here means visitor-facing sort widgets.)


### Post views / "Mais Lidos" (`inc/post-views.php`)

Records one view per front-end content page load into the `_conexao_view_count`
post meta. The homepage "Mais Lidos" sidebar (`front-page.php`) ranks content
by that meta via `conexao_popular_posts()` (`ORDER BY meta_value_num DESC`,
single indexed meta query, `no_found_rows`, transient-cached under
`conexao_home_popular` for 5 minutes and invalidated on save/delete).

Design constraints:

- **Server-side only** — no AJAX beacon, no third-party script, no extra
  homepage query. The sole cost is one indexed postmeta `UPDATE` per content
  page view, performed atomically (`meta_value = meta_value + 1`) so
  concurrent requests never lose an increment; the meta row is inserted only
  on the first view (`add_post_meta` with unique key).
- **One increment per request** — `is_main_query()` plus a per-request static
  flag guarantee secondary `WP_Query` calls and repeated hooks never
  double-count.
- **Scope** — "Mais Lidos" is an informational-content ranking: **Blog
  (`post`) + Guias (`guide`) only**. Events, jobs, apoiadores, cursos and
  lazer are never counted or ranked, even when they have higher view counts.
  The scope lives in `conexao_view_count_post_types()` and is shared by both
  the counting gate and `conexao_popular_posts()`.
- **Inflation guards** — admin/AJAX/cron/REST requests, previews, feeds,
  embeds, logged-in users and common bots/crawlers (user-agent hint list) are
  not counted. Re-fetching a page counts as a genuine view (standard
  server-side behavior) — no aggressive bot infrastructure.
- **Freshness** — the ranking refreshes at most 5 minutes after new views
  (transient TTL); no per-view invalidation, so the homepage keeps hitting
  the cache between refreshes.

Content without any views yet falls back to "recent content" (date DESC), so
the section always renders even before view data accumulates.

### SEO (`inc/seo.php`)

Handles titles, meta descriptions, canonical URLs, Open Graph, Twitter Cards, schema.org (WebSite, Organization, Article, Event, JobPosting, sponsor), breadcrumbs, XML sitemap (`/sitemap.xml`), robots.txt, and legacy/English-to-Portuguese 301 redirects. Query-string pagination on static pages (`?pagina=N` with N > 1 — the unified /empregos/ directory) is noindexed and canonicalizes to the base page, exactly matching the `is_paged()` treatment of `/page/N/` archives. The theme's canonical is the ONLY canonical on the page: WordPress core's `rel_canonical()` is removed (`remove_action` in `inc/seo/canonical.php`) because otherwise singular pages emitted a second, unnormalized canonical tag alongside the theme's.

Breadcrumb hierarchy (`conexao_seo_breadcrumb_data()`), rendered by `header.php` via the shared `conexao-breadcrumbs` component and reused for the `BreadcrumbList` schema (single source, no duplicate markup):

- Blog archive `/blog/` (incl. `?categoria=` filtered views): Início → Blog (current page).
- Blog single: Início → Blog (`/blog/` posts page) → Category (native `category` taxonomy, i.e. `/category/{slug}/` — the `?categoria=` filter is only used by the archive UI) → Post title. With multiple categories, the first term returned by `get_the_terms()` (ordered by name) is used.
- Other CPT singles: Início → CPT archive → `conexao_category` term (when present) → `conexao_county` term for events/apoiadores → title.
- **Guides (`guide`)**: the `conexao_category` crumb links to the EXISTING filtered Guias archive (`/guias/?categoria=<slug>` — the same tax_query the archive filter bar applies), built through the shared `conexao_get_guide_category_url()` helper. It never links to the taxonomy term archive (`/categories/<slug>/` would 301 to the standalone `/<slug>/` static page, e.g. `/moradia/`). Multiple categories: first term returned by `get_the_terms()` (ordered by name) is used, the same deterministic rule applied before.

### Navigation Logic

The primary navigation is dynamically modified at render time:

1. Remove "Notícias" items
2. Change "Home" label to "Início" (Portuguese) / "Home" (English)
3. Insert fallback "Blog" item immediately before "Contato"
4. Insert "Cursos" before "Empregos"
5. Ensure Lazer section exists
6. Bind each item to its canonical WordPress object
7. Fix active-state conflicts via URL pattern matching

Canonical order: Início, Apoiadores, Guias, Eventos, Cursos, Lazer e turismo, Empregos, Blog, Contato.

The Blog item is language-aware: it resolves to `/blog/` on Portuguese and to `/en/blog/` on English (an approved B2 destination — the posts page has no EN translation, so `/en/blog/` renders the Portuguese posts under the English shell instead of redirecting back to `/blog/`). See CONEXAO_BR_ENGLISH_BLOG_NAVIGATION_FIX_REPORT.md.

The stored menu order is the WordPress-native `nav_menu_item` `menu_order` (desktop and mobile share the same `primary` menu, so one order covers both); see `scripts/reorder-primary-menu-blog-apoiadores.php`.

Note: "Irlanda" is intentionally NOT a navigation item. The /irlanda/ page remains published and directly accessible; it is simply not linked from the main navigation (desktop and mobile share the same `primary` menu). See `scripts/remove-irlanda-menu-item.php` for removing any legacy "Irlanda" item from an existing menu.

Note: "Sobre Nós" is intentionally NOT a navigation item either. The /sobre-nos/ page remains published and directly accessible at /sobre-nos/; it is simply not linked from the main navigation (desktop and mobile share the same `primary` menu). See `scripts/remove-sobre-nos-menu-item.php` for removing any legacy "Sobre Nós" item from an existing menu.

Menu selection under Polylang: the header menu resolves through Polylang's per-language `nav_menus` option (see `scripts/assign-polylang-nav-menus.php` for PT and `scripts/create-en-primary-menu.php` for the EN "Main Menu" mirror; docs/routing.md §Navigation Architecture). The render-time nav layer is language-aware (language-resolved archive/page destinations, language-scoped active states), so both languages render their own curated menu. Both header `wp_nav_menu()` calls use the canonical fallback `conexao_safe_nav_menu_fallback()` (`inc/navigation.php`) — never `wp_page_menu`'s automatic page list. When the `primary` location has no valid menu for the current language (Polylang nullifies the location to `0` when its per-language `nav_menus` option has no entry), the fallback renders the theme's own canonical nine sections via `conexao_canonical_primary_nav_order()` / `conexao_canonical_primary_nav_items()`, bound through the same `conexao_primary_nav_sections()` engine and shaped by the same `conexao_normalize_primary_nav_sections()` pass the stored menu uses. The header therefore stays navigable, and the fallback only ever runs when no menu was found at all — it never overrides a wp-admin-managed menu.

### Language switcher exposure flag

`CONEXAO_LANGUAGE_SWITCHER_ENABLED` is a **UI exposure** flag. It controls only
whether the PT/EN language switcher is rendered; it does **not** control
English.

| Item | Value |
|---|---|
| Constant | `CONEXAO_LANGUAGE_SWITCHER_ENABLED` (defined in `functions.php`, guarded by `! defined()` so `wp-config.php` can override) |
| Shipped default | `true` |
| Reader helper | `conexao_is_language_switcher_enabled()` — `inc/i18n/switcher.php` |
| Visibility condition | The single `if ( ! conexao_is_language_switcher_enabled() ) { return; }` inside `conexao_language_switcher()` |
| Call sites | `header.php` desktop (`context => desktop`) and mobile drawer (`context => mobile`) — both go through that one shared renderer, so there is deliberately **no** separate desktop/mobile flag |
| Gate | `tests/test-language-switcher-flag.php` (permanent gate, runs in `./scripts/run-tests.sh`) |

The switcher is **enabled by default**.

**To disable:** change `CONEXAO_LANGUAGE_SWITCHER_ENABLED` from `true` to
`false` in `functions.php` (or define the constant earlier, e.g. in
`wp-config.php` — the definition is guarded by `! defined()`). That single
value is the whole action — no template, Polylang, routing, redirect, content
or database change is required. The switcher's data layer
(`conexao_language_switcher_data()` and `conexao_language_switch_url()`) is
deliberately left intact while disabled, so the markup — PT current-language
indicator, EN link, EN destination, `hreflang`, `lang` and the ARIA
attributes — returns unchanged when the value is flipped back.

While the flag is `false` the switcher is **absent from the rendered HTML**, not
merely hidden: the container, its items and its ARIA markup are all omitted, so
no empty `<div class="language-switcher …">` and no orphaned
`role="group"` / `aria-label="Idioma do site"` are left behind.

**Unaffected by the flag** (this is exposure only, not a language change):
English content, Portuguese content, Polylang configuration and language
registrations, PT↔EN translation relationships, `/en/` and PT routes, canonical
URLs, `hreflang`, rewrite rules, redirects, navigation destinations, the
translation engines, language detection and URL generation. Direct `/en/` URLs
keep working exactly as before.

## Performance Optimizations

- Emoji script/style removal
- wp-embed script deregistration
- Block library CSS selectively dequeued (only loaded on pages using blocks or shortcodes)
- REST API link removal from `<head>`
- Homepage queries cached as transients (5 min, invalidated on save) — including the "Últimas novidades" Blog query (`conexao_home_latest`)
- CSS asset versioning via `filemtime()`
- Lazy loading on content images
- Fetchpriority="high" on hero image (LCP)

## Runtime Architecture (Stage F)

Since Stage F the theme runtime is **loader + focused modules**. `functions.php`
is a **loader only**: theme constants plus explicit `require_once` statements in a
documented, deterministic order. It contains no application or business logic.

```text
functions.php              # LOADER ONLY: constants + require_once
inc/
├── i18n.php               # repository locale foundation (conexao_current_locale())
├── i18n/                  # language policy (was inc/polylang.php)
│   ├── guard.php          # Polylang capability, translated types/taxonomies, language-home declaration
│   ├── locale.php         # locale + language-slug resolution
│   ├── urls.php           # language-aware URLs, archives, language-scoped cache key
│   ├── terms.php          # translated category/tag resolution
│   ├── fallback.php       # B2 (PT fallback) policy
│   ├── hreflang.php       # hreflang data + canonical bridge
│   └── switcher.php       # language switcher data + renderer (UI exposure flag)
├── rest-language.php      # bilingual REST contract (unchanged, single owner)
├── seo/                   # SEO (was inc/seo.php)
│   ├── titles.php         # <title> + archive headings
│   ├── meta.php           # meta description + inLanguage
│   ├── canonical.php      # canonical link + rel_canonical removal
│   ├── hreflang.php       # hreflang <link> output
│   ├── open-graph.php     # og:/twitter: + social image alt
│   ├── robots.php         # per-page noindex + robots.txt
│   ├── schema.php         # JSON-LD + breadcrumbs
│   ├── sitemap.php        # XML sitemap
│   ├── redirects.php      # legacy/EN->PT/missing-translation redirects
│   └── related.php        # SEO related-content queries
├── setup.php  assets.php  performance.php  cache.php
├── content.php  queries.php  archive-query.php  b2-fallback.php
└── <domain>.php  admin.php  archive-filters.php  customizer.php
    events.php  leisure.php  navigation.php  shortcodes.php  sponsors.php  ui.php
    + the pre-existing domain modules (empregos-landing, job-resources,
      recruitment-agencies, permit-employers, employment-opportunities,
      post-views, search)
```

**Ownership rules**

| Concern | Owner |
|---|---|
| Loader + theme constants | `functions.php` (nothing else) |
| Locale foundation | `inc/i18n.php` (single implementation of `conexao_current_locale()`) |
| Language policy (Polylang) | `inc/i18n/*` — never re-implemented elsewhere |
| Bilingual REST contract | `inc/rest-language.php` (untouched by Stage F) |
| SEO output | `inc/seo/*` exclusively |
| Front page / 404 transients | `inc/cache.php` (language-scoped keys unchanged) |

`inc/i18n.php` and `inc/i18n/` are distinct on purpose: `inc/i18n.php` is the
repository locale foundation; `inc/i18n/*` is the Polylang/language policy layer
that hooks *into* it. The foundation is never duplicated.

**Load order.** The loader order reproduces the original `functions.php` source
order, so hook registration order — and therefore runtime behaviour — is
unchanged. Two constraints are load-bearing: `inc/i18n.php` must load first (its
locale correction applies to everything after it), and `inc/i18n/` must load
before `inc/rest-language.php` and `inc/seo/`, which call the language helpers.

**Conventions.** Explicit `require_once` only — no autoloader, no namespaces, no
PSR-4. Every runtime module starts with the standard docblock and the
`defined( 'ABSPATH' ) || exit;` guard. Public `conexao_*` function names and the
existing filter/action surface are stable; Stage F relocated code, it did not
redesign the API. Target module size is ≤ ~400 lines, but a cohesive module that
runs slightly over is preferred over an artificial split.

## Dependencies

- `conexao-data-model` (CPTs and taxonomies)
- `conexao-content` (shortcodes used in page content)
- `conexao-admin-ux` (status meta, editor enhancements)
- `conexao-event-runtime` (event meta, `conexao_town`, `_event_status` filtering via `pre_get_posts`)

## Files to Inspect First

- `functions.php` — **loader only**: theme constants + `require_once` of the
  `inc/` modules in the documented order (see §Runtime Architecture)
- `inc/i18n/` — language policy: guard, locale, URLs, terms, B2 fallback,
  hreflang, switcher (was the single `inc/polylang.php`)
- `inc/seo/` — the complete SEO layer: titles, meta, canonical, hreflang, Open
  Graph, robots, schema, sitemap, redirects, related (was the single `inc/seo.php`)
- `inc/rest-language.php` — bilingual REST contract (Stage 4.1): `?lang=pt|en`
  collection filtering, the `conexao_language` record field, detail language
  rules and the REST event-status gate; verified by
  `tests/test-stage41-rest-language.php` and
  `scripts/verify-rest-english.py` (see docs/routing.md §English rollout state)
- `front-page.php` — homepage template
- `archive.php` — shared archive template
- `single-leisure.php` — leisure detail template
- `single-sponsor.php` — Apoiador detail template (description + contacts)
- `tests/test-leisure-related-events.php` — Phase 3C related-events helper tests (run: `docker compose exec wordpress php /var/www/html/wp-content/themes/conexao-br-irlanda/tests/test-leisure-related-events.php`)
- `tests/test-leisure-attribute-normalization.php` — leisure attribute environment normalization tests (`Interior + exterior` suppresses redundant `Interior`/`Exterior`, including the legacy-meta fallback; card renders through the shared helper; run: `docker compose exec wordpress php /var/www/html/wp-content/themes/conexao-br-irlanda/tests/test-leisure-attribute-normalization.php`)
- `tests/test-leisure-card-excerpt-language.php` — Stage 7 leisure card-description language selection (`conexao_leisure_card_excerpt()`: PT unchanged, EN translation via `_leisure_excerpt_en`, B2 fallback when absent; renders the real card template part in each language; rollout-engine invariants: preview/drift-refusal/idempotency/remove rollback; run: `docker compose exec wordpress php /var/www/html/wp-content/themes/conexao-br-irlanda/tests/test-leisure-card-excerpt-language.php`)
- `tests/test-language-switcher-flag.php` — language-switcher exposure gate. Proves the ENABLED shipped default renders the real switcher in both header contexts through one shared renderer (container, PT current-language indicator, EN link and destination, `hreflang`, `lang`, ARIA, no duplicate controls), that desktop and mobile share the single `CONEXAO_LANGUAGE_SWITCHER_ENABLED` flag with no separate desktop/mobile flag and no duplicated visibility condition, and that the flag writes no rewrite rules and leaves language-URL, hreflang, canonical and Polylang registrations untouched. The DISABLED state is proven in a child process that pre-defines the same constant as `false`: it asserts no switcher markup is emitted at all (count 0 for the container, `--desktop`, `--mobile` and items, with no orphaned ARIA and nothing merely CSS-hidden) and that the data layer still resolves both languages, so flipping that one value removes or restores the switcher (run: `docker compose exec wordpress php /var/www/html/wp-content/themes/conexao-br-irlanda/tests/test-language-switcher-flag.php`)
- `assets/js/main.js` — frontend JavaScript
## UI convergence Phase 1 (T1.1–T1.5, 2026-10-03)

The first controlled convergence phase of the UI work (Direction A,
"Converged Minimal"). It fixed two real defects and enforced the existing
design system; it did not redesign anything. **The rules below are the current
visual contract** — they are normative, not a record of a past stage.

### `/empregos/` — the grid follows the media, not an assumption (T1.1 / D1)

`.empregos-landing` is a **single column** by default. `page-empregos.php` adds
the `.empregos-landing--with-media` modifier **only when
`has_post_thumbnail()` is true**, and the two-column
`minmax(220px, 340px) minmax(0, 1fr)` track list lives on that modifier alone.

The portrait is optional page content, so the default layout must never reserve
a track for it. Previously it always did, which put the body copy in a 340px
column beside ~800px of empty space on both `/empregos/` and `/en/empregos/`.
Measured dead space **860px → 0px** at 1440 and **636px → 0px** at 1024; the
reading column went **340px → 748px** (the shared 68ch measure). Both languages
share one template, so the behaviour is identical. **No placeholder image is
introduced** to satisfy the grid. Mobile keeps its existing single-column rule,
now applied to both variants.

### Events archive — one LOGICAL event per slot (T1.2 / D2)

**The audit's stated cause was wrong and the correction matters.** The audit
attributed the duplicate cards to "recurring occurrences each emit their own
card". Verified against the data, the duplicates are **separate event posts
sharing one source identity** — an identical `_event_source` +
`_event_source_id` pair, with identical URL and date and **no recurrence meta at
all** (13 such groups in the local data). Recurrence was never the problem: a
recurring event is **one** post and `Conexao_Event_Query::upcoming_event_ids()`
already returns it once.

The fix is therefore in **presentation**, not in the recurrence engine and not
in the data:

- `conexao_event_collapse_logical_ids()` (`inc/events.php`) reduces an ordered ID
  list to one representative per source identity. It is applied in
  `conexao_content_archive_query()` (`inc/archive-query.php`) to the event
  archive's `post__in` list.
- Grouping key is the **full** (`_event_source`, `_event_source_id`) pair, so
  distinct events are never merged, and is **language-scoped**, so a Portuguese
  record and its own English translation (which legitimately share a source
  identity) are never collapsed into one another.
- The survivor is the record the importer would pick: current language first,
  then the most recently checked against source.
- Input order is preserved, so occurrence ordering and pagination semantics are
  untouched, and **no new query, cache or transient is introduced**.

`/eventos/` went from **10 cards / 6 distinct titles** to **10 cards / 10
distinct titles** at every measured width, in both languages, on every page and
under the county filters. **No database record is deleted or modified.**

### Design-system enforcement (T1.3 / T1.4)

See [`docs/frontend.md`](../frontend.md) for the authoritative scales. The
structural fix is that the bare-element heading defaults in `main.css` are now
scoped to `:not([class])`. `main.css` loads after `design-system.css`, so an
unscoped `h3 { … }` tied on specificity and then won on source order — which is
how `.leisure-card-title` rendered at 28px instead of the shared card-title
treatment. Card titles now converge on **one** treatment
(`--text-lg` 18px / 600 / 1.3) across all 13 measured pages, down from four
(17/600, 18/600, 18/700, 18.4/700).

### Dark theme token cascade (T1.5)

The dark token block is now `:root[data-theme="dark"]` rather than
`[data-theme="dark"]`. Both have specificity 0-1-0, and the Customizer's
`conexao_customizer_css()` emits a plain `:root` block in `wp_head` — i.e.
**after** `dark-mode.css` — so the dark tokens lost the tie and never applied.
Verified before the change: with `data-theme="dark"` set,
`--conexao-primary` still resolved to the **light** `#0E6B3A`. The more specific
selector wins the tie. **Do not revert this to `[data-theme="dark"]` for the
token blocks.**

## UI convergence Phase 2 (T1.6–T1.14, 2026-10-03)

The second controlled convergence phase. Six of the remaining nine Tier-1
items were implemented; **T1.9 and T1.14 are deliberately NOT IMPLEMENTED**, and
the T1.6 and T1.13 diagnoses were corrected against measurement before
implementation. **The rules below are the current visual contract.**

### Heading level is a contract, not a literal (T1.6 / D4) — diagnosis corrected

The audit reported "`h1 → h4` on 9 pages". **Measured reality: `h1 → h3` on 5
URLs** (the event and course archives, PT and EN) plus one `h1 → h4` on the
event single. The cause is structural, not incidental:

- `template-parts/event-card.php` and `template-parts/provider-card.php` now
  **resolve their title level** into `$conexao_card_heading_tag` /
  `$conexao_provider_heading_tag`. An archive/home/search context — where the
  grid sits directly under the page `<h1>` with no `<h2>` above it — yields
  `<h2>`; every other context keeps `<h3>`. A caller nesting the card deeper
  passes `heading_level` explicitly, and the value is clamped to `h2..h6`, so
  a bad argument can never emit an invalid or out-of-range element.
- `footer.php`'s column title moved from a bare `<h4>` to `<h2>`. The footer is
  a top-level landmark sibling of `<main>`, so `<h2>` is the correct level.

Card titles are styled by the **class-based** shared card-title rule, never by
the element level, so this has **no visual effect**. Measured heading jumps:
**5 affected URLs → 0**, across 15 pages × 4 widths × light/dark.

### One location row, both values kept (T1.8 / D7)

`event-card.php` used to print `_event_location` and then the `conexao_county`
term as two rows with two nearly identical map-pin icons, so a card whose town
sits in that county read "Laois / Laois". It now emits **one**
`.event-card-detail--location` row: town first, then the county, joined with a
`·` separator — **and the county is suppressed only when it is literally the
same string as the location**. Nothing is dropped. Measured on `/eventos/`:
**7 duplicated county rows → 0**, with every card keeping its destination.

### Muted text is AA in both themes (T1.13 / D3 + I13) — diagnosis corrected

The audit framed T1.13 as "reduce `gray-500` usage in the 14 remaining rules".
Measuring the **rendered** colour showed two distinct causes, and only one of
them was the 14 rules:

1. **Direct usages** — 11 rules in `main.css` painted text with
   `--conexao-gray-500` (`#adb5bd`, **2.07:1 on white**). Converted to
   `--conexao-gray-600` (`#6c757d`, **4.69:1**), the value already chosen for
   `.featured-article-meta` in this same file. The `--conexao-gray-500` **palette
   token is retained** — only its text usages were retired. Decorative
   `stroke="#adb5bd"` icon markup was left alone (it is not text).
2. **The token definition itself** — the larger cause. `--color-text-muted` in
   `design-system.css` was aliased to `--conexao-gray-500`, so *every* element
   resolving through it failed: `.provider-card-detail`, the filter result
   counts, the pagination ellipsis and the breadcrumb separators. The alias now
   points at `--conexao-gray-600`, aligning it with
   its own sibling `--color-text-secondary` rather than inventing a colour.

**Dark mode is deliberately unchanged**: `dark-mode.css` maps
`--color-text-muted` to the dark `#94a8ba`, which measures **7.36:1** on the
dark body and **6.72:1** on the dark card surface. Only the light theme was
failing. Measured rendered gray-500 text occurrences: **34 → 0**.

### Card surface is reconciled (T1.7 / I3 + I4)

Measured across all rendered cards, only `.post-card` diverged: `event-card`,
`leisure-card` and `provider-card` all render "border + no shadow" (the shared
`.card` contract), while `.post-card` alone added `box-shadow-sm`. That one
property is removed so the four card types share one surface. Measured distinct
card surfaces: **4 → 2** (the two remaining are the light and dark themes, not
divergent components). The hover lift is unchanged.

### The comment form is no longer raw browser chrome (T1.10 / D9)

`#submit.submit` rendered as an unstyled native control — the only one on the
site outside the `.btn` family. It is now styled from the **existing** tokens
(`--radius-full`, `--focus-ring`, `--conexao-primary`, `--conexao-primary-dark`)
with a **44px** minimum target and a visible focus ring. No new colour and no
new component: it opts core's existing markup into the shared `.btn` contract.

### The default category no longer leaks an English name (T1.11 / D10)

WordPress creates the default `category` term with the literal name
`"Uncategorized"`, and `home.php` rendered that raw name in both the `/blog/`
filter bar and the card badges — **10 untranslated occurrences** on `/blog/`.

This is a **presentation** defect, not a data defect: the term is real and
assigned to real posts, so renaming or deleting it would be a content change
requiring the §5.2 six-step contract. Instead,
`conexao_blog_category_label()` (`inc/i18n/terms.php`) resolves only the
**display** label — "Sem categoria" in PT, "Uncategorized" in EN — while every
other category keeps its real, editor-chosen name. The term, its slug, the
`?categoria=` filter URL, the archive query, Polylang and the PT canonical
record are all **untouched**. Measured untranslated native terms on `/blog/`:
**10 → 0**.

### Image-less leisure cards are text cards (T1.12 / D6)

Every leisure card reserved a 379×237 grey `IMAGEM PENDENTE` block, so an
archive with no licensed photography rendered a wall of empty boxes. The image
block (and its attribution overlay) is now emitted **only when a real image
exists**; otherwise the card is a clean text card. This is presentation only —
no post, meta, attachment or term is touched, and a card that gains an image
later returns to the image layout automatically. The **title link is always
rendered**, so the card keeps exactly one primary link. The retired placeholder
CSS was **removed rather than left dead**, and the accompanying
`test-leisure-card-map-action.php` section G was updated to pin the *invariant*
("the map CTA never replaces the card's primary link") instead of the old
markup, with the new contract asserted directly.

### T1.9 (event date badge) — IMPLEMENTED 2026-10-19 (UI/UX improvement 1)

The previous BLOCKED-pending-evidence state is resolved. The dedicated pass
established the redundancy safely: the badge was `aria-hidden="true"`, so its
weekday, "Hoje"/"Amanhã" hint, recurrence label and series-end chip were
purely decorative duplicates of data the card already carried. The badge now
renders the day number and the localized abbreviated month ONLY (PT `20 OUT`
/ EN `20 Oct`); all real date information lives once in a single compact
metadata line (`20 OUT · 20:00 — 21:00 · Toda terça-feira · até 27 OUT`) plus
the unchanged `<time datetime>` node, which carries the full accessible date
exactly as before. Multi-day duration is preserved (`20–31 OUT`, full range
cross-month). The `is-today` accent border is retained as a non-text today
indicator; the redundant "Hoje" label text is gone. No query, recurrence,
timezone, caching, filtering or pagination behaviour changed. Gated by
`tests/test-event-date-badge.php` and the full `./scripts/run-tests.sh`
comparison.

### T1.14 (homepage shortcut blocks) — NOT IMPLEMENTED

Measured: the homepage renders **13** `.quick-access-card` tiles and a
"Precisa de ajuda?" section with **6** `help-shortcut-card` chips drawn from the
same definitions (`$help_shortcut_keys = moradia, empregos, documentos, saude,
beneficios, financas`). So 6 of the 10 visible tiles *are* duplicated by design.
The code comments show this was a **deliberate, documented decision**: the help
section reuses the quick-access definitions as a single source of truth and only
differs in *selection*. Consolidating it means removing a navigation affordance
the maintainers chose on purpose, which is a **product decision, not a
convergence defect** — and the audit's own §16 explicitly declined the homepage
rewrite (T3.1: "the current homepage works; the duplication (T1.14) is the real
defect"). Recorded as **NOT IMPLEMENTED — product decision**, with the
measurement.

## Tests

- `tests/test-ui-convergence-t1.php` — pins the T1.1 layout contract and the
  exact T1.2 duplication mechanism (the groups are **discovered from live data**,
  never hard-coded), proves distinct events are never merged, and proves
  recurrence semantics are unchanged. 82 assertions.
- `tests/test-ui-convergence-t2.php` — pins the Phase-2 contracts: the T1.6
  heading-level resolution and its `h2..h6` clamp (and that no hard-coded `<h3>`
  card title remains), the T1.8 merged location row **including that the county
  is still rendered rather than deleted**, the T1.10 `.btn` contract (44px
  target, focus ring, pill radius), the T1.11 label helper (default term
  translated, every real category name preserved, non-term input safe, and the
  raw `$category->name` gone from `home.php`), the T1.12 placeholder removal
  **plus the preserved image path and title link**, and the T1.13 absence of any
  `color: var(--conexao-gray-500)` in `main.css`. 27 assertions.
- `tests/test-event-date-badge.php` — pins the UI/UX improvement 1 (audit
  T1.9) contract: the badge carries the day and localized month only, one
  compact date/time metadata line, one location row, locale-correct months
  and a translatable series-end chip, the unchanged aria-hidden badge plus
  `<time datetime>` accessible date, multi-day duration, `--text-sm` token
  styling with dark-mode mirrors, and rendered-archive agreement including a
  date-less event.

### Theme independence and the Commemorative Events plugin

The theme is a **consumer** of the `conexao-commemorative` plugin's public API.
The plugin owns event management; the theme owns visual presentation.

#### How the theme integrates

1. **Registers packages** via the `conexao_commemorative_presentations` filter in `inc/commemorative-presentations.php`
2. **Dispatches placements** using `conexao_commemorative_render_placement()` in templates
3. **Enqueues assets** conditionally via `conexao_commemorative_enqueue_assets()`
4. **Handles missing plugin gracefully** — all dispatcher functions return `false` when the plugin is inactive, no fatal errors

#### What happens when the plugin is deactivated

- `conexao_commemorative_has_placement()` → `false`
- `conexao_commemorative_render_placement()` → `false`
- `conexao_commemorative_request_plan()` → empty plan
- `conexao_commemorative_enqueue_assets()` → enqueues nothing
- No PHP warnings, no fatal errors, ordinary site functionality unaffected

#### What happens when the theme changes

- Plugin continues managing events (scheduling, admin, preview, cache)
- New theme must register packages via the filter to display presentations
- Event records, translations, scheduling all preserved

#### Verified compatibility

Tested with:
- **Conexão BR Irlanda** (this theme) — full presentation support (Halloween, Christmas, New Year)
- **Twenty Twenty-Five** (default WordPress theme) — plugin initializes, event admin works, scheduling works, records accessible, preview works, no fatal errors

_Last verified: 2026-12-13 by the New Year signature experience change (the package map, New Year band, five-chapter landing and Shared Light are now documented; Christmas behavior remains unchanged). Prior verification: 2026-12-02 by the homepage newsletter-band removal (the template-part table, the home.css layer description and the muted-token usage list no longer describe the removed band; the commemorative artwork implementation of 2026-12-01 was not re-reviewed by this change). Prior verification: 2026-12-01 by the commemorative artwork implementation (the package-content row and the framework bullets now document the four seasonal packages' supplied 16:9 hero artwork: `<img srcset>`, intrinsic sizing, the 420 px ceiling and the drawn kicker mark; the Christmas and Halloween sections were not re-reviewed by that change)_
