# Manual runbook — production commemorative seed (operator steps)

Production: https://conexaobr.ie (WordPress.com Personal, no CLI/DB).
Artifact: `dist/conexao-commemorative.zip` v1.1.0
SHA-256: `f19d30afec9b6b28813feee09820598de4a11e36e9c34192e883f589dbbc7e3b`

## Step 1 — Upload the updated plugin (update in place)

1. wp-admin → **Plugins → Add New → Upload Plugin**.
2. Choose `dist/conexao-commemorative.zip` → **Install Now**.
3. WordPress asks to replace the active plugin: confirm **Replace current with uploaded**.
4. Confirm `conexao-commemorative` is **Active** and version **1.1.0**
   (Plugins list). Do NOT deactivate/reactivate — update in place only.

## Step 2 — Preview (dry run, writes nothing)

1. wp-admin → **Tools → Commemorative Events Seed**.
2. Read the **Dry-run plan** line. Expected on first run:
   `Canonical: 6 · would create: 6 · already present: 0 · conflicts: 0 · implemented presentations: 6 · planned/unavailable: 0 · invalid schedules: 0`.
3. Click **Preview (dry run — no writes)**. Expected notice:
   `Preview (no writes): would create 6, already present 0.`
4. If conflicts ≠ 0 or implemented ≠ 6: STOP, do not apply; report the table.

## Step 3 — Snapshot (pre-write backup)

1. Click **Download pre-write snapshot (JSON)**.
2. Save the file **outside the website** (e.g. local Downloads / backup folder).
   Expected content: `"record_count": 0` on first run (no records exist yet).
3. Optional full-site backup: WordPress.com **Tools → Export** (Personal plan
   has no SQL dump / phpMyAdmin / WP-CLI).

## Step 4 — Apply (creates missing records only)

1. Click **Apply — create missing records**.
2. Expected notice: `Applied: created 6, skipped 0.`
   (6 PT records + 6 linked EN translations = 12 posts created.)
3. The **Current records** table must show all six keys `present = yes`:
   `christmas, halloween, new_year, st_patricks_day, valentines_day, easter`
   with presentation, rule and next window filled in.
4. The **Apply history** table records every created ID (`key → ID`) —
   this is the rollback source. Screenshot or copy it.

## Step 5 — Verify

1. wp-admin → **Eventos Comemorativos** (left menu): **All (6)** expected
   (PT records; EN translations are linked, filter by language to see them).
2. Open each record: confirm title, `_ce_event_key`, presentation, rule,
   window dates, enabled = on. EN records must carry ONLY `_ce_event_key`
   (no shared scheduling meta).
3. Re-open **Tools → Commemorative Events Seed**: plan must now read
   `would create: 0 · already present: 6`. Clicking Apply again must
   report `created 0` (idempotence).
4. Note: on 10 December no event is expected to be *eligible now*
   (New Year window is 26 Dec–1 Jan; Christmas window opens 10 Dec —
   check the reason column, `outside_window` is correct for most).

## Rollback (only if needed)

Delete exactly the IDs listed in **Apply history** (wp-admin → Eventos
Comemorativos → trash those records), then click
**Purgar caches comemorativos** on the list screen. Never delete records
that existed before this run (there were none). Code rollback: re-upload
the previous `conexao-commemorative` ZIP (v1.0.0) the same way.

## Return evidence

Send back (or save into `docs/evidence/2026-12-10-commemorative-production-seed/`):
the snapshot JSON, a screenshot/text of the Dry-run plan line, the Apply
notice, the Current records table, and the Apply history table.
