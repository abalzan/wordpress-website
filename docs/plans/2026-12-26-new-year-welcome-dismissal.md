# Plan — Remove the New Year welcome band after popup dismissal

| | |
|---|---|
| **Task title** | Remove the New Year homepage promotional band after the welcome popup is dismissed |
| **Date** | 2026-12-26 |
| **Author / agent** | Copilot CLI |
| **Branch** | `comemorative-events` |
| **Repository baseline (starting SHA)** | `f5ed818` |
| **Applicable skill(s)** | `wp-repository`, `wp-commemorative-event`, `wp-testing`, `wp-frontend-perf` |
| **Plan status** | completed |

## 1. Scope

Remove the New Year post-dismissal homepage band (`.ce-new-year-welcome__band`)
from the theme presentation, stylesheet, controller comments and tests, so that
clicking **Fechar** closes the modal and leaves no replacement promotion, no
fallback card and no layout footprint. Preserve the modal, the existing
tab-session dismissal key, focus restoration, keyboard dismissal, signed preview,
no-JavaScript fallback, landing pages, ambient decoration, scheduling and every
other commemorative package.

## 2. Explicit non-goals

- No change to the New Year popup content, artwork, CTA or `/ano-novo/` /
  `/new-year/` landing pages.
- No change to the shared commemorative presentation architecture, scheduler,
  package registry or other packages.
- No new storage key, cookie, option, route, endpoint or plugin.
- No production write, deploy, activation or content mutation.
- No unrelated refactoring of the New Year controller or stylesheet.

## 3. Relevant authoritative documents

- `AGENTS.md`
- `docs/engineering-standard.md`
- `docs/commemorative-events.md`
- `docs/themes/conexao-br-irlanda.md`
- `docs/testing.md`

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-repository` with `wp-commemorative-event`, `wp-testing` and `wp-frontend-perf` |
| **Its preconditions** | Branch/worktree checked; local stack reused; no production action |
| **Its guardrails** | Reuse the existing welcome controller and session key; no new engine, route, CPT or timer; no-JS fallback preserved |
| **Its verification commands** | Node welcome tests, theme PHP suite, script-contract layer, lint, real-browser Playwright suite |
| **Its evidence location** | `docs/evidence/2026-12-26-new-year-welcome-dismissal/` |

## 4. Current-state findings

- `template-parts/commemorative/new_year/hero.php` rendered a
  `.ce-new-year-welcome__band` block with a thumbnail, heading, copy and CTA.
- `assets/css/presentations/new_year.css` explicitly displayed that band in
  `:root[data-ce-welcome-state="dismissed"]`.
- `assets/js/presentations/new_year/new_year.js` set the `dismissed` state and
  documented the band reveal.
- The controller also passed `options.storage || null` to `createSessionFlag()`,
  so a real browser call without an injected storage object never wrote
  `sessionStorage`; reloads reopened the popup. This was found during real-browser
  verification and is fixed in the same change because it is required for the
  requested tab-session persistence.

## 5. Proposed approach

Remove the band markup and its localized variables from `hero.php`, remove the
band CSS section and add a dismissed-state rule that hides the entire
`.ce-new-year-welcome` wrapper, update controller comments, and fix the storage
selection to use `welcomeStorage(view)` unless a caller explicitly injects
`storage`. Update PHP/Node tests and documentation to assert the absence of the
band, and add an opt-in real-browser regression suite.

Options rejected:
- Hiding the band with an additional CSS override while keeping the markup:
  leaves dead markup, strings and a second promotion path.
- Removing the dismissal state entirely: would break tab-session persistence and
  the no-JS fallback contract.

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/template-parts/commemorative/new_year/hero.php` | Remove band markup and variables | No post-dismissal promotion |
| `wp-content/themes/conexao-br-irlanda/assets/css/presentations/new_year.css` | Remove band styles; hide dismissed wrapper | No layout footprint |
| `wp-content/themes/conexao-br-irlanda/assets/js/presentations/new_year/new_year.js` | Fix storage wiring; update comments | Tab-session persistence and accurate contract |
| `wp-content/themes/conexao-br-irlanda/tests/test-commemorative-new-year-journey.php` | Assert no band | Executable contract |
| `wp-content/themes/conexao-br-irlanda/tests/test-commemorative-packages.php` | Remove New Year from flow-band list; assert no band | Package contract |
| `tests/node/new-year-welcome.test.js` | Update dismissal test; add real-storage regression | Runtime contract |
| `tests/browser/verify-new-year-welcome-browser.py` | Add opt-in browser suite | Real-browser proof |
| `docs/commemorative-events.md`, `docs/themes/conexao-br-irlanda.md` | Update welcome contract | Maintainer knowledge |
| `wp-content/themes/conexao-br-irlanda/languages/conexao-br-irlanda.pot` | Regenerate | Removed strings |

## 7. Files explicitly expected NOT to change

- `wp-content/plugins/*` — no plugin, scheduler or registry change.
- `plugins.json` — plugin set unchanged.
- New Year landing templates, artwork and ambient assets.
- Other commemorative package templates, styles and controllers.
- Production content, Polylang data or routes.

## 8. Content / data impact

- Records created / updated / deleted: none.
- Portable identifier strategy: not applicable.
- Does this write content? **No.**
- PT content changed? **No.**

## 9. Route / HTTP impact

- No routes, redirects, canonical, hreflang or sitemap changes.

## 10. Polylang / English impact

- None. PT content and URLs are untouched.

## 11. Security impact

- No capability, nonce, endpoint or SQL change.
- No secrets involved.

## 12. Performance impact

- Removes one image request and one markup block from the homepage after
  dismissal; no query or cache change.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **No** |
| Will a deploy, upload or activation happen? | **No** |
| Who performs it, and how? | Not applicable |
| Production verification? | Not applicable |

## 14. Test plan

- Update `test-commemorative-new-year-journey.php` and
  `test-commemorative-packages.php`.
- Update `tests/node/new-year-welcome.test.js` and add the real-storage case.
- Add `tests/browser/verify-new-year-welcome-browser.py` covering public flow,
  mobile dark, signed preview, no-JS fallback and negative control.
- Run `./scripts/run-tests.sh --only conexao-br-irlanda`,
  `./scripts/run-tests.sh --scripts`, `./scripts/lint.sh` and the browser suite.

## 15. Acceptance matrix plan

No HTTP acceptance matrix changes; the browser suite is opt-in and refuses a
production base URL.

## 16. Rollback plan

Revert the theme template, CSS, JS, tests, documentation and POT changes. No
content or data rollback is required.

## 17. Documentation plan

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/commemorative-events.md` | New Year renders nothing inline after dismissal | — |
| `docs/themes/conexao-br-irlanda.md` | Remove band contract; update controller/styles and test counts | — |

## 18. Release implications

- No component version bump or release in scope.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| Removing the band breaks the no-JS fallback | Low | Fallback markup and CSS untouched; browser no-JS phase passes |
| Storage fix changes preview behaviour | Low | Preview never writes the key; browser preview phase passes |
| Scope creep into other packages | Low | Only New Year files and shared docs touched |

## 20. Verification gates

1. `node --test tests/node/new-year-welcome.test.js tests/node/new-year-shared-light.test.js`
2. `./scripts/run-tests.sh --only conexao-br-irlanda`
3. `./scripts/run-tests.sh --scripts`
4. `./scripts/lint.sh`
5. `python3 tests/browser/verify-new-year-welcome-browser.py`

## 21. Completion criteria

The band markup and styles are gone, dismissal leaves no visible welcome content
or layout footprint, tab-session persistence works in a real browser, preview and
no-JS fallback remain intact, and the focused tests and browser suite pass with
real numbers recorded in the report.
