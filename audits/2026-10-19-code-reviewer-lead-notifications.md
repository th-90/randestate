# Code review — lead notifications + "Mark as read"

**Date:** 2026-10-19
**Reviewer:** code-reviewer (read-only; edited nothing outside `audits/`)
**Scope:** `app/Notifications/NewLeadNotification.php`, `app/Http/Controllers/Api/LeadController.php`,
the two `2026_10_19_*` migrations, the four `*Table.php` row actions,
`AdminPanelProvider.php:36`, `tests/Feature/LeadNotificationsTest.php`.
**Environment:** Filament v5.9.0, Laravel ^13.17, PHP 8.5.11.

## Verdict

**No blocking defect.** The notification data contract matches what Filament's bell
actually reads, the send path is synchronous so there is no create/poll race, the
`firstOrCreate` double-notify race is handled by the framework, the try/catch does not
leak or over-swallow, and the `data->lead_ref` query compiles to the same JSON construct
Filament itself uses. I reproduced the green suite (173 tests / 583 assertions) and
Pint on every touched file. What follows is a **test gap** (medium) and one low note —
short review because the change is small and sound.

## Summary

| # | Severity | Finding | Location |
|---|----------|---------|----------|
| 1 | **Medium** | The feature's load-bearing guarantees are only partly tested: 2 of 4 intake endpoints' notify path, 3 of 4 `markAsRead` actions, and the entire "a notification failure never 500s a valid submission" guarantee have no test. | `LeadController.php:55,64,77-84`; `NewslettersTable.php:28-35`, `EntrustmentsTable.php:47-54`, `PropertyRequestsTable.php:46-53` |
| 2 | **Low** | The newsletter idempotency test only repeats an *identical* string; case-variant duplicates behave differently on SQLite (tests) vs MySQL (prod, `utf8mb4_unicode_ci`), so the test cannot see the divergence the prod contract depends on. | `tests/Feature/LeadNotificationsTest.php:59-61` vs `config/database.php:57` |

## Detail

### 1. Missing tests (Medium) — handoff → qa-tester

Three distinct behaviours changed today with no coverage:

- **Untested intake endpoints.** `notifyAdmins()` is exercised only via `/api/contacts`
  (`tests/Feature/LeadNotificationsTest.php:28`) and `/api/newsletter` (`:60`). The
  entrustment and property-request call sites — the two that run
  `DlsCascade::withNames()` before notify — have no test posting to
  `/api/entrustments` or `/api/property-requests` (`LeadController.php:55`, `:64`).
- **Untested row actions.** Only `ContactsTable`'s `markAsRead` is covered
  (`LeadNotificationsTest.php:66-86`). The identical action in
  `NewslettersTable.php:28-35`, `EntrustmentsTable.php:47-54`, and
  `PropertyRequestsTable.php:46-53` runs no test — a typo'd model type-hint or a
  missed `Table::configure` wiring in those three resources would ship green.
- **Untested failure path.** The feature's stated invariant — "a failure here must
  never turn a valid submission into a 500" (`LeadController.php:71-73`) — is the
  whole reason the try/catch exists (`:77-84`), and nothing asserts it. A test that
  forces `NotificationFacade::send` to throw (e.g. facade swap with a stub that
  throws) and asserts `201` + the lead row exists would lock it down.

**Why it matters:** all four code paths are near-copies, so they *look* covered by
the one tested copy; the copy-paste error this guards against is exactly the kind
that passes review and fails in the panel. Fix direction: add the two endpoint
posts, one action test per remaining table, and one forced-failure test.
Designing those is qa-tester's work — see
`audits/2026-10-19-handoff-code-reviewer-to-qa-tester.md`.

### 2. Idempotency test is collation-blind (Low)

`test_re_subscribing_an_existing_address_does_not_notify_again`
(`LeadNotificationsTest.php:59-61`) posts the byte-identical email twice. On SQLite
(test DB) a case-variant repeat (`John@x.com` after `john@example.com`) inserts a
**second row** (SQLite `UNIQUE` on TEXT is BINARY) → two notifications; on MySQL the
same input is caught by the unique index
(`database/migrations/2026_10_01_000600_create_newsletters_table.php:13`) and
`createOrFirst` (`vendor/laravel/framework/.../Eloquent/Builder.php:743-767`) → one
row, no second notification, because the default collation is case-insensitive
(`config/database.php:57`, `utf8mb4_unicode_ci`). So the tested environment's
uniqueness is *weaker* than prod's, and the test proves less than the contract at
`LeadController.php:34-35` claims. Not a prod bug — prod is the more-idempotent side.
Fix direction: add a case-variant duplicate case, or note the divergence in the test
docblock.

## Answers to the focus questions

1. **Create/poll race.** None. `NewLeadNotification` does not implement
   `ShouldQueue` (`app/Notifications/NewLeadNotification.php:25-39`, `via()` =
   `['database']`), so the database channel writes each row synchronously inside the
   POST request, autocommit, before the response returns; the bell's `wire:poll`
   (`vendor/filament/notifications/src/Livewire/DatabaseNotifications.php:35`,
   default `30s`) can only ever read committed rows. *Not executed:* no concurrent
   multi-process race was run — this is code-path reasoning plus the sequential tests.
2. **`firstOrCreate` double-notify.** Handled by the framework, not by luck:
   `firstOrCreate` delegates to `createOrFirst`, which catches
   `UniqueConstraintViolationException` and re-fetches
   (`Builder.php:743-767`); the loser returns a hydrated model whose
   `wasRecentlyCreated` is false, so `LeadController.php:41` suppresses the second
   notify **and** the request still returns 201 (no 500 on the race). Requires the
   unique index at `create_newsletters_table.php:13` — present. Guarded by test 2
   for the sequential case only.
3. **try/catch scope.** Confined to the send (`LeadController.php:77-84`). Validation
   and throttle failures occur before `notifyAdmins` is reached (FormRequests +
   `throttle:leads`, `routes/api.php:36-43`), so they cannot be swallowed. No leak:
   `report()` logs server-side — there is no `dontReport` list in
   `bootstrap/app.php` — and the API renderer never exposes internals even with
   `APP_DEBUG=true` (`bootstrap/app.php:74-78`). Catching `Throwable` (incl. `Error`)
   is appropriate for a documented best-effort path that is logged, not hidden.
4. **`where('data->lead_ref')` portability.** Portable. MySQL compiles it to
   `json_unquote(json_extract(\`data\`, '$."lead_ref"'))`
   (`vendor/laravel/framework/.../Grammars/MySqlGrammar.php:614-618`), the MariaDB
   grammar extends MySqlGrammar (`MariaDbGrammar.php:9`), and the `data` column is
   `text` always holding valid JSON (`2026_10_19_000100:20`), which both engines
   parse. Decisively: Filament's own bell query uses the identical construct on the
   identical column (`DatabaseNotifications.php:112`,
   `where('data->format', 'filament')`), so prod's bell already depends on this
   mechanism — `lead_ref` cannot break where `format` doesn't. SQLite path executed
   by test 3 (action → `markRefRead` → asserted read). Unindexed JSON scan: fine at
   this scale (rows only from rate-limited intake, 10/hour/IP —
   `app/Providers/AppServiceProvider.php:39-41`). *Not run:* no live MySQL/MariaDB
   instance here; grammar reasoning only.
5. **Filament v5 API.** Correct. `Filament\Actions\Action` is the v4/v5 row-action
   namespace (installed: v5.9.0); `->visible()`/`->action()` closures take the named
   `$record` param and the concrete model type-hints are safe because each table's
   records are homogeneous — proven for Contacts by test 3 asserting
   visible → call → hidden (`LeadNotificationsTest.php:78-82`). All four resources
   wire their table (`ContactResource.php:36` and the three siblings).
   `->databaseNotifications()` exists in v5
   (`vendor/filament/filament/src/Panel/Concerns/HasNotifications.php:25`).
   Data contract: `format`/`duration`/`title`/`body` are what `fromDatabase` →
   `fromArray` reads (`vendor/filament/notifications/src/Notification.php:240-247`,
   `:97-137`); missing keys (`color`, `icon`, `actions`) degrade to defaults, and
   `lead_ref` is ignored by the renderer. `duration: persistent` is what stops the
   auto-dismiss → `removeNotification` delete path
   (`DatabaseNotifications.php:42-52`).
6. **Migration safety.** Safe as written: `timestamp('read_at')->nullable()` with no
   default (`2026_10_19_000200:20`) — declared `null`, so MySQL's implicit
   first-timestamp `DEFAULT CURRENT_TIMESTAMP ON UPDATE` does not attach; no table
   rewrite beyond the column add itself, no backfill needed. `->after('created_at')`
   is valid on all four tables (each has `timestamps()`: contacts `...000500:19`,
   newsletters `...000600:14`, entrustments `...000700:24`, property_requests
   `...000800:26`). The `notifications` table is created fresh — no earlier migration
   in `database/migrations/` creates it and there is no `database/schema/` dump that
   could collide. *Not run:* the migration was exercised on SQLite via
   `RefreshDatabase`, never against a populated production MySQL/MariaDB table
   (lock time on old server versions unverified — no DB access from this review).
7. **Security on the intake path.** Nothing new: routes are throttled 10/hour/IP
   (`routes/api.php:36-43` + `AppServiceProvider.php:39-41`); intake passes only
   `validated()` keys and `read_at` is in no lead model's `$fillable`
   (`Contact.php:8`, `Entrustment.php:13-18`, `PropertyRequest.php:15-21`) — the
   action uses `forceFill` for that reason; `service_type` still forced
   (`LeadController.php:53`); user-supplied names/subject reach the bell but render
   through `sanitizeHtml()` (`vendor/filament/notifications/src/Notification.php:397,409`)
   — no stored XSS; recipients scoped to `is_admin=true` (`LeadController.php:79`),
   and a demoted user loses all panel access (`User.php:30-33` `canAccessPanel`), so
   retained bell rows are unreachable. Checked, deliberately not flagged:
   `TRUSTED_PROXIES`-vs-`$request->ip()` bucket-sharing is a pre-existing
   deployment caveat documented at `bootstrap/app.php:40-48`, outside this diff.

## Commands run

```
$ php artisan test --compact
{"result":"passed","tests":173,"passed":173,"assertions":583}
$ php artisan test --compact tests/Feature/LeadNotificationsTest.php
{"result":"passed","tests":3,"passed":3,"assertions":21}
$ vendor/bin/pint --test <all 9 touched files>
{"result":"passed"}
$ composer show filament/filament
versions : * v5.9.0
```

**Declared non-goals not flagged (per brief):** no email channel, no nav badges,
no bell→list link, English-hardcoded titles, no orphan cleanup on lead deletion.
