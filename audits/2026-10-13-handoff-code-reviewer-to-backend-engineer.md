# Handoff — code-reviewer → backend-engineer

**Task:** Independent read-only review of the public lead forms' DLS cadastral
rework (`randestate`). Requested by the user; full findings in
`audits/2026-10-13-code-reviewer-lead-dls-rework.md`.
**State:** `done` (review complete; nothing was edited — code-reviewer is read-only)

## Changed

None — this review edited nothing. Deliverable is the audit file:

| File | Change |
|---|---|
| `audits/2026-10-13-code-reviewer-lead-dls-rework.md` | New review report |

## Verified

Commands run by the reviewer (details in the audit's "What I verified"):

```
$ php artisan test --compact
{"result":"passed","tests":156,"passed":156,"assertions":523,"duration_ms":10722}

$ vendor/bin/pint --test app/Support/DlsCascade.php app/Http/Requests/StoreEntrustmentRequest.php ...
{"tool":"pint","result":"passed"}

$ npm run build   # frontend/
✓ 1970 modules transformed.  ✓ built in 318ms.
```

## Not done / do not redo

**Deliberately not done:**
- No code edits (reviewer's `edit` permission is denied by design).
- The two untested cascade branches were **reviewed but not executed** — running
  them would have required adding a test file. Do not read finding #1 as "broken";
  it is "uncovered".
- MySQL DDL was reasoned about, not run (the suite is SQLite-only,
  `backend/phpunit.xml`).

**Do not redo:**
- Do not re-audit `$fillable` or the migrations: confirmed clean. Neither lead
  model lists a dropped column (`Entrustment.php:13-17`,
  `PropertyRequest.php:15-20`), and the full suite (which runs the destructive
  migration) is green.
- Do not "fix" `DlsCascade` line by line: the logic is correct. The only gap is
  test coverage, not behaviour.

**Open questions for backend-engineer (2 small code changes, both yours to make):**
1. **Medium — add tests** for the `village_code` mismatch
   (`DlsCascade.php:66-70`) and `basin_number` mismatch (`:72-74`) branches; post a
   code that belongs to a *different* parent and assert `assertJsonValidationErrors`.
2. **Low — flip the union** at `LeadController.php:41` to
   `['service_type' => 'sell'] + $validated` so the forced value survives if a rule
   for `service_type` is ever added.

## Evidence

- Suite/migration behaviour: `php artisan test --compact` → 156 passed (command
  and output above).
- Test-gap claim: search of `backend/tests` for `village_code`/`basin_number`
  shows only matched-value and "missing parent" cases — no mismatch case.
- Leftover-reference claim: search of `backend/app backend/database backend/tests
  backend/lang frontend/src` for `bedrooms|bathrooms|directorate` — remaining hits
  are all on `properties` / the Directorates resource, none on the lead path.
