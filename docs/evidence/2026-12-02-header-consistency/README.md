# Evidence — shared header consistency (2026-12-02)

Everything here was produced against the **local Docker stack** (`http://localhost:8080`)
with Playwright/Chromium viewport emulation. Nothing in this folder comes from a
production deployment; the "reference" is the local homepage, which renders the
same `home.css` stack the live site runs.

## What each file proves

| File | Proves |
|---|---|
| `header-before.json` | 244 raw measurements taken **before** any edit (12 routes + 2 single posts, 10 viewports, light + dark). Records the inconsistency: row height 80/76/64/60, container 1200/1240, logo 72/115px wide, nav 14/15px, gap 16/5.76px, hamburger first/last. |
| `header-after.json` | The same probe after the fix (same routes, same viewports, same code path). |
| `probe-120ms-before-vs-after.txt` | Per-viewport count of routes whose header metrics differ from the homepage, before vs after. **224/224 differing → 80/224** in this raw run. The 80 remaining entries are the *web-font timing artifact* explained below; the fonts-settled run is authoritative. |
| `header-parity-fonts-settled.json` | 12 routes × 10 viewports × 2 themes, measured with `networkidle` + `document.fonts.ready` + 250 ms settle. |
| `parity-fonts-settled.txt` | The summary of the above: **light theme — every PT route identical to the homepage at every width**; dark theme — every metric identical except the palette *value* of the surface/hairline (see the report §13). |
| `homepage-after.json` | Homepage-only measurement with fonts settled (parity of the **reference itself**). |
| `before/` | Header screenshots, pre-fix: `header-<route>-<width>-<theme>.png` for home/cursos/eventos/blog/contato at 1440 and 390, both themes. |
| `after/` | The same screenshots after the fix. |
| `rendered-header-diff.txt` | Proves the structural claim directly: the served `<header id="masthead">…</header>` block is **6562 bytes on the homepage and on /cursos/, /eventos/, /blog/, /guias/, /apoiadores/, /contato/** and differs only in which `<li>` carries `current-menu-item` (+ `aria-current="page"`) — i.e. one implementation, and a dynamic active state. |
| `header_probe.py`, `home_parity.py`, `header_shots.py` | The exact scripts used, for reproduction. |

## Reproduction

```bash
# stack up (never recreate or reset it for this)
docker compose ps

# 1. raw probe (fast; web fonts may not have settled on the first navigation)
python3 docs/evidence/2026-12-02-header-consistency/header_probe.py \
  --out /tmp/header.json --single-post --drawer

# 2. authoritative probe (fonts settled)
python3 docs/evidence/2026-12-02-header-consistency/header_probe.py \
  --out /tmp/header-parity.json --fonts

# 3. screenshots
python3 docs/evidence/2026-12-02-header-consistency/header_shots.py --outdir /tmp/shots
```

## The web-font artifact (why two runs)

`header_probe.py` waits 120 ms after `domcontentloaded`. On the **first**
navigation of a fresh browser context that can happen before the Google Fonts
stylesheet has been applied, so text metrics are measured against the fallback
face. Because the homepage is always navigated first, it is the route that can be
measured "early", which reads as a ±3 px difference in the `header-actions`
group on the *other* routes. The `--fonts` run removes it. This is a probe
artifact, not a rendering difference; both runs agree on every box that is not
derived from text width (height, container, logo box, visibility, ordering).

**Not in this folder:** production screenshots. The header was not deployed,
so nothing here claims a production result.
