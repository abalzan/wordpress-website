# Report — Jobs landing three-column opportunities grid (`/empregos/`)

| | |
|---|---|
| **Stage / task name** | Restore the three-column card layout on the Jobs page |
| **Date** | 2026-12-02 |
| **Author / agent** | Cline (AI agent), for the repository owner |
| **Branch** | `feature/modern-editorial-redesign` |
| **Start SHA** | `742081072e83615aee2ef3ca03eb285642c19b9c` |
| **Final SHA** | working tree (uncommitted — left for review; nothing outside the files below) |
| **Working tree at finish** | dirty — `main.css`, two docs, the new suite, and `docs/evidence/2026-12-02-empregos-opportunities-grid/` |
| **Skills followed** | `wp-repository`, `wp-frontend-perf`, `wp-write-in-process-test`, `wp-update-docs` |
| **Follow-up** | Same day, same request: the "Onde procurar emprego" band got the same three-column contract (§1a) |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md`, `docs/frontend.md`, `docs/themes/conexao-br-irlanda.md`, `docs/routing.md`, `docs/testing.md` |

## 1. Scope completed

A layout correction, CSS-only, on the Jobs landing page:

- the recruitment-agency / public-sector / permit-history cards now render
  **three per row on desktop**, two on tablet, one on mobile;
- the card design, the filters, the result count and pagination are untouched,
  and so are the page's remaining sections (heading, intro, Instagram CTA,
  safety notice, permit information);
- the "Onde procurar emprego" band on the same page received the **same**
  column contract in an immediate follow-up at the owner's request (§1a);
- the change is **scoped** to the Jobs directory grid — the shared
  `.events-grid` rule was not modified, so `/cursos/`, `/eventos/`, `/guias/`,
  `/blog/` and `/lazer/` keep their grids (measured identical before/after);
- a permanent in-process gate (`tests/test-empregos-opportunities-grid.php`)
  pins the column contract, the scoping and the untouched card design.

### Root cause of the incorrect column layout

1. `/empregos/` is a **static page** (`page-empregos.php`), not a CPT archive, so
   `archive.php` never adds its `.events-page` / `.courses-page` /
   `.leisure-page` scope classes. The page had **no page-scoped grid rule at
   all**.
2. The directory still reuses the shared `.events-grid` wrapper
   (`<div class="events-grid empregos-opportunities-grid" …>` in
   `template-parts/employment-opportunities.php`).
3. `main.css` declares `.events-grid` as three columns, but **`editorial.css`
   loads after it** (`inc/assets.php`: `conexao-editorial` depends on
   `conexao-dark-mode`, which depends on `conexao-main`) and re-declares
   `.events-grid` as `repeat(2, minmax(0, 1fr))` (line 1737) plus a
   single-column collapse at 1024px (line 2324). Equal specificity, later
   sheet → the editorial rule won on every route.
4. `/cursos/` already had its own higher-specificity override
   (`.courses-page .events-grid`); the Jobs directory had no equivalent, so it
   fell through to the shared two-column rule. Measured before the change at
   1440px: `grid-template-columns: 606px 606px`.

## 1a. Follow-up (same request, same day): the "Onde procurar emprego" band

The owner then asked for the same treatment on the band rendered **above** the
directory on the same page (`template-parts/job-resources.php` →
`<section class="empregos-job-resources">` / `.events-grid empregos-job-resources-grid`).

**Same root cause, same fix shape.** The band reuses the shared `.events-grid`
wrapper and had no page-scoped rule, so `editorial.css` gave it 2 columns
(3rd card wrapping onto a second row) at ≥1024px and 1 column below — measured
before: `1440px = 2 col`, `1199px = 2 col`, `1024px = 1 col`, `768px = 1 col`.
The site's live reference shows the three resources side by side.

Added to `main.css`, next to the band's existing card rules:

```css
.empregos-job-resources .events-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: clamp(20px, 2vw, 28px);
  align-items: stretch;
}
@media (max-width: 1199px) { … repeat(2, minmax(0, 1fr)) … }
@media (max-width: 768px)  { … minmax(0, 1fr); gap: 20px … }
```

Deliberately identical numbers to the directory so the two sections read as one
system (at 1440px both compute 395px tracks / 28px gap). The band's equal-height
rules (`.empregos-job-resources .event-card` / `.event-card-body` /
`.event-card-cta`) already existed and were not touched, so the three banners,
titles, descriptions and "Acessar" CTAs align row by row.

After (`12-band-after.json`): 3 columns at 1200/1280/1440px (368/394/395px
tracks), 2 at 769–1199px, 1 at ≤768px, no horizontal scroll, no card overflow,
PT and EN identical.

The homepage's compact preview is a **different** grid (`.jobs-home-grid`,
rendered by `job-resources-preview.php` inside the homepage's `.section--jobs`)
and was not touched — measured 3 columns at 1440px before and after, and the new
selectors cannot match it (the homepage renders no `.empregos-job-resources`
ancestor). The gate now asserts that boundary explicitly.


Nothing from the request was dropped. Two deliberate, documented choices:

- **The 768px boundary stays single-column.** The request's table names
  768–1199px as two-up; the repository's design system documents 768px as the
  mobile threshold where archive grids are already single column
  (`docs/frontend.md` §breakpoints). The two-up range is therefore
  **769–1199px** (measured: 769px and 800px = 2 columns), matching
  `.courses-page .events-grid` exactly. The request explicitly allowed adapting
  the breakpoints to the design system.
- **No production comparison was driven.** The live page was not browsed or
  fetched: the harness refuses a production base URL and this task carried no
  production authorisation. The three-column target comes from the request.

## 3. Files added / modified / deleted

| Path | Change | Note |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/assets/css/main.css` | modified | Two scoped column contracts: the directory (`.empregos-opportunities .events-grid`) and the "Onde procurar emprego" band (`.empregos-job-resources .events-grid`). No global grid changed |
| `wp-content/themes/conexao-br-irlanda/tests/test-empregos-opportunities-grid.php` | added | New permanent gate, **57** assertions (directory + band + scope boundaries), source-level only |
| `docs/frontend.md` | modified | New "Jobs directory grid (`/empregos/`)" subsection beside the Cursos grid contract |
| `docs/themes/conexao-br-irlanda.md` | modified | The `employment-opportunities.php` row now names the column contract and the gate |
| `docs/evidence/2026-12-02-empregos-opportunities-grid/` | added | Measurement scripts, before/after JSON, screenshots, suite logs (§14) |
| `docs/reports/2026-12-02-empregos-opportunities-grid.md` | added | This report |

**4 added (2 files + report + evidence directory), 3 modified, 0 deleted.**
Inside `wp-content/`: one CSS block and one new test file. Nothing else.

## 4. Runtime impact

Yes — one presentational change on `/empregos/` and `/en/empregos/`: the
directory grid's column count. No template, query, filter, ordering, copy or
data change. The CSS rule is layout-only (no colour, background, border, radius,
font, padding or shadow declaration; no `!important`; no fixed widths) and the
computed light/dark paint of the card, its title, both pills and its CTA is
byte-identical before and after (`01-before.json` vs `02-after.json`, `themes`
section equal).

## 4a. Scope integrity

| Check | Result |
|---|---|
| No production write, deploy, upload or activation | confirmed — no production request was made |
| No production content, Polylang or database change | confirmed — no importer, migration or seed was run |
| No application behaviour change (`wp-content/` diff is empty) | **not applicable** — this IS a `wp-content/` theme change (CSS + a test file); explained in §4 |
| No Flutter/mobile repository accessed | confirmed |
| No `.env` or secret change | confirmed — the sanctioned test wrapper copied and removed its own credential file; nothing persisted |

## 5. Content / data impact

None. `git status` lists no content, option or database file. The test suites
that mutate fixtures (`test-course-provider-card-structure.php`) ran inside the
isolated test database, as designed; the live local site was only read.

## 6. Polylang impact

None. No record created, updated or deleted; PT content and slugs untouched;
EN page `/en/empregos/` renders the same template and the same translated
labels (asserted: the EN grid measures identically at every width).

## 7. Route / HTTP impact

No route, redirect, canonical, hreflang, sitemap or REST change. `/empregos/`
and `/en/empregos/` answer 200 with unchanged canonical/hreflang pairs (proven
by `verify-bilingual-journeys-browser.py`, 163/163).

## 8. Production actions

| Action | Performed? | Detail |
|---|---|---|
| Production write | **no** | |
| Deploy / upload | **no** | |
| Plugin activation | **no** | |
| Content or DB mutation | **no** | |

## 9. Verification commands and results

| Command | Exit | Result |
|---|---|---|
| `./scripts/lint.sh` | 0 | PHP syntax clean, no new PHPCS violations, PHPStan clean |
| `./scripts/run-tests.sh --php --only conexao-br-irlanda` | 1 | 77 suites: **75 passed, 2 failed**; **4736 assertions passed, 46 failed**. Both failures pre-existing (§12); the new suite passed 34/34 (later extended to **57/57** with the band contract, `15-gate-band.txt`) |
| `python3 docs/evidence/…/measure.py --label before/after` | 0 | Computed grid tracks at 9 widths, PT + EN, plus regression routes and both themes |
| `python3 docs/evidence/…/verify-filters-pagination.py` | 0 | **10 checks passed, 0 failed** (filters, chips, pagination, filtered pagination, PT + EN) |
| `python3 tests/browser/verify-bilingual-journeys-browser.py` | 0 | **163 passed, 0 failed** (PT + EN journeys, jobs filter click, no overflow at 1440/390) |
| Negative control on the new gate (3→2 columns) | 1 | **33 passed, 1 failed** — the gate names the broken rule (§10) |
| `./scripts/run-tests.sh --scripts` | 1 | 21 static suites: **20 passed, 1 failed** — pre-existing i18n freshness (§12) |

### Numeric test results

In-process PHP: **77 suites total, 75 passed, 2 failed**; **4736 assertions
passed, 46 failed** — both failing suites are pre-existing and fail with the
identical assertion counts recorded on this branch on 2026-12-01 (§12).

The new gate alone: **34 passed, 0 failed**.

### HTTP acceptance

Not run as an acceptance matrix (the change is CSS-only and the matrices assert
server-rendered markup, which is unchanged). The request-visible behaviour was
instead proven in a real browser: `verify-filters-pagination.py`
(**10/10**) and `verify-bilingual-journeys-browser.py` (**163/163**).

### Static analysis

`./scripts/lint.sh` — `lint: OK (syntax clean, no new PHPCS violations, PHPStan
clean)` (`08-lint.txt`).

### Script-contract results

`./scripts/run-tests.sh --scripts`: **21 static suites, 20 passed, 1 failed**
(`verify-i18n-freshness.py`, pre-existing — §12). No PHP-backed script check was
in scope.

### Release / build results

Not in scope — no artifact, plugin or version changed.

## 10. Failure proofs / negative tests

| Proof | Result |
|---|---|
| Temporarily changed the scoped desktop rule from `repeat(3, …)` to `repeat(2, …)` in `main.css`, then ran the new gate | exit **1**, `33 passed, 1 failed`, `FAIL: three equal columns with minmax(0, 1fr) tracks` (`10-negative-control.txt`). `main.css` was restored byte-identically (`diff -q` clean) and the gate re-ran green 34/34 |
| The gate's scoping assertions | they also cover the shared `.events-grid` rules (main and editorial) and the sibling band, so a "fix" that edits the shared grid would fail them |
| `verify-filters-pagination.py` | every check asserts an observable URL/grid/count change, so a frozen or broken filter fails it (not a tautology: it clicks real links and compares card ids across pages) |
| Band negative control: `.empregos-job-resources .events-grid` changed from `repeat(3, …)` to `repeat(2, …)`, then the extended gate run | exit **1**, `56 passed, 1 failed`, `FAIL: the three resources sit three-up on desktop, minmax(0, 1fr) tracks` (`13-band-negative-control.txt`). `main.css` restored byte-identically and the gate re-ran green 57/57 (`15-gate-band.txt`) |

## 11. Regression comparison

Before vs after, same environment, same commands:

| | Before | After |
|---|---|---|
| Failing in-process suites (theme layer) | 2 — `test-stage41-rest-language.php` (185/37), `test-stage32-bilingual.php` (41/9) | 2 — identical suites, identical counts |
| Failing assertion count | 46 | 46 |
| Failing script-contract | 1 — `verify-i18n-freshness.py` | 1 — unchanged |
| Failing acceptance assertions | not run (n/a) | not run (n/a) |

The failing lists are identical; the diff is empty. Numeric grid comparison
(`03-columns-before-after.txt`):

| Viewport | Before (PT) | After (PT) | After (EN) |
|---|---|---|---|
| 320 / 360 / 390 / 430px | 1 col, 280–390px, gap 18px | 1 col, 280–390px, gap 20px | identical |
| 768px | 1 col, 728px | 1 col, 728px, gap 20px | identical |
| 769px / 800px | not measured (1 col) | 2 col, 351px / 366px, gap 20px | identical |
| 1024px | **1 col**, 976px | **2 col**, 478px, gap 20.48px | identical |
| 1199px | not measured (2 col) | 2 col, 564px, gap 23.98px | identical |
| 1200px | 2 col, 564px | **3 col**, 368px, gap 24px | identical |
| 1280px | 2 col, 603px | **3 col**, 394px, gap 25.6px | identical |
| 1440px | 2 col, 606px | **3 col**, 395px, gap 28px | identical |

Also measured and equal before/after: horizontal page scroll at every width
(**none**), card-content overflow (**none**), right-edge overflow (**none**),
the first grid of `/cursos/`, `/eventos/`, `/guias/`, `/blog/`, `/lazer/`,
`/apoiadores/` at 1440/1200/1024/768/390 (3/3/2/1/1 columns — unchanged), in the
original run the sibling band (unchanged then), and the light/dark computed card
paint.

The band's own before/after (later follow-up, `11-band-before.json` →
`12-band-after.json`):

| Viewport | Band before | Band after |
|---|---|---|
| 320 / 360 / 390 / 430px | 1 col | 1 col, 280–390px tracks, gap 20px |
| 768px | 1 col | 1 col, 728px, gap 20px |
| 769px / 800px | **1 col** | **2 col**, 351px / 366px |
| 1024px | **1 col**, 976px | **2 col**, 478px |
| 1199px | 2 col, 564px | 2 col, 564px |
| 1200px | 2 col, 564px | **3 col**, 368px, gap 24px |
| 1280px | 2 col, 603px | **3 col**, 394px, gap 25.6px |
| 1440px | 2 col, 606px | **3 col**, 395px, gap 28px |

No horizontal scroll and no card-content overflow at any width; PT and EN
measure identically; the homepage preview (`.jobs-home-grid`) stays 3 columns at
1440px.

## 12. Known pre-existing failures

| Failure | What it is | Proof it is not ours |
|---|---|---|
| `test-stage41-rest-language.php` — 185 passed, 37 failed | REST language contract against Polylang fixtures absent from the isolated DB (`Attempt to read property "locale" on null` from Polylang itself) | Identical counts recorded on this branch in `docs/evidence/2026-12-01-cursos-provider-cards/20-theme-suite-final.txt`. A CSS rule cannot affect it |
| `test-stage32-bilingual.php` — 41 passed, 9 failed | Same fixture condition | Identical 41/9 in the same recorded run |
| `verify-i18n-freshness.py` — `.pot` older than `front-page.php` by 2565s | mtime staleness introduced by commit `ff67932` ("restore the previous homepage presentation"), which touched `front-page.php` at 2026-12-01 21:55 without regenerating the catalogue (21:02) | `front-page.php` is not in this diff; neither is the `.pot`. Regenerating the catalogue would mix an unrelated i18n rollout into a layout fix, so it is left to its owner |

## 13. Limitations

- **No live-reference comparison in a browser.** Production (`conexaobr.ie`) was
  never contacted: the harness refuses a production base URL and this task
  authorised no production action. The "three columns" target is taken from the
  request; the local result was verified numerically and by screenshot
  (`06-after-*.png`).
- **768px renders one column by design** (site-wide mobile threshold). If the
  reference is two-up at exactly 768px, the rule would need `767px` — a
  deliberate one-breakpoint deviation from `docs/frontend.md` that this change
  did not take.
- **Only Chromium was measured.** No Firefox/WebKit run; the rule uses
  long-established CSS Grid features (`repeat()`, `minmax()`, `clamp()`) with no
  vendor-specific syntax.
- **No automated visual diff against the pre-change build**; the before state is
  captured numerically (`01-before.json`), taken before any file was touched.
- `./scripts/run-tests.sh` was **not** run as a single aggregate command (that
  would re-run every plugin layer and the HTTP matrices, none of which load this
  rule); the layers were run individually and are reported above.

## 14. Evidence paths

`docs/evidence/2026-12-02-empregos-opportunities-grid/`:

| File | Proves |
|---|---|
| `measure.py` | The reusable measurement harness (local-only guard) |
| `01-before.json` | The defect: 2 columns ≥1200px, 1 column ≤1024px, at all nine requested widths, PT + EN, plus the baseline archive grids and theme paint |
| `02-after.json` | The fix: 3 columns ≥1200px, 2 at 1024px, 1 ≤768px; no overflow; identical regression and theme sections |
| `03-columns-before-after.txt` | The human-readable before/after table and the equality proofs |
| `04-boundary-widths.json` | 769/800/1199/1200px boundary probe (two-up range, three-up start) |
| `05-filters-pagination.json` | 10 real-browser checks: filter click, chip removal, page 2, filtered page 2, PT + EN |
| `06-after-*.png` | Screenshots at 1440/1200/1024/800/390/320 plus dark-mode 1440 |
| `07-php-layer.txt` | The full theme PHP layer output (77 suites; new suite 34/34) |
| `08-lint.txt` | `scripts/lint.sh` output |
| `09-bilingual-journeys.txt` | The 163/163 bilingual browser run, jobs lines included |
| `10-negative-control.txt` | The gate failing when the directory contract is deliberately broken (exit 1) |
| `11-band-before.json` / `12-band-after.json` | The "Onde procurar emprego" band's own before/after at 12 widths, PT + EN, plus the directory grid measured in the same page load |
| `13-band-negative-control.txt` | The extended gate failing when the BAND contract is deliberately broken (exit 1) |
| `14-band-1440.png` / `14-band-1024.png` / `14-band-390.png` | The band after the fix, three-up desktop / two-up tablet / one-up mobile |
| `15-gate-band.txt` | The extended gate green at 57/57 |
| `band-measure.py` | The band's focused measurement harness |
| `capture.py`, `verify-filters-pagination.py` | The screenshot and interaction harnesses |

## 15. Documentation updated

| Document | Change |
|---|---|
| `docs/frontend.md` | "Jobs landing grids (`/empregos/`)" subsection: the static-page root cause, both grids and their scopes, the three breakpoints, the shared 395px/28px result at 1440px, and the "never edit the shared rule" rule |
| `docs/themes/conexao-br-irlanda.md` | The `employment-opportunities.php` **and** `job-resources.php` rows now state their column contract and name the gate |

No procedure moved out of a document into a skill.

## 16. Rollback / recovery

Revert the two `wp-content/` changes (`git checkout -- wp-content/themes/conexao-br-irlanda/assets/css/main.css`
and delete the new test file). The page returns to the shared editorial
two-column grid immediately — the rule is additive and scoped, with no data,
template or option to unwind. Rollback does **not** cover the pre-existing
failures in §12 (they exist either way).

## 17. Final status

**Final status: PASS WITH LIMITATION**

The layout correction is complete and verified with real numbers on the local
stack (57/57 extended gate, 163/163 bilingual browser journeys, 10/10
filter/pagination checks, exact before/after grid measurements for **both**
/empregos/ grids, lint clean), but two limitations are stated in §13: no browser
comparison against the live production reference was performed (no production
authorisation), and the aggregate `./scripts/run-tests.sh` was run layer-by-layer
rather than as one command. The pre-existing failures in §12 are unchanged by
this work.

_Last verified: 2026-12-02 by the Jobs three-column layout correction._

Inside `wp-content/`: one CSS block and one new test file. Nothing else.
