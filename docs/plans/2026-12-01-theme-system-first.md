# Plan — System-first theme behaviour with persistent manual overrides

| | |
|---|---|
| **Task title** | Make the OS preference the default for everyone; store only explicit Light/Dark; migrate a legacy stored `system` to "no preference" |
| **Date** | 2026-12-01 |
| **Author / agent** | AI agent (Cline) |
| **Branch** | `feature/modern-editorial-redesign` |
| **Repository baseline (starting SHA)** | `501ffd40692c98079da353dd853c14c5cae76f6d` |
| **Applicable skill(s)** | `wp-repository` (orientation, scope), plus `wp-frontend-perf`, `wp-testing`, `wp-update-docs` by concern |
| **Plan status** | approved (the user task statement is the authorisation; no content write, no production action) |

## 1. Scope

Complete the system-first contract of the footer theme control, built on the
three-state engine that already shipped in `b4e5ad2`:

1. **`system` is never stored.** The `conexao-theme` `localStorage` key holds only
   `light` / `dark`; the system state is the *absence* of the key.
2. **Migration.** A stored non-manual value — an explicit `system` written by an
   older build, or an invalid/outdated string — is migrated by removing *that
   one key* so the visitor resumes following the OS. A valid manual choice is
   never overwritten, no preference is written during initialisation, and no
   unrelated `localStorage` entry is touched.
3. **Listener hygiene.** One cached `MediaQueryList` for the theme query, both
   document-level handlers kept by reference, and a re-entry guard on
   `initThemeToggle()` so navigation or a repeated initialisation cannot stack a
   duplicate OS/`storage` listener.
4. Verify the whole matrix again (new visitor light/dark, manual override in
   both directions, return to System, live OS changes, persistence, reliability
   of the first painted frame) rather than assuming the earlier run still holds.

## 2. Explicit non-goals

- **No new theme engine, storage key, cookie, option, REST endpoint or plugin.**
  Browser state only; nothing is stored server-side.
- **No palette, token or component redesign.** `design-system.css`,
  `dark-mode.css`, `editorial.css` colour rules stay exactly as they are; the
  footer control markup is unchanged.
- **No relocation of the toggle.** It stays the single footer instance; the
  header renders none and no script moves it.
- **No unrelated `main.js` refactor.** Only the theme initialiser block changes.
- **No content write** (PT or EN), no Polylang change, no translation rollout.
- **No production action** of any kind.

## 3. Relevant authoritative documents

| Fact | Owner read before starting |
|---|---|
| Scope, safety rules, boundaries | `AGENTS.md` |
| Change safety, JS/CSS/accessibility rules, definition of done | `docs/engineering-standard.md` §0, §2.2, §2.3, §3.3, §14 |
| Dark-mode contract and frontend behaviour | `docs/frontend.md` § Dark Mode |
| Theme internals and template inventory | `docs/themes/conexao-br-irlanda.md` |
| Test layers and the browser acceptance inventory | `docs/testing.md` |

A procedure does not live here: the orientation/scope loop is the
`wp-repository` skill, and the CSS/asset rules are `wp-frontend-perf`.

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-repository` → `wp-frontend-perf` / `wp-testing` / `wp-update-docs` |
| **Its preconditions** | `git status --short` clean at baseline (working tree clean on `501ffd4`); local stack up (`docker compose ps`: `wordpress` and `db` healthy) |
| **Its guardrails that bind this task** | No behaviour change hidden in a refactor; one source of truth; no second theme system; no new inline script beyond the documented theme snippet; tests strengthened, never weakened |
| **Its verification commands** | `./scripts/run-tests.sh --only conexao-br-irlanda`, `./scripts/run-tests.sh --scripts`, `./scripts/lint.sh`, `php scripts/generate-registry-docs.php --check`, `python3 tests/browser/verify-theme-preference-browser.py` |
| **Its evidence location** | `docs/evidence/2026-12-01-theme-system-first/` |

## 4. Current-state findings

The three-state footer control is already implemented (`b4e5ad2`) and its
behaviour is mostly correct. What the task adds is the *storage representation*
and the *listener lifetime* guarantees:

- `header.php` (theme snippet) — resolves `light`/`dark` from storage, otherwise
  `system` from `matchMedia('(prefers-color-scheme: dark)')`, then writes
  `data-theme`, `data-theme-preference` and `color-scheme`. It allowlisted the
  stored value but did **not** remove a legacy stored `system` or an invalid
  value.
- `footer.php` — the single `.theme-toggle` (moon/sun SVGs), the
  `Sistema` / `Claro` / `Escuro` indicator and the `Usar tema do sistema` reset
  live in `.footer-brand`. `header.php` renders no toggle.
- `assets/js/main.js` — `readThemePreference()` allowlisted the value but left a
  non-manual one in storage; `themePreferenceQuery()` created a new
  `MediaQueryList` on every call; the OS and `storage` listeners were registered
  anonymously and `initThemeToggle()` had no re-entry guard.
- `assets/css/editorial.css` §14a — footer control styling; the state word is
  switched by CSS from `data-theme-preference`, so it is correct on the first
  painted frame.
- No code writes `'system'` into storage (`grep -rn "setItem" assets/js` shows
  only the manual flip), so the migration is a compatibility path for an older
  value, not a live write.
- Verified live: `http://localhost:8080/` renders exactly one `.theme-toggle`,
  inside `#colophon`, and no header instance.

## 5. Proposed approach

**Chosen: keep one engine and make "system" unrepresentable in storage.**

*Read.* A single rule, applied identically in the pre-paint snippet and in
`readThemePreference()`: a stored value that is `light` or `dark` is a manual
choice and is honoured verbatim; a stored value that is anything else (including
an explicit `system`) is not an override, so the key is removed and the state
becomes `system`. Only `conexao-theme` is ever removed — never
`localStorage.clear()`.

*First paint.* The priority the task requires is exactly what the snippet
already does; the migration is folded into the same synchronous block, so the
first painted frame is right for a new visitor, a manual visitor and a legacy
visitor alike.

*Listeners.* Cache the `MediaQueryList` on a `themeRuntime` record, store the two
handler references there, and guard `initThemeToggle()` with
`themeRuntime.initialised`. Re-entering the initialiser is then a no-op instead
of a second registration. The OS handler still re-applies only while
`readThemePreference() === 'system'`, so a manual choice always wins and the
reset re-arms it.

**Options rejected.**

- *Store an explicit `'system'` value* — the task forbids it; it also makes
  "system" a third stored state to validate forever.
- *Write `'system'` on reset instead of removing the key* — same reason, plus it
  overwrites the very key the reset exists to clear.
- *Clear all `localStorage` on migration* — destroys unrelated data.
- *Re-register listeners per initialisation* — accumulates duplicates and breaks
  the live-OS-change behaviour in ways that only show up after navigation.
- *Move the resolution into `main.js`* — reintroduces the flash the snippet
  exists to prevent.

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/header.php` | legacy-value migration in the pre-paint snippet + comment | `system` must not survive as a stored override |
| `wp-content/themes/conexao-br-irlanda/assets/js/main.js` | sanitising read, cached media query, kept listener references, re-entry guard | same rule at runtime + no listener accumulation |
| `wp-content/themes/conexao-br-irlanda/tests/test-theme-preference.php` | new section H | executable contract |
| `tests/browser/verify-theme-preference-browser.py` | scenarios 11/12 + negative-control migration assertion | proves the matrix in a real browser |
| `docs/frontend.md` | Dark Mode: storage representation, priority, migration, listener lifetime | owner of frontend behaviour |
| `docs/testing.md` | browser acceptance: migration scenarios | owner of the browser-layer inventory |
| `docs/plans/…`, `docs/reports/…` | this plan, then the report | required |

## 7. Files explicitly expected NOT to change

- `assets/css/dark-mode.css`, `main.css`, `design-system.css`, `editorial.css`,
  `header-nav.css` — no colour, token or layout change; the CSS half of the
  contract is already correct and pinned by sections E/F of the suite.
- `footer.php` — the control, its icons, labels and ARIA are already right.
- `wp-content/plugins/**`, `plugins.json`, `scripts/**`, `tests/acceptance/**` —
  no plugin, route or content change.
- `docs/routing.md`, `docs/content-model.md` — no route or content-model change.


## 8. Content / data impact

- Records created / updated / deleted: **none**.
- Portable identifier strategy: **not applicable** — browser-only preference.
- Does this write content? **No.** §5.2 does not apply.
- PT content changed? **No.**

## 9. Route / HTTP impact

- Routes added, removed or changed: **none**.
- Redirects: **none**. Sitemap: **unchanged**.
- HTTP matrix rows: none added; the rendered markup is unchanged, so the
  existing nav-regression header-actions rows keep describing it correctly.

## 10. Polylang / English impact

- Translated post types / taxonomies affected: **none**.
- PT immutable? **Yes.**
- B1/B2: not applicable. Canonical / hreflang / language switcher: untouched.
- No new translatable string is introduced, so the theme catalogues are
  unchanged.
- Language-scoped cache keys: unaffected.

## 11. Security impact

- Capabilities checked: none needed (presentational, no write).
- Nonces: none. SQL / REST: none.
- Sanitisation: the stored value is allowlisted in both readers; a tampered
  value degrades to `system`. Only `conexao-theme` is removed, inside
  `try`/`catch`.
- Secrets: none.

## 12. Performance impact

- Queries: **none added**. Caching: none (no transient).
- Assets: no new file, no new request; `conexao_asset_version()` re-versions
  `main.js` by `filemtime`. The head snippet grows by a few hundred bytes and
  stays synchronous by design (it must run before paint).
- One fewer `MediaQueryList` allocation per theme read (cached instead of created
  per call).

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **no** |
| Will a deploy, upload or activation happen? | **no** |
| Who performs it, and how (production has no SSH/WP-CLI)? | nobody in this task |
| What is the verification of the production result? | not applicable |

## 14. Test plan

- In-process suite: extend `tests/test-theme-preference.php` with section H —
  the snippet migrates a non-manual stored value and never calls `setItem`; the
  runtime read returns a manual choice untouched and only then migrates; no
  `localStorage.clear` anywhere; the theme media query is cached; a re-entry
  guard exists; exactly one OS-change registration; every removal targets
  `THEME_KEY`.
- Browser acceptance: scenario 11 (legacy `system` → follows the OS, key gone,
  both OS schemes), scenario 12 (manual `dark` beats OS light and is not
  overwritten), and the negative control now also requires the invalid value to
  be migrated away.
- Script contract: `./scripts/run-tests.sh --scripts`.
- Registry drift: not applicable (`plugins.json` untouched).
- Numeric pass: the theme suite reports `0 failed` with more assertions than the
  40 of the shipped version; the browser layer reports `0 failed` with more
  passes than the shipped 22.

## 15. Acceptance matrix plan

No row is added — the change is client-side state handling, not a route. The
existing header-actions rows in `scripts/nav-regression-http-verify.py` (one
toggle, in the footer, reset present) remain accurate because the rendered
markup does not change.

## 16. Rollback plan

`git revert` of the single commit restores the previous snippet/controller. The
only visitor-visible residue would be a legacy `'system'` value that the old
code already treats as "not a manual choice" (it falls back to `system`), so no
visitor is stranded either way. No content rollback needed.

## 17. Documentation plan

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/frontend.md` | §Dark Mode: storage representation (`system` = absence), priority, migration rule, one-listener guarantee | — |
| `docs/testing.md` | browser acceptance: migration scenarios and the tightened negative control | — |
| `docs/plans/…`, `docs/reports/…` | this plan, then the report | — |

## 18. Release implications

- Component version: none — `conexao_asset_version()` busts by `filemtime`.
- Artifact allowlist: unaffected. A release is **not** in scope.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| The migration deletes a valid manual choice | low | the allowlist branch returns first; section H pins the ordering |
| A second listener is bound somewhere else | low | single cached query + re-entry guard + one-registration assertion |
| Scope creep into the rest of `main.js` | medium | only the theme initialiser block is edited |
| Docs drift from the storage representation | medium | `docs/frontend.md` is updated in the same commit |

## 20. Verification gates

1. `php -l` on every changed PHP file.
2. `./scripts/run-tests.sh --only conexao-br-irlanda` (theme suites, including
   `test-theme-preference.php`).
3. `./scripts/run-tests.sh --scripts`.
4. `./scripts/lint.sh`.
5. `php scripts/generate-registry-docs.php --check` (expected 0 drift).
6. `python3 tests/browser/verify-theme-preference-browser.py --base-url http://localhost:8080`
   (scenarios 1–12 + negative control).

## 21. Completion criteria

Per `docs/engineering-standard.md` §14: scope matches the request; no new
PHPCS/PHPStan violation; the in-process suite is strengthened; docs updated in
the same commit; no report at the repository root; the report carries the real
numbers and a stated limitations section; Flutter/mobile untouched; no
production write.

_Last verified: 2026-12-01 by the system-first theme refinement (this plan was
written before the edit and is superseded by the report only for results)._

