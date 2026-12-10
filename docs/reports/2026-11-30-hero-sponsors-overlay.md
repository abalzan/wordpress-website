# Report — Restore the hero sponsor overlay

| | |
|---|---|
| **Stage / task name** | Restore Featured Apoiadores over the homepage hero image |
| **Date** | 2026-11-30 |
| **Author / agent** | Copilot assistant |
| **Branch** | `feature/modern-editorial-redesign` |
| **Start SHA** | `f645b8c3eef261e5e18e897a8fcca127861a27c5` |
| **Final SHA** | `43beec54c5d7021a6065ce3a70af52cc6216a335` (implementation commit; this report is a docs-only follow-up) |
| **Working tree at finish** | Clean after the report commit |
| **Skills followed** | `wp-repository`, `wp-frontend-perf`, `wp-testing`, `wp-update-docs` |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md`, `docs/frontend.md`, `docs/themes/conexao-br-irlanda.md`, `docs/testing.md`, `docs/templates/plan.md`, `docs/templates/report.md` |

## 1. Scope completed

The existing Featured Apoiadores template part is now conditionally rendered
once inside `.hero-content--with-sponsors`, beside the hero copy and over the
full-bleed hero background. The standalone featured-sponsors band was removed.
The existing featured-sponsor query, ordering, artwork and carousel behavior
were not changed. Quick Access follows the hero, and the lower standard
sponsors strip remains after the newsletter.

The responsive hero and carousel layout was checked in light mode at 320, 390,
430, 768, 1280 and 1440 CSS pixels; dark-mode geometry was also checked at
1440px. Desktop and mobile screenshots were captured. Header search was outside
this follow-up and was not changed.

## 2. Scope NOT completed

- WordPress-backed in-process PHP and HTTP acceptance suites were not run
  because no isolated test database was configured. The active local database
  was not used as a substitute.
- Real sponsor artwork was unavailable in the local synthetic fixture, so the
  screenshots show the carousel's normal placeholder artwork.
- No production verification or release action was performed or authorized.

## 3. Files added / modified / deleted

| Path | Change | Note |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/front-page.php` | Modified | Render the existing carousel in the hero overlay; remove standalone band. |
| `wp-content/themes/conexao-br-irlanda/template-parts/featured-sponsors.php` | Modified | Correct placement comments only. |
| `wp-content/themes/conexao-br-irlanda/assets/css/editorial.css` | Modified | Restore full-bleed image and responsive hero-overlay layout; remove standalone-band styles. |
| `wp-content/themes/conexao-br-irlanda/assets/css/main.css` | Modified | Retarget mobile carousel-control containment to the hero panel. |
| `wp-content/themes/conexao-br-irlanda/tests/test-stage7-hero-sponsors.php` | Modified | Assert one carousel inside hero content, no standalone band, and unchanged lower strip order. |
| `wp-content/themes/conexao-br-irlanda/languages/conexao-br-irlanda.pot` | Modified | Regenerated after the extracted-string source location changed. |
| `tests/browser/verify-sponsor-carousel-mobile-browser.py` | Modified | Assert rendered overlay geometry, responsive controls and section ordering. |
| `docs/frontend.md` | Modified | Document the hero-overlay placement and responsive behavior. |
| `docs/testing.md` | Modified | Update browser-suite contract. |
| `docs/themes/conexao-br-irlanda.md` | Modified | Update theme placement documentation. |
| `docs/plans/2026-11-30-hero-sponsors-overlay.md` | Added | Task plan and acceptance criteria. |
| `docs/reports/2026-11-30-hero-sponsors-overlay.md` | Added | This report. |
| `docs/evidence/2026-11-30-hero-sponsors-overlay/01-browser-positive.txt` | Added | Positive responsive browser run. |
| `docs/evidence/2026-11-30-hero-sponsors-overlay/02-browser-negative-control.txt` | Added | Injected regression / negative-control run. |
| `docs/evidence/2026-11-30-hero-sponsors-overlay/03-script-contract.txt` | Added | Static script-contract test output. |
| `docs/evidence/2026-11-30-hero-sponsors-overlay/04-lint.txt` | Added | PHP syntax, PHPCS and PHPStan output. |
| `docs/evidence/2026-11-30-hero-sponsors-overlay/05-registry-check.txt` | Added | Plugin registry drift check. |
| `docs/evidence/2026-11-30-hero-sponsors-overlay/06-i18n-check.txt` | Added | Translation catalogue freshness check. |
| `docs/evidence/2026-11-30-hero-sponsors-overlay/07-diff-check.txt` | Added | Whitespace/diff validation output. |
| `docs/evidence/2026-11-30-hero-sponsors-overlay/08-desktop-1440x1000.png` | Added | Desktop light-mode screenshot. |
| `docs/evidence/2026-11-30-hero-sponsors-overlay/09-mobile-390x844.png` | Added | Mobile light-mode screenshot. |
| `docs/evidence/2026-11-30-hero-sponsors-overlay/10-desktop-dark-1440x1000.png` | Added | Desktop dark-mode screenshot. |
| `docs/evidence/2026-11-30-hero-sponsors-overlay/11-dark-mode-layout.txt` | Added | Dark-mode rendered geometry. |

**Counts across the task:** 13 added, 10 modified, 0 deleted. Changes under
`wp-content/` are the theme template, styles, test and regenerated theme
catalogue listed above. No changes were made outside the planned theme, test,
documentation, plan, report and evidence areas.

## 4. Runtime impact

Yes. The featured carousel's location changes from a standalone band after the
hero to a panel over the hero background, matching the supplied production
markup. Quick Access follows the hero directly. The lower sponsors strip and
the dynamic carousel implementation remain in their prior roles. The header
search is unchanged.

## 4a. Scope integrity

Not a documentation-only or behavior-neutral change. The following safeguards
still apply:

| Check | Result |
|---|---|
| No production write, deploy, upload or activation | Confirmed; none performed. |
| No production content, Polylang or database change | Confirmed; none performed. |
| No Flutter/mobile repository accessed | Confirmed; work stayed in this repository. |
| No `.env` or secret change | Confirmed; none made. |

## 5. Content / data impact

None. No content records, attachments, database rows or sponsor data were
created, updated or deleted. The existing query helper remains in use.

## 6. Polylang impact

No translation rollout or content operation was in scope. PT content and
identity were not changed; there are no EN records or completeness-gate
results to report. No Polylang settings, language-scoped cache keys or
invalidation behavior changed. No content-level PT comparison was run because
there was no content write.

## 7. Route / HTTP impact

No routes, redirects, canonical URLs, hreflang values or sitemap behavior
changed. No HTTP acceptance matrix was run. The browser suite exercised the
rendered local homepage and its layout, not route/HTTP contracts.

## 8. Production actions

| Action | Performed? | Detail |
|---|---|---|
| Production write | **no** | No production state touched. |
| Deploy / upload | **no** | Not authorized or in scope. |
| Plugin activation | **no** | None. |
| Content or DB mutation | **no** | None. |

## 9. Verification commands and results

| Command | Exit | Result |
|---|---:|---|
| `python3 tests/browser/verify-sponsor-carousel-mobile-browser.py` | 0 | 352 assertions passed, 0 failed across responsive widths; panel overlaps the background, Quick Access immediately follows the hero, and the lower sponsors strip remains after the newsletter. |
| `python3 tests/browser/verify-sponsor-carousel-mobile-browser.py --negative-control` | 0 | Deliberately displaced panel detected: 338 assertions passed and 14 expected mobile/accessibility assertions failed; 0 desktop failures. |
| `./scripts/run-tests.sh --scripts` | 0 | 21 static script-contract suites passed, 0 failed. |
| `./scripts/lint.sh` | 0 | PHP syntax clean across 584 files; no new PHPCS violations; PHPStan level 5 clean across 253 files. |
| `php scripts/generate-registry-docs.php --check` | 0 | 11 plugins validated; 20 generated regions current; zero writes. |
| `python3 tests/scripts/verify-i18n-freshness.py` | 0 | 3 checks passed, 0 failed; no stale catalogues. |
| `git diff --check` / staged diff whitespace check | 0 | No whitespace errors after normalizing captured lint output. |
| Playwright dark-mode layout evaluation at 1440×1000 | 0 | No horizontal overflow; panel inside hero and outside the background element. |
| `./scripts/run-tests.sh --php` | Not run | No isolated test database was configured; the active database was not substituted. |
| `./scripts/run-tests.sh --acceptance` | Not run | No isolated test database was configured; there were no route changes. |

### Numeric test results

In-process PHP: **not run; no suite/assertion totals available**. The static
runner output for `--scripts` reports zero PHP suites because that layer was
not selected; it does not mean the PHP suite catalogue is empty.

### HTTP acceptance

**Not run.** No acceptance suite/row/assertion totals are available. No route
contract changed.

### Static analysis

PHP syntax: **584 files, no parse errors**. PHPCS reported the repository's
legacy baseline of **2787 errors / 2395 warnings in 252 files** (baseline:
2871 / 2488); **no new violations** were found. PHPStan level 5: **253 files,
0 errors**.

### Script-contract results

`./scripts/run-tests.sh --scripts`: **21 static suites, 21 passed, 0 failed**.
PHP-backed script checks were not run.

### Release / build results

Not in scope.

## 10. Failure proofs / negative tests

| Proof | Result |
|---|---|
| Browser negative control moved the sponsor panel out of the hero overlay in a temporary test fixture. | Exit 0 as a successful negative-control run. The regression was caught by 14 expected mobile/accessibility failures; desktop had 0 failures. The normal positive run remained 352 passed, 0 failed. |

## 11. Regression comparison

The full PHP and HTTP suites were not run before or after this change, so a
before/after failing-list comparison is unavailable. The static and browser
checks passed after the change; the injected browser regression was detected.
No claim is made that the full pre/post failure-list diff is empty.

| | Before | After |
|---|---|---|
| Failing in-process suites | Not measured | Not run |
| Failing assertion count | Not measured | Not run |
| Failing script-contract | Not measured | 0 of 21 suites |
| Failing acceptance assertions | Not measured | Not run |

## 12. Known pre-existing failures

No pre-existing functional test failure was established. PHPCS reports
repository-wide legacy baseline debt (2787 errors / 2395 warnings across 252
files); the run found no new PHPCS violations. PHP/HTTP suite failures cannot
be classified because those layers were not run.

## 13. Limitations

- No isolated test database was available, so in-process PHP and HTTP
  acceptance verifiers were not run.
- Local synthetic sponsor records have no real artwork. Screenshots verify
  layout and controls, not the appearance of actual sponsor assets.
- Production was not accessed or changed.
- Query profiling was not performed; the query helper and carousel selection
  logic were unchanged.
- The header search was not changed or retested as part of this follow-up.

## 14. Evidence paths

All paths are under `docs/evidence/2026-11-30-hero-sponsors-overlay/`:

| File | Evidence |
|---|---|
| `01-browser-positive.txt` | Responsive browser results: 352 passed, 0 failed. |
| `02-browser-negative-control.txt` | Injected placement regression detected; 14 expected failures and no desktop failures. |
| `03-script-contract.txt` | 21 static script-contract suites passed. |
| `04-lint.txt` | Syntax, PHPCS baseline gate and PHPStan output. |
| `05-registry-check.txt` | 11 plugins and 20 generated regions current. |
| `06-i18n-check.txt` | 3 freshness checks passed; no stale catalogues. |
| `07-diff-check.txt` | Diff/whitespace check output. |
| `08-desktop-1440x1000.png` | Desktop light-mode screenshot. |
| `09-mobile-390x844.png` | Mobile light-mode screenshot. |
| `10-desktop-dark-1440x1000.png` | Desktop dark-mode screenshot. |
| `11-dark-mode-layout.txt` | Dark-mode viewport and element geometry. |

## 15. Documentation updated

| Document | Update |
|---|---|
| `docs/frontend.md` | Hero overlay placement and responsive behavior; verified 2026-11-30. |
| `docs/testing.md` | Browser suite placement contract; verified 2026-11-30. |
| `docs/themes/conexao-br-irlanda.md` | Theme hierarchy and carousel placement; verified 2026-11-30. |

No procedure was moved between a document and a skill.

## 16. Rollback / recovery

Revert implementation commit `43beec54c5d7021a6065ce3a70af52cc6216a335` on
the feature branch to restore the previous standalone-band implementation.
This does not revert any prior branch commits or affect production. The
separate report-only commit should remain as a historical task record.

## 17. Final status

**Final status: PASS WITH LIMITATION**

The requested overlay placement is implemented and responsive browser, static,
lint and drift gates passed, but the WordPress-backed PHP and HTTP acceptance
verifiers could not run without an isolated test database.
