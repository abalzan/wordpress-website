# Plan — Restore the hero sponsor overlay

| | |
|---|---|
| **Task title** | Put Featured Apoiadores over the homepage hero image |
| **Date** | 2026-11-30 |
| **Author / agent** | Copilot assistant |
| **Branch** | `feature/modern-editorial-redesign` |
| **Repository baseline (starting SHA)** | `f645b8c3eef261e5e18e897a8fcca127861a27c5` |
| **Applicable skill(s)** | `wp-repository`, `wp-frontend-perf`, `wp-testing`, `wp-update-docs` |
| **Plan status** | approved |

## 1. Scope

Place the existing dynamic Featured Apoiadores carousel inside the homepage
hero, alongside the hero copy and over the hero background image, matching the
user-supplied production markup. Keep the existing carousel data, controls,
accessibility and lower sponsors strip unchanged.

## 2. Explicit non-goals

- Do not change featured-sponsor selection, display ordering, sponsor artwork,
  carousel JavaScript, or the lower standard sponsors strip.
- Do not change header search, routes, content, translations, plugins, or
  production state.
- Do not redesign other homepage sections or change the theme's overall
  editorial visual system beyond the requested hero placement.

## 3. Relevant authoritative documents

- `AGENTS.md` — repository scope, production safety and workflow.
- `docs/engineering-standard.md` — change safety, theme and test contracts.
- `docs/frontend.md` — hero composition, responsive behavior and CSS ownership.
- `docs/themes/conexao-br-irlanda.md` — theme template and carousel behavior.
- `docs/testing.md` — browser suite and test-layer contract.
- `docs/templates/plan.md` and `docs/templates/report.md` — task records.

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-repository`, with `wp-frontend-perf`, `wp-testing` and `wp-update-docs` |
| **Its preconditions** | Confirm feature branch and clean post-commit tree; reuse the already-running local site; no production action. |
| **Its guardrails that bind this task** | Presentation stays in the theme; no content/DB writes; preserve the existing query and carousel engine; state unavailable WordPress-backed checks honestly. |
| **Its verification commands** | Targeted source/browser checks, script-contract suite, lint, registry and documentation drift gates. |
| **Its evidence location** | `docs/evidence/2026-11-30-hero-sponsors-overlay/` |

## 4. Current-state findings

At baseline `f645b8c3eef261e5e18e897a8fcca127861a27c5`, the carousel is rendered
in a standalone section after the hero. The user's supplied production HTML
places `.hero-sponsors` inside `.hero-content--with-sponsors` above the
full-bleed `.hero-background`. The current `editorial.css` instead splits the
hero into a copy column and a separate image column, while the standalone band
uses a landscape tile override. The standard sponsors strip is a distinct
section after the newsletter.

## 5. Proposed approach

Conditionally render the existing template part in a `.hero-sponsors` wrapper
beside `.hero-copy` inside `.hero-content--with-sponsors`; remove the standalone
band. Restore a full-bleed background layer with responsive two-column overlay
layout and the existing portrait carousel treatment, adapting the styles in
`editorial.css`. Keep a one-column hero when there are no featured sponsors.
Update PHP and browser assertions to require one carousel inside the hero and
the unchanged lower sponsors strip. Rejected: duplicating the carousel, moving
the lower strip, or changing the selection/query/JavaScript.

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/front-page.php` | Move the conditional template-part call into hero content; remove standalone band. | Match the supplied DOM reference. |
| `wp-content/themes/conexao-br-irlanda/template-parts/featured-sponsors.php` | Correct stale placement comments only. | Keep component documentation accurate. |
| `wp-content/themes/conexao-br-irlanda/assets/css/editorial.css` | Restore responsive hero overlay and remove standalone-band/order styles. | Put sponsors over the background image. |
| `wp-content/themes/conexao-br-irlanda/assets/css/main.css` | Correct stale placement comments only if needed. | Keep base hero documentation truthful. |
| `wp-content/themes/conexao-br-irlanda/tests/test-stage7-hero-sponsors.php` | Assert hero nesting, single rendering and lower-strip placement. | Prevent placement regressions. |
| `tests/browser/verify-sponsor-carousel-mobile-browser.py` | Verify hero-image overlay geometry, responsive reachability and lower-strip order. | Test actual rendered placement. |
| `wp-content/themes/conexao-br-irlanda/languages/conexao-br-irlanda.pot` | Regenerate if extracted-string locations change. | Keep gettext catalogue generated and fresh. |
| `docs/frontend.md`, `docs/testing.md`, `docs/themes/conexao-br-irlanda.md` | Correct hero and browser-test descriptions. | Keep canonical facts accurate. |
| `docs/reports/2026-11-30-hero-sponsors-overlay.md` | Record results and limitations. | Required multi-file change report. |
| `docs/evidence/2026-11-30-hero-sponsors-overlay/` | Capture responsive screenshots and verification output. | Preserve task evidence. |

## 7. Files explicitly expected NOT to change

`header.php`, `assets/js/main.js`, `inc/sponsors.php`, sponsor records/media,
plugins, routes, production state, and the Flutter/mobile repository.

## 8. Content / data impact

- Records created / updated / deleted: **none**.
- Portable identifier strategy: **not applicable**.
- Does this write content? **No.**
- PT content changed? **No.**

## 9. Route / HTTP impact

- Routes added, removed or changed: **none**.
- Redirects needed: **none**.
- Sitemap coverage: **unchanged**.
- HTTP matrix rows: **none; no route contract changes**.

## 10. Polylang / English impact

- Translated post types / taxonomies affected: **none**.
- PT immutable: **yes; no content changes**.
- B1/B2 destinations: **not applicable**.
- Canonical, hreflang and language-switcher behavior: **unchanged**.
- Language-scoped cache keys affected: **none**.
- Completeness gate: **not applicable**.

## 11. Security impact

- Capabilities/nonces: **none**.
- Sanitisation/escaping: **existing template-part output remains unchanged**.
- SQL: **none added; existing WordPress helper remains in use**.
- REST surface: **none**.
- Secrets: **none**.

## 12. Performance impact

- Queries: **none added or removed; the same cached featured-sponsor helper is used**.
- Caching: **no key or invalidation changes**.
- Assets/images: **same hero and sponsor assets; no new dependencies**.
- Measurement: **rendered layout and overflow measured at the requested widths; no query/cache change to profile**.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **No** |
| Will a deploy, upload or activation happen? | **No** |
| Who performs it, and how? | Not in scope. |
| Production verification? | Not performed; no production action is authorized. |

## 14. Test plan

- In-process suite: `wp-content/themes/conexao-br-irlanda/tests/test-stage7-hero-sponsors.php`.
- Acceptance area / matrix rows: none; no route contract change.
- Script contract impact: no runner or inventory change.
- Registry drift: run `php scripts/generate-registry-docs.php --check`.
- Pass numerically: one carousel, nested in hero content and visually overlapping
  the hero background; no standalone featured band; no horizontal overflow;
  lower strip remains after newsletter; browser and static checks pass.

## 15. Acceptance matrix plan

No HTTP acceptance rows: this changes only homepage presentation and not the
HTTP contract.

## 16. Rollback plan

Revert the follow-up commit on the feature branch. This restores the standalone
band implementation from the pre-change commit; no content, database or
production rollback is needed.

## 17. Documentation plan

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/frontend.md` | Describe the sponsor carousel as an overlay within the hero. | None. |
| `docs/testing.md` | Update the browser suite placement contract. | None. |
| `docs/themes/conexao-br-irlanda.md` | Correct hero and carousel ownership/placement. | None. |

## 18. Release implications

- Component version bump(s): **none**.
- Artifact allowlist: **unchanged**.
- Release: **not in scope**.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| Hero copy or carousel overflows at narrow mobile widths. | Medium | Browser-check 320, 390 and 768px; assert no horizontal overflow and control reachability. |
| Existing carousel/selection behavior changes accidentally. | Low | Keep PHP data helper and JS untouched; assert one render and exercise browser controls. |
| Scope expands into unrelated header/theme redesign. | Low | Limit implementation to hero placement, dependent styles/tests/docs and evidence. |

## 20. Verification gates

1. `python3 tests/browser/verify-sponsor-carousel-mobile-browser.py` — positive
   responsive/accessibility assertions pass.
2. `python3 tests/browser/verify-sponsor-carousel-mobile-browser.py
   --negative-control` — broken overlay placement is detected.
3. `./scripts/run-tests.sh --scripts` and `./scripts/lint.sh` pass.
4. Registry drift, documentation drift and `git diff --check` pass.
5. Attempt WordPress-backed tests only if an isolated test database is available;
   never use the active local database as a substitute.

## 21. Completion criteria

The carousel is rendered once inside the hero over its background image, the
lower strip and dynamic carousel behavior remain intact, responsive controls
remain reachable, applicable checks and documentation are updated, and the
change is committed only on `feature/modern-editorial-redesign`.
