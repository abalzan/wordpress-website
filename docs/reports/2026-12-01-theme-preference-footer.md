# Report — Three-state theme preference, toggle moved to the footer

| | |
|---|---|
| **Stage / task name** | Follow the OS theme by default; move the theme toggle to the footer; add "Usar tema do sistema" |
| **Date** | 2026-12-01 |
| **Author / agent** | AI agent (Cline) |
| **Branch** | `feature/modern-editorial-redesign` |
| **Start SHA** | `f4396367cc022125d99d755589dab35157981484` |
| **Final SHA** | uncommitted working tree (this change is not committed) |
| **Working tree at finish** | dirty — this change is uncommitted, plus **four pre-existing, unrelated modifications** that are not mine: `assets/css/dark-mode.css`, `assets/css/main.css`, `template-parts/event-card.php`, `tests/test-event-date-badge.php` |
| **Skills followed** | `wp-repository` (scope/orientation), plus `wp-frontend-perf`, `wp-testing`, `wp-update-docs` by concern |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md` §0/§2.2/§2.3/§3.3/§9/§14, `docs/frontend.md`, `docs/themes/conexao-br-irlanda.md`, `docs/testing.md`, `docs/templates/plan.md`, `scripts/README.md` |

Plan: [`docs/plans/2026-12-01-theme-preference-footer.md`](../plans/2026-12-01-theme-preference-footer.md)
Evidence: [`docs/evidence/2026-12-01-theme-preference/`](../evidence/2026-12-01-theme-preference/)

## 1. Scope completed

1. **OS preference by default.** A new visitor follows the operating system with
   no interaction: OS light → light, OS dark → dark. The OS query is the same
   `prefers-color-scheme` in both halves — `matchMedia('(prefers-color-scheme:
   dark)')` for the resolved palette and a real
   `@media (prefers-color-scheme: dark)` block in CSS for the no-JS baseline and
   `color-scheme`.
2. **Three states** — `system` (default), `light`, `dark`. Manual choices beat
   the OS, persist across navigation and browser sessions, and `system` clears
   the override and resumes following the OS. Invalid stored values fall back to
   `system`.
3. **Footer relocation** — the single `.theme-toggle` (same moon/sun SVGs) moved
   from `.header-actions` to a new `.footer-theme` group inside `.footer-brand`,
   with a `Sistema` / `Claro` / `Escuro` state word and a
   `Usar tema do sistema` reset. Exactly one toggle in the DOM; none in the
   header.
4. **No flash** — the resolved theme is written by the documented inline snippet
   in `header.php` before `wp_head()` prints any stylesheet, so the correct theme
   is the first painted frame on every route.
5. **Design system untouched** — no token or colour changed; the only new CSS is
   the footer control, the `color-scheme` rules and the no-JS media-query
   baseline.

## 2. Scope NOT completed

Nothing from the request is outstanding. Deliberately **not** done: no palette
redesign, no new dependency, no cookie/option storage, no admin setting, no
second toggle, no change to the mobile drawer, language switcher, search or the
event-card work already in flight.

## 3. Files added / modified / deleted

**5 added, 12 modified, 0 deleted** (excluding the four pre-existing unrelated
modifications).

| Path | Change | Note |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/header.php` | modified | pre-paint snippet rewritten for three states + `data-theme-preference` + `color-scheme`; the header toggle block removed |
| `wp-content/themes/conexao-br-irlanda/footer.php` | modified | new `.footer-theme` group (state word, the only `.theme-toggle`, reset `data-theme-reset`) inside `.footer-brand` |
| `wp-content/themes/conexao-br-irlanda/assets/js/main.js` | modified | `initThemeToggle()` is now the three-state controller: allowlisted read, manual write, system reset, `matchMedia` change listener, cross-tab `storage` listener |
| `wp-content/themes/conexao-br-irlanda/assets/css/editorial.css` | modified | §3a `color-scheme` + `@media (prefers-color-scheme: dark)` no-JS baseline; §14a footer control; dead `.header-actions .theme-toggle` rules removed |
| `wp-content/themes/conexao-br-irlanda/assets/css/header-nav.css` | modified | three dead `.header-actions .theme-toggle` `order` rules removed |
| `wp-content/themes/conexao-br-irlanda/languages/conexao-br-irlanda.pot` | modified | regenerated with `scripts/i18n-make-pot.sh conexao-br-irlanda` (never hand-edited) |
| `wp-content/themes/conexao-br-irlanda/languages/en_US.po` | modified | EN strings: Theme / System / Light / Dark / Site theme / Use system theme; one pre-existing duplicate msgid removed so GNU `msgfmt` can compile |
| `wp-content/themes/conexao-br-irlanda/languages/en_US.mo` | modified | recompiled with `msgfmt --check` (453 messages) |
| `wp-content/themes/conexao-br-irlanda/tests/test-theme-preference.php` | **added** | 40-assertion read-only contract suite |
| `tests/browser/verify-theme-preference-browser.py` | **added** | 22-check opt-in Playwright acceptance (scenarios 1–10 + negative control) |
| `scripts/nav-regression-http-verify.py` | modified | asserts exactly one toggle, inside the footer, not in the header; footer reset present |
| `tests/browser/verify-frontend-performance-baseline.py` | modified | comment only (the interaction proxy now targets the footer control) |
| `docs/frontend.md` | modified | §Dark Mode rewritten for three states; JavaScript feature list updated |
| `docs/themes/conexao-br-irlanda.md` | modified | `footer.php` row + JS feature list |
| `docs/testing.md` | modified | new "three-state theme preference browser acceptance" entry |
| `docs/plans/2026-12-01-theme-preference-footer.md` | **added** | plan, with the direction change recorded |
| `docs/reports/2026-12-01-theme-preference-footer.md` | **added** | this report |
| `docs/evidence/2026-12-01-theme-preference/*` | **added** | browser log + 7 screenshots |

Not mine, untouched, still modified in the tree: `assets/css/dark-mode.css`
(+13 lines), `assets/css/main.css` (+20), `template-parts/event-card.php`,
`tests/test-event-date-badge.php`. Those diffs predate this task.

**Two consequences of touching the catalogues, stated explicitly:**
- Regenerating the theme `.pot` scans the *worktree*, so the pre-existing
  uncommitted `event-card.php` strings (`HOJE`, `AMANHÃ`) entered the catalogue
  with it. Hand-editing the `.pot` is forbidden, so this is the correct outcome;
  the strings belong to that in-flight change.
- `en_US.po` contained one duplicate `msgid` (the hero heading, defined twice),
  which made the catalogue **uncompilable** by GNU `msgfmt`. The later copy was
  removed (keeping the wording the shipped `.mo` already served); a comment
  records it. Semantic diff old → new `.mo`: all 453 pre-existing entries
  identical, the one dead entry (`Informação, apoio e comunidade para a sua
  jornada na <span>Irlanda</span>`, which no source defines) dropped, and the six
  new labels added.

## 4. Runtime impact

Visitors get a three-state theme control in the footer; the header no longer
carries a theme button. WordPress data, routes, template content, queries and
capabilities are unchanged: no `WP_Query`, no meta, no option, no transient, no
REST surface, no cookie. The only request-visible change is the rendered chrome,
verified over HTTP in §6.

## 5. How each requirement is met

| Requirement | Implementation |
|---|---|
| OS light → light, OS dark → dark, no interaction | `header.php` snippet resolves `system` from `matchMedia('(prefers-color-scheme: dark)')` before paint; `editorial.css` §3a carries the CSS media query too |
| React to OS changes while open | `main.js` subscribes to the query's `change` event and re-applies only when `readThemePreference() === 'system'` |
| Three states | `localStorage['conexao-theme']` = `light` \| `dark` \| absent (system); `<html data-theme>` = resolved, `<html data-theme-preference>` = choice |
| System is the default | absent/invalid storage resolves to `system` |
| Manual overrides the OS | manual values short-circuit `resolveTheme()`; the OS listener is a no-op while a manual value exists |
| Persists across navigation/sessions | the pre-paint snippet re-reads storage on every request |
| Return to System | `Usar tema do sistema` → `localStorage.removeItem('conexao-theme')` → re-resolve immediately |
| Invalid stored value | allowlist in both the snippet and `main.js`; proved by the negative control (`conexao-theme=purple` → system) |
| Toggle in the footer, one in the DOM | `footer.php` `.footer-theme`; header block deleted; asserted by the PHP suite, the nav verifier and the browser verifier |
| Compact interface | one state word + one 40px icon button + one text button; one row at 1440/768/375 |
| Design system preserved | no token/colour edits; footer-local `rgba(255,255,255,…)` for the always-dark footer; existing `--ed-orange` focus ring; reduced-motion block untouched |
| No flash | synchronous `<head>` snippet before `wp_head()`; `color-scheme` set inline; verified at the first `readystatechange` |

## 6. Verification (real commands, real numbers)

All commands ran on this machine against the running local stack
(`docker compose ps`: `wordpress` up, `db` healthy) on 2026-12-01.

### 6.1 Targeted in-process suite (and the pre-existing baseline)

`./scripts/run-tests.sh --only conexao-br-irlanda`

| Run | Suites | Assertions |
|---|---|---|
| **After** (this change) | 72 total, **69 passed**, 3 failed | 4185 passed, 46 failed |
| **Baseline** (my source changes stashed, same command) | 72 total, **68 passed**, 4 failed | 4150 passed, 81 failed |

- The three failing suites are the **same three** in both runs and are unrelated
  to this change: `test-stage41-rest-language.php` (185 passed / **37 failed**
  both before and after — identical), `test-stage7-hero-sponsors.php`,
  `test-stage32-bilingual.php`. They fail on event/REST/sponsor fixtures in the
  isolated test database, not on theme chrome. **Pre-existing; not mine.**
- The baseline numbers include the new suite failing on the *old* source
  (`5 passed, 35 failed`) — proof the suite is a real gate, not a tautology.
- After the change: `[PASS] theme/conexao-br-irlanda/test-theme-preference.php
  (0.93s) — 40 passed, 0 failed`.
- Delta: **+35 passing assertions, −35 failing assertions, +1 passing suite**,
  entirely accounted for by the new suite (40 assertions: 35 red on the old tree,
  40 green on the new one).

### 6.2 Static script-contract gates

`./scripts/run-tests.sh --scripts` → **21 suites, 21 passed, 0 failed**
(`ALL TESTS PASSED`), including `tests/scripts/verify-i18n-freshness.py`
(3 passed) after regenerating the theme `.pot`.

### 6.3 Lint

`./scripts/lint.sh` → `lint: OK (syntax clean, no new PHPCS violations, PHPStan clean)`.
PHPCS: 2786 errors / 2397 warnings in 251 files against a 2871 / 2488 baseline
(**no new violations**; 20 sniffs paid down). PHPStan level 5: 252 files, 0 errors.

### 6.4 Registry drift

`php scripts/generate-registry-docs.php --check` → `registry OK: 11 plugins
validated, 20 generated regions current (zero writes).`

### 6.5 Local HTTP regression (nav + header actions)

`python3 scripts/nav-regression-http-verify.py` → **67 passed, 2 failed**.

- New assertions, both languages (`/`, `/en/`): `exactly one theme toggle`,
  `theme toggle inside the footer`, `no theme toggle in the header`,
  `footer system reset` — **all PASS**.
- The 2 failures are the **pre-existing** `mobile search` assertion
  (`"mobile-search-field" in html`), which no template has emitted since the
  search moved into the drawer: the page fetched *before* this change
  (`/tmp/home.html`) contains 0 occurrences. Not caused by this change, and not
  "fixed" here (that would be an unrelated change to someone else's gate).


### 6.6 Browser acceptance (Chromium via Playwright, local only)

`python3 tests/browser/verify-theme-preference-browser.py --base-url http://localhost:8080`
→ **22 passed, 0 failed** — the task's ten scenarios plus the structural and
no-flash checks:

| # | Scenario | Result |
|---|---|---|
| 1 | new visitor, OS light → light, `preference=system`, nothing stored | PASS |
| 1b/1c | indicator "Sistema", reset pressed; exactly one toggle, none in the header | PASS |
| 2 | new visitor, OS dark → dark, `preference=system`, nothing stored | PASS |
| 2b | dark really paints: body `rgb(11, 26, 21)` vs light `rgb(247, 248, 245)` | PASS |
| 3 | manual light → dark stores `dark`, shows "Escuro", `aria-pressed=true` | PASS |
| 4 | manual dark → light stores `light`, shows "Claro" | PASS |
| 5 | `Usar tema do sistema` clears the key and follows the OS again | PASS |
| 6 | live OS change ignored with a manual choice; applied in system mode, both directions | PASS |
| 6f | `data-theme` already correct at the **first `readystatechange`** (no flash) | PASS |
| 7 | manual preference survives a reload | PASS |
| 8 | manual preference survives navigation (`/` → `/blog/`) | PASS |
| 9 | footer control at **1440 / 768 / 375**: in view, 40×40 target, `solid 3px` focus ring, both themes reachable | PASS |
| 10 | both themes paint on `/eventos/` | PASS |
| — | negative control: `conexao-theme=purple` → `system` (never an unstyled page) | PASS |

Evidence: [`browser-validation.log`](../evidence/2026-12-01-theme-preference/browser-validation.log)
and seven screenshots (home light/dark, footer at three widths, `/eventos/`
light/dark) in the same directory.

### 6.7 Multilingual

`GET /en/` returns 200 and renders `Site theme` / `Use system theme` from the
recompiled `en_US.mo`; the PT page keeps the Portuguese labels. `en_US.mo`
compile: `453 translated messages`, `msgfmt --check` clean.

## 7. Limitations and things a reviewer should know

- **No real OS setting was toggled.** The browser layer emulates
  `prefers-color-scheme` through Chromium (context + `emulate_media`), which does
  fire `matchMedia` `change` events. macOS/Windows/Firefox were **not** driven
  by hand.
- **The no-JS CSS baseline is a fallback, not full parity.** With JavaScript
  disabled the OS preference still applies the editorial dark tokens and the
  header logo swap, but components whose dark treatment lives in
  `dark-mode.css` component rules keep their light details. Duplicating 2,600
  lines of dark CSS inside a media query would have created exactly the "second,
  competing theme system" the task forbids, so that was rejected deliberately.
- **`prefers-color-scheme` support** is assumed; where it is unavailable the
  visitor gets light and can still pick Dark manually.
- **Two pre-existing red gates remain red**: `mobile search` in
  `scripts/nav-regression-http-verify.py`, and the three unrelated suites in
  §6.1. Neither was touched, and no assertion was weakened.
- **Not committed.** The change is a working-tree diff on
  `feature/modern-editorial-redesign` (the task did not ask for a commit); the
  four unrelated files already in the tree were never staged or reverted. A
  temporary `git stash` was used **only** to capture the pre-change baseline in
  §6.1 and was popped immediately.
- Local green is not production green: no deploy, upload, activation or content
  write happened, and none is in scope.

_Last verified: 2026-12-01 by the three-state theme preference change (every
number above comes from the command named in its subsection)._

