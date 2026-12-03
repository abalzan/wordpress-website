# Report — one shared header on every route (homepage header as the reference)

| | |
|---|---|
| **Stage / task name** | Standardise the site header: one implementation, one owner, every page |
| **Date** | 2026-12-02 |
| **Author / agent** | Cline (agent) |
| **Branch** | `feature/modern-editorial-redesign` |
| **Start SHA** | `2267583` (`docs: record the homepage restoration`) |
| **Final SHA** | the two commits on this branch that carry this report (code + tests, then docs) |
| **Working tree at finish** | clean after those commits |
| **Skills followed** | `wp-repository` (orientation/scope/review), `wp-frontend-perf` (templates, assets, cascade), `wp-testing` (suite + probe), `wp-update-docs` |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md` §0/§3/§8/§9/§14, `docs/frontend.md`, `docs/themes/conexao-br-irlanda.md`, `docs/testing.md`, `docs/reports/2026-12-01-homepage-ui-restoration.md` |

## 1. Scope completed

The header now renders from **one implementation** (`header.php` → `.site-header`
→ `.main-header`) with **one owner** (`assets/css/header-nav.css`) on every route,
and matches the homepage header in structure, geometry, typography, spacing,
control order and behaviour.

Root cause, in two parts:

1. **Markup was already shared; CSS was not.** `inc/assets.php` enqueues exactly
   one *route-scoped presentation layer* **last**: `home.css` on `is_front_page()`,
   `editorial.css` on every other route. `editorial.css` §6 re-declared the whole
   shared header — row, container, logo box, nav type scale and gaps, search,
   CTA, hamburger, drawer — and, because it loaded last, it won on every route
   except the front page. Nothing is "bypassing" the shared header; the shared
   header was being restyled per route.
2. **The header row also read a route-scoped token.** `editorial.css` re-points
   `--conexao-container` to its 1240px content measure, so even a surviving
   header rule measured a different container than the homepage.

What changed:

- `editorial.css` no longer restyles the header: the §6 block, the header rows of
  the §18 responsive blocks, the header entry in the reduced-motion list, the
  header entry in the print list and the no-JS logo swap were removed. §6 is now
  a boundary note that says content-only and points at the test that enforces it.
- `header-nav.css` is documented and implemented as the single owner: it carries
  the no-JS dark logo fallback (moved out of the route layer, so *every* route has
  it) and pins the header row's container geometry.
- `main.css` declares `--conexao-container-base: 1200px` **once**;
  `--conexao-container` is derived from it, so the literal exists in one place
  while `editorial.css` keeps re-pointing the content token for page bodies.
- `tests/test-header-shared-consistency.php` (new, 38 assertions) fails if a route
  or page layer grows a header rule, if a second header markup source appears, if
  a page template stops calling `get_header()`, if the container pin or the no-JS
  fallback drifts, if a theme toggle returns to the header, or if a header action
  is duplicated/dropped.

Everything the request listed as must-preserve is preserved and asserted:
dynamic `wp_nav_menu()` (menu ids, `nav-link` classes, `aria-current`), the
per-page active item, both language-switcher instances through the shared
renderer, the search form and its `s` parameter, the three "Anuncie Aqui"
instances with `conexao_lang_url( '/anuncie/' )`, the mobile drawer, the footer
theme control, and the absence of a header theme toggle.

## 2. Scope NOT completed

Nothing in the request was left undone. One measured difference remains and is
reported in §13.2 rather than papered over: in **dark** mode the header's
*surface and hairline colour* still resolve through the route palette
(`#16202b`/`#3a4a5a` on the restored homepage, `#12241d`/`#284236` on editorial
routes). That is a palette mapping of the route generation — it applies to every
component on that route — not a header rule, and freezing it would make the
header the only element ignoring its page's theme. §13.2 states the exact fix if
the maintainers decide the band must be frozen instead.

## 3. Files added / modified / deleted

**3 added, 6 modified, 0 deleted.** Every `wp-content/` change is named below.

| Path | Change | Note |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/assets/css/editorial.css` | modified (−354/+14) | Header/drawer restyle removed; §6 → boundary note; dead `.nav-link` reduced-motion entry and print entry removed |
| `wp-content/themes/conexao-br-irlanda/assets/css/header-nav.css` | modified (+57/−1) | Ownership note, container pin, mobile gutter pin, no-JS logo fallback |
| `wp-content/themes/conexao-br-irlanda/assets/css/main.css` | modified (+12/−2) | `--conexao-container-base` (value unchanged: 1200px) |
| `wp-content/themes/conexao-br-irlanda/tests/test-header-shared-consistency.php` | **added** | 38 assertions pinning the contract |
| `docs/frontend.md` | modified | Editorial layer scope: content, never chrome |
| `docs/themes/conexao-br-irlanda.md` | modified | Header ownership + editorial scope boundary |
| `docs/plans/2026-12-02-shared-header-consistency.md` | **added** | The plan |
| `docs/reports/2026-12-02-shared-header-consistency.md` | **added** | This report |
| `docs/evidence/2026-12-02-header-consistency/` | **added** | Probe JSON, summaries, before/after screenshots, scripts |

Not touched, by design: `header.php`, `footer.php`, every `template-parts/**`,
every page template, `inc/**`, `assets/js/main.js`, `home.css`, `dark-mode.css`,
`design-system.css`, `leisure.css`, `sponsor.css`, every plugin, `plugins.json`,
`scripts/**`.

## 4. Runtime impact

Presentation only, and only for the shared header's CSS cascade:

- The front page keeps the same stack and is **unchanged** — measured: 20/20
  viewport×theme combinations identical to the pre-change baseline (§9).
- **One deliberate exception on the front page:** with JavaScript *disabled or
  blocked* and an OS dark preference, the header now shows the **dark** logo
  variant, because the no-JS `prefers-color-scheme` fallback moved from the route
  layer into the shared header. With JavaScript enabled — every supported browser,
  and every measurement in §9 — nothing changes, because the inline snippet in
  `header.php` always writes `data-theme` before first paint. This is a parity
  fix: the fallback used to exist on editorial routes only.
- Every other route stops receiving the header restyle, so its header now
  resolves entirely from `header-nav.css` + the shared token layer, exactly like
  the homepage. Page bodies, heroes, cards, archives, footers, JS behaviour,
  queries, routes and capabilities are untouched.

## 4a. Scope integrity

| Check | Result |
|---|---|
| No production write, deploy, upload or activation | confirmed |
| No production content, Polylang or database change | confirmed |
| Application behaviour change limited to header CSS (no PHP/JS change) | confirmed — the only code diff is 3 CSS files + 1 new test file |
| No Flutter/mobile repository accessed | confirmed |
| No `.env` or secret change | confirmed |

## 5. Content / data impact

**None.** No record created, updated or deleted; no importer, migration, seed or
repair ran; no transient or cache key added or changed.

## 6. Polylang impact

- PT content, slugs, URLs and record identity: **unchanged** (no content code path
  was touched).
- The language switcher keeps the same shared renderer and the same translated
  destinations; only its header CSS cascade changed. Asserted: two
  `conexao_language_switcher()` call sites, both contexts requested, three
  `conexao_lang_url( '/anuncie/' )` instances.
- `/en/` pages keep the EN shell and EN copy: measured, the EN header differs from
  the PT one only by its translated label text (§13.1).
- Completeness gate: not applicable (no content change).

## 7. Route / HTTP impact

None. `/`, `/cursos/`, `/eventos/`, `/empregos/`, `/blog/`, `/guias/`,
`/apoiadores/`, `/lazer/`, `/contato/`, `/anuncie/`, `/sobre/`, `/en/`,
`/en/cursos/` all return **200** before and after. No redirect, canonical,
hreflang or sitemap change; no acceptance-matrix row added or edited.

## 8. Production actions

| Action | Performed? | Detail |
|---|---|---|
| Production write | **no** | |
| Deploy / upload | **no** | |
| Plugin activation | **no** | |
| Content or DB mutation | **no** | |

Production (WordPress.com) was not contacted, read or written.
## 9. Verification commands and results

| Command | Exit | Result |
|---|---|---|
| `./scripts/run-tests.sh --only theme` (baseline: pre-fix CSS + new suite) | 1 | **76 suites, 73 passed, 3 failed**; 4689 assertions passed, 59 failed |
| `./scripts/run-tests.sh --only theme` (final) | 1 | **76 suites, 74 passed, 2 failed**; 4702 assertions passed, 46 failed |
| `./scripts/lint.sh` | 0 | syntax clean, **no new PHPCS violations** (2793 errors / 2383 warnings in 264 files vs baseline 2871 / 2488), **PHPStan level 5: 0 errors** |
| `php scripts/generate-registry-docs.php --check` | 0 | `registry OK: 11 plugins validated, 20 generated regions current (zero writes)` |
| `curl` route sweep (13 routes) | 0 | all **200** |
| `header_probe.py` (before / after, 244 + 244 measurements) | 0 | see below |
| `header_probe.py --fonts` (336 measurements) | 0 | see below |
| CSS brace balance check (editorial / header-nav / main) | 0 | balanced: 384/384, 159/159, 1027/1027 |

### Numeric header results (Playwright/Chromium, local stack)

| Metric | Before | After |
|---|---|---|
| PT route/viewport/theme comparisons differing from the homepage | **224 / 224** | raw 120 ms run 80/224 (web-font artifact, §14); **fonts-settled run: 0 / 200** on structure, geometry, type, spacing, visibility, ordering and states |
| Row height at 1440 (home vs every other route) | 80 px vs 76 px | **80 px everywhere** |
| Container width at 1440 | 1200 px vs 1240 px (logo 20 px off) | **1200 px everywhere**, container x identical |
| Logo rendered box | 72×48 (3:2) vs 115.19×48 (12:5) | **72×48 everywhere** |
| Nav `font-size` / `gap` at 1440 | 14 px / 16 px vs 15 px / 5.76 px | **14 px / 16 px everywhere** |
| Nav at 1280 | 13 px / 10 px vs 14 px / 12.8 px | **13 px / 10 px everywhere** |
| Control order ≤1024 px | hamburger **first** vs **last** | **hamburger first everywhere** |
| Hamburger size ≤768 | 48 px vs 40/38 px | **48 px everywhere** |
| Search: visible at 1440 / hidden 1025–1280 / drawer-only ≤1024 | matched | **matched, from the same rule source** |
| Header shadow | `0 1px 2px rgba(0,0,0,.04)` vs `none` | **identical everywhere** |
| Mobile drawer at 390 px (content box, drawer search, drawer CTA, nav link size) | 343.19×844, 48 px, 295.19×52, 18 px on both | **identical, unchanged** |
| Homepage reference itself | — | **20 / 20 viewport×theme combinations unchanged** |
| Rendered header markup (served HTML, `href`/`value` normalised) | — | **6562 bytes on every PT route**, byte-identical except which item carries `current-menu-item` + `aria-current="page"` (§14 `rendered-header-diff.txt`) |

### HTTP acceptance

Not run (`--acceptance` needs the acceptance runner against a prepared site); no
matrix row was added or edited by this change, which is presentation-only. Listed
as a limitation in §13.3.

### Static analysis

`./scripts/lint.sh` as above — PHP syntax, PHPCS with the legacy baseline gate,
PHPStan level 5: clean.

### Script-contract results

`./scripts/run-tests.sh --only theme` reported `no static script-contract suites
discovered` for that component scope; the script layer was not otherwise changed.

### Release / build results

Not in scope. No artifact, version bump or deploy.

## 10. Failure proofs / negative tests

| Proof | Result |
|---|---|
| **Stash the CSS fix, run the theme layer** (`git stash push -- assets/css`, suite, `git stash pop`) | `test-header-shared-consistency.php` **FAILS: 25 passed, 13 failed (exit 1)** — the suite really detects the route-scoped header restyle. Aggregate at that point: **76 suites, 73 passed, 3 failed**. |
| Suite asserts `editorial.css` contains `.main-header .site-container` nowhere | Passes only with the restyle gone; it failed in the stashed run |
| Suite asserts exactly one file renders `class="main-header"` / `id="mobile-menu"` | Passes today (header.php); a copied header fails it |
| Suite asserts every page template calls `get_header()` | 13 templates checked; a bypassing template fails it |
| Suite asserts `--conexao-container-base` is declared once | Removing or duplicating the literal fails it |

## 11. Regression comparison

| | Before (pre-fix CSS + new suite) | After |
|---|---|---|
| Failing in-process suites | 3 | **2** |
| Failing assertion count | 59 | **46** |
| Failing script-contract | 0 | 0 |
| Failing acceptance assertions | not run | not run |

The failing-suite list went from `{stage41-rest-language, stage32-bilingual,
header-shared-consistency}` to `{stage41-rest-language, stage32-bilingual}` — the
delta is exactly the new suite passing. No suite that passed at the baseline fails
now.

## 12. Known pre-existing failures

Both were red **before** this change and fail identically with it in place:

- `theme/conexao-br-irlanda/test-stage41-rest-language.php` — **185 passed, 37
  failed** (REST language suite against the local fixture data).
- `theme/conexao-br-irlanda/test-stage32-bilingual.php` — **41 passed, 9 failed**.

Same suites and same counts as the baseline recorded in
`docs/reports/2026-12-01-homepage-ui-restoration.md` §12 (37 and 9), reproduced in
this task's stashed run. Left untouched: fixing them is a different change with
its own plan.


## 13. Limitations

1. **The EN header differs from the PT header by its label text — correctly.**
   `/en/cursos/` shows "Advertise" (114 px pill) instead of "Anuncie Aqui"
   (141 px) and "Search" instead of "Pesquisar", so the `.header-actions` group
   starts 27 px further right at 1440. Every structural metric (height, container,
   logo, nav gap/size, control order, visibility) is identical; only the width of
   the translated string differs. That is content, not layout, and it is the same
   behaviour the homepage has on `/en/`.

2. **Dark mode: the header band's colour value still follows the route palette.**
   Measured after the fix: the header surface is `rgb(22,32,43)` = `#16202b` on the
   homepage and `rgb(18,36,29)` = `#12241d` on editorial routes; the 1 px hairline
   is `#3a4a5a` vs `#284236` (light mode: `#e5e7eb` vs `#e5eae5`, a 6/255
   difference). Cause: `editorial.css` re-maps `--color-surface` /
   `--color-border` at `:root` for its whole route, and the header — correctly —
   takes its colours from those shared semantic tokens like every other component.
   Everything the brief enumerates as *design* (height, container, logo box,
   alignment, typography, spacing, active state, search, CTA, positioning,
   scrolling, mobile/tablet layout, drawer) is now identical in both themes.
   **If the band must be byte-identical in dark mode too**, the fix is a
   route-independent chrome pair — `--conexao-chrome-surface` / `--conexao-chrome-border`
   declared in `main.css` (light) and `dark-mode.css` (dark) and mapped onto
   `--color-surface` / `--color-border` inside `.site-header` and
   `.mobile-menu-overlay` in `header-nav.css`, plus a sync assertion in
   `test-header-shared-consistency.php`. It was **not** done here on purpose: it
   would make the header the only element on an editorial route that ignores the
   route's dark palette (a blue-grey band above a green-black page), and it would
   duplicate four colour values that the standard says must be generated or
   CI-checked. Recorded as a decision, not an oversight.

3. **Acceptance layer not run.** `./scripts/run-tests.sh --acceptance` requires the
   acceptance runner and a prepared site; the change is presentation-only and adds
   no matrix row, so the matrix was not exercised in this window.

4. **Browser coverage is Chromium-only** (Playwright headless), with viewport
   emulation rather than physical devices. Firefox and Safari were not exercised,
   so a vendor-specific cascade quirk cannot be ruled out by measurement here —
   the fix is plain CSS with no vendor-specific feature.

5. **Visual inspection is pixel-sampled, not human.** The header band's mean RGB
   and height were sampled from the archived screenshots
   (`before/`, `after/`); a designer's eye-check of the `after/` set is still
   recommended before merge.

6. **Production not verified.** Nothing was deployed; "matches the homepage"
   is proven against the local homepage, which runs the same `home.css` stack as
   the live site, not against a production deployment of this branch.

7. **Local fixture media is synthetic**, so the screenshot set lacks real
   logo-adjacent media (post thumbnails, sponsor artwork). The header itself is
   fully representable locally (its logo assets are in the repository).

## 14. Evidence paths

`docs/evidence/2026-12-02-header-consistency/` (index in its `README.md`):

- `header-before.json`, `header-after.json` — 244 measurements each (raw probe).
- `header-parity-fonts-settled.json` + `parity-fonts-settled.txt` — the
  authoritative run (fonts settled) and its per-width summary.
- `probe-120ms-before-vs-after.txt` — 224/224 → 80/224 in the raw probe, with the
  font-timing artifact explained.
- `homepage-after.json` — the reference itself, fonts settled.
- `rendered-header-diff.txt` — the served HTML of the header block compared
  between the homepage and seven internal routes: same 6562 bytes, differing only
  in which menu item carries the active state.
- `before/`, `after/` — 20 header screenshots each (home, cursos, eventos, blog,
  contato × 1440/390 × light/dark).
- `header_probe.py`, `home_parity.py`, `header_shots.py` — the scripts used.

## 15. Documentation updated

| Document | Change |
|---|---|
| `docs/themes/conexao-br-irlanda.md` | §"Editorial presentation layer": scope boundary (content, never chrome), header ownership, container-base token; CSS Architecture item 3 now names `header-nav.css` as the single header owner |
| `docs/frontend.md` | §"The editorial layer": item 2 restated as content-not-chrome, with the header, the enforcing test and the container token |
| `docs/plans/2026-12-02-shared-header-consistency.md` | The plan |
| `docs/reports/2026-12-02-shared-header-consistency.md` | This report |

No procedure moved between a document and a skill.

## 16. Rollback / recovery

Two commits on `feature/modern-editorial-redesign`:

1. the code + test commit (`assets/css/{editorial,header-nav,main}.css`,
   `tests/test-header-shared-consistency.php`),
2. the documentation commit (this report, the plan, the evidence index, the two
   canonical docs).

Revert with `git revert <sha-2> <sha-1>` (keeps history), or restore the previous
files with `git checkout 2267583 -- <paths>`. Rollback covers nothing else: no
data was written, no cache seeded, no production state exists to unwind. The
pre-change measurements are archived (`header-before.json`), so a revert can be
re-verified by re-running the probe.

## 17. Final status

**Final status: PASS WITH LIMITATION**

Every applicable gate ran and passed with real numbers (theme layer 76 suites /
74 passed and only the two documented pre-existing failures, lint clean, registry
zero drift, 13 routes 200, 200/200 structural header comparisons identical and the
homepage reference unchanged), but the acceptance layer was not run, coverage is
Chromium-only, and one deliberate dark-mode palette difference remains documented
in §13.2 instead of being forced with a colour pin.
