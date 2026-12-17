# Report — New Year signature experience

| | |
|---|---|
| **Stage / task name** | New Year commemorative experience |
| **Date** | 2026-12-13 |
| **Author / agent** | Copilot |
| **Branch** | `comemorative-events` |
| **Start SHA** | `b190ee20352d45ae6a5c64eea506251793ec1c2a` |
| **Final SHA** | `b190ee20352d45ae6a5c64eea506251793ec1c2a` (uncommitted worktree) |
| **Working tree at finish** | Dirty: 16 modified, 7 added, 0 deleted; all are listed below |
| **Skills followed** | `wp-repository`, `wp-commemorative-event`, `wp-testing`, `wp-update-docs`; security checklist from `wp-security-review` |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md`, `docs/testing.md`, `docs/commemorative-events.md`, `docs/plugins/conexao-commemorative.md`, `docs/themes/conexao-br-irlanda.md`, `scripts/README.md` |

## 1. Scope completed

- Added the New Year homepage band using the existing dismissal state and
  `new_year-hero-840.webp`; localized copy links directly to the New Year landing
  slug, independently of event-specific CTA overrides.
- Kept a single welcome dialog, package-scoped selectors and markup, preview
  repeatability, and the server-rendered fallback for missing JavaScript or
  dialog API support.
- Completed the New Year landing presentation and shared-light/ambient
  enhancements already in progress, and extended the existing landing-page
  admin/CLI workflow with allowlisted New Year definitions.
- Fixed unique timeline SVG IDs, stale package-scoped selector assertions, and
  unknown-package fall-through in admin plan/snapshot/verification methods.
- No Christmas presentation or dismissal behavior was changed.

## 2. Scope not completed

The local public surface does not expose New Year landing pages for these
slugs, and the visitor routes are not usable. The underlying record state was
not conclusively resolved. No local content write or production operation was
performed in this resumed work.

## 3. Files added / modified / deleted

**7 added, 16 modified, 0 deleted.**

Added:

- `docs/plans/2026-12-13-new-year-signature-experience.md`
- `docs/reports/2026-12-13-new-year-signature-experience.md`
- `docs/evidence/2026-12-13-new-year/verification.txt`
- `tests/node/new-year-shared-light.test.js`
- `wp-content/themes/conexao-br-irlanda/template-parts/commemorative/new_year/shared-light.php`
- `wp-content/themes/conexao-br-irlanda/template-parts/commemorative/new_year/spark.php`
- `wp-content/themes/conexao-br-irlanda/tests/test-commemorative-new-year-journey.php`

Modified:

- `docs/commemorative-events.md`
- `docs/plugins/conexao-commemorative.md`
- `docs/themes/conexao-br-irlanda.md`
- `scripts/README.md`
- `scripts/seed-commemorative-landing-pages.php`
- `tests/node/new-year-welcome.test.js`
- `tests/scripts/verify-commemorative-runtime.py`
- `wp-content/plugins/conexao-commemorative/includes/class-conexao-commemorative-landing-admin.php`
- `wp-content/plugins/conexao-commemorative/languages/conexao-commemorative.pot`
- `wp-content/plugins/conexao-commemorative/tests/test-commemorative-landing-admin.php`
- `wp-content/themes/conexao-br-irlanda/assets/css/presentations/new_year.css`
- `wp-content/themes/conexao-br-irlanda/assets/js/presentations/new_year/new_year.js`
- `wp-content/themes/conexao-br-irlanda/languages/conexao-br-irlanda.pot`
- `wp-content/themes/conexao-br-irlanda/template-parts/commemorative/new_year/hero.php`
- `wp-content/themes/conexao-br-irlanda/template-parts/commemorative/new_year/landing.php`
- `wp-content/themes/conexao-br-irlanda/tests/test-commemorative-packages.php`

No files outside the repository were changed intentionally. No Christmas
presentation files or registry/deployment files were modified.

## 4. Runtime impact

After public dismissal, the existing New Year welcome controller selects the
`dismissed` state for the tab session and the package-scoped band becomes
visible. The band is absent while the dialog is open and in preview. The
existing session key remains in use; no cookie, database option, analytics or
second dialog was added. The fallback stays available when enhancement cannot
run.

## 5. Content / data impact

No shared local or production WordPress content was changed. New Year seed
definitions create only missing PT/EN pages and are exposed through the
existing preview/snapshot/apply admin workflow. PHP suites used an isolated
test database and passed their fixture cleanup.

## 6. Polylang impact

The New Year page pair is represented as PT canonical plus linked EN
translation. The plugin suite verifies the PT/EN relationship in its isolated
database. No shared local record was found by the public REST slug queries;
therefore no real-page pairing or PT-unchanged assertion was performed against
the shared local site.

## 7. Route / HTTP impact

No route mechanism was added. Manual local checks returned:

- `/` → **200**
- `/ano-novo/` → **404**
- `/en/new-year/` → **301** to an unrelated event URL
- REST queries for `ano-novo` (`lang=pt`) and `new-year` (`lang=en`) → empty
  arrays

The CTA markup points to the intended localized landing page, but end-to-end
landing-page HTTP behavior is not verified until the missing PT/EN records are
created. No HTTP acceptance matrix was run; `--only theme` reported no matching
acceptance suites.

## 8. Production actions

| Action | Performed? | Detail |
|---|---|---|
| Production write | **no** | |
| Deploy / upload | **no** | |
| Plugin activation | **no** | |
| Content or database mutation | **no** | PHP tests used an isolated disposable database |

## 9. Verification commands and results

| Command | Exit | Result |
|---|---:|---|
| `node --test tests/node/new-year-welcome.test.js tests/node/new-year-shared-light.test.js` | 0 | 17 passed, 0 failed |
| `./scripts/run-tests.sh --only theme` | 1 | 79 suites: 65 passed, 14 failed; 5,239 assertions passed, 175 failed. New Year journey: 26 passed; commemorative package contract: 388 passed |
| `./scripts/run-tests.sh --only conexao-commemorative` | 0 | 9 suites, 9 passed; 397 assertions passed, 0 failed |
| `./scripts/run-tests.sh --scripts` | 0 | 22 suites, 22 passed; commemorative runtime gate: 164 passed |
| `./scripts/lint.sh` | 0 | PHP syntax clean (612 files), no new PHPCS baseline violations, PHPStan level 5 clean |
| `./scripts/i18n-make-pot.sh --apply conexao-br-irlanda` | 0 | Theme catalogue regenerated |
| `./scripts/i18n-make-pot.sh --apply conexao-commemorative` | 0 | Plugin catalogue regenerated; freshness gate passed |
| `git diff --check` | 0 | No whitespace errors |
| `git diff --exit-code -- wp-content/themes/conexao-br-irlanda/assets/css/presentations/christmas.css wp-content/themes/conexao-br-irlanda/assets/js/presentations/christmas` | 0 | Christmas implementation unchanged |

### Regression comparison

The first resumed full theme run, before the duplicate-ID and selector-contract
fixes, had 79 suites (63 passed, 16 failed; 5,229 assertions passed, 181
failed). The final theme run passes both affected New Year suites; the same 14
other suites remain failing. No change in this task touches their Jobs,
Leisure, REST-language or translation-fixture behavior. These failures are
listed below and are not represented as a clean full-theme pass.

### HTTP acceptance

No acceptance suites matched the theme component filter. The local HTTP probes
above failed to establish usable New Year landing routes; see §13.

## 10. Failure proofs / negative tests

- New Year runtime cases exercise preview repeatability, storage denial,
  dismissed-state persistence, the missing-dialog fallback and idempotent boot.
- The commemorative landing admin suite exercises unauthenticated and
  nonce-less handler refusals, unknown-package fail-closed behavior, dry-run,
  idempotence and PT/EN linking.
- The static script gate's write-endpoint authorization and commemorative
  runtime checks passed. No new fault-injection run was performed specifically
  for this report.

## 11. Known failures in the full theme run

These same 14 suites failed in the first resumed theme run and in the final run:

`test-en-jobs-shared-slug.php`, `test-leisure-location-services.php`,
`test-stage41-rest-language.php`, `test-blog-en-translation.php`,
`test-commemorative-gate-assets.php`, `test-guide-en-translation.php`,
`test-homepage-shortcut-consolidation.php`, `test-job-en-translation.php`,
`test-jobs-en-language.php`, `test-polylang-foundation.php`,
`test-stage32-bilingual.php`, `test-stage33-bilingual.php`,
`test-stage45-pages.php`, and `test-translation-completeness.php`.

The failures report existing local content/translation mismatches and one
Polylang warning. They are outside the changed behavior; their identical
presence in the first and final theme runs is the comparison evidence.

## 12. Limitations

- Local REST slug queries returned empty and the landing routes failed; the
  underlying record state was not conclusively resolved. Verify/create the
  PT/EN pair through the landing-page admin workflow before public use.
- Production is WordPress.com and was neither accessed nor changed.
- The full theme component retains the 14 failures listed in §11; no claim of
  full-suite success is made.

## 13. Evidence paths

- [`docs/evidence/2026-12-13-new-year/verification.txt`](../evidence/2026-12-13-new-year/verification.txt) — command summaries, suite counts and local HTTP observations.

## 14. Documentation updated

Updated the commemorative event, theme, plugin and script references for the
New Year package, band state, landing-page workflow and selector contract.

## 15. Rollback / recovery

Revert the listed code and documentation changes to restore the baseline. No
content rollback is required because no local shared or production pages were
created or changed. If an operator later applies the landing-page seed, use
its pre-write snapshot and remove only records created by that apply run.

## 16. Final status

**PASS WITH LIMITATION** — the New Year implementation and its PHP, Node,
static, and lint checks pass, but local landing routes are not usable until
the PT/EN page pair is seeded, and 14 unrelated theme suites remain failing.
