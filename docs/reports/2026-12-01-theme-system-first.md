# Report — System-first theme behaviour with persistent manual overrides

| | |
|---|---|
| **Stage / task name** | OS preference by default; store only explicit Light/Dark; migrate a legacy stored `system`; no listener accumulation |
| **Date** | 2026-12-01 |
| **Author / agent** | AI agent (Cline) |
| **Branch** | `feature/modern-editorial-redesign` |
| **Start SHA** | `501ffd40692c98079da353dd853c14c5cae76f6d` |
| **Final SHA** | uncommitted working tree (the task did not ask for a commit) |
| **Working tree at finish** | modified: `header.php`, `assets/js/main.js`, `tests/test-theme-preference.php`, `tests/browser/verify-theme-preference-browser.py`, `languages/conexao-br-irlanda.pot` (regenerated, never hand-edited), `docs/frontend.md`, `docs/testing.md`; added: `docs/plans/2026-12-01-theme-system-first.md`, this report, `docs/evidence/2026-12-01-theme-system-first/` |
| **Skills followed** | `wp-repository` (scope/orientation), plus `wp-frontend-perf`, `wp-testing`, `wp-update-docs` by concern |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md` §0/§2.2/§2.3/§3.3/§9/§14, `docs/frontend.md` § Dark Mode, `docs/themes/conexao-br-irlanda.md`, `docs/testing.md`, `docs/templates/plan.md` |

Plan: [`docs/plans/2026-12-01-theme-system-first.md`](../plans/2026-12-01-theme-system-first.md)
Evidence: [`docs/evidence/2026-12-01-theme-system-first/`](../evidence/2026-12-01-theme-system-first/)

## 1. Scope completed

The three-state footer control already shipped in `b4e5ad2`. This change closes
the two places where the implementation did not yet match a strict
"system-first" contract:

1. **`system` is not a stored value.** `localStorage['conexao-theme']` holds only
   `light` or `dark`; the system state is the absence of the key. Nothing writes
   `'system'`.
2. **Legacy migration.** A stored non-manual value — an explicit `'system'` from
   an older build, or an invalid/outdated string — is removed (that one key
   only) so the visitor resumes following the OS. A valid manual choice is
   returned untouched and is never overwritten during initialisation, and no
   unrelated `localStorage` entry is read or cleared.
3. **Listener lifetime.** The theme `MediaQueryList` is cached once per page,
   both document-level handlers are kept by reference, and `initThemeToggle()`
   is guarded against re-entry, so a repeated initialisation cannot stack a
   second OS/`storage` listener.
4. The whole behaviour matrix was re-verified in a real browser, including the
   no-flash guarantee at the first `readystatechange`.

## 2. Scope NOT completed

Nothing from the request is outstanding. Deliberately **not** done: no palette or
token change, no new dependency, no cookie/server-side preference, no second
theme control, no relocation of the footer control, no change to `footer.php`
(the markup, icons, labels and ARIA were already correct), no unrelated
`main.js` refactor, no content or Polylang change, no production action.

## 3. Files added / modified / deleted

**3 added, 7 modified, 0 deleted.**

| Path | Change | Note |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/header.php` | modified | pre-paint snippet migrates a stored non-manual value (`else if (stored !== null)` → `removeItem`); its comment states the storage representation |
| `wp-content/themes/conexao-br-irlanda/assets/js/main.js` | modified | `themeRuntime` (cached media query + kept listener refs + re-entry guard); `readThemePreference()` returns a manual choice untouched and migrates anything else |
| `wp-content/themes/conexao-br-irlanda/tests/test-theme-preference.php` | modified | new section H: migration, no `setItem` in the snippet, no `localStorage.clear`, cached query, re-entry guard, one OS registration, removals target the theme key only |
| `tests/browser/verify-theme-preference-browser.py` | modified | scenarios 11 (legacy `system` → follows the OS, key removed, both OS schemes) and 12 (manual `dark` wins over OS light, not overwritten); the negative control also asserts the invalid value is migrated |
| `wp-content/themes/conexao-br-irlanda/languages/conexao-br-irlanda.pot` | modified | regenerated with `scripts/i18n-make-pot.sh conexao-br-irlanda` (freshness gate). Diff is `POT-Creation-Date` plus `header.php` line references shifted by the 10 added snippet lines — **no `msgid` changed**, so no `.po`/`.mo` rebuild was needed |
| `docs/frontend.md` | modified | §Dark Mode: storage representation, priority order, migration rule, one-listener guarantee |
| `docs/testing.md` | modified | browser acceptance inventory: migration scenarios + tightened negative control |
| `docs/plans/2026-12-01-theme-system-first.md` | **added** | plan |
| `docs/reports/2026-12-01-theme-system-first.md` | **added** | this report |
| `docs/evidence/2026-12-01-theme-system-first/*` | **added** | 7 screenshots + `11-browser-validation.txt` |

Untouched on purpose: `footer.php`; `assets/css/**` (`dark-mode.css`,
`editorial.css`, `header-nav.css`, `main.css`, `design-system.css`);
`wp-content/plugins/**`; `plugins.json`; `scripts/**`; `tests/acceptance/**`.

## 4. Runtime impact

A returning visitor with a manual preference sees exactly the same theme as
before; a returning visitor with no preference (or with a legacy `'system'` /
invalid value) now follows the operating system on the first painted frame and
has that stale key cleaned up. WordPress data, routes, template content, queries
and capabilities are unchanged: no `WP_Query`, no meta, no option, no transient,
no REST surface, no cookie, no server-side preference. The rendered footer markup
is unchanged from the previous commit (one `.theme-toggle`, one
`.footer-theme-reset`, three state spans).

## 5. How each requirement is met

| Requirement | Implementation |
|---|---|
| System is the default for everyone | `header.php` snippet: no allowlisted stored value → `preference = 'system'` → the resolved theme comes from `matchMedia('(prefers-color-scheme: dark)')`; nothing is written to storage |
| Never assume light when there is no preference | the snippet computes `theme` from the media query, and `resolveTheme()` in `main.js` does the same at runtime |
| Remember only explicit manual choices | the toggle writes `'light'`/`'dark'`; `'system'` is never written (`setItem` appears once, with the flipped manual value) |
| `system` = absence of the key | both readers treat any non-manual stored value as "no override" and remove it |
| Invalid value is ignored | the allowlist runs first; an invalid value degrades to `system` and is migrated away |
| `Usar tema do sistema` | the reset removes the key, re-resolves from the current OS preference immediately (`commit('system')`), and the OS listener stays armed |
| No reload needed | manual light, manual dark and system all apply `data-theme` / `data-theme-preference` / `color-scheme` on `<html>` synchronously in the click handler |
| OS changes | `matchMedia('(prefers-color-scheme: dark)')` `change` listener; re-applies only while `readThemePreference() === 'system'` |
| Listeners do not accumulate | cached `MediaQueryList` (`themeRuntime.query`), handler references kept (`onSystemChange`, `onStorage`), and `if (themeRuntime.initialised) return;` guards re-entry |
| One footer control, header clean | the single `.theme-toggle`, state word and reset are in `.footer-brand`; `header.php` renders none, and `main.js` only binds a click handler — nothing relocates the node |
| Accessible at every breakpoint | unchanged 40×40 toggle target, 44px reset, `aria-pressed` on both controls, `role="group"` + label, `aria-live` state word; verified at 1440/768/375 (§6.6) |
| No incorrect-theme flash | the synchronous `<head>` snippet runs before `wp_head()` prints any stylesheet; verified at the first `readystatechange` |
| Existing preferences preserved / migrated | a valid `light`/`dark` choice is returned verbatim and never overwritten; an explicit `system`/invalid value is removed, never converted into a manual one; no other key is touched |

## 6. Verification (real commands, real numbers)

All commands ran on this machine against the running local stack
(`docker compose ps`: `wordpress` up on :8080, `db` healthy) on 2026-12-01.

### 6.1 Targeted in-process suite, with a stashed baseline

`./scripts/run-tests.sh --only conexao-br-irlanda`

| Run | Suites | Assertions |
|---|---|---|
| **After** (this change) | 73 total, **71 passed**, 2 failed | **4597 passed**, 46 failed |
| **Baseline** (the same command with this change stashed) | 73 total, **71 passed**, 2 failed | 4586 passed, 46 failed |

- Delta: **+11 passing assertions, +0 failing** — exactly the 11 assertions added
  to section H. `test-theme-preference.php` now reports
  `[PASS] … test-theme-preference.php (0.56s) — 51 passed, 0 failed`; it reported
  40 assertions at the start of this task.
- The two failing suites are the **same two, with identical counts, in both
  runs**: `test-stage41-rest-language.php` (185 passed / **37 failed**) and
  `test-stage32-bilingual.php` (41 passed / **9 failed**). They fail on
  event/REST/bilingual fixtures in the isolated test database, not on theme
  chrome. **Pre-existing; not mine, not weakened, not "fixed" here.**
- The new assertions are real gates, not tautologies: the baseline source does
  not contain the strings they require — `git show HEAD:…/header.php | grep -c
  'stored !== null'` → `0`, `git show HEAD:…/assets/js/main.js | grep -c
  'themeRuntime'` → `0`.

### 6.2 Static script-contract gates

`./scripts/run-tests.sh --scripts` → **21 suites, 21 passed, 0 failed**
(`ALL TESTS PASSED`), including `tests/scripts/verify-i18n-freshness.py`
(3 passed). The first attempt failed that one check (the `.pot` was older than
the edited `header.php`); `./scripts/i18n-make-pot.sh conexao-br-irlanda`
regenerated it, and the `.pot` diff is limited to `POT-Creation-Date` plus
`header.php` line references — **no `msgid` changed**, so no `.po`/`.mo` rebuild
was needed.

### 6.3 Lint

`./scripts/lint.sh` → `lint: OK (syntax clean, no new PHPCS violations, PHPStan
clean)`. PHPCS: 2786 errors / 2406 warnings in 263 files against a 2871 / 2488
baseline (**no new violations**; 20 sniffs paid down). PHPStan level 5: 264
files, 0 errors.

### 6.4 Registry drift

`php scripts/generate-registry-docs.php --check` → `registry OK: 11 plugins
validated, 20 generated regions current (zero writes).` (expected — the registry
is untouched).

### 6.5 Rendered markup over HTTP

`GET http://localhost:8080/` → **200**; the served HTML contains exactly
`1 × class="theme-toggle"`, `1 × data-theme-reset`, `1 × class="footer-theme"`
and `3 × class="footer-theme-state-value"`, and the pre-paint snippet ships the
migration branch. The header markup contains no theme control.

### 6.6 Browser acceptance (Chromium via Playwright, local only)

`python3 tests/browser/verify-theme-preference-browser.py --base-url
http://localhost:8080 --screenshots docs/evidence/2026-12-01-theme-system-first`
→ **26 passed, 0 failed** (the previous version of this verifier reported 22).

| # | Scenario | Result |
|---|---|---|
| 1 | new visitor, OS light → light, `preference=system`, nothing stored | PASS |
| 1b/1c | indicator "Sistema", reset pressed; exactly one toggle, none in the header | PASS |
| 2 | new visitor, OS dark → dark, `preference=system`, nothing stored | PASS |
| 2b | the dark theme really paints: body `rgb(11, 26, 21)` vs light `rgb(247, 248, 245)` | PASS |
| 3 | manual light → dark stores `dark`, shows "Escuro", `aria-pressed=true` | PASS |
| 4 / 4b | manual dark → light stores `light`, shows "Claro" | PASS |
| 5 | `Usar tema do sistema` clears the key and follows the OS again **without a reload** | PASS |
| 6a/6b/6c | an OS change is ignored with a manual choice; applied live in system mode, both directions | PASS |
| 6f | `data-theme` already correct at the **first `readystatechange`** (no flash) | PASS |
| 7 | manual preference survives a reload | PASS |
| 8 / 8b | manual preference survives navigation (`/` → `/blog/`); still one toggle, none in the header | PASS |
| 9 | footer control at **1440 / 768 / 375**: in view, 40×40 toggle, `solid 3px` focus ring, both themes reachable | PASS |
| 10 / 10b | `/eventos/` renders both themes with one toggle and none in the header | PASS |
| 11 | legacy stored `'system'` + OS dark **and** OS light → follows the OS, key removed, "Sistema" | PASS |
| 12 | stored manual `'dark'` + OS light → stays dark, `stored=dark`, "Escuro" (not overwritten) | PASS |
| — | negative control: `conexao-theme=purple` → `system`, and the invalid value is migrated away | PASS |

Evidence: [`11-browser-validation.txt`](../evidence/2026-12-01-theme-system-first/11-browser-validation.txt)
and seven screenshots (home light/dark, footer at three widths, `/eventos/`
light/dark) in the same directory.

### 6.7 Multilingual

No translatable string was added or changed, so `/en/` still renders
`Site theme` / `Use system theme` from the existing `en_US.mo` and the PT page
keeps the Portuguese labels. The theme `.pot` was regenerated only to satisfy the
freshness gate (date + line references).

## 7. Limitations and things a reviewer should know

- **No real OS setting was toggled.** The browser layer emulates
  `prefers-color-scheme` through Chromium (context `color_scheme` +
  `emulate_media`), which does fire `matchMedia` `change` events. macOS / Windows
  / Firefox were **not** driven by hand.
- **The legacy `'system'` migration cannot be produced by the current code** —
  nothing in this tree writes that value. It is exercised only by pre-seeding the
  key (browser scenarios 11, both OS schemes) and by the static assertions in
  section H of the PHP suite. The case is defensive: it makes an older build's
  stored value harmless.
- **The no-JS CSS baseline is unchanged** and remains a fallback, not full
  parity (`@media (prefers-color-scheme: dark)` scoped to `:root:not([data-theme])`
  covers the editorial tokens and the header logo swap). Duplicating the ~2,600
  lines of `dark-mode.css` inside a media query would be the "second theme
  system" the task forbids, so that was rejected deliberately.
- **Two pre-existing red gates remain red**: `test-stage41-rest-language.php` and
  `test-stage32-bilingual.php`, with identical counts before and after this
  change (§6.1). Nothing was weakened to make them pass.
- **Harness note (not a product defect):** two `run-tests.sh` invocations started
  concurrently fight over the single isolated test database (one run produced 69
  `WordPress bootstrap failed` blocks). That run was discarded and every number
  above comes from a clean, sequential run.
- **`prefers-color-scheme` support is assumed**; where it is unavailable the
  visitor gets light and can still pick Dark manually.
- **Not committed.** The change is a working-tree diff on
  `feature/modern-editorial-redesign` (the task did not ask for a commit). A
  temporary `git stash` was used **only** to capture the baseline in §6.1 and was
  popped immediately; the working tree was restored to this change only.
- Local green is not production green: no deploy, upload, activation or content
  write happened, and none is in scope.

_Last verified: 2026-12-01 by the system-first theme refinement (every number
above comes from the command named in its subsection)._

