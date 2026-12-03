# Evidence — Homepage events CTA heading row + desktop editorial spacing (2026-11-30)

Every number below was produced by rendering the real local WordPress site
(`http://localhost:8080/`) in the already-installed Playwright Chromium, at the
stated viewport, after the change. `measurements.json` in this directory is the
raw computed-layout dump for all nine widths (light theme, page loaded with
`wait_until="load"` + 1.2 s settle).

## What each file proves

| File | Proves |
|---|---|
| `section-1200-light.png` | Narrowest desktop: heading + CTA on one row, no wrap, no overlap |
| `section-1280-light.png` | Requested validation width 1280px |
| `section-1440-light.png` | Requested validation width 1440px, light mode |
| `section-1440-dark.png` | Same composition in dark mode (green link, no regressions) |
| `section-1199-light.png` | One pixel below the breakpoint: tablet composition unchanged (CTA still under the cards, 14px) |
| `section-390-light.png` | Mobile composition unchanged |
| `measurements.json` | Geometry for 390 / 768 / 1024 / 1199 / 1200 / 1280 / 1366 / 1440 / 1600px |

## Measured geometry (light theme, no scrollbar)

| Width | Container | Feature / Recent / Events | Column gap | CTA font | Heading→CTA gap | CTA above list | CTA offset from head top (events / recent) | Heading Y (3 cols) | First content Y (3 cols) |
|---|---|---|---|---|---|---|---|---|---|
| 1199 | 1151 | 584.1 / 531.0 / 1151.0 (stacked, spans 2 tracks) | 35.97 | 14px | n/a | no | 230.1 / 0.5 | 288.3 / 288.3 / 773.2 | 348.7 / 348.7 / 833.6 |
| 1200 | 1152 | 395.7 / 322.4 / 381.1 | 26.40 | 13px | 30.2 | yes | 0.5 / 0.5 | 516.9 × 3 | 577.3 × 3 |
| 1280 | 1232 | 423.2 / 344.9 / 407.6 | 28.16 | 13px | 42.3 | yes | 1.5 / 1.5 | 508.7 × 3 | 572.1 × 3 |
| 1366 | 1240 | 424.8 / 346.1 / 409.0 | 30.05 | 13px | 31.3 | yes | 2.5 / 2.5 | 500.8 × 3 | 567.1 × 3 |
| 1440 | 1240 | 423.6 / 345.1 / 407.9 | 31.68 | 13px | 30.1 | yes | 2.5 / 2.5 | 496.2 × 3 | 562.6 × 3 |
| 1600 | 1240 | 421.1 / 343.1 / 405.5 | 35.20 | 13px | 27.7 | yes | 2.5 / 2.5 | 494.8 × 3 | 561.2 × 3 |

The CTA's offset from its heading's top is identical to the Mais recentes
"Ver todos" link at every desktop width (0.5 / 1.5 / 2.5 / 2.5 / 2.5 px), i.e.
the baseline alignment reproduces the existing link treatment exactly.

The CTA's right edge equals the events column's right edge at every width
(1200: 1023 + 153 = 1176 = 794.9 + 381.1; 1440: 1187 + 153 = 1340 = 932.1 + 407.9),
so it is flush right in the heading row rather than floating inside it.

## Before → after (same viewport, same method)

| Width | Columns before | Columns after | Gap before | Gap after |
|---|---|---|---|---|
| 1280 | 442.8 / 365.8 / 346.6 | 423.2 / 344.9 / 407.6 | 38.4 | 28.16 |
| 1366 | 443.9 / 366.7 / 347.4 | 424.8 / 346.1 / 409.0 | 40.98 | 30.05 |
| 1440 | 442.2 / 365.3 / 346.1 | 423.6 / 345.1 / 407.9 | 43.2 | 31.68 |
| 1600 | 438.5 / 362.3 / 343.2 | 421.1 / 343.1 / 405.5 | 48.0 | 35.2 |

The agenda column gains ~61px at every desktop width (enough for the 224.8px
heading and the 153px CTA plus a 27–42px seam); the feature keeps the widest
column and the recent list keeps 343–345px for its 92px thumbnails.

## Breakpoint integrity check (pixel comparison)

Full-page and `.section--editorial` screenshots were captured before (committed
CSS) and after (this change) and compared with Pillow:

| Width / theme | Editorial section | Full page |
|---|---|---|
| 390 light | **identical (0 px)** | differs only in the animated hero region (155–368) |
| 390 dark | **identical (0 px)** | differs in hero bands |
| 768 light / dark | **identical (0 px)** | differs in the hero region |
| 1024 light | **identical (0 px)** | identical |
| 1024 dark | **identical (0 px)** | differs in hero bands |
| 1199 light / dark | **identical (0 px)** | differs in the hero sponsor strip |
| 1280 / 1366 / 1440 / 1600 | changed (expected) | changed by 21px of height |

Why the full-page differences are capture noise, not this change: a control run
captured the *same* unchanged build twice in a row and produced a diff bounding
box of `(21, 25, 362, 5001)` in light mode and `(21, 26, 362, 4962)` in dark —
the hero carousel/sponsor art rotates between captures. The editorial section
screenshot, which contains no animated element, is byte-identical at every
tablet/mobile width.

The desktop section is 21px shorter after the change (1440 light: 665 → 644),
exactly the height the CTA used to add under the last card, minus the row it now
shares with the heading.

## Limitations

- Measurements come from headless Chromium (Playwright) at 1× DPR. Font metrics
  on other browsers can shift the heading width by a few pixels; the 13px/1200px
  measurements above show the narrowest margins (heading→CTA 30.2px at 1200px,
  27.7px at 1600px), so no width depends on a sub-pixel fit.
- No scrollbar was present (headless overlay scrollbars). At 1200px with a
  15px classic scrollbar the events column would be ~8px narrower and the
  heading still fits; the heading wraps rather than overflowing if a platform
  ever needs more room.
- Production (WordPress.com) was not touched or inspected.

## Link parity check (1440px, computed styles + hover)

| Property | "Ver todos os eventos" (events) | "Ver todos" (recent) |
|---|---|---|
| text | `Ver todos os eventos` | `Ver todos` |
| href | `http://localhost:8080/eventos/` | `http://localhost:8080/blog/` |
| font-size / weight | 13px / 600 | 13px / 600 |
| colour | `rgb(14, 107, 58)` | `rgb(14, 107, 58)` |
| min-height | 32px | 32px |
| border-bottom (rest) | `rgba(0, 0, 0, 0)` | `rgba(0, 0, 0, 0)` |
| arrow svg + `aria-hidden` | yes | yes |
| bounding-box top | y = 919.8 | y = 919.8 |
| hover colour | `rgb(160, 73, 11)` | `rgb(160, 73, 11)` |
| hover underline | `rgb(160, 73, 11)` | `rgb(160, 73, 11)` |

Both links sit on the same Y axis and share every visual property, including
the orange hover underline. The markup (URL, label, arrow, attributes) was not
modified by this change.
