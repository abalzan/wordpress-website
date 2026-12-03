# Plan — Homepage mobile events heading row

| | |
|---|---|
| **Task title** | Apply the editorial events heading layout ("Próximos eventos" left, "Ver todos os eventos" right) to the mobile homepage, and refine the mobile editorial spacing |
| **Date** | 2026-11-30 |
| **Author / agent** | Cline |
| **Branch** | `feature/modern-editorial-redesign` |
| **Repository baseline (starting SHA)** | `2b81a893d405eb989176bd91fb4c605c6390cae3` |
| **Applicable skill(s)** | `wp-frontend-perf` |
| **Plan status** | approved |

## 1. Scope

Mirror the desktop events heading row on the homepage's **mobile** stack
(≤768px); the desktop composition from the previous task must not move.

1. "Próximos eventos" on the left and the existing "Ver todos os eventos" link
   on the right of **one** row, vertically centred, at every phone width from
   360px to 768px, with a compact link style (12px label, 44px tap target) so
   the row fits without wrapping or overlapping.
2. At 320px the row keeps both elements but lets the heading wrap inside its own
   cell — a controlled wrap, never a clipped word or an overlap.
3. Mobile spacing review inside the section only: heading→first-card offset,
   card-to-card rhythm, and the trailing space the CTA used to leave under the
   last card.

Markup, queries, ordering, content and routes are unchanged.

## 2. Explicit non-goals

- No template/markup change, no duplicated link, no new wrapper, no static
  content, no query or ordering change.
- No change to the desktop composition (`min-width: 1200px` block), to the
  tablet band (769–1199px), or to any other homepage section (Blog,
  Oportunidades, Apoiadores, hero).
- No change to `main.css`, `dark-mode.css`, `design-system.css`, tokens, card
  dimensions, colours or radii.
- No dark-mode token work: the link keeps `--conexao-primary-text`, which is the
  documented dark-mode green.
- No commit bundling unrelated work; no production action.

## 3. Relevant authoritative documents

`AGENTS.md`; `docs/engineering-standard.md` §§0, 3, 8; `docs/frontend.md`
(homepage composition, responsive breakpoints); `docs/themes/conexao-br-irlanda.md`
(editorial presentation layer); `.agents/skills/wp-frontend-perf/SKILL.md`;
`docs/plans/2026-11-30-homepage-events-link-spacing.md` (the desktop change this
mirrors).

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-frontend-perf` |
| **Its preconditions** | Local Docker stack running (`docker compose ps`), homepage HTTP 200, Playwright Chromium available for measurement |
| **Its guardrails that bind this task** | Reuse existing classes and tokens; keep CSS in the existing cascade; verify light and dark; no unrelated refactor; no new asset; no duplicate link |
| **Its verification commands** | `./scripts/run-tests.sh --only conexao-br-irlanda`; Playwright measurements and screenshots at 320/360/375/390/430/768/1280/1440px in both themes |
| **Its evidence location** | `docs/evidence/2026-11-30-homepage-mobile-events-heading-row/` |

## 4. Current-state findings

Measured on the local stack at the baseline SHA (Playwright/Chromium computed
layout, light theme, no scrollbar). Container width = viewport − 32px (16px
gutters per side, `.site-container` at ≤768px):

| Viewport | Container | Heading (text) | CTA (link) | One row would need | Outcome today |
|---|---|---|---|---|---|
| 320 | 280px | 175.0px @ 20px | 167px @ 14px | ≈ 350px | CTA under the cards |
| 360 | 320px | 185.6px @ 21.6px | 167px | ≈ 361px | CTA under the cards |
| 375 | 335px | 193.3px @ 22.5px | 167px | ≈ 368px | CTA under the cards |
| 390 | 350px | 199.7px @ 23.4px | 167px | ≈ 375px | CTA under the cards |
| 430 | 390px | 204.4px @ 24px | 167px | ≈ 379px | CTA under the cards |
| 768 | 728px | 204.4px @ 24px | 167px | ≈ 379px | CTA under the cards |

- The mobile headline scale is `clamp(1.25rem, 6vw, 1.5rem)` (20–24px), so the
  heading alone takes 175–204px of a 280–390px container.
- `.editorial-more` is 14px/167px wide and sits **after** the agenda list; it is
  not inside `.editorial-head--events`, so it cannot join the heading row
  without either a markup move or grid placement.
- `.editorial-events` carries `margin: 0 0 18px` to separate it from the CTA
  that used to follow it; with the CTA lifted that margin becomes trailing
  space. Card-to-card gap is 10px.
- `.editorial-head--events` on mobile is `flex-direction: column` with the
  "Eventos" eyebrow stacked above the title and `margin-bottom: 20px`.
- The desktop block (`min-width: 1200px`) already implements the heading row with
  grid placement, a 13px CTA and a 32px target; it is pinned by
  `tests/test-homepage-events-cta-heading-row.php`.


## 5. Proposed approach

CSS-only, in one new `@media (max-width: 768px)` block scoped to
`.home .section--editorial` / `.front-page .section--editorial`, using the same
technique as the desktop block:

1. **Column grid** — `.editorial-col--events` becomes
   `grid-template-columns: minmax(0, 1fr) auto`, `align-items: center`,
   `column-gap: clamp(8px, 2.5vw, 16px)`, `row-gap: clamp(20px, 5vw, 26px)`.
   Row 1 = heading (col 1) + CTA (col 2); row 2 = agenda (spans both).
2. **CTA** — the existing anchor is lifted into row 1 with grid placement, no
   markup move: `font-size: 0.75rem` (12px), `min-height: 44px`,
   `white-space: nowrap`, `justify-self: end`, plus the desktop's transparent
   bottom border that becomes the orange hover/focus underline. URL, text,
   class, arrow and `aria-hidden` are untouched — there is still exactly one
   anchor.
3. **Heading** — `font-size: clamp(1.125rem, 5vw, 1.5rem)` (18–24px) inside the
   events head only. At the old 6vw scale the row needs 342–375px in a
   335–350px container at 375–390px; the 5vw scale leaves 12px (360px), 21px
   (375px) and 32px (390px) of slack and reaches the unchanged 24px by 480px.
   At 320px the heading cell is ≈131px, so "Próximos eventos" wraps to two lines
   inside its own cell — the controlled wrap the brief accepts, with no clipped
   word and no overlap (`minmax(0, 1fr)` + `min-width: 0`).
4. **Spacing** — the head's own 20px bottom margin folds into `row-gap`
   (20–26px) so the offset is defined in one place; `.editorial-events` drops its
   now-trailing 18px bottom margin and moves from a 10px to a 12px card gap;
   `.editorial-empty` is placed in row 2 the same way. Horizontal page padding
   (16px per side) and the section's own padding are unchanged.

Rejected:

- **Moving the anchor inside `.editorial-head--events`.** It would change the
  DOM order for tablet/desktop, break the "one CTA after the list" contract the
  existing suites pin, and duplicate the link if a second one were added.
- **Keeping the 20–24px heading and shrinking the link instead.** A 12px label
  still leaves the row 7px short at 375px (342 vs 335); an 11px label would fit
  but is below a readable mobile CTA size.
- **Dropping the CTA to a second row below the heading at all widths.** It is
  the layout the brief replaces; kept only as the 320px fallback behaviour
  through natural wrapping rather than a second breakpoint.
- **Extending the row to the 769–1199px tablet band.** Plenty of room there, but
  the brief scopes mobile and that band's two-column agenda was not part of the
  request; changing it would be unreviewed scope.
- **Touching the other two column headings** to even out the type scale. Out of
  scope; the events heading keeps the section's own clamp family, only moved
  from a 6vw/20px floor to a 5vw/18px floor.

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/assets/css/editorial.css` | One new ≤768px block after the existing mobile header block | The heading row + spacing, scoped to the homepage editorial section |
| `wp-content/themes/conexao-br-irlanda/tests/test-homepage-mobile-events-heading-row.php` | New regression suite | Pin the mobile row, the compact CTA, the spacing and the desktop-block integrity |
| `wp-content/themes/conexao-br-irlanda/tests/test-homepage-events-cta-heading-row.php` | Message/docblock accuracy only | The CTA no longer stays under the cards on mobile (it is still after them in the DOM) |
| `wp-content/themes/conexao-br-irlanda/tests/test-homepage-mobile-section-headers.php` | Docblock accuracy only | Points at the new suite for the CSS-only mobile row |
| `docs/plans/2026-11-30-homepage-mobile-events-heading-row.md` | Added | This plan |
| `docs/reports/2026-11-30-homepage-mobile-events-heading-row.md` | Added | Results and limitations |
| `docs/evidence/2026-11-30-homepage-mobile-events-heading-row/` | Added | Screenshots + measurements |

## 7. Files explicitly expected NOT to change

`front-page.php` and every other template/part (the change is CSS-only),
`assets/css/main.css`, `assets/css/dark-mode.css`, `assets/css/design-system.css`,
`inc/`, `wp-content/plugins/*`, `scripts/`, `plugins.json`, content, routes, the
release manifest and the Flutter/mobile repository. `docs/frontend.md` keeps the
breakpoint list it already documents.

## 8. Content / data impact

- Records created / updated / deleted: none.
- Portable identifier strategy: not applicable — no identity touched.
- Content write: no.
- PT content changed: no.

## 9. Route / HTTP impact

- Routes added, removed or changed: none; the homepage route is untouched.
- Redirects: none.
- Sitemap: unchanged.
- HTTP matrix: no response-contract change; the homepage stays HTTP 200.

## 10. Polylang / English impact

- Translated post types / taxonomies affected: none.
- Is PT immutable in this change? Yes.
- B1/B2, canonical, hreflang, language switcher: unchanged.
- Language-scoped cache keys affected: none.
- Completeness gate: not applicable.

## 11. Security impact

- Capabilities checked: none needed — no request, admin or data surface.
- Nonces added/changed: none.
- Sanitisation / escaping: none changed; the anchor's existing escaping is
  untouched.
- SQL: none.
- REST surface change: none.
- Secrets involved: none.

## 12. Performance impact

- Queries added or removed: none — the same `WP_Query` runs with the same args.
- Caching: unchanged.
- Assets or images affected: none — the same single stylesheet, no new file.
- Expected measurable improvement: none claimed; this is a layout correction.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **no** |
| Will a deploy, upload or activation happen? | **no** |
| Who performs it, and how (production has no SSH/WP-CLI)? | Not in scope; the release/deploy skill owns any future upload |

## 14. Test plan

- In-process suite: new `tests/test-homepage-mobile-events-heading-row.php`
  (markup contract, mobile block contract, desktop-block integrity, spacing
  values), plus the two existing editorial suites.
- Acceptance area / matrix rows: none — no route, status or body change.
- Script contract impact: none.
- Registry drift check: not applicable (`plugins.json` unchanged).
- Pass condition: the new suite passes with 0 failures, the existing editorial
  suites stay green, and the browser measurements show one row at
  360/375/390/430/768px, a controlled wrap with no overflow at 320px, no
  horizontal document overflow, and a pixel-identical desktop section at
  1280/1440px.

## 15. Acceptance matrix plan

No HTTP acceptance rows: the rendered route and response contract do not change.

## 16. Rollback plan

Revert the new `@media (max-width: 768px)` block in `editorial.css` and delete
the new suite, plan, report and evidence directory; restore the two message
strings in the existing suite. No content, database, cache or production
rollback is needed. The before screenshots captured during this task are the
reference for the reverted state.

## 17. Documentation plan

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/plans/2026-11-30-homepage-mobile-events-heading-row.md` | Added | — |
| `docs/reports/2026-11-30-homepage-mobile-events-heading-row.md` | Added | — |
| `docs/evidence/2026-11-30-homepage-mobile-events-heading-row/README.md` | Added | — |

No canonical fact changes: breakpoints, the editorial section order, the queries
and the design tokens described in `docs/frontend.md` and
`docs/themes/conexao-br-irlanda.md` stay true.

## 18. Release implications

- Component version bump(s): none — no component behaviour version is released
  by this task.
- Effect on the artifact allowlist: none (`plugins.json` unchanged).
- Is a release in scope? No.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| The 18–24px heading looks smaller than the neighbouring stacked headings (20–24px) | Medium | Only the events head is scaled; it keeps the same clamp family and reaches the unchanged 24px by ~480px. Verified in screenshots at 320–768px |
| Font-metric drift on another browser re-wraps the heading at 360px | Low | 12px of slack at 360px; wrapping is graceful (no clipping, no overlap) and is the accepted 320px behaviour |
| Grid placement changes visual order vs DOM/focus order | Low | Same trade-off as the desktop block (heading → cards → CTA in the DOM); documented, no duplicate control |
| Scope creep into tablet, other headings or card styling | Medium | Only the ≤768px events selectors are added; the diff is reviewed against this plan |
| Regressing the desktop block | Low | No desktop selector is touched; the suite asserts the `min-width: 1200px` block is unchanged and the section is pixel-compared at 1280/1440px |

## 20. Verification gates

1. `./scripts/run-tests.sh --only conexao-br-irlanda` — full theme component;
   the three editorial suites must pass (numbers pasted in the report).
2. Playwright Chromium measurement + screenshots at 320/360/375/390/430/768 and
   1280/1440px, light and dark: row geometry, overlaps, container widths,
   document overflow, card geometry.
3. Pixel comparison of `.section--editorial` at 1280/1440px before vs after
   (desktop must be identical), and at 320–768 (must differ only in the header
   band and the removed trailing margin).
4. `php -l` on the new suite; `git diff --check`.

## 21. Completion criteria

The mobile homepage shows "Próximos eventos" and "Ver todos os eventos" on one
vertically centred row from 360px to 768px, a controlled wrap at 320px with no
clipping or overlap, a single CTA with unchanged URL/text/arrow, comfortable and
consistent spacing between the heading and the cards and between cards, the
desktop composition pixel-identical, both themes correct, and the targeted
suites green — with everything that could not be verified reported honestly.

| What is the verification of the production result? | Not applicable here |
