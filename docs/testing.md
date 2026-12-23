# Testing

The authoritative **testing model** for this repository: the three layers, the
suite classification, the permanent invariant gates, the shared bootstrap and
assertion API, fixtures, the acceptance base URL, the baseline/pre-existing
failure policy and the CI contract. The normative policy is
[engineering-standard.md](engineering-standard.md) §8. Where they disagree, the
standard wins.

> **The procedure lives in the skills.** To *run*, diagnose or compare the test
> contract, and to add a layer, a fixture or a permanent gate, follow
> [`wp-testing`](../.agents/skills/wp-testing/SKILL.md). To *author* a suite, use
> [`wp-write-in-process-test`](../.agents/skills/wp-write-in-process-test/SKILL.md)
> or [`wp-http-acceptance-matrix`](../.agents/skills/wp-http-acceptance-matrix/SKILL.md).
> This document defines what each layer **means**; the skills define the workflow.

---

## The three-layer model

| Layer | What it proves | Where it lives | How it runs |
|---|---|---|---|
| **In-process PHP** | Functions, queries, policies, taxonomies, language logic, metadata and cache logic against a **real** WordPress | `wp-content/<kind>/<component>/tests/test-<area>-<behaviour>.php` | one PHP process per suite |
| **Script contract** (Stage I) | The `scripts/` estate obeys its contract: shared bootstrap/REST use, no hard-coded production target, no credentials, catalogue completeness, no stale renamed paths | `tests/scripts/verify-*.py` | static Python checks by default; PHP-backed checks are an explicit separate mode |
| **HTTP acceptance** | What a real request returns: status, redirects, canonical, hreflang, sitemap, filters | `tests/acceptance/verify-<area>-http.py` + `tests/acceptance/matrices/*.json` | one Python process per suite |

### The release suites (Stage J)

The release contract has its own coverage on both sides of the deployment line,
so a release gate is never exercised for the first time at release time:

| Suite | Proves | Layer |
|---|---|---|
| `tests/scripts/verify-release-integrity.py` | The two release invariants: `plugins.json` derives the artifact allowlist, and `release.json` records exactly what was built. Builds the real artifacts **twice** and proves they are byte-identical, proves no `tests/`/`fixtures/`/`*.json` report ships, and **proves the verifier fails on a tampered artifact** and on a non-allowlisted one. | Script contract (no WordPress, no network) |
| `tests/acceptance/verify-release-http.py` | The **fixed** release smoke matrix against the local site, plus one single per post type and the PT/EN language-layer checks. It imports the same matrix file and the same check functions as `scripts/verify-deploy.py`, so the gate and the regression suite cannot drift. | HTTP acceptance |

### The governance suite (Stage K)

| Suite | Proves | Layer |
|---|---|---|
| `tests/scripts/verify-agent-governance.py` | The agent-governance contract of engineering standard §13: the WordPress skills exist under `.agents/skills/`, each has `SKILL.md` with the six required sections in order, every repository path a skill references actually exists, no obsolete Dart/Flutter/mobile skill sits in the active namespace, no second plugin registry was introduced, `AGENTS.md` points at the standard and the templates, the PR template carries the standard's checks, the documentation index exposes the workflow, and no governance file hard-codes a local URL, a credential or an external path. Static, no WordPress, no network, zero writes. | Script contract (no WordPress, no network) |

It is discovered by convention (`tests/scripts/verify-*.py`), so it is blocking
in CI with no workflow change. Run it alone with
`python3 tests/scripts/verify-agent-governance.py`.

### The permanent invariant gates (Stage L)

Engineering standard §6.3 makes four invariants permanent, and §9.3 adds the
i18n freshness check. Stage L turns them into **standing, fail-closed gates**
that run in the default suite. They are ordinary suites — discovered by the
same conventions, no special runner, no hand-maintained list.

| Gate | Proves | Suite | Layer |
|---|---|---|---|
| Taxonomy policy | `conexao_county`/`conexao_town` are shared: no per-language suffixed duplicates, no duplicate slugs, no language tag. `conexao_category`/`conexao_tag` are translated and every pair is linked **both ways**. The shared/translated split is read from the runtime (`conexao_polylang_translated_taxonomies()` + `PLL()->model`), never re-declared in the test. | `test-taxonomy-policy.php` | In-process PHP |
| Translation completeness | `eligible public PT <type> missing EN = 0` for every public content type discovered at runtime. B2 fallback types (`conexao_b2_post_types()`) and the B2 page allowlist (`conexao_b2_page_allowlist()`) are exempt **by documented policy** and are counted and reported. Malformed/one-way links are counted separately. | `test-translation-completeness.php` | In-process PHP |
| Language-scoped caching | (a) **static**: a `token_get_all` scan of production source finds no unscoped `conexao_*` transient/object-cache key; (b) **runtime**: PT and EN keys differ, an EN read never returns the PT value, and `conexao_flush_language_cache()` clears every language variant. | `verify-cache-key-scoping.py`, `test-cache-language-scoping.php` | Script contract + in-process PHP |
| Legacy EN→PT redirect precedence | A legacy EN path keeps its **301** to the **PT** destination even when a newly created EN page has the same slug, and the legacy table still runs before Polylang's canonical. The conflicting page is created and deleted inside the suite. | `test-redirect-precedence.php` | In-process PHP |
| Documentation drift | Orchestrates the Stage G/I/K gates (it does not reimplement them) and owns the §9.2 rules: `_Last verified:` markers on the living reference set, no root-level report/evidence file, `AGENTS.md` stays orientation, the authoritative sources still exist. | `verify-documentation-drift.py` | Script contract |
| i18n catalogue freshness | A `.pot` is never older than the PHP defining its strings. Clean checkouts use **git commit time**; CI fetches full history and shallow history fails closed. Modified worktree files use mtime only to compare uncommitted local edits. | `verify-i18n-freshness.py`, `scripts/i18n-check.sh` | Script contract |
| Write-endpoint authorisation | Every `admin_post_*`/`wp_ajax_*` handler (literal hooks **and** `'admin_post_' . CONST`) resolves to a handler that checks a **capability**, and a **nonce** wherever it can reach a state change; no `*_nopriv_*` registration exists; every `register_rest_route()` declares a `permission_callback` and no non-read-only route pairs with `__return_true`; every protected, REST-exposed meta declares an `auth_callback` — **including computed keys**, which are resolved from `self::`/`Class::` constants, `foreach` over array literals/local arrays/static properties and `array_merge()` (116 keys resolved, 0 undecided); every **scheduled** write path (`wp_schedule_event()`/`wp_schedule_single_event()`) resolves to a hook registered with `add_action()` **anywhere in `wp-content/`**, whose callback exists, which is **not** also an `admin_post_*`/`wp_ajax_*` surface, and whose body (plus same-file and class-scoped delegation) reads **no request superglobal**. A cron callback is deliberately **not** required to carry a nonce or `current_user_can()`: there is no user context at cron time, so requiring them would only push authors to fake them. Coverage floors (≥25 handlers / ≥2 routes / ≥10 meta sites / ≥2 scheduled paths / ≥10 resolvable meta keys) stop a blind gate from passing, and every detector carries an **injected negative proof**. | `verify-write-endpoint-authorization.py` | Script contract |

#### The commemorative gates (r10 Stages 4–6)

Eight further fail-closed gates guard the commemorative presentation system. Each
one contains an **injected negative proof**: it deliberately creates the forbidden
condition in a fixture and fails if its own check cannot detect it, so a gate that
has gone blind fails instead of passing vacuously.

| Gate | Proves | Suite | Layer |
|---|---|---|---|
| `commemorative_no_asset_without_event` | with no displayed placement, no commemorative CSS/JS handle is planned **or** enqueued (and the injected active plan IS reported). Scope: ordinary routes. An explicitly opted-in commemorative **landing page** keeps its package assets outside the event window by design (archival, §7.13) — see [`commemorative-events.md`](commemorative-events.md) §2 | `test-commemorative-gate-assets.php` | In-process PHP |
| `commemorative_no_public_activation` | an anonymous request with a preview key, a bogus nonce or a package parameter activates nothing; an administrator with a valid nonce still previews | `test-commemorative-gate-public-activation.php` | In-process PHP |
| `commemorative_cpt_privacy` | the CPT is private on every axis (route, archive, query var, REST, search), has no public permalink, and neither it nor the archived landing pages appear in the **rendered theme sitemap producer**. This gate proves the theme producer's own decision; it does **not** prove that the publicly served `/sitemap.xml` is produced by that producer (`docs/testing.md` §"Sitemap evidence semantics") | `test-commemorative-gate-cpt-privacy.php` | In-process PHP |
| `commemorative_single_package` | every real plan renders only placements owned by the selected package (and a stolen placement IS detected) | `test-commemorative-gate-single-package.php` | In-process PHP |
| `commemorative_ambient_decorative` | the ambient DOM is `aria-hidden`, non-focusable and free of interactive/audio nodes, in markup and in the shared CSS/JS (and a violating fixture IS detected) | `test-commemorative-gate-ambient-decoration.php` | In-process PHP |
| `commemorative_placement_assets` | placement assets are planned only for placements that render on that route (and a leaked asset IS detected) | `test-commemorative-gate-placement-assets.php` | In-process PHP |
| `commemorative_translation_ownership` | the Polylang single-owner rule (r10 §3.6) is **enforced**: `pll_copy_post_metas` carries no shared key for a commemorative copy (and a list that still does IS detected), the translated editor renders every shared field read-only with no submittable input (and an unlocked field still renders an input), the save paths persist no shared key on a translation while the canonical record keeps them, and the stored translation carries only `_ce_event_key` plus its translated copy | `test-commemorative-gate-translation-ownership.php` | In-process PHP |
| `commemorative_ambient_runtime` | the shared scheduler's **runtime** behaviour: interval/duration bounds, the initial/subsequent split, one decoration at a time, node cleanup, the session cap across a reload and its reset in a new session, the visibility pause + cooldown, and reduced motion — **plus** the Christmas runtime surfaces: the two-sky journey controller and the homepage welcome dialog (immediate `showModal()` open, once-per-tab-session dismissal leaving nothing inline, denial of storage, close/Escape/backdrop, no reopen on resize/focus, the closed-dialog fail-closed contract with the `fallback` state, a throwing `showModal()`, the signed-preview auto-open that never writes the dismissal key, the top-of-screen obstruction offset (admin bar / preview notice / sticky header) applied on open and cleared on close, the idempotent `data-ce-welcome-claimed` boot, and no timer/interval/`requestAnimationFrame`). Executed with `node --test`; Node being unavailable reports **blocked**, never pass | `verify-commemorative-runtime.py` + `tests/node/commemorative-ambient.test.js`, `tests/node/christmas-journey.test.js`, `tests/node/christmas-welcome.test.js` | Script contract (Node) |
| `event_importer_bulk_selection_runtime` | the Event Sources bulk-selection controller's **runtime** behaviour, driven against the shipped `assets/admin.js`: initial state, one/several selections, deselection, Select All, Deselect All, the header checkbox's checked/unchecked/indeterminate states, the selected AND total counter, Apply gated on selection **and** a valid action, the two client-side validation messages, duplicate initialisation registering no second listener, dynamically added/removed rows and a wholly replaced table, and the translated counter suffix never being rewritten. Also asserts the rendered `bulk_action_type` options equal the server-side `$allowed_actions` whitelist. Executed with `node --test`; Node being unavailable reports **blocked**, never pass | `verify-event-importer-bulk-selection.py` + `tests/node/bulk-selection.test.js` | Script contract (Node) |

The seven PHP gates are registered in `scripts/verify-permanent-gates.py`; all
eight are discovered by `./scripts/run-tests.sh` through the normal conventions.

#### Sitemap evidence semantics

Two different producers answer for the commemorative landing pages, and the
evidence must not confuse them:

- **The theme producer** (`conexao_seo_sitemap()`, hooked to `template_redirect`
  for `/sitemap.xml`/`/sitemap_index.xml`) is the producer this repository owns.
  `commemorative_cpt_privacy` renders it in-process and proves its exclusion
  decision. That is a real proof of *the theme producer's* behaviour.
- **The serving producer** is whatever answers a public `GET /sitemap.xml`. In the
  local stack Jetpack answers with a sitemap **index** (`sitemap-1.xml`), which
  lists no page at all, so the theme producer never runs. An HTTP row that checks
  "no commemorative URL in `/sitemap.xml`" therefore passes **vacuously** in that
  environment: it is *not* an effective proof of end-to-end sitemap exclusion.

The acceptance matrix labels that row accordingly (`note` on
`pt-sitemap-does-not-publish-commemorative-urls`) and the row additionally asserts
that the response is a sitemap it can interpret. End-to-end exclusion by the
**serving** producer is **NOT VERIFIED** in this repository and requires a
separately authorised production check.

Run them all and get one machine-readable summary:

```bash
python3 scripts/verify-permanent-gates.py            # runs every gate, writes gate.json
python3 scripts/verify-permanent-gates.py --list     # list the gates
./scripts/i18n-check.sh                              # §9.3's documented entry point
```

#### Repairing a failed gate

A gate reports a violation; repairing it means fixing the **data or the tool
that produced it**, never the gate. Each debt class has one documented remedy:

| Gate failure | Root cause to check first | Repair |
|---|---|---|
| `taxonomy:*:language_tagged_terms` | a seed/import that assigns a language to a shared taxonomy — today the seed is already correct, so a failure means something re-tagged the term | `php scripts/remediate-shared-taxonomy-language.php --dry-run` then `--apply` |
| `taxonomy:*:suffixed_duplicate_terms` | a `dublin-en`-style duplicate exists | remove the duplicate; never create the translated term |
| `post_type:*:missing_en` | the EN translation was never authored | `php scripts/run-en-translation.php --dry-run --only=<type>`, add the row to the stage manifest, then `--apply`. `post` is now complete (34 → 0 in Stage N); the Blog post rows live in `includes/blog-translation-data.php` and the Blog **posts page** row in `includes/blog-page-data.php` (Stage O, stage `en-blog-page`, run with `--only=blog-page`) |
| `post_type:*:malformed_relationships` | an EN record with no PT master | `php scripts/remove-en-orphan-fixtures.php --dry-run`; a genuine orphan is a maintainer decision, the script only removes provable stage fixtures |
| `i18n:*:stale_catalogue` | a gettext-bearing source is newer than its `.pot` | `./scripts/i18n-make-pot.sh --apply` (regenerate; never hand-edit a catalogue) |

The last two rows matter: `i18n-make-pot.sh` is the **generator** that
`i18n-check.sh` was written to police. Before it existed the repository had a
freshness check with no remedy, so every source edit silently made a catalogue
stale and the only visible fix was a hand-edit. The generator is what stops the
debt recurring.

EN translations are produced through the **shared**
[`conexao-translation-rollout`](plugins/conexao-translation-rollout.md) engine
via the [`conexao-en-translation`](plugins/conexao-en-translation.md) stage.
There is one engine and one authored manifest; a stage is configuration, not a
second implementation.

#### Reading a failed gate

A permanent gate **fails closed**: a real violation exits non-zero, and a
missing prerequisite prints `insufficient data:` and also fails. A gate is never
downgraded to a warning, never skipped, and never satisfied by an allowlist.

The **aggregate** (`scripts/verify-permanent-gates.py`) has the same rule at its
own level, and three outcomes only: `pass`, `fail`, `blocked`. When its *setup*
cannot run at all — no isolated credential file, **no generated
`CONEXAO_TEST_DB_NAME` identity**, no Docker, no bootstrapped WordPress — it
records **every** gate as `blocked` in `gate.json`, prints the
prerequisite that failed and the step to fix, and exits non-zero. A blocked gate
was never evaluated, so it is never counted as passed; the artifact is still
written so the job summary can say `0 passed, 0 failed, N blocked` instead of the
step dying with an unexplained setup error. Skipping the gates to obtain a green
run is not an option this script offers.

Each gate separates **pre-existing debt** from a **new regression**:

- `tests/baseline/permanent-gates.json` records the violations that already
  existed when Stage L started.
- A violation listed there still **fails** and still exits non-zero. The
  baseline only changes the *label* printed in the summary and in `gate.json`
  (`pre_existing` vs `new`). It never suppresses anything.
- `new > 0` means **you** introduced a violation. `new = 0` with `failed > 0`
  means the repository already had the debt and Stage L merely made it visible.

Evidence lands in `docs/evidence/<date>-stage-l/gate.json`, generated in a
date-stamped directory from real execution output by
`scripts/verify-permanent-gates.py` — never hand-edited or written over an
earlier run's evidence.

`./scripts/verify-release.sh` runs the whole release workflow end to end locally
(registry gate → build → manifest → allowlist/hash verification → determinism →
exclusion proof → HTTP verification). It is the single command to run before
relying on the release machinery, and it never touches production.

See [releases.md](releases.md) for the contract these suites enforce.


All three run through **one** command with **one** aggregate exit code:

```bash
./scripts/run-tests.sh
```

"One runner" does **not** mean "one giant test file". The suites stay
independent and each runs in its own OS process, so a failure is reproducible
and isolated, while the developer still gets a single command and a single
verdict.

---

## Commands

| Command | What it does |
|---|---|
| `./scripts/run-tests.sh` | all three layers |
| `./scripts/run-tests.sh --scripts` | static script-contract checks only; no PHP, Docker, WordPress, HTTP or database client |
| `./scripts/run-tests.sh --scripts-static` | same as `--scripts` |
| `./scripts/run-tests.sh --scripts-runtime` | explicitly selected PHP-backed script checks; requires PHP CLI, but does not bootstrap WordPress or connect to a database |
| `CONEXAO_TEST_DB_NAME=conexao_stage05_test_abc123 ./scripts/run-tests.sh --scripts-wordpress` | WordPress-dependent script checks; requires the isolated test database |
| `CONEXAO_TEST_DB_NAME=conexao_stage05_test_abc123 ./scripts/run-tests.sh --acceptance` | HTTP acceptance layer only; server DB must match the isolated test DB |
| `CONEXAO_TEST_DB_NAME=conexao_stage05_test_abc123 ./scripts/run-tests.sh --php` | in-process PHP layer only, against the explicitly selected isolated database |
| `./scripts/run-tests.sh --only theme` | only the theme's maintained suites |
| `./scripts/run-tests.sh --only conexao-event-runtime` | only that plugin's suites |
| `./scripts/run-tests.sh --list` | discovered suites, manual suites, components |
| `./scripts/run-tests.sh --help` | usage |

### Isolated database for WordPress-dependent tests

The runner never creates, clones, or chooses a test database implicitly.
Before a WordPress-dependent suite runs, it requires `CONEXAO_TEST_DB_NAME`,
checks that the configured WordPress process will use that same
`WORDPRESS_DB_NAME`, and performs a raw `mysqli` identity preflight. Outside
ephemeral CI, the test database must also be distinct from the shared local
WordPress database. The shared `tests/bootstrap.php` repeats the preflight
before `wp-load.php`, verifies the local `wp-config.php` reads
`WORDPRESS_DB_NAME`, and confirms WordPress connected to the expected database.

The CI workflow explicitly prepares its environment with
`.github/scripts/isolated-test-database.sh`: it creates a per-run schema and
restricted per-run account, clones the initialized CI WordPress database into
that schema, verifies the account cannot access the shared schema, and
restarts the CI WordPress service against the clone. The local test
administrator and committed synthetic fixtures are then built in the clone,
before any application tests run. The generated credentials are kept in
mode-0600 files and are removed with the isolated account/schema after the run;
the original CI schema is not used by application tests. The helper is CI-only
and does not change the runner's rule that local test databases must be
prepared deliberately.

Inside the container, `scripts/conexao-test-exec.sh` is the only sanctioned way
a WordPress-dependent test process receives those generated credentials: it
sources only the restricted `.conexao-test.env`, validates the values and the
requested test database, exports the WordPress DB environment and `exec`s the
suite — so the restricted connection is in place **before** `wp-config.php`
runs. A password never appears in a host command line, a Docker `-e` argument,
`ps` argv or a log.

For local work, create and verify a dedicated database clone, neutralize only
inherited importer continuation queue/lock/cron state in that clone before its
first WordPress bootstrap, then pass its database name explicitly:

```bash
CONEXAO_TEST_DB_NAME=conexao_stage05_test_abc123 ./scripts/run-tests.sh --php
```

These safeguards do not make a shared database safe for tests: missing,
unreachable, or mismatched database identity fails closed. The selected test
database must differ from the original shared WordPress database, including in
CI.

The HTTP acceptance runner applies the same contract before its first request:
it compares the configured server container's `WORDPRESS_DB_NAME` with
`CONEXAO_TEST_DB_NAME` and performs the raw database preflight. A mismatch,
missing identity or unavailable local Docker environment blocks the layer
without sending HTTP requests. `--only <component>` also filters acceptance
suites; a component-only run does not fall through to every HTTP matrix.
Consequently, a local clone can be used only when the HTTP server itself is
configured to use that clone. The runner does not restart or reconfigure the
shared local WordPress service.

### Script-contract suites build their own artifacts

The static script-contract layer needs no PHP or Docker. PHP-backed checks are
selected separately with `--scripts-runtime`; they do not load WordPress or
connect to a database. The Stage 14 and release suites inspect **built**
artifacts:

| Suite | Where it gets them |
|---|---|
| `tests/scripts/verify-stage14-secret-scan.py` | runs `scripts/build-plugins-zip.sh` **and** `scripts/build-theme-zip.sh` into a temporary directory it removes, and scans the 10 plugin ZIPs, the theme ZIP and the emitted release record; it is in `--scripts-runtime` because the packagers require PHP CLI |
| `scripts/verify-commissioning-readiness.py` (driven by `verify-stage13-commissioning-readiness.py`) | its own double build; the plugin header versions are compared against the release record **that build emits** |

Both deliberately do **not** read the git-ignored `dist/`. `dist/` is untracked
build output: it is absent on a fresh CI checkout, so depending on it made both
gates report a failure on a perfectly clean tree while passing on any developer
machine that happened to have run a build. Building the artifacts in-gate is a
strengthening — the gate always measures what the repository produces right now,
can never be satisfied by a stale or hand-modified directory, and behaves
identically on a laptop and on a fresh CI runner. A build failure is still a hard
failure, and no scan is skipped.

An **unknown** `--only` value is an error, never "run everything":

```
$ ./scripts/run-tests.sh --only bogus
ERROR: unknown test component: bogus
$ echo $?
2
```

### Exit codes

| Situation | Result |
|---|---|
| Everything passes | `ALL TESTS PASSED`, exit **0** |
| Any suite fails | `TESTS FAILED` + the failing suite names, exit **1** |
| A suite times out | `[TIMEOUT]`, exit **1** |
| A data prerequisite is missing | `insufficient data: <hint>`, exit **1** |
| WordPress cannot bootstrap | `[BLOCKED]`, exit **1** |
| HTTP target unreachable | `BLOCKED: HTTP acceptance environment unavailable`, exit **1** |
| A matrix file is malformed | rejected before any request, exit **1** |
| A production base URL is configured | refused, exit **2**, **no request sent** |

An unavailable environment is **not** a pass. The runner never quietly
downgrades to "PHP only".

---

## Local Docker requirement

The in-process suites need a real WordPress. The runner detects where it is and
executes accordingly:

| Where the runner runs | How suites execute |
|---|---|
| On the host, Docker available | `docker compose exec -T wordpress php …` |
| Inside the WordPress container | `php …` directly |
| On CI | `docker compose exec` against the CI-local stack |

`compose.yaml` bind-mounts the repository's `tests/` and `scripts/` into the
container at `/var/www/html/tests` and `/var/www/html/scripts`. That is what
lets a suite reach the shared bootstrap. Both are **development-only** mounts
and are never part of a release ZIP.

```bash
docker compose up -d
./scripts/run-tests.sh
```

---

## The shared bootstrap

**`tests/bootstrap.php` is the only place allowed to locate `wp-load.php`.**

A maintained suite starts with:

```php
require_once dirname( __DIR__, 4 ) . '/tests/bootstrap.php';
```

(`dirname( __DIR__, 4 )` is correct for both `wp-content/themes/<theme>/tests/`
and `wp-content/plugins/<plugin>/tests/` — the depth is the same, and it
resolves to the repository root on the host and to `/var/www/html` in the
container.)

The bootstrap:

- establishes the repository root and locates WordPress deterministically
  (`CONEXAO_TEST_WP_ROOT` → repository root → `/var/www/html`);
- sets the deterministic CLI request context Polylang needs;
- loads WordPress **exactly once**;
- loads the shared assertion library;
- **fails loudly** with a non-zero exit if WordPress cannot be bootstrapped.

It never connects to production, never mutates content, never runs a
migration, never sends an external request.

> **Documented exception.** `test-nav-language-context-logic.php` is a
> *standalone static-analysis* suite: it parses theme source with
> `token_get_all()` and supplies its own WordPress function stubs, and it
> documents "No WordPress, no database, no network". It therefore requires
> `tests/lib/assertions.php` only, not the WordPress bootstrap. Loading the
> bootstrap there would redeclare its stubs.

---

## The shared assertion API

**`tests/lib/assertions.php` is the only assertion library.** Suites do not
define their own.

| Function | Contract |
|---|---|
| `assert_true( $condition, $message, $detail = '' )` | Passes when `$condition` is **truthy** (legacy semantics: a loose boolean test, not `true === $condition`). |
| `assert_equals( $expected, $actual, $message )` | Passes when `$expected == $actual` (**loose**, as the migrated suites were). Appends `expected X, got Y` on failure. |
| `assert_set( $container, $key, $message )` | Passes when the key/property/offset is present. Uses `array_key_exists` (a present-`null` value counts as set). Works on arrays, `ArrayAccess`, objects and strings. |
| `assert_not_set( $container, $key, $message )` | The inverse of `assert_set()`. |
| `assert_contains( $needle, $haystack, $message )` | Passes when `$needle` is a substring of a string haystack, or a member of an array haystack. |
| `assert_not_contains( $needle, $haystack, $message )` | The inverse of `assert_contains()`. |
| `assert_fail( $message, $detail = '' )` | Records an unconditional failure; returns `false`. |

Plus the harness helpers:

| Function | Purpose |
|---|---|
| `test_section( $title )` | Section header. |
| `test_title( $title )` | Suite title banner. |
| `test_prerequisite_hint( $hint )` | Declares the setup hint for this suite. |
| `test_require( $condition, $hint, $message, $detail )` | Data prerequisite (see below). |
| `test_finish( $label = '' )` | Prints `N passed, M failed` and exits non-zero when `M > 0`. |

### Strictness is not a migration decision

`assert_true()` is truthy and `assert_equals()` is loose **on purpose** — that
is what every pre-Stage-E suite-local helper did. Suites that need identity
already expressed it at the call site (`$expected === $actual` passed as the
condition) and those call sites were left alone. Tightening the shared
defaults would silently change the meaning of existing assertions.

---

## Writing a new in-process test

```php
<?php
/**
 * What this suite proves, and what it depends on.
 *
 * @package conexao-br-irlanda
 */

// Shared Stage E test bootstrap: the only place allowed to locate wp-load.php.
require_once dirname( __DIR__, 4 ) . '/tests/bootstrap.php';

test_section( 'My area' );

// Data prerequisites are explicit and fail loudly.
test_require( function_exists( 'pll_set_post_language' ), 'polylang',
    'Polylang is active in the local environment',
    'docker compose exec wordpress wp --allow-root plugin activate polylang' );

assert_true( function_exists( 'conexao_lang_url' ), 'the resolver helper exists' );
assert_contains( 'Empregos', conexao_lang_url( '/empregos/' ), 'resolves a non-empty path' );

test_finish( 'my-area' );
```

Rules:

- end every suite with `test_finish()` so it prints `N passed, M failed`;
- use the standard file name `test-<area>-<behaviour>.php` so discovery finds it;
- **read-only by default**. If the suite writes, it creates its own fixtures,
  uses unique identifiers, and cleans up everything it created.

---

## Data prerequisites

A suite that depends on data or on a plugin declares that dependency. When the
prerequisite is missing the suite says so and **fails**:

```
insufficient data: seed-leisure
setup hint: run the documented local leisure seed
FAIL: the leisure dataset is present
```

The point is that a test must never pass just because the expected data was
absent and therefore nothing ran. Before Stage E, a missing Polylang or a
missing plugin made a suite print `SKIP` and `exit( 0 )` — a vacuous pass.
Those guards are now `test_require()` prerequisites that fail.

A prerequisite failure is a test failure. The only suites exempt from this are
the ones explicitly classified as manual (below).

---

## Test isolation

Tests are read-only unless the suite says otherwise. A write-capable suite
must:

- create its own fixtures;
- use deterministic, unique identifiers (never a production-looking slug);
- clean up every post, term, option, meta key and file it created;
- not depend on a previous run having cleaned up.

The migrated suites already followed this (they delete their fixtures at the
end). Running the suite twice in a row must give the same result — that is the
repeatability gate, and it is checked.

### Operator stores are redirected, not snapshotted

Four options are **operator state**, not fixtures: `conexao_event_import_log`,
`conexao_event_import_history`, `conexao_event_cleanup_status` and
`conexao_event_cleanup_history`. Snapshot/restore cannot protect them: it empties
the live row for the duration of the suite and cannot survive a fatal, a
timeout or two workers.

Since Stage 0.5 the owning classes expose accessors (`option_key()`,
`status_option()`, `history_option()`) and every read/write goes through them.
`tests/bootstrap.php` establishes `CONEXAO_TEST_OPTION_SUFFIX`
(`p<pid>_<16 hex>`) **before** `wp-load.php`, so the stores resolve
`PREFIX . suffix` for that process only. The suffix is removed from a
pre-defined environment (a child may not inherit the parent's store), and an
accessor that cannot resolve a valid suffix **throws** instead of falling back to
production.

| Rule | Detail |
|---|---|
| Never isolate a redirected store | `test_options_isolate()` refuses the four production keys, their test-prefixed keys and any of their constants; `test_options_restore()` skips them |
| Seed through the writer | `test_options_write_test_store( 'import_log', $value )` resolves and validates the key first |
| Delete through the reset helper | `test_options_reset_test_store( array( 'cleanup_status' ) )` validates every request, then deletes; one rejected entry means zero deletions |
| Call the guard | `test_require_operator_store_isolation()` at the top of every store-touching suite (secondary safeguard after the bootstrap) |
| Children isolate themselves | child code requires `tests/bootstrap.php`; the suffix is never passed through an argument or the environment |

The cleaner runs on `shutdown` at priority 999 (after the log store's own flush
at priority 5) and deletes only this process's four test keys, derived from the
accessors.

### Orphaned test rows

A `SIGKILL`ed process cannot run a shutdown handler, so a
`…__test__p<digits>_<hex16>` row can survive. That is a storage-hygiene issue,
never a safety one: the dashboard and every accessor resolve the current
process's key, so an orphan is unreadable, and no code path can mistake it for an
operator option.

Sweep them explicitly, one row at a time, from the list the acceptance suite
prints (section I):

```bash
docker compose exec wordpress wp --allow-root option delete \
  'conexao_event_import_log__test__p1234_0123456789abcdef'
```

Never a wildcard, never a script that deletes by prefix pattern — the static gate
fails on `DELETE … LIKE` against `wp_options`, and the reset helper rejects any
key that is not this process's own.

### The staging gate

`tests/scripts/verify-operator-log-isolation.py` is a static suite (no
WordPress, no Docker, no database) discovered by the script-contract layer. It
checks the fourteen structural properties — production names, prefixes,
fail-closed accessors, bootstrap ordering, guard placement, child-process
bootstrap use, reset-helper safeguards, no production `delete_option()`, no
global cleanup, no production marker definitions, no wildcard cleanup, cleaner
key derivation and the `SERIAL` classification of every store-touching suite.



---

## HTTP acceptance layer

Maintained request-visible coverage lives in `tests/acceptance/`.

The runner refuses to issue requests until it has verified that the local
WordPress service is connected to the explicitly selected isolated test
database. The CI acceptance job uses its ephemeral WordPress/database stack;
local acceptance against a clone requires a separately configured server
pointing at that clone.

```
tests/acceptance/
├── verify-<area>-http.py     # one suite per area
├── matrices/
│   └── <area>.json           # its rows
└── lib/
    ├── http_client.py        # GET, no auto-redirect, local-only safety
    └── matrix.py             # schema validation + matrix runner
```

**Standard library only.** No `requests`, no `pytest`, no browser framework.

### Matrix schema — one format, no variants

```json
{
  "rows": [
    {
      "id": "en-home-canonical",
      "url": "/en/",
      "expect_status": 200,
      "expect_contains": ["rel=\"canonical\" href=\""],
      "expect_absent": ["language-fallback-notice"],
      "note": "the EN home is self-canonical and never shows the B2 notice"
    }
  ]
}
```

| Field | Rule |
|---|---|
| `id` | non-empty string, **unique within the matrix** |
| `url` | **relative** path starting with `/` (absolute URLs are rejected) |
| `expect_status` | integer |
| `expect_contains` | array of non-empty string fragments that must appear |
| `expect_absent` | array of non-empty string fragments that must not appear |
| `note` | non-empty: why this row exists |

Malformed matrices are rejected **before any HTTP request is made** — missing
fields, duplicate ids, absolute URLs, non-integer statuses, non-array fragment
lists and empty notes all fail loudly.

### Redirects

Redirects are **not** followed by default, so a `301/302/307/308` row asserts
the *first* response. The schema deliberately has no headers field, so the few
rows that must assert their redirect **target** use a small suite-level check
against the `Location` header (`verify-routing-http.py`, and the "replaced
master" row in `verify-guides-en-http.py`). This is the documented PHASE 35
exception, and it is the only one.

### Base URL and production safety

| | |
|---|---|
| Variable | `CONEXAO_TEST_BASE_URL` |
| Default | `http://localhost:8080` |
| CI value | `http://localhost:8080` (the Compose port) |
| Blocked | `conexaobr.ie`, `www.conexaobr.ie` |

Safety is enforced twice: `scripts/run-tests.sh` refuses a production base URL
before starting, and `tests/acceptance/lib/http_client.py` refuses again
before opening a socket. A production verifier is **not** a local regression
test; the production tools are classified `PRODUCTION_ONLY` and never run here.

### The optional browser layer (`tests/browser/`)

The default layers above are deliberately standard-library only and never launch
a browser. Some defects are nevertheless only observable in a real browser — the
multi-file event importer's "select files, click Import, the page reloads and
nothing happens" was exactly one of them, and neither a static check nor an HTTP
request would have caught it.

`tests/browser/verify-multi-file-import-browser.py` is one of the **opt-in**
layers. It drives real Chromium through Playwright, which is the browser engine
the repository's environment already provides:

```bash
python3 tests/browser/verify-multi-file-import-browser.py              # happy path
python3 tests/browser/verify-multi-file-import-browser.py --negative-control
```

It logs in through `wp-login.php` using `WP_USERNAME` /
`WP_TEST_USER_PASSWORD`, opens the real admin importer, selects two export
files, activates the real Import control (both by mouse and by keyboard), and
asserts the actual event/request sequence: the URL is unchanged, no
document-level POST occurs, the staging request carries both files, exactly
`1 + N + 1` POSTs are issued, the visible summary is truthful, and the imported
event identities exist with no duplicates. It creates only `[BRBROWSER]`-prefixed
fixtures and deletes them at the end.

`--negative-control` serves a **mutated** `admin.js` whose handler never calls
`preventDefault()` and asserts the checks go **red** (the page navigates). That
is what makes the suite non-vacuous: remove the interception and the suite
fails.

### The continuation browser proof

`tests/browser/verify-import-continuation-browser.py` is the second opt-in
layer, and it answers a different question: does a **resumable** import keep
running when nobody is looking?

```bash
python3 tests/browser/verify-import-continuation-browser.py                  # happy path
python3 tests/browser/verify-import-continuation-browser.py --negative-control
```

It seeds a suite-owned probe source whose URL is a **local static fixture**, so
the whole path runs over real HTTP with no external traffic, opens the real
Event Import dashboard in Chromium and reads the Progress cell of the Import
History table there, and then **closes the browser**. Everything after that is a
plain HTTP request with no browser, no tab, no JavaScript and no AJAX: nothing
runs before the cooldown expires, the continuation executes when it does, the
walk advances, and the final state is read by opening the browser once more. It
creates only `g18_probe_*` sources and deletes them, and every event they created,
at the end.

`--negative-control` breaks the arming, and the cell must stop promising
`resumable` — it reads
`page 1 of 6 (time_budget) — NOT scheduled — the continuation could not be scheduled`.
That is the same shape as the defect the layer exists to catch.

Exit codes: `0` pass, `1` fail, `2` environment unavailable (Playwright, the
local site, or credentials missing). A `2` is never reported as a pass.

Because these need Playwright and a running stack, they are **not** part of
`./scripts/run-tests.sh`'s blocking layers and are not discovered by convention —
they are run explicitly. The deterministic, browserless halves of the same
contracts **are** blocking: the multi-file UI contract lives in
`wp-content/plugins/conexao-event-importer/tests/test-multi-file-import-ui.php`
and the continuation contract in
`wp-content/plugins/conexao-event-importer/tests/test-import-continuation.php`,
both inside the in-process layer. The dashboard side of that same screen — the
full retained Import History table, its 13 columns and the retirement of the
old `conexao-import-history` page — is
`wp-content/plugins/conexao-event-importer/tests/test-import-history-dashboard.php`,
also in the in-process layer.

The Stage 1 coordination contract is covered by
`wp-content/plugins/conexao-event-importer/tests/test-stage1-run-coordination.php`.
It is a serial, browserless suite and must run against the disposable test
database selected by `CONEXAO_TEST_DB_NAME`; its provider responses are fully
mocked. It covers the logical Eventbrite breaker, Retry-After parsing and
invocation-window deferral, parent/child history aggregation and idempotence,
and the Heritage Week pre-detail eligibility gate.

One operational note: a browser proof and the test suite must not run
**concurrently**. They share a data foundation, and a suite that drives its own
probe state while a browser proof reads the admin pages can observe the other
run's records.

### The Apoiadores single-page browser acceptance

`tests/browser/verify-sponsors-archive-browser.py` is the third opt-in layer. It
covers the invariants of the **single-page Apoiadores directory** that only exist
in a rendered document:

```bash
python3 tests/browser/verify-sponsors-archive-browser.py                  # happy path
python3 tests/browser/verify-sponsors-archive-browser.py --negative-control
```

At **1440×1000** and **390×844**, for `/apoiadores/` and `/en/apoiadores/`, it
asserts that the rendered card set equals the set the site itself reports for the
same language scope (the bilingual REST collection, `?lang=pt` / `?lang=en`),
that **zero** pagination nodes exist (`.conexao-pagination`, `.page-numbers`,
next/previous links, `rel="next"`/`rel="prev"`, load-more/infinite-scroll hooks),
that there is no horizontal overflow, that the grid is one column on mobile and
multi-column on desktop, that every detail link resolves with 200, that every
image loaded with non-empty alt text, and that Tab reaches a card link in a
`:focus-visible` state with a visible outline.

`--negative-control` injects a pagination nav and an overflowing element into the
real page and requires the same checks to go **red** — the evidence that the
suite is not vacuous. Its browserless halves are blocking: the in-process suite
`wp-content/themes/conexao-br-irlanda/tests/test-sponsor-archive-single-page.php`
and the `/apoiadores/` rows of `tests/acceptance/matrices/routing.json`.

### The Featured Apoiadores hero-overlay and carousel browser regression

`tests/browser/verify-sponsor-carousel-mobile-browser.py` is an opt-in browser
layer for the homepage carousel overlay. It verifies that the single carousel
is inside hero content, outside but overlapping the hero background image, that
Quick Access follows the hero directly, and that the lower sponsors strip
remains after the newsletter. It also checks the carousel controls in a real
layout engine.

```bash
python3 tests/browser/verify-sponsor-carousel-mobile-browser.py                  # happy path
python3 tests/browser/verify-sponsor-carousel-mobile-browser.py --negative-control
```

At **320×740, 360×800, 375×812, 390×844, 412×915, 430×932 and 768×1024**, for
the server-rendered carousel AND a production-like ten-dot carousel, it asserts
one dot per slide, real `<button>` dots, ≥24×24px targets with same-row centres
≥24px apart, the dot block inside the carousel stage and ≤56px tall, every dot
hit-tests to itself when scrolled into view, and no page-level horizontal
overflow. At **1280×900** and **1440×1000** it checks section order and overflow.
At **390×844** and **1440×1000** it asserts the full accessibility model (group
role + name, unique per-Apoiador labels, exactly one synced `aria-current`,
painted Tab focus ring, Arrow/Home/End navigation, the polite "Apoiador N de M"
live region, last-dot direct navigation, exactly two named arrows). At
**1440×1000** it asserts the desktop dot presentation (38px block, `6px 10px`
padding, 8px dot, 20×8px active pill, 10px inset, 24px centres).

`--negative-control` moves the sponsor panel below the hero image at mobile
widths. The same overlay checks must go **red** while desktop stays green —
evidence the test is not vacuous. The carousel's browserless half is the
blocking in-process suite
`wp-content/themes/conexao-br-irlanda/tests/test-stage7-hero-sponsors.php`.

### The three-state theme preference browser acceptance

`tests/browser/verify-theme-preference-browser.py` is an opt-in browser layer for
the theme control (`system` / `light` / `dark`), which lives in the footer. It
emulates the operating-system preference with Chromium's `color_scheme`, so no OS
setting is touched and nothing is written:

```bash
python3 tests/browser/verify-theme-preference-browser.py --base-url http://localhost:8080
```

At **1440×900, 768×1000 and 375×800** and on `/`, `/blog/` and `/eventos/`, it
asserts that a new visitor follows the OS (light **and** dark) with
`preference=system` and nothing stored; that a manual choice stores
`light`/`dark`, survives a reload and navigation, and beats a later OS change;
that `Usar tema do sistema` clears the key and resumes following the OS; that a
live OS change is applied only while no manual choice exists; that `data-theme`
is already correct at the first `readystatechange` (no theme flash); that the
footer toggle is a ≥40×40px target with a painted focus ring at every viewport;
that exactly one `.theme-toggle` exists and none is in the header; and that both
themes actually paint (computed body background, not just the attribute).

The migration scenarios load the page with a pre-seeded key: a legacy explicit
`conexao-theme=system` must become "no preference" (key removed, OS followed, in
both OS schemes) and a valid manual `conexao-theme=dark` must win over OS light
and never be overwritten. The negative control loads the page with
`conexao-theme=purple` and requires the site to fall back to `system` — never to
write an unknown theme into `data-theme` — and to migrate that value away. Its
browserless halves are the blocking in-process suite
`wp-content/themes/conexao-br-irlanda/tests/test-theme-preference.php` and the
header-actions rows of `scripts/nav-regression-http-verify.py`.

### The Node unit layer (`tests/js/`)

A third opt-in layer covers **pure JavaScript logic** — code with no DOM, no
network and no WordPress dependency — so it can be exercised directly by Node
with no browser and no stack:

```bash
node tests/js/test-leisure-proximity.mjs
```

`tests/js/test-leisure-proximity.mjs` loads the **shipped** helper module
(`wp-content/themes/conexao-br-irlanda/assets/js/leisure-proximity.js`) through
`createRequire`, so the suite runs the real code rather than a copy. It covers
the Haversine maths and its invalid-input contract, the approved distance
display table, the global nearest-first ordering and its tie-break, the
geolocation outcome/support classification and the proximity batch-cursor
arithmetic. Like the browser layer it is **not** discovered by
`./scripts/run-tests.sh` — it needs Node, not the stack — and is run explicitly.
The DOM/network half of the same feature is the browser acceptance below.

### The Lazer proximity browser acceptance

Two opt-in browser suites cover the `/lazer/` proximity feature in real Chromium
with a **simulated** visitor position. They are deliberately separate because
they have different data contracts:

```bash
# read-only: consumes the existing published records, never writes
python3 tests/browser/verify-lazer-proximity-geolocation-readonly.py --base-url http://localhost:8080

# seeding: creates four temporary attractions and deletes them again
python3 tests/browser/verify-lazer-proximity-browser.py --base-url http://localhost:8080
```

`verify-lazer-proximity-geolocation-readonly.py` answers the browser-geolocation
question against the live dataset: the opt-in control is inert until it is
clicked, a click yields the simulated position, the grid re-orders
nearest-first, the displayed distances match an **independent** Haversine +
display-table calculation, and no relevant JavaScript/network error is raised —
for granted, denied, `POSITION_UNAVAILABLE`, `TIMEOUT` and API-unsupported. It
seeds, mutates and deletes **nothing**.

`verify-lazer-proximity-browser.py` seeds four suite-owned `[PROXIMITY BROWSER
TEST]` attractions (three at known increasing distances, one without
coordinates), asserts the same contract, and deletes them at the end. Both
refuse a production host and exit `2` when the local stack is unreachable.

Both run against the canonical `http://localhost:8080`; the obsolete
`--connect 127.0.0.1:8081` host-resolver workaround is not needed and is not
used. Their browserless halves are blocking: the in-process suite
`wp-content/themes/conexao-br-irlanda/tests/test-leisure-location-services.php`,
the Node suite above, and the admin-field suite
`wp-content/plugins/conexao-admin-ux/tests/test-leisure-coordinates.php`.

> **UI contract since 2026-11-05.** The header's `Mostrar distância de mim`
> opt-in button was removed; both browser
> suites now assert the **automatic** start instead: no control/explanation is
> rendered, the archive header receives no injected node, exactly one geolocation
> request is made per page load, and the transient notes sit above the results
> grid. Neither suite was weakened: the header-injection, single-request and
> note-placement assertions were added, and only the assertions about the removed
> retry relabel were retired.

### The Event Sources bulk-selection browser proof

`tests/browser/verify-event-sources-bulk-browser.py` is the sixth opt-in browser
layer, and it exists because the bulk-selection controller is JavaScript: a
counter, an indeterminate header checkbox, delegated change handling and a
gated Apply button are not observable from PHP source text.

```bash
python3 tests/browser/verify-event-sources-bulk-browser.py                 # happy path
python3 tests/browser/verify-event-sources-bulk-browser.py --negative-control
```

It seeds four suite-owned probe sources (`brbulk_probe_a..d`), two inactive and
two active, plus one fixture event that references `brbulk_probe_d`, and deletes
all of them at the end. **No real configured source is selected, disabled or
deleted.** It then drives the real admin page and asserts:

- the initial counter (`0 of N selected`, exactly one suffix), unchecked header,
  disabled Apply and disabled action selector, and the `aria-live="polite"`
  status region;
- every row checkbox is associated with `#conexao-bulk-actions-form` through
  `form=`, submits as `bulk_source_ids[]`, and the header checkbox is neither
  named nor inside that form (no nested forms either);
- one/several selections, deselection, Select All, Deselect All, and the header
  checkbox's all/none/indeterminate states;
- `FormData` contains exactly the selected IDs and never the header checkbox,
  and the captured POST body contains the selected IDs only;
- Enable Selected and Disable Selected change **only** the selected sources
  (checked through `wp eval` against the registry option);
- Delete Selected shows a confirmation with the actual count, removes only that
  configuration, keeps the other sources, and leaves the imported event in place;
- no uncaught JavaScript error and no console error.

`--negative-control` serves a mutated `assets/admin.js` with the counter update
removed and requires the counter assertion to go **red**, which is what proves
the suite is measuring the shipped behaviour.

Its browserless halves are blocking: the in-process suite
`wp-content/plugins/conexao-event-importer/tests/test-bulk-actions.php` (action
semantics, validation, notices, capability/nonce) and the Node gate above.

### The bilingual journey browser acceptance

`tests/browser/verify-bilingual-journeys-browser.py` covers what only a rendered
document shows, for **both** languages, on the existing opt-in layer:

```bash
python3 tests/browser/verify-bilingual-journeys-browser.py                  # happy path
python3 tests/browser/verify-bilingual-journeys-browser.py --negative-control
```

It drives six journeys — PT/EN homepage, PT/EN guides archive, PT/EN jobs
landing — at **1440×1000** and **390×844**, and asserts per page: status 200 and
exactly one non-empty `<h1>`; a self-referential `<link rel="canonical">` for
its own language; the correct `pt-BR` / `en` / `x-default` hreflang trio,
identical from both languages; no horizontal overflow; a real card grid on the
archive journeys; and **no uncaught browser error** (a `pageerror`, or an
"Uncaught" console error) during the journey.

It also proves the parts a static check cannot reach:

- **the language switcher is coherent with its own product flag.** The suite
  never assumes the flag's value. When `CONEXAO_LANGUAGE_SWITCHER_ENABLED`
  renders the switcher, its group must hold exactly one `aria-current` item and
  every link must resolve to a real path; when the flag removes it, it must be
  absent from **both** languages. English itself, `/en/` routes, canonical and
  hreflang are asserted regardless of the flag.
- **the filters work.** On the guides and jobs journeys it follows a *real*
  filter link the page renders and requires a changed URL that stays inside the
  same language archive, a rendered heading, and no uncaught error. A pointer
  click is used when the control is painted; a collapsed desktop dropdown falls
  back to the href that same link advertises (never a hand-built URL).
- **keyboard access.** Tab reaches a primary-header control (home) and a card
  link (guides), each matching `:focus-visible` with a painted outline.

`--negative-control` injects a 3000px-wide element, a second `<h1>` and a
language switcher whose only link has an empty `href` into the real page, and
requires the same predicates to go **red** (48 assertions across the 12
journey×viewport combinations). Its browserless halves are blocking: the HTTP
matrices for the same routes and the in-process language suites.

### The frontend performance baseline collector

`tests/browser/verify-frontend-performance-baseline.py` is the measurement
procedure behind [`docs/frontend.md`](frontend.md#measured-performance-baseline-2026-11-28):

```bash
python3 tests/browser/verify-frontend-performance-baseline.py --repeats 5 \
    --out docs/evidence/<date>-frontend-performance/perf-baseline.json
```

Local only (a production host is refused before a socket opens). It records, per
route × viewport × repetition, TTFB, LCP, CLS, an interaction-latency **proxy**
(one scripted theme-toggle activation — not field INP), request count, transfer
bytes and the largest assets, then reports the median. It writes no content.

### What lives where

| Path | Class | In the default runner? |
|---|---|---|
| `tests/acceptance/verify-*-http.py` | `ACCEPTANCE_TEST` | yes, under `--acceptance` |
| `wp-content/*/*/tests/test-*.php` | `DEFAULT_TEST` | yes |
| `tests/browser/verify-*.py` | `BROWSER_TEST` | no — opt-in, run explicitly |
| `tests/browser/verify-bilingual-journeys-browser.py` | `BROWSER_TEST` | no — opt-in; refuses production, exits `2` when the environment is unavailable |
| `tests/browser/verify-frontend-performance-baseline.py` | `BROWSER_TEST` (measurement) | no — opt-in; writes JSON only with `--out`, exits `2` when unavailable |
| `tests/js/test-*.mjs` | `NODE_TEST` | no — opt-in, run explicitly |

---

## Manual, historical and production-only tests

**Not every verification script is a regression suite.** The distinction
matters, and Stage E records it explicitly:

- **Maintained tests** run through the shared runner, one command.
- **Manual tests** need operator choice or an unusual prerequisite. They stay
  documented and are reported by `--list`, but do not run by default. The
  current one is:

  | Suite | Why it is manual |
  |---|---|
  | `conexao-event-runtime/tests/test-plugin-separation.php` | It asserts plugin separation under a *different plugin-activation state* (importer deactivated, then activated). Running it means changing the environment, not testing it. Run it deliberately: `docker compose exec wordpress wp --allow-root plugin deactivate conexao-event-importer`, then `… php …/test-plugin-separation.php no-tooling` (and the `with-tooling` mode with the importer active). |

- **Historical verifiers** (`scripts/stage*-verify.*`, `scripts/c2-*.php`,
  one-off audits and probes) prove a *past* migration or release. They are kept
  intact and are not treated as current regression coverage. A stage
  verification script's existence does **not** mean the runner executes it.

- **Production verifiers** (`scripts/historical/c3-production-http-verify.py`,
  `scripts/historical/c3-production-verify.py`) intentionally target `conexaobr.ie`. They
  are manual operator tools, are never part of CI, and are never redirected
  toward the local site and relabelled as the same test.

---

## Fixtures

Fixtures are development/test-only, live under `tests/fixtures/` (or a
component's `tests/fixtures/`), and are excluded from release ZIPs. The
measured inventory, the size budget and the rules are in
[tests/fixtures/README.md](../tests/fixtures/README.md).

### Fixture dates are derived, never literal

A fixture carrying a hard-coded calendar date is a self-expiring test. On
2026-12-02 the importer's healthy control (`test-source-fetch-failure.php`, whose
synthetic Eventbrite events were dated `2026-12-01`) crossed into the past:
`Conexao_Event_Date_Filter` correctly classified both events as PAST, the engine
recorded them as `skipped`, the run's status moved from `success` to `warning`,
and the only symptom was a bare status assertion — with no transport, parser or
classification defect anywhere. The suite passed on every run before that date
and failed on every run after it.

Two rules follow:

- Derive any date a test's outcome depends on from "now" (for example
  `gmdate( 'Y-m-d', strtotime( '+45 days' ) )`), never from a literal. Assert the
  **consequence** as well as the status: an expired fixture still parses, still
  counts as `found` and still reports no fatal error, so the assertion that
  names the real cause is "no event was skipped".
- A suite whose only write path is a real (non-dry) run must delete the records
  it creates, so a later run in the same database cannot see them as
  `duplicate`/`unchanged` and silently change its own outcome.

---

## CI

`.github/workflows/ci.yml` has independent jobs:

```
                 GitHub Actions
                       |
          +------------+------------+------------+
          |            |            |            |
     static-quality    release-      integration     (all blocking)
   Stage C/D gates    integrity      Docker Compose  (no advisory job,
                     (manifest)     (ephemeral)      no path filters)
                                 |
                        ./scripts/run-tests.sh
                                 |
                  +--------------+--------------+
                  |                             |
            in-process PHP                 HTTP acceptance
```

- `static-quality` is the Stage D job, **unchanged**: `composer validate`,
  `composer install`, `./scripts/lint.sh`, `shellcheck scripts/*.sh`, and the
  non-blocking raw-debt telemetry.
- `integration` is a **required blocking check** on `push`, `pull_request` and
  `workflow_dispatch` under engineering-standard §1.7. The job starts the
  Compose stack, waits for readiness, installs WordPress and pinned Polylang,
  configures `pt`/`en`, activates the required test plugins, builds the
  deterministic synthetic site from the committed fixtures, and runs
  `./scripts/run-tests.sh`.
- The activation step **verifies** what it activated instead of trusting either
  report it can get from WP-CLI. The shared `conexao-translation-rollout` engine
  and the `conexao-en-translation` stage plugin — without which no English stage
  can run — are activated in one ordered call, and then ONE `wp eval` proves, in
  a **normal** WordPress bootstrap, that both plugin files are in
  `active_plugins`, that the engine class and the stage registrar are loaded, and
  that every stage `conexao_en_translation_stage_ids()` declares is registered
  with the engine. The stage list is read from the plugin, never copied into the
  workflow. `scripts/bootstrap-ci-fixtures.php` repeats the assertion as its
  **step 0** and fails before writing anything. A failed English stage is fatal
  **at that stage**.
- The fixture bootstrap disables only the canonical commemorative records marked
  as created by the seed migration. This gives no-event HTTP assertions a
  date-independent baseline without changing the production seeder's enabled
  defaults; authenticated signed-preview checks still exercise every package.
- **`wp plugin activate` and `wp plugin is-active` are NOT evidence.** Both were
  observed lying here, and both lies had the same cause. WP-CLI **3** executes
  every `wp plugin …` command inside a **faked wp-admin request**: it reads
  `wp-admin/admin.php` as text, strips `wp-load.php`, `auth_redirect()` and
  `nocache_headers()`, and `eval()`s the rest at `wp_loaded`, which fires
  `admin_init`. Polylang's activation hook arms a **30-second**
  `pll_activation_redirect` transient, and its wizard then calls
  `wp_safe_redirect()`; WP-CLI aborts the process on a redirect — silently, with
  exit status **0** — before the command runs. For 30 seconds after
  `wp plugin activate polylang`, therefore, every `wp plugin …` command is a
  no-op that reports success: `activate` writes nothing, `is-active` exits 0 for
  an *inactive* plugin, and `list` prints nothing. `wp eval` and `wp eval-file`
  use context `auto`, so they are unaffected and told the truth.
  `scripts/run-polylang-setup.php` now clears that transient and asserts its
  absence — the wizard's own work is what that script performs — and the
  verification above no longer depends on any `wp plugin …` exit status.
  Runs `46925980798` (silent activation: 82 `translation_completeness`
  violations downstream) and `46936383602` (fake-green `is-active`) are the
  recorded incidents.
- **The WP-CLI image is pinned by digest** (`WP_CLI_IMAGE` in the workflow), and
  `tests/scripts/verify-ci-workflow-contract.py` fails if it is not. The floating
  `wordpress:cli` tag was rebuilt 2026-12-01 23:06 UTC moving WP-CLI 2.12.0 →
  3.0.1, which changed CI behaviour with **no repository change**. Current pin:
  `wordpress:cli@sha256:28fe4007…f16a` = WP-CLI 3.0.1. To bump it, pull the tag,
  read `docker run --rm --entrypoint wp <ref> --version`, replace the digest in
  `WP_CLI_IMAGE`, and re-run the gate — never replace it with a floating tag.

- The job was `workflow_dispatch`-only until the content-dependent suites had a
  deterministic synthetic site — previously they either 404'd on page 2 or, worse,
  passed **vacuously** over an empty population. That requirement is now
  satisfied by the committed fixtures, and hosted determinism was proven on two
  consecutive fresh `workflow_dispatch` runs (GitHub Actions runs 36575383129
  and 36579787054, branch `i18n`). The requirement itself is unchanged and
  still binding: **never** satisfy
  determinism by weakening assertions or committing a database dump.
- This is a blocking integration job with ordinary CI failure semantics. It is
  not perfect and not immune to infrastructure failure — a red runner, a slow
  image pull or a flaky network fails the run as any CI job would.
- The integration database is **ephemeral** (`docker compose down -v` on
  cleanup). No developer's volume is reused and no database data is committed.
- No secrets, no write permissions, no `pull_request_target`, no
  `continue-on-error` on the test step, and no production host anywhere.

---

## Adding to the harness

- A new in-process test is just a correctly named file in a component's
  `tests/` directory — the runner discovers it automatically.
- A new acceptance area is a `verify-<area>-http.py` plus its matrix file.
- A new assertion goes into `tests/lib/assertions.php`, not into a suite.

Do not maintain a hand-written list of suite files anywhere: discovery is
convention-based, and CI calls the same command you do.

---


| `wp-content/plugins/conexao-event-runtime/tests/test-plugin-separation.php` | `MANUAL_TEST` | no — see below |
| `scripts/stage*-verify.*`, `scripts/c2-*.php` | `HISTORICAL_VERIFICATION` / `DIAGNOSTIC` | no |
| `scripts/historical/c3-production-*.py` | `PRODUCTION_ONLY` | never |
| `tests/scripts/verify-*.py` | `SCRIPT_CONTRACT` | yes — blocking |
| `tests/scripts/verify-release-integrity.py` | `SCRIPT_CONTRACT` (Stage J) | yes — blocking, also its own CI job |
| `tests/scripts/verify-agent-governance.py` | `SCRIPT_CONTRACT` (Stage K) | yes — blocking; the agent-governance contract |
| `tests/acceptance/verify-release-http.py` | `HTTP_ACCEPTANCE` (Stage J) | yes — blocking; runs the release smoke matrix |
| `tests/scripts/verify-cache-key-scoping.py` | `SCRIPT_CONTRACT` (Stage L) | yes — blocking; static half of the cache-scoping invariant |
| `tests/scripts/verify-documentation-drift.py` | `SCRIPT_CONTRACT` (Stage L) | yes — blocking; documentation drift |
| `tests/scripts/verify-i18n-freshness.py` | `SCRIPT_CONTRACT` (Stage L) | yes — blocking; i18n catalogue freshness |
| `tests/scripts/verify-stage7-commissioning.py` | `SCRIPT_CONTRACT` (Stage 7) | yes — blocking; the Stage 6 **supersession contract**: exactly **1** approved admin-post endpoint **by exact action name**, registered once, in one approved file, and **0** forbidden entry surfaces / **0** webhooks. The pre-existing apply-capable engine endpoint is declared, not ignored. |
| `tests/scripts/verify-stage10-batch-boundary.py` | `SCRIPT_CONTRACT` (Stage 10) | yes — blocking; **injected-negative structural proofs for the Stage 10 batch layer**. Each case injects a REAL violation into a THROWAWAY copy of the repository and asserts the control-plane gate exits non-zero: the one-batch default raised, a mutation token added to a batch file, a loop added to the executor, the executor's own guards removed, the expansion gate made permissive, an unnamed batch file, and a batch admin endpoint. The clean state is asserted to pass FIRST, because a proof that passes because the baseline is already red proves nothing. **20 proofs, 0 missed**; four were missed on the first run and each exposed a genuinely missing gate assertion. |
| `tests/scripts/verify-stage8-control-plane.py` | `SCRIPT_CONTRACT` (Stage 8) | yes — blocking; **one production translation-mutation control plane**. Exactly **2** admin-post endpoints exist across `conexao-translation-rollout` + `conexao-translation-automation` (the approved proof entry + the closed legacy one, both by exact resolved action name and owning file). The closed legacy handler may contain no `call_user_func` / `run_callback` / `Engine::` reference, read no superglobal, and carry no apply/remove vocabulary. The approved entry file may not reach a stage `run_callback` or the engine directly. Ordering of lock → F7 → approval → snapshot-persist → `'dry_run' => false` is asserted on real call sites, and the engine core digest is re-pinned. | **STAGE 10 EXTENSION (no new gate, no new inventory):** a new section asserts the batch control plane in this same registry — every shipped batch file is named here, no batch file can reach a mutation path (`Rollout_Engine::`, `wp_insert_post`, `wp_update_post`, `wp_delete_post`, `delete_post_meta`, `pll_*`), the batch layer registers **no** admin-post endpoint, the explicitly-empty `BATCH_CONTROL_SURFACES` registry stays empty and fails closed on an undeclared batch endpoint, `MAX_PRODUCTION_BATCHES_PER_INVOCATION` is exactly `1`, the executor contains no loop construct and exactly one orchestrator call site and re-asserts the one-batch guard, the approval re-verification, the emergency stop, the abort and the plan-scope assertion, and the expansion gate still requires a verified predecessor, still derives eligibility from the unmet list and still requires all seven evidence keys. Gate total 90 -> **141**.
| `tests/scripts/verify-stage14-secret-scan.py` | `SCRIPT_CONTRACT` (Stage 14) | yes — blocking; **the hardened secret-scan contract**. The PHP runtime boundary and this gate enforce the SAME canonical corpus (`tests/fixtures/secret-scan-corpus.json`, 27 cases), and the gate asserts the two agree case-for-case, so agreement is **checked** rather than maintained twice; when the PHP side cannot run (no local WordPress) the conformance case is reported **unproven**, not passed. Negative: 11 real secret shapes (provider keys incl. `proj-`/`svcacct-`/`admin-`/`or-` variants, four PEM private-key forms, bearer/basic `Authorization` in header, PHP-array and JSON form, and the pre-existing four-group application password) are **refused**, not merely absent. Positive: 16 legitimate values (CSS colours and `rgb()`, SHA-256/MD5 digests, a UUID, version and semver strings, public and provider URLs, ordinary source code, authorization PROSE, a test NAME, credential/private-key prose, a stage slug and a run ID) are **not** false positives. Redaction: a finding reports category, location, reason and `redacted`, and the absence of the value, a prefix, a suffix, a middle slice, the length, SHA-256, SHA-1 and base64 is asserted. Containers: a secret is found in a nested array, an exception message, a provider result, audit metadata, release metadata, an environment-derived structure, a list element and a bare string. Artifacts: the same rules run over the source tree, the ten production ZIPs, the release record and the generated evidence; **no exemption applies inside a ZIP**; `--build` builds twice and requires byte-identical artifacts. **The allowlist is asserted, not trusted**: an exemption needs BOTH a declared literal AND a `tests/` location, the match is by substring in one direction only, and every declared fixture must be used and must appear only under `tests/`. **Fail-closed is proven by execution**: a real key injected into shipped plugin source turns the gate red naming the file and category, never the value. The four-group shape is deliberately NOT a text rule — it matches English prose — and applies only to structured payload values, where it stays exactly as strict as Stage 2 made it. 323 passed, 0 failed; **344 passed, 0 failed** with `--build`. |
| `tests/scripts/verify-stage13-commissioning-readiness.py` | `SCRIPT_CONTRACT` (Stage 13) | yes — blocking; **the commissioning-readiness contract**. The eighteen-entry prerequisite registry is COMPLETE (exact count, no duplicate IDs, every required entry has a callable validator, and the mapping onto Stage 12's eighteen prerequisites is **total**); readiness is **derived**, never assigned (no `ready = True`, no `auto_ready`, no client input); the report passes `assert_no_secrets()` and **seven injected secrets are proven refused**; the engine and preflight contain **no** production-write, provider, apply or commissioning capability (42 forbidden tokens scanned on code with comments and string literals stripped, so the scan tests capability rather than spelling); installation, provider-call and apply authorization are **independent** across all nine ordered pairs, and a wrong-`type` object is refused rather than coerced; the eight Stage 10 batch ceilings are checked against the **actual** configured limits with a missing limit failing closed; the emergency stop is asserted fail-closed and immovable from a request; the control plane is asserted `DECLARED`; the runbook is asserted generated from the registry. **44 injected-negative proofs, 0 missed** — the positive control is asserted at the gate's CEILING **first**, because a proof against an already-red baseline proves nothing. **These proofs found four real gate defects** (an unchecked `SERVER_CEILING_BATCH_RECORDS`, a `structural-only` mode inheriting the parent's failures, a capability scan a rename could evade, and a secret scanner firing on legitimate code). **STAGE 17 EXTENSION:** permanent AUTOMATIC commissioning is retired, so the status model gains `RETIRED`, the fully-evidenced positive control now asserts `RETIRED` **and** that every prerequisite still reached `READY` on its own merits (retiring the aggregate must not skip the evaluation), and the runbook is the ten-step MANUAL workflow. Two proofs asserted a specific aggregate status and were rewritten to assert the underlying property instead — digest drift must still be **detected and named in `failed_invariants`**, and client input must still not clear the emergency stop. 808 passed, 0 failed. |
| `tests/scripts/verify-stage17-retirement.py` | `SCRIPT_CONTRACT` (Stage 17) | yes — blocking; **the retirement contract**. Proves the retired architecture cannot silently return: the Stage 16 broker class, its tokens and its test are **absent**; the wake-up `Hooks` class and its suite are **absent**; no shipped file registers `save_post` / `before_delete_post` / `wp_trash_post` / `untrashed_post` / `set_object_terms`; no cron API is used; the `hook`/`scheduled` audit kinds are gone while `manual`/`admin_proof` remain; the plugin bootstraps **exactly one** registered surface (the manual admin trigger) and still does **not** register the batch-control endpoint; there is no anonymous, REST, AJAX or webhook surface; and the provider is invoked only from the manual control plane. Positively: the manual endpoint still exists with `manage_options`, nonce, POST-only and `MODE_PROOF`-only, reaches the engine through its `run_callback` contract and its Stage 11 `narrow_manifest` exact-scope method, and no shipped file calls `Engine::run()` directly. Every safety class is still shipped and still loaded; every behavioural suite that proves a safety property must still EXIST (so deleting coverage fails the gate); the engine digest is re-pinned and the Model A suite still asserts approved/planned/executed. Credential negatives: no provider-key shape in shipped code, docs or evidence, and no class declares an option that could persist a credential. Readiness: `AUTOMATIC_TRANSLATION_RETIRED` is true, the aggregate is `RETIRED`, commissioning is never permitted, **and an integrity failure is still surfaced under retirement**. **9 injected mutations, every one failed closed**; two of them exposed real defects in this gate (a single-quote-only hook pattern, and a scanner that blanked string literals and so could not see a hook name at all) which were fixed rather than documented away. 110 passed, 0 failed. |
| `tests/scripts/verify-stage18-operator-runbook.py` | `SCRIPT_CONTRACT` (Stage 18) | yes — blocking; **the manual operator runbook is true**. Treats `docs/translation-manual-operator-runbook.md` as a contract and checks it against the code it describes rather than against prose. Positively: the runbook exists, is linked from `docs/README.md` and from the automation plugin doc, and carries the `_Last verified:` marker; all eleven lifecycle stages and all eight required sections are present; the retired architecture (broker, cron, webhook) is not offered as a live option. **The stage list is read from the source**, both directions: every stage on `Orchestrator::allowed_stages()` must be documented, and every `` `en-*` `` stage the runbook names must really be allowlisted, so the document cannot drift from the control plane in either direction; the deliberately non-automatable `job` stage must be called out. All **twelve** retained safety controls are documented. **Every metric the runbook promises is checked to have a real producer** (`gate.eligible_public_pt`, `gate.pt_drift`, `scope.approved_count`, `scope.executed_count`, `provider_calls`, `mutation_occurred`), so the runbook cannot promise a number nobody can produce. Secrets: no credential shape in the document, the real `CREDENTIAL_ENV` name is present, and all **eight** forbidden storage locations must appear **inside** the prohibition block (a list of locations with the instruction removed fails). Honesty: WordPress.com Personal's lack of server-side environment variables is stated, and the disproven workarounds (Personal env vars, key in options, WP-CLI, SSH) are all absent; apply being uncommissioned is asserted positively; production work is pointed at `wp-production-operations`. The behavioural suites the runbook relies on must still EXIST, the named admin screen must really be registered, and the retirement flag must still be present. **15 injected mutations, every one failed closed**; two exposed real defects in this gate (a forbidden-location check that passed on an unrelated "never" in the same block, and an apply-status check satisfied by a *different* sentence) which were fixed rather than documented away. 111 passed, 0 failed. |
| `wp-content/plugins/conexao-translation-automation/tests/test-manual-translation-workflow.php` | `MANUAL_TEST` (Stage 17) | yes — blocking; **the RETAINED manual workflow, end to end**. Drives the real sequence — manual request → inventory → manifest → dry-run → snapshot → approval → explicit apply → verify → idempotence — through the **existing** shared engine with the repository's own in-memory adapter, so no second engine is built. Proves the manual endpoint accepts an authenticated + `manage_options` + nonced request and refuses each missing gate individually, that `mode=apply` is refused, that the dry run writes nothing, that `approved == planned == executed` and that the ACTUAL mutation set has no extras, that a second apply creates and updates nothing, and that PT content, PT language and PT identity are unchanged. Fails closed on a colliding `en_slug`, on PT drift and on an unknown mode or stage. Asserts the provider refuses with no credential supplied, that the credential is named by a public constant and read from the environment, and that no shipped class declares an option able to persist a credential. **Stage 18 extension:** a fifth section proves **every metric the operator runbook promises is a real field of a real run** — `records considered`, `records eligible`, `records planned`, `records approved`, `records executed`, `mutations`, `verification result`, `idempotence result`, `PT drift` — read out of the engine report rather than asserted from source, that `approved_count == executed_count` on an actual run, that the gate turns FAIL on a missing EN record and on PT drift alone, that the result contract surfaces the engine verdict verbatim, and that a proof-mode result can never claim a mutation. **No real provider call is made and none is fabricated.** 66 passed, 0 failed. |
| `tests/scripts/verify-stage8-release-consistency.py` | `SCRIPT_CONTRACT` (Stage 8) | yes — blocking; **release metadata equals source**. Asserts plugin header == `dist/release.json` == the version read from **inside** the built ZIP, for every buildable component, plus `Requires Plugins` == `plugins.json` dependencies. Carries the Stage 7 stale-`release.json` finding (automation `0.2.0` vs header `0.3.0`) as a permanent regression assertion. |
| `wp-content/plugins/conexao-translation-rollout/tests/test-legacy-apply-endpoint-closure.php` | `MANUAL_TEST` (Stage 8) | yes — blocking; proves the closed endpoint refuses every request shape (anonymous, no capability, `apply`, `remove`, `preview`, missing/invalid mode, malformed stage, alternate parameter names, GET) **and** that the engine `run_callback` is invoked **zero** times across all of them |
| `wp-content/themes/conexao-br-irlanda/tests/test-taxonomy-policy.php` | `PERMANENT_INVARIANT` (Stage L) | yes — blocking; §6.3 taxonomy policy |
| `wp-content/themes/conexao-br-irlanda/tests/test-translation-completeness.php` | `PERMANENT_INVARIANT` (Stage L) | yes — blocking; §6.1 completeness |
| `wp-content/themes/conexao-br-irlanda/tests/test-cache-language-scoping.php` | `PERMANENT_INVARIANT` (Stage L) | yes — blocking; §6.1 cache scoping |
| `wp-content/themes/conexao-br-irlanda/tests/test-redirect-precedence.php` | `PERMANENT_INVARIANT` (Stage L) | yes — blocking; §6.3 redirect precedence |

## PHP Suite Classifications (Phase 2)
The 167 in-process PHP test suites are classified into three categories:
### PARALLEL (70 suites)
Proven read-only: no wp_insert_post, no update_option, no taxonomy changes, no shared cache writes.
These suites may execute concurrently via the CONEXAO_TEST_WORKERS worker pool.

### SERIAL (96 suites)
Shared-state writes or not yet reviewed.
Isolated-write suites may be promoted to PARALLEL after verification.
Shared-state mutations must remain SERIAL.

Translation-automation suites that acquire or release the shared, site-wide
`Lock::OPTION` are classified SERIAL in `scripts/run-tests.sh`. Parallel
execution can make a lock-owning suite observe another suite's valid live lock;
tests must not clear an unknown owner to compensate.
### MANUAL (1 suite)
Documented special handling, never run by default.
test-plugin-separation.php requires deliberate plugin-activation change.
*Counting method: suites classified as MANUAL in `scripts/run-tests.sh --list`, excluding the section header line.*

_Last verified: 2026-12-03 by the PR #16 translation lock-test isolation fix (the runner classifications and shared-lock rationale checked against `scripts/run-tests.sh`)_
