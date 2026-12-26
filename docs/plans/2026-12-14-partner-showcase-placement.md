# Plan — Move the partner showcase below the six listing headers

| | |
|---|---|
| **Task title** | Move the `sponsor-featured-directory` section to the top of the six main content pages |
| **Date** | 2026-12-14 |
| **Author / agent** | Codex |
| **Branch** | `comemorative-events` |
| **Repository baseline (starting SHA)** | `4b995a5` |
| **Applicable skill(s)** | `wp-repository`, `wp-http-acceptance-matrix`, `wp-testing` |
| **Plan status** | approved |

## 1. Scope

Render the existing `sponsor-featured-directory` once, immediately after the
`.page-header` on `/guias/`, `/eventos/`, `/empregos/`, `/cursos/`, `/lazer/`
and `/blog/`, using all published partners in the existing archive ordering.
Remove its current `/apoiadores/` call site. Preserve the existing card markup
style, translations, images, fallback icon, profile links and responsive/theme
CSS, while removing the three visible heading/intro strings requested after
the initial placement implementation.

## 2. Explicit non-goals

Do not redesign the showcase, change the homepage carousel, alter partner
profiles, modify the sponsor post type or data model, change archive queries or
filters, change footer output, write content, deploy, publish, or touch the
Flutter/mobile repository. `/apoiadores/` must keep its complete directory but
must not render this additional showcase.

## 3. Relevant authoritative documents

- `AGENTS.md` — repository boundaries, bilingual and production safety rules.
- `docs/engineering-standard.md` — change safety, theme boundaries, testing and
  definition of done.
- `docs/testing.md` — local test layers and fail-closed reporting.
- `docs/routing.md` — route and English/B2 behavior for the touched pages.
- `docs/themes/conexao-br-irlanda.md` — theme template ownership.
- `.agents/skills/wp-http-acceptance-matrix/SKILL.md` — request-visible matrix
  procedure.

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-repository`, then `wp-http-acceptance-matrix` and `wp-testing` |
| **Its preconditions** | Inspect status, current stack, canonical theme helpers and existing test/matrix contracts before editing. |
| **Its guardrails that bind this task** | Theme owns presentation; reuse the existing ordering/helper; no production writes; no duplicate showcase; fail closed when a verifier is unavailable. |
| **Its verification commands** | Targeted theme suite, `./scripts/run-tests.sh --acceptance`, full `./scripts/run-tests.sh`, lint and registry drift check where available. |
| **Its evidence location** | `docs/evidence/2026-12-14-partner-showcase-placement/` |

## 4. Current-state findings

At baseline `4b995a5`, `archive.php` calls the showcase only when
`$is_sponsor_archive`, so the current checked-out source renders it on
`/apoiadores/`, not on the six requested pages. The template part calls the
featured-only `conexao_get_featured_sponsors()` helper. The all-published
archive ordering already exists in `conexao_sponsor_archive_ordered_ids()` and
is used by the sponsor archive main query. `archive-header.php` emits optional
filters immediately after its header, so `archive.php` must defer those filters
around the showcase call to satisfy the exact adjacency requirement. `home.php`
and `page-empregos.php` own their headers directly and can place the component
directly after them.

## 5. Proposed approach

Use the existing template part as the only markup component. Change its data
source to a theme helper that reuses `conexao_sponsor_archive_ordered_ids()`
and normalizes the same partner fields/images used by the current showcase;
this includes all published partners and preserves the archive ordering and
existing English fallback policy. Keep the homepage featured helper unchanged.

In `archive.php`, temporarily suppress the shared header part’s filter output,
render the showcase only for the four target CPT archives, then render the
original filter template before the listings. Add one call after the direct
header in `page-empregos.php` and one after the shared header in `home.php`.
Remove the sponsor-archive call entirely. Update the existing in-process
presentation test and add request rows covering PT/EN placement plus the
absence on `/apoiadores/`.

Rejected options: adding duplicate markup to each page (violates the reusable
component requirement); moving filters inside the component (changes page
structure); changing the sponsor archive query or homepage helper (out of
scope and risks existing ordering/carousel behavior).

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/archive.php` | Move the call to the four CPT targets and defer existing filters around it | Exact header → showcase → filters order; no `/apoiadores/` showcase |
| `wp-content/themes/conexao-br-irlanda/home.php` | Render the shared part after the blog header | `/blog/` placement |
| `wp-content/themes/conexao-br-irlanda/page-empregos.php` | Render the shared part after the jobs header | `/empregos/` placement |
| `wp-content/themes/conexao-br-irlanda/inc/sponsors.php` | Add a reusable all-published showcase data helper based on existing archive ordering | Preserve one data/query source without changing the homepage helper |
| `wp-content/themes/conexao-br-irlanda/template-parts/sponsor-featured-directory.php` | Consume all-published helper and remove the space-consuming visible eyebrow, heading and intro copy | All partner cards in one reusable component |
| `wp-content/themes/conexao-br-irlanda/assets/css/main.css` | Reduce the showcase band/card footprint while retaining its existing responsive/theme treatment | Match the compact proportions requested from the attached prior HTML |
| `wp-content/themes/conexao-br-irlanda/languages/conexao-br-irlanda.pot` | Regenerated with the repository i18n generator after the template edit | Keep the generated catalogue fresh; no `.po`/`.mo` files changed |
| `wp-content/themes/conexao-br-irlanda/tests/test-sponsor-directory-presentation.php` | Assert all-published data and six-template placement/no sponsor-archive call | Regression contract |
| `tests/acceptance/matrices/routing.json` | Add PT/EN placement rows and sponsor archive absence assertions | Request-visible contract |
| `docs/reports/2026-12-14-partner-showcase-placement.md` | Completion report | Required change record |
| `docs/evidence/2026-12-14-partner-showcase-placement/` | Test logs and screenshot manifest if locally captured | Machine proof |

## 7. Files explicitly expected NOT to change

Do not change `wp-content/plugins/*`, `front-page.php`, `single-sponsor.php`,
`template-parts/featured-sponsors.php`, sponsor data/model code, footer files,
translation catalogues unless a new string is strictly required, `plugins.json`,
deployment files, or the Flutter/mobile repository. The only style change is
the compactness adjustment explicitly requested after the initial placement
implementation.

## 8. Content / data impact

- Records created / updated / deleted: none.
- Portable identifier strategy: no cross-environment content identifier is
  introduced; existing runtime post IDs are used only for the local read query.
- Does this write content? No.
- PT content changed? No.

## 9. Route / HTTP impact

- Routes added, removed or changed: no routes; response markup order changes on
  six PT/EN page pairs.
- Redirects needed: none.
- Sitemap coverage: unchanged.
- HTTP matrix rows: six PT/EN placement rows plus PT/EN `/apoiadores/` absence
  rows, using stable showcase and following-control fragments.

## 10. Polylang / English impact

- Translated post types / taxonomies affected: none; existing request language
  and B2 selection are reused.
- PT immutable: yes.
- B1/B2: no policy change; target archives/pages retain their existing policy.
- Canonical, hreflang and language switcher: unchanged.
- Language-scoped cache keys: none added; the showcase helper is per-request and
  uses the existing language-aware ordered ID source.
- Completeness gate: not applicable; no translation rollout.

## 11. Security impact

- Capabilities/nonces: none; read-only public rendering.
- Sanitisation/escaping: retain existing escaped output and image helper.
- SQL: no direct SQL; WordPress query API only.
- REST surface: none.
- Secrets: none.

## 12. Performance impact

- Queries: one bounded all-published sponsor read for each target page, using
  the existing small sponsor directory dataset; no new query on `/apoiadores/`
  from the showcase.
- Caching: no new cache key or invalidation path.
- Assets/images: existing responsive image helper and fallback SVG remain.
- Measurement: targeted PHP contract plus local PT/EN HTTP responses and
  screenshots at representative desktop/mobile/dark states.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **no** |
| Will a deploy, upload or activation happen? | **no** |
| Who performs it, and how? | Not applicable. |
| What is the verification of the production result? | Not applicable; local verification only. |

## 14. Test plan

- In-process suite: `wp-content/themes/conexao-br-irlanda/tests/test-sponsor-directory-presentation.php`.
- Acceptance area: `tests/acceptance/matrices/routing.json` through the existing
  routing verifier.
- Script contract impact: none.
- Registry drift: `php scripts/generate-registry-docs.php --check`.
- Pass criteria: targeted and full suites introduce no new failures; each
  target response contains one showcase in header position; `/apoiadores/`
  contains zero showcase sections; all-published fixture appears even without
  `_sponsor_featured`.

## 15. Acceptance matrix plan

Add rows for `/guias/`, `/en/guias/`, `/eventos/`, `/en/eventos/`, `/cursos/`,
`/en/cursos/`, `/lazer/`, `/en/lazer/`, `/empregos/`, `/en/jobs/`, `/blog/`,
`/en/blog/`, `/apoiadores/` and `/en/apoiadores/`. Target rows assert 200, the
`sponsor-featured-directory` fragment, and the next page-specific control;
sponsor archive rows assert the showcase is absent. Exact row/assertion counts
will be recorded from the runner output.

## 16. Rollback plan

Revert the theme/template/helper/test/matrix changes as one logical change;
this restores the baseline sponsor-archive showcase placement and leaves all
content untouched. No content snapshot or deployment rollback is required.

## 17. Documentation plan

No evergreen route, data-model or deployment rule changes. Add the required
completion report and machine evidence only.

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/reports/2026-12-14-partner-showcase-placement.md` | Record scope, verification, limitations and rollback | `wp-repository`, `wp-http-acceptance-matrix`, `wp-testing` |

## 18. Release implications

- Component version bump(s): none; the theme has no version contract requiring
  a bump for this scoped template placement.
- Artifact allowlist: unchanged.
- Release: not in scope.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| Filters remain inside the shared header part and appear before the showcase | medium | Defer filter rendering in `archive.php` and assert following-control order |
| All partners accidentally become featured-only again | medium | Use the archive ordered-ID helper and add an unfeatured fixture assertion |
| English fallback duplicates a translated PT partner | low | Reuse existing B2 replacement IDs and test PT/EN responses |
| Doing too much: changing CSS, archive queries, or homepage presentation | medium | Limit diff to placement/data adapter/tests/matrix/report and review diff |

## 20. Verification gates

1. `./scripts/run-tests.sh --only theme` — targeted theme result and counts.
2. `./scripts/run-tests.sh --acceptance` — local request matrix result.
3. `./scripts/run-tests.sh` — full contract and regression comparison.
4. `./scripts/lint.sh` and `php scripts/generate-registry-docs.php --check` — static quality and registry drift.
5. Local screenshot capture for at least `/cursos/` and one other representative
   page, with PT/EN structure verified by the matrix.

## 21. Completion criteria

The reusable showcase renders once immediately after the page header on all six
requested page pairs, all published partners remain available in the existing
order, `/apoiadores/` is unchanged except for the removal of the extra
showcase, no unrelated files are touched, tests report real numbers, and the
completion report names any blocked or not-tested verifier explicitly.

_Last verified: 2026-12-14 by Codex_
