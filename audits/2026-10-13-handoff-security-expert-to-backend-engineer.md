# Handoff — Security → Build (backend-engineer)

**Task:** Read-only security audit of the two reworked public lead endpoints
(`POST /api/entrustments`, `POST /api/property-requests`) requested by the
user/human; report only, no fixes by the auditor.
**State:** `done` (audit complete; one code fix pending, owner backend-engineer)

## Changed

Nothing. Read-only audit — no project file was edited. One report was written:

| File | Change |
|---|---|
| `audits/2026-10-13-security-expert-lead-dls-rework.md` | Full findings report (new) |

The runtime probes live outside the repo at `/tmp/opencode/LeadProbeTest.php` and
`/tmp/opencode/LeadProbe2Test.php`; they are throwaway and not part of the project.

## Verified

Exact command and real output (throwaway probe against the app's in-memory
SQLite test DB):

```
$ cd /home/admin/AGY/randestate/backend
$ vendor/bin/phpunit --bootstrap vendor/autoload.php /tmp/opencode/LeadProbeTest.php --no-coverage
ENTRUSTMENT array property_type_id => status 500
{"message":"\u062e\u0637\u0623 \u0641\u064a \u0627\u0644\u062e\u0627\u062f\u0645."}
NAME INJECTION => status 201
stored village='الجيزة' basin='الحوض الأول' location=NULL service_type='sell'
PROPERTY REQUEST array property_type_id => status 500
{"message":"\u062e\u0637\u0623 \u0641\u064a \u0627\u0644\u062e\u0627\u062f\u0645."}
```

```
$ vendor/bin/phpunit --bootstrap vendor/autoload.php /tmp/opencode/LeadProbe2Test.php --no-coverage
EXCEPTION: Illuminate\Database\QueryException :: Array to string conversion
(Connection: sqlite, Database: :memory:, SQL: insert into "entrustments"
 ("first_name", "last_name", "email", "property_type_id", ...)
rows after = 0
EMPTY-ARRAY property_type_id => 500
HUGE village_code => 422
GOV array => 422
ENTRUSTMENT statuses: 201,201,201,201,201,201,201,201,201,201,429
```

Framework basis (read, not assumed):
`vendor/laravel/framework/src/Illuminate/Validation/Concerns/ValidatesAttributes.php:1035-1082`
— `validateExists` uses `whereIn` when the value is an array, so an array passes.

## Not done / do not redo

**Deliberately not done:**
- **No fixes.** Per the Security department rule (`TEAM.md:53-56`) this is a stop,
  not a patch. The one code fix is left for backend-engineer.
- **No dependency CVE scan** — out of scope.
- **No production DB access.** All writes were in a rolled-back / in-memory test
  DB; `Entrustment::count() == 0` after the failing insert.

**Do not redo:**
- **Do not add `prohibited` on `bedrooms`/`bathrooms`/`directorate_id`.** The
  api-designer already decided stale clients must be silently ignored, and
  `validated()` does that today (`audits/2026-10-13-api-designer-...:294-298`).
- **Do not add rules for `village`/`basin` names.** Names are server-resolved in
  `DlsCascade::withNames()`; adding a name rule would hand stored text to the
  client (the exact bug this rework removed). Verified clean.
- **Do not report the empty `TRUSTED_PROXIES` as a new finding.** It is
  pre-existing and already handed to Front Office by the 2026-10-10 audit and
  flagged by the api-designer review. Owner is devops/operator, not Build.
- The `property_type_id` array **does not corrupt or partially write a row** — it
  throws before insert (`rows after = 0`). Do not describe it as data pollution.

**Open questions for backend-engineer:**
- Confirm the fix should apply the type rule to **both** request classes (there is
  no shared helper; the omission is duplicated at
  `StoreEntrustmentRequest.php:22` and `StorePropertyRequestRequest.php:22`).

## Evidence

The one code finding (for the fix):

1. `backend/app/Http/Requests/StoreEntrustmentRequest.php:22` and
   `backend/app/Http/Requests/StorePropertyRequestRequest.php:22` —
   `['nullable', Rule::exists('property_types', 'id')]` lacks `'integer'`.
   Recommended fix: `['nullable', 'integer', Rule::exists('property_types', 'id')]`.

Every other claim is cited by `path:line` inside
`audits/2026-10-13-security-expert-lead-dls-rework.md`. Nothing in this handoff
rests on an uncited assertion.
