# Plan — CI plugin activation: WP-CLI 3 fake-admin context vs Polylang's wizard redirect

> Filled copy of [`docs/templates/plan.md`](../templates/plan.md); the template is never edited.

| | |
|---|---|
| **Task title** | Fix the silent plugin-activation failure in the `integration` job (PR #16, run `46936383602`) |
| **Date** | 2026-12-02 |
| **Author / agent** | Cline (agent) |
| **Branch** | `feature/modern-editorial-redesign` |
| **Repository baseline (starting SHA)** | `38f932cb6f4fafe5fc1e0aa39d9ecf17bc6be900` |
| **Applicable skill(s)** | `wp-repository` (scope/reuse/boundaries), `wp-testing` (gate shape), `wp-update-docs` |
| **Plan status** | approved — executed in this change |

## 1. Scope

Make the CI `integration` job's "Activate the repository theme and plugins" step
actually activate and load `conexao-translation-rollout` and
`conexao-en-translation` in the same WordPress context the later steps use, and make
its verification impossible to satisfy falsely. Four changes: (1) remove the state
that makes WP-CLI 3 abort `wp plugin …` commands silently (Polylang's 30-second
`pll_activation_redirect` transient, armed by Polylang's own activation hook);
(2) pin the third-party `wordpress:cli` image by digest so a WP-CLI major cannot
change on the runner without a repository change; (3) replace the
`wp plugin is-active` exit-status check (proved meaningless in this failure) with one
fail-closed `wp eval` proving DB truth, loaded symbols and registered stages;
(4) make Stage L report `BLOCKED` when its credential prerequisite never
materialised.

## 2. Explicit non-goals

- **No** change to translation-completeness assertions, permanent-gate thresholds or
  allowlists.
- **No** `continue-on-error`, no advisory job, no skipped suite.
- **No** hand-inserted Polylang relationships; **no** duplicated engine or stage
  registrations inside CI scripts.
- **No** change to `plugins.json`, the plugin set, mount list, build list or
  production activation order; Polylang stays pinned at `3.8.9`.
- **No** "fix" by `require`ing plugin files in the verification — the reason
  WordPress did not load them is established in §4 and fixed at its source.
- **No** refactor of `scripts/bootstrap-ci-fixtures.php`,
  `scripts/run-en-translation.php` or the theme; the previous commit's fail-closed
  prerequisite work is kept unchanged.

## 3. Relevant authoritative documents

| Fact | Owner |
|---|---|
| Scope, boundaries, safety rules | `AGENTS.md` |
| Change safety, gates, reporting | `docs/engineering-standard.md` §0, §8, §14 |
| Test model and CI contract | `docs/testing.md` |
| Plugin facts (load order, production, mount, build) | `plugins.json` (unmodified) |
| Script inventory and safety level | `scripts/README.md` |
| Release/verification contract | `docs/releases.md` (no release in scope) |

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-repository`, then `wp-testing` (new gate) and `wp-update-docs` |
| **Its preconditions** | `AGENTS.md` read; branch is not `master`; tree state recorded |
| **Its guardrails that bind this task** | one logical change; never weaken a gate; no second engine; no production write; no list maintained twice |
| **Its verification commands** | `generate-registry-docs.php --check`, `./scripts/lint.sh`, `./scripts/run-tests.sh --scripts-static`, `--scripts-runtime`, `verify-permanent-gates.py` |
| **Its evidence location** | `docs/evidence/2026-12-02-ci-wpcli-admin-context/` |

## 4. Current-state findings

Established from the failing job log (`46936383602`, job `143659055967`), its
`integration-evidence` artifact, and an isolated Compose project rebuilt from the
same CI base image (`wordpress:latest` → WP 7.1.5, digest `5514072bf6…`) and the
same freshly pulled `wordpress:cli` (WP-CLI **3.0.1**):

- `wp plugin activate conexao-translation-rollout conexao-en-translation` printed
  **nothing**, exited **0**, and wrote nothing to `active_plugins`.
- `wp plugin is-active` then exited **0** for both (falsely "active").
- `wp plugin list` printed **nothing**, not even a header.
- `wp eval` — a genuine bootstrap — correctly reported both files absent from
  `active_plugins` and both symbols unloaded.
- No `wp-content/debug.log` was produced: **no PHP error occurred**; the command
  never ran.
- Timeline: `wp plugin activate polylang` at `18:12:54`; the failing commands at
  `18:12:58–18:13:00`. The last green run (`46686368694`, commit `501ffd40`) used
  WP-CLI **2.12.0**.

Root cause, reproduced on demand: **`wordpress:cli:latest` was rebuilt
2026-12-01 23:06 UTC**, between the green and red runs, moving WP-CLI 2.12.0 →
3.0.1. WP-CLI 3 runs "intercepted" commands (`plugin …`) inside a **faked wp-admin
request**: it reads `wp-admin/admin.php` as text, strips `wp-load.php`,
`auth_redirect()` and `nocache_headers()`, and `eval()`s the rest at `wp_loaded`
(`WP_CLI\Context\Admin::load_admin_environment()`, `Admin.php:240`), firing
`admin_init`. Polylang's activation hook (`PLL_Wizard::start_wizard()`) sets the
`pll_activation_redirect` transient for **30 seconds**; while set,
`PLL_Wizard::redirect_to_wizard()` calls `wp_safe_redirect()`. WP-CLI intercepts
any redirect and **terminates the process silently with status 0** before the
command runs.

On the isolated stack, arming that one transient reproduced all three symptoms at
once (`plugin list` empty/exit 0, `plugin activate` empty/exit 0,
`plugin is-active akismet` — an inactive plugin — exit 0) and deleting it restored
all three. The trace names the frame: `pluggable.php:1649 wp_redirect ← polylang
src/modules/wizard/wizard.php:121 ← admin_init ← Context/Admin.php(240): eval()`.


## 5. Proposed approach

**Chosen.** (a) Fix the state at its owner: `scripts/run-polylang-setup.php` is the
script that provisions Polylang on a CLI-only site, and the wizard's own work
(languages, URL configuration, content assignment) is exactly what it performs — so
it clears the pending wizard redirect and asserts it is gone. That is the
post-condition a human completing the wizard leaves, it is idempotent, and it
protects every later WP-CLI command, not only these two activations.
(b) Pin `wordpress:cli` by digest so a silent third-party major cannot re-enter.
(c) Verify activation in a genuine bootstrap (`wp eval`) and assert the *derived*
predicate — both files in `active_plugins`, the engine class, the registrar
function, and every stage the plugin declares registered with the engine (no
hand-maintained stage list). (d) Stage L writes a `blocked` gate.json with an
actionable prerequisite message instead of dying with a bare setup error.
(e) A new static gate makes (b) and (c) permanent.

**Rejected.** (i) `require_once` the plugin files during verification — hides the
failure and leaves `run-en-translation.php` broken. (ii) Pin `wordpress:cli` back to
2.12.0 only — leaves the dependency floating and never exercises the real problem.
(iii) Keep `wp plugin is-active` as the gate — it is the check that reported success
while nothing happened. (iv) Retry the activation in a loop — hides a deterministic
bug behind timing.

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `.github/workflows/ci.yml` | pin the WP-CLI image; fail-closed `wp eval` verification | CI environment + honest verification |
| `scripts/run-polylang-setup.php` | clear and assert the wizard activation redirect | removes the state that aborts WP-CLI |
| `scripts/verify-permanent-gates.py` | `blocked` gate.json when setup cannot run | Stage L prerequisite reporting |
| `tests/scripts/verify-ci-workflow-contract.py` | new static gate | makes both CI properties permanent |
| `docs/testing.md`, `scripts/README.md` | record the contract | one owner per fact |
| `docs/plans/…`, `docs/reports/…`, `docs/evidence/…` | plan, report, evidence | required by the standard |

## 7. Files explicitly expected NOT to change

`plugins.json`, `compose.yaml`, every `wp-content/plugins/conexao-*` file, the theme,
`scripts/bootstrap-ci-fixtures.php`, `scripts/run-en-translation.php`,
`scripts/data/ci-fixture-posts.php`, permanent-gate thresholds and allowlists,
`.github/scripts/isolated-test-database.sh`.

## 8. Content / data impact

- Records created/updated/deleted: **none** by this change. The new lines delete one
  transient and read one option.
- Portable identifiers: not applicable (no records).
- Writes content: **no**. PT content changed: **no**.

## 9. Route / HTTP impact

None. No route, redirect, sitemap or acceptance-matrix row changes. The cleared
redirect is an *admin* first-run affordance on a local CLI-provisioned site, not a
front-end route.

## 10. Polylang / English impact


## 11. Security impact

The verification runs as the CI administrator in a CLI bootstrap and asserts state
only. No capability, nonce, sanitisation, SQL or REST change. No secret: the DB
password still comes from the container environment and isolated credentials stay in
the 0600 files.

## 12. Performance impact

None on any request path. One indexed `wp_options` delete during provisioning.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **no** |
| Will a deploy, upload or activation happen? | **no** |
| Who performs it, and how (production has no SSH/WP-CLI)? | nobody — out of scope |
| What is the verification of the production result? | not applicable |

## 14. Test plan

- New static gate with injected negative proofs (floating image tag,
  `is-active`-only verification, `continue-on-error`).
- `./scripts/run-tests.sh --scripts-static` and `--scripts-runtime`.
- Live proof on the isolated project: both plugins active, engine class loaded,
  registrar loaded, all 7 declared stages registered; plus the negative cases
  (plugin missing / inactive / file unavailable / engine unavailable / registrar
  unavailable) producing a named, actionable failure.
- Pass numerically: no new red suites; permanent gates with `total_blocked = 0`
  once prerequisites exist.

## 15. Acceptance matrix plan

No rows added or changed (nothing request-visible).

## 16. Rollback plan

Revert this commit. The workflow returns to the floating image and the `is-active`
check. The transient delete is self-healing: Polylang re-arms it only on activation.
No data, artifact or production state depends on the change.

## 17. Documentation plan

| Document | Change |
|---|---|
| `docs/testing.md` | CI contract: pinned WP-CLI image, genuine-context verification, Stage L blocked semantics |
| `scripts/README.md` | rows for `run-polylang-setup.php` and `verify-permanent-gates.py` |

## 18. Release implications

No version bump (no plugin or theme file changes), no effect on the artifact
allowlist, **no release in scope**.

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| Clearing the redirect hides a real first-run step | low | The script already performs the wizard's work and asserts languages + config |
| Digest pin goes stale and a security fix is missed | low | Digest and WP-CLI version recorded in `docs/testing.md` with the bump rule |
| Scope creep into fixture/bootstrap code | medium | §2 non-goals; diff reviewed file by file |
| New gate is brittle against legitimate workflow edits | medium | It asserts two properties, not the file's text |

## 20. Verification gates

1. `php scripts/generate-registry-docs.php --check` → 0 drift.
2. `./scripts/lint.sh` → exit 0.
3. `./scripts/run-tests.sh --scripts-static` → exit 0, new gate included.
4. `./scripts/run-tests.sh --scripts-runtime` → exit 0.
5. Isolated live proof → engine + registrar + 7 stages registered.
6. `python3 scripts/verify-permanent-gates.py` → `total_blocked = 0`, aggregate PASS.
7. A new GitHub Actions run on the branch → `Integration tests` green.

## 21. Completion criteria

`docs/engineering-standard.md` §14: the change is scoped, tested with real numbers,
documented by its owner document, free of duplicated maintainable lists, carries no
production write — **and** the CI job that motivated it is green on a fresh run.
Local green alone does not complete this task.

Translated post types/taxonomies, URL configuration, canonical, hreflang, switcher
and language-scoped cache keys are untouched. PT stays immutable. B1/B2 unchanged.
The completeness gate keeps its thresholds and must still reach `0`.
