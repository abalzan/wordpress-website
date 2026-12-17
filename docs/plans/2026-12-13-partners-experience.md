# Plan — Enhance the Partners Experience

| | |
|---|---|
| **Task title** | Enhance the Partners Experience |
| **Date** | 2026-12-13 |
| **Author / agent** | Codex |
| **Branch** | `comemorative-events` |
| **Repository baseline (starting SHA)** | `9206daa` |
| **Applicable skill(s)** | `wp-repository`, `wp-frontend-perf`, `wp-testing`, `wp-http-acceptance-matrix` |
| **Plan status** | approved |

## 1. Scope

Enhance the existing sponsor archive presentation in the theme: strengthen the
bilingual editorial introduction, add a compact featured-partner showcase using
`conexao_get_featured_sponsors()`, improve sponsor card hierarchy and image
containment, and add focused regression coverage. Preserve the existing sponsor
data model, homepage carousel, archive ordering, contact flow, translation
fallback, and production state.

## 2. Explicit non-goals

No new sponsor system, post type, metadata, database table, carousel framework,
admin workflow, migration, production write, homepage hero redesign, sponsor
record edit, mobile-repository work, or contact-data change. The homepage is
intentionally left unchanged unless a regression test requires a correction.

## 3. Relevant authoritative documents

`AGENTS.md`; `docs/engineering-standard.md`; `docs/content-model.md`;
`docs/routing.md`; `docs/frontend.md`; `docs/testing.md`;
`docs/themes/conexao-br-irlanda.md`; `docs/templates/plan.md` and
`docs/templates/report.md`.

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | Repository orientation, frontend performance, testing, HTTP acceptance |
| **Its preconditions** | Inspect status/stack, capture baseline tests and route behaviour, reuse existing helpers, do not start or rebuild containers |
| **Its guardrails that bind this task** | Theme owns presentation; use existing helper and image relationship; language-scoped caches remain unchanged; no production requests from acceptance tests; fail closed when a verifier is unavailable |
| **Its verification commands** | Targeted theme tests, acceptance suite, full runner, lint, registry drift, permanent gates, i18n freshness, browser checks where available |
| **Its evidence location** | `docs/evidence/2026-12-13-partners-experience/` |

## 4. Current-state findings

The branch starts at `9206daa` with a clean worktree. The existing sponsor
implementation already provides the `sponsor` CPT, `_sponsor_featured`,
`_sponsor_display_order`, `conexao_get_featured_sponsors()`, deterministic
archive ordering, a single-page `/apoiadores/` directory, canonical image
fallback through `conexao_sponsor_image_id()`, responsive `srcset` markup,
contact normalization/deduplication, B2 EN selection/replacement, and language
cache invalidation. The live PT page currently exposes only the generic archive
eyebrow/title/description and the complete card grid; no directory featured band
is rendered. The homepage carousel lives only in the hero and is covered by the
existing stage-7 test.

## 5. Proposed approach

Use the existing archive template to pass a stronger sponsor-specific eyebrow
and description through gettext, then render a new theme template part directly
below the archive header. The new part will use only
`conexao_get_featured_sponsors()`, render compact linked summaries rather than
duplicate full profiles, and remain usable as a native horizontal overflow row
without JavaScript. The existing archive loop will keep every published sponsor
and its order, while adding a subtle featured marker and correcting the sponsor
image call to execute once per card. Sponsor archive styles will be added to
`main.css` using existing tokens, contain-fit frames, restrained hover/focus
states, responsive widths, dark-mode-safe surfaces, and reduced-motion rules.

Rejected options: a second carousel (unnecessary JavaScript/autoplay and a new
interaction surface), filtering featured sponsors out of the directory (would
make the main directory incomplete), changing the sponsor data model (outside
scope), and changing the homepage hero (not needed to solve the archive gap).

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/archive.php` | Sponsor-specific intro, featured part, card marker/image reuse | Request-visible directory presentation |
| `wp-content/themes/conexao-br-irlanda/template-parts/sponsor-featured-directory.php` | New compact featured showcase markup | Reusable presentation component over the existing helper |
| `wp-content/themes/conexao-br-irlanda/inc/sponsors.php` | Optional rendered-width hint for the existing image helper | Avoid an oversized responsive candidate in the compact showcase without duplicating image logic |
| `wp-content/themes/conexao-br-irlanda/assets/css/main.css` | Directory showcase/card styling and motion/accessibility rules | Theme presentation |
| `wp-content/themes/conexao-br-irlanda/assets/css/dark-mode.css` | Sponsor archive surface/featured marker dark-mode adjustments if required | Theme dark-mode contract |
| `wp-content/themes/conexao-br-irlanda/languages/conexao-br-irlanda.pot` | Generated catalogue freshness | New gettext strings |
| `wp-content/themes/conexao-br-irlanda/languages/en_US.po` | English translations for new UI strings | Bilingual output |
| `wp-content/themes/conexao-br-irlanda/languages/en_US.mo` | Compiled English catalogue | Runtime translation |
| `wp-content/themes/conexao-br-irlanda/tests/test-sponsor-directory-presentation.php` | In-process presentation/data contract | Regression coverage |
| `tests/acceptance/matrices/routing.json` | PT/EN stable presentation rows | HTTP contract coverage |
| `docs/evidence/2026-12-13-partners-experience/*` | Baseline/final machine output | Required verification evidence |
| `docs/reports/2026-12-13-partners-experience.md` | Completion report | Required change record |

## 7. Files explicitly expected NOT to change

`wp-content/themes/conexao-br-irlanda/front-page.php`,
`template-parts/featured-sponsors.php`, `single-sponsor.php`,
`inc/cache.php`, all custom plugins, `plugins.json`,
`docs/routing.md`, `docs/content-model.md`, and every file in the Flutter/mobile
repository. Existing homepage and domain logic must remain untouched.

## 8. Content / data impact

- Records created / updated / deleted: none.
- Portable identifier strategy: no identifiers introduced; all links and images
  come from WordPress objects returned by existing helpers.
- Does this write content? No.
- PT content changed? No. Only theme UI strings and generated catalogues change.

## 9. Route / HTTP impact

- Routes added, removed or changed: none; `/apoiadores/`, `/en/apoiadores/`,
  and existing detail URLs retain their status and URL contracts.
- Redirects needed: none.
- Sitemap coverage: unchanged.
- HTTP matrix rows: add stable PT/EN assertions for the intro and featured
  directory component; retain dynamic all-partners/no-pagination checks.

## 10. Polylang / English impact

- Translated post types/taxonomies affected: none; sponsor selection remains
  the existing B2 policy.
- PT immutable: yes.
- B1/B2: sponsor archive and detail remain B2 where no EN translation exists;
  linked EN sponsor records replace PT masters as before.
- Canonical, hreflang, language switcher: unchanged and asserted by existing
  routing coverage.
- Language-scoped cache keys: unchanged; the existing featured helper cache is
  used as-is and already invalidates every language.
- Completeness gate: no rollout and no new EN content; no numeric content gate.

## 11. Security impact

- Capabilities/nonces: none; no writes or endpoints.
- Sanitisation/escaping: all new output uses existing escaped helpers and
  `esc_html`/`esc_url`.
- SQL: none.
- REST surface: none.
- Secrets: none.

## 12. Performance impact

- Queries: one existing featured-sponsor query may run on the sponsor archive;
  no new query implementation or cache is introduced. The archive loop avoids
  duplicate image-helper work per card.
- Caching: existing language-scoped `conexao_home_sponsors` transient only;
  invalidation unchanged.
- Assets/images: no new asset or JavaScript; existing responsive sponsor image
  helper and `srcset` remain in use, with contain-fit frames and explicit
  dimensions.
- Measurement: compare local HTML/image markup, route response, and available
  browser layout at desktop/mobile; report query profiler limitation if no
  profiler is available.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **no** |
| Will a deploy, upload or activation happen? | **no** |
| Who performs it, and how? | Not in scope; later release follows the WordPress.com admin/deployment contract |
| What is the verification of the production result? | Live page audit only; no deployment verification because no deploy is authorised |

## 14. Test plan

- In-process: new sponsor directory presentation suite plus the three requested
  sponsor suites and the existing homepage sponsor suite.
- Acceptance: routing matrix rows for PT and EN introduction/featured markup;
  existing dynamic directory and detail-link checks remain required.
- Script contract: generated catalogue freshness and governance checks.
- Registry drift: unchanged registry check.
- Pass criteria: no new failures, all new assertions pass, every published
  sponsor remains rendered exactly once, and PT/EN stable labels are correct.

## 15. Acceptance matrix plan

Add rows for `/apoiadores/` and `/en/apoiadores/` asserting 200, the language
shell, the localized editorial intro, `sponsor-featured-directory`, and the
complete directory marker. Use `expect_absent` only for the opposite-language
intro where stable and safe. Dynamic all-record and no-pagination checks remain
in `verify-routing-http.py`.

## 16. Rollback plan

Revert the theme template part, archive/CSS/catalogue/test/matrix/report/evidence
changes as one branch change. No content or cache rollback is required because
there are no production writes and the existing sponsor data remains untouched.

## 17. Documentation plan

Create the required plan/report/evidence record only. Evergreen route, content
model, plugin, and frontend policy documents do not change because no route,
data model, cache contract, or domain rule changes.

## 18. Release implications

- Component version bump: not in scope for this branch task; release packaging
  will determine the theme version according to the release workflow.
- Artifact allowlist: unchanged.
- Release: not in scope; no build, upload, activation, or production verification.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| Featured and directory summaries feel repetitive | medium | Keep featured markup compact and avoid full profile/contact duplication |
| Artwork is cropped or stretched | low | Use the canonical helper and contain-fit fixed-ratio frames; assert CSS contract |
| EN B2 output duplicates identities | low | Do not alter helper/query logic; preserve existing dynamic and in-process tests |
| Scope expands into homepage or plugin refactoring | medium | Keep homepage/domain files explicitly out of scope |
| Local browser tooling is unavailable | medium | Report browser verification as blocked/not tested, never as pass |

## 20. Verification gates

1. Targeted sponsor/theme tests and acceptance routing rows.
2. `./scripts/run-tests.sh`, `./scripts/lint.sh`, catalogue freshness,
   registry drift, permanent gates, and a reviewed diff.

## 21. Completion criteria

The implementation is complete only when the requested archive experience is
delivered without content writes, the homepage remains behaviourally unchanged,
the sponsor data and bilingual contracts are preserved, targeted and full
verification results are recorded with real numbers, and the final report names
any unavailable verifier as a limitation.

_Last verified: 2026-12-13 by Codex_
