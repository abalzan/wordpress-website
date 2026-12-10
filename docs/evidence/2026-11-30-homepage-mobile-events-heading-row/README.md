# Evidence — Homepage mobile events heading row (2026-11-30)

Every number below was produced by rendering the real local WordPress site
(`http://localhost:8080/`) in the already-installed Playwright Chromium, at the
stated viewport, after the change. `measurements.json` in this directory is the
raw computed-layout dump for all eight widths in both themes (page loaded with
`wait_until="load"` + 1.2 s settle, viewport resized per width, 0.4 s settle).

Two capture details, stated so the files are read correctly:

- **The page-wide WhatsApp float is hidden in the section captures**
  (`.whatsapp-float { display: none }`). It is fixed bottom-right chrome that
  would otherwise cover whichever right-edge content happens to sit under it at
  that scroll offset — including, in a raw capture, the new CTA. It is not part
  of the section and was not changed; the layout numbers are therefore
  unambiguous.
- The raw viewport captures kept during the working run show the same occlusion
  the float applies to every right-aligned link on the site (for example "Ver
  todos" in the Mais recentes column).

## What each file proves

| File | Proves |
|---|---|
| `section-320-light.png`, `section-320-dark.png` | 320px: heading wraps to two lines inside its own cell, CTA readable on the right, no clipping/overlap |
| `section-360-light.png` | 360px: one row, smallest slack measured |
| `section-375-light.png` | 375px: one row (iPhone SE/8 width) |
| `section-390-light.png`, `section-390-dark.png` | 390px: one row in both themes |
| `section-390-light-hover.png`, `section-390-light-focus.png` | CTA hover underline (orange) and keyboard focus ring |
| `section-430-light.png` | 430px: one row |
| `section-768-light.png`, `section-768-dark.png` | 768px: one row, heading still 24px |
| `section-1280-light.png` | Desktop reference: composition unchanged |
| `section-1440-light.png`, `section-1440-dark.png` | Desktop reference in both themes |
| `section-en-390.png` | The English homepage ("Upcoming events" / "View all events") at 390px |
| `measurements.json` | Computed geometry for 320/360/375/390/430/768/1280/1440px, light and dark, plus the hover and focus CTA states |

## Measured geometry (after the change, light = dark)

Container = 16px gutters per side (`.site-container` at ≤768px).

| Viewport | Container | Heading | Heading lines | CTA | CTA right edge | CTA top − head top | Head height | Head→first card |
|---|---|---|---|---|---|---|---|---|
| 320 | 280.0 | 131.0 × 53.4 @ 18px | 2 | 141 × 44 @ 12px | 300.0 | 18.5 | 80.9 | 20.0 |
| 360 | 320.0 | 170.0 × 32.7 @ 18px | 1 | 141 × 44 @ 12px | 340.0 | 8.1 | 60.2 | 20.0 |
| 375 | 335.0 | 184.6 × 33.6 @ 18.75px | 1 | 141 × 44 @ 12px | 355.0 | 8.6 | 61.1 | 20.0 |
| 390 | 350.0 | 199.2 × 34.4 @ 19.5px | 1 | 141 × 44 @ 12px | 370.0 | 9.0 | 62.0 | 20.0 |
| 430 | 390.0 | 238.2 × 36.7 @ 21.5px | 1 | 141 × 44 @ 12px | 410.0 | 10.1 | 64.3 | 21.5 |
| 768 | 728.0 | 571.0 × 39.6 @ 24px | 1 | 141 × 44 @ 12px | 748.0 | 11.6 | 67.2 | 26.0 |
| 1280 | 1232.0 | 212.3 × 43.0 @ 24.32px | 1 | 153 × 32 @ 13px | 1256.0 | 1.5 | 43.0 | 20.5 |
| 1440 | 1240.0 | 224.8 × 44.4 @ 25.6px | 1 | 153 × 32 @ 13px | 1340.0 | 2.6 | 44.4 | 22.0 |

- The CTA's right edge equals the events column's right edge (and therefore the
  container's right edge) at **every** width, i.e. it is flush right in the row,

## Section separation (measured, unchanged by this task)

| Boundary | Distance |
|---|---|
| Quick Access content → first editorial heading (eyebrow "Em destaque") | 8px (Quick Access bottom padding) + 40px (`.section` top padding) = **48px** |
| "Mais recentes" last card → "EVENTOS" eyebrow (stacked columns) | **32px** (the editorial grid's mobile `gap`) |
| Last event card → "Últimas novidades" heading | 40px (`.section--editorial` bottom padding, `.section` at ≤1024px) + 40px (next section top padding) = **80px** |

The section's own padding (`.section` `padding-block: clamp(40px, 5vw, 64px)`)
is shared with every homepage section and was **not** changed; only the space
*inside* the events column changed (heading row, row gap, card gap, and the
removed 18px + CTA block under the last card).

## Row integrity (measured, both themes)

| Check | 320 | 360 | 375 | 390 | 430 | 768 |
|---|---|---|---|---|---|---|
| `.editorial-more` anchors on the page | 1 | 1 | 1 | 1 | 1 | 1 |
| Heading text overflow (`scrollWidth − clientWidth`) | 0 | 0 | 0 | 0 | 0 | 0 |
| CTA text overflow | 0 | 0 | 0 | 0 | 0 | 0 |
| Heading/CTA rectangles intersect | no | no | no | no | no | no |
| Head block/CTA rectangles intersect | no | no | no | no | no | no |
| CTA inside the container | yes | yes | yes | yes | yes | yes |
| CTA tap area ≥ 44 × 44 | 141 × 44 | 141 × 44 | 141 × 44 | 141 × 44 | 141 × 44 | 141 × 44 |
| Horizontal document overflow | no | no | no | no | no | no |
| Card-to-card gap | 12.0 | 12.0 | 12.0 | 12.0 | 12.0 | 12.0 |

The 320px row is the "controlled wrap": the heading cell is 131px, so
"Próximos eventos" breaks after "Próximos" (at 18px the longest word is ~78px,
well inside 131px). Nothing is clipped and nothing touches the CTA.

## Before → after (mobile)

| Viewport | Heading before | Heading after | CTA before | CTA after | Section height before → after |
|---|---|---|---|---|---|
| 320 | 280.0 × 35.0 @ 20px | 131.0 × 53.4 @ 18px | 167 × 23.8 @ 14px, under the cards | 141 × 44 @ 12px, in the heading row | 1465.2 → 1440.4 (−24.8) |
| 360 | 320.0 × 36.8 @ 21.6px | 170.0 × 32.7 @ 18px | 167 × 23.8 @ 14px, under the cards | 141 × 44 @ 12px, in the heading row | 1419.5 → 1372.2 (−47.3) |
| 375 | 335.0 × 37.9 @ 22.5px | 184.6 × 33.6 @ 18.75px | 167 × 23.8 @ 14px, under the cards | 141 × 44 @ 12px, in the heading row | 1401.0 → 1353.5 (−47.5) |
| 390 | 350.0 × 38.9 @ 23.4px | 199.2 × 34.4 @ 19.5px | 167 × 23.8 @ 14px, under the cards | 141 × 44 @ 12px, in the heading row | 1363.1 → 1315.4 (−47.7) |
| 430 | 390.0 × 39.6 @ 24px | 238.2 × 36.7 @ 21.5px | 167 × 23.8 @ 14px, under the cards | 141 × 44 @ 12px, in the heading row | 1300.0 → 1255.5 (−44.6) |
| 768 | 728.0 × 39.6 @ 24px | 571.0 × 39.6 @ 24px | 167 × 23.8 @ 14px, under the cards | 141 × 44 @ 12px, in the heading row | 1135.6 → 1098.4 (−37.2) |

The delta is the point of the spacing review: the CTA used to add a 23.8px line
plus its 18px margin *below* the last card, and now shares the heading row. What
remains after the last card is the section's own 40px mobile bottom padding
(`.section` at ≤1024px in `main.css`, unchanged) plus the next section's own top
padding — the same rhythm every homepage section already uses. The cards
themselves are unchanged — the same 151.28px (430px) / 170.67px (390px) /
209.67px (320px) heights inside the same bordered, rounded boxes, with a 12px
gap (was 10px).

## Breakpoint integrity (pixel comparison, before vs after)

Full `.section--editorial` element screenshots, committed CSS (`HEAD`) vs the
working tree, same browser, same method. The comparison was made by
intercepting the `editorial.css` request and serving the committed file, so the
two states differ only in this change.

| Width / theme | `.section--editorial` |
|---|---|
| 769 / 1024 / 1199, light and dark | **identical (0 changed pixels)** |
| 1280 / 1440, light and dark | **identical (0 changed pixels)** |
| 320 / 360 / 375 / 390 / 430 / 768 | changed (expected: the heading row and the removed trailing CTA) |

The tablet band (769–1199px) and desktop (≥1200px) are therefore provably
untouched — the mobile block's `max-width: 768px` scope is the only new rule set.

## Link parity (unchanged anchor)

| Property | Value at 390px |
|---|---|
| label | `Ver todos os eventos` |
| href | `http://localhost:8080/eventos/` (from `conexao_lang_url( '/eventos/' )`) |
| EN href | `http://localhost:8080/en/eventos/` |
| anchors with `class="editorial-more"` | 1 |
| arrow | the existing 14 × 14 SVG, `aria-hidden="true"` |
| colour (light) | `rgb(14, 107, 58)` |
| colour (dark) | `rgb(58, 184, 117)` |
| hover / focus | orange text + `border-bottom-color: currentColor` underline |
| min-height | 44px on mobile (32px on desktop, unchanged) |

## Limitations

- Headless Chromium only (Playwright), 1× DPR. Firefox and Safari were not
  exercised; the narrowest heading-to-CTA seam measured is 9px at 360px, and a
  few pixels of font-metric drift there re-wraps the heading gracefully rather
  than causing a collision.
- Classic (non-overlay) scrollbars were not present. A 15px classic scrollbar
  would remove ~8px of the 360px container; the heading would wrap (the accepted
  320px behaviour) instead of overflowing.
- The WhatsApp float overlaps right-edge content at some scroll offsets, as it
  does for every right-aligned link on the site. Not changed by this task.
- The working tree was being edited concurrently by an unrelated change (hero
  title) during verification; `editorial.css` was captured and re-verified after
  the concurrent write, and the numbers above come from that final state.

  not floating inside it.
- The heading line count is derived from the rendered text box: 32.7px at 360px
  is one 18px line (20.7px) plus the 9px + 3px orange rule; 53.4px at 320px is
  two lines plus the rule.
- CTA top − head top is 8.1–11.6px at 360–768px, exactly the centring offset of a
  44px control against a 60–67px head block.
