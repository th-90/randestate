# Handoff — Code Review → QA

**Task:** Code review of the new lead notifications + "Mark as read" feature asked
for a report only; the review found test coverage gaps that qa-tester owns.
**State:** `partial`

## Changed

Nothing — this department edits no application code. The review itself was written to:

| File | Change |
|---|---|
| `audits/2026-10-19-code-reviewer-lead-notifications.md` | Review report (verdict: no blocking defect; 1 medium test gap, 1 low) |

## Verified

```
$ php artisan test --compact
{"result":"passed","tests":173,"passed":173,"assertions":583,"duration_ms":14486}
$ php artisan test --compact tests/Feature/LeadNotificationsTest.php
{"result":"passed","tests":3,"passed":3,"assertions":21,"duration_ms":392}
$ vendor/bin/pint --test app/Notifications/NewLeadNotification.php app/Http/Controllers/Api/LeadController.php database/migrations/2026_10_19_000100_create_notifications_table.php database/migrations/2026_10_19_000200_add_read_at_to_lead_tables.php app/Filament/Resources/{Contacts,Newsletters,Entrustments,PropertyRequests}/Tables/*Table.php tests/Feature/LeadNotificationsTest.php
{"result":"passed"}
$ composer show filament/filament
versions : * v5.9.0
```

Also read (not edited): Filament's bell contract
(`vendor/filament/notifications/src/Notification.php:230-238` `getDatabaseMessage`,
`:97-137` `fromArray`; `vendor/filament/notifications/src/Livewire/DatabaseNotifications.php:43,103-113`),
Laravel's `firstOrCreate`/`createOrFirst` race handling
(`vendor/laravel/framework/src/Illuminate/Database/Eloquent/Builder.php:743-767`),
and the MySQL/MariaDB JSON grammars (`MySqlGrammar.php:614-618`,
`MariaDbGrammar.php:9`).

## Not done / do not redo

**Deliberately not done:**
- No test was written — that is this handoff's payload (see Open questions).
- No concurrency test for the `firstOrCreate` race: it needs two simultaneous
  requests against SQLite `:memory:` and the framework mechanism
  (`createOrFirst` + the unique index at
  `database/migrations/2026_10_01_000600_create_newsletters_table.php:13`) already
  covers it. A sequential duplicate test exists and passes
  (`tests/Feature/LeadNotificationsTest.php:55-64`).
- No live MySQL/MariaDB run: this review environment has no such DB connection, so
  the `data->lead_ref` query and the migration were verified by grammar/source
  reasoning plus the SQLite test path only.

**Do not redo:**
- The notification data contract, the create/poll race, the try/catch scope, and
  the `data->lead_ref` JSON portability were all checked and are fine — reasoning
  in the report's "Answers to the focus questions" section. Don't re-audit them.
- Don't test the declared non-goals (email channel, nav badges, bell→list link,
  orphan cleanup on lead deletion) — the product brief excluded them.

**Open questions for QA:**
- None blocking. The three gaps to design tests for are listed as finding #1 in
  `audits/2026-10-19-code-reviewer-lead-notifications.md`: (a) POST
  `/api/entrustments` and `/api/property-requests` → notification created;
  (b) `markAsRead` on Newsletters/Entrustments/PropertyRequests tables;
  (c) forced `NotificationFacade::send` failure → still 201 + lead row exists.
  Plus finding #2: a case-variant duplicate email for the newsletter endpoint.

## Evidence

- Gap #1a: notification-creating tests exist only for `/api/contacts`
  (`tests/Feature/LeadNotificationsTest.php:28`) and `/api/newsletter` (`:60`);
  call sites at `app/Http/Controllers/Api/LeadController.php:55` and `:64`.
- Gap #1b: `markAsRead` action tested only for Contacts
  (`tests/Feature/LeadNotificationsTest.php:66-86`); siblings at
  `app/Filament/Resources/Newsletters/Tables/NewslettersTable.php:28-35`,
  `app/Filament/Resources/Entrustments/Tables/EntrustmentsTable.php:47-54`,
  `app/Filament/Resources/PropertyRequests/Tables/PropertyRequestsTable.php:46-53`.
- Gap #1c: the guarantee is stated at `app/Http/Controllers/Api/LeadController.php:71-73`,
  implemented at `:77-84`; no test in `tests/Feature/LeadNotificationsTest.php`
  forces a notification failure.
- Finding #2: test repeats a byte-identical email
  (`tests/Feature/LeadNotificationsTest.php:59-61`); prod collation is
  case-insensitive (`config/database.php:57`), SQLite `UNIQUE` on TEXT is not.

## Superseded (2026-10-19, assistant)

**Do not action this handoff.** The assistant closed both findings directly in
the same session, so no qa-tester pickup is needed:

- Medium (coverage): `LeadNotificationsTest` now covers **4/4 intake notify
  paths** and **4/4 `markAsRead` row actions**, plus a forced-failure test
  (`test_a_notification_failure_never_fails_the_submission`) proving a broken
  notification still returns 201 with the row saved.
- Low (case-variant newsletter): accepted as a documented ceiling — SQLite's
  case-sensitive unique means the byte-identical test is the portable choice;
  prod MySQL is strictly *more* idempotent. Noted in
  `audits/2026-10-19-assistant-lead-notifications.md`.

Final state: **176/176, 603 assertions**, pint clean.
