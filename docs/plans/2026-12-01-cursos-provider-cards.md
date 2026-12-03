# Plan — Cursos provider cards: consistent card structure and grid

| | |
|---|---|
| **Task title** | Refine the course provider cards on `/cursos/` |
| **Date** | 2026-12-01 |
| **Author / agent** | Cline (agent) |
| **Branch** | `feature/modern-editorial-redesign` |
| **Repository baseline (starting SHA)** | `25bfe22` |
| **Applicable skill(s)** | `wp-repository` (workflow), `wp-frontend-perf` (template/CSS/asset change) |
| **Plan status** | approved (pre-work) |

## 1. Scope

Refine the presentation of the course-provider cards on the Cursos archive:

- repair the malformed closing heading tag in `template-parts/provider-card.php`
  that silently destroys the description paragraph and leaves a stray empty `<p>`
  in every card;
- give the card one predictable vertical anatomy (logo plate → category → title →
  description → footer with location + CTA) using flex column + `margin-top:auto`
  instead of content-dependent spacing;
- scope a 3/2/1 column grid to `.courses-page` only;
- normalise the logo plate (fixed height, `object-fit: contain`, theme-aware
  background) and make the placeholder behave like a real logo;
- keep the light/dark token contract, the external link behaviour, the filters,
  pagination and infinite scroll untouched.

## 2. Explicit non-goals

- No new post type, meta key, taxonomy, REST route, template part or JS.
- No change to `.events-grid` globally, to `/eventos/`, `/guias/`, `/lazer/` or
  any other archive card (`.event-card`, `.archive-card`, `.post-card`,
  `.leisure-card`).
- No content edit: no provider title, description, category, location, URL or
  logo is rewritten; no import/rollout is run.
- No change to the queries, ordering, pagination markup, `?categoria=` filtering
  or the infinite-scroll contract.
- No refactor of the legacy `.provider-directory` / `.provider-grid` /
  `.course-card` selectors (unused by this template, out of scope).
- No production action of any kind.

## 3. Relevant authoritative documents

| Fact | Owner |
|---|---|
| Change-safety rules, architecture boundaries | `AGENTS.md`, `docs/engineering-standard.md` §0/§3 |
| CSS load order, breakpoints, card-title scale, dark-mode engine | `docs/frontend.md` |
| Template-part inventory and the provider card's STAGE 8/9 contract | `docs/themes/conexao-br-irlanda.md` |
| Course filter bar / `?categoria=` semantics | `docs/routing.md`, `docs/themes/conexao-br-irlanda.md` |
| Test layers and how to run them | `docs/testing.md`, `scripts/README.md` |

Documentation is **not** restated here; the owner wins.

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-frontend-perf` (with `wp-repository` for the loop) |
| **Its preconditions** | running local stack (`docker compose ps` — `wordpress` + `db` up), a before/after measurement of the touched route |
| **Its guardrails that bind this task** | no query/caching change; no new asset; CSS through design-system/dark-mode variables only; no page-specific hack; no test file in the theme ZIP |
| **Its verification commands** | `./scripts/run-tests.sh --only conexao-br-irlanda`, `./scripts/run-tests.sh`, `./scripts/lint.sh` |
| **Its evidence location** | `docs/evidence/2026-12-01-cursos-provider-cards/` |

## 4. Current-state findings (measured, not assumed)

Rendered `/cursos/` from the local Docker stack (`http://localhost:8080`) in
headless Chromium at 320/360/375/390/430/768/1024/1280/1440 px, light and dark.

1. **Root cause of the broken description.** `template-parts/provider-card.php`
   emits the card heading as `...</h2` — the closing PHP tag is followed by no
   `>`. The browser therefore parses `</h2 <p class="provider-card-excerpt">` as
   one malformed end tag, so **no `<p>` element is created**: the description
   becomes a bare text node after the heading (`descParent = TEXT_NODE_AFTER_h2`
   in every measured render), the `.provider-card-excerpt` styles
   (`--text-sm`, 3-line clamp, `flex: 1`) never apply, and the orphaned `</p>`
   produces **one empty `<p>` per card** (`empty p: [1]`). The description
   consequently renders at 16px unclamped body size directly under the title.
2. **Card heights are content-driven**: measured distinct heights per viewport
   `[462, 466, 493]` (430px), `[411, 439]` (1280px) — rows differ because the
   description cannot be clamped.
3. **Grid**: `/cursos/` inherits `.events-grid`, which `editorial.css` sets to
   **2 columns** (and to **1 column** at `max-width: 1024px`). Measured columns:
   1 at 768/1024 px, 2 at 1280/1440 px (603 px wide cards), i.e. no 3-up desktop
   layout and an abrupt 2→1 drop at 1024 px.
4. **Logo plate**: fixed `height: 140px` but the image is capped at
   `max-height: 100px`, so a wide logo renders 190×100, the placeholder 178×100
   and a square logo 100×100 — three different optical sizes. The placeholder
   SVG carries its own baked `#f0faf4` background rectangle, which shows as a
   pale box inside the tinted plate in light mode and as a bright box on the dark
   plate in dark mode.
5. **Footer geometry**: location and CTA are stacked in normal flow (`meta` above
   `cta`), the CTA is a filled pale-green button anchored left, and an empty `<p>`
   sits between description and metadata.

Baseline evidence: `docs/evidence/2026-12-01-cursos-provider-cards/baseline/`.

## 5. Proposed approach

**Template** (`template-parts/provider-card.php`): close the heading tag
properly; compute the trimmed description once and render it **only when
non-empty** inside `<p class="provider-card-excerpt">`; wrap `.provider-card-meta`
and `.provider-card-cta` in a new `.provider-card-footer` so the two share one
bottom row. No behavioural change: same provider URL, same
`target="_blank" rel="noopener noreferrer"`, same whole-card link, same classes
plus one additive wrapper.

**CSS** (`assets/css/main.css`, provider-directory block + `dark-mode.css`):
`.provider-card` becomes a flex column; `.provider-card-body` a flex column with
one `gap` token; `.provider-card-title` reserves a two-line area
(`min-height: 2.6em` = 2 × the shared 1.3 line-height); `.provider-card-excerpt`
is `--text-sm` with a 3-line clamp; `.provider-card-footer` is
`margin-top: auto` + hairline divider, so location and CTA align on every card
regardless of description length. Grid columns are **scoped** to
`.courses-page .events-grid` (3-up ≥1200 px, 2-up 769–1199 px, 1-up ≤768 px)
using the two documented breakpoints; the global `.events-grid` is untouched.
Resting surface stays "border, no shadow" (the documented `.card` convergence,
UI audit T1.7); hover is `translateY(-2px)` + `--shadow-md` + brand border.

Options rejected: (a) clamping the title to 2 lines — would visually cut provider
names, which are identity; (b) pinning the footer with fixed margins/heights —
breaks at other widths and with 3-line titles; (c) editing global `.events-grid`
— changes `/eventos/`; (d) a JS-measured equal-height script — unnecessary, grid
stretch + flex already do it.

**Asset** (`assets/images/courses/provider-placeholder.svg`): drop the baked
`#f0faf4` rectangle so the placeholder is a transparent mark like a real logo and
the single CSS plate colour governs both cases. The artwork is unchanged; only
the opaque background layer is removed.

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/template-parts/provider-card.php` | fix heading close tag, guarded description `<p>`, `.provider-card-footer` | structure + empty paragraph |
| `wp-content/themes/conexao-br-irlanda/assets/css/main.css` | rewrite the provider-directory block, scoped grid | card anatomy, alignment, responsive |
| `wp-content/themes/conexao-br-irlanda/assets/css/dark-mode.css` | logo plate, CTA text-action, footer divider in dark | legibility, contrast |
| `wp-content/themes/conexao-br-irlanda/assets/images/courses/provider-placeholder.svg` | remove opaque background rect | placeholder parity |
| `wp-content/themes/conexao-br-irlanda/tests/test-course-provider-card-structure.php` | new in-process suite | permanent gate for the regression |
| `docs/frontend.md` | provider-card subsection + breakpoint row | knowledge owner |
| `docs/plans/…`, `docs/reports/…`, `docs/evidence/…` | plan/report/evidence | §13/§14 |

## 7. Files explicitly expected NOT to change

`wp-content/plugins/*` (no domain logic change), `plugins.json` (no plugin
change), `archive.php` (grid markup/`data-infinite-scroll` unchanged),
`template-parts/course-filters.php` (filters untouched), `assets/js/main.js`
(infinite scroll untouched), `assets/css/editorial.css` and `leisure.css` (other
archives' owners), every other template part.

## 8. Content / data impact

- Records created / updated / deleted: **none**.
- Portable identifier strategy: n/a (no write).
- Writes content? **No** — no importer, migration or rollout is run.
- PT content changed? **No**.

## 9. Route / HTTP impact

- Routes added/removed/changed: none (`/cursos/`, `/en/cursos/`, `/page/N/`,
  `?categoria=` all unchanged).
- Redirects: none. Sitemap: unchanged. Matrix rows: existing Cursos rows must
  stay green; no new row (the change is not request-semantic).

## 10. Polylang / English impact

- `.provider-card-excerpt` / `.provider-card-category` language read paths are
  untouched (`conexao_provider_card_excerpt()`, `conexao_provider_category_label()`).
- PT immutable: **yes** — no stored meta or content is touched.
- B2 fallback, canonical, hreflang: unchanged. Cache keys: none affected.
- Completeness gate: not applicable (no rollout).

## 11. Security impact

- Capabilities/nonces: none. Escaping: the description stays `esc_html()`,
  category `esc_html()`, URL `esc_url()`, title `the_title()`, alt
  `the_title_attribute()`/`esc_attr()`. One additive wrapper `div` with a class.
- SQL/REST/secrets: none.

## 12. Performance impact

- Queries: **unchanged** (template part only; no new `WP_Query`/`get_posts`).
- Caching/transients: none. Assets: one existing theme CSS file edited (no new
  request); the placeholder SVG loses one `<rect>` (smaller, not larger).
- Measurement: same page weight class; the visible improvement is layout, not
  bytes.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **no** |
| Will a deploy, upload or activation happen? | **no** |
| Who performs it, and how (production has no SSH/WP-CLI)? | n/a — out of scope for this task |
| What is the verification of the production result? | n/a |

## 14. Test plan

- New in-process suite `theme/conexao-br-irlanda/test-course-provider-card-structure.php`
  (renders the real template part for a temporary `course_provider`, deletes it in
  a shutdown handler like the existing excerpt suite): asserts the heading closes
  with `</h2>`, that `</h2`/`</h3` is never followed by `<`, that the description
  is a single non-empty `<p class="provider-card-excerpt">`, that no empty `<p>`
  is rendered, that titles/descriptions survive verbatim, that the footer wraps
  meta + CTA, and that the external link keeps `target/rel`.
- Existing suites that must stay green: `test-course-provider-card-excerpt-language.php`,
  `test-en-course-provider-category-filter.php`, `test-cursos-infinite-scroll.php`,
  `test-ui-convergence-t2.php`, `test-ui-polish-p3.php`.
- Script contract: no `scripts/` change → unchanged.
- Pass = 0 failing assertions in the theme component and no new failing suite
  anywhere else.

## 15. Acceptance matrix plan

No new rows: the change is visual/structural, not request-visible (status, the
markup selectors the matrix uses, canonical and hreflang are unchanged). The
existing Cursos rows are run as a regression check.

## 16. Rollback plan

`git revert` of the single commit restores the previous template/CSS/asset; no
data or cache state is involved, so rollback is complete. Because the previous
template emits a malformed heading tag, rollback re-introduces the broken
description structure — that defect is the reason for the change and is recorded
in the report.

## 17. Documentation plan

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/frontend.md` | new "Course-provider card (Cursos archive)" subsection + a breakpoint row for the scoped grid | — |
| `docs/themes/conexao-br-irlanda.md` | one-line update of the `provider-card.php` inventory row (footer wrapper) | — |

## 18. Release implications

No version bump, no artifact change beyond the edited theme files; a release is
**not** in scope.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| The new wrapper changes DOM assumptions in tests | low | run the card-rendering suites; wrapper is additive |
| Dark-mode light logo plate reads as jarring | medium | measured screenshots at 1280/430 px in dark; documented rationale (brand logos are authored for white) |
| Breakpoint change narrows cards near 1200 px | low | 3-up only ≥1200 px; measured at 1024/1280/1440 |
| Scope creep into `.events-grid`/other cards | medium | every grid rule is scoped to `.courses-page`; `git diff` reviewed for other selectors |

## 20. Verification gates

1. Browser measurement script → 0 empty `<p>`, exactly 1 description `<p>` per
   card, one footer/CTA geometry per row, no horizontal overflow at any of the
   nine widths, both themes.
2. `./scripts/run-tests.sh --only conexao-br-irlanda` → 0 failing assertions.
3. `./scripts/run-tests.sh` → no new failing suite versus the recorded baseline.
4. `./scripts/lint.sh` → PHP syntax/PHPCS/PHPStan unchanged.

## 21. Completion criteria

`docs/engineering-standard.md` §14: intended files only, targeted suite before the
full suite, real numbers in the report, no production action, no Flutter change,
no weakened gate.


