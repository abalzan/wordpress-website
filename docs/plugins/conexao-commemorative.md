# Conexão BR Irlanda — Commemorative Events

<!-- BEGIN GENERATED PLUGIN REGISTRY: plugin lifecycle metadata -->
| | |
|---|---|
| **Status** | active |
| **Class** | platform |
| **Production** | yes |
| **Build** | yes |
| **Compose mount** | yes |
| **Dependencies** | `conexao-data-model` |
| **Version** | 1.2.0 (authoritative source: `wp-content/plugins/conexao-commemorative/conexao-commemorative.php` header) |
| **Registry** | [`plugins.json`](../../plugins.json) |

> **Production platform plugin.** Part of the production steady state.
<!-- END GENERATED PLUGIN REGISTRY: plugin lifecycle metadata -->

The theme-independent scheduling and activation engine for commemorative
experiences (Halloween, Christmas, New Year, …). It owns **when** an event is
displayed and **which** event wins; it never renders anything and never knows a
template, an asset or a holiday name.

This page and [`docs/commemorative-events.md`](../commemorative-events.md) are
the authoritative reference: this page owns the engine's contract, the
presentation system is owned by `docs/commemorative-events.md`.

## Responsibilities

| Owns | Never does |
|---|---|
| window resolution (four rule types, inclusive boundaries, 31 December wrap), the injected clock and the occurrence-year identity (§4) | render markup, templates, CSS or JS |
| eligibility (published → enabled → in window → known package), ranking (`_ce_year_precedence`, `_ce_priority`, `_ce_event_key`) and the reason for every non-display (§6) | compute or detect date collisions between events (§5.7) |
| signed, capability-gated administrator preview and its cache bypass (§5.4) | activate anything for the public |
| targeted cache invalidation, the armed activation boundary and its re-arm chain (§4.6) | flush a global object cache or sweep expired transients |
| the event record reader (canonical PT configuration + per-language content, §3.6) | own the field schema (that is `conexao-data-model`) |

## Public contract (theme-independent)

| Symbol | Purpose |
|---|---|
| `conexao_commemorative_active( $now = null )` | the selected event as a `Conexao_Commemorative_Event`, or `null` |
| `conexao_commemorative_is_active( $now = null )` | whether an experience is displayed for this request |
| `conexao_commemorative_resolution( $now = null )` | winner, superseded rows, occurrence year, preferred-flag conflicts |
| `conexao_commemorative_preview_event()` / `conexao_commemorative_is_preview()` | the authorised preview record / flag |
| `conexao_commemorative_next_boundary()` | the armed boundary (`timestamp`, `datetime`, `event_key`, `type`) |
| `conexao_commemorative_presentations()` | the registered experience packages |
| `conexao_commemorative_admin_overview( $post_id )` | computed window/eligibility/reason for one record |
| `conexao_commemorative_reason_label()` | the human-readable reason |
| filter `conexao_commemorative_presentations` | the theme-owned package registry (§7.4) |
| action `conexao_commemorative_purge_caches` | host/CDN purge hook, fired once per targeted purge |

The engine reads locale only through `conexao_current_locale()` when the theme
provides it, and falls back to `get_locale()` otherwise.

## Scheduling rules (§4)

| Rule | Resolves | Input |
|---|---|---|
| `fixed_annual` | an annual `MM-DD` occurrence minus the lead-in | `_ce_date`, `_ce_lead_in_days` |
| `variable_annual` | a computed occurrence (Gregorian Easter) minus the lead-in | `_ce_variable`, `_ce_lead_in_days` |
| `one_off` | exactly the stored date; never adjacent years | `_ce_one_off_date`, `_ce_lead_in_days` |
| `window` | an explicit `MM-DD → MM-DD` window, which may wrap across 31 December | `_ce_window_start`, `_ce_window_end` |

Windows are inclusive at `00:00:00` and `23:59:59` in `wp_timezone()`. The clock
is injected in every public method, so no scheduling test depends on the real
date. `02-29` is rejected at save time because it only exists in leap years.

**Occurrence year.** The key for the manual preference is the occurrence year,
never `$now->format('Y')`: the occurrence's calendar year for the annual rules,
the stored date's year for `one_off`, the window year for a non-wrapping
`window`, and the **year in which the window ends** for a wrapping window. New
Year `12-26 → 01-01` is therefore occurrence year 2027 for the whole window
2026-12-26 → 2027-01-01.

## Resolution order (§6)

1. `post_status === 'publish'`;
2. `_ce_enabled === true`;
3. the resolved window contains the clock;
4. `_ce_presentation` names a registered package (when a registry is loaded);
5. `_ce_year_precedence[occurrence_year].preferred` ranks ahead of unmarked events;
6. `_ce_priority` descending;
7. `_ce_event_key` ascending.

Each non-selected eligible event is recorded as `superseded by "<event_key>"`
(with `manual preference` when that flag decided the ordering). The engine
selects **at most one** event package per request.

## Cache and the activation boundary (§4.6)

- One single event is armed at the earliest upcoming window start or end;
  arming never stacks.
- A per-request due check purges when the stored boundary has passed. This is
  the **honest Option B** guarantee: "at the first PHP request after the
  boundary, or within the verified cache TTL — whichever is sooner". Exact
  boundary activation (Option A) requires a confirmed independent scheduler
  **and** a confirmed host purge, neither of which can be verified from this
  repository.
- A purge is **targeted**: this plugin's own transients (in every language), its
  object-cache group, and the `conexao_commemorative_purge_caches` action. It
  never calls `wp_cache_flush()` or `delete_expired_transients()`.
- **What is actually effective here (L8).** The engine memoises its resolution
  per request, so the two transients the purge deletes
  (`conexao_commemorative_active` / `…_evaluated`) are not written by this
  version: that part is a **no-op**. The host action
  `conexao_commemorative_purge_caches` has **no listener in this repository** —
  the host/CDN integration lives in the WordPress.com serving layer, not here.
  The honest consequence: the Option B guarantee rests on (a) the per-request
  due check and (b) a host listener that this repository cannot implement or
  verify. Production confirmation of both is a separately authorised activity.
- Every purge re-arms the next boundary, so the chain is never left unarmed.
- A short-lived lock (object-cache `add()` when a persistent cache exists,
  otherwise an auto-expiring option) guarantees at most one purge per boundary.

| Change | Invalidates the cache | Re-arms the boundary |
|---|---|---|
| `_ce_priority` | yes | **no** |
| `_ce_year_precedence` | yes | **no** |
| `_ce_enabled` | yes | **yes** |
| any scheduling key (`_ce_rule`, `_ce_date`, `_ce_variable`, `_ce_one_off_date`, `_ce_window_start`, `_ce_window_end`, `_ce_lead_in_days`, cleared values) | yes | **yes** |
| `save_post_commemorative_event` (priority 999, after every other writer) | yes | yes |
| `transition_post_status` (publish / unpublish / trash) | yes | yes |
| `deleted_post` (permanent deletion, after removal) | yes | yes |

## Administrator preview (§5.4)

`?conexao_preview=<event_key>&_wpnonce=…&_ce_ts=…` is honoured only when **all**
hold: the user is logged in, has `manage_options`, has `edit_post` on the
canonical record, and presents a valid nonce for that `event_key`. Failures are
silent. An honoured preview defines `DONOTCACHEPAGE`, sends
`Cache-Control: no-store, private` plus `nocache_headers()`, and the theme prints
a non-dismissible `data-preview` banner. Nothing is persisted. The link works for
published, disabled, draft and out-of-window events and in both languages.

## Tests

`wp-content/plugins/conexao-commemorative/tests/test-*.php`, discovered by
convention and executed by `./scripts/run-tests.sh`:

| Suite | Proves |
|---|---|
| `test-commemorative-schedule.php` | the §9.2 scheduling rows with an injected clock, including New Year, the wrap, one-off and Easter |
| `test-commemorative-resolution.php` | eligibility, priority, `_ce_event_key` tie-breaks, manual-precedence scope and ties, reasons |
| `test-commemorative-cache-boundary.php` | targeted invalidation, re-arm rules, lifecycle hooks, re-arm chain, lock, idempotence, language scoping |
| `test-commemorative-admin.php` | the columns/overview for the next occurrence year, the precedence write/clear path, warnings |
| `test-commemorative-preview.php` | the conjunctive authorisation matrix and the no-persistence guarantee |
| `test-commemorative-migration.php` | idempotent dry-run-first seed, EN identity split, no resurrection of a deleted event |
| `test-commemorative-seed-admin.php` | production seed screen: report counts, snapshot shape, capability+nonce refusal, idempotent apply |
| `test-commemorative-landing-admin.php` | production landing-page seed screen for Christmas and New Year: package definitions and slugs, unknown-package fail-closed behavior, read-only plan/snapshot and idempotent apply, capability+nonce refusal |

## Production seed screen (Tools → Commemorative Events Seed)

Production is WordPress.com (no CLI/DB, CPT REST-closed), so the local CLI
seed cannot run there. `Conexao_Commemorative_Seed_Admin` is the production
counterpart: a `manage_options` + nonce Tools screen that wraps the existing
`Conexao_Commemorative_Migration::plan()` / `::apply()` without copying it.
Preview is a zero-write dry run (create/skip/conflicts, presentation
readiness, schedule validity); Snapshot downloads every existing record +
`_ce_*` meta as JSON (save it outside the web root before applying); Apply
creates missing PT + linked EN records only, records created IDs in
`conexao_commemorative_seed_runs` (the rollback source — delete exactly
those IDs to roll back), and re-arms the cache boundary. Existing records
are never updated or deleted.

## Commemorative landing-page seed screen (Tools → Commemorative Landing Pages Seed)

`Conexao_Commemorative_Landing_Admin` is the production counterpart of the
local-only `scripts/seed-commemorative-landing-pages.php`: the same
`manage_options` + per-action nonce pattern, with an explicit package selector
for Christmas (`/natal/` + `/en/christmas/`) or New Year (`/ano-novo/` +
`/en/new-year/`). Each pair uses `page-commemorative-landing.php`, the matching
`_ce_landing_package` value and a Polylang translation link. The package
definitions live in the class (`definitions($package)`) as the single source;
the local script keeps a fallback copy for installs where the plugin is
inactive. Preview is a zero-write dry run (create/skip/conflict per
language); Snapshot downloads the current page state as JSON; Apply creates
missing pages only — an existing non-opt-in page at a landing slug is a
conflict and apply refuses — records created IDs and package in
`conexao_commemorative_landing_runs` (the rollback source), and links the
Polylang pair. Existing pages are never updated, converted or deleted.

## Stage scope

Stages 0–3 of the r10 roadmap are implemented: data model, scheduling engine,
event records + administration + seed migration, and secure preview + cache
handling.

**Stages 4–6 (2026-11-06) completed the presentation half without changing the
engine's scheduling rules.** The plugin still renders no markup and knows no
holiday; the theme owns the registry, the dispatcher, the placements and the assets
(see [`docs/commemorative-events.md`](../commemorative-events.md)). Two plugin
changes were required by real defects found while wiring the presentation up, and
both are minimal and covered by regression tests:

1. **`conexao_commemorative_active()` built the value object from the wrong array.**
   A live resolution returns the winner's *evaluation row* while an authorised
   preview returns the *normalised event itself*. Passing the raw array through
   meant (a) a live event emitted `Undefined array key "id"` warnings and silently
   lost every localised `_ce_heading` / `_ce_subheading` / `_ce_cta_*` value, and
   (b) a preview produced an EMPTY event object (`presentation === ''`), so no
   placement could ever render. The accessor now unwraps the row, resolves the
   content from the normalised event and rebuilds the evaluation row for the value
   object (including the occurrence year, for the dismissal key).
   *Proof:* `test-commemorative-presentation-dispatch.php` plus the authenticated
   preview rows of `tests/acceptance/verify-commemorative-http.py`.
2. **The CPT was readable through REST.** `register_post_type()` declared
   `show_in_rest => true`, so `GET /wp-json/wp/v2/commemorative_event` returned
   every record to an unauthenticated caller — a breach of r10 §3.7/§9.8. It is now
   `show_in_rest => false`, the route no longer exists (404), and the permanent gate
   `commemorative_cpt_privacy` asserts it. The wp-admin surface is unaffected.

### Deliberate deviation from r10 §3.2/§3.7: no REST surface at all

r10 §3.2/§3.7 **proposed** `show_in_rest => true` with explicit unauthenticated
*and* authenticated REST-read tests (§9.8). The implementation deliberately goes
further: the CPT and every `_ce_*` meta key are `show_in_rest => false`, so the
REST route is **absent** (404) rather than permission-gated. Rationale: the records
are admin-only configuration that is edited through the classic editor, nothing
public or mobile consumes them, and an absent route cannot be mis-configured into
an exposure. Consequences that must be recorded rather than silently dropped:

- r10 §9.8's "a user with the CPT capability can read what the editor needs" REST
  row is **not applicable** — there is no route to authenticate against.
- An unauthenticated `GET /wp-json/wp/v2/commemorative_event` returns **404**, and
  that is asserted by the acceptance matrix (`pt-cpt-rest-is-locked`) and by
  `commemorative_cpt_privacy`.
- Re-enabling REST would be an architecture change requiring the authenticated
  permission test r10 §9.8 specifies. It is not to be re-enabled to make the
  documentation match the original proposal.

The theme's legacy `inc/occasion.php` keeps working for non-presentation callers;
the commemorative presentation no longer reads it. Its date methods gained an
optional injected clock (`is_active( $now = null )`) so the Halloween regression
suite is date-independent, as r10 §9.1 requires.

## Theme independence

The plugin is **fully theme-independent**. It has no direct dependencies on the
`conexao-br-irlanda` theme or any specific WordPress theme.

### Verified capabilities without a theme

| Capability | Works without theme |
|---|---|
| Plugin initialization | ✅ |
| Event record persistence | ✅ |
| Event creation and editing | ✅ |
| Event dates (all rule types) | ✅ |
| Recurring schedules | ✅ |
| Fixed annual events | ✅ |
| Variable annual events (Easter) | ✅ |
| Event translations | ✅ |
| Event activation and expiration | ✅ |
| Event priority | ✅ |
| Scheduling and resolution | ✅ |
| Event administration | ✅ |
| Preview and validation | ✅ |
| Cache management | ✅ |
| Public event data interface | ✅ |

### Tested with alternative themes

- **Twenty Twenty-Five** (default WordPress theme): All plugin functionality works. No commemorative presentations render (expected — the theme doesn't register packages).

### Architectural regression test

`test-commemorative-theme-independence.php` protects against:
- Direct theme slug references
- Theme directory functions (`get_template_directory()`, etc.)
- Theme constants (`CONEXAO_THEME_*`)
- Theme-specific functions (`conexao_asset_version`, etc.)

Run with: `./scripts/run-tests.sh --only conexao-commemorative`

_Last verified: 2026-12-13 by the New Year signature experience change (the landing seed screen now documents its package selector and both PT/EN page pairs)_
