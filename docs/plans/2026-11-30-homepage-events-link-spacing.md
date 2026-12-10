# Plan — Homepage events CTA in the heading row + desktop editorial spacing

| | |
|---|---|
| **Task title** | Move "Ver todos os eventos" beside "Próximos eventos" and rebalance the desktop editorial columns |
| **Date** | 2026-11-30 |
| **Author / agent** | Cline |
| **Branch** | `feature/modern-editorial-redesign` |
| **Repository baseline (starting SHA)** | `60d4f3725e9d0576d8837cb9f7a8b82e38015e2b` |
| **Applicable skill(s)** | `wp-frontend-perf` |
| **Plan status** | approved |

## 1. Scope

Refine the homepage editorial block (`Em destaque` / `Mais recentes` /
`Próximos eventos`) at desktop widths only:

1. Put the existing "Ver todos os eventos" link in the same horizontal row as
   the "Próximos eventos" heading — heading left, link right, vertically
   centred — with the same visual treatment as the "Ver todos" link in
   "Mais recentes", and remove its old position under the event cards.
2. Rebalance the three-column grid: `grid-template-columns`, the column gap,
   and the heading-to-content offset, so the three columns share even seams,
   aligned headings and a common first-content baseline.

Tablet and mobile presentation, markup, queries, ordering, content and routes are
unchanged.

## 2. Explicit non-goals

- No template change, no new wrapper element, no duplicated link, no static
  content, no query/ordering change.
- No typography, colour, token, card, border or radius change.
- No change to the sponsor sections, the other homepage sections, the header or
  internal pages.
- No change at ≤1199px (the editorial grid is two-col / one-col there).
- No dark-mode token work.

## 3. Relevant authoritative documents

`AGENTS.md`; `docs/engineering-standard.md` §§0, 3, 8; `docs/frontend.md`
(homepage composition, editorial layer); `docs/themes/conexao-br-irlanda.md`
(editorial presentation layer); `.agents/skills/wp-frontend-perf/SKILL.md`.

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-frontend-perf` |
| **Its preconditions** | Local Docker stack running (`docker compose ps`), homepage returns HTTP 200, browser rendering available for measurement |
| **Its guardrails that bind this task** | Reuse existing classes and tokens; keep CSS in the existing cascade; verify light and dark; desktop-only scope; no unrelated refactor; no new asset |
| **Its verification commands** | `./scripts/run-tests.sh --only theme`; Playwright Chromium measurements and screenshots at 390/768/1024/1199/1280/1366/1440/1600px in both themes |
| **Its evidence location** | `docs/evidence/2026-11-30-homepage-events-link-spacing/` |

## 4. Current-state findings

Measured on the local stack at the baseline SHA (Playwright/Chromium, computed
layout, no scrollbar):

| Width | Container | Columns (`feature` / `recent` / `events`) | Gap |
|---|---|---|---|
| 1280 | 1232px | 442.8 / 365.8 / 346.6 | 38.4px |
| 1366 | 1240px | 443.9 / 366.7 / 347.4 | 40.98px |
| 1440 | 1240px | 442.2 / 365.3 / 346.1 | 43.2px |
| 1600 | 1240px | 438.5 / 362.3 / 343.2 | 48px |

- Base rule: `.editorial-grid { grid-template-columns: minmax(0,1.15fr)
  minmax(0,0.95fr) minmax(0,0.9fr); gap: clamp(24px, 3vw, 52px); }`
  (`editorial.css` §11).
- The "Próximos eventos" heading renders **224.8px** wide at the 25.6px desktop
  size; the existing `.editorial-more` CTA is **167px** at 14px. One heading row
  therefore needs ≈ 393–397px, but the column is only ≈ 346px — that is why the
  link has always sat *under* the event cards and cannot simply be appended to
  the heading in the current proportions.
- `.editorial-more` (14px, no underline on hover) does not match the
  "Ver todos" link, which is `.section-link` inside `.editorial-head` at 13px
  with an orange hover underline.
- All three heading blocks already share the same axis and the same 16–22px
  head margin (`clamp(16px, 1.6vw, 22px)`), so first content starts at one Y.
- The three-column layout exists only at ≥1200px; `max-width: 1199px` switches
  to two columns with the agenda spanning the full width.

## 5. Proposed approach

All changes are CSS, scoped to `@media (min-width: 1200px)` and to
`.section--editorial`, so no rule can reach tablet or mobile:

1. **Grid proportions** — `minmax(0, 1.08fr) minmax(0, 0.88fr) minmax(0, 1.04fr)`.
   At 1440px that yields ≈ 423.6 / 345.1 / 407.7px: the feature stays the widest
   column, the recent list keeps enough room for its 92px thumbnails, and the
   agenda finally has the ≈ 400px its heading row needs.
2. **Column gap** — `column-gap: clamp(24px, 2.2vw, 36px)` replaces the `3vw`
   growth (43–52px). Every seam is the same width at every desktop width and the
   width the gap gives up moves into the columns.
3. **Heading row** — `.editorial-col--events` becomes a two-column grid
   (`minmax(0,1fr) auto`) whose row 1 holds the heading (column 1) and the CTA
   (column 2), and whose row 2 holds the agenda (spanning both). The heading's
   own bottom margin becomes `row-gap: clamp(16px, 1.6vw, 22px)`, which keeps the
   agenda's first card at exactly the same offset as the other two columns.
   `align-items: baseline` reproduces the "Mais recentes" link geometry.
4. **CTA treatment** — `.editorial-more` in that row takes the `0.8125rem`
   (13px) size, 32px minimum target and orange hover underline of the
   `.section-link` used by "Ver todos". Its markup, URL, text, arrow and
   attributes are untouched.
5. **No markup move** — grid placement lifts the existing anchor into the
   heading row. The DOM order stays heading → agenda → CTA, so the tablet and
   mobile columns render the link after the cards exactly as today, there is no
   duplicate link, and no wrapper is introduced.

Rejected: (a) moving the anchor into `.editorial-head--events` — it changes the
tablet/mobile order, or forces a `display: contents` + `order` cascade on the
mobile column to fake the current position; (b) a second, desktop-only anchor —
explicitly forbidden and an accessibility duplicate; (c) per-column margins —
the parent grid can express this cleanly; (d) shrinking the heading type to make
it fit — changes the design system.

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/assets/css/editorial.css` | Desktop-scoped grid proportions, gap, heading-row composition and CTA treatment; one pointer comment on the base `.editorial-more` rule | The only implementation change |
| `wp-content/themes/conexao-br-irlanda/tests/test-homepage-events-cta-heading-row.php` | New focused regression suite | Pin the desktop scope, the single CTA and the unchanged markup order |
| `docs/plans/2026-11-30-homepage-events-link-spacing.md` | This plan | Required record |
| `docs/reports/2026-11-30-homepage-events-link-spacing.md` | Completion report | Results and limitations |
| `docs/evidence/2026-11-30-homepage-events-link-spacing/` | Screenshots + measurement output | Machine evidence |

## 7. Files explicitly expected NOT to change

`front-page.php` and every other template; `main.css`, `design-system.css`,
`dark-mode.css`, `header-nav.css`; `assets/js/*`; `inc/*`; every plugin;
`plugins.json`; scripts; content; routes. The Flutter/mobile repository is out of
scope and is not touched.

## 8. Content / data impact

- Records created / updated / deleted: none.
- Portable identifier strategy: not applicable (presentation only).
- Content write: no.
- PT content changed: no.

## 9. Route / HTTP impact

- Routes added, removed or changed: none.
- Redirects: none.
- Sitemap: unchanged.
- HTTP matrix: no row changes; the homepage still returns HTTP 200.

## 10. Polylang / English impact

- Translated post types / taxonomies affected: none.
- PT immutable: yes.
- B1/B2, canonical, hreflang, language switcher: unchanged.
- Language-scoped cache keys: none.
- Completeness gate: not applicable.

## 11. Security impact

No capability, nonce, SQL, REST, AJAX or secret surface. The anchor's URL is
still produced by `conexao_lang_url()` and escaped with `esc_url()`; this change
only re-places it visually.

## 12. Performance impact

No query, cache key, image or asset change. No bytes added to the critical path;
the new rules are a few dozen declarations in the already-loaded stylesheet.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | no |
| Will a deploy, upload or activation happen? | no |
| Who performs it, and how? | Not in scope |
| What is the verification of the production result? | Not applicable |

## 14. Test plan

- In-process suite: `theme/conexao-br-irlanda/test-homepage-events-cta-heading-row.php`
  — asserts the desktop block exists and is scoped to `min-width: 1200px`, the
  events grid proportions and gap, the CTA placement rules, and that the PHP
  markup still renders exactly one CTA after the list.
- Acceptance: none (no route or response contract change).
- Script contract: unaffected.
- Pass condition: the new suite passes; `only theme` shows no new failure versus
  the recorded baseline; browser measurements meet the numeric targets in §20.

## 15. Acceptance matrix plan

No HTTP acceptance rows: the rendered route and response contract do not change.

## 16. Rollback plan

Revert this task's commit. The previous grid was pure CSS, so no data or content
rollback is needed; the before screenshots are retained as evidence.

## 17. Documentation plan

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/plans/2026-11-30-homepage-events-link-spacing.md` | Added | — |
| `docs/reports/2026-11-30-homepage-events-link-spacing.md` | Added | — |

No canonical frontend/theme fact changes: the homepage composition, routes,
tokens and markup are unchanged.

## 18. Release implications

No component version bump and no artifact change. Release/deploy is out of scope.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| Desktop rules leak into tablet/mobile | Low | Everything sits inside `min-width: 1200px` + `.section--editorial`; tablet/mobile screenshots compared before/after |
| Heading and CTA collide at narrow desktop | Low | Proportions measured at 1200–1600px; the link is `nowrap` and the heading wraps instead of overflowing; verified numerically |
| The agenda column becomes too narrow for event titles | Low | The column is *wider* than before (≈ +60px); date block, body and arrow keep their fixed tracks |
| Scope creep into a broader redesign | Medium | Only §18 desktop composition + one pointer comment; no other rule touched |

## 20. Verification gates

1. `./scripts/run-tests.sh --only theme` — new suite green, no new failures.
2. Playwright measurements at 1200/1280/1366/1440/1600px: CTA right of the
   heading on one row, CTA above the agenda list, headings on one Y, first
   content on one Y, equal column gaps, no overlap (`heading right + 12px ≤
   CTA left`).
3. Pixel comparison at 390/768/1024/1199px before vs after — identical.
4. Light and dark screenshots at 1440px reviewed.
5. `git diff --check`; `git status` shows only the intended files.

## 21. Completion criteria

The desktop homepage shows "Ver todos os eventos" in the "Próximos eventos"
heading row, the old under-card position is gone, the three columns share
aligned headings, a common first-content line and even gaps, tablet/mobile are
pixel-identical, both themes render correctly, the focused suite passes, and any
unavailable verification is reported as a limitation.
