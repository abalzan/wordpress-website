# Report — Cursos provider cards (card structure, grid, theming)

| | |
|---|---|
| **Stage / task name** | `/cursos/` course-provider card refinement |
| **Date** | 2026-12-01 |
| **Author / agent** | Cline (agent) |
| **Branch** | `feature/modern-editorial-redesign` |
| **Start SHA** | `25bfe22` |
| **Final SHA** | uncommitted working tree (see §16) |
| **Working tree at finish** | dirty — the intended files only (§3) |
| **Skills followed** | `wp-repository`, `wp-frontend-perf` |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md` (§0, §3, §9, §13, §14), `docs/frontend.md`, `docs/themes/conexao-br-irlanda.md`, `docs/testing.md`, `scripts/README.md` |

## 1. Scope completed

1. **The root cause of the "messy" layout was a malformed closing heading tag,
   not spacing.** `template-parts/provider-card.php` emitted the card title as
   `...</h2` — the closing PHP tag was followed by **no `>`**. A browser parses
   `</h2 <p class="provider-card-excerpt">` as a *single malformed end tag*: the
   description paragraph never entered the DOM (its text became a bare text node
   right after the heading), every `.provider-card-excerpt` rule (`--text-sm`,
   3-line clamp, `flex: 1`) was dead, and the orphaned `</p>` inserted an **empty
   paragraph** into every card. Measured before the fix in all 16 renders:
   `descParent = TEXT_NODE_AFTER_h2`, `empty p = 1`.
2. **Card anatomy rebuilt as one predictable stack** — logo plate → category →
   title → description → `.provider-card-footer` (location + CTA) — a flex
   column with one spacing token, `margin-top:auto` on the footer and a
   two-line title area.
3. **Cursos grid scoped** to `.courses-page .events-grid`: 3-up ≥1200px,
   2-up ≤1199px, 1-up ≤768px (previously 2-up down to 1025px and 1-up at
   1024px, i.e. 976px-wide single cards on desktop).
4. **Logo plate normalised**: one fixed 150px height, `object-fit: contain`,
   centred, never cropped; the placeholder SVG lost its baked opaque background
   so it reads like a real logo; dark mode keeps a light plate (brand logos are
   authored for white).
5. **Both themes verified** with real computed colours (WCAG AA everywhere) and
   screenshots at nine widths.
6. **A permanent gate** (`tests/test-course-provider-card-structure.php`, 27
   assertions) now fails if the heading tag is broken again, if the description
   paragraph disappears or is empty, if the footer stops wrapping meta + CTA, or
   if the scoping/alignment CSS contract is removed.

## 2. Scope NOT completed

- **Pagination and infinite scroll could not be exercised end-to-end locally**:
  the local database holds 8 published `course_provider` records = exactly one
  archive page (`/cursos/page/2/` → 404, no next link, so the shared infinite
  scroll correctly binds and does nothing). See §13.
- Not done, deliberately: no content write, no provider data change, no
  `/eventos/`, `/guias/`, `/lazer/`, `/blog/` card change, no JS change, no

## 3. Files added / modified / deleted

| Path | Change | Note |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/template-parts/provider-card.php` | modified | heading close tag (`</h2>`), description computed once and rendered only when non-empty, `.provider-card-footer` wrapper, `width/height` on the fallback `<img>` |
| `wp-content/themes/conexao-br-irlanda/assets/css/main.css` | modified | provider-directory block rewritten (scoped grid + card anatomy + footer + clamped description + 44px CTA floor); `.provider-card:hover` added to the reduced-motion list |
| `wp-content/themes/conexao-br-irlanda/assets/css/dark-mode.css` | modified | light logo plate in dark mode; provider CTA moved out of the filled-button group into a transparent text action |
| `wp-content/themes/conexao-br-irlanda/assets/images/courses/provider-placeholder.svg` | modified | removed the opaque `<rect fill="#f0faf4">` background only |
| `wp-content/themes/conexao-br-irlanda/languages/conexao-br-irlanda.pot` | modified (regenerated) | `./scripts/i18n-make-pot.sh conexao-br-irlanda`; diff = 2 lines (creation date + the `Ver cursos` source line number). No string added or removed |
| `wp-content/themes/conexao-br-irlanda/tests/test-course-provider-card-structure.php` | added | new permanent gate, 27 assertions |
| `wp-content/themes/conexao-br-irlanda/tests/test-en-course-provider-category-filter.php` | modified | fixture now carries a `post_excerpt` (see §10) |
| `docs/frontend.md` | modified | new "Course-provider card (Cursos archive)" contract section |
| `docs/themes/conexao-br-irlanda.md` | modified | `provider-card.php` inventory row records the new anatomy |
| `docs/plans/2026-12-01-cursos-provider-cards.md`, this report, `docs/evidence/2026-12-01-cursos-provider-cards/` | added | plan, report, evidence |

**2 added, 8 modified, 0 deleted** in tracked files. Every `wp-content/` change
is inside the theme; no plugin, script, registry, workflow or CI file changed.

## 4. Runtime impact

Yes — presentation only, on `/cursos/` and `/en/cursos/` (and `/page/N/`):

- The description is now a real `<p class="provider-card-excerpt">` (before: a
  bare 16px text node with no clamp, plus a stray empty `<p>` per card).
- Each card is one flex column whose footer is pinned to the bottom; every card
  in a row now has the same height and the same description/footer/CTA y.
- The card corner radius is **unchanged** (20px, `var(--radius-lg)`), the same
  corner as the sibling `.events-page .event-card` and `.leisure-card` in the
  shared `.events-grid` wrapper.
- The CTA moves from a filled pale-green button stacked under the location to a
  brand-green **text action** in the footer row (keeping the 44px target floor),
  and the hover is calmer: `translateY(-2px)` + `--shadow-md` instead of
  `-4px` + `--shadow-lg`. Resting surface stays border-only (UI audit T1.7).
- Grid columns change (2/1 → 3/2/1) **for `.courses-page` only**.
- No query, ordering, filter, pagination, link, escaping or language change.

## 4a. Scope integrity

| Check | Result |
|---|---|
| No production write, deploy, upload or activation | confirmed — none attempted |
| No production content, Polylang or database change | confirmed — no write path touched |
| No application behaviour change outside the Cursos card | confirmed — `git diff --stat` lists only theme template/CSS/asset/tests + docs |
| No Flutter/mobile repository accessed | confirmed |
| No `.env` or secret change | confirmed |

## 5. Content / data impact

**None.** No record created, updated or deleted by the change. The test suites
create and delete their own temporary `course_provider` records (both use a
shutdown handler); nothing else was written. `git status` shows no content or
database file.

## 6. Polylang impact

- PT immutable: **yes** — no stored meta, slug, title or term is touched.
- `/en/cursos/` is a B2 destination and keeps the approved fallback: the EN
  archive renders the Portuguese records under the English shell, the English
  category label comes from `conexao_provider_category_label()` and the EN
  description from `conexao_provider_card_excerpt()`. Verified live: EN page
  `200`, 8 cards, categories `Education / Vocational Training / Online Courses /
  Business / Course Directories`, 8 English descriptions, 0 empty `<p>`.
- Canonical/hreflang/sitemap: untouched. Language-scoped cache keys: none
  affected (no query or cache change). Completeness gate: not applicable.

## 7. Route / HTTP impact

No route added, removed or changed. Verified on the local stack:

| Request | Result |
|---|---|
| `GET /cursos/` | 200, 8 cards, 8 description paragraphs, 0 empty `<p>`, 8 external links with `target="_blank" rel="noopener noreferrer"` |
| `GET /cursos/?categoria=cursos-online` | 200, 1 card, only the `Cursos Online` category, the pill marked `.is-active` |
| `GET /en/cursos/` | 200, 8 cards, English categories + English descriptions |
| `GET /cursos/page/2/` | 404 — the local DB has one page of providers (see §13); unchanged from before the change |

## 8. Production actions

| Action | Performed? | Detail |
|---|---|---|
| Production write | **no** | |
| Deploy / upload | **no** | |
| Plugin activation | **no** | |
| Content or DB mutation | **no** | |

Production is WordPress.com (no SSH, no WP-CLI, no filesystem, no database).
Shipping this to production requires the normal theme release/upload path, which
is **not** part of this task.

## 9. Verification commands and results

| Command | Exit | Result |
|---|---|---|
| `python3 …/15-probe-cursos-cards.py baseline` (9 widths × 2 themes, pre-change) | 0 | 18 renders measured; evidence `11`/`13` |
| `python3 …/15-probe-cursos-cards.py after` (post-change) | 0 | 18 renders measured; evidence `12`/`14` |
| `python3 …/16-verify-cursos-cards-functional.py` | 0 | filters / links / EN / page-2 checks; evidence `17` |
| `python3 …/22-verify-cursos-contrast.py` | 0 | computed colours + WCAG ratios; evidence `21` |
| `./scripts/lint.sh` | 0 | `lint: OK (syntax clean, no new PHPCS violations, PHPStan clean)` — 601 PHP files, PHPCS 2786/2406 vs baseline 2871/2488 |
| `./scripts/run-tests.sh --scripts` | 0 | 21/21 script-contract suites, `ALL TESTS PASSED` (after the .pot regeneration; the first run failed `verify-i18n-freshness.py` — see §10) |
| `./scripts/run-tests.sh --php --only conexao-br-irlanda` | 1 | see below (2 pre-existing failures) |
| `./scripts/i18n-make-pot.sh conexao-br-irlanda` | 0 | catalogue regenerated, 2-line diff, `Ver cursos` string unchanged |

### Numeric browser measurements (before → after)

Same nine widths, same eight cards, both themes:

| Signal | Before | After |
|---|---|---|
| Description element | `TEXT_NODE_AFTER_h2` in every render | `p.provider-card-excerpt` in every render |
| Empty `<p>` per card | **1** | **0** |
| Description font-size | 16px (inherited body) | 14px (`--text-sm`) + 3-line clamp |
| Distinct card heights @430px | `[462, 466, 493]` | `[429]` |
| Distinct card heights @1280px | `[411, 439]` | `[429]` |
| Grid columns @1024px | 1 (976px cards) | 2 (478px cards) |
| Grid columns @1280/1440px | 2 (603px cards) | 3 (394px cards) |
| Distinct description `y` per row @1440px | n/a (no element) | 1 per row (716 / 1173 / 1630) |
| Distinct CTA bottom per row @1440px | 1 per row only via `margin-top:auto` | 1 per row (852 / 1309 / 1767) |
| Card radius | 20px | 20px (unchanged — `var(--radius-lg)`, same as `/eventos/` and `/lazer/`) |
| Horizontal overflow (`scrollWidth` − `clientWidth`) | 0 | 0 at 320/360/375/390/430/768/1024/1280/1440 |

### WCAG contrast (computed, both themes)

| Element | Light | Dark |
|---|---|---|
| Description vs card | 4.98 | 9.20 |
| Title vs card | 15.87 | 14.12 |
| Category vs badge | 6.14 | 6.07 |
| Location vs card | 4.98 | 9.20 |
| CTA vs card | 6.60 | 6.40 |

All ≥ 4.5:1 (AA normal text).

### Test-layer results (numbers)

- **In-process PHP, theme component** (`./scripts/run-tests.sh --php --only
  conexao-br-irlanda`, final tree): **74 suites total, 72 passed, 2 failed**;
  **4630 assertions passed, 46 failed**. The 46 failures are exactly the 46
  assertions of the two pre-existing suites in §12. The new
  `test-course-provider-card-structure.php` contributes **33 passed, 0 failed**;
  `test-course-provider-card-excerpt-language.php` 45/0;
  `test-en-course-provider-category-filter.php` 60/0;
  `test-cursos-infinite-scroll.php` PASS; `test-ui-convergence-t2.php` 39/0;
  `test-ui-polish-p3.php` 12/0.
- **Script contract** (`./scripts/run-tests.sh --scripts`): **21 suites, 21
  passed, 0 failed** (`ALL TESTS PASSED`).
- **Static analysis** (`./scripts/lint.sh`): PHP syntax clean (601 files),
  PHPCS 2786 errors / 2406 warnings in 263 files against a 2871 / 2488 baseline
  (no new violations), PHPStan level 5 clean.

### Other archives unaffected

`/eventos/`, `/guias/`, `/blog/`, `/lazer/` all still render **3 columns of
394.66px with a 28px gap at 1440px**, with their own card classes
(`event-card`, `archive-card`, `leisure-card`) and their own radii — no
`.courses-page` rule leaks into them (evidence `24-other-archives-unaffected.json`).


## 10. Failure proofs / negative tests

| Proof | Result |
|---|---|
| **The new gate fails on the original defect.** Removed the `>` from the heading close tag again (`</h2` instead of `</h2>`) in the real template, ran `test-course-provider-card-structure.php`, then restored it | the suite **fails** on the heading/description/footer assertions (`23-failure-proof-heading-tag.txt`), and passes again after restoring |
| **The i18n freshness gate can fail.** The first `./scripts/run-tests.sh --scripts` after the change reported `FAIL: verify-i18n-freshness.py — …provider-card.php by 931s` | failed for real, then passed after `./scripts/i18n-make-pot.sh conexao-br-irlanda`; the gate was not touched or weakened |
| **The fixture correction kept the assertion honest.** `test-en-course-provider-category-filter.php` asserted `provider-card-excerpt` against a fixture with **no** description — it only ever passed on the raw class string, while the browser discarded the paragraph. The fixture now carries a `post_excerpt`, so the same assertion runs against a card that really has a description | 60 passed, 0 failed (was 58 passed, 2 failed) |

## 11. Regression comparison

| | Before | After |
|---|---|---|
| Failing in-process theme suites | 2 — `test-stage32-bilingual.php` (9), `test-stage41-rest-language.php` (37) | 2 — the same two, same assertion counts |
| Failing assertions (theme component) | 46 | 46 |
| Failing script-contract suites | 0 (with the .pot regenerated) | 0 |
| Failing acceptance assertions | not measured before (see §13) | not run (see §13) |

The diff of the failing-suite list is **empty**.
`test-en-course-provider-category-filter.php` failed in the first post-change run
and passes after the fixture correction; it is not a pre-existing failure.

## 12. Known pre-existing failures

Both are local content-data conditions in the isolated test database, and both
were reproduced with this change **stashed** (evidence
`19-preexisting-failures-proof.txt`):

| Suite | Failure | Cause | Baseline (stashed) | With change |
|---|---|---|---|---|
| `test-stage32-bilingual.php` | 9 assertions (`the PT event master is replaced by its EN translation`, pilot export-UUID ownership, …) | the EN event pilot pair is absent from the isolated DB (`pilot event #0/#155 … rows=0`) | 41 passed, 9 failed | 41 passed, 9 failed |
| `test-stage41-rest-language.php` | 37 assertions (REST `lang` collection/detail rows) | the same missing event fixtures, plus Polylang `curlang` warnings | 185 passed, 37 failed | 185 passed, 37 failed |

Neither touches the Cursos card, the theme files under change, or any file this
task modified.

## 13. Limitations

1. **Pagination and infinite scroll are not exercisable on this local site.** The
   local database has 8 published `course_provider` records, i.e. exactly one
   archive page: `/cursos/page/2/` returns `404` and `/cursos/` renders no
   `.conexao-pagination`, so `initInfiniteScroll()` correctly finds no next-page
   URL (`sentinel = 0`, cards `before = 8`, `after = 8`). Production renders
   `1 2`. What *is* proven: the server markup contract is covered by
   `test-cursos-infinite-scroll.php` (PASS) and the shared JS was not touched —
   `appendBatch()` imports the fetched grid's child nodes wholesale
   (`assets/js/main.js:2084-2093`), which are the same `.provider-card` nodes, so
   an appended card inherits exactly the CSS verified here. I did not fabricate a
   second page of providers, because that would be a content write.
2. **No production verification.** Production is WordPress.com; nothing was
   deployed and the live page was only *read* as a reference.
3. **The HTTP acceptance layer could not run; it is `BLOCKED` (fail closed, by
   design).** `./scripts/run-tests.sh --acceptance` refuses to send requests when
   the local server's database is not the isolated acceptance database:
   `BLOCKED: HTTP acceptance server database does not match CONEXAO_TEST_DB_NAME;
   no request was sent` (evidence `27-acceptance-blocked.txt`). I did not work
   around that guard, because it exists to protect the dev data. The route checks
   it would have performed were executed directly against the same local site
   with Playwright instead (§7, `17-functional-check-after.json`).
4. **The full aggregate `./scripts/run-tests.sh` was not run end-to-end.** Run
   here: the whole theme component (74 in-process suites), the script-contract
   layer (21 suites) and `./scripts/lint.sh`. Not run: the plugin suites (no
   plugin file changed) and the HTTP acceptance layer (see 3). CI is
   authoritative for the aggregate.
5. **Logo aspect-ratio coverage is limited by the data.** The local records
   provide a 1200×630 wordmark, 100×100 and 180×180 square marks and the 320×180
   placeholder; no 12:1 logo exists to screenshot, though the `contain` +
   `max-*: 100%` geometry is aspect-ratio independent.
6. **A pre-existing documentation drift was found and left alone**:
   `docs/frontend.md` line ~336 still says the manual "Carregar mais" button runs
   on `/cursos/`, while the archive was retagged to infinite scroll on
   2026-10-18. It is outside this change's scope; recorded here so the owner can
   correct it deliberately.

## 14. Evidence paths

`docs/evidence/2026-12-01-cursos-provider-cards/`

| File | Proves |
|---|---|
| `01`–`04` before/after PNG (light + dark, 1440px) | visual before/after of the card grid |
| `05`–`09` before/after PNG (430px, 320px, dark 430px) | mobile geometry and the dark logo plate |
| `10-after-en-1280.png` | the `/en/cursos/` card render |
| `11`/`12-measure-*.json` | full per-card measurement (18 renders each) |
| `13`/`14-measure-summary-*.txt` | the printed summaries quoted in §9 |
| `15-probe-cursos-cards.py`, `16-verify-cursos-cards-functional.py`, `22-verify-cursos-contrast.py` | the exact scripts that produced the numbers |
| `17-functional-check-after.json` | filters, external links, EN route, page-2 status |
| `18-lint-after.txt` | `lint: OK` with the PHPCS/PHPStan numbers |
| `19-preexisting-failures-proof.txt` | the two pre-existing failures, change stashed **and** applied |
| `20-theme-suite-final.txt` | the post-change theme component run (final tree) |
| `21-contrast-after.json` | computed colours and WCAG ratios |
| `23-failure-proof-heading-tag.txt` | the permanent gate failing on the original defect (29/4) and passing after the restore (33/0) |
| `24-other-archives-unaffected.json`, `25-verify-other-archives.py` | `/eventos/`, `/guias/`, `/blog/`, `/lazer/` grids unchanged (3 × 394.66px, 28px gap) |
| `26-script-contract-after.txt` | the final `--scripts` run: 21/21 suites, `ALL TESTS PASSED` |
| `27-acceptance-blocked.txt` | the acceptance layer's fail-closed `BLOCKED` result and the reason |

## 15. Documentation updated

| Document | Change |
|---|---|
| `docs/frontend.md` | new "Course-provider card (Cursos archive, 2026-12-01)" section: anatomy, logo plate (including the dark-mode light-plate rationale), two-line title area, clamped description, scoped grid, and the "do not tidy this line" regression note |
| `docs/themes/conexao-br-irlanda.md` | `provider-card.php` inventory row now records the category → title → paragraph → footer anatomy and points at the new gate |

No procedure moved; no other document restates these facts.

## 16. Rollback / recovery

`git checkout -- <the eight modified paths>` (or `git revert` once committed)
restores the previous template/CSS/asset/catalogue. There is no data, cache or
deploy state to reverse. Rollback is **not** a safe long-term option: the previous
template emits a malformed heading tag, so reverting re-introduces the broken
description structure and the empty paragraph.

## 17. Final status

**Final status: PASS WITH LIMITATION**

The change is complete and verified on the real local site at nine viewport
widths in both themes, the theme component and the script-contract layer are
green apart from two pre-existing, stash-proven failures, and the new permanent
gate was shown to fail on the original defect — the limitation being that
pagination/infinite scroll, the HTTP acceptance layer, the plugin suites and
production could not be exercised here (§13).




  plugin change, no release.
