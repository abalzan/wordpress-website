# Plan — CI synthetic-site bootstrap: fail-closed prerequisites

| | |
|---|---|
| **Task title** | Make the CI fixture bootstrap prove its prerequisites instead of assuming them |
| **Date** | 2026-12-02 |
| **Author / agent** | Cline (agent), on request of @abalzan |
| **Branch** | `feature/modern-editorial-redesign` |
| **Repository baseline (starting SHA)** | `bece90ec13d13380207d7d63c0a8024dc2df0f54` |
| **Applicable skill(s)** | `wp-repository` (entry), `wp-translation-rollout`, `wp-testing` |
| **Plan status** | approved (work performed in the same session) |

## 1. Scope

Diagnose and fix the failure of GitHub Actions run `46925980798` (PR #16), job
`143620827559` ("Integration tests"), and keep every existing gate exactly as
strict as it was.

Concretely:

1. The synthetic-site bootstrap must **prove** that the shared
   `conexao-translation-rollout` engine, the `conexao-en-translation` stage
   plugin and Polylang are available **before** it does any work, and fail
   immediately with an actionable message when they are not.
2. A failed EN translation stage must stop the bootstrap at that stage instead
   of being collected and reported as a shortfall thirty seconds later.
3. `scripts/data/ci-fixture-posts.php` must not silently degrade to an **empty
   dataset** when the authored English manifest is unreadable.
4. `.github/workflows/ci.yml` must activate the translation plugins in one
   ordered call and then **verify by exit status** (`wp plugin is-active`, plus
   an `eval` that loads the engine class and the stage registrar) that they are
   actually active, so a silently-inert activation cannot reach the bootstrap.
5. Documentation of the CI contract (`docs/testing.md`, `scripts/README.md`,
   `tests/fixtures/README.md`) updated to match.

## 2. Explicit non-goals

- **Not** changing any permanent invariant: no floor lowered, no assertion
  weakened, no allowlist entry added, no gate turned informational. The
  `translation_completeness` gate keeps its `eligible PT >= 11` anti-vacuity
  floors and its `missing EN = 0` rule.
- **Not** touching `wp-content/themes/conexao-br-irlanda/tests/` at all — the
  gates are correct; the site they measured was wrong.
- **Not** authoring translations, editing an authored EN manifest, or adding a
  stage. The 50 missing guide translations and 31 missing page translations are
  produced by the **existing** `en-guide` / `en-page` / `en-post` stages once the
  engine is actually loaded; no new translation logic is written anywhere.
- **Not** inserting Polylang relationships by hand, and not adding a second
  translation engine or a second fixture lifecycle.
- **Not** changing `plugins.json`, the plugin set, load order or versions.
- **Not** fixing unrelated pre-existing debt (the 81 pre-existing
  `translation_completeness` violations covered by the documented allowlist, the
  legacy PHPCS baseline, the WP-CLI `.htaccess` warnings).
- **Not** merging PR #16, not pushing to `master`, not touching production or
  the Flutter/mobile repository.
- **Not** resetting or rebuilding the developer's local Docker volumes. All
  reproduction was done in a **separate Compose project** (`-p ci16repro`) with
  its own volumes and port 8081, which is destroyed at the end.

## 3. Relevant authoritative documents

| Fact | Owner |
|---|---|
| Change-safety rules, boundaries, "fail closed" | `AGENTS.md`, `docs/engineering-standard.md` §0 |
| Test layers, CI job contract, isolated DB | `docs/testing.md` |
| CLI contract of every script | `scripts/README.md` |
| Plugin facts (class, production, load order, dependencies) | `plugins.json` |
| Fixture inventory and exclusions | `tests/fixtures/README.md` |
| Translation engine and stage ownership | `docs/plugins/conexao-translation-rollout.md`, `docs/plugins/conexao-en-translation.md` |
| Polylang language policy | `docs/content-model.md` |

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-repository`, then `wp-translation-rollout` (English coverage), `wp-testing` (fixture/gate) |
| **Its preconditions** | branch and `git status --short` read; no production action; no uncommitted work of somebody else |
| **Its guardrails that bind this task** | no second engine; PT immutable; never weaken a gate to pass; dry-run/`--apply` separation; evidence in `docs/evidence/` |
| **Its verification commands** | `./scripts/run-tests.sh --only conexao-br-irlanda --php`, `python3 scripts/verify-permanent-gates.py`, `./scripts/lint.sh`, `php scripts/generate-registry-docs.php --check` |
| **Its evidence location** | `docs/evidence/2026-12-02-ci-fixture-bootstrap/` |

## 4. Current-state findings

Read from the real run (`gh run view 46925980798 --log`), not inferred:

1. `Activate the repository theme and plugins` **reported success**, and the log
   contains exactly **nine** `Success: Activated 1 of 1 plugins.` lines — the
   eight core plugins plus Polylang. The two lines
   `wp plugin activate conexao-translation-rollout` and
   `wp plugin activate conexao-en-translation`, and the diagnostic
   `wp plugin list`, produced **no output at all** between `16:31:04.36` and
   `16:31:06.11`, and had **no effect**: no
   `Plugin 'conexao-translation-rollout' activated.` line, no plugin table. Each
   `docker run` in that step takes ≈0.6 s, so the three invocations ran; they
   simply did nothing observable. Nothing in the workflow verified the result, so
   the step stayed green.
2. Consequently `scripts/bootstrap-ci-fixtures.php` step 6 failed all **seven**
   stages with `ERROR: The shared translation-rollout engine is not loaded.` and
   `scripts/run-en-translation.php exited 1`.
3. `scripts/data/ci-fixture-posts.php` derives its PT slug list from
   `conexao_en_translation_manifest_data_blog_v1()`, which lives in the
   `conexao-en-translation` plugin, and falls back to `$list = array()` when
   `function_exists()` is false. With the plugin inactive the dataset became
   **`dataset: 0 posts`** — a silent empty fixture, which is why the audit
   reported `post 2 (floor 11) SHORTFALL`.
4. Stage L then produced the red numbers: `translation_completeness 20 passed,
   3 failed, 82 violations (81 pre-existing, 1 new)` —
   `guide:missing_en 50`, `page:missing_en 31`, `post:empty_population 1`
   (`eligible 1 < floor 11`).
5. Comparison run `46686368694` (commit `501ffd40`, 2026-12-01, green) shows the
   same workflow and the same fixture code **with** the two activations
   succeeding, `wp plugin list` printing, `dataset: 34 posts`, and every gate
   green. `git diff 501ffd40..bece90e` under `.github/`, `scripts/` and
   `wp-content/plugins/` touches **one Python diagnostics file**. The regression
   is therefore an **unverified prerequisite**, not a code change: the pipeline
   had no way to distinguish "activated" from "silently not activated".

## 5. Proposed approach

**Chosen: make every prerequisite an explicit, exit-status-checked gate, and
remove the silent-empty fallback.**

1. `.github/workflows/ci.yml`, in the activation step:
   - activate the two translation plugins in **one** ordered call
     (`wp plugin activate conexao-translation-rollout conexao-en-translation`);
   - loop over **that same array** and run `wp plugin is-active <slug>`, which
     exits non-zero when the plugin is not active, emitting `::error::` and
     exiting 1 with the remediation text when it is not;
   - run one `wp eval` that requires `wp-admin/includes/plugin.php` and asserts
     `class_exists( 'Conexao_Translation_Rollout_Engine' )` **and**
     `function_exists( 'conexao_en_translation_register_stages' )` — i.e. the
     code is loaded, not merely listed in `active_plugins`;
   - keep `wp plugin list` (evidence).
2. `scripts/bootstrap-ci-fixtures.php`: a new **step 0 — prerequisites** that
   runs before any fixture write and fails closed, naming the missing piece, for:
   the engine class; the EN stage plugin's `conexao_en_translation_stage_ids()`;
   every stage id the orchestrator drives (one list, hoisted and reused by step
   6); engine **registration** of those stages (`get_stage()` non-null);
   Polylang (`pll_get_post`, `pll_default_language` — the audit currently guards
   it with `function_exists()` and would silently skip); and the existing runner
   script.
3. `scripts/bootstrap-ci-fixtures.php` step 6: a failed stage is **fatal at that
   stage**, with the stage name and exit code in the message.
4. `scripts/data/ci-fixture-posts.php`: `conexao_script_fail()` (a clean
   `ERROR:` line, not a stack trace) when the authored manifest function is
   unavailable; the dataset is derived from that manifest, so it can never be
   empty by accident again.

**Rejected options**

- *Re-run `wp plugin activate` in a retry loop until it sticks.* It hides a real
  signal instead of reporting it, and a provisioning step that has to guess
  whether it worked is the defect being fixed.
- *Let `bootstrap-ci-fixtures.php` activate plugins itself.* The orchestrator
  owns **order**, not environment provisioning; a fixture script must never
  mutate plugin state, and engineering standard §4.1 puts domain/setup logic in
  the plugin, not in a seeder.
- *Add `conexao-en-translation` as a hard dependency of `conexao-content` or a
  mu-plugin so it always loads.* It changes the product's plugin graph to work
  around a CI provisioning gap.
- *Lower the `post` floor, or allowlist the missing translations.* Forbidden by
  the task and by §0; the site, not the gate, was wrong.
- *Generate the PT post fixtures from a hand-written slug list.* It re-creates
  the earlier bug class (phantom slugs that no manifest row can pair with) and
  puts a second copy of the list in the repository.

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `.github/workflows/ci.yml` | activation step: one ordered activate + exit-status verification + engine assertion | a silently inert activation must fail loudly, at the right step |
| `scripts/bootstrap-ci-fixtures.php` | new step 0 prerequisites; stage failure is fatal | prove prerequisites before writing; no silent stage failure |
| `scripts/data/ci-fixture-posts.php` | fail closed instead of an empty dataset | `dataset: 0 posts` was the root of the `post` shortfall |
| `docs/testing.md` | CI contract paragraph | documents the verification |
| `scripts/README.md` | bootstrap row | documents the new fail-closed behaviour |
| `tests/fixtures/README.md` | posts-fixture row (count/precondition) | the row states what the file depends on |
| `docs/plans/…`, `docs/reports/…` | this plan and the report | §13.2 |

## 7. Files explicitly expected NOT to change

- `wp-content/themes/conexao-br-irlanda/tests/test-translation-completeness.php`
  and every other permanent gate — the rules are correct.
- `scripts/data/ci-fixture-guides.php`, `ci-fixture-events.php`,
  `ci-fixture-laois-ics.php` — unchanged datasets.
- `wp-content/plugins/conexao-translation-rollout/**`,
  `wp-content/plugins/conexao-en-translation/**` — the engine and the authored
  manifests are correct; they were simply not loaded.
- `plugins.json`, `compose.yaml`, `.github/scripts/isolated-test-database.sh`,
  `scripts/run-en-translation.php`, `scripts/run-polylang-setup.php`.
- existing `docs/evidence/**` (historical); new evidence goes in a new dated
  directory.

## 8. Content / data impact

- Records created: only the existing committed fixtures (50 PT guides, 34 PT
  posts, 3 sponsors, 22 events, 3 jobs, 247 leisure, 8 course providers) plus the
  EN records the existing stages create on the ephemeral CI database.
- Portable identifier strategy: PT **slug** only; no local post ID is used as
  identity anywhere in the changed files.
- Six-step contract (§5.2): N/A — no production content write; the target is the
  disposable CI database and the scripts remain dry-run by default.
- PT content changed: **no**.

## 9. Route / HTTP impact

- Routes added/removed/changed: none.
- Redirects: none.
- Sitemap: unchanged.
- HTTP matrix rows: none added; rows that were red because the site was
  half-built are expected to pass again.

## 10. Polylang / English impact

- Translated post types affected: `guide`, `page`, `post` (plus the field-level
  `leisure` / `course_provider` descriptions) — **through the existing stages
  only**.
- PT immutable: **yes**. The stages snapshot PT records and fail their numeric
  gate on drift; the audit reports `pt_drift = 0`.
- B1/B2: unchanged policy; linked EN translations (B1) with bidirectional
  Polylang relationships, created by the engine.
- Canonical / hreflang / switcher: no code change.
- Language-scoped cache keys: not affected.
- Completeness gate: must reach `missing EN = 0` for `guide`/`page`/`post` with
  the **existing** allowlist untouched.

## 11. Security impact

- Capabilities: none added; no admin screen, AJAX/REST endpoint or nonce touched.
- Sanitisation/escaping: the new `wp eval` payload is a fixed literal in the
  workflow; no shell interpolation of external data. `escapeshellarg` use in the
  orchestrator is unchanged.
- SQL: none added (WP APIs only).
- REST surface: unchanged.
- Secrets: none; `WP_APPLICATION_PASSWORD` handling unchanged.

## 12. Performance impact

- Queries added: none in the product. CI adds one `wp eval` (one container run,
  ≈0.6 s) and **removes** eight container runs by batching the plugin activation
  into a single `wp plugin activate`.
- Caching: no transient keys added or changed.
- Assets: none.
- Net CI effect: neutral to slightly faster; the failing path now stops within
  seconds instead of after a 54 s bootstrap.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **no** |
| Will a deploy, upload or activation happen? | **no** |
| Who performs it, and how? | nobody; this task is CI + repository tooling only |
| Verification of the production result | not applicable |

## 14. Test plan

- In-process suites: no new suite; the change is CI provisioning plus fixture
  preconditions. `./scripts/run-tests.sh --only conexao-br-irlanda --php` and
  the full `--php` layer must stay green, including
  `test-translation-completeness.php` over a **correctly built** site.
- Acceptance: `./scripts/run-tests.sh --acceptance` on the rebuilt synthetic
  site (`/blog/page/2/` and `/en/blog/page/2/` depend on the 34 posts).
- Script contracts: `./scripts/run-tests.sh --scripts-static` and
  `--scripts-runtime` must stay green (`verify-script-conventions.py` inspects
  `scripts/`).
- Registry drift: `php scripts/generate-registry-docs.php --check` (no
  `plugins.json` change expected — zero writes).
- Pass, numerically: fixture audit `SHORTFALL` count **0**; Stage L
  `translation_completeness` **exit=0, 0 failed, missing_en = 0** for guide,
  page and post; every other gate `exit=0`.

## 15. Acceptance matrix plan

No rows added or changed. Existing rows (`en-archive-en-blog-page-2`,
`pt-archive-blog-page-2`, the guide/leisure/sponsor rows) are unchanged; they
were failing only because the site was half-built.

## 16. Rollback plan

1. `git revert` the single commit (workflow + orchestrator + fixture data +
   docs) — no generated region and no registry change, so nothing to regenerate.
2. The ephemeral CI database needs no reversal (`docker compose down -v`
   destroys it). No local volume and no production record is touched.
3. Rollback does **not** cover a CI run already started (re-run to apply).

## 17. Documentation plan

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/testing.md` | CI job paragraph: what the activation step verifies and what the bootstrap asserts before writing | — |
| `scripts/README.md` | bootstrap row: prerequisites proven, EN stage failure fatal | — |
| `tests/fixtures/README.md` | posts fixture row: dataset derives from the authored manifest and fails closed | — |

## 18. Release implications

- Component versions: **unchanged**; no plugin or theme file is modified.
- Artifact allowlist: unchanged (`plugins.json` untouched).
- A release is **not** in scope.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| Verification passes but the underlying `docker run` hiccup recurs later | low | the failure now names the plugin, prints `wp plugin list`, and fails at the activation step in seconds instead of 40 s later in another step |
| A fatal EN stage could stop a run that previously "reported and continued" | medium | that is the requested behaviour; the audit already failed such a run, so no green run becomes red |
| `wp eval` payload quoting breaks in YAML | low | verified by replaying the exact step in a clean-room Compose project |
| Scope creep into the theme tests or the allowlist | medium | §2 and §7 forbid it; the diff is reviewed file by file |
| An empty posts dataset hiding behind the audit floor | low | the data file now fails before the floor is reached |

## 20. Verification gates

1. `php scripts/bootstrap-ci-fixtures.php --dry-run` on the clean room → step 0
   passes and names the prerequisites it verified.
2. `php scripts/bootstrap-ci-fixtures.php --apply --verify` on a **fresh**
   database → audit with zero shortfalls; `post >= 11`, `guide_en >= 11`,
   `post_en >= 11`.
3. `python3 scripts/verify-permanent-gates.py` → every gate `exit=0`,
   `translation_completeness` with `missing EN = 0`.
4. `./scripts/run-tests.sh --only conexao-br-irlanda --php` and the full `--php`
   layer → green.
5. `./scripts/run-tests.sh --acceptance` → green.
6. `php scripts/generate-registry-docs.php --check` → 0 writes, no drift.
7. `./scripts/lint.sh` → clean (no new PHPCS/PHPStan violation).
8. A new GitHub Actions run on `feature/modern-editorial-redesign` → green.

## 21. Completion criteria

Per `docs/engineering-standard.md` §14: the change is scoped and documented, the
targeted suite ran before the full suite, real numbers are in the report, no gate
was weakened, no production write occurred, and the workflow is green **when a
new run says so** — never from a local green alone.
