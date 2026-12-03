# Evidence — 2026-12-01 homepage UI restoration

All captures are from the local Docker stack (`http://localhost:8080`) and the
live reference (`https://conexaobr.ie`), Chromium via Playwright, full-page,
device scale factor 1.

| File | What it proves |
|---|---|
| `live-home-1440.png` | The reference at desktop width |
| `restored-home-1440.png` | The restored homepage at the same width |
| `live-home-768.png` | The reference at the tablet breakpoint |
| `restored-home-768.png` | The restored homepage at the same breakpoint |
| `live-home-390.png` | The reference on a 390px phone |
| `restored-home-390.png` | The restored homepage on the same phone |
| `restored-home-dark-1440.png` | The restored homepage under `prefers-color-scheme: dark` (system preference, `data-theme="dark"`) |
| `other-page-cursos-1440.png` | `/cursos/` still rendering the editorial layer (unchanged by this task) |
| `responsive-probe.txt` | Width sweep 1440→320: no horizontal overflow at any width, 9 sections on both sites, identical hero type scale per breakpoint |
| `rendered-home-pt.html` | The rendered PT homepage (section markers, no `section--editorial` / `section--sponsors`) |
| `rendered-home-en.html` | The rendered EN homepage (restored sections with EN copy: "Stay on top of everything!", "Need help?") |

## Appearance differences that are data, not design

The local dataset is the committed synthetic fixture set, so some surfaces show
no artwork where production has real media:

- the Featured Apoiadores tile renders the placeholder (the fixture sponsor has
  no featured image); the panel geometry, arrows and dots are identical to live;
- event preview thumbnails are the shared placeholder graphic;
- "Mais Lidos" lists one entry locally (only one fixture post has view counts)
  while production lists five.

## CSS extraction (provenance of `assets/css/home.css`)

```bash
M=/tmp/master-theme/assets/css/main.css          # git show master:.../main.css
{ sed -n '330,1003p' $M;   # hero + Featured Apoiadores composition
  sed -n '2951,3063p' $M;  # newsletter band
  sed -n '6661,6730p' $M;  # homepage mobile section hierarchy
} >> home.css
```

The newsletter dark-theme block is the `21. NEWSLETTER` section of `master`'s
`dark-mode.css`; the footer/theme-control parity block is written against the
classic tokens the front page loads (owner for other routes:
`editorial.css` §14).

## Command output

- Baseline (before any edit): 72 suites PASS, 2 FAIL —
  `test-stage41-rest-language.php` (185 passed / 37 failed) and
  `test-stage32-bilingual.php` (41 passed / 9 failed). Pre-existing, unrelated
  to the homepage.
- Final: see the report.
