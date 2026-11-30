# Plan — Homepage mobile section headers

| | |
|---|---|
| **Task title** | Align homepage section headers on mobile |
| **Date** | 2026-11-30 |
| **Author / agent** | Copilot |
| **Branch** | `feature/modern-editorial-redesign` |
| **Repository baseline (starting SHA)** | `4f3b1d7` |
| **Applicable skill(s)** | `wp-frontend-perf` (CSS and responsive verification only) |
| **Plan status** | approved |

## 1. Scope

Align the homepage Blog and Oportunidades headers and their links to the content
below at mobile widths. Add the Eventos eyebrow and equivalent mobile header
treatment while preserving the current events-column markup/CTA position on
desktop.

## 2. Explicit non-goals

No tablet/desktop styling changes, internal-page header changes, query/content/
route changes, design-token changes, or duplicate event heading/CTA.

## 3. Relevant authoritative documents

`AGENTS.md`; `docs/engineering-standard.md` §§2.3, 3.3; `docs/frontend.md`;
`docs/themes/conexao-br-irlanda.md`.

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-frontend-perf` |
| **Its preconditions** | Local stack is already running; baseline and after responsive rendering can be inspected. |
| **Its guardrails that bind this task** | Reuse existing classes/tokens; keep CSS in the existing stylesheet cascade; verify light/dark and responsive behavior; no unrelated performance changes. |
| **Its verification commands** | Targeted theme suite and browser checks at requested widths plus 1440px. |
| **Its evidence location** | `docs/evidence/2026-11-30-homepage-mobile-headers/` |

## 4. Current-state findings

The working tree is clean on the requested branch, based at `4f3b1d7`. The local
WordPress stack is already up and the homepage returns HTTP 200. `main.css`
stacks `.section-header` at `max-width: 768px`; `editorial.css` loads later and
its generic `.section-header` rule resets `align-items` to `flex-end` and
`justify-content` to `space-between`. The events heading is currently a lone
`.section-title` in `.editorial-head`; its single “Ver todos os eventos” link is
after the list.

## 5. Proposed approach

Add a mobile-only, homepage-section-scoped cascade correction at the end of the
editorial mobile rules. Use the existing `.section-header`, `.section-header-left`,
`.section-eyebrow` and `.section-title` classes for the events heading; hide its
new eyebrow outside mobile. Do not edit the existing desktop header or CTA
position. Rejected: changing the generic shared header rule, which would affect
unrelated pages; restructuring the three-column section, which is unnecessary.

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/front-page.php` | Add one initially-hidden Events eyebrow | Match the homepage header hierarchy without duplicating the title or CTA |
| `wp-content/themes/conexao-br-irlanda/assets/css/editorial.css` | Scoped mobile cascade fix and events header treatment | Correct the later-loaded rule only for homepage targets |
| `wp-content/themes/conexao-br-irlanda/tests/test-homepage-mobile-section-headers.php` | Focused regression assertions | Protect markup and mobile-only scoping |
| `docs/plans/2026-11-30-homepage-mobile-headers.md` | This plan | Required record for multi-file work |
| `docs/reports/2026-11-30-homepage-mobile-headers.md` | Results and limitations | Record actual verification |
| `docs/evidence/2026-11-30-homepage-mobile-headers/` | Requested screenshots | Capture mobile and desktop presentation |

## 7. Files explicitly expected NOT to change

`assets/css/main.css`, `assets/css/design-system.css`, `assets/css/dark-mode.css`,
`inc/assets.php`, plugins, content, routes, `plugins.json`, and the Flutter/mobile
repository. No production or deployment files.

## 8. Content / data impact

- Records created / updated / deleted: none.
- Portable identifier strategy: not applicable.
- Content write: no.
- PT content changed: no.

## 9. Route / HTTP impact

- Routes added, removed or changed: none; homepage route unchanged.
- Redirects: none.
- Sitemap: unchanged.
- HTTP matrix: no route contract change; homepage remains HTTP 200.

## 10. Polylang / English impact

- Translated post types / taxonomies affected: none.
- PT immutable: yes.
- B1/B2, canonical, hreflang, language switcher: unchanged.
- Language-scoped cache keys: none.
- Completeness gate: not applicable.

## 11. Security impact

No request/data/security surface, capability, nonce, SQL, REST or secret changes.

## 12. Performance impact

No queries, cache keys, assets, images, or performance behavior changed. Only
existing CSS and markup are adjusted.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | no |
| Will a deploy, upload or activation happen? | no |
| Who performs it, and how? | Not in scope |
| What is the verification of the production result? | Not applicable |

## 14. Test plan

- In-process suite: new homepage mobile-header regression suite.
- Acceptance: none; no route behavior changes.
- Script contract / registry: no impact.
- Pass condition: regression suite passes; visual checks align all three headers
  at 320, 360, 375, 390 and 430px, with no overflow; light/dark checked; 1440px
  desktop geometry unchanged.

## 15. Acceptance matrix plan

No HTTP acceptance rows: the rendered route and response contract do not change.

## 16. Rollback plan

Revert this task's commit. No content/data or production rollback is needed.
Before/after screenshots are retained as evidence.

## 17. Documentation plan

Add this plan and a completion report; no canonical documentation facts change.

## 18. Release implications

No component version bump or artifact change. Release/deploy is out of scope.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| Generic CSS override leaks to unrelated pages | Low | Scope selectors to the named homepage sections |
| Events header styling changes at desktop | Low | Keep eyebrow hidden and desktop structure/CTA position unchanged; compare 1440px screenshots |
| Scope expands into unrelated header cleanup | Medium | Touch only the stated homepage headers and related tests |

## 20. Verification gates

1. `./scripts/run-tests.sh --only theme` — homepage regression and theme suites.
2. Playwright rendering checks at 320, 360, 375, 390, 430 and 1440px in light
   and dark modes; capture screenshots at 390 and 1440px.
3. Review `git diff` and confirm only intended files changed.

## 21. Completion criteria

The three homepage headers are left aligned on mobile; event eyebrow is not
duplicated on desktop; the events CTA remains after its list; desktop layout is
unchanged; targeted tests pass; any unavailable verification is reported as a
limitation.
