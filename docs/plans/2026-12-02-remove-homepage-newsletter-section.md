# Plan — remove the homepage newsletter band

| | |
|---|---|
| **Task title** | Remove the `.newsletter-section` band from the homepage (markup + presentation) |
| **Date** | 2026-12-02 |
| **Author / agent** | Cline (agent) |
| **Branch** | `feature/modern-editorial-redesign` |
| **Repository baseline (starting SHA)** | `5575797` (`feat: restore three-column layout for Jobs page opportunities grid`) |
| **Applicable skill(s)** | `wp-repository` (scope/reuse/architecture), `wp-update-docs` (component inventory + CSS contract), `wp-testing` (suite contract update) |
| **Plan status** | approved (requested by the maintainer) |

## 1. Scope

Delete the newsletter call-to-action band from the homepage: drop the
`get_template_part()` call from `front-page.php`, delete the now-unreferenced
template part, remove its presentation from the homepage-only stylesheet
(`assets/css/home.css`) and the newsletter-only selectors from the shared
typography layer (`assets/css/design-system.css`), and update the two contract
suites and the component documentation that pin the band's existence.

## 2. Explicit non-goals

- **Not** the `/newsletter/` page or its Polylang pair: `conexao_resolve_shared_slug_page_request()`,
  the shared-slug allowlist (`blog`, `newsletter`), `tests/test-stage45-pages.php`,
  `tests/test-stage32-bilingual.php`, `tests/test-en-jobs-shared-slug.php` and the
  `conexao-en-translation` shared-slug suite are untouched. The newsletter
  *page* is a different artifact from this homepage band.
- **No** newsletter backend/integration change: the form was decorative
  `action="#"` markup with no handler; there is no plugin, option, CPT, meta key
  or endpoint behind it to remove.
- **No** redesign of the neighbouring bands, no retuning of `.quote-section` or
  `.section--jobs` spacing, no reordering of the remaining sections.
- **No** attempt to "fix" the pre-existing staleness found while scoping (the
  `.section--sponsors` strip sentences in `docs/frontend.md` §550 and
  `docs/themes/conexao-br-irlanda.md` §232, and the pre-existing stale `.pot`).
  They are recorded as baseline, not repaired, so this diff stays one concern.
- **No** catalogue regeneration (`wp i18n make-pot`): the theme `.pot` never
  carried these msgids and is already stale in the baseline (see §4);
  regenerating it would rewrite the whole catalogue inside this commit.

## 3. Relevant authoritative documents

| Fact | Owner |
|---|---|
| Change-safety rules (§0), definition of done (§12/§14) | `docs/engineering-standard.md` |
| Theme template-part inventory, visual layer per route | `docs/themes/conexao-br-irlanda.md` |
| Homepage CSS/typography contract, template-part table, asset layers | `docs/frontend.md` |
| Suite discovery and the layer contract | `docs/testing.md` + the suites |

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-repository` → `wp-testing` / `wp-update-docs` |
| **Its preconditions** | clean tree on the feature branch, no production action, inspect before editing |
| **Its guardrails that bind this task** | one concern per change; no gate weakened to make a change pass; documentation owner updated with the code |
| **Its verification commands** | `./scripts/run-tests.sh --only conexao-br-irlanda` (theme component), direct single-suite runs through `scripts/conexao-test-exec.sh`, `./scripts/lint.sh`, HTTP + Chromium checks on the local stack |
| **Its evidence location** | `docs/evidence/2026-12-02-remove-homepage-newsletter/` |

## 4. Current-state findings

- `front-page.php:622` calls `get_template_part( 'template-parts/newsletter-section' )`
  between the jobs band and the quote band. It is the **only** call site in the
  repository (`grep` over `wp-content/`, `templates/`, `tests/`).
- `template-parts/newsletter-section.php` renders `<section class="newsletter-section">`
  with six `esc_*_e()` strings and an unhandled `action="#"` form.
- `assets/css/home.css` carries the band twice: §2 (light) lines 728–841 and §3
  (dark) lines 843–880, both "verbatim from master", plus a mobile flex `order: 8`
  slot at lines 943–946. `main.css` and `dark-mode.css` carry **no** newsletter
  rule (`grep -c newsletter main.css` → 0); `editorial.css` mentions it only in
  comments.
- `assets/css/design-system.css` groups four newsletter-only selectors into three
  shared typography rules: `.newsletter-title` (H2), `.newsletter-form-subtitle`
  + `.newsletter-privacy` (secondary text), `.newsletter-btn` (buttons).
- `tests/test-homepage-restored-layout.php` pins the band (selector list §2, the
  dark-theme surfaces, the order anchor §3, "restored and rendered exactly once" §4).
- `tests/test-homepage-mobile-events-heading-row.php` pins the mobile order map
  including `newsletter-section => 8` and `quote-section => 9`.
- Rendered baseline (local Docker,
  `docs/evidence/2026-12-02-remove-homepage-newsletter/01-before-rendered-sections.txt`):
  `/` and `/en/` return 200 with nine `<section>`s, the 8th being
  `newsletter-section`.
- Pre-existing, not caused by this change: `tests/scripts/verify-i18n-freshness.py`
  already reports the theme `.pot` stale (`1 pre-existing, 0 new`);
  `tests/browser/verify-sponsor-carousel-mobile-browser.py` already fails because
  it asserts a `.section--sponsors` strip the earlier restoration removed; the
  `.pot` contains none of these msgids.

## 5. Proposed approach

Chosen: **delete the markup and its styles** (option A). The band is a
presentation-only template part with no data, no query, no option and no handler,
so removal is a pure subtraction.

Rejected options:
- `display: none` / conditional guard — explicitly forbidden by the request, and
  it would leave dead bytes and dead markup for assistive tech and crawlers.
- Keep the part for archives — no archive renders it (one call site), so the
  part is homepage-only in practice and its "homepage + archives" docblock was
  already stale.

Layout: every neighbouring band is independently padded
(`.section { padding: 80px 0 }`, `.section--gray` is a background only,
`.quote-section { padding: var(--space-7) 0 }`), and the same
`jobs band → quote-section` adjacency already exists on `archive.php`,
`search.php`, `page.php`, `page-empregos.php` and `home.php`. No margin, padding
or empty-container cleanup is required; the mobile `order` ladder is renumbered
`quote-section: 9 → 8` so no gap remains in the sequence.

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/front-page.php` | remove one `get_template_part()` line | the band must not render |
| `wp-content/themes/conexao-br-irlanda/template-parts/newsletter-section.php` | **delete** | no call site remains |
| `wp-content/themes/conexao-br-irlanda/assets/css/home.css` | delete §2 + §3, drop the `order: 8` slot, renumber quote, update the file header contents | presentation of a deleted band |
| `wp-content/themes/conexao-br-irlanda/assets/css/design-system.css` | drop four newsletter-only selectors from three grouped rules | newsletter-specific styling no longer used |
| `wp-content/themes/conexao-br-irlanda/inc/assets.php` | comment only | its layering note named the band |
| `wp-content/themes/conexao-br-irlanda/tests/test-homepage-restored-layout.php` | update contract | pins the band's existence |
| `wp-content/themes/conexao-br-irlanda/tests/test-homepage-mobile-events-heading-row.php` | update contract | pins the mobile order slot |
| `docs/frontend.md` | template-part table, typography row, homepage order line | owner of those facts |
| `docs/themes/conexao-br-irlanda.md` | template-part table, `home.css` layer description | owner of those facts |
| `docs/plans/2026-12-02-…md`, `docs/reports/2026-12-02-…md`, `docs/evidence/2026-12-02-…/` | new | §13.2 / §9.2 |

## 7. Files explicitly expected NOT to change

- `wp-content/plugins/**` — no newsletter plugin, endpoint or option exists; the
  band had no server behaviour.
- `assets/css/main.css`, `assets/css/dark-mode.css`, `assets/css/editorial.css`,
  `assets/css/header-nav.css` — they define no newsletter rule; the band's rules
  are homepage-only.
- `footer.php`, `header.php`, `template-parts/quote-section.php`,
  `template-parts/featured-sponsors.php`, `template-parts/job-resources.php`,
  and the quick-access / help / latest-news / events bands.
- `plugins.json` and every generated registry table.
- `languages/**` — the theme `.pot` never listed these msgids; the `.po`/`.mo`
  entries become unused but regenerating is out of scope (see §2).
- `tests/browser/verify-sponsor-carousel-mobile-browser.py` — already failing on
  this branch for an unrelated removed strip; recorded, not touched.

## 8. Content / data impact

- Records created / updated / deleted: **none**.
- Portable identifiers: not applicable (no record is touched).
- Content writes: **no** — the six-step §5.2 contract does not apply.
- PT content changed: **no**. No post, page, term, menu or option is written.

## 9. Route / HTTP impact

- Routes added / removed / changed: **none**. `/` and `/en/` keep their URL,
  title, canonical, hreflang and status.
- Redirects: none. Sitemap: unchanged (the band was never a route).
- HTTP matrix rows: no schema change; `/` and `/en/` are re-checked for status,
  section presence and absence.

## 10. Polylang / English impact

- Translated post types / taxonomies affected: **none**.
- PT immutable: **yes** — no record is read or written.
- B1/B2 fallbacks: unchanged.
- Canonical / hreflang / language switcher: unchanged; `/en/` receives the same
  subtraction as `/`.
- Language-scoped cache keys: untouched (no query, no transient involved).
- Completeness gate: unchanged.

## 11. Security impact

- Capabilities: none (presentation only, no write path).
- Nonces: none added or removed.
- Sanitisation / escaping: the removed markup was escaped; nothing new is
  printed.
- SQL: none. REST surface: **no change**. Secrets: none.

## 12. Performance impact

- Queries: none added, none removed (the band ran no query).
- Caching: no key change.
- Assets: `home.css` shrinks by the removed blocks (measured in the report); one
  template-part include and its markup disappear from the homepage render.
- Expected measurable improvement: smaller homepage HTML and CSS, measured by
  the byte counts of `GET /` and `assets/css/home.css` before/after.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **no** |
| Will a deploy, upload or activation happen? | **no** |
| Who performs it, and how? | Nobody in this task; a later release uploads the theme ZIP through wp-admin |
| What is the verification of the production result? | Not performed here; local + CI evidence only |

## 14. Test plan

- Updated in-process suites: `theme/conexao-br-irlanda/test-homepage-restored-layout.php`,
  `theme/conexao-br-irlanda/test-homepage-mobile-events-heading-row.php`.
- Acceptance: no matrix row change; `/` and `/en/` re-checked over HTTP.
- Script contract: unaffected.
- Registry drift: not applicable (`plugins.json` untouched).
- Pass, numerically: both updated suites report `0 failed`, and the rendered
  homepage contains `0` occurrences of `newsletter-section`.

## 15. Acceptance matrix plan

No new rows. The existing homepage row keeps `expect_status 200`; the
`expect_absent` evidence (`newsletter-section`) and `expect_contains`
(`section--jobs`, `quote-section`, the footer) are exercised by the HTTP check in
§9 and captured as evidence.

## 16. Rollback plan

`git revert` the single commit (or restore the deleted template part, the
`get_template_part()` line, the two CSS blocks and the two suite blocks from
`5575797`). Nothing to reverse in content or configuration, because nothing was
written.

## 17. Documentation plan

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/frontend.md` | drop the template-part row, the `.newsletter-title` typography row, and "newsletter" from the homepage order line | n/a |
| `docs/themes/conexao-br-irlanda.md` | drop the template-part row and the newsletter clause from the `home.css` layer description | n/a |

## 18. Release implications

- Component version bump: not required for a presentation deletion on a feature
  branch; a release is out of scope here.
- Artifact allowlist: unchanged (`plugins.json` untouched).
- A release is **not** in scope.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| A hidden second call site renders the part elsewhere | Low | `grep` over the whole repository before deleting; the suite asserts the part is gone |
| Removing grouped selectors from `design-system.css` changes another component | Low | only the four newsletter-only members are removed; no other member of those groups is touched; suites re-run |
| Leaving a visual gap where the band was | Low | neighbours are independently padded; verified in the rendered HTML and by the mobile order renumbering |
| Scope creep into the pre-existing `.section--sponsors` doc drift | Medium | explicitly a non-goal; recorded in the report instead |

## 20. Verification gates

1. `php -l` on every touched PHP file → 0 syntax errors.
2. `./scripts/run-tests.sh --only conexao-br-irlanda` → `test-homepage-restored-layout.php` 0 failed.
3. The same component run → `test-homepage-mobile-events-heading-row.php` 0 failed.
4. `./scripts/run-tests.sh` → no new failure versus the baseline.
5. `./scripts/lint.sh` → no new violation.
6. `GET /` and `GET /en/` → 200, `newsletter-section` count 0, jobs + quote + footer present.
7. `php scripts/generate-registry-docs.php --check` → no drift.

## 21. Completion criteria

`docs/engineering-standard.md` §14 with real numbers: the two suites green, the
full run compared to the baseline, the rendered homepage proven free of the band
in both languages, the docs updated, no production action, and the report stating
its limitations.


