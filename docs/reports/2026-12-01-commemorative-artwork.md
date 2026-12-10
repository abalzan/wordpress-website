# Report — Commemorative artwork for the four seasonal packages

| | |
|---|---|
| **Stage / task name** | Commemorative artwork: supplied 16:9 hero art for Easter, St Patrick's Day, Valentine's Day and Mother's Day |
| **Date** | 2026-12-01 |
| **Author / agent** | Cline (AI agent), at the repository owner's instruction |
| **Branch** | `feature/modern-editorial-redesign` (unchanged before and after) |
| **Start SHA** | `7280103a913d34008008bb134372e801cee014d3` |
| **Final SHA** | `7280103a913d34008008bb134372e801cee014d3` (no commit was made: none was authorised) |
| **Working tree at finish** | dirty, entirely by this task: 13 modified files, 4 new package art directories, the plan and the evidence directory |
| **Skills followed** | `wp-commemorative-event` (primary), `wp-frontend-perf`, `wp-testing`, `wp-update-docs` |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md` §0/§3/§8/§9, `docs/commemorative-events.md`, `docs/commemorative-content.md`, `docs/themes/conexao-br-irlanda.md`, `docs/plugins/conexao-commemorative.md` (contract only), `docs/testing.md`, `docs/frontend.md`, `.agents/skills/wp-commemorative-event/SKILL.md` |

## 1. Scope completed

The supplied artwork bundle (`dist/commemorative-artwork-final/`) is now the
homepage-hero artwork of the four **existing** seasonal experience packages, with
no new event, package, placement, route, CPT, meta key, endpoint, timer, scheduler
or dependency:

- four 832 × 467 WebP masters, four 640 × 359 WebP derivatives and the four PNG
  source masters copied into `assets/images/presentations/<package>/`;
- each package's `hero.php` renders the artwork as a real `<img>` with a
  two-candidate `srcset` (640 w, 832 w), an explicit `sizes`, intrinsic
  `width="832" height="467"`, `loading="lazy"`, `decoding="async"` and an accurate
  localised `alt` — no CSS background, no text baked into the image;
- the code-drawn signature motif (`motif.php`) stays in the band as a small
  `aria-hidden`, `focusable="false"` mark beside the kicker, so the package still
  draws its own identity and no existing a11y guarantee was dropped;
- the four package stylesheets gained the art column, the 16:9 image box, the motif
  mark, the mobile stack and a CTA line-break rule (see §4 and §10);
- the seven-field briefs (`docs/commemorative-content.md` §1.4–1.7) and the
  theme-internals map now describe the approved artwork, its derivatives, its
  alt-text rule and its 832 px ceiling;
- the theme `.pot` catalogue was regenerated with `./scripts/i18n-make-pot.sh`
  (the four alt strings are translatable copy, so the catalogue had to follow);
- the executable contract grew: the seasonal suite now asserts file existence,
  intrinsic dimensions, candidate widths, intrinsic attributes, the localised alt
  in both languages and the absence of any wider derivative.

## 2. Scope NOT completed

- **No event record was created or changed.** The band only appears when an event
  selects the package; that is editor data, not code, and creating it locally was
  not authorised.
- **No commit, push, deploy, activation or production change.**
- **No `pt_BR.po` / `en_US.po` translation work.** The new alt strings are used as
  their own msgids (`$ce_english ? __( EN ) : __( PT )`, the package's existing
  convention), so both languages already render correctly; the catalogues will pick
  the entries up on their next merge. Recorded here rather than silently assumed.
- **No new landing page, module or CTA** — the empty-landing-page rule (§3.7 of
  `docs/commemorative-content.md`) is untouched.
- **Christmas and Halloween were not touched**, and their artwork was not reused.

## 3. Files added / modified / deleted

| Path | Change | Note |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/assets/images/presentations/easter/{easter-hero-832.webp,easter-hero-640.webp,easter-hero-source.png}` | added | 832 × 467 · 640 × 359 · 832 × 467 |
| `…/presentations/st_patricks_day/{st-patricks-day-hero-832.webp,-640.webp,-source.png}` | added | same three-format set |
| `…/presentations/valentines_day/{valentines-day-hero-832.webp,-640.webp,-source.png}` | added | one image for both occasions |
| `…/presentations/mothers_day/{mothers-day-hero-832.webp,-640.webp,-source.png}` | added | one image for both Sundays |
| `template-parts/commemorative/{easter,st_patricks_day,valentines_day,mothers_day}/hero.php` | modified | `<img srcset>` + localised alt; motif demoted to the kicker mark |
| `assets/css/presentations/{easter,st_patricks_day,valentines_day,mothers_day}.css` | modified | art column, image box, motif mark, mobile stack, CTA wrap |
| `inc/commemorative-presentations.php` | modified | the four `assets` comments no longer claim "no image request" |
| `languages/conexao-br-irlanda.pot` | modified | regenerated (`./scripts/i18n-make-pot.sh conexao-br-irlanda`), never hand-edited |
| `tests/test-commemorative-seasonal-packages.php` | modified | artwork contract + one replaced text-alternative assertion |
| `docs/commemorative-content.md` | modified | §1.4–1.7 artwork clauses, §1 ceiling note, `_Last verified_` |
| `docs/themes/conexao-br-irlanda.md` | modified | package-content row, framework bullet, `_Last verified_` |
| `docs/plans/2026-12-01-commemorative-artwork.md` | added | the plan (from `docs/templates/plan.md`) |
| `docs/evidence/2026-12-01-commemorative-artwork/…` | added | bundle, rendered report, harness, screenshots |
| `docs/reports/2026-12-01-commemorative-artwork.md` | added | this report |

Counts: **4 art directories (12 files) + plan + report + evidence added, 13 files
modified, 0 deleted.** Every `wp-content/` change is inside the theme and inside the
four packages or their shared registry/test file; nothing outside the plan's list
changed.

`scripts/verify-permanent-gates.py` always writes its output to
`docs/evidence/<date>-stage-l/gate.json`. That tracked file belongs to the earlier
change recorded today, so it was **restored to its committed state** (`git checkout --`)
and this change's gate output was curated into
`docs/evidence/2026-12-01-commemorative-artwork/permanent-gates.json` instead. No
tracked evidence file of another stage was left modified.

## 4. Runtime impact

Yes, exactly one: **the four seasonal homepage bands now show the supplied
photograph instead of a thumbnail-sized drawing, and that photograph is a network
request.** Precisely:

- The `<img>` lives **inside** the placement content template, so it exists only
  when the dispatcher renders `homepage_hero` for that package. The zero-byte rule
  for ordinary routes is untouched (`commemorative_no_asset_without_event`,
  `commemorative_placement_assets` and `commemorative_single_package` all still
  pass). The landing-page exception was not widened.
- `loading="lazy"` + `decoding="async"` keep the band out of the LCP path; the site
  hero remains the LCP candidate.
- Intrinsic `width`/`height` reserve the 16:9 box, so the band cannot shift while
  the file arrives.
- No PHP behaviour changed: the four hero templates only add variables and markup;
  the dispatcher, resolver, scheduler, preview and cache paths are byte-identical.
- Copy, CTA destinations, scheduling and the event→package mapping are unchanged.

**Discovered and fixed while verifying** (both defects pre-date this change and were
exposed by the rendered check, not introduced by it — they are called out here rather
than silently carried):

1. The site's global `.btn { white-space: nowrap }` made Mother's Day's long default
   CTA ("Ver ideias para o Mothering Sunday") push the band 13 px past a 320 px
   viewport. The four packages now allow that label to wrap
   (`white-space: normal; max-width: 100%` on the package CTA only); no global button
   style was touched.
2. **Dark mode was unreadable in three of the four bands.** The package stylesheets
   flip their text tokens to light values under `:root[data-theme="dark"]`, but the
   band's surface either stayed a hardcoded ivory gradient (`easter`, `mothers_day`)
   or used `var(--ce-surface)` — which the dispatcher emits **inline on the placement
   wrapper** from the registry's light value, so no stylesheet declaration can win
   there (`valentines_day`). Result: light copy on a cream card. Each band now carries
   a literal dark surface (and an ink token for the title where `--ce-primary` was the
   text colour), following the pattern Easter already used for its gradient. See the
   `*-dark-390.png` screenshots in the evidence directory.

## 4a. Scope integrity

| Check | Result |
|---|---|
| No production write, deploy, upload or activation | **confirmed** — no production access of any kind |
| No production content, Polylang or database change | **confirmed** — no `wp_insert_post`, meta, option or term write in the diff; the only DB contact was the read-only in-process test layer against the pre-existing isolated clone `conexao_stage05_test_5bd9ece5c032` |
| Application behaviour change limited to the four seasonal bands | **confirmed** — `git status` touches only those packages, their registry comments, the theme `.pot`, one test and documentation |
| No Flutter/mobile repository accessed | **confirmed** |
| No `.env` or secret change | **confirmed** — `.conexao-test.env` untouched |

## 5. Content / data impact

**None.** No record, meta value, option, transient or term was created, updated or
deleted. The artwork is theme files. No content-writing step of the six-step
contract applies.

## 6. Polylang impact

**None.** PT records, slugs, URLs and identities are untouched; no translated
taxonomy or post type was written. The alt strings follow the packages' existing
convention — the two languages are written independently and selected with
`conexao_current_locale()`; the suite asserts that the Portuguese description never
appears in the English band. Completeness gate: not applicable (no new content).

## 7. Route / HTTP impact

**None.** No route, redirect, canonical, hreflang or sitemap behaviour changed. The
only new HTTP requests are the two artwork URLs, both theme-local
(`/wp-content/themes/conexao-br-irlanda/assets/images/presentations/…`), and both
conditional on the placement rendering.

## 8. Production actions

| Action | Performed? | Detail |
|---|---|---|
| Production write | **no** | |
| Deploy / upload | **no** | |
| Plugin activation | **no** | |
| Content or DB mutation | **no** | |

Production is WordPress.com (no SSH, no WP-CLI, no filesystem, no database). The
artwork reaches production only through the normal theme release ZIP, which is a
separate, authorised activity.


## 9. Verification commands and results

| Command | Exit | Result |
|---|---|---|
| `git rev-parse --abbrev-ref HEAD && git rev-parse HEAD && git status --porcelain && git stash list` | 0 | `feature/modern-editorial-redesign`, `7280103a…`, clean worktree, 9 stashes (before and after) |
| `CONEXAO_TEST_DB_NAME=conexao_stage05_test_5bd9ece5c032 ./scripts/run-tests.sh --php --only conexao-br-irlanda` (before the change) | 1 | 73 suites, 70 passed, 3 failed; **4483 assertions passed, 46 failed** |
| same command (after the change) | 1 | 73 suites, 70 passed, 3 failed; **4571 assertions passed, 46 failed** |
| `test-commemorative-seasonal-packages.php`, before → after | 0 | **163 → 251 assertions passed, 0 failed** |
| `./scripts/run-tests.sh --scripts` | 0 | **21 script-contract suites, 21 passed**, `ALL TESTS PASSED` |
| `./scripts/lint.sh` | 0 | PHP syntax clean, no new PHPCS violations, **PHPStan clean (264 files)** |
| `php scripts/generate-registry-docs.php --check` | 0 | `registry OK: 11 plugins validated, 20 generated regions current (zero writes)` |
| `CONEXAO_TEST_DB_NAME=… CONEXAO_TEST_DB_USER=conexao_test CONEXAO_TEST_SHARED_DB_NAME=wordpress python3 scripts/verify-permanent-gates.py` | 0 | **15 gates, 15 passed, 0 failed, 0 blocked; 259 assertions, 0 violations; AGGREGATE: PASS** |
| `python3 tests/scripts/verify-documentation-drift.py` | 0 | 17 passed, 0 failed, gate `documentation_drift` PASS |
| `python3 tests/scripts/verify-agent-governance.py` | 0 | 390 passed, 0 failed |
| `python3 docs/evidence/2026-12-01-commemorative-artwork/render-harness.py` | 0 | **28 rendered checks + 4 no-JS checks, 0 failures** |

### Numeric test results

In-process PHP (theme component): **73 suites, 70 passed, 3 failed; 4571 assertions
passed, 46 failed** — the same 3 suites and the same 46 assertions that fail on the
untouched baseline (see §11/§12). The change added **88 passing assertions** and
removed none.

### HTTP acceptance

`not run`. The acceptance layer requires the WordPress server itself to be
configured with the isolated clone; the running local server uses the shared
`wordpress` schema, so the runner would refuse the layer, and reconfiguring or
restarting it was not authorised. The change adds no route, redirect, canonical,
hreflang or sitemap behaviour, so no matrix row was added or changed.

### Static analysis

`./scripts/lint.sh` exit 0: `php -l` clean on every touched file, PHPCS reports no
new violations against the baseline, PHPStan reports no errors. CI remains
authoritative.

### Script-contract results

`./scripts/run-tests.sh --scripts`: **21 static suites, 21 passed, 0 failed** —
including `verify-i18n-freshness.py` (3 passed) **after** the catalogue was
regenerated by `./scripts/i18n-make-pot.sh conexao-br-irlanda`.

### Release / build results

`not in scope` — no release, artifact or deployment was produced.

## 10. Failure proofs / negative tests

| Proof | Result |
|---|---|
| The i18n freshness gate **can** fail on this change | It failed first (`conexao-br-irlanda.pot is older than …/inc/commemorative-presentations.php`), then passed after the catalogue was **regenerated with the documented script** — no hand-editing, no baseline change |
| The permanent-gate aggregate fails closed without its precondition | Run without the isolated-DB environment it exited 1 with 11 gates `fail` and `0 violations`; re-run with the documented isolated database it reported 15/15 pass. It refuses to claim green |
| The rendered check **can** fail on a real defect | First run: `mothers_day/mobile: horizontal overflow 333 > 320`. Traced to `.btn { white-space: nowrap }` + the long default CTA; fixed in the four packages; re-run clean |
| The rendered check found a second, unplanned defect | The dark-theme screenshots showed light copy on a cream card in `easter`, `valentines_day` and `mothers_day` (the inline `--ce-surface` token overriding the stylesheet's dark value). Fixed, re-rendered, and reviewed visually in `*-dark-390.png` |
| The rendered check's own measurement was wrong (corrected, not suppressed) | The first run also reported two “upscaled” failures that were an artefact of reading `naturalWidth` (the density-corrected slot for `w`-descriptor images). The check now reads the candidate width from `currentSrc` and multiplies the rendered width by the DPR |
| The artwork contract test fails when a file or candidate is missing | The new assertions compare `getimagesize()` output with 832 × 467 / 640 × 359 per file and assert both `srcset` candidates by name |


## 11. Regression comparison

| | Before | After |
|---|---|---|
| Failing in-process suites | 3 | 3 (identical list) |
| Failing assertion count | 46 | 46 (identical) |
| Failing script-contract | 0 | 0 |
| Failing acceptance assertions | not run (see §9) | not run |

The diff of the failing lists is **empty**; the only numeric change is +88 passing
assertions from the new artwork contract.

## 12. Known pre-existing failures

Three suites fail identically before and after this change, on this branch and in
this environment:

- `theme/conexao-br-irlanda/test-stage41-rest-language.php`
- `theme/conexao-br-irlanda/test-stage7-hero-sponsors.php`
  (`the single featured carousel is inside hero content, outside the background, and before Quick Access`)
- `theme/conexao-br-irlanda/test-stage32-bilingual.php`
  (`default collection contains the PT master`, `lang=xx -> 400`, …)

They are not commemorative-code failures, and none of the files they read was touched
by this change: the pre-change run of the same command produced the same three suites
and the same 46 failed assertions. Out of scope here.

## 13. Limitations

- **Live event dispatch was not exercised.** No `commemorative_event` record exists
  in the local database, the image ships no WP-CLI, and minting an administrator
  session for the signed preview was not authorised. The band was therefore rendered
  through the real dispatcher **in-process** and injected into the real page for the
  browser pass; the engine's own selection remains covered by the engine suites.
- **Chromium only.** WebKit/Safari and Firefox were unavailable here, so cross-engine
  rendering is `not tested`, not claimed.
- **The artwork is 832 px native.** Nothing renders it wider than 420 CSS px, so it
  is never upscaled; a hero that needed a natively larger image requires a regenerated
  master (documented in `docs/commemorative-content.md` §1).
- **`.po`/`.mo` were not re-merged.** The new alt strings are used as their own
  msgids, so both languages already render correctly; the catalogues will pick the
  entries up at their next merge.
- **The acceptance layer was not run** (§9).
- Local lint/PHPStan results are not CI.

## 14. Evidence paths

`docs/evidence/2026-12-01-commemorative-artwork/`:

| File | Proves |
|---|---|
| `band-bundle.json` | the eight real rendered bands (4 packages × PT/EN) and the 12 shipped files with byte size, intrinsic dimensions and MIME type |
| `render-report.json` | every rendered check: chosen candidate, rendered box, DPR, overflow counters, motif-mark and alt presence, plus the no-JS results and the failure list |
| `render-harness.py` | the reproducible harness, including what it proves and what it does not |
| `*-desktop-light.png`, `*-mobile-*.png`, `*-dark-390.png`, `*-nojs-375.png` | the curated visual record per package: desktop composition, 320 px mobile (light for two packages, dark for the two whose CSS breakpoint differs), dark theme at 390 px and the JavaScript-disabled render. The tablet, high-DPR and reduced-motion states were rendered and measured too — their numbers (chosen candidate 640 w at DPR 1, 832 w at DPR 2, rendered box, overflow counters) are in `render-report.json`; only the curated screenshots are kept |
| `nojs-*.html` | the CSS-inlined harness used for the JavaScript-disabled pass |
| `permanent-gates.json` | the 15-gate permanent invariant run (259 assertions, 0 violations, PASS) |

## 15. Documentation updated

| Document | Change |
|---|---|
| `docs/commemorative-content.md` | §1.4–1.7 “Signature motif” now document the approved artwork, its derivatives, the alt rule and the 832 px ceiling; a §1 note states the ceiling once; `_Last verified_` refreshed |
| `docs/themes/conexao-br-irlanda.md` | package-content row + a framework bullet describing the `<img srcset>` contract, the 420 px cap and the drawn kicker mark; `_Last verified_` refreshed |
| `docs/plans/2026-12-01-commemorative-artwork.md` | the task plan, copied from `docs/templates/plan.md` |
| `docs/reports/2026-12-01-commemorative-artwork.md` | this report, copied from `docs/templates/report.md` |

No procedure moved out of a document, so the §15 move table is empty by design.
`AGENTS.md`, `docs/commemorative-events.md`, `plugins.json` and the generated registry
regions are unchanged — no plugin, package, placement or route fact changed.

## 16. Rollback / recovery

1. `git restore` the modified files (four `hero.php`, four package stylesheets, the
   registry comments, the theme `.pot`, the seasonal suite, the two documents).
2. Delete the four art directories and the plan/report/evidence directories. No data,
   option, transient or production state is involved, so rollback is complete the
   moment those files are gone.
3. The supplied bundle in `dist/commemorative-artwork-final/` is untouched and remains
   the source for a retry.

Rollback does **not** cover: an editor-created `commemorative_event` record (none was
created here), the `.pot` regeneration (regenerate rather than reverting by hand), or a
release already published.

## 17. Final status

**Final status: `PASS WITH LIMITATION`** — every executable gate this environment
supports passed with real numbers (73-suite theme layer against an unchanged 3-suite
pre-existing baseline, 15/15 permanent invariant gates with 259 assertions, 21/21
script-contract suites, lint clean, 28 rendered checks and 4 no-JS checks clean, in light, dark, reduced-motion and no-JS states), but
live event-driven dispatch, the HTTP acceptance layer and non-Chromium browsers could
not be exercised here (§13), and the artwork remains an 832 px native master by design.

_Last verified: 2026-12-01 by the commemorative artwork implementation._

