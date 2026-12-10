# Plan — one shared header on every route (homepage header as the reference)

| | |
|---|---|
| **Task title** | Make `.main-header` identical on every route, with the homepage header as the reference |
| **Date** | 2026-12-02 |
| **Author / agent** | Cline (agent) |
| **Branch** | `feature/modern-editorial-redesign` |
| **Repository baseline (starting SHA)** | `2267583` (`docs: record the homepage restoration`) |
| **Applicable skill(s)** | `wp-repository` (scope/reuse), `wp-frontend-perf` (templates + cascade), `wp-testing` (suite + probes), `wp-update-docs` |
| **Plan status** | approved |

## 1. Scope

Make the shared header (`header.php` → `.site-header` / `.main-header`) render
**identically** on every route: same height, container geometry, logo box,
navigation typography/spacing/active state, language switcher, search, "Anuncie
Aqui" CTA, mobile/tablet row order, drawer, and both themes. The homepage
presentation is the reference; the fix removes the *route-scoped restyle* of the
shared header so the one implementation in `header-nav.css` governs everywhere.

## 2. Explicit non-goals

- **No header redesign.** No new component, no new visual idea, no change to the
  homepage header itself.
- **No page-body redesign.** The editorial layer keeps its hero, bands, cards,
  archives, footer, article and search styling on the routes that use it.
- **No new CSS-override arms race.** No per-page or per-archive header selectors;
  the conflicting route-layer rules are deleted, not out-specified.
- **No template rewrite.** `header.php` markup stays as it is (it is already the
  single shared implementation); `wp_nav_menu()` stays dynamic.
- **No theme toggle in the header.** It stays in the footer (`footer.php`).
- **No production action, no content write, no database change.**
- Not touched: plugins, `plugins.json`, `scripts/**`, routes, redirects, queries,
  Polylang configuration, JavaScript behaviour.

## 3. Relevant authoritative documents

| Fact | Owner |
|---|---|
| Change-safety, definition of done | `docs/engineering-standard.md` §0, §3 (frontend), §8 (tests), §14 |
| Load order + one visual layer per route | `docs/frontend.md` (§"CSS files", §"The editorial layer"), `docs/themes/conexao-br-irlanda.md` (§"CSS Architecture") |
| Header ownership and behaviour | `docs/themes/conexao-br-irlanda.md`, `docs/frontend.md`, `header.php`, `assets/css/header-nav.css` |
| Theme preference contract (footer control, no header toggle) | `docs/frontend.md` §"Theme preference", `tests/test-theme-preference.php` |
| Test layers and discovery | `docs/testing.md`, `./scripts/run-tests.sh --list` |

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-repository` (orientation/scope) → `wp-frontend-perf` (templates, assets, cascade) → `wp-testing` → `wp-update-docs` |
| **Its preconditions** | Clean tree on the working branch; local stack running (`docker compose ps`); baseline suite result captured **before** editing |
| **Its guardrails that bind this task** | No second header system; no behaviour change hidden in a refactor; the theme owns presentation only; never weaken a gate |
| **Its verification commands** | `./scripts/run-tests.sh --only theme`, `./scripts/lint.sh`, `php scripts/generate-registry-docs.php --check`, browser probe |
| **Its evidence location** | `docs/evidence/2026-12-02-header-consistency/` |

## 4. Current-state findings

Verified by reading the code and by a Chromium probe of the running stack
(`docs/evidence/2026-12-02-header-consistency/header-before.json`).

1. **The markup is already shared.** Every template (`front-page.php`, `home.php`,
   `archive.php`, `index.php`, `page.php`, `single.php`, `search.php`, `404.php`,
   `single-leisure.php`, `single-sponsor.php`, `page-*.php`) calls `get_header()`,
   and `header.php` is the only header implementation. There is no second header.
2. **The CSS is not.** `inc/assets.php` loads exactly one *route-scoped
   presentation layer* last: `home.css` on `is_front_page()`, `editorial.css` on
   every other route. `editorial.css` §6 re-declares the shared header — geometry,
   typography, logo box, search, CTA, control order — and its `:root` token blocks
   re-point `--color-*`, `--conexao-border`, `--conexao-*radius*` and
   `--conexao-container`. Because it loads **last**, it wins on every route except
   the homepage.
3. **Measured consequences (homepage reference → other routes):**
   `.main-header` padding `16px 0` → `0`; row height 80px → 76/64/60px;
   header container 1200px → 1240px (a 20px lateral shift of the logo and CTA);
   logo box `3/2` → `12/5`; nav `font-size` 14px → 15px (13px → 14px at
   1025–1280px); nav `gap` 16px → `clamp(2px,1vw,18px)`; search becomes a pill and
   is hidden 1025–1280px; hamburger `48px` → `40/38px`; on ≤1024px the hamburger
   moves from first to **last** in the row; the mobile instance of the language
   switcher is restyled.
4. **A colour trap on the same routes.** `editorial.css` has a base
   `body a { color: … }` rule at specificity (0,1,1), which outranks
   `header-nav.css`'s `.header-cta`/`.language-switcher-item` (0,1,0). On
   editorial routes the "Anuncie Aqui" label therefore inherits the editorial link
   colour instead of the pinned white — the light-mode twin of the dark-mode bug
   `tests/test-header-cta-dark-mode.php` documents.
5. **The header is shared chrome.** The 2026-12-01 homepage restoration report
   states it explicitly: the header is *not* route-specific, it renders "the
   classic presentation" and the reference matches it.

## 5. Proposed approach

**Chosen: make `header-nav.css` the single owner of the shared header and delete
the header restyle from the route layer.**

1. Delete every header/drawer rule from `editorial.css` (the §6 header block, the
   header parts of the §18 responsive blocks, the dead `.nav-link` reduced-motion
   entry, and `.site-header` in its print list). Colour tokens it re-points at
   `:root` stay — they are the editorial *content* palette, not a header rule.
2. Pin the header row's **container geometry** to the canonical, route-independent
   container in `header-nav.css`, so the editorial 1240px content measure cannot
   move the header row. A route-stable base token is declared once in `main.css`
   (`--conexao-container-base`), so no second magic number is introduced.
3. Raise the header's own link rules to header scope (`.main-header .header-cta`,
   `.header-actions a.language-switcher-item`, …) so no base anchor rule from a
   route layer can repaint chrome. Same declarations, header-scoped selectors —
   no new colours.
4. Keep the no-JS `prefers-color-scheme` **logo swap** that editorial.css carried:
   move it next to the shared header rules (it is header behaviour, not an
   editorial decision), so every route keeps it and the homepage gains it.

**Rejected:**

| Option | Why rejected |
|---|---|
| Add `!important` / per-page overrides on top of editorial | The brief forbids it; it multiplies the thing that caused the bug |
| Revert `editorial.css` entirely | Destroys the branch's editorial work on every other page |
| Re-baseline the homepage onto the editorial header | The homepage is the required reference, not the other way round |
| Scope editorial's token blocks away from `:root` | Its `--ed-*` tokens are also consumed by chrome-adjacent overlays (drawer, modals) outside `.site-content`; high regression risk for no layout gain |
| Copy the header into each template | Introduces the second header system the brief forbids |

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `assets/css/editorial.css` | Delete the header/drawer restyle (§6 + header rows of §18, reduced-motion, print entry) | The route layer must not redefine shared chrome |
| `assets/css/header-nav.css` | Header row container geometry; header-scoped link selectors; no-JS logo swap; ownership comment | Single owner of the shared header |
| `assets/css/main.css` | One route-stable `--conexao-container-base` token (no value change) | Gives the header a container width the route layer cannot re-point |
| `tests/test-header-shared-consistency.php` | New in-process contract suite | Fails if the header is restyled by a route layer again |
| `docs/themes/conexao-br-irlanda.md`, `docs/frontend.md` | State header ownership + the route-layer exclusion | Documentation of the new contract |
| `docs/plans/…`, `docs/reports/…`, `docs/evidence/2026-12-02-header-consistency/` | Plan, report, probe output + screenshots | Required evidence |

## 7. Files explicitly expected NOT to change

`header.php`, `footer.php`, every `template-parts/**`, every page template
(`front-page.php`, `home.php`, `archive.php`, `single.php`, `page*.php`,
`search.php`, `404.php`), `inc/assets.php` (the one-layer-per-route switch stays),
`inc/navigation.php`, `assets/js/main.js`, `assets/css/home.css`,
`assets/css/dark-mode.css`, `assets/css/design-system.css`,
`assets/css/leisure.css`, `assets/css/sponsor.css`, every plugin,
`plugins.json`, `scripts/**`. No route, query, cache key, capability or
Polylang setting changes.

## 8. Content / data impact

- Records created / updated / deleted: **none**.
- Portable identifier strategy: not applicable (presentation only).
- Does this write content? **No.** No importer, migration, seed or repair runs.
- PT content changed: **no**.

## 9. Route / HTTP impact

- Routes added, removed or changed: **none**.
- Redirects needed: **none**.
- Sitemap coverage: unchanged.
- HTTP matrix rows: none added; the existing acceptance rows for `/`, `/cursos/`,
  `/eventos/`, `/empregos/`, `/blog/`, `/guias/`, `/apoiadores/` must keep passing.

## 10. Polylang / English impact

- Translated post types / taxonomies affected: **none**.
- Is PT immutable in this change? **Yes.**
- B1/B2 fallback: untouched.
- Canonical, hreflang and language-switcher behaviour: untouched — the switcher
  keeps the same renderer (`conexao_language_switcher()`), the same translated
  destinations and the same `is-current` marker; only its header CSS specificity
  changes.
- Language-scoped cache keys affected: none.
- Completeness gate: not applicable (no content change).

## 11. Security impact

- Capabilities checked: none added (no new write path, no admin screen).
- Nonces: none.
- Sanitisation / escaping: no template change, so no new output; existing
  escaping in `header.php` is untouched.
- SQL / REST / secrets: untouched.

## 12. Performance impact

- Queries added or removed: **none**.
- Caching: no transient key changes.
- Assets: no new file, no new request. `editorial.css` shrinks (fewer bytes on
  every non-home route); `header-nav.css` and `main.css` grow by a few hundred
  bytes and are already loaded everywhere.
- Expected improvement: fewer conflicting rules to evaluate for the header, and a
  smaller `editorial.css` payload. Measured by the same probe (stylesheet presence
  and header metrics), not claimed as a byte win without a number.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **no** |
| Will a deploy, upload or activation happen? | **no** |
| Who performs it, and how (production has no SSH/WP-CLI)? | nobody — out of scope; production changes need their own authorised release step |
| What is the verification of the production result? | not applicable (nothing deployed) |

## 14. Test plan

- In-process suite to add: `tests/test-header-shared-consistency.php` — asserts
  (a) `editorial.css` carries no header/drawer restyle, (b) the
  `--conexao-container-base` token exists once and `header-nav.css` consumes it,
  (c) the header CTA / language-switcher selectors outrank a base `body a` rule,
  (d) the no-JS logo swap lives in a shared file, (e) no `.theme-toggle` inside the
  header in `header.php` while the footer keeps exactly one.
- Existing suites that must stay green: `test-header-cta-dark-mode.php`,
  `test-theme-preference.php`, `test-homepage-restored-layout.php`,
  `test-nav-menu-regression.php`, `test-header-menu-selection.php`,
  `test-ui-convergence-t1`/`t2`, `test-ui-polish-p3`.
- Script contract: unchanged (`tests/scripts/verify-*.py` untouched).
- Registry drift: `php scripts/generate-registry-docs.php --check` (no change
  expected).
- Pass definition: 0 failures in the theme component, 0 new lint findings, and the
  browser probe showing **identical** header metrics on every route at every
  probed width, in both themes.

## 15. Acceptance matrix plan

No new matrix rows: the change is presentation-only and request-visible behaviour
(status, headers, links) is unchanged. The existing rows are the regression net.

## 16. Rollback plan

`git revert` the code commit and the docs commit; nothing else. No data, no cache,
no production state. The pre-change numbers are captured in
`docs/evidence/2026-12-02-header-consistency/header-before.json`, so a revert can
be verified by re-running the probe.

## 17. Documentation plan

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/themes/conexao-br-irlanda.md` | Header ownership: `header-nav.css` owns the shared header; `editorial.css` restyles content, not chrome | — |
| `docs/frontend.md` | The editorial layer's scope excludes the shared header; the container-base token | — |
| `docs/plans/2026-12-02-shared-header-consistency.md` | This plan | — |
| `docs/reports/2026-12-02-shared-header-consistency.md` | The report | — |

## 18. Release implications

- Component version bump: not required for a CSS-only fix on a feature branch; the
  theme version (`CONEXAO_THEME_VERSION`) is unchanged.
- Artifact allowlist: unaffected (`plugins.json` untouched).
- A release is **not** in scope.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| Deleting editorial header rules leaves an editorial page off where the header was part of its composition | Medium | Probe every route at 10 widths × 2 themes against the homepage; screenshots archived |
| The editorial palette still maps the semantic tokens, so a header colour could drift between generations | Medium | Measured explicitly in the probe; residual differences reported with numbers instead of claimed away |
| Over-reach into editorial page bodies | Medium | Only header/drawer selectors deleted; every edited hunk reviewed against the diff |
| Breaking the dark-mode CTA pin | Low | `dark-mode.css` untouched; `test-header-cta-dark-mode.php` must stay green |
| A dead rule left behind confuses future readers | Low | The new suite asserts editorial.css contains no header selectors |

## 20. Verification gates

1. `./scripts/run-tests.sh --only theme` → 0 failures in the new + named suites.
2. `./scripts/lint.sh` → syntax / PHPCS / PHPStan clean.
3. `php scripts/generate-registry-docs.php --check` → zero drift.
4. Browser probe → identical `main-header` height, container width/offset, logo
   box, nav font-size/gap, active-state colour, CTA box/colour, search visibility
   and control order on all probed routes, at 1440/1366/1280/1024/768/430/390/375/360/320,
   light and dark.
5. `curl` status codes unchanged for every probed route.

## 21. Completion criteria

Per `docs/engineering-standard.md` §14: intended files only, targeted suite then
full suite with real numbers, no gate weakened, documentation updated, no
production action, and a report with evidence, limitations and rollback.


