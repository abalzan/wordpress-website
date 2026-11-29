# Evidence — modern editorial redesign (2026-11-29)

Local Docker site (`http://localhost:8080`), Chromium via Playwright, device
scale factor 1. Every image was captured from the running stack after the
change; nothing here is a mock-up.

## Layout proof (horizontal overflow)

`document.documentElement.scrollWidth` must equal `clientWidth` on every
surface — no horizontal scrolling, no clipped content.

| Viewport | Light | Dark |
|---|---|---|
| 1440 x 1000 | 1440 / 1440 | 1440 / 1440 |
| 1024 x 900 | 1024 / 1024 | 1024 / 1024 |
| 768 x 1000 | 768 / 768 | 768 / 768 |
| 390 x 844 | 390 / 390 | 390 / 390 |
| 320 x 700 | 320 / 320 | 320 / 320 |
| 1440 internal pages (5 routes) | 1440 / 1440 | 1440 / 1440 |

## Browser acceptance

The opt-in bilingual journey suite ran against the local Docker site:

| Command | Result |
|---|---|
| `python3 tests/browser/verify-bilingual-journeys-browser.py` | **163 passed, 0 failed** |
| `python3 tests/browser/verify-bilingual-journeys-browser.py --negative-control` | **48 passed, 0 failed** |

The happy path covered PT/EN home, guide archive and jobs archive at 1440x1000
and 390x844, including canonical/hreflang, real filters, keyboard focus,
overflow and browser errors. The negative control deliberately injected
horizontal overflow, a second h1 and a broken switcher and proved those checks
go red.

## Frontend performance re-measurement

Local Chromium measurement, 3 repeats per route/viewport, wrote
[`perf-baseline.json`](perf-baseline.json). The route set was `/`, `/en/`,
`/guias/`, `/en/guias/`, `/empregos/`, `/en/empregos/`, `/eventos/`,
`/en/eventos/`, `/lazer/` and `/en/lazer/` at 1440x1000 and 390x844.

The homepage medians were 3655/3399 ms TTFB and 3820/3528 ms LCP on desktop/mobile
for PT; 1796/1853 ms TTFB and 1964/1996 ms LCP for EN. CLS was 0.0 everywhere
for the homepage. The same run measured the guide, jobs, event and leisure routes;
all route data is in the JSON file.

These are post-redesign local baselines, not before/after comparisons. The
existing 2026-11-28 report remains the earlier measured baseline. No Lighthouse
score or field-INP claim is made.

## Homepage

| File | Shows |
|---|---|
| `viewport-{light,dark}-{desktop,laptop,tablet,mobile,small}.png` | Above-the-fold composition at each breakpoint and theme |
| `part-hero-*.png` | The editorial cover (copy left, photography right, sponsors card) |
| `part-editorial-*.png` | Three-column block: Em destaque / Mais recentes / Próximos eventos |
| `part-newsletter-*.png` | Deep-green newsletter band |
| `part-sponsors-*.png` | Apoiadores strip |
| `part-footer-*.png` | Editorial footer (brand, Explore, Community, Contact, legal) |

## Internal pages (1440, light + dark)

| File | Route |
|---|---|
| `page-archive-guias-*.png` | `/guias/` (archive grid + filter pills) |
| `page-single-guide-*.png` | `/guias/como-tirar-o-pps-number/` (article reading experience) |
| `page-archive-eventos-*.png` | `/eventos/` |
| `page-search-*.png` | `/?s=irlanda` |
| `page-archive-apoiadores-*.png` | `/apoiadores/` |

**Limitation:** the local deterministic fixtures have no featured images for
most records, so some cards show the placeholder surface instead of photography.
The layout, spacing and hierarchy are what these captures prove; the production
site supplies the artwork from the Media Library.
