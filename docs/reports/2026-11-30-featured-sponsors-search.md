# Report — Featured Apoiadores placement and header search

| | |
|---|---|
| **Stage / task name** | Restore standalone Featured Apoiadores band and refine editorial header search |
| **Date** | 2026-11-30 |
| **Author / agent** | Copilot assistant |
| **Branch** | `feature/modern-editorial-redesign` |
| **Start SHA** | `9ec68882122fdb884293f532f3671768cbdacf5d` |
| **Final SHA** | See branch head (this report is committed with the change) |
| **Working tree at finish** | Clean |
| **Skills followed** | `wp-repository`, `wp-frontend-perf`, `wp-testing`, `wp-update-docs` |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md`, `docs/frontend.md`, `docs/testing.md`, `docs/themes/conexao-br-irlanda.md`, `docs/templates/plan.md`, `docs/templates/report.md` |
| **Plan** | `docs/plans/2026-11-30-featured-sponsors-search.md` |
| **Evidence** | `docs/evidence/2026-11-30-featured-sponsors-search/` |

## 1. Scope completed

- Restored the visual mobile sequence to **Hero → Featured Apoiadores → Quick
  Access**. The PHP already emitted the separate, data-gated section in that
  source order; mobile flex ordering was placing the un-ordered sponsor band
  before the hero. The standalone section now has explicit placement, and the
  lower sponsors strip remains after the newsletter.
- Styled the standalone band as a wide editorial card while retaining its
  existing dynamic query, rendering, links and carousel implementation.
- Refined the scoped header search pill and its responsive behavior. The form
  remains a WordPress-generated GET form with `name="s"`; desktop and mobile
  drawer submission were exercised.
- Added source/browser regression assertions and corrected the theme, frontend
  and testing documentation.

**Root causes:** mobile `.site-main` uses flex ordering, but the standalone
featured band had no explicit order while hero and Quick Access did, so the band
could render before the hero despite correct PHP source order. The search pill
also competed with `header-nav.css`'s absolute-icon layout and generic
`.search-form` / `.search-field` rules; editorial overrides did not reliably
preserve the 1025–1280px hide breakpoint or prevent the wide desktop actions
row from overflowing.

## 2. Scope NOT completed

- The local synthetic featured sponsor has no artwork, so the screenshots show
  the existing no-artwork fallback mark. Real sponsor artwork could not be
  visually verified from this local dataset; no content was seeded or changed
  to manufacture a screenshot.
- In-process PHP and HTTP acceptance suites were not run. The test runner
  requires an explicitly selected isolated database; the available local site
  uses the active `wordpress` database, and no isolated test database was
  configured. Those suites were not pointed at the active database.
- A numeric pre-change test baseline was not captured, so this report does not
  claim a before/after failure-list comparison.

## 3. Files added / modified / deleted

**10 added, 10 modified, 0 deleted.** Six modified files are under `wp-content/`.

| Path | Change | Note |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/assets/css/main.css` | Modified | Removed obsolete hero-only sponsor layout and made the mobile flex stack defer section ordering to the editorial layer. |
| `wp-content/themes/conexao-br-irlanda/assets/css/editorial.css` | Modified | Added standalone band styling and responsive order; scoped and refined header search sizing, alignment, focus and breakpoints. |
| `wp-content/themes/conexao-br-irlanda/front-page.php` | Modified | Corrected placement comments; dynamic section order and conditions remain intact. |
| `wp-content/themes/conexao-br-irlanda/template-parts/featured-sponsors.php` | Modified | Updated component placement wording; sponsor rendering is unchanged. |
| `wp-content/themes/conexao-br-irlanda/tests/test-stage7-hero-sponsors.php` | Modified | Added source assertions for standalone placement, uniqueness and the separate footer strip. |
| `wp-content/themes/conexao-br-irlanda/languages/conexao-br-irlanda.pot` | Modified | Regenerated after the template source update. |
| `tests/browser/verify-sponsor-carousel-mobile-browser.py` | Modified | Covers standalone section order, mobile/laptop/desktop layouts, controls and negative control. |
| `docs/frontend.md` | Modified | Corrected the hero and featured-band descriptions. |
| `docs/testing.md` | Modified | Updated the browser regression suite contract and viewport coverage. |
| `docs/themes/conexao-br-irlanda.md` | Modified | Corrected theme hierarchy and carousel descriptions. |
| `docs/plans/2026-11-30-featured-sponsors-search.md` | Added | Task plan. |
| `docs/reports/2026-11-30-featured-sponsors-search.md` | Added | This completion report. |
| `docs/evidence/2026-11-30-featured-sponsors-search/` | Added | Two screenshots and six verification logs. |

No header markup, JavaScript carousel logic, query selection logic, routes,
plugins, production data or Flutter/mobile files were changed.

## 4. Runtime impact

This is a presentation correction: mobile visual ordering and editorial search
styling changed. The carousel query, featured sponsor selection/order, links,
artwork rendering, autoplay, swipe, keyboard behavior, announcements and
reduced-motion handling were not rewritten. Search still submits through
WordPress's generated home URL and the `s` parameter.

No query, cache, asset-loading or content behavior was changed. A query-count
comparison was not measured because no query code was changed.

## 5. Content / data impact

None. No WordPress content, sponsor record, attachment, database or production
data was created, updated or deleted.

## 6. Polylang impact

None. No PT/EN record, translation relationship, language configuration or
language-scoped cache changed.

## 7. Route / HTTP impact

No route, redirect, canonical, hreflang or sitemap behavior changed. Browser
submission confirmed the desktop and drawer forms issued GET searches with
`s=header-search-verify` and `s=drawer-search-verify`, respectively. The
existing PT→EN switch link resolved to `/en/` with HTTP 200 at desktop and
mobile widths.

## 8. Production actions

| Action | Performed? | Detail |
|---|---|---|
| Production write | **no** | No production access or mutation. |
| Deploy / upload | **no** | Not requested. |
| Plugin activation | **no** | None. |
| Content or DB mutation | **no** | Browser checks used the existing local site; no database writes were made. |

## 9. Verification commands and results

| Command / check | Exit | Result |
|---|---:|---|
| `./scripts/run-tests.sh --scripts` | 0 | 21 static script-contract suites passed; 0 failed. No PHP or database suites ran in this mode. |
| `./scripts/lint.sh` | 0 | PHP syntax clean across 584 files; no new PHPCS violations; PHPStan level 5 clean across 253 files. |
| `python3 tests/browser/verify-sponsor-carousel-mobile-browser.py` | 0 | 335 assertions passed, 0 failed. |
| `python3 tests/browser/verify-sponsor-carousel-mobile-browser.py --negative-control` | 0 | 321 passed; 14 expected mobile/accessibility failures detected after re-injecting the old order; 0 desktop failures. |
| Playwright responsive layout check | 0 | 1440, 1280, 768, 390 and 320 px: correct hero/band/Quick Access order, one carousel, lower strip after newsletter, no horizontal overflow. |
| Playwright header interaction check | 0 | Desktop search and mobile drawer submit GET `s` queries; PT→EN resolves at desktop/mobile; 1280 px inline search remains hidden; tablet/mobile controls do not overflow; theme toggle changes the search surface. |
| `php scripts/generate-registry-docs.php --check` | 0 | 11 plugins validated; 20 generated regions current; zero writes. |
| `python3 tests/scripts/verify-documentation-drift.py` | 0 | 17 passed, 0 failed; includes the agent-governance and script-convention gates. |
| `git diff --check` | 0 | Passed. |

### Numeric test results

- In-process PHP: **not run**; no safe isolated test database was configured.
- HTTP acceptance: **not run**; no route contract changed and the WordPress-backed
  runner requires the same explicit database isolation.
- Script-contract: **21 suites, 21 passed, 0 failed**.
- Browser regression: **335 passed, 0 failed**; negative control: **14 expected
  failures**, **0 desktop failures**, detected as intended.

### Static analysis

PHP syntax: **584 files, no parse errors**. PHPCS reported the existing baseline
of **2,799 errors / 2,397 warnings in 252 files** (stored baseline: 2,871 /
2,488); **no new violations**. PHPStan: **253 files, no errors**.

### Release / build results

Not in scope.

## 10. Failure proofs / negative tests

| Proof | Result |
|---|---|
| `verify-sponsor-carousel-mobile-browser.py --negative-control` re-injects the old mobile order (`featured-sponsors-section { order: 0 }`). | The mobile/accessibility checks detect 14 failures, desktop remains at 0 failures, and the negative-control command exits 0 because the regression was detected. |

## 11. Regression comparison

No numeric pre-change run was collected. Current executable layers have zero
unexpected failures; the intentional negative-control failures are the expected
proof that the mobile ordering regression is detected. A baseline-versus-final
failure-list comparison is therefore unavailable.

## 12. Known pre-existing failures

No failing test suite was observed in the executed checks. The PHPCS counts
reported above are existing repository debt represented by the baseline; the
lint command confirmed no new violations.

## 13. Limitations

- WordPress-backed PHP and acceptance suites remain unverified because no
  isolated `CONEXAO_TEST_DB_NAME` database was available. They were not run
  against the active local database.
- Local sponsor fixtures have no artwork. The screenshots verify the section
  layout and fallback, not rendering of a real sponsor image.
- No production visual check was performed. No claim is made about production
  content, production rendering or release readiness.

## 14. Evidence paths

`docs/evidence/2026-11-30-featured-sponsors-search/` contains:

- `01-homepage-desktop-1440x1300.png` — desktop header, hero and full featured band.
- `02-homepage-390x844.png` — mobile header, hero, featured band and Quick Access start.
- `03-browser-regression.txt` — positive carousel run and negative-control output.
- `04-browser-interactions.txt` — search, responsive header and dark-mode checks.
- `05-script-contract.txt`, `06-lint.txt`, `07-registry-check.txt`,
  `08-documentation-drift.txt` — gate output (local base URLs redacted).

## 15. Documentation updated

Updated `docs/frontend.md`, `docs/testing.md` and
`docs/themes/conexao-br-irlanda.md`; each has a current `_Last verified_` line.
The plan and report record this change; no procedure was moved.

## 16. Rollback / recovery

Revert the feature commit on `feature/modern-editorial-redesign`. This restores
the previous CSS, regression checks and documentation. No content or database
rollback is required.

## 17. Final status

**Final status: PASS WITH LIMITATION**

The requested presentation changes and browser checks are complete, but the
WordPress-backed suites and real sponsor-artwork rendering could not be verified
without an isolated database and representative local artwork.
