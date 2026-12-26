# Report — Commemorative partner invitation

| | |
|---|---|
| **Stage / task name** | Shared commemorative landing-page partner invitation |
| **Date** | 2026-12-14 |
| **Author / agent** | Copilot |
| **Branch** | `comemorative-events` |
| **Start SHA** | `4daa219360b02a74dc7a20136c8803332a6c71f5` |
| **Final SHA** | `4daa219360b02a74dc7a20136c8803332a6c71f5` |
| **Working tree at finish** | Dirty by design: four modified files, this report and plan, five partner-invitation evidence files, and the permanent-gate result |
| **Skills followed** | `wp-commemorative-event` |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md`, `docs/commemorative-events.md`, `docs/routing.md`, `docs/testing.md`, `docs/plugins/conexao-commemorative.md`, `docs/themes/conexao-br-irlanda.md` |

## 1. Scope completed

Added one bilingual editorial invitation at the end of the shared
commemorative landing-page composition. The native link uses
`conexao_lang_url( '/apoiadores/' )`; the component uses existing theme tokens,
responsive stacking, dark-aware surfaces, and visible hover/focus states. The
theme owns presentation; no event logic, routes, records, placement identifiers,
ambient behavior, or JavaScript changed.

The focused PHP suite now verifies localized copy and URL, one rendering after
event-specific content, and absence on unrelated pages. Local browser evidence
covers Christmas, both partner archives, the homepage, an unrelated page, light
and dark themes, keyboard focus, and desktop/mobile widths.

## 2. Scope NOT completed

- No usable local New Year landing route exists (`/ano-novo/` returns 404).
- Halloween and St Patrick’s Day have no dedicated landing placements in the
  current registry. No page, event data, or placement was added to force coverage.
- No baseline run of the complete PHP suite or permanent gates was captured
  before implementation. Failures observed after the change therefore cannot
  all be labeled pre-existing.
- No production verification, release, deployment, or publication was in scope.

## 3. Files added / modified / deleted

| Path | Change | Note |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/template-parts/commemorative/landing-page.php` | Modified | Bilingual invitation and localized partner link |
| `wp-content/themes/conexao-br-irlanda/assets/css/commemorative.css` | Modified | Compact responsive, token-based styling |
| `wp-content/themes/conexao-br-irlanda/tests/test-commemorative-landing-page.php` | Modified | Localized rendering, position, URL, and absence assertions |
| `docs/commemorative-events.md` | Modified | Documents shared-shell behavior |
| `docs/plans/2026-12-14-commemorative-partner-invitation.md` | Added | Scoped implementation plan |
| `docs/reports/2026-12-14-commemorative-partner-invitation.md` | Added | This report |
| `docs/evidence/2026-12-14-partner-invitation/` | Added | Four screenshots and `browser-checks.json` |
| `docs/evidence/2026-12-14-stage-l/gate.json` | Added | Permanent-gate output |

**Counts: 8 added, 4 modified, 0 deleted.** The only `wp-content/` changes are
the theme presentation, CSS, and its focused test. No files outside the planned
scope were changed, aside from the requested machine evidence and report.

## 4. Runtime impact

Opted-in commemorative landing pages now end with one localized partner
invitation. Ordinary pages and the homepage composition remain unchanged. The
component adds no query, route, asset, or JavaScript dependency; it uses the
existing commemorative stylesheet and localized URL helper.

## 4a. Scope integrity

Not a documentation-only change; the presentation change is intentional.

| Check | Result |
|---|---|
| No production write, deploy, upload or activation | Confirmed |
| No production content, Polylang or database change | Confirmed |
| No Flutter/mobile repository accessed | Confirmed |
| No `.env` or secret change | Confirmed |

## 5. Content / data impact

None. No records, partner data, or event metadata were created, updated, or
deleted. Local isolated test data was used only by the repository test harness.

## 6. Polylang impact

No Polylang records, taxonomy terms, translation links, or caches changed.
Portuguese content and identity remain untouched. English copy is selected from
the current language context, and the existing helper resolves the English
archive. No translation-completeness claim is made: the permanent gate reported
translation-data violations described in §12.

## 7. Route / HTTP impact

No route, redirect, canonical, hreflang, or sitemap behavior changed. The CTA
targets the existing archives: `/apoiadores/` and `/en/apoiadores/`; both
returned HTTP 200 in the local browser checks. The unrelated page and homepage
returned no invitation, and the homepage hero remained present once.

## 8. Production actions

| Action | Performed? | Detail |
|---|---|---|
| Production write | **no** | |
| Deploy / upload | **no** | |
| Plugin activation | **no** | |
| Content or DB mutation | **no** | No production or shared content mutation |

## 9. Verification commands and results

| Command / check | Exit | Result |
|---|---:|---|
| `CONEXAO_TEST_DB_NAME=conexao_stage05_test_5bd9ece5c032 ./scripts/run-tests.sh --only conexao-br-irlanda` | 1 | 80 suites: 66 passed, 14 failed; 5,263 assertions passed, 175 failed. The changed landing-page suite passed: 114/114. |
| `./scripts/run-tests.sh --scripts` | 0 | 22/22 static script-contract suites passed. |
| `CONEXAO_TEST_DB_NAME=... CONEXAO_TEST_DB_USER=conexao_test CONEXAO_TEST_SHARED_DB_NAME=wordpress python3 scripts/verify-permanent-gates.py` | 1 | 15 gates: 13 passed, 2 failed; 312 assertions passed, 7 failed; 13 violations (4 marked pre-existing and 9 marked new relative to the committed gate baseline). See §12 and `gate.json`. |
| `python3 tests/scripts/verify-documentation-drift.py` | 0 | 17/17 passed; generated registry, script conventions, and agent governance checks also passed. |
| `php scripts/generate-registry-docs.php --check` | 0 | Passed; 11 plugins and 20 generated regions current. |
| `php -l` on the changed template and test | 0 | Both files have no syntax errors. |
| `vendor/bin/phpcs --standard=phpcs.xml.dist --report=summary` on changed PHP files | 0 | 1/1 file set passed. |
| `git diff --check` | 0 | Passed. |
| Local browser checks; evidence in `browser-checks.json` | — | Available Christmas landing, PT/EN archives, homepage and unrelated route checked. |

An initial PHPCS invocation used `phpcs.xml` rather than the repository’s
`phpcs.xml.dist` and was rejected as an unknown coding standard; the corrected
repository-configured command passed. An initial permanent-gate invocation
lacked the restricted DB-user environment and did not evaluate its PHP gates;
the recorded result is from the corrected invocation above.

### Numeric test results

In-process PHP: **80 suites total, 66 passed, 14 failed**; **5,263 assertions
passed, 175 failed**. The changed suite,
`test-commemorative-landing-page.php`, passed **114 assertions, 0 failed**.

### HTTP acceptance

The component-filtered runner matched **0 HTTP acceptance suites**. Separate
local browser checks were performed and recorded in the evidence JSON; no
acceptance matrix was changed.

### Static analysis

Targeted PHP syntax and PHPCS passed as listed above. PHPStan was not run.

### Script-contract results

`./scripts/run-tests.sh --scripts`: **22 suites, 22 passed, 0 failed**.
PHP-backed script checks were not in scope.

### Release / build results

Not in scope.

## 10. Failure proofs / negative tests

No temporary negative-control mutation was performed. The in-process landing
suite exercises positive and negative behavior (localized routes, unrelated
page exclusion), but this is not a gate-failure proof.

## 11. Regression comparison

| | Before | After |
|---|---|---|
| Failing in-process suites | Not measured | 14 |
| Failing assertion count | Not measured | 175 |
| Failing script-contract suites | Not measured | 0 |
| Failing acceptance assertions | Not measured | Not run by component-filtered command |

No before/after failure-list comparison is available. The feature-specific
landing-page suite passes after correcting its expectation to match the
WordPress helper’s normalized URL path; no broader failure is asserted to be
pre-existing.

## 12. Known failures and baseline status

The 14 failing PHP suites are:

- `test-en-jobs-shared-slug.php`
- `test-leisure-location-services.php`
- `test-stage41-rest-language.php`
- `test-blog-en-translation.php`
- `test-commemorative-gate-assets.php`
- `test-guide-en-translation.php`
- `test-homepage-shortcut-consolidation.php`
- `test-job-en-translation.php`
- `test-jobs-en-language.php`
- `test-polylang-foundation.php`
- `test-stage32-bilingual.php`
- `test-stage33-bilingual.php`
- `test-stage45-pages.php`
- `test-translation-completeness.php`

These are not in the changed landing-page suite, but no clean-baseline run was
performed; they are therefore **unclassified**, not confirmed pre-existing.
The permanent translation-completeness gate reports 6 violations (4
pre-existing and 2 new relative to its committed baseline). The no-asset-without-
event gate reports 7 new violations relative to that baseline. Those labels
describe the gate baseline, not a before/after comparison for this change. The
asset gate’s local failures include commemorative assets in a no-event plan;
the invitation does not alter asset planning, but causality was not established.

## 13. Limitations

- The full PHP suite and permanent gates are not green; see the exact counts and
  failures above. No clean pre-change baseline was available to attribute them.
- New Year is unavailable locally, while Halloween and St Patrick’s Day have no
  landing placement. Those routes could not be browser-verified without
  out-of-scope content or architecture changes.
- Browser verification was local only; production behavior was not inspected.
- PHPStan and release/build validation were not run because they were outside
  this focused presentation change.

## 14. Evidence paths

`docs/evidence/2026-12-14-partner-invitation/`:

- `christmas-desktop-light.png`, `christmas-mobile-light.png`,
  `christmas-desktop-dark.png`, `christmas-mobile-dark.png` — visual review at
  1440px and 390px.
- `browser-checks.json` — route status, localized copy and destinations,
  responsive widths, 44px CTA height, contrast, keyboard focus, hover, and
  homepage/unrelated-page absence. It records New Year and package limitations.

`docs/evidence/2026-12-14-stage-l/gate.json` — exact permanent-gate output.

## 15. Documentation updated

| Document | Change |
|---|---|
| `docs/commemorative-events.md` | Documents the shared-shell invitation and updates its `_Last verified_` line. |
| `docs/plans/2026-12-14-commemorative-partner-invitation.md` | Records scope, guardrails, and verification plan. |
| `docs/reports/2026-12-14-commemorative-partner-invitation.md` | Records the actual implementation and verification results. |

No procedure was moved to a skill.

## 16. Rollback / recovery

Revert the invitation markup, its scoped CSS and focused assertions, plus the
related documentation and evidence. No production or content rollback is
required.

## 17. Final status

**Final status: PASS WITH LIMITATION**

The requested presentation is implemented and its focused PHP and browser checks
pass, but the broader PHP suite and permanent gates remain red and were not
baseline-compared; this is not a claim of full verification.
