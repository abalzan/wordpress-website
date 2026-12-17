# Plan — New Year signature experience

| | |
|---|---|
| **Task title** | Expand the New Year commemorative experience |
| **Date** | 2026-12-13 |
| **Author / agent** | Copilot |
| **Branch** | `comemorative-events` |
| **Repository baseline (starting SHA)** | `b190ee2` |
| **Applicable skill(s)** | `wp-repository`, `wp-commemorative-event`, `wp-testing`, `wp-update-docs` |
| **Plan status** | approved (implementation resumed from an existing in-progress session) |

## 1. Scope

Complete the New Year presentation in its existing theme package: a five-chapter
PT/EN archival landing journey, one optional Shared Light interaction, visible
ambient spark artwork, and a compact homepage band revealed only after the
existing tab-session welcome dismissal. Extend the existing commemorative
landing admin/seed capability to New Year with independent, create-missing-only
definitions. Reuse existing artwork, package registry, dispatcher, modules,
session state and shared ambient scheduler.

## 2. Explicit non-goals

- Do not change Christmas behavior, markup, styles, assets or tests except
  shared documentation that now describes both packages.
- Do not add a package, placement, CPT, route mechanism, scheduler, cookie,
  database option, analytics or new dismissal key.
- Do not write to production, deploy, upload, activate plugins or merge the
  branch.
- Do not touch the Flutter/mobile repository or create replacement artwork.

## 3. Relevant authoritative documents

`AGENTS.md`; `docs/engineering-standard.md` §§0, 3–5, 8–9, 13–15;
`docs/commemorative-events.md`; `docs/content-model.md`; `docs/routing.md`;
`docs/testing.md`; `docs/plugins/conexao-commemorative.md`;
`docs/themes/conexao-br-irlanda.md`; `scripts/README.md`.

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-commemorative-event` with `wp-repository` workflow |
| **Its preconditions** | Existing package and artwork confirmed; production remains untouched; no second event engine or popup |
| **Its guardrails that bind this task** | Theme owns presentation; plugin owns admin/data; reuse shared scheduler/modules; preview is repeatable and write-free; PT remains canonical |
| **Its verification commands** | Targeted PHP/Node tests, `./scripts/run-tests.sh`, `./scripts/lint.sh`, seed dry-run, local HTTP/browser checks when available |
| **Its evidence location** | `docs/evidence/2026-12-13-new-year/` |

## 4. Current-state findings

At baseline `b190ee2`, New Year already had a registered package, welcome
controller and hero artwork. The landing template was only a hero; ambient
decoration returned an empty node; no post-dismissal homepage band or
New-Year-specific landing seed definitions existed. Existing welcome dismissal
was stored in `sessionStorage` under
`ce_new_year_welcome_dismissed_v1`, with preview exempt from writes.

## 5. Proposed approach

Use the existing Christmas dismissed-state pattern, but keep New Year selectors,
markup and assets under the New Year package. The band will use the existing
`new_year-hero-840.webp`, a short localized invitation, the required localized
headline and a direct link to the matching landing page. Keep one dialog and
the current session key. Render a fallback CTA when JavaScript or the dialog
API is unavailable. Use existing theme helpers for modules and localized URLs;
use the package-owned admin definitions as the one source for the script and
wp-admin screen.

Rejected: a second popup, new persistence, a shared Christmas/New Year band,
new artwork, and a new content engine or scheduler; each violates the
architecture or the requested scope.

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/template-parts/commemorative/new_year/` | Add spark and Shared Light; expand landing; add dismissed band | Package presentation |
| `wp-content/themes/conexao-br-irlanda/assets/css/presentations/new_year.css` | Journey, interaction, band, ambient and responsive/reduced-motion rules | Package styles |
| `wp-content/themes/conexao-br-irlanda/assets/js/presentations/new_year/new_year.js` | Shared Light and visible ambient art; preserve welcome session behavior | Package behavior |
| `wp-content/themes/conexao-br-irlanda/tests/` and `tests/node/` | Rendering and runtime regression coverage | Executable contract |
| `wp-content/plugins/conexao-commemorative/` | Package-selectable admin definitions and tests | Production-operable seed workflow |
| `scripts/seed-commemorative-landing-pages.php` | Add safe `--package=` selection | Local counterpart |
| Theme/plugin `.pot` files | Regenerate extracted catalogues | Freshness gate |
| `docs/` and `scripts/README.md` | Document behavior, operations, plan and report | Maintainer guidance |

## 7. Files explicitly expected NOT to change

`wp-content/themes/conexao-br-irlanda/assets/css/presentations/christmas.css`,
all Christmas presentation files, `plugins.json`, release/deploy workflows and
the Flutter/mobile repository.

## 8. Content / data impact

- Records created / updated / deleted: local PT `/ano-novo/` and EN
  `/en/new-year/` pages only when missing; no existing record is updated.
- Portable identifier strategy: page slugs and package metadata; local IDs are
  not used as cross-environment identity.
- Local writes follow dry-run → snapshot → apply → verify; no production write.
- PT page identity/content is only created if missing; English remains a linked
  Polylang translation.

## 9. Route / HTTP impact

No route mechanism changes. The two declared landing slugs remain
`ano-novo` / `new-year`; verify HTTP 200, canonical/hreflang and sitemap
exclusion after local rendering is available.

## 10. Polylang / English impact

- Translated object: landing pages only; no taxonomy change.
- PT is canonical and immutable during EN work.
- Use the linked EN page and `conexao_lang_url()` for paths.
- Verify PT/EN copy parity and translation pairing.
- No cache key changes or completeness-gate policy changes.

## 11. Security impact

No new public endpoint. Admin actions retain `manage_options` and dedicated
nonces; package values are allowlisted. Escape template output and use WP APIs.
No secrets.

## 12. Performance impact

No new scheduler or persistent query. Reuse the existing ambient scheduler and
module helpers. Add one lazy 840w thumbnail to the dismissed homepage band; the
image is not shown with the modal or in preview. Respect reduced motion and keep
the decoration bounded.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **No** |
| Will a deploy, upload or activation happen? | **No** |
| Who performs it, and how? | Maintainer later, through the existing wp-admin landing seed screen |
| What is the verification of the production result? | Snapshot, Preview, Apply, then verify both linked pages and routes |

## 14. Test plan

- Add a theme rendering suite for five chapters, PT/EN, unique IDs, fallback,
  package band, artwork and direct landing link.
- Add a Node runtime suite for Shared Light activation, repeat-safety,
  reduced-motion behavior and incomplete markup; keep the existing welcome suite.
- Extend the admin suite for both package definitions, unknown-package
  fail-closed behavior, idempotent apply and Polylang linkage.
- Add the runtime suite to the permanent runtime gate.
- Run script-contract, PHP, lint, seed dry-run and local HTTP checks.

## 15. Acceptance matrix plan

No route matrix schema change is planned. Verify the existing `/ano-novo/` and
`/en/new-year/` destinations and their status, canonical, hreflang and sitemap
behavior; if the local server cannot serve the seeded page, report the exact
limitation rather than claim a pass.

## 16. Rollback plan

Revert the code/docs/tests/catalogue changes as one branch change. The local
seed creates pages only if missing; remove only pages created by this task after
checking the admin audit record and snapshot. Rollback does not affect a
production site because no production action is in scope.

## 17. Documentation plan

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/commemorative-events.md` | Add New Year band contract | `wp-commemorative-event` |
| `docs/themes/conexao-br-irlanda.md` | Document landing, Shared Light and band | `wp-commemorative-event` |
| `docs/plugins/conexao-commemorative.md` | Document both seed packages | `wp-commemorative-event` |
| `scripts/README.md` | Document `--package=` and both page pairs | `wp-content-change` |

## 18. Release implications

No release or version bump is in scope. The existing registry and artifact
allowlist remain unchanged.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| Band shown while dialog is open or in preview | Low | Gate package band on existing `dismissed` state; test state behavior |
| CTA follows event override instead of landing page | Medium | Give the band its own landing URL and assert it against an overridden event CTA |
| New content broadens into another engine or Christmas changes | Low | Reuse current package/shared helpers and keep Christmas files untouched |
| Local HTTP routing cannot verify newly seeded pages | Medium | Separate in-process proof from HTTP proof and report limitation |

## 20. Verification gates

1. PHP rendering/admin tests and Node runtime gate pass with real counts.
2. Script-contract, PHP syntax/static lint, seed dry-run and route checks pass, or
   are explicitly reported as blocked/limited.

## 21. Completion criteria

The band is a direct, accessible entry to the localized New Year landing page
after dismissal; the dialog/preview/session behavior remains unchanged; no
Christmas behavior changes; both package page pairs can be seeded safely; tests
and documentation are updated; and every verification limitation is reported.
