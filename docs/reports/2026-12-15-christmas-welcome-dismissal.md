# Report — Hide the Christmas welcome band after dismissal

| | |
|---|---|
| **Stage / task name** | Fix the Christmas welcome banner remaining after the welcome popup closes |
| **Date** | 2026-12-15 |
| **Author / agent** | Codex |
| **Branch** | `comemorative-events` |
| **Starting SHA** | `cdf81c3` |
| **Production action** | None |
| **Status** | **Implemented; local focused checks pass; aggregate verification has documented pre-existing/environment limitations** |

## Outcome

The duplicate Christmas promotion is fixed. The controller was already setting
`<html data-ce-welcome-state="dismissed">` and persisting the existing
`ce_christmas_welcome_dismissed_v1` tab-session flag correctly. The actual cause
was the Christmas stylesheet deliberately overriding the band’s default
`display: none` with `display: flex` in the `dismissed` state.

The dismissed state now keeps the dialog closed, the fallback hidden and the
compact `.ce-xmas-welcome__band` hidden. No new storage key, JavaScript
dismissal path, event, placement, route or plugin was introduced.

## Files changed

- `wp-content/themes/conexao-br-irlanda/assets/css/presentations/christmas.css`
  — removed the dismissed-state band presentation and made the hidden contract
  explicit.
- `wp-content/themes/conexao-br-irlanda/template-parts/commemorative/christmas/hero.php`
  — corrected comments only; rendered markup and localized copy are unchanged.
- `wp-content/themes/conexao-br-irlanda/tests/test-commemorative-christmas-welcome.php`
  — changed the focused contract from “band visible after dismissal” to “band
  hidden after dismissal”.
- `tests/browser/verify-christmas-welcome-browser.py` — fixed the probe that was
  checking `.ce-christmas-hero` instead of `.ce-xmas-welcome__band`, and added a
  post-dismissal screenshot.
- `docs/commemorative-events.md` and `docs/themes/conexao-br-irlanda.md` —
  aligned current documentation with the requested Christmas behaviour.
- `docs/plans/2026-12-15-christmas-welcome-dismissal.md` — task plan.

The Christmas controller, PHP presentation markup, shared commemorative CSS,
event/package registry, landing page, artwork, ambient effects and production
configuration were not changed.

## Evidence and screenshots

- Before-close modal: [public-homepage-before-dismissal-390x844.png](/home/andrei/IdeaProjects/wordpress-website/docs/evidence/2026-12-15-browser-christmas-welcome/public-homepage-before-dismissal-390x844.png)
- After-close homepage: [public-homepage-after-dismissal-390x844.png](/home/andrei/IdeaProjects/wordpress-website/docs/evidence/2026-12-15-browser-christmas-welcome/public-homepage-after-dismissal-390x844.png)
- Machine report: [browser-verification.json](/home/andrei/IdeaProjects/wordpress-website/docs/evidence/2026-12-15-browser-christmas-welcome/browser-verification.json)
- Baseline evidence: [browser-verification.json](/home/andrei/IdeaProjects/wordpress-website/docs/evidence/2026-12-15-before-christmas-welcome/browser-verification.json)

The after-close browser report records `state: dismissed`, closed dialog,
hidden fallback and `bandVisible: false` after dismissal and reload. The same
check passed across the 320/375/390 phone, tablet, laptop, desktop, wide and
landscape profiles, in the PT/EN preview paths, light/dark themes, reduced
motion, denied storage and no-JavaScript fallback scenarios.

## Verification

- Christmas PHP presentation suite: **157 passed, 0 failed**.
- Christmas Node welcome + micro-animation tests: **33 passed, 0 failed**.
- Script-contract layer: **22 suites passed, 0 failed**.
- Registry drift: **PASS** — 11 plugins validated, 20 generated regions current.
- Browser focused checks: the dismissal/reload/preview/fallback/viewport checks
  pass; overall harness status is **PASS WITH LIMITATION** because its phase-A
  inactive-site assertions fail in the current local fixture while Christmas is
  active on 2026-12-15 (6 fixture failures: PT/EN welcome and asset absence).
- Permanent invariant gates: **BLOCKED** — `CONEXAO_TEST_DB_NAME` is unset, so
  the isolated Stage L database prerequisite was unavailable; no gate was
  claimed as passed.
- Full theme command: **66 suites passed, 14 failed** (5,267 passed / 175
  failed assertions). The failures are unrelated translation, fixture, cache
  and data-state suites; the Christmas welcome suite passed in the same run.
- Lint: PHP syntax and PHPStan passed; the repository PHPCS baseline gate
  reported existing aggregate baseline growth in unrelated files/sniffs, so
  lint is **NOT FULLY GREEN**. Direct PHPCS on both changed Christmas PHP files
  reported no violations; the i18n freshness check passed 3/3.

## Accessibility and behaviour review

The native `showModal()` dialog, close button, Escape handling, focus restore,
scroll locking/restoration, no-JavaScript fallback, reduced-motion handling,
PT/EN copy, light/dark styles, ambient star and preview persistence rules are
unchanged and covered by the focused tests. Closing a public popup still writes
only the existing tab-session key; preview closing still leaves that key
untouched.

## Release and production status

No production write, deployment, activation, content mutation or publication
occurred. This change remains on the existing working branch only.
