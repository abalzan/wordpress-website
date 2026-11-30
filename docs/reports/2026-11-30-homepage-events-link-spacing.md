# Report — Homepage events CTA heading row + desktop editorial spacing

| | |
|---|---|
| **Stage / task name** | Move "Ver todos os eventos" beside "Próximos eventos" and rebalance the desktop editorial columns |
| **Date** | 2026-11-30 |
| **Author / agent** | Cline |
| **Branch** | `feature/modern-editorial-redesign` |
| **Start SHA** | `60d4f3725e9d0576d8837cb9f7a8b82e38015e2b` |
| **Final SHA** | not committed — the change is in the working tree (see §3) |
| **Working tree at finish** | dirty: this task's 5 paths **plus** an unrelated, concurrently authored newsletter-retirement refactor in other theme files (see §12) |
| **Skills followed** | `wp-frontend-perf` |
| **Authoritative docs consulted** | `AGENTS.md`; `docs/engineering-standard.md`; `docs/frontend.md`; `docs/themes/conexao-br-irlanda.md`; `.agents/skills/wp-frontend-perf/SKILL.md` |

## 1. Scope completed

1. "Ver todos os eventos" now renders in the **same heading row** as
   "Próximos eventos": heading left, link flush right, vertically centred, on
   one line at every desktop width (1200px and up). It no longer appears under
   the event cards.
2. The link takes the "Ver todos" treatment from the Mais recentes column:
   13px, same weight and green, same 14px arrow with 6px gap, same orange hover
   with underline, and the same 32px minimum target height.
3. The desktop editorial grid was rebalanced (`1.08 / 0.88 / 1.04`, column gap
   `clamp(24px, 2.2vw, 36px)`), so the three columns share even seams, the
   headings sit on one Y axis and the first card/article of each column starts
   on one Y axis.
4. The change is CSS-only and desktop-only. No template, query, content, route,
   cache or JavaScript file was touched; the anchor's markup, position, URL and
   `aria-hidden` arrow are byte-identical to before, so tablet and mobile render
   exactly as they did.

## 2. Scope NOT completed

- Nothing in the request is outstanding.
- No commit/push was made: the task did not ask for one, and the tree also holds
  another editor's in-flight work (see §12), which must not be bundled into this
  change.
- The static script-contract and HTTP acceptance layers were not run: this change
  has no script, route or response-contract surface (`--only conexao-br-irlanda`
  reports "no static script-contract suites discovered" / "no HTTP acceptance
  suites matched").
- No production inspection or deployment: out of scope and unauthorised.

## 3. Files added / modified / deleted

Mine (this task):

| Path | Change | Note |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/assets/css/editorial.css` | Modified | +68 lines in §18: the desktop composition block plus one pointer comment on the base `.editorial-more` rule |
| `wp-content/themes/conexao-br-irlanda/tests/test-homepage-events-cta-heading-row.php` | Added | 16-assertion regression suite |
| `docs/plans/2026-11-30-homepage-events-link-spacing.md` | Added | Plan |
| `docs/reports/2026-11-30-homepage-events-link-spacing.md` | Added | This report |
| `docs/evidence/2026-11-30-homepage-events-link-spacing/` | Added | 6 screenshots, `measurements.json`, `README.md` |

Counts for this task: **5 added/modified paths, 0 deleted**.

Not mine (present in the same working tree, authored concurrently while this task
ran — see §12): `archive.php`, `footer.php`, `home.php`, `page.php`,
`page-empregos.php`, `search.php`, `front-page.php`, `assets/css/main.css`,
`assets/css/dark-mode.css`, the deletion of
`template-parts/newsletter-section.php`, that refactor's own test edits
(`tests/test-stage7-hero-sponsors.php`, `tests/test-ui-polish-p3.php`) and the
regenerated `.pot` language files. They implement a newsletter-section
retirement and are **not** part of this change.

## 4. Runtime impact

Presentation-only, desktop-only. `editorial.css` §18 now contains a
`@media (min-width: 1200px)` block scoped to `.section--editorial` that:

- rebalances the three tracks and narrows the column gap;
- turns `.editorial-col--events` into a two-track grid whose first row is the
  heading (1fr) and the CTA (auto), and whose second row spans both tracks for
  the agenda;
- folds the heading's bottom margin into a `row-gap`, which is what puts all
  three columns' first content on the same line;
- gives the lifted CTA the 13px/underline treatment.

Below 1200px none of these rules apply; the editorial grid is still the base
`1.15 / 0.95 / 0.9` grid with `gap: clamp(24px, 3vw, 52px)`, and the CTA is still
the base 14px link after the list. The new suite pins both facts.

## 5. Content / data impact

None. No records created, updated or deleted, no content write and no database
mutation. Confirmed by `git status`: no content, `wp-content/plugins`, script or
`plugins.json` change in this task's scope.

## 6. Polylang impact

No Polylang, language, translation or cache behaviour changed. PT content is
untouched. The link still goes through `conexao_lang_url( '/eventos/' )`, and the
**English** homepage was rendered and measured too: at 1280px the EN heading
"Upcoming events" is 213.9px and the "View all events" CTA 114px, and at 1440px
221.4px / 114px — one row, CTA above the list, no wrap at either width.

## 7. Route / HTTP impact

No route, redirect, canonical, hreflang or sitemap change. The local homepage
returned **HTTP 200** throughout the verification.

## 8. Production actions

| Action | Performed? | Detail |
|---|---|---|
| Production write | **no** | |
| Deploy / upload | **no** | |
| Plugin activation | **no** | |
| Content or DB mutation | **no** | |

## 9. Verification commands and results

| Command / check | Exit | Result |
|---|---:|---|
| `./scripts/run-tests.sh --only conexao-br-irlanda` (run started with only this task's change in the tree) | 1 | 70 suites: **66 passed, 4 failed**; **4,123 assertions passed, 47 failed**. My new suite 16/0; `test-homepage-mobile-section-headers.php` 5/0. The four failures are analysed in §12 |
| `./scripts/run-tests.sh --only conexao-br-irlanda` (re-run on the settled tree, after the concurrent newsletter refactor had landed and its suites were updated) | 1 | 70 suites: **67 passed, 3 failed**; **4,123 assertions passed, 46 failed**. New suite 16/0 and `test-homepage-mobile-section-headers.php` 5/0 again; the three remaining failures are the pre-existing ones in §12 |
| Playwright link-parity check at 1440px (computed styles, hover) | 0 | Events CTA and "Ver todos" are identical: 13px/600, `rgb(14, 107, 58)`, 32px min-height, same Y (919.8), same orange hover `rgb(160, 73, 11)` with underline; href `/eventos/` and label unchanged |
| `php -l tests/test-homepage-events-cta-heading-row.php` | 0 | No syntax errors |
| Stub harness re-run of the 16 assertions against the current tree (no WordPress bootstrap, file-based assertions only) | 0 | **16 passed, 0 failed** |
| Playwright Chromium computed-layout measurement at 1200/1280/1366/1440/1600px | 0 | CTA right of the heading, CTA above the agenda, one Y axis for headings and first content, equal gaps — see §11 |
| Playwright Chromium computed-layout measurement at 1199/1024/768/390px | 0 | Events column still `display: block`, CTA still 14px below the list — unchanged |
| Pillow pixel comparison, `.section--editorial` before vs after at 390/768/1024/1199px × light/dark | 0 | **8 of 8 identical (0 changed pixels)** |
| Pillow pixel comparison, `.section--editorial` at 1440px light/dark, re-captured after the concurrent refactor | 0 | Pixel-identical to the verified run (1440×644 in both themes) |
| `git diff --check` | 0 | No whitespace errors |

### Numeric test results

In-process PHP (theme component), final run on the settled tree: **70 suites
total, 67 passed, 3 failed**; **4,123 assertions passed, 46 failed**. The new
suite contributes 16 passed, 0 failed, and the existing mobile-header suite
5 passed, 0 failed.

### HTTP acceptance

Not applicable: `--only conexao-br-irlanda` matches no HTTP acceptance suites and
this change alters no request or response contract.

### Static analysis

`php -l` on the new suite passes. PHPCS excludes `*/tests/*`
(`phpcs.xml.dist`), and the stylesheet change is CSS, so the PHPCS/PHPStan
baseline is unaffected; `./scripts/lint.sh` was not run in full.

### Script-contract results

`no static script-contract suites discovered under tests/scripts/` for this
component filter; no script change was made.

### Release / build results

Not in scope.

## 10. Failure proofs / negative tests

No new permanent gate was added and no mutation proof was performed. The new
suite is a contract gate: it fails if the desktop block is deleted, if it is
ever declared outside `min-width: 1200px`, if it contains a `max-width` rule or
`!important`, if the CTA is duplicated or moved in the markup, or if the base
grid/gap that defines the tablet layout changes. The suite was executed for real
(`16 passed, 0 failed`) and re-executed through a stub harness from the same
files, so its assertions are not vacuous.

## 11. Regression comparison

Browser geometry, before (committed CSS) → after (this change), same method:

| Width | Columns before (feature/recent/events) | Columns after | Gap before → after | CTA above list | Heading Y (3 cols) | First content Y (3 cols) |
|---|---|---|---|---|---|---|
| 1199 | 584 / 531 / 1151 (stacked) | unchanged | 35.97 → 35.97 | no | 288.3 / 288.3 / 773.2 | 348.7 / 348.7 / 833.6 |
| 1200 | not measured before (same 1.15/0.95/0.9 split) | 395.7 / 322.4 / 381.1 | 26.4 | yes | 516.9 × 3 | 577.3 × 3 |
| 1280 | 442.8 / 365.8 / 346.6 | 423.2 / 344.9 / 407.6 | 38.4 → 28.16 | yes | 508.7 × 3 | 572.1 × 3 |
| 1366 | 443.9 / 366.7 / 347.4 | 424.8 / 346.1 / 409.0 | 40.98 → 30.05 | yes | 500.8 × 3 | 567.1 × 3 |
| 1440 | 442.2 / 365.3 / 346.1 | 423.6 / 345.1 / 407.9 | 43.2 → 31.68 | yes | 496.2 × 3 | 562.6 × 3 |
| 1600 | 438.5 / 362.3 / 343.2 | 421.1 / 343.1 / 405.5 | 48.0 → 35.2 | yes | 494.8 × 3 | 561.2 × 3 |

The CTA's offset from its heading's top equals the Mais recentes "Ver todos"
link at every desktop width (0.5px at 1200, 1.5px at 1280, 2.5px at 1366/1440/
1600), so the two links share one baseline by construction rather than by luck.
The heading-to-CTA seam is 27.7–42.3px across 1200–1600px and never disappears.

Before/after failing-suite lists: `test-stage41-rest-language.php`,
`test-stage7-hero-sponsors.php` and `test-stage32-bilingual.php` fail; the final
full-suite assertion totals are 4,123 passed / 46 failed. None of these failures
references `editorial.css` or the editorial block (see §12). The two suites that
do pin this area — the new suite and `test-homepage-mobile-section-headers.php` —
pass, in both the first run and the final re-run.

| | Before | After |
|---|---|---|
| Failing in-process suites | not measured on a clean pre-change tree (§13) | 3 (all analysed in §12) |
| Failing assertion count | not measured | 46 |
| Failing script-contract | n/a (none discovered) | n/a |
| Failing acceptance assertions | n/a (none discovered) | n/a |

## 12. Known pre-existing / unrelated failures

- `test-stage41-rest-language.php` — 185 passed, 37 failed. REST collection
  language assertions and Polylang warnings listing the missing PT master; the
  same counts are recorded in `docs/reports/2026-11-30-homepage-mobile-headers.md`,
  so it pre-exists this change.
- `test-stage32-bilingual.php` — 41 passed, 9 failed. Event translation fixture
  rows missing ("the PT event master is replaced by its EN translation"); also
  recorded with the same counts in the previous report.
- `test-stage7-hero-sponsors.php` — "the single featured carousel is inside hero
  content, outside the background, and before Quick Access" fails; the previous
  report records the same hero source-order failure.

Two further failures appeared only in the *first* full-suite run and are gone in
the final one, because the concurrent newsletter refactor was mid-flight:
`test-ui-polish-p3.php` ("R1 the newsletter hero-band title keeps its deliberate
clamp") failed while `main.css` had already lost the newsletter rules but the
suite had not yet been updated, and `test-stage7-hero-sponsors.php` additionally
failed on "the separate standard sponsor strip remains after the newsletter"
because `get_template_part( 'template-parts/newsletter-section' );` had just been
removed from `front-page.php`. Both are outside this task's files and both
resolved when that refactor's own test updates landed; the final run shows
`test-ui-polish-p3.php` fully green (12/0) and stage7 back to its single
pre-existing hero assertion.

That concurrent work is also why no "clean baseline" suite number is claimed: the
tree was being edited between 20:28 and 20:36 local time. The files this task's
suites read (the events column in `front-page.php` and the editorial block in
`editorial.css`) were not part of it.

## 13. Limitations

- **No clean pre-change suite baseline.** The tree was concurrently edited by
  another actor (newsletter retirement) while the theme component ran, so the
  three failures above are attributed from their assertion text and from the
  committed previous report, not from a same-minute baseline run. The two suites
  that pin this change pass in the final run.
- **Rendering is headless Chromium (Playwright) only.** Firefox and Safari were
  not exercised. The narrowest heading-to-CTA seam measured is 27.7px at 1600px
  and 30.2px at 1200px, so a few pixels of font-metric drift on another browser
  cannot cause a collision; if a platform ever needed more room the heading wraps
  rather than overflowing (the link is `white-space: nowrap`).
- **No classic scrollbars.** Headless Chromium uses overlay scrollbars, so the
  1200px measurement has ~15px more width than a Windows/classic-scrollbar
  viewport; at that width the events column would be ~8px narrower and the
  heading still fits.
- **`./scripts/lint.sh` was not run in full.** PHPCS excludes `*/tests/*` and the
  change is CSS, so there is no PHP lint surface; `php -l` passed on the new
  suite. CI remains authoritative.
- **Production (WordPress.com) was not inspected or deployed to.**

## 14. Evidence paths

`docs/evidence/2026-11-30-homepage-events-link-spacing/`:

- `README.md` — method, full measurement tables, before/after and the
  pixel-comparison methodology plus the capture-noise control.
- `measurements.json` — computed geometry for 390/768/1024/1199/1200/1280/1366/
  1440/1600px.
- `section-1200-light.png`, `section-1280-light.png`, `section-1440-light.png`,
  `section-1440-dark.png` — the heading row at the requested desktop widths in
  both themes.
- `section-1199-light.png`, `section-390-light.png` — the unchanged tablet and
  mobile composition.

## 15. Documentation updated

| Document | Change |
|---|---|
| `docs/plans/2026-11-30-homepage-events-link-spacing.md` | Added (plan, filled from the template) |
| `docs/reports/2026-11-30-homepage-events-link-spacing.md` | Added (this report) |
| `docs/evidence/2026-11-30-homepage-events-link-spacing/README.md` | Added (evidence index) |

No canonical engineering, frontend or theme fact changed: the homepage section
order, the queries, the tokens, the routes and the markup described in
`docs/frontend.md` and `docs/themes/conexao-br-irlanda.md` are all still true.

## 16. Rollback / recovery

Revert the §18 block and the pointer comment in `assets/css/editorial.css`, and
delete the new suite, plan, report and evidence directory. No content, database,
cache or production rollback is needed. The before/after screenshots in §14 are
the reference for the reverted state.

## 17. Final status

**Final status: PASS WITH LIMITATION**

The requested desktop presentation is implemented and verified numerically in a
real browser (headings and first content aligned, CTA in the heading row, no
overlap, tablet/mobile pixel-identical, both themes correct, targeted suites
green), but the full theme component is not green — three pre-existing suites
fail in unrelated areas — and no clean pre-change baseline could be captured
because the working tree was being refactored concurrently.
