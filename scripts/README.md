# scripts/ — the authoritative catalogue of repository scripts

This file is the **single source of truth** for the script estate. If a script
is not listed here as a current runnable script, it is either a shared library
(in `lib/`), a historical artefact (`historical/`) or a diagnostic
(`diagnostics/`).

It implements engineering standard §10.2 and the Stage I script contract. The
`tests/scripts/verify-script-conventions.py` gate (run by
`./scripts/run-tests.sh --scripts`) fails when a current runnable script is
missing from this file, when a current script hard-codes a production target, or
when a renamed path is referenced from nowhere.

## Safety levels (controlled vocabulary)

Every current script declares exactly one of these. The vocabulary is
deliberately small:

| Level | Meaning |
|---|---|
| `read-only` | Writes nothing anywhere. Safe to run against any reachable target. |
| `local-write` | Writes, but only to the local/staging install it is executed against. Dry-run is the default. |
| `production-capable-write` | Can write to production. Requires an explicit target and `--confirm-production`. |
| `destructive-local` | Destroys local state (e.g. drops and recreates a local database). Local-only, loudly warned, explicit confirmation. |
| `historical` | Preserved for provenance. NOT supported tooling; never run as normal maintenance. |
| `diagnostic` | Ad-hoc investigation helper. Not part of the supported workflow; may change or be removed without notice. |

## The standard contract

Every **current write-capable** script supports:

| Flag | Meaning |
|---|---|
| `--help` | Prints purpose, target, scope, safety level, modes, arguments and environment variables. Exits 0. |
| `--dry-run` | Plans only. **This is the default.** Performs zero writes. |
| `--apply` | The only mode that writes. Mutually exclusive with `--dry-run`. |
| `--confirm-production` | Required before a write when the resolved target is production. |
| `--json` | Emits the machine-readable result on stdout (the run header moves to stderr). |

Rules the gate enforces:

- `--dry-run` and `--apply` are mutually exclusive; combining them exits non-zero.
- An unknown argument exits non-zero — a typo never silently changes the operation.
- A write-capable script defaults to dry-run, so there is no accidental write mode.
- The resolved target is printed in the run header, and production is visibly
  distinguished from local/staging.
- Exit 0 means success (including "nothing to do"); non-zero means failure,
  including a blocked production target, a validation failure and partial results.
- No current operational script hard-codes a production URL. The target comes
  from `CONEXAO_SITE_URL` / `--base-url`, and there is no production default.

## Standard run header

```
script: run-en-translation.php
target: http://localhost:8080 (local, local)
mode:   dry-run
scope:  One linked EN translation per eligible public PT record...
```

...closed by a single `summary:` line, or by a JSON document with `--json`.

## Shared libraries

| Path | Purpose |
|---|---|
| `scripts/lib/bootstrap.php` | **The canonical PHP bootstrap.** The only place in `scripts/` allowed to locate and load WordPress. Resolves `wp-load.php` from `CONEXAO_WP_ROOT`, the repository root or `/var/www/html`; sets `WP_USE_THEMES=false`; parses the standard CLI flags; prints the run header and summary; classifies the target and enforces the production write guard. |
| `scripts/lib/rest.py` | **The shared Python REST client.** Centralises base-URL resolution (`CONEXAO_SITE_URL`, else the local site — never production), Basic auth from `WP_USERNAME` / `WP_APPLICATION_PASSWORD`, retries with backoff, `X-WP-TotalPages` pagination, timeouts, JSON decoding and error handling. Standard library only. |
| `scripts/lib/plan.py` | Shared machine-readable plan helper. Fixed bucket order (`create`/`update`/`skip`/`conflicts`), deterministic output, secret-bearing keys stripped. Justified: several current write scripts and the Stage H engine each needed a plan shape. |
| `scripts/lib/zip-build.sh` | **The one release-packaging implementation** (Stage J), shared by `build-plugins-zip.sh` and `build-theme-zip.sh`. Owns the §11 exclusion rules (no `tests/`, `fixtures/`, `*.json` reports, junk) and the determinism guarantee (sorted entries, mtime/permission normalisation on a staging copy, `zip -X`). Sourced, never executed. |
| `scripts/lib/release.py` | **The one release-record implementation** (Stage J). Derives the artifact allowlist from `plugins.json`, reads component versions from their headers, resolves git identity, and builds/validates/verifies `dist/release.json`. Standard library only. |
| `scripts/lib/commissioning.py` | **The commissioning-readiness engine and prerequisite registry** (Stage 13). **STAGE 17: permanent AUTOMATIC translation commissioning is RETIRED.** `AUTOMATIC_TRANSLATION_RETIRED` is the single source of truth for that decision: `evaluate()` still evaluates all eighteen prerequisites and every integrity invariant, and THEN forces the aggregate to `RETIRED`, so `READY` is unreachable and `commissioning_permitted` is permanently false. Each prerequisite now carries an explicit `disposition` (`RETAINED` still guards the manual workflow, `RETIRED` only ever gated automatic commissioning), so the classification is machine-readable. The operator runbook was replaced by the ten-step MANUAL translation workflow. Holds the eighteen-entry `PREREQUISITES` registry, the eight-value status model (`RETIRED` added by Stage 17), the provenance and freshness vocabularies, the eighteen validators, the `evaluate()` aggregate, the operator runbook generator and `assert_no_secrets()`. It is the single source of truth for the readiness decision — nothing else re-declares the list. It has **no** network client, no provider transport, no WordPress loader, no subprocess and no writer: evaluators receive an `Observation` object and nothing else, so read-only is structural rather than promised. Facts that already have an owner (the credential variable name, the batch ceilings, the plugin versions, the artifact hashes, the engine digest) are read from that owner, never copied. |

`lib/` is imported by path insertion, the same way the acceptance suites import
`tests/acceptance/lib` — there is no `__init__.py` and no package to install.

### PHP usage

```php
require_once __DIR__ . '/lib/bootstrap.php';

$ctx = conexao_script_boot( array(
    'script'             => 'my-script.php',
    'purpose'            => 'One line.',
    'scope'              => "What it writes.\nWhat it never writes.",
    'safety'             => 'local-write; dry-run is the default.',
    'safety_level'       => 'local-write',
    'target_description' => 'The local/staging WordPress.',
    'modes_description'  => '--dry-run plans. --apply writes.',
    'arguments'          => array( '--slug S   Restrict to one record.' ),
    'writes'             => true,
    'production_capable' => false,
    'json'               => true,
) );

// ... work ...

exit( conexao_script_summary( $ctx, array( 'create' => 0, 'errors' => 0 ) ) );
```

`conexao_script_load_wordpress()` can be used on its own when a script only needs
WordPress loaded and not the full contract.

### Python usage

```python
import os, sys
sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), "lib"))
import rest
from plan import PlanBuilder

client = rest.RestClient(user_agent="my-script/1.0")
client.assert_write_allowed(args.confirm_production)   # production guard
```

## Naming conventions

| Pattern | Meaning |
|---|---|
| `build-<artifact>.sh` | Produces a release artifact |
| `seed-<dataset>.php` | Creates local fixture/demo data (idempotent) |
| `run-<rollout>.php` | Executes a documented rollout/importer |
| `<area>-inventory.php` | Read-only inventory → machine-readable output |
| `<area>-verify.*`, `verify-<area>-http.*` | Verification (assertions + exit code) |
| `restore-<source>.sh` | Destructive local restore (warns loudly) |
| `historical/*` | One-shot stage scripts kept for provenance — not runnable tooling |
| `diagnostics/*` | Temporary debugging helpers |

## Evidence

Curated evidence for a stage or feature lives in `docs/evidence/<date>-<stage>/`.
No script writes evidence into the repository root; `dist/`, `*-work/` and `*.log`
are git-ignored. The retention rule is `docs/evidence/README.md`.

---

## Current runnable scripts

Every entry states: path, purpose, safety level, arguments, default mode,
target/source, writes? and last-verified date.

### Quality gates and build

| Path | Purpose | Safety | Arguments | Default mode | Target/source | Writes? | Last verified |
|---|---|---|---|---|---|---|---|
| `scripts/run-tests.sh` | The one test entrypoint: in-process PHP, static script-contract, explicit PHP-backed script checks and HTTP acceptance layers | read-only | `--php`, `--scripts` / `--scripts-static`, `--scripts-runtime`, `--scripts-wordpress`, `--acceptance`, `--only <component>`, `--list`, `--help` | all standard layers; PHP-backed script checks are explicit | WordPress-dependent modes require `CONEXAO_TEST_DB_NAME`; acceptance verifies the server database matches it before HTTP requests; production hosts are refused | No | 2026-11-14 |
| `scripts/bootstrap-ci-fixtures.php` | The ONE CI fixture orchestrator: builds the deterministic synthetic site (PT guide/post/sponsor/event/taxonomy fixtures, then the existing directory seeders and the existing `en-*` translation stages) and audits the resulting populations. It disables only migration-seeded commemorative fixtures to provide a date-independent no-event HTTP baseline; authenticated preview checks still exercise those packages. A thin coordinator — it reimplements no seeder and no translation logic. It **proves its prerequisites before writing anything** (shared `conexao-translation-rollout` engine loaded, every stage it drives declared *and* registered with the engine, `scripts/run-en-translation.php` present, Polylang active) and fails with one named, actionable error otherwise; a failed `en-*` stage is **fatal at that stage**, and the PT `post` dataset fails closed when the authored English manifest cannot be read (never an empty dataset) | local-write (`--apply`); read-only otherwise | `--dry-run` (default), `--apply`, `--verify`, `--json`, `--help` | `--dry-run` | the WordPress install it is connected to; refuses a production target | `--apply` only, and only committed fixture records | 2026-12-23 |
| `scripts/lint.sh` | Static quality gate: PHP syntax + PHPCS no-new-violations + PHPStan | read-only | none | — | local working tree; needs `composer install` | Writes only to a temp dir | 2026-09-26 |
| `scripts/build-plugins-zip.sh` | Package each `build: true` plugin into `dist/<slug>.zip` from the registry, then emit the release manifest | read-only | none; `BUILD_OUTPUT_DIR` overrides the output | — | `plugins.json` + `wp-content/plugins` | Writes `dist/` (git-ignored) | 2026-09-26 |
| `scripts/build-theme-zip.sh` | Package the active theme into `dist/conexao-br-irlanda.zip`, then emit the release manifest | read-only | none; `BUILD_OUTPUT_DIR` overrides the output | — | theme directory | Writes `dist/` (git-ignored) | 2026-09-26 |
| `scripts/build-temporary-plugins-zip.sh` | **TEMPORARY artifacts only.** Package the two local-only rollout plugins (`conexao-translation-rollout`, `conexao-en-translation`) into `dist/temporary/<slug>.zip` so they can be installed by hand through wp-admin → Add New → Upload Plugin. It exists because those plugins are `build: false` by design, so the production release build must not carry them. It never touches `plugins.json`, never emits `dist/release.json`, and **refuses** any slug that is not `production: false` + `build: false`. Packaging rules and determinism come from the shared `scripts/lib/zip-build.sh`; nothing is reimplemented | local-write | `--verify` (rebuild and re-hash) | `build` | `plugins.json` (read, guarded) + `wp-content/plugins` | Writes `dist/temporary/` only (git-ignored); the permanent release manifest is untouched | 2026-09-30 |
| `scripts/release-manifest.py` | Emit and verify `dist/release.json` — the record of what was actually built (version, git SHA, built-at, file count, bytes, SHA-256) and the allowlist `plugins.json` permits | local-write (`--write`); read-only otherwise | `--write`, `--verify` (default), `--check`, `--print`, `--dist`, `--root`, `--tag`, `--json` | `--verify` (read-only) | `plugins.json` + the build output directory | `--write` only, and only `dist/release.json` | 2026-09-26 |
| `scripts/verify-commissioning-readiness.py` | **Stage 13 — the commissioning preflight. STAGE 17: it reports `RETIRED`.** Permanent automatic translation commissioning is retired, so this command can never report `READY`; it leads with the retirement and then reports the retained safety facts it still checks on every run. Exits **0** for `RETIRED` (a definitive answer, not an enabled capability). Evaluates all eighteen production commissioning prerequisites independently and prints one aggregate result. It is the command an operator runs *before* asking for production action, and it can never itself be that action: no install, no activation, no provider call, no apply, no canary selection, no emergency-stop clearance. It reads environment **presence** only, never a value, so no credential, length, prefix or hash can reach the report; `OPENAI_API_KEY` is never substituted for the approved variable; the local Docker `.env` is not read at all. The prerequisite logic lives in the shared `scripts/lib/commissioning.py`. Exits 0 when `RETIRED` (or `READY`, which is unreachable), 1 when `NOT_READY`/`BLOCKED` | read-only | `--json`, `--runbook`, `--out`, `--evidence <dir>`, `--skip-build`, `--help` | read-only (there is deliberately **no** `--apply`) | the local repository and the local process environment; contacts no host and loads no WordPress | Only the `--out` report the operator asked for; the double build is confined to a temp dir it removes | 2026-10-02 |
| `scripts/verify-deploy.py` | HTTP deployment verification: the fixed release smoke matrix + one single per post type + PT/EN language layer. GET only, no credentials | read-only | `--site` (**required, no default**), `--matrix`, `--only`, `--skip-singles`, `--timeout`, `--out`, `--json`, `--list` | read-only | the deployment named by `--site`; there is deliberately no default target | No | 2026-09-26 |
| `scripts/verify-release.sh` | Local end-to-end proof of the whole release workflow: registry gate → build → manifest → allowlist/hash verify → determinism → exclusion proof → local HTTP verification | local-write | `--skip-http`, `--site <url>`, `--keep`, `--help` | runs all seven steps | registry + sources + the local site | Writes only a scratch build dir, removed on exit | 2026-09-26 |
| `scripts/generate-registry-docs.php` | Validate `plugins.json` and generate the derived doc/compose/build regions | read-only (`--check`); `--write` regenerates markers only | `--check`, `--write`, `--build-count`, `--help` | `--check` (zero writes) | `plugins.json` + working tree | Only inside `BEGIN/END` generated markers | 2026-09-26 |
| `scripts/bump-component-version.py` | Safely bump component versions (plugins + theme) with SemVer, dry-run preview, constant synchronization, and explicit confirmation | local-write (`--yes`); read-only (`--dry-run`) | `--component <slug>` (repeatable), `--level patch|minor|major`, `--dry-run`, `--list-components`, `--yes`, `--help` | `--dry-run` (preview only) | `plugins.json` + component source files | Updates `Version:` header and matching version constants in component files | 2026-11-25 |
| `scripts/validate-version-bumps.py` | CI validation for version bumps: enforces valid SemVer increments, constant sync, no unrelated bumps, no downgrades | read-only | `--base-ref <ref>`, `--head-ref <ref>`, `--list-changed`, `--help` | read-only | git history + `plugins.json` + component source files | No | 2026-11-25 |
| `scripts/phpcs-baseline.php` | Compare a PHPCS JSON report against `phpcs-baseline.json` | read-only | `check <report> <baseline>`, `update <report> <baseline>` | `check` | local files | `update` rewrites the baseline only on request | 2026-09-26 |
| `scripts/ci-summary.php` | Turn a CI artifact this repository already produces — a `run-tests.sh` harness log, a `lint.sh` log, a PHPStan JSON report, the Stage L `gate.json` or the release-integrity log — into GitHub-Flavoured Markdown for `$GITHUB_STEP_SUMMARY`. `--kind=harness` prints the per-layer totals, the assertion count, the non-PASS suites and the harness's own failing-suite list; `--kind=lint` prints the syntax/PHPCS/PHPStan verdict; `--kind=phpstan` prints per-file error counts and the first N messages; `--kind=gates` prints one row per permanent gate plus the new-vs-pre-existing split; `--kind=release` prints the `FAIL:` lines. **It only reads the file it is given**, never `.env`/a credential file/a container environment, so it cannot publish a secret, and it **always exits 0** — a reporting step must never change a job verdict, so a missing input prints a visible `Summary unavailable` notice instead. Its parser is proved by `tests/scripts/verify-ci-summary-output.py` (with mutation-based negative controls) | read-only | `--kind=harness\|lint\|phpstan\|gates\|release`, `--log=<path>`, `--json=<path>`, `--title=<heading>`, `--max-items=<n>`, `--help` | read-only | one explicitly named local file | No (Markdown on STDOUT only) | 2026-11-27 |
| `scripts/g10-mutations.sh` | **Negative proofs for the G10 Eventbrite enumeration checkpoint.** Applies one small surgical mutation at a time to the Eventbrite source handler / importer engine, re-runs `tests/test-eventbrite-checkpoint.php`, and asserts the suite FAILS. A mutation that leaves the suite green is reported as `VACUOUS` and fails the script, so a protection can never be claimed without evidence that removing it breaks a test. Backs up and restores both files on exit (including on failure or interrupt) | local-write (temporary; originals always restored via an `EXIT` trap) | `[<mutation-id>]` to run a single mutation, e.g. `M4`; no argument runs all | runs every mutation and prints a PROVEN/VACUOUS table | the local repository working tree + the local Docker WordPress; contacts no upstream and writes no production | Temporarily modifies two plugin source files, restored on exit | 2026-10-04 |

### Restore

| Path | Purpose | Safety | Arguments | Default mode | Target/source | Writes? | Last verified |
|---|---|---|---|---|---|---|---|
| `scripts/restore-updraft-db.sh` | Restore a production UpdraftPlus SQL dump into the **local** MySQL container, fixing latin1→utf8mb4 | destructive-local | `<backup-file>`, `--keep-urls`, `--help` | destructive (no dry-run) | local Docker DB only; refuses to be pointed at production | Drops and recreates the local database | 2026-09-26 |

### Seeds (local fixture / demo data, idempotent)

| Path | Purpose | Safety | Arguments | Default mode | Target/source | Writes? | Last verified |
|---|---|---|---|---|---|---|---|
| `scripts/seed-course-providers.php` | Create/update the curated `course_provider` directory | local-write | none | apply | local WordPress | Yes | 2026-09-26 |
| `scripts/seed-commemorative-events.php` | Create the six legacy commemorative occasions as `commemorative_event` records (architecture proposal r10 §8.2), including the corrected New Year `12-26 → 01-01` window. Idempotent and dry-run first: an existing `_ce_event_key` is skipped, a key recorded in `conexao_commemorative_seeded_keys` is skipped even after a permanent deletion (so a removed event never reappears), and a second run reports `created = 0`. Creates the linked EN record (identity only, no shared configuration) when Polylang is active; `--no-translations` skips it. It never updates or deletes an existing record. Production path: Tools → Commemorative Events Seed in `conexao-commemorative` (same migration, wp-admin only) | local-write | `--dry-run` (default), `--apply`, `--no-translations`, `--json`, `--help` | dry-run | local WordPress | Yes — `--apply` only | 2026-11-06 |
| `scripts/seed-commemorative-landing-pages.php` | Create opt-in commemorative landing pages for `christmas` (PT `/natal/`, EN `/en/christmas/`) or `new_year` (PT `/ano-novo/`, EN `/en/new-year/`) via `--package=`; default is `christmas`. Both opt-ins are written (the assigned `page-commemorative-landing.php` template and the matching `_ce_landing_package` meta); each pair is linked through Polylang. Idempotent and dry-run first: an existing opt-in page is skipped, and a slug already taken by a page that is NOT an opt-in landing page is reported as a CONFLICT and left untouched. It never updates or deletes an existing page and never touches a `commemorative_event` record. Production path: Tools → Commemorative Landing Pages Seed screen (`Conexao_Commemorative_Landing_Admin`, same package definitions) | local-write | `--dry-run` (default), `--apply`, `--package=christmas|new_year`, `--json`, `--help` | dry-run | local WordPress | Yes — `--apply` only | 2026-12-13 |
| `scripts/seed-leisure-locations.php` | Seed `leisure` records from the location dataset | local-write | none | apply | local WordPress | Yes | 2026-09-26 |
| `scripts/seed-leisure-expansion.php` | Seed the Lazer expansion dataset (duplicate-checked) | local-write | none | apply | local WordPress + `scripts/data/` | Yes | 2026-09-26 |
| `scripts/seed-leisure-expansion-images.php` | Attach expansion images | local-write | `--dry-run`, `--slug`, `--shard`, `--shards` | dry-run | local WordPress | Yes (apply) | 2026-09-26 |
| `scripts/seed-leisure-images.php` | Attach leisure images | local-write | `--dry-run` | dry-run | local WordPress | Yes (apply) | 2026-09-26 |
| `scripts/seed-leisure-wikimedia-images.php` | Import Wikimedia images for leisure records | local-write | `--dry-run` | dry-run | local WordPress + Wikimedia | Yes (apply) | 2026-09-26 |
| `scripts/apply-leisure-coordinates.php` | Populate `_leisure_lat` / `_leisure_lng` (plus the provenance keys) on published `leisure` records from a reviewed, portable JSON manifest produced by the coordinate research pipeline. Writes only `POPULATE` + `HIGH` entries, only those four meta keys, and PRESERVES any existing differing value. **Two documented exceptions, both counted in the summary so they cannot pass unnoticed:** (1) an entry the owner explicitly approved by hand (`owner_approved: true`) may be written at MEDIUM, because that is a human decision about a named access point rather than an automatic promotion; (2) an already-stored coordinate whose `_leisure_coord_source` text differs from the manifest's expected provenance is reconciled in place (`provenance_repaired`), which keeps the audit field consistent with the stored point and keeps the apply convergent. Matches on `_leisure_export_uuid` → slug → title and reports the per-strategy counts (`stable-id`, `stable-id+slug`, `stable-id+lang`, `slug`, `title`); the apply is idempotent. **A UUID that matches more than one record is expected, not an error:** `_leisure_export_uuid` identifies the *attraction*, so a PT master and its linked Polylang EN translation share one value. A duplicate UUID is therefore disambiguated by the manifest entry's **slug**, then its **language**; if it is still ambiguous the tool fails safely with `uuid_ambiguous` and writes nothing | local-write | `--manifest=<path>`, `--dry-run` (default), `--apply`, `--verify`, `--json`, `--confirm-production` | dry-run | the WordPress install it is executed against (`CONEXAO_SITE_URL` / `home_url()`); refuses a production apply without `--confirm-production` | Yes — `--apply` only | 2026-11-03 |
| `scripts/seed-permit-employers.php` | Seed the `permit_employer` records (local/PHP equivalent of the REST seeder) | local-write | none | apply | local WordPress | Yes | 2026-09-26 |
| `scripts/seed-permit-employers-rest.py` | Seed `permit_employer` records over REST (WordPress.com compatible) | production-capable-write | `--dry-run`, `--apply`, `--base-url`, `--confirm-production`, `--json`, `--json-out`, `--help` | dry-run | `CONEXAO_SITE_URL` / `--base-url`; defaults to local, never production | Yes (apply) | 2026-09-26 |
| `scripts/seed-recruitment-agencies.php` | Seed the recruitment-agency directory | local-write | none | apply | local WordPress | Yes | 2026-09-26 |
| `scripts/seed-recruitment-agencies-rest.py` | Seed recruitment agencies over REST | production-capable-write | `--dry-run`, `--base-url` | dry-run | `CONEXAO_SITE_URL` / `--base-url`; defaults to local | Yes (no `--dry-run`) | 2026-09-26 |
| `scripts/seed-recurrence-test-events.php` | Create/remove the recurrence test fixtures | local-write | none | apply | local WordPress | Yes | 2026-09-26 |
| `scripts/update-lazer-images-rest.py` | Replace leisure images over REST (upload + attribution meta) | production-capable-write | `--dry-run`, `--slug`, `--width`, `--force`, `--delete-old`, `--list`, `--base-url` | dry-run | `CONEXAO_SITE_URL` / `--base-url`; defaults to local | Yes (apply) | 2026-09-26 |
| `scripts/migrate-leisure-location-rest.py` | Migrate the Lazer LOCATION dataset to a target over REST. Writes ONLY `_leisure_lat`/`_leisure_lng` on records that already exist, plus (opt-in `--include-attributes`) ADD-ONLY `conexao_leisure_attribute` terms resolved by slug — never removes a term, never creates a record, never touches title/status/taxonomy/translation. Matches by SLUG (the only portable key production REST exposes; `_leisure_export_uuid` is not `show_in_rest`). Dry-run default, explicit `--target-url` (no default), `--confirm-production` for production, 429/Retry-After aware, resumable via a journal, idempotent, and it verifies each write from the response echo. Validated against a loopback mock API by `tests/scripts/verify-leisure-location-migration.py` | production-capable-write | `--target-url`, `--source-url`, `--manifest`, `--include-attributes`, `--overwrite`, `--state-file`, `--no-resume`, `--request-delay`, `--report`, `--confirm-production`, `--dry-run` (default), `--apply`, `--verify`, `--help` | dry-run | explicit `--target-url` only (deliberately no default) | Yes (`--apply` + `--confirm-production`) | 2026-11-05 |

### Rollout / import runners

The ONE translation rollout runner is **`scripts/run-en-translation.php`**
(catalued under *Translation rollout runners*), which drives every stage of the
shared `conexao-translation-rollout` engine through `conexao-en-translation`.
The per-content-type runners that used to sit here (`run-job-translation.php`,
`run-blog-translation.php`, `run-leisure-translation.php`,
`job-translation-inventory.php`) were retired with their plugins in Stage 19 and
now live in `scripts/historical/` as unsupported tooling; they cannot execute and
must not be reintroduced. `verify-script-conventions.py` enforces that.

| Path | Purpose | Safety | Arguments | Default mode | Target/source | Writes? | Last verified |
|---|---|---|---|---|---|---|---|
| `scripts/run-leisure-migration.php` | Run the Lazer content migration | local-write | `dry-run` (default), `apply` | dry-run | local/staging WordPress | Yes (apply) | 2026-09-26 |
| `scripts/run-polylang-setup.php` | Bootstrap Polylang's API on a fresh install, create the pt/en languages, assert the URL config, clear Polylang's pending setup-wizard redirect (which silently aborts WP-CLI 3's faked-admin `wp plugin …` commands), assign default language (idempotent) | local-write | `--dry-run` | dry-run | local/staging WordPress | Yes (apply) | 2026-12-02 |
| `scripts/run-event-import.php` | Run the event importer and report results | local-write | none | apply | local WordPress | Yes | 2026-09-26 |
| `scripts/run-eventbrite-import.php` | One-off Eventbrite Laois import | local-write | none | apply | local WordPress | Yes | 2026-09-26 |
| `scripts/run-guide-updates.php` | Apply the guide content update script | local-write | none | apply | local WordPress | Yes | 2026-09-26 |
| `scripts/import-wix-export.php` | Import a Wix export directory into WordPress | local-write | none | apply | `WIX_EXPORT_DIR`; requires loaded WordPress | Yes | 2026-09-26 |
| `scripts/backfill-leisure-attributes.php` | Backfill the leisure attribute taxonomy | local-write | `--dry-run` | dry-run | local WordPress | Yes (apply) | 2026-09-26 |
| `scripts/fix-wikimedia-source-urls.php` | Repair Wikimedia source URLs on leisure records | local-write | `--dry-run` | dry-run | local WordPress | Yes (apply) | 2026-09-26 |
| `scripts/cleanup-event-town-terms.php` | Clean up contaminated `conexao_town` terms | local-write | `CLEANUP_DRY_RUN=true` (legacy env var; prefer `--dry-run`) | dry-run | local WordPress | Yes (apply) | 2026-09-26 |
| `scripts/set-event-source-status.php` | Set the `status` field — the Enable/Disable switch the import engine reads — of registered event sources, in bulk, so an operator can enable or disable a whole class of sources without clicking through 130 forms on the Event Sources screen. Changes ONLY that field: every other field of every record (name, url, type, county hint, region labels, last_import, events_imported, last_error) is preserved. It never runs an import, never creates/deletes/renames a source, and never touches content | write (one option row: the status field of the selected sources) | `--status=active\|inactive` (required), `--type=<csv>`, `--ids=<csv>`, `--exclude-ids=<csv>`, `--exclude-prefix=<csv>`, `--dry-run` (default), `--apply`, `--json` | dry-run | the WordPress install it is connected to; local-only (`production_capable => false`) | Yes — `--apply` only, through the same `Conexao_Event_Sources::set_status()` the admin screen uses | 2026-10-05 |
| `scripts/repair-event-town-terms.php` | Remove the erroneous `conexao_town` relationship from Events whose town term is only a county name (e.g. `conexao_town-laois`), keeping the event, its county, category, tags, dates, location metadata, images, URLs and import metadata. Delegates the "this value is only a county" decision to `Conexao_Event_Location::is_county_only_value()`, so the script and the importer can never disagree. Stage P root-cause fix for the county-copied-into-town defect | write (removes one town relationship; deletes the emptied term) | `--dry-run` (default), `--apply`, `--county=<slug>`, `--json` | dry-run | local WordPress | Yes — creates no term and invents no town; deletes no event; never writes post fields, meta, status, slug, date or identity fields; never touches `conexao_county`/`conexao_category`/`conexao_tag`; idempotent | 2026-09-26 |
| `scripts/cleanup-sponsor-fields.php` | Remove obsolete sponsor meta fields | local-write | none | apply | local WordPress (admin capability required) | Yes | 2026-09-26 |
| `scripts/migrate-business-to-sponsor.php` | Migrate `business` posts to `sponsor` | local-write | `--all` | apply | local WordPress | Yes | 2026-09-26 |
| `scripts/remove-noticias.php` | Remove the retired `news` content type and its data (scoped) | local-write | none | apply | local WordPress | Yes | 2026-09-26 |
| `scripts/restore-deleted-town-terms.php` | Restore deleted `conexao_town` terms | local-write | none | apply | local WordPress | Yes | 2026-09-26 |

### Navigation / menus

| Path | Purpose | Safety | Arguments | Default mode | Target/source | Writes? | Last verified |
|---|---|---|---|---|---|---|---|
| `scripts/assign-polylang-nav-menus.php` | Assign the per-language navigation menus | local-write | none | apply | local WordPress | Yes | 2026-09-26 |
| `scripts/create-en-primary-menu.php` | Create the English primary menu | local-write | none | apply | local WordPress | Yes | 2026-09-26 |
| `scripts/reorder-primary-menu-blog-apoiadores.php` | Reorder the primary menu (Blog/Apoiadores placement) | local-write | none | apply | local WordPress | Yes | 2026-09-26 |
| `scripts/reorder-primary-menu-rest.py` | REST equivalent of the menu reorder, for hosts without WP-CLI | production-capable-write | `--dry-run`, `--base-url` | dry-run | `CONEXAO_SITE_URL` / `--base-url`; defaults to local | Yes (apply) | 2026-09-26 |
| `scripts/remove-irlanda-menu-item.php` | Remove a menu item | local-write | none | apply | local WordPress | Yes | 2026-09-26 |
| `scripts/remove-sobre-nos-menu-item.php` | Remove a menu item | local-write | none | apply | local WordPress | Yes | 2026-09-26 |
| `scripts/create-empregos-landing-page.php` | Create/update the Empregos landing page | local-write | none | apply | local WordPress | Yes | 2026-09-26 |
| `scripts/flush-navigation-rules.php` | Flush navigation rewrite rules | local-write | none | apply | local WordPress | Yes | 2026-09-26 |
| `scripts/flush-blog-rewrite-rules.php` | Flush the Blog archive rewrite rules | local-write | none | apply | local WordPress | Yes | 2026-09-26 |
| `scripts/generate-logo-derivatives.php` | Generate responsive logo derivatives in the Media Library | local-write | none | apply | local WordPress (WP-CLI) | Yes | 2026-09-26 |

### Activation helpers (local only)

| Path | Purpose | Safety | Arguments | Default mode | Target/source | Writes? | Last verified |
|---|---|---|---|---|---|---|---|
| `scripts/activate-admin-ux.php` | Activate the Admin UX plugin and its dependencies, locally | local-write | none | apply | local WordPress | Yes (options only) | 2026-09-26 |
| `scripts/activate-event-importer.php` | Activate the event importer, locally | local-write | none | apply | local WordPress | Yes (options only) | 2026-09-26 |
| `scripts/ensure-local-test-user.php` | Recreate the local test account and its REST application password after a database restore | local-write | `--dry-run`, `--apply`, `--json`, `--help`; `WP_USERNAME`, `WP_APPLICATION_PASSWORD` from env | dry-run | local WordPress only (refuses production) | Yes (`--apply`) | 2026-09-27 |

### Event town terms (REST)

| Path | Purpose | Safety | Arguments | Default mode | Target/source | Writes? | Last verified |
|---|---|---|---|---|---|---|---|
| `scripts/wp_rest_backup_towns.py` | Back up all `conexao_town` terms to JSON | read-only | `--site` (required), credentials from env | read-only | explicit `--site` | No | 2026-09-26 |
| `scripts/wp_rest_cleanup_event_towns.py` | Clean up contaminated `conexao_town` terms | production-capable-write | `--site`, `--execute` | dry-run | explicit `--site` | Yes (`--execute`) | 2026-09-26 |
| `scripts/wp_rest_verify_event_towns.py` | Verify no contaminated `conexao_town` terms remain | read-only | `--site` | read-only | explicit `--site` | No | 2026-09-26 |

### Verification

| Path | Purpose | Safety | Arguments | Default mode | Target/source | Writes? | Last verified |
|---|---|---|---|---|---|---|---|
| `scripts/verify-polylang-http.sh` | HTTP verification of the Polylang `/en/` routing | read-only | `[base-url]` | read-only | first argument; defaults to `http://localhost:8080` | No | 2026-09-26 |
| `scripts/verify-guides-http.sh` | HTTP verification of the EN guide routes | read-only | `[base-url]` | read-only | first argument; defaults to local | No | 2026-09-26 |
| `scripts/nav-regression-http-verify.py` | HTTP regression matrix for navigation | read-only | `[base-url]` | read-only | first argument; defaults to local | No | 2026-09-26 |
| `scripts/jobs-en-language-verify.py` | Verify EN job language separation over HTTP | read-only | `[base-url]` | read-only | first argument; defaults to local | No | 2026-09-26 |
| `scripts/verify-rest-english.py` | Bilingual REST contract verification matrix (wire-level) | read-only | `[base-url] [host-header]` | read-only | first argument | No | 2026-09-26 |
| `scripts/verify-english-http.py` | English acceptance matrix (GET-only, production-capable) | read-only | `--base-url`, `--phase`, `--group`, `--out`, `--include-rest`, `--help` | read-only | `--base-url` / `CONEXAO_SITE_URL`; defaults to local | No | 2026-09-26 |
| `scripts/verify-lazer-urls.php` | Validate the Lazer dataset URLs and discover Ireland links | read-only | none | read-only | local dataset | No | 2026-09-26 |
| `scripts/verify-admin-ux.php` | Verify the Admin UX plugin classes load and work | read-only | none | read-only | local WordPress | No | 2026-09-26 |
| `scripts/verify-event-transfer.php` | Verify the event export/import functionality | read-only | none | read-only | local WordPress | No | 2026-09-26 |
| `scripts/verify-import.php` | Verify the import result | read-only | none | read-only | local WordPress | No | 2026-09-26 |
| `scripts/verify-recurrence-presentation.php` | Verify recurrence presentation output | read-only | none | read-only | local WordPress | No | 2026-09-26 |
| `scripts/mp-live-ticket-check.php` | Probe whether linked ticket pages still respond | read-only | none | read-only | local WordPress + third-party ticket sites | No | 2026-09-26 |
| `scripts/i18n-check.sh` | i18n catalogue freshness: fail when a `.pot` is older than the PHP defining its strings (standard §9.3) | read-only | none | read-only | local repository (no WordPress, no network) | No | 2026-09-26 |
| `scripts/i18n-make-pot.sh` | Regenerate the i18n catalogues with GNU gettext — the counterpart of `i18n-check.sh` and the §9.3 remedy. Discovers components from the freshness gate's own logic, so the generator and the check cannot disagree. Extracts **by text domain over the union of every component directory** (a `<component-slug>` argument scopes which catalogue is *written*, never which files are *scanned*), and rewrites references to repository-relative paths so no local path enters a tracked artefact. Fails closed if `xgettext` is missing; never hand-edits a `.pot` | write (generated files only) | `--dry-run` (default), `--apply`, `--check`, `<component-slug>` | dry-run | local repository (no WordPress, no network) | Yes — `<component>/languages/<component-slug>.pot` only, never a `.po`/`.mo` | 2026-09-27 |
| `scripts/remediate-shared-taxonomy-language.php` | Remove the stale Polylang language tag from SHARED proper-name taxonomy terms (`conexao_county` / `conexao_town`) so the taxonomy policy holds in the data, not only in policy. Reads the shared/translated split from `PLL()->model->get_translated_taxonomies()`; refuses a term with a real cross-language counterpart; emits a restorable JSON snapshot | write (one taxonomy field) | `--dry-run` (default), `--apply`, `--json` | dry-run | local WordPress | Yes — clears the term language assignment only; never creates, renames, re-slugs, merges or deletes a term | 2026-09-26 |
| `scripts/repair-event-county-terms.php` | Assign the EXISTING shared `conexao_county` term to Events whose source declares a county but which never received one, so they are reachable through `/eventos?county=<slug>`. Reads the effective configuration through `Conexao_Event_Sources::get_all()` (which self-heals a drifted `county` hint) and the candidate posts with direct SQL, because the frontend-only `_event_status` gate would otherwise hide the records that need repair. Stage 7.x root-cause fix for the invisible Laois Tourism events | write (one taxonomy term assignment) | `--dry-run` (default), `--apply`, `--json` | dry-run | local WordPress | Yes — never creates a term; the county term must already exist or the event is reported and skipped; idempotent; no post field, meta, status, slug, date or identity field is written | 2026-09-26 |
| `scripts/remove-en-orphan-fixtures.php` | Remove published EN records that have no PT master and are provably one-shot stage fixtures, so "English is a layer, never a fork" holds in the data. A fixture is repaired by removal: fabricating a PT master would create fake editorial content | write (content records) | `--dry-run` (default), `--apply`, `--restore=<snapshot>`, `--json` | dry-run | local WordPress | Yes — deletes only records whose slug AND title both carry a stage marker and that have no PT master; anything else is reported for a maintainer | 2026-09-26 |
| `scripts/run-en-translation.php` | Run the EN translation rollout stages (`en-guide` / `en-page` / `en-post` / `en-blog-page`) through the shared `conexao-translation-rollout` engine. Performs no planning and no writing of its own | write (via the shared engine) | `--dry-run` (default), `--apply`, `--remove`, `--only=<stage>`, `--json` | dry-run | local WordPress | Yes — creates or removes EN records; a PT record is only ever read, and the engine reports PT drift as a gate failure | 2026-09-26 |
| `scripts/verify-permanent-gates.py` | Stage L aggregate: run every permanent invariant gate and write `docs/evidence/<date>-stage-l/gate.json`; a setup failure records every gate `blocked` (never passed) and exits non-zero | read-only | `--out`, `--list` | read-only | local repository + local WordPress | No | 2026-12-02 |
| `scripts/conexao-test-exec.sh` | Container-side launcher for isolated test processes; sources `.conexao-test.env` and exports restricted DB credentials before exec'ing the PHP test suite | read-only | `<php-command> [args...]` | read-only | local WordPress container | No | 2026-11-25 |

### Manual / ad-hoc test scripts

These are not part of the automated harness; they are run by hand during
development and are not covered by `./scripts/run-tests.sh`.

| Path | Purpose | Safety | Arguments | Default mode | Target/source | Writes? | Last verified |
|---|---|---|---|---|---|---|---|
| `scripts/test-admin-ux-e2e-http.sh` | End-to-end wp-admin HTTP regression (creates a temp admin, cleans up) | local-write | none | apply | local WordPress | Yes (temp fixtures, self-cleaning) | 2026-09-26 |
| `scripts/test-admin-ux-save-regression.php` | Simulate the wp-admin save flow and assert field persistence | local-write | none | apply | local WordPress | Yes (temporary posts) | 2026-09-26 |
| `scripts/test-sponsor-contacts.php` | Apoiador multi-contact sanitizer/save/export/import coverage | local-write | none | apply | local WordPress | Yes (temporary posts) | 2026-09-26 |
| `scripts/test-event-crud.php` | Event CRUD workflow coverage | local-write | none | apply | local WordPress | Yes (temporary posts) | 2026-09-26 |
| `scripts/test-event-cleanup.php` | Event cleanup system coverage | local-write (manual, never by the runner) | none | apply | local WordPress | Yes (temporary posts; writes the cleanup status/history options but no longer clears them) | 2026-11-14 |
| `scripts/test-event-imported-workflow.php` | Imported-event workflow coverage | local-write | none | apply | local WordPress | Yes (temporary posts) | 2026-09-26 |
| `scripts/test-event-transfer.php` | Event export/import coverage | local-write | none | apply | local WordPress | Yes (temporary posts) | 2026-09-26 |
| `scripts/add-wiki-import-method.py` | One-off source patcher (adds an AJAX method) | local-write | none | apply | a local checkout | Yes (edits a source file) | 2026-09-26 |

---

## Shared libraries (not runnable commands)

`scripts/lib/bootstrap.php`, `scripts/lib/rest.py`, `scripts/lib/plan.py` —
see "Shared libraries" above. Also
`scripts/data/` holds static dataset files consumed by the seeders
(`leisure-expansion-data-*.php`, image retry overrides, URL verification
report). They are data, not scripts.

## Historical scripts

`scripts/historical/` holds 42 one-shot stage implementations kept **for
provenance only**. They are not supported tooling, are not invoked by CI or the
test harness, and must not be presented as normal runnable commands. They were
moved there in Stage I from stage-numbered names (`stage2-*`, `stage32-*`,
`stage33-*`, `stage5-*`, `stage6-job-*` verification/scanning, `stage7-*`,
`stage45-*`, `ivvcc-*`, `mp-*`, `c3-production-*`, lazer stage C/D builders) once
they were superseded and referenced only by historical reports.

To reconstruct past work, run them from that directory. They are not
maintained, are not covered by the script-contract gate, and their behaviour
reflects the state of the repository when the stage ran.

## Diagnostics

`scripts/diagnostics/` holds ad-hoc investigation helpers, classified as
`diagnostic` safety level. They are not part of the supported operational
workflow and may change or be removed without notice:

- `heritage-images-debug.php` — debug/fix Heritage Week event images.
- `event-location-coverage.py` — read-only event location-filter coverage audit.
- `mondello-phase1-diagnostics.py` — Mondello Park phase-1 production diagnostics.

---

## New script contract

A new script is not finished until it satisfies all of the following.

### A new PHP script must

- use `scripts/lib/bootstrap.php` (or be an explicitly documented exception
  with a stated reason, listed in the gate's exception list);
- declare `Purpose`, `Scope` and `Safety` in its source header, and a scope
  statement in `--help` that matches actual behaviour;
- use the standard CLI flags (`--help`, `--dry-run`, `--apply`,
  `--confirm-production`, `--json`) — never a bespoke mode switch;
- default a write-capable operation to dry-run, and perform zero writes in
  dry-run;
- print the run header (script, target, mode, scope) and a closing `summary:`;
- produce machine-readable output (`--json`) where the operation has structured
  results;
- return non-zero on failure, including validation failures and partial results;
- avoid secrets and hard-coded production targets (credentials come from the
  environment, the target from `CONEXAO_SITE_URL`);
- be listed in this file with its safety level, arguments, default mode,
  target, write behaviour and last-verified date.

### A new Python REST script must

- use `scripts/lib/rest.py` for base-URL resolution, credentials, retries,
  pagination and error handling;
- read credentials from `WP_USERNAME` / `WP_APPLICATION_PASSWORD` only, and
  never print or log them;
- resolve its target through `CONEXAO_SITE_URL` / `--base-url`, with a local
  default and no production default;
- enforce the production write guard before any write;
- declare scope and safety, and print target + mode + summary.

### A new historical script must

- live under `scripts/historical/`;
- not be documented as normal runnable tooling, not be invoked by CI, and not
  be imported by current scripts;
- retain its provenance (the original name and behaviour are preserved).

_Last verified: 2026-09-26 by Stage I — Scripts Standardisation_

_Last verified: 2026-09-28 by CI integration setup recovery_
