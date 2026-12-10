# Plan — Homepage UI restoration to the pre-redesign (live) presentation

| | |
|---|---|
| **Task title** | Restore the homepage UI to match the live site (`conexaobr.ie`), keeping the branch's footer theme controls |
| **Date** | 2026-12-01 |
| **Author / agent** | Cline (agent) |
| **Branch** | `feature/modern-editorial-redesign` |
| **Repository baseline (starting SHA)** | `11d55732dff61083b31e42e0e73fb31649d118ed` |
| **Applicable skill(s)** | `wp-repository` (scope/orientation), `wp-testing` (suite updates) |
| **Plan status** | approved |

## 1. Scope

Restore the **homepage only** — `front-page.php`, its homepage-only template
parts and the homepage-only CSS layer — to the presentation the live site runs
today, using `master` as the source of the previous implementation. The branch's
homepage redesign (editorial three-column band, merged quick-access/help band,
sponsor strip, dropped newsletter/quote sections, editorial hero overlay) is
undone on that one route. Everything else on the branch — the editorial layer for
archives, singles, search, courses, events, jobs, blog, sponsors, plus the shared
header and the footer theme control — stays exactly as it is.

## 2. Explicit non-goals

- **Not a branch rollback.** `editorial.css` is not edited, so no other page
  changes appearance or behaviour.
- **Not a header revert.** `header.php` / `header-nav.css` keep the branch's
  navigation and search. The old header theme toggle is **not** reintroduced.
- **Not a footer revert.** `footer.php` keeps the theme preference control
  (system default / light / dark / reset). Only its *homepage* presentation is
  supplied by the new homepage stylesheet, because the homepage no longer loads
  the editorial layer that owns those rules elsewhere.
- **No content, query, route, meta or Polylang change.** Featured Apoiadores,
  the featured/latest/most-read/event/job queries and the `/en/` layer keep their
  existing implementations.
- **No production write, no deploy, no plugin change, no `plugins.json` change.**
- Tempting adjacent work refused: rewriting `editorial.css` into per-route files,
  "cleaning up" the branch's dead hero rules in `main.css`, and re-styling other
  pages to match the homepage.

## 3. Relevant authoritative documents

| Fact | Owner |
|---|---|
| Change-safety principles, scope | `docs/engineering-standard.md` §0, `AGENTS.md` |
| Theme/plugin boundary, presentation ownership | `docs/architecture.md`, `AGENTS.md` |
| Homepage routes, the `/en/` layer, hreflang | `docs/routing.md` |
| Frontend rules: tokens, dark mode, LCP, asset budget | `docs/frontend.md`, standard §3 |
| Test model and executable gates | `docs/testing.md` |
| Theme internals | `docs/themes/conexao-br-irlanda.md` |
| Live visual reference | `https://conexaobr.ie/` (screenshots in evidence) |

A procedure does not live in a document: the workflow used here is
`wp-repository` (plan → build → verify → report).

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-repository` |
| **Its preconditions** | Working tree clean at `11d5573`; branch `feature/modern-editorial-redesign`; no production action in progress |
| **Guardrails that bind this task** | Homepage-only scope; shared files not reverted; no `git reset --hard`; one concern per commit; verify with real numbers |
| **Verification commands** | `./scripts/run-tests.sh --only theme`, `./scripts/lint.sh`, `php scripts/generate-registry-docs.php --check`, Playwright screenshots |
| **Evidence location** | `docs/evidence/2026-12-01-homepage-restoration/` |

## 4. Current-state findings

Measured on the branch before any edit (commands quoted in the report):

1. **Section order differs.** Live renders `hero → quick access → featured →
   help → latest news → events → jobs → newsletter → quote`. The branch renders
   `hero → quick access → editorial band → latest news → events → jobs →
   sponsors strip`, i.e. four sections removed and three restructured.
2. **`front-page.php`**: master 627 lines / 34,263 B → branch 570 lines /
   29,164 B. The hero badge literal changed from "Portal da Comunidade
   Brasileira" to "Brasileiros na Irlanda" and the hero subtitle default from
   "Conectando a comunidade brasileira…" to "Guias práticos, notícias…".
3. **`template-parts/newsletter-section.php` was deleted** on the branch, and its
   CSS was removed from `main.css` (`newsletter-section` selectors: master 15 →
   branch 0) and from `dark-mode.css` (the whole `21. NEWSLETTER` block).
4. **Homepage hero-sponsor composition removed from `main.css`**: the
   two-column `.hero-content--with-sponsors` / `.hero-sponsors` /
   `.sponsors-carousel--hero` block (≈500 lines across the removed hunks) and the
   homepage `.front-page .site-main` mobile section-order block.
5. **New `assets/css/editorial.css`** (3,228 lines, +77,864 B) loads last on every
   route and re-points the semantic tokens globally, so the homepage inherits the
   editorial palette and component treatments (35 `.post-card` rules, 12
   `.section-title`, 16 `.btn`, 10 header, 46 footer rules).
6. Verified with Playwright: blocking `editorial.css` on the current branch
   already reproduces the live header/hero typography, confirming the pre-
   editorial stack (`design-system` → `header-nav` → `main` → `dark-mode`) is the
   live implementation and the redesign lives in the editorial layer.
7. Live page height 5,412 px vs local 3,229 px at 1440 px wide — the structural
   gap is real, not cosmetic.
8. `languages/en_US.po` still carries the newsletter strings, so restoring the
   section needs no catalogue work.

## 5. Proposed approach

**Chosen: route-scoped CSS stack, restored template, no edits to the shared
editorial layer.**

- Restore `front-page.php` from `master` (the previous implementation the live
  site runs), keeping the branch's commemorative dispatch call and every dynamic
  query intact.
- Restore `template-parts/newsletter-section.php` from `master`.
- Add **`assets/css/home.css`** — a homepage-only stylesheet carrying the
  homepage presentation extracted from `master`'s `main.css`/`dark-mode.css`
  (hero sponsor composition + hero carousel, newsletter band in both themes,
  homepage mobile section order/refinements) plus a compact footer-parity block
  for the branch's footer markup (three link columns + theme control), written
  against the classic tokens the homepage actually loads.
- In `inc/assets.php`, load `home.css` **instead of** `editorial.css` when
  `is_front_page()`. Editorial stays byte-identical for every other route.

Options rejected:

| Option | Why rejected |
|---|---|
| Dequeue `editorial.css` globally | Reverts the whole site — forbidden by §6 |
| Keep `editorial.css` and override it on the homepage | Requires re-implementing every shared component (cards, headers, buttons) *and* re-pointing the editorial tokens per theme — a fragile approximation, not the previous layout |
| Rewrite `editorial.css` into per-route files | Large refactor of a shared 3,228-line file; high regression risk for every other page |
| Copy `master`'s `main.css` as a homepage stylesheet | 208 KB stale duplicate — a second source of truth |
| Ship a feature flag / option | Nothing here needs runtime configuration; the route decides |

### Cascade contract

`design-system` → `header-nav` → `main` → `dark-mode` → **`home.css`**
(front page), or → `editorial` (every other route). `home.css` is the last
stylesheet on the route it restores, so it wins over `main.css` where it
re-declares a rule (identical selectors, later origin). It never loads where
## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/front-page.php` | restored from `master` | previous homepage structure, sections, defaults |
| `wp-content/themes/conexao-br-irlanda/template-parts/newsletter-section.php` | restored from `master` | deleted on the branch; live renders it |
| `wp-content/themes/conexao-br-irlanda/assets/css/home.css` | **new** | homepage-only presentation extracted from `master` |
| `wp-content/themes/conexao-br-irlanda/inc/assets.php` | conditional enqueue | front page loads `home.css`, not `editorial.css` |
| `wp-content/themes/conexao-br-irlanda/tests/test-homepage-*.php`, `test-stage7-hero-sponsors.php` | updated assertions | they pin the redesign contract; re-pointed at the restored contract (same intent, new expectations) |
| `docs/plans/2026-12-01-homepage-ui-restoration.md` | new | this plan |
| `docs/reports/2026-12-01-homepage-ui-restoration.md` | new | completion report |
| `docs/evidence/2026-12-01-homepage-restoration/` | new | screenshots + command output |

## 7. Files explicitly expected NOT to change

- `assets/css/editorial.css`, `main.css`, `dark-mode.css`, `header-nav.css`,
  `design-system.css` — shared layers; reverting them would undo work on
  Cursos/Eventos/Empregos/Blog/Guias/Apoiadores.
- `header.php`, `footer.php` — shared chrome, including the footer theme control.
- `assets/js/main.js` — theme preference JS unchanged.
- `template-parts/event-preview.php`, `job-resources-preview.php`,
  `quick-access-card.php`, `help-shortcut-card.php`, `featured-sponsors.php`,
  `quote-section.php` — reused as-is by the restored homepage.
- `wp-content/plugins/**`, `plugins.json`, `scripts/**`, `.github/**`.

## 8. Content / data impact

- Records created / updated / deleted: **none**.
- Portable identifiers: not applicable (no writes).
- Writes content: **no** — read-only queries restored to their master form.
- PT content changed: **no**.

## 9. Route / HTTP impact

- Routes added/removed/changed: **none**. `/` and `/en/` keep the same route.
- Redirects: none. Sitemap: unchanged. HTTP matrix rows: none added; existing
  homepage rows still assert hero, quick access and section headings.

## 10. Polylang / English impact

- Translated post types/taxonomies affected: none.
- PT immutable: **yes**.
- B1/B2 behaviour: unchanged (restored queries keep the `en,pt` widening for the
  event preview).
- Canonical / hreflang / switcher: unchanged files.
- Language-scoped cache keys: unchanged (`conexao_home_latest`,
  `conexao_popular_posts` and their invalidation are untouched).
- Completeness gate: not applicable (no new strings; newsletter strings already
  exist in `en_US.po`).

## 11. Security impact

- Capabilities/nonces: none added.
- Sanitisation/escaping: restored markup is the previously reviewed master markup
  (`esc_html`, `esc_url`, `wp_kses_post`, `esc_attr`).
- SQL: none (WP_Query only). REST: none. Secrets: none.

## 12. Performance impact

- Queries: identical count and identity to `master` (featured 5, most-read up to
  5, latest news 3, events 2, jobs data). The branch's sponsor-strip query leaves
  with its section.
- Caching: unchanged keys.
- Assets: the homepage loads `main.css` + `home.css` instead of `main.css` +
  `editorial.css`; the net effect is a smaller homepage stylesheet payload (the
  editorial layer is 77.8 KB, the new file is the previous homepage subset).
- LCP: hero preload markup and attributes unchanged.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **no** |
| Will a deploy, upload or activation happen? | **no** |
| Who performs it, and how | nobody in this task |
| Verification of the production result | not applicable — local only |

## 14. Test plan

- Update in-process suites: `test-homepage-shortcut-consolidation.php`,
  `test-homepage-mobile-section-headers.php`,
  `test-homepage-mobile-events-heading-row.php`,
  `test-homepage-events-cta-heading-row.php`, `test-stage7-hero-sponsors.php`.
- Add a suite pinning the restored homepage contract (`home.css` enqueued on the
  front page, `editorial.css` not; section order; newsletter/quote present; the
  quick-access/help split; no sponsor strip).
- Script contract: unchanged. Registry drift: unchanged.
- Numeric pass: the theme component exits 0 with every suite `0 failed`, and each
  updated suite reports the same assertion count or higher.

## 15. Acceptance matrix plan

No new HTTP rows: existing homepage rows assert the hero heading, the
"Acesso Rápido" heading and the CTA labels, all kept by the restoration. Manual
HTTP checks captured as evidence: `GET /` and `GET /en/` return 200; the homepage
HTML contains `newsletter-section`, `help-section` and `quote-section`, and no
longer contains `section--editorial` / `section--sponsors`.

## 16. Rollback plan

`git revert` the restoration commit, or `git checkout <sha> -- <path>` for the
changed files. No data, cache or production state to unwind. `home.css` is inert
once `inc/assets.php` stops enqueueing it.

## 17. Documentation plan

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/themes/conexao-br-irlanda.md` | note that the homepage loads `home.css` instead of the editorial layer | — |
| This plan + the report | new | — |

## 18. Release implications

- Version bump: not in scope (no release in this task).
- Artifact allowlist: unchanged (`plugins.json` untouched).
- A release is explicitly **not** part of this task.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| Homepage chrome renders differently from other routes (classic vs editorial) | high (by design) | Deliberate: the live reference *is* the classic chrome; footer-parity rules keep the theme control usable; documented in the report |
| A homepage test still pins the redesign | high | Update to the restored contract — never delete an assertion without replacing its intent |
| `home.css` drifts from `master`'s implementation | medium | Extracted verbatim from `master` by line range; the extraction command is captured in evidence |
| Duplicate footer CSS (homepage parity) | medium | Written against classic tokens only, ~80 lines, labelled as homepage parity |
| Doing too much (rewriting shared CSS) | medium | Non-goals list; shared CSS verified byte-identical at the end via `git status` |

## 20. Verification gates

1. `./scripts/run-tests.sh --only theme` → exit 0, `0 failed` in every suite.
2. `./scripts/lint.sh` → PHPCS/PHPStan clean (no new findings).
3. `git diff --stat` shows only the files named in §6.
4. Playwright screenshots at 1440/1280/1024/768/390/320 versus live.
5. `GET /` and `GET /en/` contain the restored sections and no editorial-only
   sections; `/cursos/`, `/eventos/`, `/empregos/`, `/blog/`, `/guias/`,
   `/apoiadores/` still render with `editorial.css`.

## 21. Completion criteria

`docs/engineering-standard.md` §14: targeted suite before the full suite, real
numbers in the report, no production write, no shared layer reverted, other routes
verified unchanged, limitations stated explicitly.



