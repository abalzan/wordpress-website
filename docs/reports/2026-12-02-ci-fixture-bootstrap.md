# Report — CI synthetic-site bootstrap: fail-closed prerequisites

| | |
|---|---|
| **Stage / task name** | Fix the PR #16 CI failure (run 46925980798): fail-closed fixture prerequisites |
| **Date** | 2026-12-02 |
| **Author / agent** | Cline (agent), on request of @abalzan |
| **Branch** | `feature/modern-editorial-redesign` |
| **Start SHA** | `bece90ec13d13380207d7d63c0a8024dc2df0f54` |
| **Final SHA** | n/a — delivered as an **uncommitted working-tree change** for review; no push was made, so no new CI run exists (§9) |
| **Working tree at finish** | dirty by design — the change under review; no unrelated file touched |
| **Skills followed** | `wp-repository`, `wp-translation-rollout`, `wp-testing` |
| **Authoritative docs consulted** | `AGENTS.md`, `docs/engineering-standard.md`, `docs/testing.md`, `scripts/README.md`, `plugins.json`, `tests/fixtures/README.md` |
| **Plan** | [`docs/plans/2026-12-02-ci-fixture-bootstrap-prerequisites.md`](../plans/2026-12-02-ci-fixture-bootstrap-prerequisites.md) |
| **Evidence** | [`docs/evidence/2026-12-02-ci-fixture-bootstrap/`](../evidence/2026-12-02-ci-fixture-bootstrap/) |
| **Status** | **PASS WITH LIMITATION** — every local verifier ran and passed (§6); a hosted GitHub Actions run has not yet confirmed the fix (§9) |

## 1. Root causes

There was **one** initiating cause and **two** amplifying defects.

### 1a. The translation-rollout engine was never activated (initiating cause)

`.github/workflows/ci.yml` *did* contain `wp plugin activate conexao-translation-rollout`
and `wp plugin activate conexao-en-translation`, and the step reported success — but
in run `46925980798` those two commands and the `wp plugin list` after them
produced **no output at all** and **no effect**:

- the job log contains exactly **9** `Success: Activated 1 of 1 plugins.` lines —
  the 8 core plugins plus Polylang;
- it contains **zero** `Plugin 'conexao-translation-rollout' activated.` lines and
  **no** `wp plugin list` table (`auto_update` header absent);
- the three invocations occupied `16:31:04.36 → 16:31:06.11` (≈0.58 s each, the
  same as a working call), and the step still exited 0.

Nothing in the workflow asked the site whether the plugins were *actually* active,
so the step could not distinguish "activated" from "silently inert". The failure
then surfaced 40 seconds later, in a different step, as
`ERROR: The shared translation-rollout engine is not loaded.`

This is a **transient environment fault on the runner** (the `docker run`
invocations ran but did not take effect), not a code regression: the last green run
`46686368694` on `501ffd40` is byte-identical for `.github/`, `scripts/` and
`wp-content/plugins/` apart from one diagnostics Python file. The `post` of the
failing commit — `bece90e` — changes only theme templates, theme tests and docs.

### 1b. The bootstrap did not verify its prerequisites (amplifier #1)

`scripts/bootstrap-ci-fixtures.php` assumed the engine was loaded. It discovered
the opposite seven times, collected the failures into a counter, **carried on to the
end of the run**, and reported `created=121, updated=0, errors=10` followed by an
audit shortfall. A site whose English half does not exist was still reported as
121 created records.

### 1c. The PT post fixture degraded silently to an empty dataset (amplifier #2)

`scripts/data/ci-fixture-posts.php` derives its slug list from
`conexao_en_translation_manifest_data_blog_v1()`, which ships in the
`conexao-en-translation` plugin, and fell back to `$list = array()` when
`function_exists()` returned false. With the plugin inactive that produced
`dataset: 0 posts` — a fixture set indistinguishable from "already built" until the
audit reached `post 2 (floor 11) SHORTFALL`.

### 1d. Consequence — the red Stage L numbers were symptoms, not causes

`translation_completeness exit=1 20 passed, 3 failed, 82 violations (81
pre-existing, 1 new, 294 allowlisted)`:

| Violation | Value | Cause |
|---|---:|---|
| `post_type:guide:missing_en` | 50 | the 50 PT guides existed; `en-guide` never ran |
| `post_type:page:missing_en` | 31 | the PT pages existed; `en-page` never ran |
| `post_type:post:empty_population` | 1 (`eligible 1 < 11`) | the PT post fixture was empty (1c) |

Nothing was wrong with the invariant. The site it measured was half-built.

## 2. Scope completed

1. **`.github/workflows/ci.yml`** — the two translation plugins are activated in
   **one** ordered call and then **verified by exit status**:
   `wp plugin is-active` per slug (non-zero when inactive → `::error::` + exit 1,
   with the plugin list printed and the remediation command named), plus one
   `wp eval` that requires `wp-admin/includes/plugin.php` and asserts the engine
   class, the stage registrar and both `active_plugins` entries — the exact
   predicate `scripts/run-en-translation.php` checks before it runs a stage.
   `wp plugin list` is kept as evidence. No test, gate or assertion was weakened.
2. **`scripts/bootstrap-ci-fixtures.php`** — new **step 0** that runs before the
   first write and fails closed with one named, actionable error for: the shared
   engine class; the EN stage plugin; **each of the 7 stages it drives declared
   *and* registered** with the engine; the `run-en-translation.php` runner on
   disk; and Polylang. The stage list is declared **once**
   (`$ci_translation_stages`) and reused by step 6. `conexao_ci_run_script()`
   gained a `$required` flag, and step 6 passes it: a failed EN stage is **fatal
   at that stage**.
3. **`scripts/data/ci-fixture-posts.php`** — an unreadable or empty authored
   manifest is now a **hard failure** with an actionable message, never an empty
   dataset.
4. **Documentation** — `docs/testing.md` (what the CI activation step and the
   bootstrap now prove), `scripts/README.md` (bootstrap row),
   `tests/fixtures/README.md` (posts row: 34 records, derived-and-fail-closed;
   stale byte counts in the same table corrected).
5. **Plan + report + evidence** per §13.2 / §9.2.

## 3. Scope NOT completed

- **No new GitHub Actions run was triggered** in this task, so the workflow is
  **not** claimed green. See §9 — this is the one item that needs a push.
- The acceptance layer was validated on a local synthetic site (port 8080, in an
  isolated Compose project) — not on a GitHub runner.
- Not fixed, deliberately: the 81 pre-existing allowlisted
  `translation_completeness` records on the CI dataset, the legacy PHPCS
  baseline, and the `wp option update` `.htaccess` warnings. All are documented
  pre-existing state.

## 4. Files added / modified

| Path | Change | Note |
|---|---|---|
| `.github/workflows/ci.yml` | modified | activation: one ordered call + exit-status verification + engine assertion |
| `scripts/bootstrap-ci-fixtures.php` | modified | step 0 prerequisites; `$required` stage failures fatal; one stage list |
| `scripts/data/ci-fixture-posts.php` | modified | fail closed on an unreadable/empty manifest |
| `docs/testing.md` | modified | CI contract paragraph |
| `scripts/README.md` | modified | bootstrap row |
| `tests/fixtures/README.md` | modified | posts row (verifiable numbers + precondition) |
| `docs/plans/2026-12-02-ci-fixture-bootstrap-prerequisites.md` | added | plan (§13.2) |
| `docs/reports/2026-12-02-ci-fixture-bootstrap.md` | added | this report |
| `docs/evidence/2026-12-02-ci-fixture-bootstrap/` (6 files + `gate.json`) | added | machine proof |

**2 added, 6 modified, 0 deleted.** No file under `wp-content/` was modified —
not the theme, not a plugin, not a test.

## 5. Runtime impact

**No production runtime change.** The two PHP changes are CLI tooling under
`scripts/` that only run against a local/CI WordPress:

- step 0 only *reads* (`class_exists`, `function_exists`, `is_file`,
  `get_stage`) and exits non-zero with a message;
- the `$required` flag changes when a *failed stage* aborts the orchestrator;
- the fixture-data change replaces a silent empty array with a hard failure.

Verified behaviour-neutral for the product by `git diff --name-only` touching no
`wp-content/` path, plus the full theme PHP layer (78 suites) and the acceptance
layer (5 suites) passing on a site built by the changed orchestrator.

## 6. Verification actually executed

Every number below came from a command that ran. The clean room was a **separate
Compose project** (`-p ci16repro`, its own volumes, port 8081) so the developer's
stack and volumes were never reset; port 8080 was borrowed only for the
acceptance layer (the matrices embed the documented CI base URL) and restored
immediately afterwards.

| # | Command / step | Result |
|---|---|---|
| 1 | `python3 -c "yaml.safe_load(.github/workflows/ci.yml)"` | workflow parses |
| 2 | `bash -n` on the activation step body extracted from the workflow | syntax OK |
| 3 | `php -l scripts/bootstrap-ci-fixtures.php`, `php -l scripts/data/ci-fixture-posts.php` | no syntax errors |
| 4 | **verbatim** `ci.yml` activation step on a **fresh** WP install | `wp plugin activate` → `Activated 2 of 2 plugins.`; `verified active:` for both; `verified: translation engine loaded, stage registrar loaded, both plugins active`; exit 0 |
| 5 | **verbatim** `ci.yml` bootstrap step (`--apply --verify`) | exit **0**; step 0: engine 1.2.0, 7 stages declared+registered, Polylang `pt/en`; `dataset: 50 guides`, `dataset: 34 posts` |
| 6 | 7 EN stage gates in that run | `page` 31/31, `guide` 50/50, `post` 34/34, `blog-page` 1/1, `jobs-page` 1/1, `leisure-description` 246/246, `course-provider-description` 8/8 — **all `GATE PASS`, `missing EN=0`, `PT drift=0`, `conflicts=0`** |
| 7 | step 9 fixture audit | `guide 102`, `post 70`, `page 76`, `guide_en 51`, `post_en 35`, `pt_drift 0`, `orphan_en 0`, `duplicate_slugs 0` — **zero shortfalls**, `created=155 errors=0` |
| 8 | `python3 scripts/verify-permanent-gates.py` | **AGGREGATE: PASS**; 15 gates, all `exit=0`; `translation_completeness exit=0 23 passed, 0 failed, 0 violation(s) (0 pre-existing, 0 new)` |
| 9 | `./scripts/run-tests.sh --only conexao-br-irlanda --php` | **78 suites, 78 passed, 0 failed; 5288 assertions passed, 0 failed** — includes `test-translation-completeness.php` (23/23), `test-blog-en-translation.php` (28/28) and every commemorative + welcome-dialog suite |
| 10 | `./scripts/run-tests.sh --acceptance` | **5 suites, 5 passed, 0 failed** (109 + 49 + 18 + 44 + 120 = 340 assertions) |
| 11 | `./scripts/run-tests.sh --scripts-static` | **21 suites, 21 passed**, `ALL TESTS PASSED` (incl. `verify-script-conventions.py` 812 passed) |
| 12 | `./scripts/lint.sh` | `lint: OK (syntax clean, no new PHPCS violations, PHPStan clean)` |
| 13 | `php scripts/generate-registry-docs.php --check` | `registry OK: 11 plugins validated, 20 generated regions current (zero writes)` |
| 14 | **negative proof** — freshly installed WordPress, **no** plugin activated, verbatim bootstrap step | exit **1** at **step 0** with `ERROR: the shared translation-rollout engine is not loaded … Nothing has been written by this run.` — no half-built site, no 82 violations |
| 15 | **negative proof** — call the PT post dataset with the manifest unavailable | exit **1** with `ERROR: the authored English blog manifest is unavailable …`, never `dataset: 0 posts` |

Both negative proofs are captured in
[`07-fail-closed-proof.txt`](../evidence/2026-12-02-ci-fixture-bootstrap/07-fail-closed-proof.txt);
they demonstrate that the two new failure modes actually fire.

Baseline for comparison: the failing run's own numbers are in
[`01-ci-failure-evidence.txt`](../evidence/2026-12-02-ci-fixture-bootstrap/01-ci-failure-evidence.txt);
the local results in `02`–`06`.

## 7. Does the permanent gate still detect genuine omissions?

Yes, and it was proven not weakened:

- `test-translation-completeness.php` is **unchanged** (`git diff --name-only`
  does not list it), so its anti-vacuity floors (`guide >= 11`, `post >= 11`) and
  its `missing EN = 0` rule are exactly as strict;
- the allowlist is **unchanged** (293 entries evaluated locally, none added);
- the aggregate still runs every gate as a subprocess and takes its real exit
  code (`AGGREGATE: PASS` came from 15 × `exit=0`, not from an override);
- step 0 *adds* a failure mode (missing prerequisites) and removes none.

## 8. Remaining risks / limitations

1. **The initiating fault was a runner-level no-op.** The workflow can now
   *detect* it and fail at the right step, in seconds, naming the plugin — but a
   repeat of the same `docker run` no-op would still make the job red. It would
   no longer be red for an unknown reason 82 violations downstream.
2. **No new CI run yet.** A local green does not prove hosted green (§9).
3. **Local acceptance required port 8080**, because the acceptance matrices embed
   the documented base URL `http://localhost:8080`. The clean-room site's
   `home`/`siteurl` were retargeted for that single layer, the developer stack was
   stopped and restarted, and both were verified afterwards (developer site `200`,
   clean-room project destroyed with `down -v`).
4. Step 0 runs in every mode, including `--dry-run`: a dry run on a site without
   the engine now fails instead of planning. Intentional (the plan cannot be
   evaluated without the engine) and stated in the script.

## 9. GitHub Actions status

**Not yet confirmed.** The fix is in the working tree of
`feature/modern-editorial-redesign` and has **not** been pushed in this task, so
no new run exists to point at. The claim "the integration workflow passes" is
therefore **not made** here; it becomes true only when a new run on this branch
reports all four jobs green. Expected shape of that run: the activation step
prints `verified active:` for both plugins plus
`verified: translation engine loaded…`, the bootstrap exits 0 with
`created≈155 errors=0` and zero audit shortfalls, `post_en >= 11`, and Stage L
reports 15/15 gates `exit=0` with `translation_completeness` at `0 failed`.

## 10. Rollback

Single commit, no generated region, no `plugins.json` change, no data migration:
`git revert <sha>`. The CI database is ephemeral. Nothing in production is
touched by this change, so no content rollback applies.
