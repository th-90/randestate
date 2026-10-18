# Handoff — assistant → devops-engineer

**Task:** Rework the two public lead forms (`Entrust`, `PropertyRequest`) in
`randestate` from house fields + site directorate onto the DLS cadastral cascade
(dropping `bedrooms`/`bathrooms`/`directorate_id`). The user asked; the assistant
implemented it, and two independent reviews (`code-reviewer`, `security-expert`)
have run.

**State:** `done` for a fresh database; **`partial` for a live production
database** — see Not done.

## Changed

| File | Change |
|---|---|
| `backend/database/migrations/2026_10_13_000100_add_dls_columns_to_lead_tables.php` | ADDITIVE: adds `dls_district`, `village`, `village_code`, `basin`, `basin_number` (+`plot_number` on entrustments only) to both lead tables. |
| `backend/database/migrations/2026_10_13_000200_drop_house_fields_from_lead_tables.php` | DESTRUCTIVE: drops `bedrooms`, `bathrooms`, and the `directorate_id` FK from `entrustments` and `property_requests`. **Must run after the code switch is deployed.** |
| `backend/app/Support/DlsCascade.php` | New: shared cascade validation + server-side name resolution. |
| `backend/app/Http/Requests/StoreEntrustmentRequest.php`, `StorePropertyRequestRequest.php` | DLS rules; `property_type_id` gained an `integer` rule (fixes a 500, see Verified); dropped house/directorate rules. |
| `backend/app/Http/Controllers/Api/LeadController.php` | Forces `service_type='sell'` for entrustments; resolves DLS names. |
| `backend/app/Models/Entrustment.php`, `PropertyRequest.php` | `$fillable`/relations aligned with the dropped columns. |
| `backend/app/Filament/Resources/*/Tables/*.php` | Lead admin tables show DLS columns instead of `directorate`. |
| `backend/frontend/src/pages/Entrust.tsx`, `PropertyRequest.tsx`, `lib/i18n.tsx`, `lib/format.ts` | Forms reworked onto the DLS cascade; m² + dunam hint; sale-only wording. |

## Verified

```
$ cd backend && vendor/bin/pint --dirty --format agent
{"tool":"pint","result":"passed"}

$ php artisan test --compact
{"tool":"phpunit","result":"passed","tests":161,"passed":161,"assertions":538}

$ cd frontend && npm run build      # tsc --noEmit && vite build
✓ 1970 modules transformed. ✓ built in 432ms
```

The suite uses **SQLite `:memory:`** (`phpunit.xml`) and `RefreshDatabase`, so the
destructive migration was exercised on SQLite, **not MySQL**.

## Not done / do not redo

**Deliberately not done:**
- The destructive migration has **not been run against a production MySQL
  database**, and no row count / archive of existing `entrustments` /
  `property_requests` rows was performed — the assistant has no DB access. The
  dropped `bedrooms`/`bathrooms`/`directorate_id` values cannot be reconstructed
  from the app.
- `TRUSTED_PROXIES` / the IP-only `leads` limiter were left untouched.

**Do not redo:**
- Do **not** delete the migrations or "clean up" the additive one. The split is
  intentional: additive column + code deploy first, destructive drop last. A
  single combined migration would drop columns the running app still reads.
- `service_type` is deliberately **kept** on `entrustments` (legacy `rent` rows
  remain visible in admin); only new rows are forced to `sell`.
- `entrustments.location` is deliberately left in place as a legacy column.
- The untested-looking `village`/`basin` names on the request are intentional:
  they are resolved server-side from the codes, so they are absent from the
  request rules on purpose.

**Open questions for devops-engineer:**
- What is the intended staging order for the destructive migration on a rolling
  deploy (deploy code → verify → run `2026_10_13_000200`)? `code-reviewer`
  flagged shipping the drop in the same release as the code switch as a
  deploy-ordering hazard (`audits/2026-10-13-code-reviewer-lead-dls-rework.md`,
  finding 3).
- Take a backup of both lead tables before the drop; confirm whether the old
  directorate link for existing rows needs archiving first.
- Pre-existing, tracked elsewhere: the `leads` throttle is IP-only with
  `TRUSTED_PROXIES` empty, so it collapses to one bucket behind a proxy
  (`audits/2026-10-13-security-expert-lead-dls-rework.md`, finding 2). Owner is
  devops/operator, not this change.

## Evidence

- Destructive drop orders: `000100` (add) < `000200` (drop) by filename.
- `property_type_id` array → 500 and its fix are recorded with a reproduction in
  `audits/2026-10-13-security-expert-lead-dls-rework.md`, finding 1; regression
  tests `LeadApiTest::test_entrustment_rejects_a_non_integer_property_type` and
  `PropertyRequestValidationTest::test_it_rejects_a_non_integer_property_type`.
- Cascade branch coverage and the residual Info findings:
  `audits/2026-10-13-code-reviewer-lead-dls-rework.md`.
