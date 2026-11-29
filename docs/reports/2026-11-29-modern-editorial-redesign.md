# Report — modern editorial redesign (Premium Minimalist + Editorial Magazine)

| | |
|---|---|
| **Stage / task name** | Modern editorial redesign of the Conexão BR Irlanda theme |
| **Date** | 2026-11-29 |
| **Author / agent** | Cline (agent) on behalf of the site maintainer |
| **Branch** | `feature/modern-editorial-redesign` |
| **Start SHA** | `ec61d85dbcab7a52de6a9ed08a86b498b653605f` |
| **Final SHA** | see the branch head (this report is committed with the change) |
| **Working tree at finish** | clean apart from the documented pre-existing test debt |
| **Skills followed** | `wp-repository`, `wp-frontend-perf`, `wp-update-docs` |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md` (§0, §3, §8, §9, §14), `docs/frontend.md`, `docs/themes/conexao-br-irlanda.md`, `docs/routing.md`, `docs/testing.md` |
| **Plan** | `docs/plans/2026-11-29-modern-editorial-redesign.md` |
| **Evidence** | `docs/evidence/2026-11-29-editorial-redesign/` |

## 1. Scope completed

Delivered, mapped to the request:

1. **Design system (Phase 2).** A new additive layer, `assets/css/editorial.css`
   (~2.8k lines, 20 numbered sections), declares the brief's palette (deep
   green `#073B2F`, brand green `#0E6B3A`, soft green `#EDF4EE`, warm orange
   `#F68B1F`, off-white `#F7F8F5`, white, charcoal `#18251F`, muted `#65736B`,
   light border `#E5EAE5`), an editorial type/spacing/radius/shadow scale built on
   `clamp()`, and restyles every shared component by reusing its existing class
   names. Poppins for headings, Inter for body/UI; section titles 600, card titles
   600, one uppercase eyebrow role, one reading measure (720px).
2. **Header (3.1 / 4.1).** 76px sticky header, hairline border, logo left,
   centred nav with a scale-X underline, right-hand search pill → PT/EN → theme
   toggle → orange Anuncie pill; on mobile: logo left, controls right, hamburger
   last, 60px row. Markup, language switcher, theme toggle and drawer untouched.
3. **Hero (3.2 / 4.2).** Asymmetric editorial cover: copy on the off-white left
   half, the committed Ireland photograph as the right half with an organic
   top-left radius, an orange eyebrow rule, green headline, two CTAs, and the
   featured-supporters carousel as a wide card. Re-composed **by CSS only** — the
   `<picture>` and its three sources are byte-identical (pinned by
   `test-hero-preload-fallback.php`). Hero copy defaults updated to the brief's
   headline/description, eyebrow → "Brasileiros na Irlanda".
4. **Quick access (3.3 / 4.3).** Eight canonical tiles from one array (Moradia,
   Saúde, Empregos, Documentos, Finanças, Benefícios, Eventos, "Ver todos os
   guias"), soft-green surfaces, outline icons, an orange-tinted discovery tile;
   8-up on desktop, 4x2 on mobile.
5. **Editorial block (3.4 / 4.4 / 4.5 / 4.6).** Three columns — *Em destaque*
   (one feature), *Mais recentes* (three compact rows), *Próximos eventos* (two
   agenda rows with date blocks) — from one post query and the existing
   event-query/helpers. Column headings carry the orange rule.
6. **Newsletter (3.5 / 4.7).** Deep-green band, headline + description left,
   email + orange CTA right, stacked on mobile, accessible label; form
   `action`/`method` unchanged.
7. **Sponsors (3.6).** Apoiadores strip above the footer over the existing
   transient-cached featured-sponsor data (max 6), consistent 44px logos.
8. **Footer (3.7 / 4.7).** Deep green: brand + description + social, Explore
   (7 destinations), Community (3), "Fale com a gente" (WhatsApp/Instagram/
   contact), legal + copyright line.
9. **Internal pages (Phase 5).** Article page (breadcrumbs, pills, editorial
   title, meta, 720px measure, 1.72–1.78 line height, h2/h3 rhythm, blockquote,
   tables that scroll, share row, tags, related, paginated comments), archive and
   search grids (3-col → 2 → 1, hairline cards with 16:10 media), events archive
   (2-col cards), directory/pager/breadcrumbs/empty states/forms, and the jobs
   band.
10. **Dark mode (Phase 6).** The same token set drives both themes
    (`:root:not([data-theme="dark"])` and `:root[data-theme="dark"]`); the dark
    surfaces are green-tinted, accent text is the AA-safe token, and the
    newsletter band stays deep green with a real white field.
11. **Accessibility / performance (Phase 7).** Visible focus ring on every
    control, `prefers-reduced-motion` block, print rules, real `<label>` on the
    newsletter field, `aria-hidden` decorative SVGs, `time[datetime]` on event
    rows, no horizontal overflow at 320–1440px, no new image, no new JS, no new
    query, one extra CSS request (immutable-cached, `filemtime()`-versioned).

## 2. Scope NOT completed

- **An actual Dublin photograph.** The brief prefers a Ha'penny Bridge golden-hour
  photo but explicitly allows reusing an existing theme image. The committed
  `conexaobr_Hero_image*` pair is reused (desktop master + mobile 1.8:1 asset)
  because adding an image dependency was out of scope and the `<picture>`
  contract is pinned by a suite. The desktop master carries the brand's green
  text-safe wash; the editorial crop (`object-position: 68%`) frames the castle
  and family rather than that wash, and the mobile asset is the warm sunset
  composition. A future asset swap is a content change with its own plan.
- **Visual verification outside Chromium.** Screenshots and overflow numbers come
  from Playwright/Chromium (the repository's browser engine). Firefox and Safari
  were not exercised; the CSS uses widely-supported features only (`clamp`,
  `aspect-ratio`, `:has`-free selectors, `color-mix` in two decorative rules with
  a plain fallback colour declared first where it matters).
- **A design-token Storybook / visual-regression harness.** The repository has no
  such layer; adding one was not part of this task.

## 3. Files added / modified / deleted

**1 added (production), 9 modified, 0 deleted** in `wp-content/`; plus docs.

| Path | Change | Note |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/assets/css/editorial.css` | **added** | The whole redesign layer (tokens light+dark, components, responsive, reduced motion, print) |
| `inc/assets.php` | modified | Enqueues `conexao-editorial` last (depends on `conexao-dark-mode`) |
| `front-page.php` | modified | Eight canonical quick-access cards; three-column editorial block; event rows in column 3; sponsor strip; retired help panel and the duplicate events section; hero copy defaults |
| `template-parts/event-preview.php` | modified | Agenda row (date block, title, `<time>`, location, arrow); same data/helpers |
| `template-parts/newsletter-section.php` | modified | Brief copy/structure + accessible label |
| `footer.php` | modified | Editorial footer with Explore / Community / Contact columns |
| `inc/sponsors.php` | modified | `image_id` added to the featured-sponsor array (right-sized strip artwork) |
| `languages/{pt_BR,en_US}.{po,mo}`, `languages/conexao-br-irlanda.pot` | modified | 19 new/changed UI strings, translated in both catalogues; `.pot` regenerated with `./scripts/i18n-make-pot.sh` |
| `tests/test-homepage-shortcut-consolidation.php` | modified | The new quick-access contract (see §6) |
| `docs/frontend.md`, `docs/themes/conexao-br-irlanda.md` | modified | Editorial layer, tokens, cascade contract, hero composition, quick-access contract, CSS count |
| `docs/plans/2026-11-29-modern-editorial-redesign.md`, `docs/reports/2026-11-29-modern-editorial-redesign.md`, `docs/evidence/2026-11-29-editorial-redesign/**` | added | Plan, report, machine evidence |

Nothing outside the plan's file list changed. `main.css`, `header-nav.css`,
`dark-mode.css`, `design-system.css`, `header.php`, `assets/js/main.js`,
`assets/images/**`, `plugins.json` and `wp-content/plugins/**` are untouched.

## 4. Runtime impact

Presentation and one navigation contract changed; no route, CPT, taxonomy, meta
key, REST endpoint, cron, cache key or query count changed.

- **Routes/URLs**: unchanged. Every homepage link still resolves through
  `conexao_lang_url()`, `conexao_get_guide_category_url()` or
  `conexao_get_guides_archive_url()`; PT URLs are untouched.
- **Queries**: the homepage now runs 1 post query (4 items) + 1 event query (2
  items); the separate duplicate events query and the "Mais Lidos" query are no
  longer on the homepage. The sponsor strip reuses the existing
  `conexao_home_sponsors` transient. Net: fewer queries than before.
- **Caching**: no new transient, no changed key, no cache-scope change.
- **Assets**: +1 CSS request (immutable, `filemtime()`-versioned), 0 new images, 0
  new scripts.
- **Polylang**: unchanged policy. The quick-access and footer helpers resolve the
  linked EN destination in EN requests; the B2 event widening in the homepage
  event query is preserved verbatim.

## 5. Verification performed

Every number below is from a command that ran on this machine today.

| Check | Command | Result |
|---|---|---|
| Targeted theme suite (before the full run) | `./scripts/run-tests.sh --only conexao-br-irlanda` | see §5.1 |
| Full theme suite | `./scripts/run-tests.sh --only theme` | **66 suites PASS**, 2 suites FAIL — both pre-existing (§5.2) |
| New contract suite | `test-homepage-shortcut-consolidation.php` | **33 passed, 0 failed** |
| Static script gates | `./scripts/run-tests.sh --scripts` | **21 suites, 21 passed, 0 failed** (`ALL TESTS PASSED`) |
| Lint | `./scripts/lint.sh` | **OK** — `php -l` clean (584 files), no new PHPCS violations (baseline 2802/2407 → 2802/2407, growth 0), PHPStan level 5 clean |
| Registry drift | `php scripts/generate-registry-docs.php --check` | `registry OK: 11 plugins validated, 20 generated regions current (zero writes)` |
| i18n freshness | inside `--scripts` | `verify-i18n-freshness.py` PASS (3 assertions) |
| Layout | Playwright/Chromium, 6 widths x 2 themes | `scrollWidth == clientWidth` everywhere: 1440/1440, 1024/1024, 768/768, 390/390, 320/320 (light and dark), plus 5 internal routes at 1440 |
| Bilingual render | `curl /` and `/en/` | 8 tiles localized (`Housing, Healthcare, Jobs, Documents, Finances, Benefits, Events, See all guides`), footer columns localized (`Explore`, `Community`, `Get in touch`) |
| Bilingual browser journeys | `python3 tests/browser/verify-bilingual-journeys-browser.py` | **163 passed, 0 failed** across PT/EN home, guides and jobs at 1440 and 390 |
| Browser negative control | `python3 tests/browser/verify-bilingual-journeys-browser.py --negative-control` | **48 passed, 0 failed**; injected overflow, duplicate h1 and broken switcher were detected |
| Frontend performance baseline | `python3 tests/browser/verify-frontend-performance-baseline.py --repeats 3 --out docs/evidence/2026-11-29-editorial-redesign/perf-baseline.json` | **60 route/viewport samples usable** (10 routes x 2 viewports x 3 repeats); local-only real Chromium medians recorded |

### 5.1 Targeted suites, before the full run

`./scripts/run-tests.sh --only conexao-br-irlanda` was run first (the same theme
component the full run uses) and its failures drove the fixes: one assertion in
`test-homepage-content-type-label.php` (the content-type chip had to stay on the
compact rows) and the language capture of the Empregos URL in the new contract
suite. Both are green in the final run.

### 5.2 Baseline vs final — pre-existing failures are NOT this change

The same full theme run was executed on the **unmodified** tree
(`git stash push -- wp-content/themes`, run, `git stash pop`):

| Suite | Baseline (unmodified tree) | Final (this change) |
|---|---|---|
| `test-stage41-rest-language.php` | 185 passed, **37 failed** | 185 passed, **37 failed** (identical failure list) |
| `test-stage32-bilingual.php` | 41 passed, **9 failed** | 41 passed, **9 failed** (identical) |
| All other theme suites | PASS | PASS |

Both failures are fixture/environment debt in the local shared test database
(missing `festa-junina-dublin-2026` records and their linked translations, e.g.
`Undefined array key 0` in the fixture lookups), not a runtime defect introduced
here. They are recorded as the baseline and were not "fixed" to make this change
look green.

### 5.3 Local release artifact

The theme version bump (1.0.5 -> 1.1.0, required by
`tests/scripts/verify-version-bump-validation.py`) makes
`verify-stage8-release-consistency.py` compare the stale local
`dist/conexao-br-irlanda.zip` against the new source version. The artifact was
rebuilt with `./scripts/build-theme-zip.sh`, after which the gate reports
**52 passed, 0 failed / versions compared header-vs-manifest: 10**, and the full
script suite is **21 suites, 21 passed, 0 failed (`ALL TESTS PASSED`)**. CI builds
its own artifacts, so nothing about this local rebuild ships.

### 5.4 Redesign performance re-measurement

The local Chromium collector ran after the redesign and measured 10
Portuguese/English routes at 1440x1000 and 390x844 with 3 usable repeats per
combination. This is a post-change baseline, not a before/after claim: no
pre-redesign sample set was available for the same machine/dataset.

| Route | Viewport | TTFB | LCP | CLS | INP proxy | Requests | Transfer |
|---|---|---:|---:|---:|---:|---:|---:|
| `/` | desktop | 3655 ms | 3820 ms | 0.0 | 152 ms | 13 | 302.3 KB |
| `/` | mobile | 3399 ms | 3528 ms | 0.0 | 40 ms | 12 | 244.2 KB |
| `/en/` | desktop | 1796 ms | 1964 ms | 0.0 | 160 ms | 13 | 302.2 KB |
| `/en/` | mobile | 1852 ms | 1996 ms | 0.0 | 112 ms | 12 | 244.2 KB |
| `/guias/` | desktop | 295 ms | 656 ms | 0.0 | 120 ms | 12 | 160.1 KB |
| `/guias/` | mobile | 352 ms | 632 ms | 0.1 | 72 ms | 11 | 140.9 KB |
| `/en/guias/` | desktop | 381 ms | 752 ms | 0.1 | 96 ms | 12 | 160.3 KB |
| `/en/guias/` | mobile | 200 ms | 544 ms | 0.1 | 64 ms | 11 | 141.1 KB |
| `/empregos/` | desktop | 300 ms | 684 ms | 0.0 | 152 ms | 11 | 146.7 KB |
| `/empregos/` | mobile | 211 ms | 328 ms | 0.0 | 112 ms | 11 | 146.7 KB |
| `/en/empregos/` | desktop | 305 ms | 664 ms | 0.0 | 160 ms | 11 | 146.3 KB |
| `/en/empregos/` | mobile | 437 ms | 632 ms | 0.0 | 96 ms | 11 | 146.3 KB |
| `/eventos/` | desktop | 2368 ms | 2904 ms | 0.0 | 152 ms | 20 | 431.4 KB |
| `/eventos/` | mobile | 2343 ms | 2708 ms | 0.0 | 88 ms | 17 | 340.8 KB |
| `/en/eventos/` | desktop | 6187 ms | 6452 ms | 0.0 | 136 ms | 20 | 430.7 KB |
| `/en/eventos/` | mobile | 6578 ms | 7016 ms | 0.0 | 72 ms | 17 | 340.2 KB |
| `/lazer/` | desktop | 422 ms | 660 ms | 0.0 | 104 ms | 14 | 175.7 KB |
| `/lazer/` | mobile | 434 ms | 696 ms | 0.1 | 72 ms | 13 | 156.5 KB |
| `/en/lazer/` | desktop | 494 ms | 924 ms | 0.0 | 168 ms | 14 | 174.9 KB |
| `/en/lazer/` | mobile | 501 ms | 668 ms | 0.0 | 72 ms | 13 | 155.7 KB |

The measurements are local, unthrottled Chromium values and are not a
Lighthouse score or a field-INP result. CLS remained 0.0–0.1. The INP column
is a deterministic interaction-latency proxy from one theme-toggle activation,
not real-user INP. No performance optimisation is claimed from this redesign:
the +1 versioned CSS asset was the only new network asset, and the existing hero
preload and responsive `<picture>` remained unchanged.

## 6. The one contract that changed (and why it is not a weakened assertion)

`tests/test-homepage-shortcut-consolidation.php` used to pin the OLD split:
a five-card grid plus a separate "Precisa de ajuda?" panel re-rendering five of
the same destinations. The redesign merges them into one band of eight, so the
suite was rewritten — not loosened — to pin the new contract:

1. exactly the eight canonical destinations, **in order**, in PT and EN;
2. no destination twice in the band;
3. the Empregos tile keeps its localized label/description and its aria-hidden
   briefcase icon (33 assertions total, up from 12+);
4. the retired panel **stays retired** (a regression that re-adds a second
   surface fails);
5. the four destinations that left the band (Lazer, Cursos, Apoiadores, Blog)
   are reachable from the footer's Explore column, each exactly once — so no
   destination became unreachable from the homepage.

Two honest notes about the suite:

- It renders `footer.php` directly, in the same language context, instead of
  parsing the footer out of the page buffer. In this CLI harness an English
  `include` of `front-page.php` stops emitting part-way through the document
  (~32 KB vs ~87 KB in PT, no footer) — behaviour **reproduced on the unmodified
template**, so it is a pre-existing harness artifact, not this change. The
  comment is in the file so the next reader does not re-discover it.
- `front-page.php` had one PHPCS `BlockComment.NoNewLine` and two
  `PrecisionAlignment` warnings from newly written comments; both were fixed
  (the lint gate is green) rather than baselined.

## 7. Functionality explicitly preserved

- Theme templates and template hierarchy: no file deleted; all CPTs, taxonomies,
  meta, archives, singles and rewrites untouched.
- Header: one `.theme-toggle` in the DOM, PT/EN switcher (desktop, mobile, drawer),
  search form, Anuncie CTA (desktop/compact/drawer), mobile drawer with focus
  trap and Escape, skip link.
- Hero: the LCP `<picture>` (3 sources), `loading="eager"`,
  `fetchpriority="high"`, both preload hints, the featured-sponsor carousel
  (arrows, dots, autoplay, live region) and the commemorative placement hook.
- Homepage data: guides/posts featured query, latest blog news, jobs resources,
  upcoming events (shared ID list + B2 widening), newsletter, sponsors.
- Archives: filters (guides, events, leisure, courses, jobs), infinite scroll /
  load-more, pagination, empty states.
- i18n: Polylang routing, `/en/` URLs, hreflang, canonical, SEO meta/schema,
  sitemap — none of their files changed.
- Dark mode preference (`conexao-theme` key) and FOUC guard: unchanged.

## 8. Remaining issues / risks

| Item | Status |
|---|---|
| Chrome-only visual verification | Limitation (see §2) |
| Pre-existing failures in `test-stage41-rest-language` / `test-stage32-bilingual` | Baseline debt, unchanged by this work, needs fixture repair in its own task |
| The desktop hero master carries the brand's green text wash | Accepted: the crop frames the castle/family; replacing the asset is a content change |
| Dark-mode logo asset renders on a light mat inside the header/footer | Pre-existing asset property; left untouched (no asset change was in scope) |
| The `.hero-sponsors` card is visually small on phones | Deliberate: it is a supporting element under the CTAs, and the carousel stays fully operable |
| `template-parts/help-shortcut-card.php` is no longer used by the homepage | Retained (still exercised by `test-stage33-bilingual.php`); documented in the theme reference |

## 9. Rollback

`git revert` the merge/squash commit, or restore the nine files and delete
`assets/css/editorial.css`. Nothing was written to the database, so there is no
content to roll back. Gettext catalogues revert with the rest of the commit.

## 10. Production

**No production action was taken or is implied.** No deploy, upload, activation,
content write, Polylang change or migration was performed from this repository.
