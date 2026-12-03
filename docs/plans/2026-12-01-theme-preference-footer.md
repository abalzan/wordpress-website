# Plan — Three-state theme preference (system / light / dark), toggle in the footer

| | |
|---|---|
| **Task title** | Follow the OS theme by default; move the light/dark toggle from the header to the footer and add a "Usar tema do sistema" reset |
| **Date** | 2026-12-01 |
| **Author / agent** | AI agent (Cline) |
| **Branch** | `feature/modern-editorial-redesign` |
| **Repository baseline (starting SHA)** | `f4396367cc022125d99d755589dab35157981484` |
| **Applicable skill(s)** | `wp-repository` (orientation, scope), `wp-frontend-perf` (CSS/tokens/assets), `wp-testing` (contract suite), `wp-update-docs` (frontend/theme docs) |
| **Plan status** | approved (user task statement is the authorisation; no content write, no production action) |

## 1. Scope

1. Replace the boolean light/dark theme with three states — **system** (default),
   **light**, **dark** — while keeping the existing `localStorage` key
   `conexao-theme` and the existing `data-theme="light|dark"` attribute on
   `<html>` as the styling switch (no second theme system).
2. Resolve the state **before first paint** in the documented
   `header.php` inline snippet (the one exception allowed by
   `docs/engineering-standard.md` §2.2), using
   `matchMedia('(prefers-color-scheme: dark)')`, so there is no wrong-theme flash
   on load or between pages.
3. Add a genuine CSS `@media (prefers-color-scheme: dark)` layer as the
   **no-JS baseline** plus `color-scheme` so the browser's native UI (form
   controls, scrollbars, canvas) follows the OS.
4. Move the **single** `.theme-toggle` button from the main header to the footer,
   keeping the existing moon/sun SVGs, and add a compact footer group with a
   current-state indicator (`Sistema` / `Claro` / `Escuro`) and a
   `Usar tema do sistema` reset.
5. Listen for OS theme changes while the page is open (only while the visitor has
   no manual override) and re-apply the theme immediately.
6. Keep the design system untouched: same tokens, same light/dark palettes, same
   header/nav/footer styling.

## 2. Explicit non-goals

- **No palette or component redesign.** No new colours, no token renames, no
  changes to `design-system.css`, no restyling of the header, navigation, cards
  or footer layout beyond the new control.
- **No new JS dependency, no bundler, no framework.** Vanilla ES2017 inside the
  existing `assets/js/main.js` IIFE.
- **No new plugin, route, REST endpoint, CPT, meta, admin screen or option row.**
  A visitor preference is browser state, not site state; it must never be stored
  server-side.
- **No content writes** (PT or EN), no Polylang change, no translation rollout.
  The only translation artefact touched is the theme catalogue string set for the
  new UI labels.
- **No production action** of any kind.
- No unrelated refactoring of `main.js` (the other initialisers are untouched).

## 3. Relevant authoritative documents

| Fact | Owner read before starting |
|---|---|
| Scope, safety rules, boundaries | `AGENTS.md` |
| Change safety, JS/CSS/accessibility rules, definition of done | `docs/engineering-standard.md` §0, §2.2, §2.3, §3.3, §14 |
| Theme internals, template inventory | `docs/themes/conexao-br-irlanda.md` |
| Frontend behaviour, dark-mode contract, component inventory | `docs/frontend.md` |
| Test layers and permanent gates | `docs/testing.md` |
| Script behaviour | `scripts/README.md` |

Dark-mode CSS is owned by `assets/css/dark-mode.css`; the cascade contract for the
editorial layer is documented in the header of `assets/css/editorial.css`. Those
two files remain the colour owners — this change adds no colour tokens.

### 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-repository` → `wp-frontend-perf` / `wp-testing` / `wp-update-docs` |
| **Its preconditions** | `git status --short` read (four pre-existing uncommitted files, **not mine**, left untouched: `dark-mode.css` additions, `main.css`, `event-card.php`, `test-event-date-badge.php`); no production action in progress |
| **Its guardrails that bind this task** | No behaviour change hidden in a refactor; one source of truth; no new inline script beyond the documented theme snippet; every new rule checked light/dark/mobile; tests added, not weakened |
| **Its verification commands** | `./scripts/run-tests.sh --only conexao-br-irlanda`, `./scripts/run-tests.sh --scripts`, `./scripts/lint.sh`, `php scripts/generate-registry-docs.php --check`, live Chromium checks |
| **Its evidence location** | `docs/evidence/2026-12-01-theme-preference/` |


## 4. Current-state findings

- `header.php:26-38` — inline `<script>` reads `localStorage['conexao-theme']`,
  falls back to `matchMedia('(prefers-color-scheme: dark)')`, sets `data-theme`
  on `<html>` before `wp_head()` (therefore before any stylesheet is parsed).
  Two states only; a stored `system` string would be written into `data-theme`
  and match no CSS.
- `header.php:151-162` — the single `.theme-toggle` button lives inside
  `.header-actions` (moon + sun SVG, `aria-pressed`).
- `assets/js/main.js:117-143` — `initThemeToggle()` flips `light`↔`dark`, writes
  `localStorage['conexao-theme']`, syncs `aria-pressed`. No `matchMedia`
  listener, no system state.
- `assets/css/dark-mode.css:326-372` — location-independent `.theme-toggle`
  geometry and sun/moon visibility driven by `[data-theme="dark"]`.
- `assets/css/header-nav.css:270-283, 1005-1010, 1103-1110` — three
  `.header-actions .theme-toggle` `order` rules (header-only) that become dead
  once the button leaves the header.
- `assets/css/editorial.css:359-383, 2483-2487` — `.header-actions .theme-toggle`
  sizing plus a comment "the single theme toggle" in the header section.
- `footer.php` — `.footer-brand` (logo, about, social) then `.footer-bottom`
  (copyright, legal links); no settings control at all.
- No CSS media query for `prefers-color-scheme` anywhere; no `color-scheme`.
- Tests: no PHP suite asserts the theme control.
  `scripts/nav-regression-http-verify.py:221` asserts `class="theme-toggle"`
  exists somewhere in the page;
  `tests/browser/verify-frontend-performance-baseline.py:196` clicks it twice as
  the interaction-latency proxy.
- Live check: `GET http://localhost:8080/` → 200, exactly one
  `class="theme-toggle"` in the DOM.

## 5. Proposed approach

**Chosen option — one engine, three states, attribute-driven.**

*State model.* `localStorage['conexao-theme']` keeps its name and accepts
`'light'` | `'dark'` | `'system'`; **absent or invalid = system** (also the
migration path for every existing visitor, whose stored values stay valid).
`<html>` carries two attributes: `data-theme="light|dark"` — the **resolved**
theme, the only thing the colour rules read today — and
`data-theme-preference="system|light|dark"` — the visitor's choice, used by the
footer state indicator. Resolving `system` in the pre-paint snippet (not in
`main.js`) is what makes "OS dark on first visit" and "no flash" true at once.

*CSS.* No dark rule is duplicated. `dark-mode.css` / `editorial.css` keep
`[data-theme="dark"]` as the styling switch. What is added is (a) `color-scheme`
rules so the browser paints its own UI in the resolved scheme, and (b) a single
`@media (prefers-color-scheme: dark)` block scoped to `:root:not([data-theme])` —
it matches only when the inline snippet did **not** run (JS disabled/blocked),
mirroring the editorial dark token block and the header logo swap so a no-JS
visitor with OS dark still gets a dark page. It can never override a resolved
attribute.

*Interaction.* The existing `.theme-toggle` keeps its `aria-pressed` meaning
(pressed = dark) and its two SVGs; clicking it always writes a **manual**
`light`/`dark` value. A new text button clears the stored key and returns to
system (which also re-arms the OS listener). The state indicator is switched by
CSS from `data-theme-preference` (three spans, one visible), so the indicator is
correct on the very first painted frame and needs no JS to be accurate.

*Placement.* The group goes in `.footer-brand`, directly under `.footer-social`:
reachable on every breakpoint, discreet, and it leaves the `.footer-bottom` legal
bar's two-item balance untouched.

**Options rejected.**
- *A three-way segmented control (Sistema | Claro | Escuro)* — larger footprint
  than asked for and it duplicates the toggle the task wants preserved.
- *Storing the preference in a cookie / user option* — a cookie can be read
  server-side (no flash even with JS off) but it is a state-changing request
  surface, needs consent handling, and would be a second source of truth next to
  the existing localStorage key. The task says to reuse the existing storage.
- *CSS-only switching (no JS)* — would require duplicating the entire ~2,600-line
  dark stylesheet inside a media query, i.e. exactly the "second, competing
  theme-management system" the task forbids.
- *Keeping the toggle in the header and adding a second one in the footer* —
  forbidden (one toggle in the DOM).

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/header.php` | 3-state pre-paint snippet; remove the toggle from `.header-actions` | default = OS, no flash |
| `wp-content/themes/conexao-br-irlanda/footer.php` | footer theme group (state label, single toggle, system reset) | relocation + reset |
| `wp-content/themes/conexao-br-irlanda/assets/js/main.js` | `initThemeToggle` → three-state controller + `matchMedia`/`storage` listeners | manual override, live OS change |
| `wp-content/themes/conexao-br-irlanda/assets/css/header-nav.css` | drop the three dead `.header-actions .theme-toggle` order rules | no toggle in the header |
| `wp-content/themes/conexao-br-irlanda/assets/css/editorial.css` | drop header toggle sizing; add `.footer-theme*` styles; add `color-scheme` + no-JS `prefers-color-scheme` baseline | footer control, native UI, no-JS baseline |
| `wp-content/themes/conexao-br-irlanda/languages/en_US.po` / `.mo` | EN strings for the new labels | multilingual support |
| `wp-content/themes/conexao-br-irlanda/tests/test-theme-preference.php` | new read-only contract suite | executable contract |
| `scripts/nav-regression-http-verify.py` | assert exactly one toggle **and** that it is in the footer, not the header | regression gate follows the move |
| `tests/browser/verify-frontend-performance-baseline.py` | wording: the interaction proxy now targets the footer control | accuracy only |
| `docs/frontend.md` | Dark Mode section rewritten for three states | doc owner of frontend behaviour |
| `docs/themes/conexao-br-irlanda.md` | header/footer asset inventory | doc owner of theme internals |
| `docs/plans/2026-12-01-theme-preference-footer.md` | this plan | required |
| `docs/reports/2026-12-01-theme-preference-footer.md` | report with real numbers | required |

**Direction change recorded during the work (allowed, and stated here rather than
silently applied):** two files were added to the change after the plan was
written, because the verification they provide is the executable form of
scenarios 1–10 of the task statement:

| Path | Change | Why |
|---|---|---|
| `tests/browser/verify-theme-preference-browser.py` | opt-in Playwright verifier (scenarios 1–10 + an invalid-stored-value negative control) | makes the browser validation reproducible instead of a one-off |
| `docs/testing.md` | "The three-state theme preference browser acceptance" entry | `docs/testing.md` owns the browser layer's inventory; a new verifier without an entry would be doc drift |


## 7. Files explicitly expected NOT to change

- `wp-content/themes/conexao-br-irlanda/assets/css/dark-mode.css` — the four
  lines already modified there are **pre-existing uncommitted work by someone
  else**; the `.theme-toggle` base block stays the location-independent geometry
  owner. If an edit proves necessary it is added on top of, never replacing, the
  existing diff, and is called out in the report.
- `assets/css/main.css`, `assets/css/design-system.css` — palettes/tokens are
  preserved and `main.css` already carries uncommitted local changes.
- `wp-content/plugins/**`, `plugins.json`, `scripts/**` (except the one
  regression verifier's assertions), `tests/acceptance/**` matrices.
- `docs/routing.md`, `docs/content-model.md` — no route or content-model change.
- `template-parts/event-card.php`, `tests/test-event-date-badge.php` — unrelated
  pre-existing work in the tree.

## 8. Content / data impact

- Records created / updated / deleted: **none**.
- Portable identifier strategy: **not applicable** — browser-only preference.
- Does this write content? **No.** §5.2 does not apply.
- PT content changed? **No.**

## 9. Route / HTTP impact

- Routes added, removed or changed: **none**.
- Redirects: **none**.
- Sitemap: **unchanged**.
- HTTP matrix rows: no new row; the existing header-actions check in
  `scripts/nav-regression-http-verify.py` is tightened (one toggle, in the
  footer).

## 10. Polylang / English impact

- Translated post types / taxonomies affected: **none**.
- PT immutable? **Yes.**
- B1/B2: not applicable.
- Canonical / hreflang / language switcher: untouched. The new labels are theme
  strings rendered through `esc_html_e( …, 'conexao-br-irlanda' )`, so `/en/` gets
  the EN catalogue entries added in this change.
- Language-scoped cache keys: unaffected.
- Completeness gate: unaffected.

## 11. Security impact

- Capabilities checked: none needed (presentational, no write).
- Nonces: none.
- Sanitisation / escaping: every new output is `esc_html_e` / `esc_attr_e`; the
  only script is the existing static snippet (no server data interpolated).
- SQL / REST: none. localStorage is read in a `try/catch` and validated against
  an allowlist, so a tampered value degrades to `system`.
- Secrets: none.

## 12. Performance impact

- Queries: **none added** (pure template markup).
- Caching: none. No transient.
- Assets: no new file, no new request. `main.js`, `editorial.css`,
  `header-nav.css` are re-versioned automatically by `conexao_asset_version()`
  (filemtime). The head snippet grows by a few bytes and stays synchronous and
  render-blocking by design (it must run before paint).
- Expected measurable improvement: one fewer control in the header actions row at
  ≤1024px (layout headroom); nothing that needs a new perf baseline.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **no** |
| Will a deploy, upload or activation happen? | **no** |
| Who performs it, and how? | nobody in this task |
| What is the verification of the production result? | not applicable |


## 14. Test plan

- In-process suite: new
  `wp-content/themes/conexao-br-irlanda/tests/test-theme-preference.php`
  (read-only source-contract style, like `test-header-cta-dark-mode.php`):
  exactly one `.theme-toggle` and it is in `footer.php`, not `header.php`; both
  SVGs preserved; the pre-paint snippet resolves `light|dark|system` with an
  allowlist and falls back to `system`; the JS keeps the `conexao-theme` key,
  writes manual values only, clears on system, and subscribes to `matchMedia`
  change; CSS keeps `@media (prefers-color-scheme: dark)`; the footer indicator
  exists for all three states; no header-scoped `.header-actions .theme-toggle`
  rule survives.
- Acceptance matrix: unchanged.
- Script contract: `scripts/nav-regression-http-verify.py` (local HTTP) and
  `./scripts/run-tests.sh --scripts`.
- Registry drift: not applicable (`plugins.json` untouched).
- Numeric pass: the new suite reports `0 failed`; the source-contract assertion
  count is reported; nav regression reports `0 failed`; lint reports no new
  violation.
- Browser validation (Chromium via Playwright, local only): the ten scenarios in
  the task statement, in light/dark emulation, at 1440/768/375 px.

## 15. Acceptance matrix plan

No row is added: the change is chrome/presentation, not a route. The existing
header-actions block in the local nav regression gains two assertions
(`exactly one toggle`, `toggle after #colophon`).

## 16. Rollback plan

`git revert` of the single commit restores the header button and the two-state
script; `docs/frontend.md` / `docs/themes/conexao-br-irlanda.md` revert with it.
Visitors who had already used the footer control keep a valid `light`/`dark`
value (the old code understands it); the only residue is a `'system'` value,
which the old script would write into `data-theme` and match no dark rule — so
the revert note must state that affected visitors clear it on their next toggle
click (the old handler always overwrites). No content rollback needed.

## 17. Documentation plan

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/frontend.md` | §Dark Mode: three states, storage values, OS listener, no-flash mechanism, footer placement, no-JS CSS baseline | — |
| `docs/themes/conexao-br-irlanda.md` | theme inventory: toggle now in `footer.php`; `header.php` owns only the pre-paint resolution | — |
| `docs/plans/…`, `docs/reports/…` | this plan, then the report | — |

## 18. Release implications

- Component version: none — no version bump is part of this change
  (`conexao_asset_version()` busts by filemtime).
- Artifact allowlist: unaffected.
- A release is **not** in scope.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| Pre-existing uncommitted diff in `dark-mode.css`/`main.css` is confused with mine | high | never stage or revert those files; the report lists them as pre-existing |
| The no-JS media-query baseline drifts from the dark token block | medium | block is small, commented as a mirror, and the attribute block stays authoritative when JS runs |
| Footer control inherits header `order` rules or page tokens | medium | header rules deleted; footer styles use footer-local colours, verified in both themes at three widths |
| A second toggle appears (e.g. a drawer copy) | low | the new suite asserts exactly one `.theme-toggle` in the theme source |
| Scope creep into unrelated `main.js`/CSS refactors | medium | only the theme initialiser and the three toggle rule blocks are touched |

## 20. Verification gates

1. `php -l` on every changed PHP file (inside the running container).
2. `./scripts/run-tests.sh --only conexao-br-irlanda` (targeted, includes the new suite).
3. `./scripts/run-tests.sh --scripts` (static script-contract gates).
4. `./scripts/lint.sh` (PHP syntax + PHPCS baseline + PHPStan).
5. `php scripts/generate-registry-docs.php --check` (0 drift — expected, registry untouched).
6. `python3 scripts/nav-regression-http-verify.py` against `http://localhost:8080`.
7. Chromium validation of the ten task scenarios + screenshots at 1440/768/375.

## 21. Completion criteria

Per `docs/engineering-standard.md` §14: scope matches the request; PHPCS/PHPStan
show no new violations; an in-process suite is added; docs updated in the same
commit; no root-level report; the report carries the real numbers above and a
stated limitations section; Flutter/mobile untouched; no production write.

_Last verified: 2026-12-01 by the three-state theme preference change (this plan
was written before the edit and is superseded by the report only for results)._

