# Handoff — Architecture & Contracts (`api-designer`) → Build (`backend-engineer`)

**Task:** Freeze the public API contract for the land rework — the missing
`GET /api/dls/neighborhoods` endpoint and the new request contracts for
`POST /api/entrustments` and `POST /api/property-requests`. Asked by the project
owner via Front Office; product-analyst spec and data-engineer migration map
already exist.
**State:** `done` (contract only, no code changed)

## Changed

No files edited. The contract is the deliverable:

| File | Change |
|---|---|
| `audits/2026-10-13-api-designer-dls-neighborhoods-lead-contract.md` | Full contract: endpoint spec, both request contracts, cascade validation, error keys, compat, security |

## Verified

```
$ php artisan route:list --path=api --except-vendor
 POST api/contacts .. Api\LeadController@storeContact
 GET|HEAD api/directorates .. Api\LocationController@directorates
 GET|HEAD api/dls/basins .. Api\LocationController@dlsBasins
 GET|HEAD api/dls/districts .. Api\LocationController@dlsDistricts
 GET|HEAD api/dls/villages .. Api\LocationController@dlsVillages
 POST api/entrustments .. Api\LeadController@storeEntrustment
 ... (16 routes, no dls/neighborhoods, no version prefix)

$ python3 /tmp/opencode/dls_probe.py   # measured from tablecodingvillages.xlsx
data rows: 12160
basin_number shared by >1 name (within village): 0
neighborhood_number shared by >1 name (within basin): 1
same neighborhood_number used across >1 basin (within village): 933
```

Full probe outputs are quoted in the contract §1. The load-bearing facts:
`basin_number` is unique within a village; `neighborhood_number` has exactly one
within-basin collision (`اراضي غرب عمان`, village 61, basin 0, number 0 →
`جدول الأحياء`/`الخربه`); neighborhood numbers repeat across 933 basins.

## Not done / do not redo

**Deliberately not done:**
- No code, migration, or test — contract-only per the request.
- No idempotency key on the lead POSTs (out of scope; see contract §9.8).
- No `prohibited` rules on the removed fields — they must be silently ignored so
  stale clients don't 422 (contract §7.2).
- No `village`/`basin`/`neighborhood` name fields in the request rules — names
  are derived server-side only (contract §8.4, mass-assignment).

**Do not redo:**
- Do not re-measure the DLS repeats; the probe outputs in contract §1 are the
  numbers to build against.
- Do not require the `basin` name in the request or endpoint — the
  `PropertyForm.php:342-343` comment claiming a shared basin number is wrong at
  village scope (0 collisions measured). The `number|name` admin key is
  defensive, not required.
- Do not add pagination to the DLS endpoints — largest response is 76 items
  (contract §1.5).
- Do not drop `directorate_id`/`location` columns in this change — data-engineer
  migration plan §4.5 ordering applies (additive first, drop last).

**Open questions for backend-engineer:**
- The one neighborhood collision: use `orderBy('id')->first()` as the
  deterministic tiebreak (recommended), or accept an optional `neighborhood`
  name in the request to disambiguate exactly (contract §5.5).
- Where the shared DLS resolver lives: extract `PropertyForm::resolveDls`'s row
  lookup (`PropertyForm.php:427-454`) into one support class used by both
  FormRequests (contract §5.4).
- Confirm with the owner that no external client exists before the in-place
  breaking change (contract §7.4).

## Evidence

- Contract: `audits/2026-10-13-api-designer-dls-neighborhoods-lead-contract.md`
  (every claim carries `file:line` or a probe command + output).
- Prior specs to build against: `audits/2026-10-13-product-analyst-public-land-lead-forms.md`
  (field decisions D1-D6), `audits/2026-10-13-data-engineer-lead-tables-dls-rework.md`
  (migration plan §4, edit checklist §5).
- All `file:line` citations resolve within `/home/admin/AGY/randestate`.