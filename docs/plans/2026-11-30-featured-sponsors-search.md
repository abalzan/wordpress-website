# Plan — Restore Featured Apoiadores presentation and refine header search

| | |
|---|---|
| **Task title** | Restore Featured Apoiadores presentation and refine header search |
| **Date** | 2026-11-30 |
| **Author / agent** | Copilot |
| **Branch** | `feature/modern-editorial-redesign` |
| **Repository baseline (starting SHA)** | `9ec68882122fdb884293f532f3671768cbdacf5d` |
| **Applicable skill(s)** | `wp-repository` |
| **Plan status** | approved |

## 1. Scope

Preserve the existing standalone Featured Apoiadores markup already located
between the homepage hero and Quick Access; remove stale hero-layout styling,
style the existing carousel as a standalone horizontal editorial band, tighten
the header search cascade without changing its form contract, add a placement
regression assertion, update directly affected theme/frontend documentation,
and verify responsive browser behavior.

## 2. Explicit non-goals

No redesign, sponsor selection/query changes, carousel JavaScript changes,
footer sponsor-strip changes, mobile navigation architecture changes, new
dependencies, production actions, or changes outside the WordPress repository.

## 3. Relevant authoritative documents

- `AGENTS.md` — repository boundaries and safety.
- `docs/engineering-standard.md` — change-safety, verification, reporting, and
  definition of done.
- `docs/frontend.md` — presentation tokens and responsive conventions.
- `docs/themes/conexao-br-irlanda.md` — theme/template/component behavior.

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-repository` |
| **Its preconditions** | Clean worktree; confirmed feature branch and starting SHA. |
| **Its guardrails that bind this task** | Keep scope to existing theme architecture; no production writes; preserve the dynamic carousel and footer strip; document the plan and report. |
| **Its verification commands** | Targeted theme tests, browser checks/screenshots at required widths, theme lint/tests, and review of the final diff. |
| **Its evidence location** | `docs/evidence/2026-11-30-featured-sponsors-search/` |

## 4. Current-state findings

At baseline `9ec68882122fdb884293f532f3671768cbdacf5d`, `front-page.php` already
renders one data-gated `.featured-sponsors-section` immediately after the
closing hero section and before Quick Access. On mobile, `.site-main` becomes a
flex column and the sponsor section had no order, so its default order could
place it before the hero; overlapping order declarations in `main.css` and
`editorial.css` also made the intended sequence ambiguous. The lower sponsor
strip needed an explicit order to remain after the newsletter. Old
`.hero-content--with-sponsors` / `.hero-sponsors` positioning styles and
documentation also remained. In the header, editorial search rules overrode
the 1025–1280px hide-search breakpoint; at 1440px the desktop search/actions
row could overflow after fonts loaded. The local WordPress and database
containers are already running.

## 5. Proposed approach

Keep the verified markup and its conditional rendering; explicitly assign
mobile flex order to the hero, featured band, Quick Access, editorial content,
other homepage sections, newsletter, and lower sponsor strip. Add a focused
source and browser structure/order assertion so placement cannot regress into
the hero, before the hero, or duplicate the carousel. Remove old hero-only
layout selectors while retaining the shared carousel engine, navigation,
autoplay, accessibility, and reduced-motion behavior. Apply the landscape
tile/control presentation under `.featured-sponsors-section`. In
`editorial.css`, explicitly constrain the header search form/input and
neutralize conflicting base/dark input decoration, leaving the native
WordPress `home_url('/')` action, `name="s"`, labels, screen-reader submit
control, and mobile drawer unchanged.

Rejected: moving or rebuilding the template part, changing the sponsor query or
carousel JavaScript, and globally restyling search forms, because none is
necessary and each broadens risk.

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/assets/css/main.css` | Remove obsolete hero-specific layout styling; retain shared carousel behavior and migrate mobile controls to the standalone wrapper. | Eliminate stale placement dependencies. |
| `wp-content/themes/conexao-br-irlanda/assets/css/editorial.css` | Style the standalone banner and fully resolve scoped header search cascade. | Match editorial presentation in light/dark mode. |
| `wp-content/themes/conexao-br-irlanda/front-page.php` | Correct stale hero-copy comment only if needed; preserve the established section order. | Keep template annotations accurate. |
| `wp-content/themes/conexao-br-irlanda/template-parts/featured-sponsors.php` | Correct placement wording; no markup/data/behavior changes. | Document the component's standalone placement. |
| `wp-content/themes/conexao-br-irlanda/tests/test-stage7-hero-sponsors.php` | Assert one standalone carousel placement between hero and Quick Access. | Prevent the positioning regression. |
| `tests/browser/verify-sponsor-carousel-mobile-browser.py` | Assert visual section order and carousel controls in the standalone band at required widths. | Cover mobile flex ordering and responsive reachability. |
| `docs/frontend.md` | Correct homepage order and responsive carousel presentation references. | Keep canonical frontend facts accurate. |
| `docs/testing.md` | Update the opt-in browser regression suite description and tested viewport contract. | Keep the test-layer documentation accurate. |
| `docs/themes/conexao-br-irlanda.md` | Correct homepage structure and featured carousel description. | Keep canonical theme facts accurate. |
| `docs/plans/2026-11-30-featured-sponsors-search.md` | This plan. | Required task record. |
| `docs/reports/2026-11-30-featured-sponsors-search.md` | Completion report with actual results and limitations. | Required task record. |
| `docs/evidence/2026-11-30-featured-sponsors-search/` | Desktop/mobile screenshots and curated verification evidence. | Explicit screenshot deliverables. |

## 7. Files explicitly expected NOT to change

`wp-content/themes/conexao-br-irlanda/assets/js/main.js`,
`header.php`, `assets/css/header-nav.css`, `assets/css/sponsor.css`, the sponsor
query/data helpers, the footer sponsor-strip markup/styles, plugins, `plugins.json`,
release/deployment files, and all Flutter/mobile files.

## 8. Content / data impact

- Records created / updated / deleted: none.
- Portable identifier strategy: not applicable.
- Content write: no.
- PT content changed: no.

## 9. Route / HTTP impact

- Routes added, removed or changed: none.
- Redirects, sitemap coverage, and HTTP matrix rows: not applicable.

## 10. Polylang / English impact

- Translated post types / taxonomies affected: none.
- PT immutable: yes.
- B1/B2, canonical, hreflang, language-switcher behavior, and cache keys: unchanged.
- Completeness gate: not applicable.

## 11. Security impact

- Capabilities, nonces, SQL, REST surface: unchanged.
- Sanitisation / escaping: preserve existing WordPress escaping and URL helpers.
- Secrets involved: none.

## 12. Performance impact

- Queries added or removed: none; the existing transient-backed featured query remains.
- Caching: unchanged.
- Assets or images affected: CSS only; sponsor artwork remains the existing responsive image.
- Measurement: responsive browser inspection at the requested viewport widths.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | no |
| Will a deploy, upload or activation happen? | no |
| Who performs it, and how? | Not in scope. |
| What is the verification of the production result? | Not applicable. |

## 14. Test plan

- Update the existing featured-sponsor in-process test with standalone placement,
  uniqueness, and hero/Quick Access ordering assertions.
- Run the targeted theme test layer and the project test/lint gates available
  without altering local data.
- Browser-check the home page at 1440, 1280, 768, 390, and 320 px; inspect light
  and dark mode, drawer search, form submission, and carousel navigation.
- Capture desktop and mobile screenshots.
- Pass: placement assertions all hold, carousel remains single-instance and
  functional, no horizontal overflow/overlap, and all executable test gates
  pass (or limitations are explicitly reported).

## 15. Acceptance matrix plan

No route or HTTP contract changes; no HTTP acceptance rows are added. Browser
assertions cover the existing homepage at the five requested viewport widths.

## 16. Rollback plan

Revert this feature commit to restore the baseline CSS, comments/docs, and test.
No database or content rollback is required.

## 17. Documentation plan

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/frontend.md` | Homepage order and standalone carousel facts. | None. |
| `docs/themes/conexao-br-irlanda.md` | Theme placement and component description. | None. |

## 18. Release implications

- Component version bump(s): none requested; no component version changes.
- Artifact allowlist: unchanged.
- Release: not in scope.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| Leftover specificity keeps the old portrait layout or dark input surface. | Medium | Inspect computed styles in browser at desktop/mobile and in dark mode. |
| Doing too much by rewriting the carousel or header. | Low | Keep PHP data/rendering, JS, header markup, and shared search CSS behavior unchanged. |
| Local content differs from production fixtures. | Medium | Assert structure in source and report any unavailable representative content/browser condition. |

## 20. Verification gates

1. Targeted in-process theme test through `./scripts/run-tests.sh --only theme`.
2. `./scripts/run-tests.sh --scripts`.
3. `./scripts/lint.sh`.
4. Browser DOM/computed-style/interactions and screenshots at 1440/1280/768/390/320 px, plus dark mode.
5. Final `git diff --check`, diff review, and clean worktree after commit.

## 21. Completion criteria

Scope remains limited to the requested theme correction; applicable syntax,
tests, and lint run; the standalone section and search work are verified; docs
and report contain real results and limitations; no production or mobile work
occurs; and the change is committed only on the requested feature branch.
