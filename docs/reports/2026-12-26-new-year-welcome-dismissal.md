# Report — Remove the New Year welcome band after popup dismissal

| | |
|---|---|
| **Stage / task name** | Remove the New Year homepage promotional band after the welcome popup is dismissed |
| **Date** | 2026-12-26 |
| **Author / agent** | Copilot CLI |
| **Branch** | `comemorative-events` |
| **Start SHA** | `f5ed818` |
| **Final SHA** | pending commit |
| **Working tree at finish** | dirty: implementation, tests, documentation, plan, report and evidence |
| **Skills followed** | `wp-repository`, `wp-commemorative-event`, `wp-testing`, `wp-frontend-perf` |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md`, `docs/commemorative-events.md`, `docs/themes/conexao-br-irlanda.md`, `docs/testing.md` |

## 1. Scope completed

- Removed the `.ce-new-year-welcome__band` markup and its localized variables
  from `template-parts/commemorative/new_year/hero.php`.
- Removed the band CSS section from `assets/css/presentations/new_year.css` and
  added a dismissed-state rule that hides the entire `.ce-new-year-welcome`
  wrapper, leaving no layout footprint.
- Updated `assets/js/presentations/new_year/new_year.js` comments to remove the
  band-reveal contract.
- Fixed the real-browser storage wiring: `createWelcome()` now uses
  `welcomeStorage(view)` unless a caller explicitly injects `storage`, so the
  existing `sessionStorage['ce_new_year_welcome_dismissed_v1']` key is actually
  written in a real browser and reloads stay dismissed.
- Updated PHP and Node tests and documentation to assert the absence of the band.
- Added an opt-in real-browser regression suite
  `tests/browser/verify-new-year-welcome-browser.py`.
- Regenerated the theme POT after removing the band strings.

## 2. Scope NOT completed

- No production write, deploy, activation or content mutation.
- No change to the New Year landing pages, artwork, ambient decoration,
  scheduling, shared commemorative architecture or other packages.
- Local `/ano-novo/` currently returns 404 and `/en/new-year/` redirects to an
  event page in this local fixture; both are pre-existing local data/routing
  conditions and were not changed.

## 3. Files added / modified / deleted

| Path | Change | Note |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/template-parts/commemorative/new_year/hero.php` | Modified | Removed band markup and variables |
| `wp-content/themes/conexao-br-irlanda/assets/css/presentations/new_year.css` | Modified | Removed band styles; hide dismissed wrapper |
| `wp-content/themes/conexao-br-irlanda/assets/js/presentations/new_year/new_year.js` | Modified | Fixed storage wiring; updated comments |
| `wp-content/themes/conexao-br-irlanda/tests/test-commemorative-new-year-journey.php` | Modified | Asserts no band markup/CSS |
| `wp-content/themes/conexao-br-irlanda/tests/test-commemorative-packages.php` | Modified | Removed New Year from flow-band list; asserts no band |
| `tests/node/new-year-welcome.test.js` | Modified | Updated dismissal test; added real-storage regression |
| `tests/browser/verify-new-year-welcome-browser.py` | Added | Opt-in real-browser regression suite |
| `docs/commemorative-events.md` | Modified | New Year renders nothing inline after dismissal |
| `docs/themes/conexao-br-irlanda.md` | Modified | Removed band contract; updated test counts |
| `.agents/skills/wp-commemorative-event/SKILL.md` | Modified | Added the New Year browser command |
| `wp-content/themes/conexao-br-irlanda/languages/conexao-br-irlanda.pot` | Modified | Regenerated after removing strings |
| `docs/plans/2026-12-26-new-year-welcome-dismissal.md` | Added | Task plan |
| `docs/reports/2026-12-26-new-year-welcome-dismissal.md` | Added | This report |
| `docs/evidence/2026-12-26-new-year-welcome-dismissal/` | Added | Screenshots and browser JSON |

Counts: 3 added, 11 modified, 0 deleted.

## 4. Runtime impact

Yes. On the homepage:

- The first eligible visit in a tab session still opens the New Year welcome as a
  native `showModal()` dialog.
- Clicking **Fechar** closes the dialog, writes
  `sessionStorage['ce_new_year_welcome_dismissed_v1'] = '1'`, and leaves no
  band, no fallback card and no visible wrapper.
- Reloading or returning to the homepage in the same tab keeps the promotion
  hidden.
- A new tab session is eligible again.
- Signed preview still auto-opens the modal and never writes the public
  dismissal key.
- The no-JavaScript fallback card remains visible and usable.

## 5. Content / data impact

None. No WordPress content, options, Polylang data or database rows were
changed.

## 6. Polylang impact

None. PT content and PT URLs were not changed.

## 7. Route / HTTP impact

None. No routes, redirects, canonical, hreflang or sitemap changes.

## 8. Production actions

| Action | Performed? | Detail |
|---|---|---|
| Production write | **no** | Local Docker only |
| Deploy / upload | **no** | |
| Plugin activation | **no** | |
| Content or DB mutation | **no** | |

## 9. Verification commands and results

| Command | Exit | Result |
|---|---|---|
| `node --test tests/node/new-year-welcome.test.js tests/node/new-year-shared-light.test.js` | 0 | 18 passed, 0 failed |
| `./scripts/run-tests.sh --scripts` | 0 | 22 static suites passed, 0 failed |
| `./scripts/lint.sh` | 0 | PHP syntax clean, no new PHPCS violations, PHPStan 270/270 clean |
| `./scripts/run-tests.sh --only conexao-br-irlanda` | 1 | 80 suites total, 67 passed, 13 failed; 5287 assertions passed, 171 failed |
| `python3 tests/browser/verify-new-year-welcome-browser.py` | 0 | 69 passed, 0 failed |
| `python3 tests/scripts/verify-agent-governance.py` | 0 | 390 passed, 0 failed |
| `git diff --check` | 0 | clean |

### Numeric test results

In-process PHP: **80 suites total, 67 passed, 13 failed**; **5287 assertions
passed, 171 failed**. The New Year-related suites passed:

- `test-commemorative-new-year-journey.php`: 25 passed
- `test-commemorative-packages.php`: 387 passed
- `test-commemorative-admin-preview.php`: 449 passed
- `test-commemorative-seasonal-packages.php`: 253 passed
- `test-commemorative-christmas-welcome.php`: 157 passed

### HTTP acceptance

Not run for this change; no HTTP matrix rows changed.

### Static analysis

PHP syntax clean, no new PHPCS violations against the baseline, PHPStan level 5
270/270 clean.

### Script-contract results

`./scripts/run-tests.sh --scripts`: **22 static suites, 22 passed, 0 failed**.

### Release / build results

Not in scope.

## 10. Failure proofs / negative tests

| Proof | Result |
|---|---|
| Browser negative control injects a visible `.ce-new-year-welcome__band` | Probe reports `bandPresent: true`, `bandVisible: true`; the suite cannot pass vacuously |
| Node real-storage regression | Fails without the `welcomeStorage(view)` fix; passes with it |

## 11. Regression comparison

| | Before | After |
|---|---|---|
| Failing in-process suites | 13 | 13 |
| Failing assertion count | 171 | 171 |
| Failing script-contract | 0 | 0 |
| Failing acceptance assertions | not run | not run |

The failing-suite list is unchanged from the pre-change theme run. The failures
are pre-existing local data/translation conditions in EN jobs, leisure,
stage41, blog/guide/job translations, homepage shortcut, Polylang, stage32/33/45
and translation completeness.

## 12. Known pre-existing failures

The 13 failing theme suites are unrelated to the New Year welcome and fail on
local content-data conditions (missing EN translations, Polylang term
assignments, stage manifests). The New Year suites pass in the same run.

## 13. Limitations

- Local `/ano-novo/` returns 404 and `/en/new-year/` redirects to an event page
  in this fixture; the landing pages were not modified and their routing was not
  re-verified here.
- The browser suite is opt-in and was run against the local Docker stack only;
  production was not touched.
- WebKit/Safari was not available; Chromium was used.

## 14. Evidence paths

- [browser-verification.json](/home/andrei/IdeaProjects/wordpress-website/docs/evidence/2026-12-26-new-year-welcome-dismissal/browser-verification.json)
- [desktop-light-before.png](/home/andrei/IdeaProjects/wordpress-website/docs/evidence/2026-12-26-new-year-welcome-dismissal/desktop-light-before.png)
- [desktop-light-after.png](/home/andrei/IdeaProjects/wordpress-website/docs/evidence/2026-12-26-new-year-welcome-dismissal/desktop-light-after.png)
- [desktop-light-reload.png](/home/andrei/IdeaProjects/wordpress-website/docs/evidence/2026-12-26-new-year-welcome-dismissal/desktop-light-reload.png)
- [mobile-dark-before.png](/home/andrei/IdeaProjects/wordpress-website/docs/evidence/2026-12-26-new-year-welcome-dismissal/mobile-dark-before.png)
- [mobile-dark-after.png](/home/andrei/IdeaProjects/wordpress-website/docs/evidence/2026-12-26-new-year-welcome-dismissal/mobile-dark-after.png)
- [mobile-dark-reload.png](/home/andrei/IdeaProjects/wordpress-website/docs/evidence/2026-12-26-new-year-welcome-dismissal/mobile-dark-reload.png)
- [no-javascript-390x844.png](/home/andrei/IdeaProjects/wordpress-website/docs/evidence/2026-12-26-new-year-welcome-dismissal/no-javascript-390x844.png)

## 15. Documentation updated

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/commemorative-events.md` | New Year renders nothing inline after dismissal | — |
| `docs/themes/conexao-br-irlanda.md` | Removed band contract; updated controller/styles and test counts | — |
| `.agents/skills/wp-commemorative-event/SKILL.md` | Added the New Year browser command | — |

## 16. Rollback / recovery

Revert the theme template, CSS, JS, tests, documentation and POT changes. No
content or data rollback is required.

## 17. Final status

**Final status: PASS WITH LIMITATION**

The focused PHP, Node, script-contract, lint and real-browser checks pass; the
theme-wide run retains 13 pre-existing local data/translation failures, and the
local landing-page routing limitation is recorded in §13.
