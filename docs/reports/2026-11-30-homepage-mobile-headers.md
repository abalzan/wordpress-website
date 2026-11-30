# Report — Homepage mobile section headers

| | |
|---|---|
| **Stage / task name** | Homepage mobile section headers |
| **Date** | 2026-11-30 |
| **Author / agent** | Copilot |
| **Branch** | `feature/modern-editorial-redesign` |
| **Start SHA** | `4f3b1d7` |
| **Final SHA** | `56a6990` (implementation commit) |
| **Working tree at finish** | Clean after the report commit |
| **Skills followed** | `wp-frontend-perf` |
| **Authoritative docs consulted** | `AGENTS.md`; `docs/engineering-standard.md`; `docs/frontend.md`; `docs/themes/conexao-br-irlanda.md` |

## 1. Scope completed

Aligned Blog, Oportunidades and Eventos section headers to their content on
mobile. The events eyebrow is visible only at mobile widths; the single events
heading and existing after-list CTA are retained. Desktop styling is unchanged.

## 2. Scope NOT completed

The full theme suite did not pass cleanly. Three unrelated suites failed; details
and the baseline-comparison limitation are recorded in §§9, 12 and 13.

## 3. Files added / modified / deleted

| Path | Change | Note |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/assets/css/editorial.css` | Modified | Homepage-scoped mobile cascade correction; responsive title sizing; mobile Events eyebrow |
| `wp-content/themes/conexao-br-irlanda/front-page.php` | Modified | Dedicated Blog/Jobs header class and one Events eyebrow |
| `wp-content/themes/conexao-br-irlanda/tests/test-homepage-mobile-section-headers.php` | Added | Five focused markup/CSS regression assertions |
| `docs/plans/2026-11-30-homepage-mobile-headers.md` | Added | Change plan |
| `docs/evidence/2026-11-30-homepage-mobile-headers/homepage-390-light.png` | Added | Full homepage light-mode screenshot |
| `docs/evidence/2026-11-30-homepage-mobile-headers/homepage-390-dark.png` | Added | Full homepage dark-mode screenshot |
| `docs/evidence/2026-11-30-homepage-mobile-headers/homepage-1440-light.png` | Added | Full homepage desktop screenshot |
| `docs/reports/2026-11-30-homepage-mobile-headers.md` | Added | This report |

Counts: **6 added, 2 modified, 0 deleted**.

## 4. Runtime impact

Presentation-only. The later-loaded editorial stylesheet now corrects the
homepage Blog and Jobs headers at `max-width: 768px`. The Events column uses the
same eyebrow/title hierarchy at mobile widths. Its eyebrow is hidden outside
that breakpoint; its desktop heading, three-column layout and CTA position are
unchanged. No query, route, cache, or content behavior changed.

## 5. Content / data impact

No records created, updated or deleted. No content write or database mutation.

## 6. Polylang impact

No Polylang, language, translation, or cache behavior changed. PT content is
unchanged.

## 7. Route / HTTP impact

No route, redirect, canonical, hreflang, or sitemap change. A local homepage
request returned **HTTP 200**.

## 8. Production actions

| Action | Performed? | Detail |
|---|---|---|
| Production write | no | |
| Deploy / upload | no | |
| Plugin activation | no | |
| Content or DB mutation | no | |

## 9. Verification commands and results

| Command / check | Exit | Result |
|---|---:|---|
| `./scripts/run-tests.sh --only theme` | 1 | 69 suites: 66 passed, 3 failed; 4,108 assertions passed, 46 failed |
| Playwright Chromium homepage check, 320/360/375/390/430px, light and dark | 0 | 10 combinations passed; all three headings/eyebrows and both section CTAs align at x=20; titles are single-line; no horizontal overflow; header-to-content spacing remained 16–24px |
| Playwright Chromium homepage screenshot at 1440px vs pre-change baseline | 0 | Pixel-identical (both images 1440×3589) |
| `git diff --check` | 0 | No whitespace errors |
| New `test-homepage-mobile-section-headers.php` | 0 | 5 passed, 0 failed (included in the theme run) |

The three failing theme suites were:

- `test-stage41-rest-language.php`: 185 passed, 37 failed; REST language
  assertions and Polylang metadata warnings.
- `test-stage7-hero-sponsors.php`: the hero/carousel source-order assertion
  failed; that markup is outside the changed template region.
- `test-stage32-bilingual.php`: 41 passed, 9 failed; event translation fixture
  assertions reported a missing PT event row.

Static analysis and HTTP acceptance suites were not run. This change has no
request-contract or PHP logic change; the in-process theme layer and real
browser rendering were exercised.

## 10. Failure proofs / negative tests

No new permanent gate was introduced. The focused in-process regression suite
asserts the scoped mobile rules, the single Events heading, and the retained
after-list CTA; a separate negative-control run was not performed.

## 11. Regression comparison

The desktop full-page screenshot is pixel-identical before and after. Mobile
checks passed at all five requested widths in both themes. A pre-change full
theme-suite run was not performed, so the three suite failures are not claimed
as baseline-proven.

## 12. Known unrelated test failures

The three failing suites listed in §9 concern REST/event translation fixtures
and hero/carousel source ordering, not the changed CSS or header markup. Their
failure evidence is from the post-change run; no clean-baseline rerun was done.
No failures were found in the new regression suite.

## 13. Limitations

The complete theme suite remains non-green because of the three failures above;
their pre-change status was not independently established. The Chrome DevTools
MCP server could not launch its configured stable Chrome path, so responsive
rendering and screenshot capture used the already-installed Playwright Chromium
binary directly.

## 14. Evidence paths

- `docs/evidence/2026-11-30-homepage-mobile-headers/homepage-390-light.png` —
  mobile light mode.
- `docs/evidence/2026-11-30-homepage-mobile-headers/homepage-390-dark.png` —
  mobile dark mode.
- `docs/evidence/2026-11-30-homepage-mobile-headers/homepage-1440-light.png` —
  desktop; pixel-identical to the pre-change baseline.

## 15. Documentation updated

Added this report and the corresponding plan. No canonical engineering or
frontend documentation facts changed.

## 16. Rollback / recovery

Revert implementation commit `56a6990` to remove the template, CSS, regression
test, plan and screenshots. No content or production rollback is required.

## 17. Final status

**Final status: PASS WITH LIMITATION**

The requested mobile presentation is implemented and visually verified, and the
desktop screenshot is unchanged; three unrelated theme-suite failures remain
unresolved and were not baseline-compared.
