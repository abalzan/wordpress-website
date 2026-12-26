# Report — Enhance the Partners Experience

| | |
|---|---|
| **Stage / task name** | Enhance the Partners Experience |
| **Date** | 2026-12-13 |
| **Author / agent** | Codex |
| **Branch** | `comemorative-events` |
| **Start SHA** | `9206daa` |
| **Final SHA** | `9206daa` (uncommitted working tree) |
| **Working tree at finish** | dirty — the planned implementation, tests, translations, report and evidence are intentionally uncommitted |
| **Skills followed** | `wp-repository`, `wp-frontend-perf`, `wp-testing`, `wp-http-acceptance-matrix` |
| **Authoritative docs consulted** | `AGENTS.md`, engineering standard, frontend, routing, testing, theme, plan and report templates |

## 1. Scope completed

The existing sponsor directory was audited locally and against the read-only
[live Portuguese partners page](https://conexaobr.ie/apoiadores/). The live
page had the complete directory and generic archive introduction, but no
directory-level featured-partner presentation.

The directory now has:

- A stronger bilingual editorial introduction.
- A compact `Parceiros em destaque / Featured partners` band near the top,
  selected solely by `conexao_get_featured_sponsors()`.
- Existing featured ordering and translation replacement preserved.
- A native horizontal overflow row with no new JavaScript or autoplay.
- A subtle featured marker and county location on the complete directory cards.
- Contain-fit artwork frames, explicit compact image sizing, responsive layout,
  focus states, restrained hover transitions and reduced-motion handling.
- Existing internal profile links and contact flow unchanged.

The full directory remains the primary listing; featured partners are not
removed from it and no duplicate full profiles are rendered.

## 2. Scope NOT completed

No homepage redesign or homepage carousel change was made. No production
deployment, content edit, admin activation, migration or database write was
performed. HTTP acceptance could not run because its database preflight failed;
the runner correctly sent no request.

## 3. Files added / modified / deleted

**9 added, 7 modified, 0 deleted.** The additions include a verification
summary and four browser screenshots.

| Path | Change | Note |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/archive.php` | modified | Sponsor intro, featured part insertion, featured marker, location and single image-helper call |
| `wp-content/themes/conexao-br-irlanda/template-parts/sponsor-featured-directory.php` | added | Compact featured directory presentation using the existing helper |
| `wp-content/themes/conexao-br-irlanda/assets/css/main.css` | modified | Editorial band, card hierarchy, contain-fit imagery, responsive and motion rules |
| `wp-content/themes/conexao-br-irlanda/inc/sponsors.php` | modified | Optional rendered-width hint; existing homepage calls retain their defaults |
| `wp-content/themes/conexao-br-irlanda/languages/conexao-br-irlanda.pot` | modified | Generated catalogue entries |
| `wp-content/themes/conexao-br-irlanda/languages/en_US.po` | modified | English UI translations |
| `wp-content/themes/conexao-br-irlanda/languages/en_US.mo` | modified | Compiled English catalogue |
| `wp-content/themes/conexao-br-irlanda/tests/test-sponsor-directory-presentation.php` | added | 13 focused presentation/data assertions |
| `tests/acceptance/matrices/routing.json` | modified | PT/EN editorial presentation rows |
| `docs/plans/2026-12-13-partners-experience.md` | added | Approved implementation plan |
| `docs/reports/2026-12-13-partners-experience.md` | added | This report |
| `docs/evidence/2026-12-13-partners-experience/` | added | Verification summary and desktop/mobile screenshots |

No plugin, homepage carousel, single-profile, cache, data-model or mobile
repository files were changed.

## 4. Runtime impact

Only sponsor archive presentation changes. The existing homepage carousel,
featured query, ordering, B2 fallback, contact normalization and cache
invalidation remain in place. The directory adds one existing featured-helper
read when featured records exist; it introduces no new persistent cache,
query engine, JavaScript dependency or carousel implementation.

## 5. Content / data impact

None. No sponsor records, metadata, taxonomies, attachments or contact details
were created, updated or deleted.

## 6. Polylang impact

PT records and URLs remain untouched. English labels were added to the existing
theme catalogue and compiled. Sponsor selection continues through the existing
language-scoped helper, including its approved B2 canonical-to-PT fallback and
translation replacement behaviour. No translation rollout ran and no content
completeness number applies.

## 7. Route / HTTP impact

No routes, redirects, canonicals, hreflang relationships or sitemap rules
changed. `/apoiadores/` and `/en/apoiadores/` retain their existing route
contracts. The new acceptance rows assert the localized presentation, while
the existing dynamic checks continue to cover complete directory rendering,
no pagination and detail links.

## 8. Production actions

| Action | Performed? | Detail |
|---|---|---|
| Production write | **no** | Not authorized and not attempted |
| Deploy / upload | **no** | Not in scope |
| Plugin activation | **no** | Not in scope |
| Content or DB mutation | **no** | Local tests use isolated fixtures only |

## 9. Verification commands and results

| Command | Exit | Result |
|---|---:|---|
| `test-sponsor-archive-ordering.php` | 0 | 15 passed, 0 failed |
| `test-sponsor-archive-single-page.php` | 0 | 28 passed, 0 failed |
| `test-stage7-hero-sponsors.php` | 0 | 15 passed, 0 failed |
| `test-sponsor-directory-presentation.php` | 0 | 13 passed, 0 failed |
| `./scripts/lint.sh` | 0 | PHP syntax clean, PHPCS baseline clean, PHPStan clean |
| `./scripts/run-tests.sh --scripts` | 0 | 22 suites passed, 0 failed |
| `./scripts/i18n-check.sh` | 0 | 3 passed, 0 failed; stale catalogues 0 |
| `php scripts/generate-registry-docs.php --check` | 0 | Registry OK; 11 plugins and 20 generated regions validated |
| `./scripts/run-tests.sh --acceptance` | 1 | Blocked before requests: HTTP DB did not match `CONEXAO_TEST_DB_NAME` |
| `./scripts/run-tests.sh` | 1 | 151/171 in-process suites passed; 22/22 script suites passed; acceptance blocked |

### Numeric test results

The final aggregate run reported 171 in-process suites total, 151 passed and 19
failed, with 12,824 passed and 194 failed assertions. The theme-only run after
the change reported 80 suites total, 66 passed and 14 failed, with 5,252 passed
and 175 failed assertions.

### HTTP acceptance

0 suites and 0 assertions ran because the database preflight blocked the stage
before any request. This is reported as blocked, not passed. Direct read-only
browser and curl checks against the local site did succeed; see the evidence
summary and screenshots.

### Static analysis

`./scripts/lint.sh` passed: 614 PHP files had no parse errors, no new PHPCS
violations were introduced against the legacy baseline, and PHPStan level 5
reported no errors.

### Script-contract results

`./scripts/run-tests.sh --scripts`: 22 suites passed, 0 failed.

### Release / build results

Not in scope. No artifact was built, uploaded or deployed.

## 10. Failure proofs / negative tests

The existing sponsor single-page suite includes its pagination negative control
and passed 28/28. The new presentation suite verifies the featured markup is
present exactly once, uses the existing helper and does not add the homepage
carousel markup. The acceptance runner's database mismatch was also handled as
a fail-closed block with no request sent.

## 11. Regression comparison

| | Before | After |
|---|---:|---:|
| Failing theme in-process suites | 14 | 14 |
| Failing theme assertion count | 175 | 175 |
| Failing script-contract suites | not run in baseline | 0 |
| Failing acceptance assertions | not run in baseline | 0; stage blocked before requests |

The theme failure list is identical before and after. The added presentation
suite is the 15th passing theme suite in the after run; the full run also shows
additional pre-existing or environment-related plugin failures outside this
task's scope.

## 12. Known pre-existing failures

The following 14 theme suites failed identically in the baseline and after
implementation: `test-en-jobs-shared-slug.php`,
`test-leisure-location-services.php`, `test-stage41-rest-language.php`,
`test-blog-en-translation.php`, `test-commemorative-gate-assets.php`,
`test-guide-en-translation.php`, `test-homepage-shortcut-consolidation.php`,
`test-job-en-translation.php`, `test-jobs-en-language.php`,
`test-polylang-foundation.php`, `test-stage32-bilingual.php`,
`test-stage33-bilingual.php`, `test-stage45-pages.php` and
`test-translation-completeness.php`.

The aggregate runner additionally reported failures in unrelated
`conexao-content` and `conexao-event-importer` suites, including an importer
memory timeout and local fixture/data-condition failures. These aggregate-only
findings were not part of the before/after theme comparison; no changed file is
owned by those components.

## 13. Limitations

- The HTTP acceptance environment was unavailable under the repository's
  safety preflight because the running site's database did not match the
  isolated test database. No acceptance request was sent.
- The local browser fixture contains no partner artwork, so image quality was
  verified through markup/CSS contracts and contain-fit rules rather than real
  production artwork.
- No production deployment or production browser verification was performed.
- No query profiler was available; performance verification used existing
  helper reuse, responsive markup inspection and browser overflow checks.

## 14. Evidence paths

- [`verification-summary.md`](../evidence/2026-12-13-partners-experience/verification-summary.md): machine-check summary and browser results.
- [`desktop-pt.png`](../evidence/2026-12-13-partners-experience/desktop-pt.png): PT desktop layout.
- [`mobile-pt.png`](../evidence/2026-12-13-partners-experience/mobile-pt.png): PT mobile layout.
- [`desktop-en.png`](../evidence/2026-12-13-partners-experience/desktop-en.png): EN desktop layout.
- [`mobile-dark-pt.png`](../evidence/2026-12-13-partners-experience/mobile-dark-pt.png): dark-theme mobile layout.

## 15. Documentation updated

The required task plan, evidence summary and completion report were added. No
evergreen route, content-model, frontend-policy or release document changed
because the route, data model and release contract are unchanged.

## 16. Rollback / recovery

Revert the seven modified files and remove the four implementation/document
additions plus evidence directory. No content, cache or database rollback is
required because no production or persistent data mutation occurred.

## 17. Final status

**Final status: PASS WITH LIMITATION**

The requested presentation enhancement is implemented and its targeted/static/
browser checks pass, but the required HTTP acceptance verifier was blocked by
the local database mismatch and the aggregate suite retains unrelated failures.

_Last verified: 2026-12-13 by Codex._
