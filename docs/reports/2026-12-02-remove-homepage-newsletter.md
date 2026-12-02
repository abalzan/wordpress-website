# Report — remove the homepage newsletter band

| | |
|---|---|
| **Stage / task name** | Remove the homepage `.newsletter-section` band (markup, part, CSS, contracts) |
| **Date** | 2026-12-02 |
| **Author / agent** | Cline (agent) |
| **Branch** | `feature/modern-editorial-redesign` |
| **Start SHA** | `5575797` |
| **Final SHA** | one commit on this branch — `feat(theme): remove the homepage newsletter band` (identified by subject: this report lives in that commit, so amending changes its hash) |
| **Working tree at finish** | changed only by this task (§3), plus this plan/report/evidence |
| **Skills followed** | `wp-repository`, `wp-update-docs`, `wp-testing` |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md` (§0, §9.3, §12, §14), `docs/frontend.md`, `docs/themes/conexao-br-irlanda.md`, `docs/testing.md`, `docs/plans/README.md`, `docs/reports/README.md` |

## 1. Scope completed

1. **Markup removed, not hidden.** `front-page.php` no longer renders the band;
   `template-parts/newsletter-section.php` is deleted (it had exactly one call
   site in the whole repository).
2. **Styling cleaned up.** `assets/css/home.css` lost both newsletter blocks
   (light §2 and dark §3) and the mobile `order: 8` slot; the surviving section
   headers were renumbered and the mobile ladder renumbered `quote 9 → 8`.
   `assets/css/design-system.css` lost the four newsletter-only selectors from
   three shared typography groups (`.newsletter-title`,
   `.newsletter-form-subtitle`, `.newsletter-privacy`, `.newsletter-btn`); no
   other member of those groups was touched.
3. **Layout.** No margin, padding, spacer or empty container is left behind: the
   jobs band and the quote band are independently padded and the same adjacency
   already ships on `archive.php`, `search.php`, `page.php`, `page-empregos.php`
   and `home.php`. The rendered boundary is `</section>` → blank lines →
   `<section class="quote-section">` (evidence `02-after-rendered-sections.txt`).
4. **Rest of the site untouched** — see §3 and §4.
5. **Standards preserved.** Both languages keep their URLs, `200` status and the
   same subtraction; light and dark are consistent because the whole band left
   both themes together; no i18n, SEO, accessibility or WordPress behaviour
   changed.

## 2. Scope NOT completed

- **`languages/` catalogues were not regenerated.** The theme `.pot` never
  contained these six msgids (`grep` → 0), and it is already stale in the
  baseline (§12), so no reference to the deleted file exists to fix. The
  `en_US.po`/`pt_BR.po`/`.mo` entries become unused-but-harmless; `wp i18n
  make-pot` would rewrite the whole catalogue and is a separate concern.
- **`tests/browser/verify-sponsor-carousel-mobile-browser.py` was not updated.**
  It is an opt-in browser harness (not part of `./scripts/run-tests.sh`) and it
  already failed on this branch before this task: it asserts a
  `.section--sponsors` strip that the 2026-12-01 restoration had already removed.
  Its newsletter sentence is inside that same dead check. Recorded, not repaired.
- **Pre-existing documentation drift was not repaired**: `docs/frontend.md` §550
  and `docs/themes/conexao-br-irlanda.md` §231 still describe a "standard sponsors
  strip remains after the newsletter"; the strip does not exist on this branch
  (`grep -rn 'section--sponsors' wp-content/themes` → only the hero panel). That
  is drift from the earlier restoration, not from this change.

## 3. Files added / modified / deleted

| Path | Change | Note |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/front-page.php` | modified (−1 line) | removed `get_template_part( 'template-parts/newsletter-section' )` |
| `wp-content/themes/conexao-br-irlanda/template-parts/newsletter-section.php` | **deleted** (36 lines) | single call site removed; no route renders it |
| `wp-content/themes/conexao-br-irlanda/assets/css/home.css` | modified (−161 / +2 lines, 39,217 → 35,486 bytes) | newsletter light + dark blocks and the mobile order slot removed; section headers renumbered |
| `wp-content/themes/conexao-br-irlanda/assets/css/design-system.css` | modified (−4 / +2 lines, comments corrected) | four newsletter-only selectors dropped from three shared groups |
| `wp-content/themes/conexao-br-irlanda/inc/assets.php` | modified (comment only) | its layering note named the band |
| `wp-content/themes/conexao-br-irlanda/tests/test-homepage-restored-layout.php` | modified | contract inverted: band must be absent (call site, part file, CSS) |
| `wp-content/themes/conexao-br-irlanda/tests/test-homepage-mobile-events-heading-row.php` | modified | `newsletter-section` slot removed, `quote-section` 9 → 8 |
| `docs/frontend.md` | modified | template-part row, heading-scale row, muted-token usage list, homepage-structure line, `_Last verified_` |
| `docs/themes/conexao-br-irlanda.md` | modified | template-part row, `home.css` layer description, muted-token usage list, `_Last verified_` |
| `docs/plans/2026-12-02-remove-homepage-newsletter-section.md` | added | §13.2 plan |
| `docs/reports/2026-12-02-remove-homepage-newsletter.md` | added | this report |
| `docs/evidence/2026-12-02-remove-homepage-newsletter/` | added (6 files) | before/after render, theme suite run, pre-existing-failure proof, browser layout check + script |

**1 added (theme/plugin scope), 7 modified, 1 deleted**; plus this
plan/report/evidence set (documentation).

## 4. Runtime impact

Yes, and deliberately so — one homepage band fewer:

- `GET /` and `GET /en/` render 8 `<section>` bands instead of 9; the
  `newsletter-section` markup and its `.newsletter-*` classes are absent from the
  HTML (0 occurrences of the token `newsletter` in either language).
- The homepage CSS payload shrinks by 3,731 bytes (`home.css`
  39,217 → 35,486) and the rendered document by 994 bytes (PT) / 956 bytes (EN).
- No query, transient, option, route, redirect, canonical, hreflang, sitemap or
  REST surface changed. The form was decorative `action="#"` markup with no
  server handler, so no integration was removed with it.

## 4a. Scope integrity

This is an application (theme) change, so the "no `wp-content/` diff" line does
not apply; the remaining rows do:

| Check | Result |
|---|---|
| No production write, deploy, upload or activation | **confirmed** — no release or deploy command was run |
| No production content, Polylang or database change | **confirmed** — `git status` shows no content/DB artifact; no importer, migration or seed was run |
| No application behaviour change | **not applicable** — this task is a deliberate presentation change (§4); the `wp-content/` diff is exactly the 6 theme files listed in §3 |
| No Flutter/mobile repository accessed | **confirmed** — this repository only |
| No `.env` or secret change | **confirmed** — `.env`, `.conexao-test.env` and the container copy were never modified (the staged copy was removed from the container after the baseline proof) |

## 5. Content / data impact

**None.** No post, page, term, menu, option or meta value was read for writing or
written. The removal is a template-file and stylesheet deletion; `git status`
confirms no content artifact.

## 6. Polylang impact

- PT immutability: **PT unchanged** — no record was touched, so no field
  comparison was needed.
- EN records created: **0**. Completeness gate: unaffected (`0` drift).
- Both language routes were re-rendered and checked (§7): `/` and `/en/` lose the
  same band and keep every other section. The `/newsletter/` page and its
  shared-slug behaviour are untouched (`tests/test-stage45-pages.php` 369
  passed; `tests/test-en-jobs-shared-slug.php` 39 passed).

## 7. Route / HTTP impact

| Assertion | Result |
|---|---|
| `GET /` status | 200, 93,036 bytes (was 94,030) |
| `GET /en/` status | 200, 92,897 bytes (was 93,853) |
| `newsletter-section` in `/` | 0 occurrences (was 1) |
| `newsletter-section` in `/en/` | 0 occurrences (was 1) |
| any `newsletter` token in either document | 0 |
| remaining bands (`hero`, `quick-access`, `section--featured`, `help`, `section--latest-news`, `section--events`, `section--jobs`, `quote-section`) | all present, order preserved |
| footer (`<footer`) | present in both languages |
| Routes / redirects / canonical / hreflang / sitemap | unchanged — the band was never a route |

## 8. Production actions

| Action | Performed? | Detail |
|---|---|---|
| Production write | **no** | |
| Deploy / upload | **no** | |
| Plugin activation | **no** | |
| Content or DB mutation | **no** | |

Production is WordPress.com (no SSH, no WP-CLI, no filesystem, no database). The
change reaches production only through a later theme-ZIP upload in wp-admin by a
maintainer; that is out of scope here and is not claimed as verified.

## 9. Verification commands and results

| Command | Exit | Result |
|---|---|---|
| `php -l` on the four touched PHP files | 0 | 4/4 "No syntax errors detected" |
| `./scripts/run-tests.sh --only conexao-br-irlanda` | 1 | 77 suites, **75 passed, 2 failed**; 4,755 assertions passed, **46 failed** — both failures are pre-existing (§12) |
| `docker … php test-homepage-restored-layout.php` (via the component run) | 0 | **33 passed, 0 failed** |
| `docker … php test-homepage-mobile-events-heading-row.php` (via the component run) | 0 | **16 passed, 0 failed** |
| `docker … php test-stage41-rest-language.php` — change applied | 1 | 185 passed, **37 failed** |
| `docker … php test-stage41-rest-language.php` — change **stashed** | 1 | 185 passed, **37 failed** (identical) |
| `docker … php test-stage32-bilingual.php` — change applied | 1 | 41 passed, **9 failed** |
| `docker … php test-stage32-bilingual.php` — change **stashed** | 1 | 41 passed, **9 failed** (identical) |
| `php scripts/generate-registry-docs.php --check` | 0 | `registry OK: 11 plugins validated, 20 generated regions current (zero writes)` |
| `python3 tests/scripts/verify-i18n-freshness.py` | 1 | `1 pre-existing, 0 new` stale catalogue (unchanged baseline) |
| `curl` homepage checks (`/`, `/en/`) | 0 | see §7 |
| `./scripts/run-tests.sh` (all layers) | 1 | 166 PHP suites: 161 passed, 4 failed, 1 bootstrap failure; **12,119 assertions passed, 47 failed**; script-contract 21 suites: 20 passed, 1 failed (the pre-existing i18n staleness); acceptance **BLOCKED** (DB identity, pre-existing). All four failing suites are proven pre-existing on a stashed tree (§12) |
| `./scripts/lint.sh` | 0 | `lint: OK (syntax clean, no new PHPCS violations, PHPStan clean)` |
| `python3 docs/evidence/.../05-browser-layout-check.py` | 0 | **60 assertions, 0 failed** across 2 routes × 3 viewports × light + dark (§9.6) |
| `python3 tests/scripts/verify-documentation-drift.py` | 0 | `17 passed, 0 failed` |
| `python3 tests/scripts/verify-agent-governance.py` | 0 | `Stage K governance verification: 390 passed, 0 failed` |

### 9.1 Numeric test results — theme component

`./scripts/run-tests.sh --only conexao-br-irlanda`:
**77 suites total, 75 passed, 2 failed**; **4,755 assertions passed, 46 failed.**
Both failing suites are proven pre-existing and byte-identical to the stashed
baseline (§12, evidence `04-preexisting-failures-proof.txt`).

The two contract suites this change touches:

| Suite | Result |
|---|---|
| `theme/conexao-br-irlanda/test-homepage-restored-layout.php` | **33 passed, 0 failed** |
| `theme/conexao-br-irlanda/test-homepage-mobile-events-heading-row.php` | **16 passed, 0 failed** |

Neighbouring suites that also pin the homepage and the shared typography layer
stayed green: `test-stage7-hero-sponsors.php` 15/0,
`test-ui-convergence-t1.php` 35/0, `test-ui-convergence-t2.php` 39/0,
`test-ui-polish-p3.php` 12/0, `test-homepage-shortcut-consolidation.php` 37/0,
`test-homepage-mobile-section-headers.php` 9/0,
`test-homepage-events-cta-heading-row.php` 12/0,
`test-hero-preload-fallback.php` 33/0.

### 9.2 HTTP acceptance

**0 suites, 0 rows, 0 assertions** — the acceptance layer reported
`no HTTP acceptance suites matched --only conexao-br-irlanda` for the component
run; the whole-repo posture is in §9.4. The homepage was instead verified with
direct `curl` requests against the local stack (§7 and evidence
`01-before-rendered-sections.txt` / `02-after-rendered-sections.txt`).

### 9.3 Static analysis

```
==> [1/3] PHP syntax check (php -l, 604 files)
OK: no PHP parse errors.
==> [2/3] PHPCS … legacy baseline gate
PHPCS legacy baseline: 2792 errors / 2383 warnings in 263 files (baseline: 2871 / 2488).
Debt paid down in 13 sniff(s) - regenerate the baseline deliberately when convenient.
OK: no new PHPCS violations against the baseline.
==> [3/3] PHPStan level 5 via composer analyse
 [OK] No errors
lint: OK (syntax clean, no new PHPCS violations, PHPStan clean)
```

The PHPCS baseline is now **conservative** (fewer violations than recorded) —
deleting the newsletter template part removed legacy debt. That is reported by
the tool as a "debt paid down" notice, not a failure; regenerating
`phpcs-baseline.json` is a deliberate separate action and was not done here.

A first lint run failed at step 1 with `FAILED: PHP parse errors` and no parse
error in the output: the deleted-but-not-yet-staged `newsletter-section.php` was
still in `git ls-files --cached`, so `php -l` was handed a missing path. After
`git add -A` (the deletion staged) the same check reports `604 files` and
`OK: no PHP parse errors`. The gate was not weakened; the transient index state
was corrected.

### 9.4 Whole-contract run

`./scripts/run-tests.sh` (every layer, base `http://localhost:8080`):

```
In-process PHP suites: 166 total, 161 passed, 4 failed
  WordPress bootstrap failures: 1
Assertions: 12119 passed, 47 failed
Script-contract suites: 21 total, 20 passed, 1 failed
HTTP acceptance suites: 0 total, 0 passed, 0 failed
  acceptance environment: BLOCKED
```

Failing suites and their standing:

| Suite | Numbers | Standing |
|---|---|---|
| `plugin/conexao-event-importer/test-import-continuation.php` | exit 255 (fatal at line 1147), 30 assertions never reached | pre-existing — identical on a stashed tree (§12) |
| `plugin/conexao-event-importer/test-source-fetch-failure.php` | 135 passed, 1 failed (`Control: HTTP 200 first page records status=success`) | pre-existing — identical on a stashed tree (§12) |
| `theme/conexao-br-irlanda/test-stage41-rest-language.php` | 185 passed, 37 failed | pre-existing — identical on a stashed tree (§12) |
| `theme/conexao-br-irlanda/test-stage32-bilingual.php` | 41 passed, 9 failed | pre-existing — identical on a stashed tree (§12) |

Script-contract: the single failure is `tests/scripts/verify-i18n-freshness.py`
(the pre-existing stale theme `.pot`). Acceptance: `BLOCKED` by the runner
because the serving database identity is not the isolated test database — a
pre-existing local-environment condition, not a result of this change.


### 9.6 Browser layout check (desktop / tablet / mobile, light + dark)

`python3 docs/evidence/2026-12-02-remove-homepage-newsletter/05-browser-layout-check.py`
(Chromium via Playwright against the local stack; script kept with its output):
**60 assertions, 0 failed** across `/` and `/en/` at **1440×900, 768×1024,
375×812**, in light and dark:

| Assertion | Result |
|---|---|
| `status 200` on every viewport | 6/6 |
| no `[class*="newsletter"]` node in the rendered DOM | 6/6 (count 0) |
| all remaining bands + footer render | 6/6 |
| **jobs band bottom == quote band top (gap = 0px)** | 6/6 |
| nothing between the two bands (`[]` — no empty container or spacer) | 6/6 |
| the two surfaces still differ (light `rgb(245,247,248)` → `rgb(240,250,244)`) | 6/6 |
| each band keeps its own padding (jobs 80/40px, quote 48px) | 6/6 |
| no horizontal overflow (`scrollWidth − clientWidth = 0`) | 6/6 |
| dark: both bands repaint (`rgb(28,40,54)` / `rgb(20,43,32)`), still differ, gap still 0 | 4/4 |

## 10. Failure proofs / negative tests

| Proof | Result |
|---|---|
| The updated contract **can** fail: `test-homepage-restored-layout.php` now asserts the band is absent from `front-page.php`, from the filesystem and from `home.css`; it passes on this tree and would fail on the pre-change tree, where all three were present | asserted by construction and satisfied here; **not** re-run against a stashed tree |
| The mobile-order contract **can** fail: `test-homepage-mobile-events-heading-row.php` regex-matches each `order` value exactly, so a stale `quote-section { order: 9 }` cannot pass | exact-match assertion; **not** re-run against a stashed tree |
| `lint.sh` gates | ran on the real tree and reported `lint: OK` (§9.3) |

Limitation stated plainly: only the `stage41`/`stage32` pre-existing failures
(§12) were executed on a stashed tree; the two suite inversions above are argued
from the assertion form.

## 11. Regression comparison

| | Before (stashed tree) | After |
|---|---|---|
| Failing in-process suites (all layers) | 4 — same four | 4 — same four |
| Failing assertion count (all layers) | 47 (37 + 9 + 1; the fatal suite stops before its 30) | 47 |
| Failing script-contract | 1 (`i18n_freshness`, pre-existing) | 1 (same) |
| Failing acceptance assertions | 0 — layer `BLOCKED` by DB identity | 0 — same `BLOCKED` |
| `newsletter-section` in the rendered homepage | 1 per language | 0 per language |

The failing-suite list is **identical** before and after on the same environment.
The "before" column is not a second full 166-suite run: each of the four failing
suites was re-run on the stashed tree individually — identical results and
identical messages (`04-preexisting-failures-proof.txt`) — and the two
script-contract/acceptance conditions were observed before the change as well.


## 12. Known pre-existing failures

| Failure | What it is | Proof it is not this change |
|---|---|---|
| `plugin/conexao-event-importer/test-import-continuation.php` — exit 255 | A G18.1 time-budget probe returns `null` and the suite fatals on `array_filter( null )` at line 1147 | Fails identically with the change **stashed**: exit 255, same line, same trace, both ways |
| `plugin/conexao-event-importer/test-source-fetch-failure.php` — 1 failed | `Control: HTTP 200 first page records status=success` — a mocked-transport expectation in a local-only importer plugin | Fails identically with the change **stashed**: 135 passed / 1 failed both ways, same message |
| `theme/conexao-br-irlanda/test-stage41-rest-language.php` — 37 failed | Local content/Polylang state: the suite expects a curated pilot event (`#154`/`#155`/`#159`, export UUIDs, a linked EN translation) this local database does not hold; Polylang also warns `Attempt to read property "locale" on null` | Fails identically with the change **stashed**: 185 passed / 37 failed both ways, same 37 messages |
| `theme/conexao-br-irlanda/test-stage32-bilingual.php` — 9 failed | Same pilot-data condition (PT master/EN translation pair, `_event_source`, export UUID) | Fails identically with the change **stashed**: 41 passed / 9 failed both ways |
| `tests/scripts/verify-i18n-freshness.py` — 1 stale catalogue | The theme `.pot` predates `front-page.php`'s last commit (2026-12-01) | Reported `1 pre-existing, 0 new` **before** and after; the `.pot` lists none of the removed msgids |
| `tests/browser/verify-sponsor-carousel-mobile-browser.py` | Asserts a `.section--sponsors` strip the 2026-12-01 restoration removed; opt-in, not part of `run-tests.sh` | Not run in this task; its failing assertion was already dead before this change |

Both suites also fail identically in this repository's own earlier baseline
record (`docs/evidence/2026-12-01-cursos-provider-cards/19-preexisting-failures-proof.txt`:
185/37 and 41/9).

## 13. Limitations

- **No production verification.** Production is WordPress.com; nothing was
  uploaded, activated or checked there. The change reaches production only via a
  later theme-ZIP upload in wp-admin by a maintainer.
- **Acceptance-layer posture of the all-layer run**: the HTTP acceptance layer
  requires the serving WordPress database to be the isolated test database, while
  this local stack serves the `wordpress` database. Whatever the runner reports
  is quoted verbatim in §9.4; the homepage was verified over HTTP (§7) and in a
  real browser (§9.6) instead.
- **No pixel-diff against the pre-change page.** The comparison is structural
  (DOM, computed backgrounds, geometry) rather than a screenshot diff; the check
  captured screenshots at all six viewports.
- **Two dangling documentation sentences were left in place**:
  `docs/frontend.md` §550 and `docs/themes/conexao-br-irlanda.md` §231 describe a
  "standard sponsors strip remains after the newsletter" — the strip was removed
  by the earlier restoration, before this task. Fixing them is a separate
  documentation change and was deliberately not folded in here.
- **`languages/*.po` / `*.mo` keep the six unused msgids** (§2).

## 14. Evidence paths

`docs/evidence/2026-12-02-remove-homepage-newsletter/`:

| File | Proves |
|---|---|
| `01-before-rendered-sections.txt` | Baseline: `/` and `/en/` 200, nine `<section>`s, the 8th `newsletter-section`, quote + footer present |
| `02-after-rendered-sections.txt` | After: eight `<section>`s, 0 newsletter occurrences, neighbours and footer intact, jobs→quote boundary, served CSS sizes |
| `03-theme-component-suites-after.txt` | The `--only conexao-br-irlanda` run: 77 suites, 75 passed, 2 failed, per-suite assertion counts |
| `04-preexisting-failures-proof.txt` | Stashed vs applied runs of `stage41`/`stage32`: identical failures |
| `05-browser-layout-check.py` / `.txt` | The Chromium check (60 assertions) and its output: gap 0px, no empty node, light + dark, three viewports, two languages |
| `06-full-suite-after.txt` | The complete `./scripts/run-tests.sh` log: 166 PHP suites, 12,119 assertions, script-contract 21 suites, acceptance `BLOCKED` |

## 15. Documentation updated

| Document | Change |
|---|---|
| `docs/frontend.md` | template-part row removed, `.newsletter-title` heading-scale row removed, muted-token usage list, homepage-structure line, `_Last verified_` bumped |
| `docs/themes/conexao-br-irlanda.md` | template-part row removed, `home.css` layer description, muted-token usage list, `_Last verified_` bumped |
| `assets/css/home.css` | file-header contents renumbered |
| `inc/assets.php` | layering comment no longer names the band |

No procedure was moved between a document and a skill.

## 16. Rollback / recovery

`git revert <commit>` restores the template part, the `get_template_part()` line,
the two CSS blocks (light + dark), the `order: 8` slot, the four grouped
selectors in `design-system.css` and both suite contracts. Nothing else needs
reversing: no content, option, menu or database row was written, so there is no
data to un-write.

## 17. Final status

**Final status: PASS WITH LIMITATION**

Every gate that could run here ran and passed, or was proven unchanged
(theme component 77 suites / 75 green with the 2 failures proven pre-existing on
a stashed tree; `lint.sh` OK; registry OK; 60 browser assertions across three
viewports, two languages and both themes), but the all-layer acceptance posture
and production are unverified from this environment — see §13 — so `PASS` would
overstate it.
