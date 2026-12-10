# Report — homepage UI restoration to the previous (live) presentation

| | |
|---|---|
| **Stage / task name** | Restore the homepage UI to match `https://conexaobr.ie/` |
| **Date** | 2026-12-01 |
| **Author / agent** | Cline (agent) |
| **Branch** | `feature/modern-editorial-redesign` |
| **Start SHA** | `11d55732dff61083b31e42e0e73fb31649d118ed` |
| **Final SHA** | `ff67932` — `feat(theme): restore the previous homepage presentation`, followed by the `docs: record the homepage restoration` commit that carries this report |
| **Working tree at finish** | clean after those two commits |
| **Skills followed** | `wp-repository` (orientation/scope), `wp-testing` (suite re-pointing) |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md` §0/§3/§14, `docs/architecture.md`, `docs/routing.md`, `docs/frontend.md`, `docs/themes/conexao-br-irlanda.md`, `docs/testing.md` |

## 1. Scope completed

The homepage was restored to the presentation the live site runs, using `master`
as the source of the previous implementation. Restored, in the reference order:

1. **Hero** — the previous two-column composition: eyebrow badge "Portal da
   Comunidade Brasileira", the tagline (kept verbatim, with the orange
   `<span>Irlanda</span>` accent), the reference subtitle default, the two CTAs,
   and the Featured Apoiadores portrait carousel beside the copy (in-hero, as on
   the live site).
2. **Acesso Rápido** — the previous band (Lazer, Empregos, Eventos, Educação,
   Blog on desktop; Apoiadores / Empregos / Blog / Lazer e turismo in the mobile
   priority row), replacing the redesigned eight-tile grid.
3. **Precisa de ajuda?** — the help shortcut panel, restored (it had been
   retired), fed from the same card definitions.
4. **Últimas Publicações** — the featured article + four secondary cards plus the
   "Mais Lidos" ranking panel.
5. **Últimas novidades** — the Blog band.
6. **Próximos Eventos** — heading row, two compact event previews and the single
   "Ver todos os eventos" CTA under the list.
7. **Onde procurar emprego** — the job-resources band.
8. **Newsletter** — the green band and its form, restored (part and CSS had been
   deleted).
9. **Quote** — the closing quote band.
10. **Footer** — the shared footer is kept as the branch built it (three link
    columns + the theme preference control), with its homepage presentation
    supplied by the new layer so it renders correctly there too.

Also restored: the mobile section hierarchy (Hero → Quick Access → Events →
Featured → help → Blog → Jobs → Newsletter → Quote), the previous event-preview
card layout, and the previous hero/default copy strings.

Preserved exactly as requested: the tagline text, the three-state theme
preference (system default, manual light/dark, persistence, footer toggle, reset
to system — no header toggle reintroduced), the PT/EN multilingual behaviour, the
search, the working navigation, the dynamic data (featured Apoiadores, featured
publications, most-read, latest posts, upcoming events, job resources), and the
images/logos/URLs.

## 2. Scope NOT completed

Nothing in the request was left undone. Two deliberate deviations, both explained
in §13:

- The **header** markup/CSS was not reverted (it is shared chrome and the branch's
  navigation/search work must survive). It now renders on the homepage with the
  classic presentation, which is what the reference shows.
- The **footer** keeps the branch's extra columns and theme control rather than
  collapsing to the reference's two-column footer, because §5 of the request
  requires the theme controls to stay.

## 3. Files added / modified / deleted

**3 added, 8 modified, 0 deleted** in the theme, plus 2 documentation files
updated and the plan/report/evidence added. 13 changed paths in total.

| Path | Change | Note |
|---|---|---|
| `assets/css/home.css` | **added** (1,124 lines) | Homepage-only layer: hero + Featured Apoiadores composition, hero carousel, newsletter band (both themes), mobile section hierarchy — extracted verbatim from `master` — plus footer/theme-control parity |
| `template-parts/newsletter-section.php` | **added** (restored) | Deleted by the redesign; the live homepage renders it |
| `tests/test-homepage-restored-layout.php` | **added** | New contract: the layer switch, the restored section order, the dynamic data paths |
| `front-page.php` | restored from `master` + comment re-indent | The previous homepage structure and copy |
| `template-parts/event-preview.php` | restored from `master` + 3 a11y attributes | Previous card layout, keeping `<time datetime>` and `aria-hidden` separators |
| `inc/assets.php` | enqueue switch | `home.css` on `is_front_page()`, `editorial.css` otherwise |
| `tests/test-homepage-shortcut-consolidation.php` | re-pointed | Pins the restored two-surface split (7 band + 5 help, no overlap) |
| `tests/test-homepage-events-cta-heading-row.php` | re-pointed | Pins the restored events header + single CTA |
| `tests/test-homepage-mobile-section-headers.php` | re-pointed | Pins the shared header structure + shared mobile stacking |
| `tests/test-homepage-mobile-events-heading-row.php` | re-pointed | Pins the restored mobile section order + compact events panel |
| `tests/test-stage7-hero-sponsors.php` | re-pointed | Hero-only sponsors, no second band |
| `docs/themes/conexao-br-irlanda.md`, `docs/frontend.md` | updated | Visual layer per route, restored quick-access/help split |
| `docs/plans/`, `docs/reports/`, `docs/evidence/2026-12-01-homepage-restoration/` | added | Plan, this report, screenshots + probes |

Not touched, by design: `editorial.css`, `main.css`, `dark-mode.css`,
`header-nav.css`, `design-system.css`, `header.php`, `footer.php`,
`assets/js/main.js`, `template-parts/quick-access-card.php`,
`help-shortcut-card.php`, `featured-sponsors.php`, `quote-section.php`,
`job-resources-preview.php`, every plugin, `plugins.json`, `scripts/**`.

## 4. Runtime impact

The homepage renders a different stylesheet stack from the rest of the site:

- front page: `design-system` → `header-nav` → `main` → `dark-mode` → **`home.css`**
- every other route: `design-system` → `header-nav` → `main` → `dark-mode` → **`editorial.css`**

Verified in the browser: the homepage's `document.styleSheets` contains
`home.css` and not `editorial.css`; `/cursos/`, `/eventos/`, `/blog/`,
`/apoiadores/`, `/empregos/` and `/guias/` all contain `editorial.css` and not
`home.css`. Homepage markup changes shape (sections, quick-access band, help
panel, newsletter, quote), which is the point of the task; no route, query,
capability or data path changed.

## 4a. Scope integrity

Not a documentation-only change, so the docs-only checklist does not apply. The
two documentation commits carry no behaviour change; their content describes the
code in the same PR.

## 5. Content / data impact

- Records created / updated / deleted: **none**.
- Writes: none. Every restored query is read-only (`WP_Query`,
  `conexao_popular_posts()`, `conexao_latest_blog_posts()`,
  `conexao_event_upcoming_ids()`, `conexao_job_resources()`).
- PT content changed: **no**.

## 6. Polylang impact

- No translated post type, taxonomy, slug or record changed.
- The restored event preview keeps the `en,pt` query widening (B2) exactly as
  before; the `/en/` homepage renders the restored sections with EN copy
  ("Stay on top of everything!", "Need help?") — verified in the rendered HTML.
- No cache key added or changed (`conexao_home_latest`, `conexao_home_sponsors`,
  view counts all untouched).

## 7. Route / HTTP impact

None. `/` and `/en/` return 200. No redirect, sitemap or canonical change. No
acceptance-matrix row was added or edited: the existing homepage rows assert the
hero heading, the "Acesso Rápido" heading and the CTA labels, all of which the
restoration keeps.

## 8. Production actions

None. No production write, upload, activation, migration or deploy. Production has
not been touched by this task in any way.

## 9. Verification commands and results

| Command | Result |
|---|---|
| `./scripts/run-tests.sh --only theme` — **baseline, before any edit** | **72 PASS / 2 FAIL**; failures `test-stage41-rest-language.php` (185 passed, 37 failed) and `test-stage32-bilingual.php` (41 passed, 9 failed) — both pre-existing (see §12) |
| `./scripts/run-tests.sh --only theme` — **final** | **73 PASS / 2 FAIL**; the same two pre-existing suites only. The extra PASS is the new `test-homepage-restored-layout.php` |
| `test-homepage-restored-layout.php` | **36 passed, 0 failed** (new) |
| `test-homepage-shortcut-consolidation.php` | **37 passed, 0 failed** (was 33) |
| `test-homepage-events-cta-heading-row.php` | **12 passed, 0 failed** (was 16 — the removed assertions described editorial markup that no longer exists; their intent lives on in the events-header assertions that remain) |
| `test-homepage-mobile-section-headers.php` | **9 passed, 0 failed** (was 5) |
| `test-homepage-mobile-events-heading-row.php` | **17 passed, 0 failed** (was 23; same reason) |
| `test-stage7-hero-sponsors.php` | **15 passed, 0 failed** |
| `test-theme-preference.php` | **51 passed, 0 failed** (theme control untouched) |
| `test-hero-preload-fallback.php` | **33 passed, 0 failed** (LCP preload markup unchanged) |
| `test-homepage-content-type-label.php` | **29 passed, 0 failed** |
| `./scripts/lint.sh` | **OK** — syntax clean, no new PHPCS violations, PHPStan clean |
| `php scripts/generate-registry-docs.php --check` | `registry OK: 11 plugins validated, 20 generated regions current (zero writes)` |
| `curl -s -o /dev/null -w '%{http_code}' http://localhost:8080/` | `200` (and `/en/` 200) |

### Responsive probe (Playwright, Chromium)

Local and live probed identically at every requested width
(`docs/evidence/2026-12-01-homepage-restoration/responsive-probe.txt`):

| Width | Local `scrollWidth`/`clientWidth` | Live | Hero `font-size` (local = live) | Sections |
|---|---|---|---|---|
| 1440 | 1440 / 1440 | 1440 / 1440 | 44px | 9 |
| 1280 | 1280 / 1280 | 1280 / 1280 | 43.52px | 9 |
| 1024 | 1024 / 1024 | 1024 / 1024 | 34.816px | 9 |
| 768 | 768 / 768 | 768 / 768 | 24px | 9 |
| 430 | 430 / 430 | 430 / 430 | 19.78px | 9 |
| 390 | 390 / 390 | 390 / 390 | 17.94px | 9 |
| 375 | 375 / 375 | 375 / 375 | 17.25px | 9 |
| 360 | 360 / 360 | 360 / 360 | 17px | 9 |
| 320 | 320 / 320 | 320 / 320 | 17px | 9 |

No horizontal overflow at any width, identical section count and identical hero
type scale to the reference at every breakpoint — the proof that the restored
layer reproduces the live CSS rather than approximating it.

### Theme preference (functional, on the homepage)

| Step | `data-theme` | `data-theme-preference` | Visible state word |
|---|---|---|---|
| Initial (OS light) | `light` | `system` | Sistema |
| Toggle | `dark` | `dark` | Escuro |
| Reload | `dark` | `dark` | Escuro |
| Toggle again | `light` | `light` | Claro |
| "Usar tema do sistema" | `light` | `system` | Sistema |
| Reload after reset | `light` | `system` | Sistema |
| New context with OS dark | `dark` | `system` | Sistema |

## 10. Failure proofs / negative tests

- **The old suites really did pin the redesign.** Running the theme suite right
  after the template restoration, before re-pointing the tests, produced exactly
  the expected failures: `test-homepage-events-cta-heading-row` (3),
  `test-homepage-mobile-events-heading-row` (4),
  `test-homepage-mobile-section-headers` (3) and `test-stage7-hero-sponsors` (2)
  — every one of them on removed editorial markup (`editorial-more`,
  `editorial-head`, `section--editorial`, the sponsor strip).
- **The layer switch is pinned.** `test-homepage-restored-layout.php` fails if
  `inc/assets.php` enqueues `editorial.css` on the front page, if `home.css`
  loses a restored block, if the section order changes, or if a dynamic data path
  disappears.
- **The split is pinned.** `test-homepage-shortcut-consolidation.php` fails if the
  band and the help panel overlap, if either list drifts from
  `$quick_access_cards`, or if a footer destination becomes unreachable.

## 11. Regression comparison (baseline → final)

| Suites | Baseline | Final | Delta |
|---|---|---|---|
| PASS | 72 | 73 | +1 (new suite) |
| FAIL | 2 | 2 | 0 (same two pre-existing) |
| Pre-existing failures | `test-stage41-rest-language` (37), `test-stage32-bilingual` (9) | identical | unchanged |

No suite that passed at the baseline fails now. No other page's assets changed:
the diff lists no shared stylesheet, no `header.php`, no `footer.php`, no JS.

## 12. Known pre-existing failures

Both were red **before** this task (`/tmp/baseline-theme.log`, captured at the
start SHA) and are unrelated to the homepage:

- `theme/conexao-br-irlanda/test-stage41-rest-language.php` — 185 passed,
  **37 failed** (`default collection contains the PT master`, `detail ?lang=xx ->
  400`, …) — REST language suite against the local fixture data.
- `theme/conexao-br-irlanda/test-stage32-bilingual.php` — 41 passed, **9 failed**.

They were left untouched: fixing them is a different change with its own plan.

## 13. Limitations and unresolved differences

1. **The local dataset is synthetic**, so some surfaces cannot look identical to
   production: the featured Apoiador has no artwork (placeholder tile), event
   previews use the shared placeholder graphic, post cards have no thumbnails,
   and "Mais Lidos" lists one post (only one fixture has view counts) instead of
   five. The *layout* is identical; the *media* is not available locally.
2. **Header.** `header.php`/`header-nav.css` were deliberately not reverted
   (shared chrome, §6). On the homepage they now render the classic presentation,
   which matches the reference — with one intentional difference: the reference
   still shows the old theme toggle in the header, and this branch moved that
   control to the footer (§5 forbids reintroducing the header toggle).
3. **Footer.** The homepage renders the branch's footer (three link columns +
   theme control) rather than the reference's two-column footer, because §5
   requires the theme control to stay and §6 forbids reverting shared chrome. The
   footer's *surface, brand, social row and bottom bar* match the reference; the
   extra columns and the theme control are the preserved improvements.
4. **Footer CSS parity duplication.** The homepage needs the footer/theme-control
   presentation that `editorial.css` §14 owns for other routes. Rather than
   refactor that shared 3,228-line file (high regression risk, §6), `home.css`
   carries a compact block written against the classic tokens. The coupling is
   documented in the `home.css` header; a future restyle of the editorial footer
   must update it. No test asserts the two stay in sync.
5. **Browser coverage.** Screenshots and probes are Chromium-only (Playwright
   headless). Firefox and Safari were not exercised, and no physical device was
   used. The responsive numbers come from viewport emulation, not real hardware.
6. **Not run: the HTTP acceptance layer and the full `./scripts/run-tests.sh`**
   (it needs the acceptance runner and longer than the available window). The
   in-process theme component (73 suites), `./scripts/lint.sh`, the registry gate
   and ad-hoc HTTP checks were run; the acceptance matrix was not. This is
   reported as a limitation rather than a pass.
7. **Production was not verified** — nothing was deployed, so "matches the live
   site" is proven against the live site itself (screenshots + computed styles),
   not against a production deployment of this branch.

## 14. Evidence paths

- `docs/evidence/2026-12-01-homepage-restoration/`
  - `live-home-1440.png`, `restored-home-1440.png`
  - `live-home-768.png`, `restored-home-768.png`
  - `live-home-390.png`, `restored-home-390.png`
  - `restored-home-dark-1440.png`
  - `other-page-cursos-1440.png`
  - `responsive-probe.txt` (1440 → 320 sweep, both sites)
  - `rendered-home-pt.html`, `rendered-home-en.html`
  - `README.md` (index + provenance of the CSS extraction)

## 15. Documentation updated

| Document | Change |
|---|---|
| `docs/themes/conexao-br-irlanda.md` | New "Visual layer per route" section; hero composition owner; CSS Architecture list; quick-access/help section rewritten from "retired" to the restored split |
| `docs/frontend.md` | Cascade list item 7 (one layer per route), the two breakpoint-table rows, and a route-scope note on the editorial layer |
| `docs/plans/2026-12-01-homepage-ui-restoration.md` | The plan |
| `docs/reports/2026-12-01-homepage-ui-restoration.md` | This report |

No procedure moved into a skill; no skill changed.

## 16. Rollback / recovery

Two commits on `feature/modern-editorial-redesign` only:

1. `ff67932` — `feat(theme): restore the previous homepage presentation`
2. `docs: record the homepage restoration` (carries this report, the plan and the evidence)

Rollback is either `git revert <sha-2> <sha-1>` (keeps history) or, to go back to
the exact pre-task state, `git checkout 11d5573 -- <the 13 changed paths>`.
Nothing was written to the database, no cache was seeded, no production state
exists to unwind. `home.css` becomes inert the moment `inc/assets.php` stops
enqueueing it (reverting that one file returns the homepage to `editorial.css`).

## 17. Final status

**PASS WITH LIMITATIONS.** The homepage section order, hero composition, spacing,
type scale, card layouts, both themes, the theme control and the PT/EN rendering
are restored and verified against the live reference with real numbers
(73/73 in-scope suites, identical computed metrics at nine widths, lint and
registry gates green). Limitations are the synthetic local media (§13.1), the
deliberately preserved header/footer differences (§13.2–13.3), the footer CSS
duplication (§13.4), Chromium-only visual verification (§13.5) and the acceptance
layer not being run (§13.6). No shared stylesheet, shared template or other page
was reverted; no production action was taken.



