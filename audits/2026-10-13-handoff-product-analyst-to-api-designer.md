# Handoff — Product & Design (`product-analyst`) → Architecture (`api-designer`)

**Task:** Freeze the public lead-form payload contract for the land rework before Frontend and Backend build in parallel. Asked by the project owner (via Front Office).
**State:** `done` (spec complete, no code changed)

## Changed

No files edited. This handoff transfers a specification, not a diff.

| Artifact | Content |
|---|---|
| `audits/2026-10-13-product-analyst-public-land-lead-forms.md` | Full spec: field sets, 6 decisions, data model, API payloads, 28 acceptance criteria, effort |

## Verified

Evidence for every "current behavior" claim is cited `file:line` in the spec's
**Verified facts** section. The load-bearing checks were read, not run (no DB/browser
needed for a spec):

```
$ read frontend/src/pages/Entrust.tsx, PropertyRequest.tsx        # current fields
$ read backend/app/Http/Requests/Store*Request.php                # current rules
$ read backend/routes/api.php:20-43                               # DLS endpoints, throttling
$ read backend/app/Http/Controllers/Api/LocationController.php    # cascade sources
$ read backend/app/Filament/.../PropertyForm.php:100-183,380-459  # DLS model of record
```

No test was run; the spec only asserts what the files above contain.

## Not done / do not redo

**Deliberately not done:**
- No code, migration, or test was written — spec-only per the request.
- Neighborhoods level left OUT of scope. The public cascade is intentionally
  governorate → district → village → basin, matching the existing search filter.

**Do not redo:**
- Do not build a `/api/dls/neighborhoods` endpoint yet. The level is admin-only
  today (`PropertyForm.php:383-395` reads `dls_locations` directly); the public
  forms do not need it. Add it only if exact-parcel auto-fetch from a lead is
  requested.
- Do not call the DLS hooks with `available=true` on the lead forms. The search
  filter does (`FilterBar.tsx:60-71`) because it must not offer dead ends; a lead
  form must offer the full list because the land may have no listing yet.
- Do not drop `directorate_id`/`location` columns. `directorate_id` goes unused
  (left null, matching `PropertyForm.php:456`); `location` is legacy. Dropping
  either breaks legacy rows.
- Do not add an m²/dunam unit toggle by default — it is open question Q2, not a
  decision.

**Open questions for Architecture / the owner:**
1. Is `dls_district` required on Entrust? (changes validation + AC7/8/10)
2. m²-only, or an m²/dunam toggle? (D4)
3. Keep sell/rent on Entrust, or sale-only? (D3 — assumed keep)
4. Where should the shared DLS resolver live — a trait used by both FormRequests,
   or an extract of `PropertyForm::resolveDls`? This is the one architectural
   call the spec leaves open on purpose.

## Evidence

- Spec artifact: `audits/2026-10-13-product-analyst-public-land-lead-forms.md`.
- All `file:line` citations above resolve within `/home/admin/AGY/randestate`.
