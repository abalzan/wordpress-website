# Report — Homepage mobile events heading row

| | |
|---|---|
| **Stage / task name** | Apply the editorial events heading layout to mobile and refine the mobile editorial spacing |
| **Date** | 2026-11-30 |
| **Author / agent** | Cline |
| **Branch** | `feature/modern-editorial-redesign` |
| **Start SHA** | `2b81a893d405eb989176bd91fb4c605c6390cae3` |
| **Final SHA** | not committed — the change is in the working tree (see §3) |
| **Working tree at finish** | dirty: this task's paths **plus** an unrelated, concurrently authored hero-title change in other theme/docs files (see §12) |
| **Skills followed** | `wp-frontend-perf` |
| **Authoritative docs consulted** | `AGENTS.md`; `docs/engineering-standard.md`; `docs/frontend.md`; `docs/themes/conexao-br-irlanda.md`; `.agents/skills/wp-frontend-perf/SKILL.md`; `docs/plans/2026-11-30-homepage-events-link-spacing.md` |

## 1. Scope completed

1. On the mobile homepage (≤768px) "Próximos eventos" sits on the **left** and
   the existing "Ver todos os eventos →" link on the **right of the same row**,
   vertically centred — one row at 360, 375, 390, 430 and 768px.
2. The link takes a compact mobile treatment: 12px label (was 14px), 44px tap
   height, `white-space: nowrap`, flush right against the container edge, and
   the same transparent-to-orange hover/focus underline the desktop row uses.
3. At **320px** both elements stay on the row and the heading wraps onto a second
   line inside its own `1fr` cell — the "controlled wrap" the brief asks for:
   0px of text overflow, no rectangle intersection with the link, no horizontal
   document overflow.
4. Mobile spacing was reviewed inside the section only: the heading's 20px
   bottom margin is folded into a `row-gap` of 20–26px (one definition), the
   agenda's now-trailing 18px bottom margin is removed, and card-to-card spacing
   is a consistent 12px (was 10px). Card dimensions, borders, radius and content
   are unchanged.
5. The change is **CSS-only**, scoped to
   `@media (max-width: 768px)` under `.home .section--editorial` /
   `.front-page .section--editorial`. No template, query, ordering, content,
   route, cache, script or JavaScript file was touched; the anchor's markup,
   DOM position, URL, label and `aria-hidden` arrow are byte-identical, so there
   is still exactly one CTA.
6. Desktop (≥1200px) and tablet (769–1199px) render **pixel-identically** before
   and after (0 changed pixels at 769/1024/1199/1280/1440px in light and dark).

## 2. Scope NOT completed / not changed

- The 769–1199px tablet band keeps the previous arrangement (CTA after the
  cards, 14px). It has room for the row, but the brief scoped mobile and that
  band was verified untouched rather than redesigned.
- No production inspection, deployment or content write: out of scope and
  unauthorised.
- No script-contract or HTTP acceptance layer run: `--only conexao-br-irlanda`
  discovers none for this component and the change alters no request or
  response contract.
- No commit was made: the task did not request one, and the tree also contains
  another actor's in-flight work (§12) that must not be bundled.

## 3. Files added / modified / deleted

Mine (this task):

| Path | Change | Note |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/assets/css/editorial.css` | Modified | One new ≤768px block (after the mobile section-header correction, before "19. REDUCED MOTION") |
| `wp-content/themes/conexao-br-irlanda/tests/test-homepage-mobile-events-heading-row.php` | Added | 23-assertion regression suite |
| `wp-content/themes/conexao-br-irlanda/tests/test-homepage-events-cta-heading-row.php` | Modified | Docblock + one assertion **message** only (it said the CTA stays under the cards on "mobile/tablet"; it now stays under them on tablet and is CSS-lifted on mobile). No assertion weakened |
| `wp-content/themes/conexao-br-irlanda/tests/test-homepage-mobile-section-headers.php` | Modified | Docblock clarification only |
| `docs/plans/2026-11-30-homepage-mobile-events-heading-row.md` | Added | Plan |
| `docs/reports/2026-11-30-homepage-mobile-events-heading-row.md` | Added | This report |
| `docs/evidence/2026-11-30-homepage-mobile-events-heading-row/` | Added | 15 screenshots, `measurements.json`, `README.md` |

Counts for this task: **7 paths, 0 deleted**.

Not mine (present in the same working tree, authored concurrently while this
task ran): `front-page.php`, `docs/frontend.md` and the three
`languages/*.po|pot` files, which change the default hero title to "Tudo que o
brasileiro precisa para viver melhor na Irlanda". They are **not** part of this
change.

## 4. Runtime impact

Presentation-only, mobile-only. `editorial.css` gains one
`@media (max-width: 768px)` block that:

- turns `.editorial-col--events` into `minmax(0, 1fr) auto` with
  `align-items: center`, `column-gap: clamp(8px, 2.5vw, 16px)` and
  `row-gap: clamp(20px, 5vw, 26px)`;
- places the existing heading in row 1 / column 1 and the existing CTA in row 1 /
  column 2 (`justify-self: end`, 44px minimum height, 12px label);
- places the agenda and the empty state in row 2 spanning both columns, with
  `margin: 0`;
- scales the events heading to `clamp(1.125rem, 5vw, 1.5rem)` (18–24px) so the
  row fits a 320px viewport without clipping.

Above 768px none of it applies. The desktop block (`min-width: 1200px`) and the
tablet rules are untouched, which the pixel comparison proves.


## 5. Content / data impact

None. No records created, updated or deleted; no database mutation; no content
write. `git status` shows no content, plugin, script or `plugins.json` change in
this task's scope.

## 6. Polylang impact

No Polylang, language, translation or cache behaviour changed. PT content is
untouched. The link still resolves through `conexao_lang_url( '/eventos/' )`;
the **English** homepage was rendered and measured at 320/390/768px:
"Upcoming events" + "View all events" (107px) fit on one row at 320px (165px
heading cell) and at every wider width, with `/en/eventos/` as the href.

## 7. Route / HTTP impact

No route, redirect, canonical, hreflang or sitemap change. The local homepage
returned **HTTP 200** throughout verification.

## 8. Production actions

| Action | Performed? | Detail |
|---|---|---|
| Production write | **no** | |
| Deploy / upload | **no** | |
| Plugin activation | **no** | |
| Content or DB mutation | **no** | |

## 9. Verification commands and results

| Command / check | Result |
|---|---|
| `./scripts/run-tests.sh --only conexao-br-irlanda` | 71 suites: **68 passed, 3 failed**; **4,146 assertions passed, 46 failed**. New suite **23 passed, 0 failed**; `test-homepage-mobile-section-headers.php` 5/0; `test-homepage-events-cta-heading-row.php` 16/0. The three failures are pre-existing and analysed in §12 |
| `php -l` on the new and the two edited suites | No syntax errors |
| Playwright computed-layout measurement, 320/360/375/390/430/768 × light/dark | One row 360–768px; 2-line heading at 320px; **0px** text overflow; **no** head/CTA intersection; CTA inside the container; CTA **141 × 44** at every mobile width; **no** horizontal document overflow — see evidence README |
| Playwright link integrity, 390px | 1 `a.editorial-more`; text `Ver todos os eventos`; href `/eventos/` (EN `/en/eventos/`); 14 × 14 arrow with `aria-hidden="true"`; light `rgb(14,107,58)`, dark `rgb(58,184,117)`; hover/focus underline orange |
| Pillow pixel comparison, `.section--editorial`, committed CSS vs working tree | **0 changed pixels** at 769/1024/1199/1280/1440px, light and dark |
| EN homepage 320/390/768 | One row, no overlap, no document overflow |
| `git diff --check` | No whitespace errors |

### Numeric test results

Final theme-component run: **71 suites, 68 passed, 3 failed**; **4,146
assertions passed, 46 failed**. My suites: new 23/0, mobile-headers 5/0,
desktop-CTA 16/0. The 3 failing suites are the pre-existing ones in §12.

### HTTP acceptance / script contract

Not applicable: none discovered for this component and no request/response
contract changed.

## 10. Failure proofs / negative tests

The new suite is a contract gate and was executed for real (23/23). It fails if:

- the CTA is duplicated or moved in the markup (it counts `class="editorial-more"`
  and asserts its DOM position after `</ul>`);
- the mobile block is deleted, duplicated, or contains a desktop media query or
  `!important`;
- any rule in the block is not scoped to `.home`/`.front-page` (internal-page leak);
- the row, compact CTA, underline, agenda placement or 12px gap is removed;
- the heading scale changes;
- the desktop block's 13px/32px CTA or the base 14px tablet CTA changes.

One assertion did fail on the first run — a typo in my own regex
(`\/\.section` instead of `\.section`) — which proves the suite is not vacuous;

## 11. Regression comparison

| Width | Before | After |
|---|---|---|
| 320 | CTA under the cards, 14px/167px, heading 20px | One row (2-line heading), CTA 12px/141 × 44 flush right |
| 360 | CTA under the cards, heading 21.6px | One row, heading 18px, CTA flush right |
| 375 | CTA under the cards, heading 22.5px | One row, heading 18.75px |
| 390 | CTA under the cards, heading 23.4px | One row, heading 19.5px |
| 430 | CTA under the cards, heading 24px | One row, heading 21.5px |
| 768 | CTA under the cards, heading 24px | One row, heading 24px (unchanged size) |
| 769 / 1024 / 1199 | — | Pixel-identical to before |
| 1280 / 1440 | — | Pixel-identical to before |

Section height on mobile drops by 24.8px (320px) to 47.7px (390px): the CTA line
and its 18px margin moved out of the space below the last card, and the 44px
control now shares the heading row. Card heights are identical before and after
(151.28px at 430px, 170.67px at 390px, 209.67px at 320px).

| | Before | After |
|---|---|---|
| Failing in-process suites | 3 pre-existing (§12) | 3 (same) |
| Failing assertion count | 46 | 46 |
| Failing script-contract | n/a (none discovered) | n/a |
| Failing acceptance assertions | n/a (none discovered) | n/a |

## 12. Known pre-existing / unrelated failures and concurrent edits

- `test-stage41-rest-language.php` — 185 passed, 37 failed. REST collection
  language assertions and Polylang warnings about the missing PT master; the
  same counts are recorded in `docs/reports/2026-11-30-homepage-events-link-spacing.md`.
- `test-stage32-bilingual.php` — 41 passed, 9 failed. Event translation fixture
  rows missing; recorded with the same counts in the previous report.
- `test-stage7-hero-sponsors.php` — "the single featured carousel is inside hero
  content, outside the background, and before Quick Access" fails; the previous
  report records the same hero source-order failure.

Concurrent work: while this task ran, another actor edited `front-page.php`,
`docs/frontend.md` and the three `languages/*` files (hero title default) and at
**20:50:14** rewrote `assets/css/editorial.css` back to its committed content,
which removed this task's block mid-verification. The block was re-applied from
a saved copy, the served stylesheet was re-checked (`grep` on the file **and** on
`editorial.css?ver=…` over HTTP), and every measurement and screenshot in the
evidence directory was re-captured against the final state. No number in this
report predates that re-verification.

## 13. Limitations

- **Headless Chromium (Playwright) only**, 1× DPR. Firefox and Safari were not
  exercised. The narrowest heading-to-CTA seam is ~9px at 360px and ~31px at
  390px; a few pixels of font-metric drift re-wraps the heading gracefully
  instead of colliding, because the heading cell is `minmax(0, 1fr)` with
  `min-width: 0` and the CTA is `white-space: nowrap`.
- **No classic scrollbars.** Headless Chromium uses overlay scrollbars; a 15px
  classic scrollbar would take ~8px off the 360px container and the heading
  would wrap (the accepted 320px behaviour) rather than overflow.
- **The fixed WhatsApp float can overlap right-edge content**, including this
  CTA, at some scroll offsets — the same behaviour every right-aligned link on
  the site already has. It is global chrome, not part of this section, and was
  not changed; section captures hide it so the row geometry is unambiguous.
- **The events heading is smaller on small phones** (18–19.5px at 360–390px
  instead of 21.6–23.4px) while "Em destaque"/"Mais recentes" keep their scale.
  That is the deliberate trade the brief allows ("allow the heading to shrink
  naturally"): family, weight, colour and the orange rule are unchanged, and the
  heading returns to the unchanged 24px by ~480px.
- **`./scripts/lint.sh` was not run in full.** PHPCS excludes `*/tests/*` and the
  production change is CSS; `php -l` passed on the three suites. CI remains
  authoritative.
- **Production (WordPress.com) was not inspected or deployed to.**


## 14. Evidence paths

`docs/evidence/2026-11-30-homepage-mobile-events-heading-row/`:

- `README.md` — method, full measurement tables, before/after, row-integrity
  checks, pixel-comparison method and limitations.
- `measurements.json` — computed geometry for 320/360/375/390/430/768/1280/1440px
  in both themes plus the hover and focus CTA states.
- `section-320-light.png`, `section-320-dark.png` — the controlled wrap.
- `section-360-light.png`, `section-375-light.png`, `section-390-light.png`,
  `section-430-light.png`, `section-768-light.png` — one row at the requested
  mobile widths.
- `section-390-dark.png`, `section-768-dark.png`, `section-1440-dark.png` — dark
  mode.
- `section-390-light-hover.png`, `section-390-light-focus.png` — CTA states.
- `section-1280-light.png`, `section-1440-light.png` — desktop unchanged.
- `section-en-390.png` — the English homepage.

## 15. Documentation updated

| Document | Change |
|---|---|
| `docs/plans/2026-11-30-homepage-mobile-events-heading-row.md` | Added (plan, filled from the template) |
| `docs/reports/2026-11-30-homepage-mobile-events-heading-row.md` | Added (this report) |
| `docs/evidence/2026-11-30-homepage-mobile-events-heading-row/README.md` | Added (evidence index) |

No canonical engineering, frontend or theme fact changed: the documented
breakpoints (1280 / 1199 / 1024 / 768 / 480 + 600/380), the homepage section
order, the queries and the design tokens in `docs/frontend.md` and
`docs/themes/conexao-br-irlanda.md` are all still true. The two suite docblocks
that described the CTA's mobile position were corrected so the executable
contract and its description stay in sync.

## 16. Rollback / recovery

Delete the new `@media (max-width: 768px)` block from `assets/css/editorial.css`,
delete the new suite, plan, report and evidence directory, and restore the two
docblock/message strings in the existing suites. No content, database, cache or
production rollback is needed. The evidence README records the pre-change
geometry for reference.

## 17. Final status

**Final status: PASS WITH LIMITATION**

The requested mobile presentation is implemented and verified in a real browser
(one row at 360–768px, controlled wrap at 320px with no clipping or overlap, a
single unchanged anchor, 44px tap target, comfortable and consistent spacing,
both themes correct, desktop and tablet pixel-identical), and the three
editorial suites are green. The limitations are that the full theme component
still reports three pre-existing unrelated failures, rendering was exercised in
Chromium only, and the working tree was being edited concurrently — which is why
the change was re-verified after that write rather than assumed intact.

the regex was corrected and the suite re-run green.
