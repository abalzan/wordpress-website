# Report — Fix the Stage 7 hero-sponsor placement probe (red CI suite)

| | |
|---|---|
| **Stage / task name** | Repair `theme/conexao-br-irlanda/test-stage7-hero-sponsors.php` after the CI integration job went red |
| **Date** | 2026-12-01 |
| **Author / agent** | Cline agent |
| **Branch** | `feature/modern-editorial-redesign` |
| **Start SHA** | `41b23d74c70fb96d0bb0b3896dda3de69578f904` |
| **Final SHA** | uncommitted at report time (working tree carries the one test change, this report and its evidence folder) |
| **Working tree at finish** | dirty by design: 1 modified test + this report + `docs/evidence/2026-12-01-stage7-hero-sponsors-placement-probe/` |
| **Skills followed** | `wp-repository`, `wp-testing`, `wp-update-docs` |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md` §0/§8/§9, `docs/testing.md`, `docs/themes/conexao-br-irlanda.md`, `docs/reports/2026-11-30-hero-sponsors-overlay.md`, `docs/templates/report.md` |

## 1. Scope completed

Diagnosed and fixed the single failing in-process suite in the red GitHub Actions
run (`Integration tests` → `Run in-process PHP suites`, 161/162 suites green,
`test-stage7-hero-sponsors.php` red). The suite failed on its **first**
placement assertion:

> `the single featured carousel is inside hero content, outside the background, and before Quick Access`

Root cause: the assertion located the hero background with an exact-string probe,
`'<div class="hero-background">'`. `front-page.php` renders that element as
`<div class="hero-background" aria-hidden="true">` (the decorative wrapper has
been `aria-hidden` since the full-bleed hero landed). `strpos()` therefore
returned `false`, `is_int( $hero_background_position )` was false, and the whole
conjunction failed — the implementation was correct the entire time.

The probe now matches the opening tag up to the class attribute
(`'<div class="hero-background"'`), so it still anchors on the same element and
the same offsets while no longer pinning an attribute list that accessibility
work may legitimately extend. All six ordering invariants were re-measured
directly against `front-page.php` and hold.

## 2. Scope NOT completed

- The GitHub Actions log/artifact could not be downloaded (the run page requires
  authentication), so the failure was reproduced locally instead of read from
  the artifact. The reproduction is deterministic: the same assertion fails on
  the unmodified file and passes with the fix.
- **CI is not proven fixed.** Everything below is local verification on the
  documented stack; the authoritative check is a green `WordPress CI` run
  against the commit produced from this working tree, which this environment
  cannot trigger.
- No production access, deployment, release or content operation of any kind.

## 3. Files added / modified / deleted

| Path | Change | Note |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/tests/test-stage7-hero-sponsors.php` | Modified | Placement probe matches the opening tag up to `class="hero-background"` instead of pinning the full attribute list. 4 lines (1 probe + 3 comment lines). |
| `docs/reports/2026-12-01-stage7-hero-sponsors-placement-probe.md` | Added | This report. |
| `docs/evidence/2026-12-01-stage7-hero-sponsors-placement-probe/01-failing-before-fix.txt` … `09-permanent-gates.txt` | Added | Machine output cited in §9. |

**1 test file modified, 2 documentation areas added, 0 deleted.** No template,
CSS, JavaScript, plugin, route, content-model or configuration file was touched —
`git status` shows exactly one source change under `wp-content/`.

## 4. Runtime impact

**None.** The change is inside a test file that only reads `front-page.php` as
text. `front-page.php`, `template-parts/featured-sponsors.php`,
`inc/sponsors.php`, `assets/css/*`, `assets/js/main.js`, the Polylang helpers and
every hook/filter are byte-identical to `41b23d7`:

```
$ git status --short
 M wp-content/themes/conexao-br-irlanda/tests/test-stage7-hero-sponsors.php
```

Behaviour neutrality was not asserted from the diff alone: the theme layer
(73 suites, 4,651 assertions), the full in-process layer (162 suites), HTTP
acceptance (5 suites, 255 assertions) and all 15 permanent gates were run
**after** the change and are green (§9).

## 4a. Scope integrity

| Check | Result |
|---|---|
| No production write, deploy, upload or activation | Confirmed; none performed. |
| No production content, Polylang or database change | Confirmed. All database work happened in a disposable clone of the local developer database, dropped afterwards. |
| No application behaviour change (`wp-content/` diff is a test only) | Confirmed. |
| No Flutter/mobile repository accessed | Confirmed. |
| No `.env` or secret change | Confirmed; the generated test credentials were removed with the clone. |

## 5. Content / data impact

None on the developer database. To run the WordPress-dependent layers an
isolated schema was created (`conexao_stage05_test_<token>`) with a restricted
account (`conexao_test_<token>`), cloned from the local developer database,
exercised, and then **dropped**; the WordPress service was restored to the shared
`wordpress` schema afterwards (verified: `printenv WORDPRESS_DB_NAME` →
`wordpress`, front page HTTP 200).

Inside that disposable clone only, pre-existing legacy artifacts were removed so
the population matched the documented deterministic synthetic site (§12). No
developer-database row was modified.

## 6. Polylang impact

No translation rollout and no content write. PT records, PT slugs and record
identity are unchanged (`pt_changed=0` in every `bootstrap-ci-fixtures.php`
summary of the local synthetic-site build). The suite still proves the B2
behaviour it exists for: an EN hero request receives published PT sponsors, a
linked EN translation replaces its PT master, exactly one visible representation
per identity, and the sponsor caches stay language-scoped.

## 7. Route / HTTP impact

None. `tests/acceptance/verify-routing-http.py` (120 assertions) and the rest of
the HTTP acceptance layer pass on the synthetic site, and no routing, redirect,
canonical, hreflang or sitemap code was touched.

## 8. Production actions

| Action | Performed? | Detail |
|---|---|---|
| Production write | **no** | No production state touched. |
| Deploy / upload | **no** | Not authorised, not in scope. |
| Plugin activation | **no** | None. |
| Content or DB mutation | **no** | Nothing outside the disposable local clone. |

## 9. Verification commands and results

All commands are the repository's own. The WordPress-dependent layers ran against
the disposable clone through the sanctioned `scripts/conexao-test-exec.sh`
wrapper (password never on a command line).

| Command | Exit | Result |
|---|---:|---|
| failing suite, before the fix (`php …/test-stage7-hero-sponsors.php`) | 1 | `FAIL: the single featured carousel is inside hero content…`; 7 assertions seen, 1 failed, the suite then exits early |
| failing suite, after the fix (same invocation) | 0 | **15 passed, 0 failed** |
| `./scripts/run-tests.sh --only theme` | 0 | **73 suites, 73 passed, 0 failed; 4,651 assertions, 0 failed** |
| `./scripts/run-tests.sh --php` (`CONEXAO_TEST_WORKERS=3`) | 1 | **162 suites, 160 passed, 2 failed; 12,579 assertions, 2 failed** — both failures are pre-existing data artifacts of the developer database, proven in §12; this suite is **PASS (15/0)** |
| the same two importer suites after removing only the legacy artifacts from the clone | 0 | `test-town-sanitization.php` **83 passed, 0 failed**; `test-export-language.php` **58 passed, 0 failed** |
| `./scripts/run-tests.sh --acceptance` | 0 | **5 suites, 5 passed, 0 failed** (24 + 49 + 18 + 44 + 120 assertions) |
| `./scripts/lint.sh` | 0 | Syntax clean; no new PHPCS violations (2786/2403 vs baseline 2871/2488); PHPStan level 5, 264 files, 0 errors |
| `shellcheck scripts/*.sh`, `shellcheck scripts/lib/*.sh`, `shellcheck .github/scripts/isolated-test-database.sh` | 0 | Clean |
| `php scripts/generate-registry-docs.php --check` | 0 | 11 plugins validated, 20 generated regions current, zero writes |
| `./scripts/run-tests.sh --scripts-static` | 0 | 21 suites, 21 passed |
| `./scripts/run-tests.sh --scripts-runtime` | 0 | 7 suites, 7 passed (includes `verify-release-integrity.py` 234 passed and `verify-documentation-drift.py` 17 passed) |
| `python3 scripts/verify-permanent-gates.py --out /tmp/gate.json` | 0 | **15 gates, 15 passed, 0 failed, 0 blocked; 259 assertions, 0 violations** |

### Release integrity

Covered by `tests/scripts/verify-release-integrity.py` inside
`--scripts-runtime` (double build, determinism, allowlist and tamper proofs:
234 passed, 0 failed) plus the registry drift gate. No release artifact or
manifest was changed by this task.

## 10. Failure proofs / negative tests

The before/after pair is the proof: the **unmodified** file fails on
`is_int( $hero_background_position )` because the needle is absent, and the
corrected probe measures `bg=2100` with all six ordering comparisons true. The
assertion was not loosened — every one of its conditions (hero → background →
background end → hero content → sponsor panel → template part → hero end → Quick
Access) is still asserted, and `01-failing-before-fix.txt` records both the
failing and the corrected offsets.

## 11. Regression comparison

| | Before | After |
|---|---|---|
| Failing in-process suites (theme layer) | 1 (`test-stage7-hero-sponsors.php`) | 0 |
| Failing theme assertions | 1 | 0 |
| Failing acceptance / script-contract / gate assertions | 0 | 0 |
| Static quality, script contracts, permanent gates | green | green |

## 12. Known pre-existing failures

Two importer suites fail **only because the local clone is a clone of the
long-lived developer database**, not the freshly installed CI database. Neither
can be reached from a theme test:

| Suite | Failure | Cause (measured) |
|---|---|---|
| `plugin/conexao-event-importer/test-town-sanitization.php` | `no Eircode-contaminated or non-town terms in conexao_town` (82 passed, 1 failed) | Four legacy terms created long before this task: `Galway Ireland`, `Co galway`, `Co. Wicklow`, `Athy County Kildare Ireland` (term ids 2229, 2234, 2407, 4702). |
| `plugin/conexao-event-importer/test-export-language.php` | `identity stage32-exp-0002 appears exactly once in the export (got 39)` (57 passed, 1 failed) | 52 stale `_event_source = stage32_export_test` events left by earlier runs of that suite (190 meta rows for the four identities: 38/76/38/38). |

Deleting only those artifacts **in the disposable clone** turns both green (83/0
and 58/0, evidence `05-…`), which is the proof that the failure is population,
not code — and the CI run reports 161/162 suites green precisely because its
database is installed fresh.

`docs/reports/2026-11-30-homepage-events-link-spacing.md`,
`2026-11-30-homepage-mobile-headers.md`,
`2026-11-30-homepage-mobile-events-heading-row.md`,
`2026-12-01-seasonal-campaign-packages.md` and
`2026-12-01-theme-preference-footer.md` all record this hero assertion as a
pre-existing failure. Those reports attributed it to "markup outside the changed
region" without diagnosing the probe; it was never a markup regression.

## 13. Limitations

- CI is **unverified**: the local stack cannot push or trigger the workflow.
- The GitHub Actions log could not be downloaded (authentication required), so
  the diagnosis is a local reproduction rather than a reading of the artifact.
- HTTP acceptance required temporarily pointing the local WordPress service at
  the disposable clone (the layer refuses a server on a different schema). The
  service was restored to the shared `wordpress` schema and verified.
- The two importer suites in §12 were measured green only after the legacy
  artifacts were removed from the clone; they were not re-measured on a
  freshly installed database.
- A developer-database clone is larger than the CI synthetic site, so the
  importer suites are slower locally (`test-event-cleanup-batch-runner.php`
  243 s against the 300 s per-suite ceiling); that is a measurement artefact,
  not a regression.

## 14. Evidence paths

All under `docs/evidence/2026-12-01-stage7-hero-sponsors-placement-probe/`:

| File | Evidence |
|---|---|
| `01-failing-before-fix.txt` | The failing assertion, the absent-needle measurement and the corrected offsets. |
| `02-suite-after-fix.txt` | The same suite, 15 passed / 0 failed. |
| `03-theme-layer.txt` | 73 theme suites, 4,651 assertions, `ALL TESTS PASSED`. |
| `04-php-layer.txt` | The full 162-suite layer with the two data-driven importer failures and this suite green. |
| `05-importer-suites-after-clone-cleanup.txt` | Both importer suites green once the legacy artifacts are removed from the clone. |
| `06-http-acceptance.txt` | 5/5 acceptance suites, 255 assertions. |
| `07-static-quality.txt` | `lint.sh`, ShellCheck, registry drift gate. |
| `08-script-contracts.txt` | 21 static + 7 runtime suites, including release integrity. |
| `09-permanent-gates.txt` | 15/15 permanent gates, 259 assertions. |

## 15. Documentation updated

No owner document needed a change: `docs/themes/conexao-br-irlanda.md` §214 and
`docs/testing.md` already state the placement contract this suite enforces (one
`.hero-sponsors` panel inside `.hero-content--with-sponsors`, the carousel
outside `.hero-background`, Quick Access next). The defect was the test's string
probe, not the documented behaviour, so the contract text is unchanged and this
report records the diagnosis.

## 16. Rollback / recovery

Revert the single test-file change; nothing else depends on it. No data, cache,
cron, option or Polylang state was written outside the dropped clone.

## 17. Final status

**PASS WITH LIMITATION** — locally verified: the original failing suite is green,
all theme suites are green, the full in-process layer is green except two suites
proven to be pre-existing data artifacts, HTTP acceptance is 5/5, and static
quality, script contracts, release integrity and all 15 permanent gates are
green. **Not** proven: a green GitHub Actions run for the resulting commit, which
is the only authoritative confirmation.


