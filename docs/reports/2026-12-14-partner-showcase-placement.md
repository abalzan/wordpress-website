# Report — Partner showcase placement and compact presentation

| | |
|---|---|
| **Stage / task name** | Move and compact the `sponsor-featured-directory` showcase |
| **Date** | 2026-12-14 |
| **Author / agent** | Codex |
| **Branch** | `comemorative-events` |
| **Start SHA** | `4b995a5` |
| **Final SHA** | `4b995a5` (uncommitted working tree) |
| **Working tree at finish** | dirty — the scoped theme, matrix, plan, report and evidence changes listed below |
| **Skills followed** | `wp-repository`, `wp-http-acceptance-matrix`, `wp-testing` |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md`, `docs/README.md`, `docs/testing.md`, `docs/routing.md`, `docs/themes/conexao-br-irlanda.md` |

## 1. Scope completed

The reusable partner showcase now renders once immediately below the page header
on the PT and EN versions of `/guias/`, `/eventos/`, `/empregos/`, `/cursos/`,
`/lazer/` and `/blog/`. Existing archive filters and listing content remain
after it. The `/apoiadores/` showcase call was removed, so that archive remains
unchanged and does not receive this additional section.

The showcase uses the complete published sponsor set in the existing archive
ordering, including unfeatured partners, existing partner image/fallback
behavior and profile links. The homepage carousel and sponsor profile pages were
not changed. The visible eyebrow, heading and introductory sentence were removed
at the user's request to reduce vertical space. Card sizing was also reduced to
the compact proportions shown in the attached prior HTML, while responsive,
dark/light and reduced-motion styles remain in place.

## 2. Scope NOT completed

Production deployment, publishing and production verification were not
performed, as requested. The repository HTTP acceptance runner was unavailable
because its isolated test database does not match the running local site's
database; direct read-only HTTP checks were used instead.

## 3. Files added / modified / deleted

| Path | Change | Note |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/archive.php` | modified | Header → showcase → existing filters for four CPT archives; no sponsor archive call |
| `wp-content/themes/conexao-br-irlanda/home.php` | modified | Blog placement after shared header |
| `wp-content/themes/conexao-br-irlanda/page-empregos.php` | modified | Jobs placement after direct page header |
| `wp-content/themes/conexao-br-irlanda/inc/sponsors.php` | modified | Reusable complete published directory helper using existing archive order |
| `wp-content/themes/conexao-br-irlanda/template-parts/sponsor-featured-directory.php` | modified | Uses complete helper, correct sponsor image ID, compact card-only presentation |
| `wp-content/themes/conexao-br-irlanda/assets/css/main.css` | modified | Reduced section/card footprint, preserving responsive and theme rules |
| `wp-content/themes/conexao-br-irlanda/languages/conexao-br-irlanda.pot` | modified | Regenerated with `scripts/i18n-make-pot.sh`; no PO/MO changes |
| `wp-content/themes/conexao-br-irlanda/tests/test-sponsor-directory-presentation.php` | modified | Placement, complete-set and no-copy regression contract |
| `tests/acceptance/matrices/routing.json` | modified | PT/EN target rows and `/apoiadores/` absence assertions |
| `docs/plans/2026-12-14-partner-showcase-placement.md` | added | Approved implementation plan |
| `docs/reports/2026-12-14-partner-showcase-placement.md` | added | This completion report |
| `docs/evidence/2026-12-14-partner-showcase-placement/` | added | Browser screenshots and verification summary |

**5 added, 9 modified, 0 deleted** (the evidence directory contains two
 screenshots and one summary file). All `wp-content/` changes are within the
 theme and its theme test/matrix contract; no plugin was modified.

## 4. Runtime impact

The six requested page pairs now contain the showcase directly after their
headers. It renders all published sponsors from the existing ordered archive
source. Existing filters/listings follow it, and `/apoiadores/` has zero
showcase sections. The section's visible header copy was intentionally removed;
its card content and accessibility label remain.

## 4a. Scope integrity

| Check | Result |
|---|---|
| No production write, deploy, upload or activation | PASS |
| No production content, Polylang or database change | PASS |
| No Flutter/mobile repository accessed | PASS |
| No `.env` or secret change | PASS |

## 5. Content / data impact

No records were created, updated or deleted. The test fixture was temporary and
was deleted by its shutdown cleanup. All sponsor reads use local WordPress query
APIs and existing runtime IDs only.

## 6. Polylang impact

PT content and records were not modified. The existing English/B2 replacement
selection is reused by the directory helper; no EN records were created and no
translation rollout was run. The i18n freshness gate passed 3/3 with zero stale
catalogues after regenerating the theme POT.

## 7. Route / HTTP impact

No routes, redirects, canonical links, hreflang, sitemap rules or filters were
changed. Direct local read-only checks returned HTTP 200 for all 12 target
routes, with exactly one showcase after the page header. PT and EN
`/apoiadores/` each returned HTTP 200 with zero showcase sections. The acceptance
matrix itself was blocked before making requests by the database identity guard.

## 8. Production actions

| Action | Performed? | Detail |
|---|---|---|
| Production write | **no** | Not authorized or attempted |
| Deploy / upload | **no** | Not authorized or attempted |
| Plugin activation | **no** | None |
| Content or DB mutation | **no** | Only temporary isolated test fixtures were used |

## 9. Verification commands and results

| Command | Exit | Result |
|---|---:|---|
| `php -l` on all changed PHP files | 0 | 6/6 changed PHP files parsed successfully |
| Focused showcase contract in full run | 0 | 16 passed, 0 failed |
| Direct local PT/EN route check | 0 | 12 target routes: one showcase after header each; 2 sponsor archive routes: zero showcase |
| `./scripts/i18n-make-pot.sh conexao-br-irlanda` | 0 | Theme catalogue regenerated |
| `python3 tests/scripts/verify-i18n-freshness.py` | 0 | 3 passed, 0 failed; stale catalogues 0 |
| `./scripts/i18n-check.sh` | 0 | 3 passed, 0 failed |
| `php scripts/generate-registry-docs.php --check` | 0 | 11 plugins validated, 20 generated regions current |
| `python3 tests/scripts/verify-agent-governance.py` | 0 | 390 passed, 0 failed |
| `./scripts/lint.sh` | 1 | PHP syntax and PHPStan passed; PHPCS legacy baseline gate reported existing baseline growth |
| `./scripts/run-tests.sh` | 1 | Full result below; changed showcase suite passed; acceptance blocked |
| `./scripts/run-tests.sh --acceptance` | blocked | Database identity guard refused to send requests |

### Numeric test results

Full in-process PHP result: **172 suites total, 151 passed, 20 failed**;
**12,842 assertions passed, 194 failed**. The showcase contract was **16
passed, 0 failed**.

Script-contract result: **22 suites total, 21 passed, 1 failed** in the full
run. The one failure was the i18n freshness check before the catalogue was
regenerated; the same gate passed afterward with `3 passed, 0 failed`.

HTTP acceptance: **0 suites, 0 rows sent** because the runner failed closed on
the test-database mismatch. The direct local HTTP check covered all 14 required
PT/EN route responses (12 targets plus 2 sponsor archive routes).

Static analysis: PHP syntax passed; PHPStan reported no errors. PHPCS did not
pass the repository legacy-baseline gate. Its reported growth was in existing
unrelated baseline debt, including an importer class/file issue and existing
theme file/comment/array debt; no new PHP syntax or PHPStan issue came from this
change.

## 10. Failure proofs / negative tests

The HTTP acceptance guard demonstrated a fail-closed negative path: it refused
to send requests when the server database did not match the isolated test
database. The presentation contract also asserts the negative behavior that
`/apoiadores/` has no showcase call and that no second showcase/carousel markup
is introduced.

## 11. Regression comparison

The targeted theme baseline before implementation was **80 suites, 66 passed,
14 failed; 5,263 assertions passed, 175 failed**. After implementation it was
**80 suites, 66 passed, 14 failed; 5,266 assertions passed, 175 failed**, with
the showcase suite passing 16/16. The failing-suite list was unchanged across
the targeted comparison; all 14 failures pre-existed this change.

## 12. Known pre-existing failures

The full run's unrelated failures were: `conexao-content/test-shortcodes`,
event importer cleanup-batch-runner, IOMST importer, partial enrichment,
source pagination, town sanitization; and theme EN jobs shared slug, leisure
location services, REST language, blog EN translation, commemorative asset
gate, guide EN translation, homepage shortcut consolidation, job EN
translation, jobs EN language, Polylang foundation, stage32 bilingual, stage33
bilingual, stage45 pages and translation completeness. Their failures concern
existing fixture/content/translation or importer conditions, and the changed
showcase suite passed in the same full run.

## 13. Limitations

Production was not accessed. The formal HTTP acceptance matrix could not run
because the local server uses the shared `wordpress` database while the test
runner requires `conexao_stage05_test_5bd9ece5c032`; it sent no requests. The
repository-wide PHPCS baseline and unrelated test failures remain and were not
expanded into this scoped UI change.

## 14. Evidence paths

- [`verification-summary.md`](../evidence/2026-12-14-partner-showcase-placement/verification-summary.md)
- [`cursos-pt-desktop.png`](../evidence/2026-12-14-partner-showcase-placement/cursos-pt-desktop.png)
- [`blog-en-mobile-dark.png`](../evidence/2026-12-14-partner-showcase-placement/blog-en-mobile-dark.png)

## 15. Documentation updated

Added the scoped plan, completion report and machine evidence. The theme POT
was regenerated using the repository generator as required by the i18n standard.

## 16. Rollback / recovery

Revert the uncommitted files listed in §3 as one logical change. This restores
the original sponsor-archive showcase call and original card presentation; no
content rollback is required.

## 17. Final status

**Final status: PASS WITH LIMITATION**

The requested implementation is complete and the showcase contract/browser
checks pass, with formal acceptance unavailable and unrelated repository gates
still failing as documented above.

_Last verified: 2026-12-14 by Codex_
