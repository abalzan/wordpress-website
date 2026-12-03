# Plan — Modern editorial redesign (Premium Minimalist + Editorial Magazine)

| | |
|---|---|
| **Task title** | Modern editorial redesign: design system v2, homepage (desktop + mobile), internal pages, dark mode |
| **Date** | 2026-11-29 |
| **Author / agent** | Cline (agent) on behalf of the site maintainer |
| **Branch** | `feature/modern-editorial-redesign` (from `editorial-redesign` @ `ec61d85`) |
| **Repository baseline (starting SHA)** | `ec61d85dbcab7a52de6a9ed08a86b498b653605f` |
| **Applicable skill(s)** | `wp-repository` (scope), `wp-frontend-perf` (presentation, assets, LCP), `wp-update-docs` |
| **Plan status** | approved (user brief of 2026-11-29 authorises the redesign) |

## 1. Scope

Restyle the existing WordPress theme so the site reads as a premium editorial
community platform (Premium Minimalist + Editorial Magazine), **without a rebuild**:

- A new presentation layer, `assets/css/editorial.css`, enqueued last, that
  re-points the existing semantic design tokens (off-white page, deep/brand
  green, soft green surfaces, restrained orange accents, charcoal/muted text,
  light borders) and restyles the shared components: header, hero, quick access,
  editorial content grid, cards, newsletter band, sponsors, footer, single post,
  archives, search, events, directory and pager. Dark mode is carried by the same
  token set through an explicit `:root[data-theme="dark"]` block (no duplicated
  component stylesheets).
- Homepage re-composition using existing queries, helpers and template parts:
  asymmetric editorial hero (copy left / photography right), an eight-tile quick
  access row, a three-column "Em destaque / Mais recentes / Próximos eventos"
  block, the existing newsletter and jobs blocks, and a sponsor strip above the
  footer.
- Footer rebuilt into an editorial footer (brand, explore, community, contact,
  legal) using existing helpers/links.
- Dedicated mobile composition at 320/375/390 px (header, hero, 4x2 category
  grid, stacked editorial block, newsletter, footer).

## 2. Explicit non-goals

- No framework, no build step, no new JS library, no new plugin, no new CPT,
  taxonomy, meta key, route, REST endpoint, cron or template hierarchy entry.
- No change to Polylang behaviour, PT content, URLs, SEO metadata, structured
  data, caching or query shape. Every URL on the homepage keeps coming from the
  existing helpers (`conexao_lang_url()`, `conexao_get_guides_archive_url()`,
  `conexao_get_guide_category_url()`).
- No new image dependency: the hero reuses the committed
  `conexaobr_Hero_image*` assets (the `<picture>` and its three sources stay
  byte-identical), the sponsor strip reuses existing sponsor artwork.
- No production action, no content write, no migration, no release.
- No redesign of the Flutter/mobile repository (explicitly out of scope).
- Not a refactor of `main.css` / `header-nav.css` / `dark-mode.css`: their rules
  are pinned by existing suites (`test-ui-polish-p3`,
  `test-empregos-landing-cta`, `test-header-cta-dark-mode`,
  `test-ui-convergence-t1/t2`) and stay untouched. The redesign lives in the new
  layer, which wins where it must by cascade, not by editing pinned files.

## 3. Relevant authoritative documents

- `AGENTS.md` — boundaries (theme = presentation), safety rules.
- `docs/engineering-standard.md` — §0 change-safety, §3 frontend, §8 testing,
  §14 definition of done.
- `docs/frontend.md` — design tokens, muted/accent text rules (WCAG AA), heading
  and card-title scales, breakpoints, CSS load order, dark-mode notes.
- `docs/themes/conexao-br-irlanda.md` — theme internals.
- `docs/routing.md` — the URLs the homepage links to (unchanged).
- `docs/testing.md` — layers and the permanent gates.

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-frontend-perf` (templates, assets, LCP, caching) with `wp-repository` for scope |
| **Its preconditions** | Running stack inspected (`docker compose ps`: db + wordpress up); baseline captured before changing anything |
| **Its guardrails that bind this task** | No new asset for the hero; LCP preload and `fetchpriority` untouched; no layout shift (explicit aspect ratios / min-heights); reduced-motion respected; no query shape change; token-based colour, no hardcoded hex in components |
| **Its verification commands** | `./scripts/run-tests.sh --only conexao-br-irlanda`, `./scripts/run-tests.sh --scripts`, `./scripts/lint.sh`, Chromium screenshots at 1440/1024/390/375/320 |
| **Its evidence location** | `docs/evidence/2026-11-29-editorial-redesign/` |

## 4. Current-state findings

- Theme version `1.0.5`; CSS load order `fonts -> design-system -> header-nav ->
  main -> (leisure|sponsor) -> dark-mode` (`inc/assets.php`).
- Palette already carries the brief's greens/orange (`main.css` `:root`:
  `--conexao-primary #0E6B3A`, `--conexao-primary-dark #073B2F`,
  `--conexao-accent #F68B1F`); **missing** tokens: off-white `#F7F8F5`, soft green
  `#EDF4EE`, charcoal `#18251F`, muted `#65736B`, light border `#E5EAE5`.
- Page background today is `#ffffff`; the homepage hero is a full-bleed cinematic
  banner with white copy over the image (`aspect-ratio`/`min-height` driven).
- Homepage quick access renders 7 canonical cards in the DOM (5 visible on
  desktop) plus a separate "Precisa de ajuda?" chip panel over the same data;
  `test-homepage-shortcut-consolidation.php` pins that exact split (7 + 5, 12
  unique destinations).
- Homepage editorial block is a 2-column "featured + cards grid" with a
  "Mais Lidos" sidebar; events live in their own section further down.
- Footer is brand + social + legal only — no navigation columns.
- Playwright/Chromium is available locally; the local stack serves the homepage
  (HTTP 200, 88 KB) with real seeded content.

## 5. Proposed approach

**Chosen:** one new, additive presentation layer plus targeted template
re-composition.

1. `assets/css/editorial.css` (enqueued after `conexao-dark-mode`) is the only new
   stylesheet. It declares the editorial raw palette, spacing/type/radius/shadow
   tokens, re-points the semantic `--color-*` (and the few `--conexao-*` aliases
   the components read) for light **and** dark, then restyles components by
   reusing the existing class names. No component is duplicated for dark mode.
2. Homepage: the hero keeps its markup and `<picture>` (pinned by
   `test-hero-preload-fallback.php`) and is **re-composed by CSS** into the
   asymmetric editorial cover: copy left, photography right with an organic
   shape and an orange accent rule.
3. Quick access becomes the brief's eight tiles (Moradia, Saúde, Empregos,
   Documentos, Finanças, Benefícios, Eventos, Ver todos os guias) rendered from
   the SAME canonical `$quick_access_cards` array, merging the five
   "Precisa de ajuda?" destinations into it (single source of truth, no duplicate
   tile). The now-redundant chip panel is removed and the four remaining
   destinations (Lazer, Cursos, Apoiadores, Blog) move into the new footer
   navigation, so **no destination is lost**. The consolidation suite is updated
   to pin the new contract with the same invariants (order, uniqueness, both
   languages, no PHP noise) **plus** a new assertion that the four remaining
   destinations are reachable from the footer.
4. Editorial block: three columns over existing queries — one featured item
   ("Em destaque"), three compact items ("Mais recentes"), two upcoming events
   ("Próximos eventos") using `template-parts/event-preview.php` restyled into a
   date-block row. The separate events section is removed (its content moved, no
   data change); "Onde procurar emprego" stays (pinned by
   `test-empregos-job-resources.php`).
5. Newsletter band and sponsor strip restyled/reused: the newsletter keeps its
   existing form contract; a sponsor strip renders the existing featured
   supporters via `conexao_get_featured_sponsors()` (already transient-cached).
6. Footer rebuilt with the existing helpers and the same social/legal links.

**Rejected:** (a) editing `main.css`/`dark-mode.css` in place — dozens of
assertions pin their text and the cascade there is already documented;
(b) a second full component stylesheet for dark mode — duplicates every
component; (c) hardcoding the mock's sample articles/events — forbidden by the
brief and by §10 of the standard; (d) adding a new hero photograph — the committed
assets already satisfy the LCP contract and its test.

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/assets/css/editorial.css` | **new** | The redesign layer: tokens (light + dark), header, hero, quick access, editorial grid, cards, newsletter, sponsors, footer, internal pages, responsive |
| `wp-content/themes/conexao-br-irlanda/inc/assets.php` | edit | Enqueue `conexao-editorial` last |
| `front-page.php` | edit | Eight canonical cards, three-column editorial block, event rows in column 3, sponsor strip placement |
| `template-parts/event-preview.php` | edit | Editorial date-block row (same data/helpers) |
| `template-parts/newsletter-section.php` | edit | Brief copy/structure (headline + description left, email + button right) |
| `footer.php` | edit | Editorial footer: brand, explore, community, contact, legal |
| `languages/pt_BR.po` / `.mo`, `en_US.po` / `.mo`, `.pot` | edit | New/changed UI strings |
| `wp-content/themes/conexao-br-irlanda/tests/test-homepage-shortcut-consolidation.php` | edit | Pin the new quick-access contract + footer reachability |
| `docs/frontend.md`, `docs/themes/conexao-br-irlanda.md` | edit | Record the new layer, tokens, breakpoints, dark-mode mapping |
| `docs/reports/2026-11-29-modern-editorial-redesign.md` | **new** | Completion report |

## 7. Files explicitly expected NOT to change

- `assets/css/main.css`, `header-nav.css`, `dark-mode.css`, `design-system.css`:
  pinned by suites; the new layer wins by cascade only.
- `assets/js/main.js`: every interaction (menu, toggle, carousel, filters,
  infinite scroll) is untouched; no new behaviour is needed for a visual redesign.
- `header.php`: the hero preload contract and the single theme-toggle/mobile-menu
  markup are pinned; header restyling is CSS-only.
- `plugins.json`, `wp-content/plugins/**`, `scripts/**`, `tests/acceptance/**`:
  no plugin, script, route or HTTP contract changes.
- `assets/images/**`: no new image, no replaced asset.

## 8. Content / data impact

- Records created / updated / deleted: **none**.
- Portable identifier strategy: not applicable (no content write).
- Does this write content? **No.** No dry-run/migration contract applies.
- PT content changed? **No.** Only theme gettext strings change (UI copy), and PT
  URLs/slugs/records are untouched.

## 9. Route / HTTP impact

- Routes added, removed or changed: **none**.
- Redirects: **none**.
- Sitemap coverage: unchanged.
- HTTP matrix rows: none added. The visual contract is verified by the existing
  in-process suites (which render `front-page.php` in both languages) plus local
  screenshots.

## 10. Polylang / English impact

- Translated post types / taxonomies affected: none.
- PT immutable: **yes**.
- B1/B2: unchanged — every homepage link still resolves through
  `conexao_lang_url()` / `conexao_get_guide_category_url()`.
- Canonical, hreflang, switcher: unchanged (no `inc/i18n/**` or SEO file touched).
- Language-scoped cache keys: unchanged (`conexao_home_sponsors`,
  `conexao_home_latest` still used by the same helpers).
- Completeness gate: not applicable; new/changed strings are added to both
  catalogues so no UI string silently falls back.

## 11. Security impact

- Capabilities checked: none added (no write path, no admin surface).
- Nonces: none.
- Sanitisation / escaping: every new template output uses the same
  `esc_html()`/`esc_url()`/`esc_attr()`/`wp_kses_post()` discipline as the code
  it replaces; no new raw echo of user or DB data.
- SQL: none (WP_Query / existing helpers only).
- REST surface: unchanged.
- Secrets: none.

## 12. Performance impact

- Queries: the homepage keeps **two** post queries (featured/recent) and **one**
  event query — the same count as today minus the removed duplicate events
  query. The sponsor strip reuses the already-cached `conexao_home_sponsors`.
- Caching: no new transient, no changed key.
- Assets: one additional CSS file (~1 request on every page, cached
  `immutable` + `filemtime()` versioned). No new image, no new JS.
- Hero LCP: the same preload + `<picture>`; the hero box keeps an explicit
  min-height/aspect ratio so CLS stays at 0.
- Measured after the change with the existing
  `tests/browser/verify-frontend-performance-baseline.py` on the homepage.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **no** |
| Will a deploy, upload or activation happen? | **no** |
| Who performs it, and how (production has no SSH/WP-CLI)? | not in this task |
| What is the verification of the production result? | not applicable |

## 14. Test plan

- In-process suites: `test-homepage-shortcut-consolidation.php` updated to the new
  quick-access contract; the whole theme suite re-run to prove nothing else moved.
- Acceptance: no new rows; the existing routing matrix is re-run.
- Script contract: `./scripts/run-tests.sh --scripts` (static gates).
- Registry drift: not applicable (`plugins.json` untouched).
- Pass numbers: theme suite 0 failures; scripts 0 failures; lint 0 errors; no
  horizontal overflow at 320/375/390/1024/1440; WCAG AA contrast on the new
  tokens (documented ratios).

## 15. Acceptance matrix plan

No rows added. The matrix asserts routes/status/`expect_contains`, none of which
change; the redesign is presentation-only.

## 16. Rollback plan

`git revert` the merge commit (or `git checkout master -- wp-content/themes` and
delete `assets/css/editorial.css`): the change is CSS + templates + gettext only,
so rollback is complete and leaves no residual data. No content reversal is
needed because nothing was written.

## 17. Documentation plan

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/frontend.md` | Add the editorial layer to the CSS load order, record the token mapping (light + dark), the 8-tile quick access contract, the three-column block, and the updated `.btn-primary` semantics | — |
| `docs/themes/conexao-br-irlanda.md` | Note `editorial.css` and the restyled homepage composition | — |
| `docs/plans/` / `docs/reports/` | This plan and the completion report | — |

## 18. Release implications

- Theme version header (`functions.php`: `CONEXAO_THEME_VERSION`) is bumped in the
  same change (asset cache-busting already uses `filemtime()`, so the bump is
  documentation only).
- Artifact allowlist: unchanged (`plugins.json` untouched).
- A release is **not** in scope.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| New `:root` tokens losing to `dark-mode.css`/inline customizer CSS and breaking dark mode | medium | Light tokens are scoped `:root:not([data-theme="dark"])`; dark tokens are `:root[data-theme="dark"]` (higher specificity than both) and every component rule is token-based |
| Quick-access contract change breaking the pinned suite | high (known) | Contract updated in the same commit, invariants preserved and one added (footer reachability) |
| Header overflow at 1024-1280 px with a 9-item menu | medium | Measured at 1024/1180/1280/1440 in Chromium; nav gap/type scale set with `clamp()` |
| Hero re-composition causing layout shift or clipping | medium | Explicit min-height + `object-fit`, no absolute overlay copy, measured CLS |
| Scope creep into restyling every archive detail | high | The layer styles shared components once; surface-specific rules are limited to what the brief names (article, guides/archives, events, directory, search) |

## 20. Verification gates

1. `./scripts/run-tests.sh --only conexao-br-irlanda` -> 0 failures.
2. `./scripts/run-tests.sh --scripts` -> 0 failures.
3. `./scripts/lint.sh` -> 0 errors.
4. `php scripts/generate-registry-docs.php --check` -> no drift.
5. Chromium screenshots at 1440, 1280, 1024, 768, 390, 375, 320 px, light + dark,
   with `document.documentElement.scrollWidth <= clientWidth` on every surface.

## 21. Completion criteria

Per `docs/engineering-standard.md` §14: the plan's scope is what changed, the
targeted suite ran before the full suite, both are reported with real output,
the diff was reviewed, only intended files changed, the docs owner for each fact
was updated, and the report states limitations honestly (e.g. "not visually
verified in Safari", "dark mode verified in Chromium only").
