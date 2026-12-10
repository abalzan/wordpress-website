# Plan — Populate production commemorative events (admin-screen seed)

| | |
|---|---|
| **Task title** | Transfer the six canonical commemorative-event records into production (WordPress.com Personal) via a new wp-admin importer |
| **Date** | 2026-12-10 |
| **Author / agent** | AI agent (Copilot SDK in VS Code) |
| **Branch** | `feature/modern-editorial-redesign` |
| **Repository baseline (starting SHA)** | `99b4b3c4ffbe8197d26b460f544e6eed7e96bcfa` |
| **Applicable skill(s)** | `wp-repository`, `wp-commemorative-event`, `wp-add-admin-screen`, `wp-content-change`, `wp-production-operations`, `wp-security-review`, `wp-testing` |
| **Plan status** | approved (user confirmed scope/method/backup 2026-12-10) |

## 1. Scope

Production (`https://conexaobr.ie`) shows zero `commemorative_event` records.
Create the six canonical records defined by
`Conexao_Commemorative_Migration::definitions()` — `christmas`, `halloween`,
`new_year`, `st_patricks_day`, `valentines_day`, `easter` — each with its
linked EN translation, by adding a capability+nonce wp-admin screen to
`conexao-commemorative` that wraps the existing `Migration::plan()` /
`Migration::apply()` (dry-run default, create-missing-only, idempotent),
plus a pre-write JSON snapshot download and a post-apply verification view.
Deploy the updated plugin ZIP to production, run Preview → snapshot →
Apply in wp-admin, purge caches via the existing mechanism, and verify.

## 2. Explicit non-goals

- No records for `dia_dos_namorados`, `mothering_sunday`, `dia_das_maes`
  (implemented packages, no seed definition — user chose scope A).
- No records/packages for planned `carnival`, `festa_junina`,
  `brazil_independence`; no new package, route, CPT, meta key or rule.
- No REST exposure of the CPT/meta (deliberate §3.7 deviation stands).
- No raw SQL, no database import, no deletion/update of existing records.
- No landing pages; no theme changes; no Christmas/presentation changes.
- No full SQL dump (unavailable on WordPress.com Personal; user accepted
  JSON snapshot + WordPress.com Export).

## 3. Relevant authoritative documents

`AGENTS.md`; `docs/engineering-standard.md` §0/§4.2/§5.2;
`docs/commemorative-events.md`; `docs/plugins/conexao-commemorative.md`;
`docs/commemorative-content.md`; `docs/content-model.md`;
`docs/releases.md` (production constraints); `docs/deployment.md`;
`docs/testing.md`; `scripts/README.md` (seed script entry).

## 3a. Skill workflow

| | |
|---|---|
| **Skill** | `wp-add-admin-screen` + `wp-content-change` + `wp-production-operations` |
| **Its preconditions** | Explicit production authorisation (given); read-only production audit first (done); plan exists (this file) |
| **Its guardrails that bind this task** | Capability + nonce on every write; dry-run preview before apply; snapshot before write; idempotent apply; numeric gate; no CLI/DB path to production |
| **Its verification commands** | `./scripts/run-tests.sh --only conexao-commemorative --php`, `./scripts/run-tests.sh --scripts`, `./scripts/lint.sh`, `python3 scripts/verify-deploy.py --site https://conexaobr.ie` |
| **Its evidence location** | `docs/evidence/2026-12-10-commemorative-production-seed/` |

## 4. Current-state findings (verified 2026-12-10)

- Repo HEAD `99b4b3c`; clean tree at start.
- `Migration::definitions()` = 6 events (see manifest evidence). All six
  presentations are `implemented` in the theme registry; `mothers_day` is
  also implemented but has no seed definition.
- `scripts/seed-commemorative-events.php` is `production_capable: false`,
  local-only (needs WP-CLI-style PHP execution). Production has no CLI.
- CPT `commemorative_event` is `show_in_rest: false` (data-model) — REST
  returns 404 for the collection; no REST write path exists by design.
- Production audit (read-only REST with `.env` Application Password):
  `https://conexaobr.ie`, name "Conexão BR", theme `conexao-br-irlanda`
  1.1.0 active, `conexao-commemorative` 1.0.0 + `conexao-data-model` 1.8.1
  active — versions identical to repo. Polylang: `pt` (pt_BR, default) +
  `en` (en_US). Deviations from steady state: `conexao-translation-automation`
  inactive (0.6.0 installed), `conexao-event-importer` +
  `conexao-leisure-migration` active (local-only tooling) — recorded, not
  touched by this task.
- Production commemorative count: 0 (user dashboard + no REST route;
  confirmed in wp-admin during execution).
- Local Docker DB has the 6 PT+EN pairs seeded; local dry-run reports
  `create=0, skip=6` (idempotence proof).

## 5. Proposed approach

**Chosen:** new `Conexao_Commemorative_Seed_Admin` class in
`conexao-commemorative` (Tools → "Commemorative Events Seed"), capability
`manage_options`, `admin_post_` handlers with `check_admin_referer`:

1. **Preview** (GET render + POST dry-run): shows `Migration::plan()`
   buckets, per-event presentation readiness (registered + `implemented`
   status via the theme filter), schedule validity (via
   `Schedule::next_window()`), and conflicts. Zero writes.
2. **Snapshot download** (POST): streams JSON of every existing
   `commemorative_event` record + all `_ce_*` meta + seeded-keys option,
   generated before apply; operator saves it outside the web root.
3. **Apply** (POST, separate nonce): re-plans, refuses if conflicts exist,
   calls `Migration::apply(false, true)`, records created IDs/keys in an
   option (`conexao_commemorative_seed_runs`) for audit/rollback, then
   `Repository::reset_cache()` + `Cache::invalidate('seed_apply')` +
   `Cache::arm()` (the same calls `Migration::apply()` already makes).
4. **Verify view**: re-plans (expect `create=0`), lists each record's
   key/title/presentation/rule/window/enabled via
   `conexao_commemorative_admin_overview()`, and simulates resolver
   eligibility at fixed future dates (read-only).

Rejected: browser-driving the admin-UX editor 12 times (fragile, bypasses
the seeded-keys guard, no snapshot); opening REST (reverses §3.7);
a one-off mu-plugin (unreviewed, no tests, left-behind risk).

## 6. Files expected to change

| Path | Change | Why |
|---|---|---|
| `wp-content/plugins/conexao-commemorative/includes/class-conexao-commemorative-seed-admin.php` | New admin screen class | Production-operable importer (§0.12) |
| `wp-content/plugins/conexao-commemorative/conexao-commemorative.php` | Require + boot seed admin in wp-admin; version bump | Wiring |
| `wp-content/plugins/conexao-commemorative/tests/test-commemorative-seed-admin.php` | New in-process suite | Capability/nonce/dry-run/idempotence proofs |
| `docs/plugins/conexao-commemorative.md` | Document the screen | Maintainer knowledge |
| `docs/plans/2026-12-10-commemorative-production-seed.md` | This plan | Governance |
| `docs/reports/2026-12-10-commemorative-production-seed.md` | Completion report | Governance |
| `docs/evidence/2026-12-10-commemorative-production-seed/*` | Manifest, dry-run, snapshot, verification JSON | Machine evidence |

## 7. Files explicitly expected NOT to change

Theme (`wp-content/themes/conexao-br-irlanda/`), `conexao-data-model`,
`conexao-admin-ux`, `plugins.json`, `scripts/seed-commemorative-events.php`
(local CLI path stays), routing/sitemap, `.github/workflows/`.

## 8. Content / data impact

- Records created: up to 6 PT + 6 EN `commemorative_event` (missing only).
- Portable identifier: `_ce_event_key` (stable identity); never local IDs.
- Six-step contract: inventory (production audit) → manifest (generated
  from `Migration::definitions()`) → dry-run plan (Preview) → snapshot
  (JSON download) → idempotent apply (`Migration::apply`) → verify + gate
  (`create=0` after apply; 6/6 keys present).
- PT content: created records only; no existing PT record is modified.

## 9. Route / HTTP impact

None. CPT stays private (`public: false`, no archive/single/REST/sitemap).

## 10. Polylang / English impact

EN records are linked translations carrying only `_ce_event_key` identity
(existing `Migration::create_translation()` behaviour). Shared config stays
on PT. PT immutable: apply never updates existing records.

## 11. Security impact

- Capability: `manage_options` on menu, render and every handler.
- Nonces: distinct `check_admin_referer` nonces for preview/apply/snapshot.
- No new REST/AJAX surface; `admin_post_` is authenticated-only by
  construction (no `nopriv` twin).
- Snapshot download: capability+nonce, `Content-Disposition: attachment`,
  no public URL. No secrets in code/evidence (IDs/keys/meta only).

## 12. Performance impact

One-off admin screen; no front-end queries added. Apply triggers the
existing targeted cache invalidation + boundary re-arm.

## 13. Production impact

| Question | Answer |
|---|---|
| Will anything be written to production? | **yes** — 12 missing records via wp-admin, after Preview + snapshot |
| Will a deploy, upload or activation happen? | **yes** — updated `conexao-commemorative` ZIP uploaded in wp-admin (update in place) |
| Who performs it, and how (production has no SSH/WP-CLI)? | Agent drives wp-admin via Playwright with `.env` credentials; maintainer can repeat manually from the same screen |
| What is the verification of the production result? | Screen verify view + admin list recheck + `verify-deploy.py` GET-only smoke |

## 14. Test plan

- New suite `test-commemorative-seed-admin.php`: menu/capability gating,
  nonce refusal, preview writes nothing, snapshot shape, apply creates
  missing only, second apply `created=0`, rollback data recorded.
- `./scripts/run-tests.sh --only conexao-commemorative --php`
- `./scripts/run-tests.sh --scripts`, `./scripts/lint.sh`

## 15. Acceptance matrix plan

No new HTTP rows (no route change). Production verification is the
admin-screen verify view + `verify-deploy.py` smoke (existing matrix).

## 16. Rollback plan

Remove only records created by this run: the screen records created
PT/EN IDs per run in `conexao_commemorative_seed_runs`; rollback =
wp-admin → trash/delete exactly those IDs (never pre-existing records),
then purge caches. Code rollback = re-upload previous plugin ZIP
(`dist/` keeps prior artifacts; record version/SHA in the report).
Rollback does not cover: the seeded-keys option (keys stay recorded so
deleted events are not resurrected — by design), or cache transients
(self-healing).

## 17. Documentation plan

| Document | Change | Procedure moved to (skill) |
|---|---|---|
| `docs/plugins/conexao-commemorative.md` | Seed screen section | — |
| `scripts/README.md` | Note production path for the seed script entry | — |

## 18. Release implications

- `conexao-commemorative` version bump in its plugin header (patch).
- Artifact allowlist unchanged (same plugin, `build: true`).
- Release = single-plugin ZIP upload to production (this task).

## 19. Risks

| Risk | Likelihood | Mitigation |
|---|---|---|
| Production theme older than repo (package missing) | Low (versions match) | Preview reports readiness per event; apply refuses unknown packages |
| Duplicate creation on double-click | Low | `Migration::plan()` key check + seeded-keys guard; apply re-plans |
| Scope creep into editor/REST changes | Medium | Non-goals above; smallest wrapper around existing migration |
| Snapshot not saved by operator | Medium | Apply screen requires snapshot download first (button order + notice) |

## 20. Verification gates

1. `./scripts/run-tests.sh --only conexao-commemorative --php` — new + existing suites pass.
2. `./scripts/run-tests.sh --scripts` — script-contract gate passes.
3. `./scripts/lint.sh` — PHPCS/PHPStan clean (no new violations).
4. Production: post-apply plan `create=0`; 6/6 keys present PT+EN; gate JSON recorded.

## 21. Completion criteria

Standard §14: scoped diff, tests with real numbers, dry-run evidence,
snapshot before write, idempotent apply proven, production verified over
HTTP/admin, report with machine evidence, no secrets/localhost URLs.
