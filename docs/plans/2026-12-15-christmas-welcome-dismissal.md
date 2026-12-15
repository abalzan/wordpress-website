# Plan — Hide the Christmas welcome band after dismissal

| | |
|---|---|
| **Task title** | Hide the duplicate Christmas welcome band after popup dismissal |
| **Date** | 2026-12-15 |
| **Author / agent** | Codex |
| **Branch** | `comemorative-events` |
| **Repository baseline (starting SHA)** | `cdf81c3` |
| **Applicable skill(s)** | `wp-commemorative-event`, `wp-testing` |
| **Plan status** | approved |

## 1. Scope

Update the existing Christmas homepage welcome presentation so the compact
`.ce-xmas-welcome__band` remains hidden after the controller sets the existing
`data-ce-welcome-state="dismissed"`. Preserve the current dialog controller,
session-storage dismissal key, fallback behaviour, artwork, ambient effects and
homepage hero. Correct the browser assertion so it measures the compact band
itself, and align the focused tests and current theme/event documentation with
the requested no-duplicate behaviour.

## 2. Explicit non-goals

- No new dismissal mechanism, storage key, event, package, placement, route or
  plugin change.
- No change to the Christmas dialog, CTA destinations, landing page, ambient
  scheduler, artwork, animations or shared modal controller.
- No change to New Year or other commemorative packages.
- No production write, deployment, activation or content mutation.

## 3. Relevant authoritative documents

- `AGENTS.md`
- `docs/engineering-standard.md`
- `docs/commemorative-events.md`
- `docs/themes/conexao-br-irlanda.md`
- `.agents/skills/wp-commemorative-event/SKILL.md`
- `docs/testing.md`

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-commemorative-event` with the repository testing workflow |
| **Its preconditions** | Current branch, SHA, worktree, stashes and running local Docker stack recorded; no production target |
| **Its guardrails that bind this task** | Reuse the existing event/package/controller; preserve modal, fallback, accessibility, reduced-motion and session rules; no new engine or timer |
| **Its verification commands** | Focused Christmas PHP/Node tests, script gates, permanent gates, lint, and the local Christmas browser harness |
| **Its evidence location** | `docs/evidence/2026-12-15-<stage>/` |

## 4. Current-state findings

At `cdf81c3`, `christmas.css` sets the compact band to `display: none` by
default but overrides it to `display: flex` for
`:root[data-ce-welcome-state="dismissed"]`. The controller correctly closes the
dialog, writes `ce_christmas_welcome_dismissed_v1` to tab `sessionStorage`, and
sets the document state to `dismissed`; the CSS then intentionally reveals the
duplicate promotion. The browser harness's `bandVisible` probe currently checks
`.ce-christmas-hero` instead of `.ce-xmas-welcome__band`, so that assertion does
not cover the reported element.

## 5. Proposed approach

Remove the dismissed-state `display: flex` presentation rule and document that
the Christmas band is hidden in every state, including `dismissed`. Keep the
existing state attribute and session flag as the sole dismissal mechanism.
Change the focused PHP contract from “band visible after dismissal” to
“band hidden after dismissal”, and make the browser harness inspect the actual
band selector. Update the current theme and commemorative-system references;
historical reports remain historical.

Rejected options: removing the band markup (unnecessary and harms the no-JS/
server contract), adding JavaScript DOM removal or a second storage key
(duplicates state ownership and can regress progressive enhancement), and
changing the dialog controller (the controller already produces the correct
`dismissed` state).

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/assets/css/presentations/christmas.css` | Remove dismissed-only band reveal; clarify hidden-state contract | Fix the visible duplicate |
| `wp-content/themes/conexao-br-irlanda/template-parts/commemorative/christmas/hero.php` | Clarify dormant band comments only | Keep the template contract accurate |
| `wp-content/themes/conexao-br-irlanda/tests/test-commemorative-christmas-welcome.php` | Update CSS contract assertions | Preserve the regression gate |
| `tests/browser/verify-christmas-welcome-browser.py` | Probe `.ce-xmas-welcome__band` directly | Test the reported element |
| `docs/commemorative-events.md` | Correct shared welcome contract for Christmas | Keep authoritative architecture documentation accurate |
| `docs/themes/conexao-br-irlanda.md` | Correct Christmas welcome state/frequency contract | Keep theme internals accurate |
| `docs/plans/2026-12-15-christmas-welcome-dismissal.md` | Record scope and verification | Required task plan |
| `docs/reports/2026-12-15-christmas-welcome-dismissal.md` | Record outcome and evidence | Required completion report |

## 7. Files explicitly expected NOT to change

`wp-content/themes/conexao-br-irlanda/assets/js/presentations/christmas/christmas.js`,
the Christmas PHP templates, `assets/css/commemorative.css`, all plugins,
`plugins.json`, routes, content records and release/deploy files remain
untouched unless verification identifies an unexpected defect.

## 8. Content / data impact

- Records created / updated / deleted: none.
- Portable identifier strategy: not applicable; no data write.
- PT content changed? No.

## 9. Route / HTTP impact

- Routes added, removed or changed: none.
- Redirects, sitemap and acceptance route coverage: none.

## 10. Polylang / English impact

- No translated records, taxonomies, URLs or cache keys affected.
- PT remains immutable; the existing PT/EN welcome markup is preserved.
- Completeness gate: not applicable.

## 11. Security impact

No capabilities, nonces, sanitisation, SQL, REST surface or secrets change.

## 12. Performance impact

No assets, queries, storage or cache keys change. The visible duplicate is
removed by the existing package stylesheet, with no added JavaScript work.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **No** |
| Will a deploy, upload or activation happen? | **No** |
| Who performs it, and how? | Not applicable |
| What verifies production? | Not in scope; local tests and browser evidence only |

## 14. Test plan

- Run the Christmas in-process suite and Node welcome/micro-animation tests.
- Run `./scripts/run-tests.sh --scripts`, permanent gates and lint.
- Run the local Christmas browser harness against the already-running stack,
  including the dismissal/reload, no-JS, preview, PT/EN, reduced-motion and
  viewport checks.
- Pass requires zero failures and the actual compact band computed as hidden
  after dismissal and reload.

## 15. Acceptance matrix plan

Use the existing Christmas browser matrix. Add no route rows. The dismissal
and reload checks must assert the actual `.ce-xmas-welcome__band` is hidden;
the modal hero checks must remain independent.

## 16. Rollback plan

Revert the focused CSS/test/documentation changes to restore the pre-change
contract. No content or production state needs rollback.

## 17. Documentation plan

Update the two current owner documents named in §6; do not rewrite historical
Christmas reports. The skill remains the procedure owner.

## 18. Release implications

No component version bump or release is in scope. A future release artifact
must include the stylesheet change through the existing theme build.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| A CSS contract change accidentally affects the fallback or modal | Low | Keep state selectors scoped and run PHP, Node and browser checks |
| The browser test still measures the wrong element | Medium | Use the exact `.ce-xmas-welcome__band` selector and inspect computed visibility |
| Scope expands into refactoring or other packages | Low | Leave controller, templates, plugins and New Year untouched |

## 20. Verification gates

1. `./scripts/run-tests.sh --only conexao-br-irlanda`
2. `./scripts/run-tests.sh --scripts`
3. `python3 scripts/verify-permanent-gates.py`
4. `./scripts/lint.sh`
5. `python3 tests/browser/verify-christmas-welcome-browser.py --out docs/evidence/2026-12-15-browser-christmas-welcome`

## 21. Completion criteria

- The dismissed document state remains `dismissed` and the session key remains
  unchanged.
- The dialog is closed, fallback hidden and compact band hidden after close,
  reload and return to the homepage.
- No-JS/no-dialog fallback, preview, accessibility and ambient behaviour remain
  covered by existing tests.
- Tests report exact pass/fail results; evidence and completion report are
  stored under `docs/evidence/` and `docs/reports/`.
- No production write or deployment occurs.
