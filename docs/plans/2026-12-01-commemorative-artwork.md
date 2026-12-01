# Plan — Commemorative artwork for the four seasonal packages

| | |
|---|---|
| **Task title** | Implement the supplied 16:9 artwork for Easter, St Patrick's Day, Valentine's Day and Mother's Day |
| **Date** | 2026-12-01 |
| **Author / agent** | Cline (AI agent), at the repository owner's request |
| **Branch** | `feature/modern-editorial-redesign` |
| **Repository baseline (starting SHA)** | `7280103a913d34008008bb134372e801cee014d3` |
| **Applicable skill(s)** | `wp-commemorative-event` (primary), `wp-frontend-perf`, `wp-testing`, `wp-update-docs` |
| **Plan status** | approved (the supplied `IMPLEMENTATION-PROMPT.md` is the approval) |

## 1. Scope

Deliver the four supplied 16:9 artwork files as the homepage-hero art of the
EXISTING `easter`, `st_patricks_day`, `valentines_day` and `mothers_day` experience
packages: copy the masters and WebP derivatives into the package art directories,
render them through `<img srcset>` with intrinsic `width`/`height`, honest
`srcset`/`sizes`, and accurate localised alt text, keep the code-drawn signature
motif as a small decorative mark beside the kicker, and document the artwork in the
existing seven-field briefs and the theme-internals map.

## 2. Explicit non-goals

- No new event record, package, placement, route, CPT, meta key, endpoint, timer,
  scheduler, engine or dependency.
- No scheduling change: Easter keeps `variable_annual` + **10-day lead-in**; no
  date is hard-coded; Mothering Sunday and Dia das Mães keep their editor-maintained
  `fixed_annual` records.
- No redesign of Halloween or Christmas, and no reuse of their artwork or cadence.
- No CSS/JS loaded globally: the artwork is inline in the placement content
  template, so it only ever renders with the `homepage_hero` placement.
- No database write, seeding, production access, activation, deploy, commit or push.
- No upscaling: nothing renders the art wider than its intrinsic 832 px.

## 3. Relevant authoritative documents

`AGENTS.md`; `docs/engineering-standard.md` (§0, §3, §5, §8, §9); the
`wp-commemorative-event` skill; `docs/commemorative-events.md` (registry,
placements, conditional assets); `docs/commemorative-content.md` (the seven-field
briefs this change extends); `docs/themes/conexao-br-irlanda.md` (theme internals
map); `docs/frontend.md` (image loading conventions); `docs/testing.md` (test
layers and the isolated database contract).

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-commemorative-event` |
| **Its preconditions** | Branch/HEAD/worktree/stash state recorded; work stays inside the existing engine + theme registry; user-facing artwork decisions confirmed (supplied bundle + `IMPLEMENTATION-PROMPT.md`); local stack inspected, not restarted |
| **Its guardrails that bind this task** | One package/placement/dispatch system; conditional assets; no new engine/route/CPT/meta/timer; existing copy and scheduling untouched; reduced-motion and no-JS behaviour preserved; CPT privacy and zero-byte-when-inactive rules unchanged |
| **Its verification commands** | `./scripts/run-tests.sh --only conexao-br-irlanda --php`, `--only conexao-commemorative --php`, `--scripts`, `./scripts/lint.sh`, `php scripts/generate-registry-docs.php --check`, `python3 scripts/verify-permanent-gates.py`, `python3 tests/scripts/verify-agent-governance.py` |
| **Its evidence location** | `docs/evidence/2026-12-01-commemorative-artwork/` |


## 4. Current-state findings

- Branch `feature/modern-editorial-redesign`, HEAD `7280103a…`, worktree clean,
  **9 stashes preserved** (`git status --porcelain` printed nothing).
- The four packages are already registered as `implemented` in
  `inc/commemorative-presentations.php` with `homepage_hero` + `site_wide_ambient`
  placements, package CSS, package JS and an inline-SVG `motif.php`.
- Their art directories (`assets/images/presentations/{easter,st_patricks_day,valentines_day,mothers_day}/`)
  exist and are **empty**: the hero art today is the drawn SVG only, at a
  116–132 px column with `max-height` 132–168 px.
- The raster precedent is `new_year` (`new_year/hero.php`): `<img srcset>` at
  840/1200 w, intrinsic `width`/`height`, `alt` from `$ce_english ? __( ) : __( )`,
  `loading="eager" decoding="async" fetchpriority="low" draggable="false"`.
- Supplied files in `dist/commemorative-artwork-final/` (git-ignored): four
  832 × 467 PNG masters, four 832 × 467 WebP (q88, 85–104 KiB) and four
  640 × 359 WebP derivatives.
- Baseline: `./scripts/run-tests.sh --only conexao-br-irlanda --php` →
  `test-commemorative-seasonal-packages.php`: **163 passed, 0 failed**.

## 5. Proposed approach

**Chosen:** the supplied photograph becomes the band's art column; the drawn
`motif.php` stays in the band as a small decorative mark beside the kicker.

- The art column becomes proportional (`minmax(0, clamp(220px, 34%, 420px))`), so
  the scene is legible at desktop and the text column never falls below ~250 px.
  It stacks above the copy below the package's existing mobile breakpoint.
- The `<img>` carries `width="832" height="467"` (no CLS), a two-candidate
  `srcset` (640 w, 832 w) and an honest `sizes`. The CSS never renders it wider
  than 832 CSS px, so no candidate is ever upscaled.
- `alt` is the accurate localised description of the supplied scene; the drawn
  motif stays `aria-hidden`/`focusable="false"` and is announced to nobody, so the
  kicker text keeps the accessible name.
- Package file naming follows the existing width-suffixed convention
  (`<pkg>-hero-832.webp`, `<pkg>-hero-640.webp`) plus the supplied PNG master as
  `<pkg>-hero-source.png`, exactly as `new_year-hero-source.png` is retained.
- `docs/commemorative-content.md` §1.4–1.7 "Signature motif" fields absorb the
  artwork description (one brief per package, no competing brief created).

**Rejected:** (a) replacing `motif.php` outright — it would remove the documented
signature motif and the subject of live assertions for no user benefit; (b) using
the art as a CSS `background-image` — it defeats `srcset`, `sizes` and alt text;
(c) a `<picture>` with a PNG fallback — WebP is universally supported in the target
stack and a ~670 KiB PNG must not be what a phone downloads; (d) rendering the art
at its 832 px intrinsic width — that would blow up the band and force the desktop
image past the master's resolution.

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/assets/images/presentations/{easter,st_patricks_day,valentines_day,mothers_day}/…` | add 3 files per package (832 WebP, 640 WebP, source PNG) | the supplied artwork |
| `template-parts/commemorative/{easter,st_patricks_day,valentines_day,mothers_day}/hero.php` | render the artwork through `<img srcset>`, keep the motif mark | the placement content |
| `assets/css/presentations/{easter,st_patricks_day,valentines_day,mothers_day}.css` | art column, image box, motif mark, mobile stack | presentation |
| `inc/commemorative-presentations.php` | `assets` comments for the four packages | they currently claim "no image request" |
| `tests/test-commemorative-seasonal-packages.php` | alt/`srcset` assertions, one replaced `screen-reader-text` assertion, new artwork section | the executable contract |
| `docs/commemorative-content.md` | §1.4–1.7 artwork documentation | seven-field brief owner |
| `docs/themes/conexao-br-irlanda.md` | package content row | theme-internals owner |
| `docs/plans/…`, `docs/reports/…`, `docs/evidence/…` | plan, report, machine evidence | §9 / §13.2 |

## 7. Files explicitly expected NOT to change

`wp-content/plugins/**` (no engine change), `plugins.json` (no plugin change), the
Christmas and Halloween packages, all scheduling/migration/seed code, any route or
template outside the four package templates, `.github/**`, and the Flutter
repository (out of scope by `AGENTS.md`).

## 8. Content / data impact

- Records created / updated / deleted: **none**.
- Portable identifier strategy: not applicable (no content write).
- Does this write content? **No** — no `wp_insert_post`, no meta, no option, no DB.
- PT content changed? **No**: PT copy, slugs, URLs and record identity are untouched.

## 9. Route / HTTP impact

- Routes added, removed or changed: **none**.
- Redirects / sitemap: none.
- HTTP matrix rows: none added; the acceptance layer is unaffected (the band is
  already covered by the commemorative rows when an event is active).

## 10. Polylang / English impact

- Translated content types: none touched.
- Is PT immutable in this change? **Yes.**
- B1/B2 fallback: unaffected.
- Canonical / hreflang / language switcher: unaffected.
- Cache keys: unaffected; the art URL is static per package, not content-derived.
- Completeness gate: unaffected.

## 11. Security impact

- Capabilities / nonces: none added.
- Sanitisation: `esc_url()` on every generated URL, `esc_attr()` on `alt`,
  `esc_html()` on all text; the file names are literals in the template.
- SQL: none.
- REST surface: unchanged.
- Secrets: none.

## 12. Performance impact

- Queries: none added.
- Caching: unchanged.
- Assets: one `<img>` request per rendered hero, chosen from two local WebP
  candidates (85–104 KiB at 832 w); `loading="lazy"` + `decoding="async"` so the
  band never competes with the site hero's LCP candidate, and intrinsic
  width/height so there is no layout shift.
- Measurable: `ls -l` on the derivatives and the browser request list.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **no** |
| Will a deploy, upload or activation happen? | **no** |
| Who performs it, and how? | not in scope |
| What is the verification of the production result? | not applicable |

## 14. Test plan

- In-process: `wp-content/themes/conexao-br-irlanda/tests/test-commemorative-seasonal-packages.php`
  (new artwork section + updated text-alternative assertion).
- Acceptance: unchanged.
- Script contract: `./scripts/run-tests.sh --scripts` (static).
- Registry drift: not applicable (`plugins.json` untouched).
- Pass = the theme suite prints `N passed, 0 failed` with a higher N than the
  163-assertion baseline, and every other gate exits 0.

## 15. Acceptance matrix plan

No row added or changed. Expected counts are the pre-change ones.

## 16. Rollback plan

`git checkout --` the four templates, four stylesheets, the registry, the test file
and the two documents, then remove the four new art directories (only those paths)
— no data, no option and no production state is involved. The supplied bundle stays
untouched in `dist/`.

## 17. Documentation plan

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/commemorative-content.md` | §1.4–1.7 artwork clauses | none |
| `docs/themes/conexao-br-irlanda.md` | package content row | none |
| `docs/plans/2026-12-01-commemorative-artwork.md` | this plan | none |
| `docs/reports/2026-12-01-commemorative-artwork.md` | the report | none |

## 18. Release implications

- Component version bump: **none** (no release in scope; the theme version is left
  to the release procedure).
- Artifact allowlist: unaffected (`plugins.json` unchanged).
- Is a release in scope? **No.**

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| The 832 px master is rendered wider than intrinsic and looks soft | medium | CSS caps the art column at 420 px; the register documents the limitation |
| The photograph overloads a band designed for line art | medium | art is a sibling of the copy, never behind it; the drawn motif keeps the identity |
| Layout shift / horizontal overflow on 320 px | low | intrinsic `width`/`height`, one-column stack, `max-width: 100%` |
| Scope creep into scheduling or other packages | low | §2 non-goals; diff review restricted to the four packages |
| Doc drift with the registry `assets` comment | low | comment updated in the same change; no file names duplicated there |

## 20. Verification gates

1. `./scripts/run-tests.sh --only conexao-br-irlanda --php` → `passed, 0 failed`.
2. `./scripts/run-tests.sh --only conexao-commemorative --php` → `passed, 0 failed`.
3. `./scripts/run-tests.sh --scripts` → 0 failed.
4. `./scripts/lint.sh` → PHP syntax + PHPCS baseline + PHPStan clean.
5. `php scripts/generate-registry-docs.php --check` → no drift.
6. `python3 scripts/verify-permanent-gates.py` → every gate PASS.
7. `python3 tests/scripts/verify-documentation-drift.py` and
   `verify-agent-governance.py` → PASS.
8. Browser: a rendered check of the four bands at desktop/tablet/320 px, PT/EN,
   light/dark and reduced motion — or an explicit `NOT TESTED` with the reason.

## 21. Completion criteria

Every applicable `docs/engineering-standard.md` §14 item holds, the seven-field
briefs and the theme map describe the shipped artwork, the definition-of-done list
in the `wp-commemorative-event` skill is ticked in the report with real numbers, and
no production, content or scheduling state changed.

_Last verified: 2026-12-01 by the commemorative artwork implementation plan._

