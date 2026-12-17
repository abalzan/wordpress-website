# Plan — Partner invitation on commemorative landing pages

| | |
|---|---|
| **Task title** | Add a quiet partner invitation after commemorative landing content |
| **Date** | 2026-12-14 |
| **Author / agent** | Copilot |
| **Branch** | `comemorative-events` |
| **Repository baseline (starting SHA)** | `4daa219360b02a74dc7a20136c8803332a6c71f5` |
| **Applicable skill(s)** | `wp-commemorative-event` |
| **Plan status** | approved |

## 1. Scope

Render one compact, bilingual editorial invitation to the existing partner
directory at the end of the shared commemorative landing-page shell. Use the
existing `conexao_lang_url('/apoiadores/')` helper, semantic HTML, existing
theme tokens and a normal keyboard-accessible link. Add focused regression
assertions and capture local desktop/mobile screenshots.

## 2. Explicit non-goals

Do not change event selection, scheduling, records, package identities,
placement IDs, ambient behavior, homepage hero, sponsor data/archive, routes,
or JavaScript. Do not create landing pages for packages that do not currently
have one. Do not deploy, publish, or write production data.

## 3. Relevant authoritative documents

`AGENTS.md`; `docs/engineering-standard.md`; `docs/commemorative-events.md`;
`docs/commemorative-content.md`; `docs/plugins/conexao-commemorative.md`;
`docs/themes/conexao-br-irlanda.md`; `docs/routing.md`; `docs/testing.md`.

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-commemorative-event` |
| **Its preconditions** | Correct branch and baseline recorded; reuse the running local stack; no production access or database writes. |
| **Its guardrails that bind this task** | Theme-only presentation; reuse the shared landing shell and existing URL helper; preserve package/event behavior; no new placement, route, script, data, or asset. |
| **Its verification commands** | `./scripts/run-tests.sh --only conexao-br-irlanda`; permanent gates; local browser checks at existing landing and unrelated/home routes; targeted lint. |
| **Its evidence location** | `docs/evidence/2026-12-14-partner-invitation/` |

## 4. Current-state findings

The shared `template-parts/commemorative/landing-page.php` renders package
content inside `.ce-landing`; Christmas and New Year are the only packages with
dedicated landing placements. The archive helper maps `/apoiadores/` to
`/en/apoiadores/` in English. The local stack is already running and the
Christmas page is available. The branch is `comemorative-events`, HEAD is
`4daa219360b02a74dc7a20136c8803332a6c71f5`, the worktree is clean, and nine
pre-existing stashes will remain untouched.

## 5. Proposed approach

Append an accessible section to the shared landing shell after the package
template returns. Choose the user-provided PT/EN copy based on the current
language slug; resolve the CTA with `conexao_lang_url()`. Add restrained
token-based surface, border, accent, focus, hover, and mobile-stack styles to
the already conditional commemorative stylesheet. Extend the existing landing
suite to assert one instance, correct language/copy/URL, final ordering, and no
output on unrelated pages. Document the shared-shell behavior. This is preferred
over per-package edits or a new placement because the shared shell already owns
all applicable landing compositions.

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/themes/conexao-br-irlanda/template-parts/commemorative/landing-page.php` | Append bilingual invitation after package content | Shared presentation ownership |
| `wp-content/themes/conexao-br-irlanda/assets/css/commemorative.css` | Add scoped responsive, dark-aware callout styles | Reuse existing tokens/framework |
| `wp-content/themes/conexao-br-irlanda/tests/test-commemorative-landing-page.php` | Assert localized markup/link/order and unrelated-route absence | Behavior regression coverage |
| `docs/commemorative-events.md` | Record the shared-shell closing section | Keep architecture reference current |
| `docs/plans/2026-12-14-commemorative-partner-invitation.md` | This pre-change plan | Required for multi-file work |
| `docs/reports/2026-12-14-commemorative-partner-invitation.md` | Summarize actual delivery and verification | Commemorative workflow report |
| `docs/evidence/2026-12-14-partner-invitation/` | Desktop and mobile screenshots | User-requested visual evidence |

## 7. Files explicitly expected NOT to change

`wp-content/plugins/`; `inc/commemorative-presentations.php`;
`front-page.php`; homepage hero and ambient templates/styles/scripts;
`plugins.json`; partner data/administration/archive; routing and redirect code;
event records, metadata, schedules, and local WordPress content.

## 8. Content / data impact

- Records created / updated / deleted: **none**.
- Portable identifier strategy: **not applicable**.
- No content write, database mutation, or snapshot required.
- PT content and records remain unchanged; only the UI strings vary by current
  language.

## 9. Route / HTTP impact

- Routes added, removed or changed: **none**.
- CTA uses the existing directory: `/apoiadores/` in PT and
  `/en/apoiadores/` in EN.
- Redirects, sitemap, and HTTP matrix: **unchanged**.

## 10. Polylang / English impact

- No translated records, taxonomies, cache, or language ownership changes.
- PT remains immutable.
- Existing `conexao_lang_url('/apoiadores/')` provides the EN archive path;
  neither URL nor route behavior is reimplemented.
- No completeness gate is affected.

## 11. Security impact

No capability, nonce, SQL, REST, endpoint, or secret changes. Escape the URL
with `esc_url()` and all copy with `esc_html()`; use a native anchor.

## 12. Performance impact

No query or new asset request. The invitation uses the already conditional
commemorative stylesheet, adds no JavaScript and no animation.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **no** |
| Will a deploy, upload or activation happen? | **no** |
| Who performs it, and how? | Not in scope |
| What is the verification of the production result? | Not in scope |

## 14. Test plan

- Update `test-commemorative-landing-page.php` for PT/EN markup, single
  occurrence, localized archive URL, and placement after package content.
- Preserve its unrelated-page absence assertions.
- Run the theme PHP suites and permanent invariant gates.
- Browser-check the available Christmas and New Year landing pages, homepage,
  unrelated page, PT/EN destinations, light/dark themes, desktop/mobile
  overflow, focus, and screenshot evidence.
- The shared shell is package-agnostic. Halloween, St Patrick's Day, Easter,
  Valentine's Day, and Mother's Day currently do not declare dedicated landing
  placements, so their landing-page appearance is not an applicable runtime
  assertion and no such routes will be added for this task.

## 15. Acceptance matrix plan

No HTTP route contract changes or acceptance-matrix rows are required. The
in-process landing suite asserts both existing language routes and the
unrelated-page exclusion; browser checks cover both supported landing packages.

## 16. Rollback plan

Revert only the invitation markup, its scoped CSS, the focused assertions, and
the related documentation/evidence in this change. No content or production
rollback is needed.

## 17. Documentation plan

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/commemorative-events.md` | Note that the shared landing shell ends with a localized partner-directory invitation | None |
| `docs/reports/2026-12-14-commemorative-partner-invitation.md` | Record final checks, scope limits, and evidence | None |

## 18. Release implications

No version bump, artifact change, release, or production action is in scope.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| Invitation competes visually with event content | Low | Keep it compact, neutral, token-based, and after the content |
| English CTA falls back to the PT URL | Low | Use existing helper and assert `/en/apoiadores/` |
| Expanding into unsupported packages or new placements | Medium | Preserve current package registry and test only existing landing routes |

## 20. Verification gates

1. `./scripts/run-tests.sh --only conexao-br-irlanda`
2. `python3 scripts/verify-permanent-gates.py`
3. Local browser review and screenshots for both supported landing packages;
   check homepage, unrelated route, theme contrast, keyboard focus, and viewport
   overflow.
4. Targeted PHPCS/PHP syntax checks for changed production PHP.

## 21. Completion criteria

One localized, accessible section renders at the end of each existing
commemorative landing page; no unrelated route or homepage hero changes;
tests and applicable gates pass; screenshots are captured; production remains
untouched; report states all unavailable checks honestly.
