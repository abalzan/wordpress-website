# Frontend / UI

## Design System

Defined in `assets/css/design-system.css`. Uses CSS custom properties mapped from WordPress Customizer values.

### Colors

| Variable | Default | Purpose |
|----------|---------|---------|
| `--color-primary` | `#0E6B3A` (green) | Main brand, buttons, links |
| `--color-primary-dark` | darkened 20% | Hover states |
| `--color-accent` | `#F68B1F` (orange) | Accents only — borders, rules, focus rings, decorative fills, CTA **backgrounds** |
| `--color-accent-text` | `--conexao-accent-text` (`#aa6115`) | Accent-coloured **text** (labels, pills, links). The only orange token permitted to carry copy |
| `--color-accent-dark` | darkened 20% | Hover states |
| `--color-whatsapp` | `#25d366` | WhatsApp button |
| `--color-background` | `#ffffff` | Page background |
| `--color-surface` | `#ffffff` | Card/component backgrounds |
| `--color-surface-muted` | `--conexao-light-gray` | Muted sections |
| `--color-text` | `--conexao-dark` | Body text |
| `--color-text-secondary` | gray-600 | Secondary text/meta |
| `--color-text-muted` | gray-600 | **Muted** text/meta — see below |
| `--color-border` | `--conexao-border` | Borders |

> **Muted text is gray-600, not gray-500 (UI convergence T1.13).**
> `--color-text-muted` was aliased to `--conexao-gray-500` (`#adb5bd`), which
> measures **2.07:1 on white** and **1.93:1** on `--color-surface-muted` — a
> WCAG AA failure for normal text across *every* element resolving through the
> token (card meta, filter result counts, pagination ellipsis, breadcrumb
> separators). It now aliases `--conexao-gray-600`
> (`#6c757d`, **4.69:1**), matching its sibling `--color-text-secondary`.
>
> **Do not reintroduce gray-500 as a text colour.** Direct
> `color: var(--conexao-gray-500)` declarations were removed from `main.css`;
> the palette token `--conexao-gray-500` itself is retained, and decorative
> `stroke="#adb5bd"` icon markup is out of scope (it is not text).
>
> **Dark mode is unaffected and deliberately unchanged**: `dark-mode.css` maps
> `--color-text-muted` to the dark `#94a8ba`, which measures **7.36:1** on the
> dark body and **6.72:1** on the dark card surface. Only the light theme was
> failing; a token change here MUST be mirrored in `dark-mode.css`.

> **Accent restraint (UI convergence T1.5).** `--conexao-accent` `#F68B1F`
> measures **2.43:1 on white** (2.31:1 on the `--conexao-accent-light` tint) and
> **fails WCAG AA** for normal text, which needs 4.5:1. Orange therefore stays a
> surface/decorative colour and must never carry text.
>
> `--conexao-accent-text` is the token for accent-coloured text. Its value is
> **derived** from the *configured* accent by `conexao_accent_text_color()`
> (`inc/customizer.php`), which darkens the accent along its own hue until it
> clears 4.5:1 on white — so a maintainer changing the Customizer colour cannot
> silently reintroduce a contrast failure. Measured: **4.74:1** on white and
> **4.50:1** on the accent-light tint for the default accent.
>
> Dark mode re-points `--conexao-accent-text` to `#f59e42`, which measures
> **8.47:1** on the dark body and **7.72:1** on the dark card: on dark surfaces
> the accent is *lightened*, not darkened.

### Typography

- **Display (headings)**: Poppins (weights 500, 600, 700) via Google Fonts
- **Body**: Inter (weights 400, 500, 600, 700) via Google Fonts
- Scale: xs (0.75rem) through 5xl (3rem)

### Heading and card-title scales (UI convergence T1.3 / T1.4)

Two scales are authoritative, both token-based, both defined **once** in
`design-system.css`. Component CSS must not re-declare a heading size.

| Role | Treatment | Owner |
|---|---|---|
| Page title (`h1`) | its own `clamp()` per surface | surface CSS (hero vs page header are intentionally distinct) |
| **Section title** | `clamp(1.5rem, 3vw, 2rem)` / 700 | `.section-title` + `.landing-section-title`, `.related-posts-title`, `.comments-title` |
| **Card title** | `var(--text-lg)` (18px) / 600 / 1.3 | `.card-title`, `.event-card-title`, `.course-card-title`, `.provider-card-title`, `.archive-card-title`, `.post-card-title`, `.news-card-title`, `.leisure-card-title`, `.business-name`, `.landing-card-title`, `.related-post-title`, `.featured-article-title`, `.directory-card-title` |
| Component heading | scoped component rule | the component, with a comment explaining the exception |
| Deliberate feature-slot exception | 24px / 700 | `.featured-article-title` (homepage feature slot only) |

> **Component-heading remainder (UI polish P3, 2026-10-10).** Four component
> headings sit below section-scale by design, each with a rationale comment at
> its rule: `.help-section-heading` (`--text-xl`, compact utility panel),
> `.quick-access-heading` mobile (`--text-base`, compact mobile section label),
> `.leisure-filters-title` (`--text-lg`/700, filter-panel label, not a page
> section), `.empregos-opportunities-title` (own 22–28px clamp below the 44px
> page h1). These are component roles, not divergence — do not "converge" them
> into section titles.

> **Card-CTA target floor (UI polish P3).** Every card CTA meets the 44px
> target: `.event-card-cta`, `.post-type-archive-sponsor .archive-card-cta`,
> `.leisure-card-cta` (base rule; the `--map` modifier inherits it) and the
> pre-existing `.provider-card-cta`. Inline text links (agency directory rows,
> footer legal, breadcrumbs) stay unpadded WCAG 2.5.8 inline exceptions.

> **Single editorial measure (UI polish P3).** `.single-post-content` is 720px
> (readability, both languages); single body is `var(--text-lg)` / 1.7.

Card-title weight is **600**, not 700, so a card title stays clearly distinct
from a section title (700) at the same optical size.

**The bare-element heading defaults in `main.css` are scoped to
`:not([class])`.** They are a fallback for headings with no component class.
`main.css` loads *after* `design-system.css`, so an unscoped `h3 { … }` rule
ties on specificity and then wins on source order, silently overriding the
component scale — which is how the leisure card title rendered at 28px instead
of the shared card-title treatment. Scoping them to `:not([class])` makes a
component class always win, while unclassified headings keep exactly the same
rendering as before. **Do not un-scope them.**


### Container

`.site-container` — `min(1200px, calc(100% - 48px))` on desktop, `min(100%, calc(100% - 32px))` on mobile. Uses `margin-inline: auto`.

### Breakpoints

The responsive stylesheet uses a small, justified set of layout breakpoints. The two documented thresholds are:

- **768px** — Mobile-to-tablet transition. `max-width: 768px` targets viewports ≤768px; `min-width: 768px` targets viewports ≥768px. This is the primary shared breakpoint used across the design system (design-system.css, main.css, sponsor.css, leisure.css). The former `min-width: 769px` rules have been consolidated to `min-width: 768px` to align with this convention (9 rules updated across main.css, sponsor.css, and leisure.css).

- **1024px** — Documented desktop breakpoint. Used in header-nav.css for the navigation drawer transition (`@media (max-width: 1024px)`) and CTA compact mode. This is the second documented threshold from the original audit.

**Intermediate/Component-specific breakpoints** (preserved with justification):

- **1199px** — Tablet intermediate range (`@media (max-width: 1199px) and (min-width: 768px)`). Provides a 2-column grid transition and sponsor/layout adjustments between the mobile single-column state (≤768px) and the full desktop state (≥1024px). Keeps the archive grid at 2 columns and sponsor flex-layout in a comfortable intermediate width. This is intentionally kept as a distinct breakpoint because the layout geometry at 1024px would be too wide for comfortable 2-column display, and at 768px the layout is already single-column.

- **1280px** — Mobile search toggle (`@media (max-width: 1280px)` in main.css, `@media (max-width: 1280px) and (min-width: 1025px)` in header-nav.css). Shows the mobile search toggle button at tablet-and-below widths. Kept as a component-specific rule for the header search interaction.

- **480px** — Small mobile adjustments (`@media (max-width: 480px)` in main.css and sponsor.css). Reduces the quick-access grid from 4 columns, adjusts search overlay padding, and sponsor contact list styling for narrow phone viewports (≈320–414px). Kept because the column reduction and spacing changes serve a distinct narrow-mobile purpose.

- **782px** — Admin bar offset (`@media (max-width: 782px)` in header-nav.css and job-resources-admin.css). Adjusts the header top position when the WordPress admin bar is visible. Very specific to admin-bar mode, kept as-is.

- **600px, 374px, 360px, 359px** — Narrow mobile tweaks. Very targeted adjustments for narrow viewports (admin bar inner padding, minimal grid reductions, container width finesse). Kept as component-specific necessities.

**Consolidation summary**: 9 rules previously using `min-width: 769px` or `@media (max-width: 1199px) and (min-width: 769px)` have been aligned to the 768px convention. The `769px` value no longer appears as a standalone breakpoint in main.css, sponsor.css, or leisure.css — it has been replaced by the documented `768px` threshold. The complementary relationship (`max-width: 768px` for ≤768px and `min-width: 768px` for ≥768px) covers all viewport sizes without gap.

Non-layout media queries (reduced-motion, color-scheme, hover/pointer capability) remain intact and are not counted as viewport breakpoints.

| Standard breakpoints | Value | Purpose |
|---|---|---|
| Mobile→Tablet | 768px | Primary shared transition |
| Desktop | 1024px | Documented second threshold |

| Justified exceptions | Value | Component | Purpose |
|---|---|---|---|
| Tablet intermediate | 1199px | Archive grid, sponsor grid | 2-column transition between mobile and desktop |
| Mobile search toggle | 1280px | Header navigation | Show/hide mobile search button |
| Small mobile | 480px | Quick-access grid, sponsor contacts | 4→column reduction, overlay padding |
| Admin bar | 782px | Header navigation | Offset with WP admin bar |
| Narrow mobile | 600/374/360/359px | Various | Targeted viewport adjustments |
| Hero overlay tuning | 600px | `.hero-content--with-sponsors` (home.css on the front page, editorial.css elsewhere) | Tightens the two-column copy/sponsor overlay while the full-bleed image remains underneath |
| Editorial 4x2 band | 380px | `.quick-access-grid` (editorial.css) | Tightens gaps/type so the eight tiles never scroll horizontally at 320–380px (other routes; the front page uses the restored band) |


## CSS Files (load order)

1. **Google Fonts** (external)
2. **design-system.css** — Design tokens, typography, buttons, cards, filters, page headers, empty states
3. **header-nav.css** — Header layout, navigation, mobile menu, search
4. **main.css** — Hero, sections, archive grids, cards, footer, responsive
5. **leisure.css** — Leisure archive filters (discovery heading, dropdowns, active-filter chips, result count, mobile sheet), single leisure layout, practical-notes block (`.leisure-practical-notes`, `.leisure-practical-verified`, `.leisure-practical-stale`)
6. **dark-mode.css** — `[data-theme="dark"]` overrides for all components
7. **home.css** OR **editorial.css** — exactly one per route (see below). Both load LAST and depend on `conexao-dark-mode`: `home.css` on the front page (the restored previous/live homepage presentation), `editorial.css` on every other route (the current visual generation).

Asset versioning uses `filemtime()` for cache busting. `.htaccess` sets `Cache-Control: public, max-age=31536000, immutable` on CSS/JS.

## The editorial layer (`assets/css/editorial.css`)

The site's current visual identity — Premium Minimalist + Editorial Magazine — is
implemented as an **additive layer**, not a rewrite. `editorial.css` is the only
file that declares it, and it does so in two moves:

> **Route scope (2026-12-01).** The **front page does not load this file**. It
> loads `assets/css/home.css` instead, which restores the previous (live)
> homepage presentation; `inc/assets.php` enqueues exactly one of the two.
> Everything below describes the editorial layer as it applies to every other
> route.

1. **Tokens.** It introduces the editorial palette and re-points the shared
   semantic tokens every component already reads (`--color-*`, plus the
   `--conexao-*` aliases). Because `main.css`, `header-nav.css`, `dark-mode.css`,
   `leisure.css` and `sponsor.css` are all token-based, the whole site adopts the
   new palette without those files being edited.
2. **Components.** It restyles the shared class names (hero, quick access,
   editorial block, cards, newsletter, sponsor strip, footer, article, archives,
   search, pagination) — **content, not chrome.** The shared header
   (`.site-header`, `.main-header`, logo, primary navigation, language switcher,
   search, "Anuncie Aqui" CTAs, mobile drawer) is owned by `header-nav.css` alone
   and must render identically on every route; neither route layer may declare a
   header selector (`tests/test-header-shared-consistency.php`). The header still
   takes its colours from the semantic tokens, so it follows the route palette in
   light and dark like every other component — geometry, spacing, type and
   behaviour stay route-independent. The container width the header row reads is
   therefore `--conexao-container-base` (declared once in `main.css`), not
   `--conexao-container`, which this layer re-points to its 1240px content
   measure.

| Token | Light | Dark | Use |
|---|---|---|---|
| `--ed-green-900` | `#073B2F` | (same) | Dark sections, primary CTA, footer |
| `--ed-green-700` | `#0E6B3A` | (same) | Brand green, buttons, links, icons |
| `--ed-green-50` | `#EDF4EE` | `#172C23` | Soft green surfaces, category pills, date blocks |
| `--ed-orange` | `#F68B1F` | (same) | Accent surfaces, rules, focus ring, selected CTAs |
| `--ed-orange-ink` | `#A0490B` | `#f59e42` | Orange **text** only (AA on its surface) |
| `--ed-bg` | `#F7F8F5` | `#0B1A15` | Page background |
| `--ed-surface` | `#FFFFFF` | `#12241D` | Cards, content surfaces |
| `--ed-ink` | `#18251F` | `#EAF1EC` | Headings, primary text |
| `--ed-muted` | `#65736B` | `#A3B5AB` | Secondary text |
| `--ed-line` | `#E5EAE5` | `#284236` | Borders and dividers |

### Cascade contract (do not "simplify" the selectors)

`[data-theme="dark"]` in `dark-mode.css` and `:root` tie on specificity (0,1,0).
Because `editorial.css` loads **after** `dark-mode.css`, a plain `:root` block
there would overwrite the dark theme with light values. Light tokens are
therefore scoped to **`:root:not([data-theme="dark"])`** and dark tokens to
**`:root[data-theme="dark"]`** — both (0,2,0), so each theme is decided by
exactly one block. `conexao_customizer_css()` emits a `:root` block in `wp_head`
and re-declares only the brand colours; `editorial.css` never re-declares those,
so a Customizer change still wins for the brand pair.

### Accent semantics after the redesign

- `.btn-primary` is **brand green** (`--ed-green-700`), not orange. The single
  orange CTA in the header (`.header-cta`), the newsletter button and the
  Empregos landing CTA remain the deliberate accent actions. `--color-accent`
  keeps its documented "surfaces, borders, focus rings, CTA **backgrounds**" role
  and still never carries normal text.

### Homepage structure (editorial)

`front-page.php` renders, in order: hero → quick access (8 canonical tiles) →
three-column editorial block (*Em destaque* / *Mais recentes* / *Próximos
eventos*) → latest blog news → jobs band → sponsor strip → footer. The
newsletter band that used to sit between the jobs band and the quote section
was removed on 2026-12-02: the markup, its template part and its CSS are gone,
so the jobs band now hands over to the closing quote section directly.

- **Quick access**: the array `$quick_access_cards` in `front-page.php` is the
  single source of truth for eight destinations (Moradia, Saúde, Empregos,
  Documentos, Finanças, Benefícios, Eventos, "Ver todos os guias"). The old
  "Precisa de ajuda?" panel is retired — it rendered five of the same
  destinations a second time. The four destinations that left the band (Lazer,
  Cursos, Apoiadores, Artigos) are reachable from the footer's Explore column.
  `tests/test-homepage-shortcut-consolidation.php` pins the contract.
- **Editorial block**: one `WP_Query` (`guide` + `post`, 4 items) supplies the
  feature (item 1) and the three compact rows (items 2–4); the events column
  reuses `conexao_event_upcoming_ids()` and `template-parts/event-preview.php`
  (redesigned into a date-block agenda row). No new query, no new cache key.
- **Sponsor strip**: reuses `conexao_get_featured_sponsors()` (already
  transient-cached under the language-scoped `conexao_home_sponsors` key) and
  renders at most six supporters with `wp_get_attachment_image()` at `medium`.


## Server-side cache keys are language-scoped

Engineering standard §6.1 requires it and the Stage L permanent gate enforces
it, so this is the mechanism to use when adding any cache:

| Rule | Mechanism |
|---|---|
| Every `conexao_*` transient/object-cache key is scoped to the current language | Build it with `conexao_lang_cache_key( 'conexao_base' )` (`inc/i18n/urls.php`). It returns `conexao_base_pt` / `conexao_base_en`. |
| Invalidation clears **every** language, not just the current one | `conexao_flush_language_cache( 'conexao_base' )` (transients) and `conexao_flush_language_object_cache( 'conexao_base', 'group' )` (object cache). Both clear the un-suffixed key too, covering pre-Polylang write paths. |
| The key is per-record, not per-language | A key embedding a record identity is already safe without the suffix: `conexao_reading_time_{$post_id}` (one post's own content) and `conexao_b2_replaced_{md5(types)}` (the post-type set) never vary by language, so PT and EN cannot collide. |
| The key is an admin report | Suffix with `get_current_user_id()` rather than the language; admin output is per-user, not per-language. |

## Event-Filter Cache Invalidation Matrix

| Cached data | Cache scope | Population/read path | Events or mutations that invalidate it | Language behavior |
|---|---|---|---|---|
| **Event counties**<br>`conexao_terms_conexao_county_event_{pt/en}` | L2 persistent transient (DB), 300s TTL; L1 `wp_cache_*` request-local dedup | `conexao_get_terms_for_post_type( 'conexao_county', 'event' )` → language-scoped key via `conexao_lang_cache_key()` → `wp_cache_get()` → compute → `conexao_filter_terms_store()` writes both layers | * Event created (save_post hooks via `conexao_homepage_cache_invalidate()` → `conexao_clear_event_filter_caches()`)<br>* Event updated (wp_update_post)<br>* Event deleted (wp_delete_post)<br>* County term created/edited/deleted (created_conexao_county, edited_conexao_county, delete_conexao_county hooks → `conexao_filter_term_cache_invalidate()`)<br>* Category term changes (created/edited/deleted_conexao_category) | PT and EN entries are independent (keys scoped via `conexao_lang_cache_key()`). Invalidation clears **every** language variant. A PT warm hit cannot return EN filter options and vice versa. |
| **Event towns**<br>`conexao_terms_conexao_town_event_{pt/en}` + `conexao_event_towns_{county}_{pt/en}` | L2 persistent transient (DB), 300s TTL; L1 `wp_cache_*` request-local. County-scoped variants use key `conexao_event_towns_{county_slug}`. | `conexao_get_event_towns()` → default (all towns)<br>`conexao_get_event_towns( $county_slug )` → county-scoped → language-scoped key | * Event created/updated/deleted (same hooks as counties)<br>* Town term created/edited/deleted (created_conexao_town, edited_conexao_town, delete_conexao_town hooks → `conexao_filter_term_cache_invalidate()`)<br>* County change on an event (re-assigns town terms) | PT and EN independent. County-scoped town keys (`conexao_event_towns_{county}`) are also language-scoped. Invalidation of a county's towns clears only that county's variant; general `conexao_event_towns` (no county) is separate. |
| **Event categories**<br>`conexao_terms_conexao_category_event_{pt/en}` | L2 persistent transient (DB), 300s TTL; L1 `wp_cache_*` request-local | `conexao_get_terms_for_post_type( 'conexao_category', 'event' )` → language-scoped key via `conexao_lang_cache_key()` → `wp_cache_get()` → compute → store | * Event created/updated/deleted (save_post hooks → `conexao_clear_event_filter_caches()`)<br>* Category term created/edited/deleted (created_conexao_category, edited_conexao_category, delete_conexao_category hooks → `conexao_filter_term_cache_invalidate()`) | PT and EN independent. Invalidation clears every language variant. |
| **County-scoped town variants**<br>`conexao_event_towns_{county_slug}_{pt/en}` | L2 persistent (DB) per-county key; L1 request-local. General town key has no county prefix. | `conexao_get_event_towns( $county_slug )` → queries terms where term's associated events have the given county | * Town term lifecycle (same hooks as above)<br>* County term rename/delete (affects scoped town keys)<br>* Event re-categorization to different county | PT and EN independent. Each county has its own language-scoped key. Invalidation of a county clears only that county's keys; unrelated counties' town caches remain intact. |

**TTL**: 300 seconds (5 minutes) on both L1 and L2 layers.

**L1 vs L2**:
- L1 (`wp_cache_*`): Request-local dedup, cleared at request end. Does NOT persist across HTTP requests.
- L2 (`set_transient` / DB `options` table): Persists across requests unless backend purges it. Language-scoped via `conexao_lang_cache_key()`.

**Key conventions**:
- All cache keys suffixed `_pt` / `_en` through `conexao_lang_cache_key()`.
- County-scoped town keys: `conexao_event_towns_{sanitized_county_slug}`.
- Base keys (no suffix): covered by `conexao_flush_language_cache()` which also clears the un-suffixed key, pre-Polylang write paths.

The two halves are enforced separately and both are blocking:

- **Static** — `tests/scripts/verify-cache-key-scoping.py` scans production
  source with PHP's own tokenizer and fails on any unscoped `conexao_*` key in a
  read/write position. It recognises the helper, the variables assigned from it,
  the helpers' own bodies, and record-scoped keys, so it does not fire on
  documentation or already-scoped code. It fails closed on an unrecognised
  shape.
- **Runtime** — `test-cache-language-scoping.php` proves PT and EN keys differ,
  that an EN-scoped read never returns the PT value, and that one flush clears
  every language variant.

Adding a cache without following the first rule fails CI.

## Measured performance baseline (2026-11-28)

Performance work in this theme is asserted by measurement, not by intent. The
current baseline, the exact procedure and the remaining bottlenecks are in
[`docs/reports/2026-11-28-frontend-performance-baseline.md`](reports/2026-11-28-frontend-performance-baseline.md);
the machine-readable numbers are in
`docs/evidence/2026-11-28-frontend-performance/`.

```bash
# local only; refuses a production host
python3 tests/browser/verify-frontend-performance-baseline.py --repeats 5 \
    --out docs/evidence/<date>-frontend-performance/perf-baseline.json
```

| Fact | Value (local, unthrottled, medians of 5) |
|---|---|
| Fast surfaces | `/guias/`, `/empregos/`, `/lazer/` and their EN pairs: **≤120 ms TTFB**, LCP 172–220 ms |
| Slow surfaces | **homepage** 1.4–2.1 s TTFB and **`/eventos/`** 1.5–4.3 s TTFB |
| CLS | **0.0–0.1** on every measured route — no layout-shift work is justified |
| INP proxy | **16–64 ms** — no interaction work is justified |
| Transfer per page | **126–415 KB**, 10–19 requests |

The 2026-11-29 editorial redesign re-measurement (3 repeats, local Chromium,
10 PT/EN routes, desktop and mobile) is recorded in
[`docs/evidence/2026-11-29-editorial-redesign/perf-baseline.json`](evidence/2026-11-29-editorial-redesign/perf-baseline.json)
and summarised in
[`docs/reports/2026-11-29-modern-editorial-redesign.md`](reports/2026-11-29-modern-editorial-redesign.md).
It is a post-change baseline only; it does not claim a before/after gain.
Homepage desktop/mobile medians were 3655/3399 ms TTFB and 3820/3528 ms LCP for
PT, and 1796/1853 ms TTFB and 1964/1996 ms LCP for EN. CLS remained 0.0–0.1.

Two rules follow from that baseline and MUST be respected by any later change:

1. **Do not "optimise" what the numbers show is already fast.** A change to the
   guides/jobs/leisure surfaces, to CLS or to interaction latency needs a
   *new* measurement that shows a problem first.
2. **The remaining cost is server-side query shape**, not assets:
   `conexao_event_collapse_logical_ids()` is now batched (2,533 → 4 queries,
   0.82 s → 0.14 s, identical output), and the largest remaining item is the
   `post__in`-over-thousands event query used by the archive and by the homepage
   featured-events slot. Changing that is a design change with its own
   invalidation matrix — see the report's §6 before touching it.

## JavaScript

Single file: `assets/js/main.js` (deferred, no dependencies).

Features:
- **Theme preference** — three states: `system` (default; follows the OS), `light`, `dark`. Persisted in `localStorage['conexao-theme']` (`light`/`dark`; the key is removed for system), resolved before first paint, syncs `aria-pressed` on the footer toggle and reset. See "Dark Mode" below.
- **Mobile menu** — full-screen overlay, focus trap, submenu toggles, Escape to close
- **Mobile search** — full-screen overlay, auto-focus on open
- **Copy buttons** — share link copy to clipboard with visual feedback
- **Leisure filters** — desktop dropdowns (one open at a time); Tipo and Características are true multi-select listboxes (`aria-multiselectable`): every option is a real hyperlink that toggles its slug inside a shared filter-state snapshot, so selections accumulate across open/close cycles and all option URLs are built through the shared `conexao_leisure_filter_url()` helper (empty dimensions omitted, no `pagina` — any filter change resets to page 1). The group label ("Todos"/"Todas") is a reset action that clears ONLY its own dimension; triggers collapse to a single label or a "N selecionados" count (full selection stays in the `aria-label`); chips render one per selected value; OR within a dimension, AND between dimensions (`?categoria=a,b` / `?atributo=a,b` are tax_query IN). Localização stays single-select; mobile: prominent full-width "Filtrar" button (active-count badge) opening a modal bottom sheet with always-visible sections — Localização keeps instant-apply radios; Tipo/Características are checkbox groups (`categoria[]`/`atributo[]`) whose selections accumulate while the sheet stays open and are submitted together by "Mostrar resultados" (each section's nameless "Todos"/"Todas" checkbox is a reset control, never submitted). Results, chips, count badge and URL update in place with an "Atualizando..." state and one abortable request per apply — a late response can never overwrite a newer one. Focus trap, Escape/backdrop close and focus return; the chip/"Limpar filtros" controls run through the same instant pipeline on mobile only — on desktop they remain plain hyperlinks (native navigation). The in-place swap targets the stable `[data-leisure-results]` wrapper (`archive.php`, grid + pagination or the no-results empty state), re-binds the desktop dropdowns and re-runs the infinite scroll so it keeps loading the filtered pages; if the tapped chip is removed by the swap, focus moves to its successor instead of dropping to `<body>`.
- **Unified directory filters** (`initAgencyFilters`, /empregos/ only — see `template-parts/employment-opportunities.php` + `inc/employment-opportunities.php`) — the same interaction pattern as the Leisure filters applied to the unified "Oportunidades de emprego" directory (agencies + public-sector portals + Employment Permit-history employers in one grid): desktop hyperlink dropdowns (`?tipo=agency|public_sector|permit_history` — `permit_history` uses the structured `has_permit_history` flag; plus the existing `?area=`/`?localizacao=`/`?contrato=`, AND logic, area/location/contract options derived from the agency data only), active-filter chips, `role="status"` result count ("X oportunidades encontradas"), "Limpar filtros"; mobile "Filtrar" button + modal bottom sheet (radio fieldsets, focus trap, Escape/backdrop close). A radio change applies immediately by navigating to the clean filtered URL (empty values stripped, `#empregos-opportunities-title` anchor preserved; legacy section anchors still resolve). Server-side filtering — no card-hiding JS. The area/localização/contrato dimensions apply only where structured data exists (agencies): when a single non-agency type is selected their controls are hidden and active values remain as removable chips. Styles mirrored from leisure.css into `.agency-filters-*` in main.css/dark-mode.css (39b) because leisure.css is not enqueued on /empregos/.
- **Infinite scroll** — automatic on Blog/Guias/Lazer + category archives (IntersectionObserver sentinel, 480px rootMargin, one page at a time; bfcache `pageshow` guard so back/forward navigation never leaves a stuck request). Also on the unified `/empregos/` directory: that grid is a static-page PHP collection (not the main query), so `template-parts/employment-opportunities.php` paginates the already-filtered merged opportunities array server-side (`?pagina=N`, 24 per page, filter → count → slice, out-of-range `pagina` clamped to the last page) and renders the same `.conexao-pagination` contract (cards carry stable `id="opp-{key}"` DOM ids for dedupe; paginated URLs preserve all active filters; filter links never carry `pagina`, so any filter change resets to page 1; the final page renders no next link and single-page/empty results render no pagination at all).
- **Load More** — manual "Carregar mais" button on `/eventos/` and `/cursos/` only (no auto-loading): fetches the real next `/page/N/` URL on click, appends cards with dedupe, polite live-region announcements, disabled while loading, removed at end of results, re-enabled after back/forward cache restore

## Shared Template Parts

All in `template-parts/`:

| File | Used On |
|------|---------|
| `archive-header.php` | All CPT archives (title, eyebrow, description, filters) |
| `event-card.php` | Events archive grid (date badge + compact date/time line — UI/UX improvement 1, see below) |
| `event-filters.php` | Events archive filter widget (event-only, Lazer/Empregos widget standard: `?county=` counties + `?cidade=` towns + `?categoria=` categories used by published events; desktop dropdowns with listbox options + search for long lists, active-filter chips, result count, mobile "Filtrar" bottom sheet with radios + instant apply; AND-combined, County → City cascade server-side via `conexao_get_event_towns()`, URLs through `conexao_event_filter_url()`) |
| `course-filters.php` | Cursos archive filter bar (course-only: `?categoria=` provider categories from `_provider_category` meta; renders nothing when no categories exist) |
| `guide-filters.php` | Guias archive filter bar (`?categoria=` conexao_category terms used by published guides) |
| `event-preview.php` | Homepage events section |
| `leisure-card.php` | Lazer archive grid — cards show a capped, prioritized set of Características attributes (max 4): Entrada (Gratuito / Pago / Gratuito em determinadas condições) → Ambiente (Interior + exterior / Exterior / Interior) → Acessibilidade → Estacionamento, then Famílias / Necessita reserva / Pet friendly. Environment attributes are normalized by the shared helper (`conexao_leisure_normalize_environment_attributes()` in `inc/leisure.php`): when `Interior + exterior` is assigned, the individual `Interior` / `Exterior` attributes never render alongside it (redundant legacy `_leisure_indoor`/`_leisure_outdoor` meta included); this is display normalization only — taxonomy data and `?atributo=` filter semantics are unchanged. Transporte público and Bicicleta are deliberately card-excluded (individual page only). Practical notes, verification dates and source URLs never appear on cards |
| `leisure-filters.php` | Lazer archive filter bar (desktop: discovery heading + wide dropdowns with location search + chips + count; mobile: bottom sheet with location search for long lists). Tipo and Características are standardized multi-select dropdowns (shared filter-state snapshot + `conexao_leisure_filter_url()` in `inc/archive-filters.php`; `?categoria=a,b` / `?atributo=a,b` = OR within the dimension, AND between dimensions; "Todos"/"Todas" reset only their own dimension). The Características dropdown reads `conexao_leisure_attribute` dynamically, so newly seeded attribute terms (e.g. Pago, Bicicleta) become filterable automatically via `?atributo=` |
| `provider-card.php` | Course providers archive/grid |
| `quick-access-card.php` | Homepage quick access grid |
| `help-shortcut-card.php` | Homepage "Precisa de ajuda?" compact utility shortcut chip (reuses Quick Access card data) |
| `quote-section.php` | Testimonial/quote section (homepage + archives) |
| `pagination.php` | Archive pagination (renders nothing when the query has one page — e.g. the single-page Apoiadores directory) |
| `content-none.php` | Empty state |

### Event-card date presentation (UI/UX improvement 1, 2026-10-19 — audit T1.9)

Implemented in `template-parts/event-card.php`, `assets/css/main.css`, `assets/css/dark-mode.css`. The contract:

1. **Compact date badge** (`.event-card-date-badge`, `aria-hidden="true"`): the day number and the localized abbreviated month **only** (PT `20 OUT` / EN `20 Oct`). The badge month follows the active UI locale read through the shared `conexao_current_locale()` helper; PT keeps the established uppercase `JAN–DEZ` set, EN renders `Jan–Dec` (this closed a real defect where the EN archive showed Portuguese months while the rest of the card was translated). The `is-today` class (accent border) is retained as a non-text today indicator.
2. **One compact date/time metadata line** (`.event-card-detail--datetime`, `var(--text-sm)`): the date, the clock time (`event-card-time`, only when `_event_time` is set), the recurrence label (`event-card-recurrence`) and the series-end chip (`event-card-recurrence-end`, a translatable `até %d %s` / `until %d %s` string) — in that order, separated by a CSS-glued middot that can never dangle. Multi-day duration is preserved (`20–31 OUT`, `20 OUT – 15 Nov` cross-month); all-day events show the date/badge only, with no time element.
3. **One location line** (`.event-card-detail--location`, unchanged T1.8 contract).
4. **The accessible date is unchanged**: the badge stays decorative and the machine-readable `<time datetime>` node still carries the full sentence. This was the T1.9 blocker in the previous convergence phase — verified directly by `tests/test-event-date-badge.php` (section E).

No query, recurrence-calculation, timezone, caching, filtering or pagination behaviour changes — presentation only.

### Course-provider card (Cursos archive, 2026-12-01)

Implemented in `template-parts/provider-card.php`, `assets/css/main.css` and
`assets/css/dark-mode.css`. The contract:

1. **Anatomy.** `.provider-card` is a flex column, `.provider-card-link` fills
   it, and `.provider-card-body` is a flex column (`gap: var(--space-3)`) that
   holds `.provider-card-category` → `.provider-card-title` →
   `.provider-card-excerpt` → `.provider-card-footer` (which wraps
   `.provider-card-meta` and `.provider-card-cta`). The footer is
   `margin-top: auto` behind a hairline, so location and CTA share one baseline
   in every card of a row — no fixed heights, no absolute positioning.
2. **Logo plate.** `.provider-card-logo` has ONE fixed height (150px) and
   centres its image; `.provider-card-logo-img` is `object-fit: contain` with
   `max-width/max-height: 100%`, so a 12:1 wordmark, a square icon and the
   placeholder all fit without cropping, stretching or changing the card
   geometry. Light mode uses `--color-surface-muted`; **dark mode deliberately
   keeps a light (`--conexao-white`) plate**, because brand logos are authored
   against white and would otherwise disappear on a dark plate. The placeholder
   SVG paints no background of its own, so it reads exactly like a real logo in
   both themes.
3. **Title.** Shared `.card-title` type from `design-system.css`; `min-height:
   2.6em` reserves a two-line area (2 × the shared 1.3 line-height) so a
   one-line and a two-line provider name put the description at the same
   position. The title is never clamped — a provider name is identity.
4. **Description.** Exactly one `<p class="provider-card-excerpt">`,
   `var(--text-sm)`, `line-clamp: 3`, rendered **only when non-empty** (never an
   empty paragraph). The untruncated text stays in the DOM.
5. **Grid.** Scoped `.courses-page .events-grid`: 3 columns at ≥1200px,
   2 columns at ≤1199px, 1 column at ≤768px, every column `minmax(0, 1fr)` so no
   card can be widened by a long word. The global `.events-grid` is untouched,
   so `/eventos/`, `/guias/`, `/blog/` and `/lazer/` keep their own grids.
6. **Regression note (do not "tidy" this line).** The heading's closing tag must
   be emitted **with** its `>`. A `</h2` without `>` makes the browser absorb
   the following `<p class="provider-card-excerpt">` as attributes of the end
   tag: the description paragraph never enters the DOM (its text becomes a bare
   node after the heading) and the orphaned `</p>` adds an empty paragraph to
   every card. Gated by `tests/test-course-provider-card-structure.php`.

### Jobs landing grids (`/empregos/`)

The same "scope it, never edit the shared rule" discipline applies to the Jobs
landing, which is a **static page** (`page-empregos.php`) and therefore carries
none of the archive scope classes `archive.php` adds. Both of its card grids
reuse the shared `.events-grid` wrapper, and `editorial.css` — which loads after
`main.css` — declares that wrapper as two columns (one below 1024px). Without a
scoped rule of their own they rendered 2-up (or 1-up) on desktop:

| Grid | Markup | Own scope |
|---|---|---|
| Unified "Oportunidades de emprego" directory | `.events-grid empregos-opportunities-grid` — `template-parts/employment-opportunities.php` | `.empregos-opportunities` |
| "Onde procurar emprego" resource band | `.events-grid empregos-job-resources-grid` — `template-parts/job-resources.php` | `.empregos-job-resources` |

Each contract lives in `main.css` under its section scope
(`.empregos-opportunities .events-grid`, `.empregos-job-resources .events-grid`)
and they are identical on purpose: 3 columns at ≥1200px, 2 at ≤1199px, 1 at
≤768px (the documented thresholds above), `gap: clamp(20px, 2vw, 28px)` (20px on
mobile), every track `minmax(0, 1fr)`, `align-items: stretch` for common row
heights. At 1440px both grids compute the same 395px track and 28px gap, so the
two sections read as one system. Each selector is (0,2,0), so it wins over
`editorial.css` without `!important`.

Scope boundaries that must hold: the global `.events-grid` (both files), the
homepage's compact preview (`.jobs-home-grid`, a different container scope) and
the two `/empregos/` scopes themselves are independent — neither /empregos/ rule
can reach the other section or the homepage. Gated by
`tests/test-empregos-opportunities-grid.php`.

## Dark Mode

Three states, one engine:

| State | Stored in `localStorage['conexao-theme']` | Renders |
|---|---|---|
| **System** (default) | key absent | follows `prefers-color-scheme` |
| Light | `"light"` | always light |
| Dark | `"dark"` | always dark |

- **Placement** — the site's only `.theme-toggle` (moon/sun SVGs, unchanged) and
  an `Usar tema do sistema` reset live in the footer, inside `.footer-brand`
  (`footer.php`). The header renders no theme control. There is exactly one
  `.theme-toggle` in the DOM at every breakpoint; nothing relocates it.
- **Resolution before paint** — the inline snippet in `header.php`'s `<head>`
  (the documented exception of `docs/engineering-standard.md` §2.2) runs before
  `wp_head()` prints any stylesheet, so the correct theme is the first painted
  frame on every route. Priority is exactly: an allowlisted stored `light`/`dark`
  preference first, the OS preference otherwise. It writes `data-theme="light|dark"`
  (the resolved theme — the only switch the CSS reads),
  `data-theme-preference="system|light|dark"` (the visitor's choice) and
  `color-scheme`. **Only `light` and `dark` are ever stored**: `system` is the
  absence of the key, so an explicit stored `system` (an older build) or any
  invalid value is migrated by removing that one key — a valid manual choice is
  never overwritten, no preference is written during initialisation, and no
  other `localStorage` entry is touched. Existing visitors' `light`/`dark`
  values from the previous two-state version keep working.
- **OS preference** — `matchMedia('(prefers-color-scheme: dark)')`: in the
  snippet for the first paint, and in `main.js`, which subscribes to the query's
  `change` event and re-applies the theme live **while no manual preference
  exists** — a manual choice always wins, and selecting `Usar tema do sistema`
  re-arms the listener. A `storage` listener adopts a choice made in another tab.
  Both listeners are registered exactly once: the media query is cached for the
  page, both handlers are kept by reference, and `initThemeToggle()` is guarded
  against re-entry, so navigation or a repeated initialisation cannot stack a
  duplicate listener. `readThemePreference()` applies the same migration rule at
  runtime.
- **Manual override / reset** — the toggle writes `light`/`dark`;
  `Usar tema do sistema` removes the key and re-resolves from the OS
  immediately. The reset is always rendered (never JS-hidden) so the escape
  hatch stays in one place, and its `aria-pressed` plus accent colour show when
  system mode is active.
- **State indicator** — `Sistema` / `Claro` / `Escuro` are three spans in the
  footer, switched purely by CSS from `data-theme-preference`
  (`editorial.css` §14a), so the word is correct on the first painted frame and
  never one frame behind.
- **CSS** — `dark-mode.css` and `editorial.css` keep `[data-theme="dark"]` as the
  styling switch and every existing token; no colour changed. `editorial.css`
  §3a adds `color-scheme` (browser-native UI follows the resolved theme) and one
  `@media (prefers-color-scheme: dark)` block scoped to
  `:root:not([data-theme])` — the no-JS baseline, which stops matching the moment
  the snippet sets the attribute.
- **Tests** — `tests/test-theme-preference.php` pins the one-toggle/one-engine
  contract; the footer control is verified at 1440/768/375 px in
  `docs/evidence/2026-12-01-theme-preference/`.
- **Green text/icons on dark surfaces** (`.section-eyebrow`, `.section-link`,
  `.featured-article-category`, `.events-section-link`,
  `.quote-author`, `.leisure-card-cta`, `.leisure-card-attr`,
  `.leisure-card-category`, `.conexao-breadcrumb-link`, and the active/hover
  states of the `/lazer/` filter UI — chips, dropdowns, checked radios): the
  dark-mode color is deliberately the dark brand green `#3ab875`
  (`--conexao-primary-text`, defined in the `dark-mode.css` token block)
  rather than `var(--color-primary)`. When page-optimize concatenates CSS, a
  later `:root` — `main.css`'s palette AND the `conexao_customizer_css()`
  inline block emitted by `inc/assets.php` — wins the cascade over the
  `[data-theme="dark"]` token block (equal specificity), so
  `--color-primary` stays at the light value `#0e6b3a` (contrast ~2.3:1 on
  dark tints, ~2.7:1 on the dark background). Green **backgrounds** keep
  `var(--color-primary)`: white text on `#0e6b3a` is 6.5:1 (on `#3ab875` it
  would fail at 2.5:1). Keep this split; don't revert text colors to
  `var(--color-primary)`.

## Accessibility details

- **Carousel pagination dots** (`.sponsors-carousel-dot`): each button is a
  24×24px hit target (WCAG 2.5.8) with the small visible dot drawn via
  `::before`; buttons sit 24px apart (`gap: 0`) so no target is obscured.
- **WhatsApp float**: wrapped in an `<aside>` (complementary landmark) in
  `conexao_whatsapp_button()` so it is contained by a landmark (axe `region`).

## Homepage Hero

The front-page hero is a **full-bleed editorial cover**: the committed Ireland
photograph fills the hero background, with the copy and optional Featured
Apoiadores panel overlaid above it. The panel sits beside the copy and has its
own restrained translucent surface; Quick Access follows the hero directly.
The picture markup and three sources remain pinned by
`tests/test-hero-preload-fallback.php`.

- **Assets**: committed project files output in `front-page.php` via `get_template_directory_uri()` inside a responsive `<picture>` in `.hero-background`. Desktop fallback `<img>`: `conexaobr_Hero_image.png` (2057x764). Desktop WebP source (>=769px): a two-candidate `srcset` ladder — `conexaobr_Hero_image-1600.webp` (1600x594, q88, ~140 KB) plus the `conexaobr_Hero_image.webp` master (2057x764, q88, ~225 KB) with `sizes="100vw"`. Mobile sources (<=768px): `conexaobr_Hero_image_mobile.webp` (900x500, q85, ~100 KB — sized for DPR-2 phones) with the PNG fallback (1683x935) — both 1.8:1. Resolves identically in local and production. **The redesign introduced no new image.**
- **Composition** (one source of truth — the hero is a grid):
  - Desktop (>768px): `.hero-background` and `.site-container` share the first grid row; the background spans the viewport underneath the content. With featured sponsors, `.hero-content--with-sponsors` uses a copy/sponsor split (`1.6fr / .75fr`); without them, the copy remains a single column.
  - Tablet and mobile (<=768px): the copy and sponsor panel remain side by side over the image, with a tighter `1.22fr / 1fr` split (`1.15fr / 1fr` below 600px). Sponsor artwork keeps its portrait 3:4 frame and controls wrap within the panel, including at 320px.
  - A subtle dark-green image gradient preserves white-copy contrast; the sponsor panel uses a translucent green surface so the background remains visible. Commemorative placements keep a separate row below the cover.
  - The `width`/`height` attributes on each `<source>`/`<img>` carry truthful intrinsic metadata only; CSS fully determines the rendered box, so they never stretch or size the image.
- **Featured supporters**: one data-gated `.hero-sponsors` panel inside `.hero-content--with-sponsors` overlays the hero background. It retains the dynamic carousel (scroll-snap, arrows, dots, autoplay, polite live region, `conexao_get_featured_sponsors()` data), its visible “Apoiadores em destaque” heading and portrait artwork. With no featured supporters, the panel is omitted. The separate standard sponsors strip remains after the newsletter.
- **Accessibility**: decorative `<img>` (`alt=""`, `aria-hidden`); `<section aria-label>`; the eyebrow is real text (`.hero-badge`), not an image.
- **Performance**: `loading="eager"` + `fetchpriority="high"` (LCP). The homepage `<head>` emits two media-matched `rel="preload" as="image" fetchpriority="high"` hints at the very top of `header.php`, BEFORE the inline theme-detection `<script>`; `conexao_hero_preload()` in `inc/assets.php` is kept unhooked for reference and mirrors the same markup. The hero box has an explicit `min-height` at every breakpoint, so the composition does not shift when the image decodes. The Google Fonts stylesheet (`conexao-fonts`) loads non-render-blocking (`media="print"` + `onload`, with a `<noscript>` fallback, `conexao_fonts_non_blocking()`), the `preconnect` hints stay, and the cross-origin `rel="preload" as="style"` hint is deliberately not emitted (it would compete with the LCP image preload for the first network slot).
- **Not in Customizer**: the `conexao_hero_image` Media control was removed; only `conexao_hero_title`/`conexao_hero_subtitle` are customisable. The editorial defaults are "Tudo que o brasileiro precisa para viver melhor na Irlanda" and "Guias práticos, notícias, eventos e conteúdos feitos por e para brasileiros que vivem na Irlanda."

#### Firefox speculative-loader fallback (deliberate trade-off)

The desktop hero preload stays, and its `media="(min-width: 769px)"` condition
is correct — it is not a bug and must not be "fixed" by removing it.

Firefox's speculative loader can take a preload's plain `href` **even when the
`media` condition does not match**. On a mobile cold/private load that means a
desktop hero can be downloaded for a viewport that will never display it. The
`<picture>` markup is correct; the wasted request comes from that fallback.

The trade-off chosen instead of touching the responsive system:

| Choice | Consequence |
|---|---|
| Desktop preload's plain `href` points at the **existing 1600w derivative** (`conexaobr_Hero_image-1600.webp`, 139,882 B) instead of the 2057w master (225,488 B) | If Firefox speculates, the waste is bounded at ~137 KiB instead of ~220 KiB |
| `imagesrcset`, `imagesizes`, `media`, `fetchpriority` and the mobile preload are untouched | Responsive selection is unchanged; DPR-2/wide desktops still get the 2057w master from the ladder |
| No server-side or client-side viewport detection, no `Vary`, no device-specific cache key | The cached HTML stays one document for every viewport (a viewport-aware preload would need a `Vary` key and a per-viewport cache entry) |
| The `<picture>` markup remains the single source of responsive selection | Selection stays declarative; no JavaScript is added |

This is a **cost bound, not a bug fix**: nothing here stops Firefox from making
the speculative request. `tests/test-hero-preload-fallback.php`
(`wp-content/themes/conexao-br-irlanda/tests/`) is the gate that keeps the
desktop preload present and keeps its fallback pointing at the 1600w asset.

### Seasonal Halloween presentation

The Halloween welcome is a non-modal, centered overlay within the homepage
hero. Its muted twilight backdrop intentionally de-emphasizes the sponsor
carousel while open; dismissal restores the hero's original interactions. The
markup is emitted only for the enabled Halloween occasion selected by the
existing occasion engine, starts hidden until the deferred initializer runs,
and uses session-only storage keyed by occasion and occurrence year.

The centered PT/EN card uses original inline SVG artwork, a 44px close target,
visible keyboard focus, and no focus trap. The hero content is inert while the
presentation is open. Bats use short CSS flight and wing animations; reduced
motion disables them. The seasonal styles live in
`wp-content/themes/conexao-br-irlanda/assets/css/main.css` and behavior in the
existing `assets/js/main.js` bundle. The
[theme reference](themes/conexao-br-irlanda.md#seasonal-halloween-welcome) owns
the presentation foundation; the light/dark treatment rules below are the
contract.

The Halloween palette is scoped to the presentation and temporary navigation
effect layer. Light mode uses a warm cream card, deep-plum text, and shaded
pumpkin-orange accents; dark mode uses a distinct midnight-plum surface,
warm-white text, and brighter amber/violet illumination. Both follow the
existing root `data-theme` attribute. The inline pumpkin artwork and navigation
effects inherit these CSS custom properties, so changing themes recolors an
in-flight effect without reinitializing JavaScript, resetting the presentation,
or changing the existing `conexao-theme` preference and Halloween dismissal
keys. The locally loaded witch SVG keeps its amber outline; the theme-aware CSS
rim and glow preserve its silhouette without inverting the artwork.

During the active Halloween occasion, eligible same-origin primary-navigation
clicks may carry a single allowlisted effect across a normal document
navigation. The originating page records only a schema version, allowlisted
effect, clock type and start time, target path, and viewport position in a
Halloween-specific `sessionStorage` key; it does not persist query strings or
fragments.
The destination consumes and removes that record before validating its target,
same-origin referrer, active-occasion marker, reduced-motion preference, and
navigation type; refresh and back/forward loads cannot resume it. It resumes
the CSS animation at the elapsed progress; existing bat, pumpkin and ghost
effects remain 1,000 ms, while the rare witch flight is 3,000 ms, with a
3,500 ms state-expiry ceiling. The witch is selected on one in eight eligible
effect rolls (never on consecutive rolls); the existing single-active-effect
guard prevents overlap. Its local SVG is requested only when selected, and
four CSS sparkles remain bounded to that flight. A monotonic
performance clock is used when available, with a bounded wall-clock fallback.
Unavailable/invalid storage or unsupported clock continuity simply omits the
cross-page effect; ordinary link navigation is never intercepted or delayed.
If Navigation Timing cannot identify a fresh document navigation, continuity
is also skipped rather than risking a stale replay.
Reduced-motion users receive neither a persisted nor resumed effect, and the
witch is hidden by the reduced-motion stylesheet. Welcome-card dismissal
remains a separate key and does not disable nav effects. The witch appears
only while the existing selected occasion emits the Halloween marker; no
date/window logic is duplicated. **These rules are the contract**; the theme
tests named in `docs/themes/conexao-br-irlanda.md` assert them.

### Occasional mobile appearances

The existing Halloween effect initializer may show one spontaneous bat,
pumpkin, ghost, or witch at a time on viewports up to 768px. The active
`.seasonal-halloween-active-marker` remains the only eligibility signal; no
date or occasion rule is duplicated in JavaScript. Before the first appearance,
the scheduler waits a randomized 20–30 seconds; later appearances wait 25–35
seconds after the preceding effect finishes. A failed safe-placement attempt
is skipped and retried with the first-appearance range until something is
actually shown.

Pumpkins and ghosts use shuffled, bounded edge/corner candidates; bats and the
witch use deliberate horizontal flight bands. Candidate bounds include CSS
safe-area insets and an 8px clearance, and candidates that intersect visible
text, navigation, controls, forms, or the active greeting are rejected. If no
candidate is safe, the effect is skipped. Spontaneous animations complete at
their CSS durations (bat 900ms, pumpkin 1,100ms, ghost 1,200ms, witch 3,000ms);
the established navigation handoff durations remain unchanged.

The single timer is cleared on hidden-page, pagehide, reduced-motion,
desktop-width, or occasion-marker removal. Returning to an eligible visible
page schedules a fresh bounded delay; elapsed hidden time never creates a
burst. A direct navigation interaction retains priority and cancels an active
spontaneous layer. The welcome-card dismissal remains independent, and theme
changes recolor an in-flight effect through the existing `data-theme` tokens
without restarting the timer. `prefers-reduced-motion: reduce` prevents new
surprises and disables any in-flight CSS animation. The system adds no
persistent preference, sound, asset request, or animation loop. The cadence and
bounds above are the contract, asserted by the seasonal theme tests.

_Last verified: 2026-12-02 by the homepage newsletter-band removal (the template-part table, the heading-scale table, the muted-token usage list and the homepage-structure line no longer describe the removed band; the three-state theme preference change of 2026-12-01 was not re-reviewed by this change)_
