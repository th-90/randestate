# Lead notifications + "Mark as read" — 2026-10-19

Owner request: *notification when a new message / subscriber / land offer /
property request comes through, plus a row "mark as read" button that removes
the notification once seen.*

## What shipped

| Piece | File |
|---|---|
| Bell enabled on panel | `AdminPanelProvider.php:36` (`->databaseNotifications()`) |
| Notification class + correlation contract | `app/Notifications/NewLeadNotification.php` |
| Hook on all 4 intake endpoints | `LeadController.php` (each store assigns `$lead` → `notifyAdmins()`) |
| `read_at` on the 4 lead tables | `database/migrations/2026_10_19_000200_add_read_at_to_lead_tables.php` |
| `notifications` table | `database/migrations/2026_10_19_000100_create_notifications_table.php` |
| Row action ×4 tables | `->actions([Action::make('markAsRead') …])` in each `*Table.php` |
| Tests (6) | `tests/Feature/LeadNotificationsTest.php` |

Design decisions (deliberate):

- **Database channel only**, recipients = every `is_admin` user. No email, no
  nav badges — not requested.
- **Hook lives in `LeadController`**, not model observers: it is the single
  public intake path (admin cannot create leads), so one hook covers all four
  types with no seeder/test noise.
- **`data.lead_ref` (`"contact:42"`)** correlates the bell entry to the lead
  row; the row action updates `read_at` and bulk-marks matching unread bell
  entries read (idempotent).
- **`notifyAdmins()` is try/catch + `report()`**: a broken notification must
  never 500 a public lead submission (lead is already saved when it runs).
- Newsletter notify only on `wasRecentlyCreated` — endpoint is idempotent by
  contract.
- Titles/bodies hardcoded English, matching the existing hardcoded table
  labels ('Received', 'Subscribed', …).

## The bug found during verification (the valuable part)

Symptom: bell showed `1 unread`, row action worked, then the notification row
**vanished from the table entirely** within ~6–45 s of any admin page being
open — `DB::table('notifications')->count()` went to 0. Reproduced with a
45 s idle browser session (no clicks).

Root cause chain:

1. My `toDatabase()` returned `{format, title, body, lead_ref}` but **no
   `duration`**.
2. `Filament\…\HasDuration.php:9` defaults `$duration = 6000`; `fromArray()`
   fills it in when absent.
3. The notification card Alpine component
   (`vendor/filament/notifications/dist/index.js`) sets
   `durationTimeout → close()` after 6000 ms → dispatches
   `notificationClosed`.
4. `Livewire\DatabaseNotifications.php:42` `removeNotification()` → **`->delete()`**
   on the row.

Fix: mirror Filament's own `Notification::getDatabaseMessage()`
(`Notification.php:230-238`), which forces
`duration = 'persistent'` + `format = 'filament'`:

```php
return ['format' => 'filament', 'duration' => 'persistent',
        'title' => …, 'body' => …, 'lead_ref' => …];
```

Guarded by `LeadNotificationsTest` asserting
`$notification->data['duration'] === 'persistent'`.

Also contract-critical (verified in vendor): the bell only lists rows with
`data.format = 'filament'`
(`DatabaseNotifications::getNotificationsQuery()`, line 112).

## Verification

- `vendor/bin/pint --dirty` passed; **full suite 176/176, 603 assertions**
  (baseline was 170; +6 here — see review section below).
- Both migrations applied to dev MySQL (`php artisan migrate`).
- Browser e2e (headless Chromium, Arabic panel locale — labels asserted in
  Arabic: `الإشعارات، إشعار واحد غير مقروء` → `عرض التنبيهات`):
  1. `POST /api/contacts` → 201, bell `1 unread`;
  2. 45 s idle → row **survives**, badge still 1 (fix proven);
  3. `/admin/contacts` row action click → button disappears, badge → 0;
  4. DB: notification `read_at` set, `contact.read_at` set, data intact.
- Dev DB restored afterwards: 1 original contact, 0 notification rows.
- Structural checks: `SHOW CREATE TABLE notifications` — stock Laravel shape
  (uuid PK), no triggers; no scheduler/crontab/prune in the project.

## Independent review (`code-reviewer`)

Report: `audits/2026-10-19-code-reviewer-lead-notifications.md`. Verdict: **no
blocking defect** — its "checked, not flagged" list (create/poll race,
`createOrFirst`, JSON-where grammar, migration safety, sanitisation, panel
access) matched what was verified during the build, each with a vendor
citation. Two findings, both accepted and **closed in the same session**:

1. **Medium — coverage**: only 2/4 intake notify paths and 1/4 row actions
   were tested, and the "notify failure never 500s" guarantee was untested.
   Closed with `test_land_offer_and_property_request_intake_notify_and_their_rows_can_be_marked_read`,
   `test_the_subscriber_row_action_clears_the_notification`, and
   `test_a_notification_failure_never_fails_the_submission` (facade forced to
   throw → still 201, row saved, no notification row) → now **4/4 paths,
   4/4 actions**.
2. **Low — newsletter case folding**: the idempotency test uses a
   byte-identical email; a case-variant behaves differently on SQLite (test)
   than MySQL (`utf8mb4_unicode_ci`, prod). Accepted as a ceiling: prod is the
   *more* idempotent side; the test keeps the portable byte-identical input.

The reviewer's `handoff-code-reviewer-to-qa-tester.md` is **superseded** (its
annotation says so) — the tests landed before qa-tester could pick it up.

## Known ceilings / left undone (deliberate)

- Bell entry does not deep-link to the list: Filament v5 notification data
  has no `url` (would require an `actions` entry). Sidebar navigation only.
- Read rows persist as history (badge shows unread only); Filament's own
  "mark all read / clear" modal buttons manage them.
- If a lead row is deleted, its unread bell entry becomes orphaned (harmless;
  dismissible from the bell).
- Titles are English in an Arabic-default panel — same convention as the
  existing hardcoded table labels; `i18n-specialist` could sweep both later.

## Update — 2026-10-20: per-channel "new" counts + sidebar nav badges

Owner request (revised): *no card of its own for notifications — put the total
and the new count on the relevant card (e.g. contacts shows the total and how
many are new), and put a number next to the sidebar tab showing how many new
notifications there are; at zero, no number.*

| Piece | File |
|---|---|
| Lead cards show `total` + `"N new — <blurb>"` (blurb only at zero) | `DashboardStats.php` — `leadDescription()` |
| Sidebar nav badge per lead resource, `null` at zero | `app/Filament/Concerns/HasUnreadLeadBadge.php`, used by the 4 lead Resources |
| `:count new` / `:count جديد` | `lang/{ar,en}/admin.php` (`stats.new_count`) |
| Tests (2) | `LeadNotificationsTest`: card counts per channel; nav badge shows unread and is null at zero |

The standalone "Notifications" card from the previous update was **removed** —
the owner did not want it. The sidebar **bell** (footer, with its own unread
badge) stays as shipped; the new nav badges are a second, per-channel signal.

Verification (this session):

- `php artisan test` → **179/179, 619 assertions**; `pint --dirty` clean.
- Browser e2e (headless Chromium, Arabic UI): no standalone notifications card;
  contacts card reads total `3` with `2 جديد — استفسارات من الموقع`; a channel
  with no unread rows shows only its blurb (no `جديد`); two sidebar nav badges
  reading `1` and `2`. Screenshot: `/tmp/opencode/nav-badge-dashboard.png`.
  Dev DB restored to baseline (1 contact, 0 notifications).

Ceilings / notes:

- **"New" is global, not per-admin.** `read_at` lives on the lead row, so the
  badge means "nobody has opened this yet" — the same flag the row's "Mark as
  read" action clears, and the same number the dashboard card shows. The
  sidebar **bell** badge is the per-admin one (it counts that admin's unread
  notification rows). The two can legitimately differ; both are correct.
- Badge colour is `danger` for all four channels (Filament's default is
  `primary`); a single colour keeps the sidebar calm and reads as "needs
  attention" against the navy island.

## Update — 2026-10-20: unread rows highlighted (inbox treatment)

Owner request: *give a new message a different colour highlight so it stands
out — not just the "Mark as read" button next to it, like receiving an email.*

| Piece | File |
|---|---|
| `->recordClasses()` → `admin-row-unread` on unread rows | the 4 `*Table.php` files |
| Tint + leading accent bar, light and dark | `resources/views/filament/panels/admin-chrome.blade.php` |

Design:

- **Two signals, not one.** A 3.5% blue wash on the row (7% in dark) *plus* a
  3px inset accent bar on the first cell. The bar is the marker proper — it
  survives dark mode and reads for anyone who cannot distinguish the tint, so
  the state is never carried by colour alone.
- Hover still wins over the tint, or the row would look inert.
- Unlayered CSS in `admin-chrome.blade.php`, so it beats Filament's
  `@layer components` row background without `!important` — the same trick the
  rest of that file uses.
- The tint is deliberately light: body text on it stays well clear of 4.5:1.

Verification (this session):

- `php artisan test` → **180/180, 622 assertions**; `pint --dirty` clean. New
  test asserts the class appears on exactly one row when one of two contacts
  is read.
- Browser e2e (headless Chromium, Arabic UI, one unread + one read contact):
  exactly one highlighted row; computed background `rgba(29, 78, 216, 0.035)`;
  accent bar `rgb(29, 78, 216) 3px 0 0 0 inset`; the read row computed
  `rgba(0, 0, 0, 0)` (no tint); dark mode tint `rgba(96, 165, 250, 0.07)`.
  Screenshots: `/tmp/opencode/unread-highlight.png`,
  `/tmp/opencode/unread-highlight-dark.png`. Dev DB restored to baseline
  (1 contact, 0 notifications).

Ceiling: the highlight is driven by `read_at` on the lead row, so it is global
— once any admin marks a lead read, the row stops being highlighted for
everyone. That matches the nav badge and the row action; it is *not* the
per-admin bell. Making the highlight per-admin would need the read state moved
off the lead row.

## Update — 2026-10-20: dashboard ID column, properties thumbnail, placeholder fallback

Owner requests: *dashboard table shows an ID instead of photos; the properties
table shows only the main display photo; and a placeholder for broken images —
otherwise show the uploaded image.*

| Piece | File |
|---|---|
| Dashboard: photo column → `id` | `RecentListingsWidget.php` (label `admin.table.id`) |
| Properties: one main photo per row | `PropertiesTable.php` — `ImageColumn::make('admin_image_url')` |
| Resolver: URL only when the file is servable here | `Property::getAdminImageUrlAttribute()` |
| Placeholder (inline data-URI SVG) | `ImageUpload::placeholderDataUri()` |
| Tests (5) | `tests/Feature/AdminPropertyThumbnailTest.php` |

### Two real bugs found and fixed while verifying

1. **`->disk('public')` rendered `src=""`.** `ImageColumn::getImageUrl()` only
   passes a value through untouched when `FILTER_VALIDATE_URL` accepts it; a
   root-relative path like `/properties/p15-1.webp` falls through to the disk,
   fails `exists()`, and returns null. Dropping `->disk()` fixed it.
2. **The demo fixtures are frontend assets.** `frontend/public/properties/`
   is served by the Vite frontend; the admin runs on the backend origin, so
   those paths 404 there. 10 of the 12 listings with a cover photo were
   affected. **Pre-existing** — the old `images` column had the identical
   problem, so nothing regressed.

### What actually resolves (verified)

- **Real uploads work.** Filament stores them on the `public` disk as
  `properties/<ULID>.ext`; the admin serves them at `/storage/...` (200,
  `image/jpeg`, 152 KB measured). These render as the real photo.
- **Demo fixtures** have no file behind the path on this origin → placeholder.
- **No image at all** → placeholder.

### Verification (this session)

- `php artisan test` → **185/185, 630 assertions**; `pint --dirty` clean.
- Browser e2e (headless Chromium, Arabic UI): dashboard headers are
  `الرقم, العنوان, …` with **no** photo column and zero images rendered; ID
  cells numeric. Properties: 10 rows → 10 images, **no broken images, no empty
  `src`**, no failed image requests. Page 4 renders a **real** upload
  (`http://localhost:8000/storage/properties/01M4JSYTHWEBVJC782K1NTEW4Z.jpeg`,
  `complete && naturalWidth > 0`) alongside 9 placeholders.
  Screenshots: `/tmp/opencode/dash-id-column.png`,
  `/tmp/opencode/properties-mixed.png`,
  `/tmp/opencode/properties-real-upload.png`.

### Ceiling

`admin_image_url` does one `file_exists` per row per render. Fine for a
paginated admin table (10–50 rows); if the list ever grows, store a
resolved-URL column written on save. Marked `ponytail:` in the model.

---

## 2026-10-20 — Owner requests: pagination, chronological ID, image watermark

Three owner-requested changes, all implemented and verified in the browser.

### 1. Pagination buttons always visible, greyed when unavailable

`resources/views/vendor/filament/components/pagination/index.blade.php` — a
full copy of the vendor view with the two guards around the prev/next
**buttons** removed. The buttons always render, carrying
`:disabled="! $canGoBack"` / `:disabled="! $canGoForward"` and a conditional
`:wire:click` (null when the direction is unavailable, so a disabled button
cannot fire). Numbered items keep their guards — a disabled "1" is noise.

Verified in the browser on `/admin/properties` (50 rows, 5 pages):
- page 1: Previous `disabled: true`, no `wire:click`; Next enabled with handler
- page 5: Previous enabled with handler; Next `disabled: true`, no handler

**Ceiling:** this is a view override, so a Filament upgrade that changes the
pagination markup will silently stop applying. Re-check on upgrade.

### 2. Dashboard ID column shows chronological sequence, not raw DB id

`RecentListingsWidget::table()` now selects
`ROW_NUMBER() OVER (ORDER BY created_at ASC, id ASC) as seq` and renders
`TextColumn::make('seq')`. The raw ids had 7 gaps across 50 rows (15–71);
the sequence closes them and renumbers on delete.

Verified in the browser: the dashboard ID column reads 50, 49, 48, 47, 46, 45
top to bottom — newest first, contiguous.

**Ceiling:** `ROW_NUMBER()` needs MySQL 8+ / SQLite 3.25+. Both are in use.

### 3. Uploaded images watermarked with the company logo

`app/Support/ImageWatermark.php` (GD only — no Imagick, no Intervention).
`apply(string $path, ?string $logoPath = null): bool` loads the photo, scales
`public/logo.png` to 35% of the shorter side, and blends it centred at 35%
opacity. Returns false on any failure.

The blend is done pixel by pixel rather than with `imagecopy`: GD has no
per-layer opacity, and a JPEG has no alpha channel, so raising the stamped
pixel's alpha does nothing. Each pixel is mixed toward the logo colour by the
logo's own coverage (its alpha) times the target opacity — which keeps the
logo's transparent background fully transparent and makes the glyph
semi-transparent.

Wired into both `image` and `images` FileUpload fields in `PropertyForm.php`
via `saveUploadedFileUsing()` → `ImageUpload::watermarkStored()`. A watermark
failure is caught and reported; the original upload is kept, so a user never
loses a photo to a watermark error.

Verified numerically (the model cannot view images):
- flat 40,90,160 photo, logo glyph 15,148,217 → glyph pixels blend to
  31,110,179, matching the expected 35% blend 31,110,180
- transparent logo areas leave the photo at 40,90,159 — the photo shows through
- watermark bounding box centred at 487,359 vs image centre 480,360

**Ceiling:** JPEG is re-encoded at quality 90; avif is skipped when
`imageavif` is unavailable. The pixel loop is bounded by the logo size, not
the photo, so cost is constant per upload.

### Tests

`tests/Feature/ImageWatermarkTest.php` — 5 tests: centre watermarked and edges
untouched, semi-transparent (not a solid block), transparent background shows
the photo through, missing file returns false, failed watermark never loses
the upload.

Suite: **190/190 green, 642 assertions** (was 185/630). Pint clean.
Dev DB restored to baseline: 1 contact, 0 notifications, 50 properties.

---

## 2026-10-20 — Notification panel position + clickable notifications

Two owner requests on the admin bell.

### 1. Panel opens from the left, next to the bell

The bell sits at the bottom of the sidebar, but Filament's slide-over opened
from the right edge — sending the admin across the whole screen to read a
notification they had just clicked.

`resources/views/vendor/filament-notifications/database-notifications.blade.php`
— a copy of the vendor view with one change: `:slide-over-position="SlideOverPosition::Start"`.
There is no panel-level config for this; the vendor blade hardcodes the
default (`End`), so a view override is the only route.

Verified in the browser: the modal carries `fi-modal-slide-over-from-start`
(and no `-from-end`), and the window sits at `left: 0, right: 448` on a
1440px viewport. Filament's own CSS handles RTL (`rtl:translate-x-full`), so
this is correct in the Arabic panel too.

**Ceiling:** a view override, so a Filament upgrade that changes this view
silently stops applying. Re-check on upgrade.

### 2. Notifications are clickable and deep-link to the source

Filament's `Notification::fromArray()` maps a fixed key set — `actions`,
`view`, `viewData`, `body`, `color`, `duration`, `status`, `icon`,
`iconColor`, `title`. **There is no `url` key**, so a bare `url` in the stored
payload is silently dropped. The supported mechanism is an `action` carrying a
url (`Action::fromArray()` maps `url` at line 265).

`NewLeadNotification::toDatabase()` now emits an `actions` entry built by
`viewAction()`, and `urlFor(Model)` maps the lead model to its resource index
route. Leads have no edit page, so the index is the destination. An unknown
lead type returns null and degrades to a plain notification rather than a
broken link.

Verified in the browser: the "عرض" (View) link renders with
`href=".../admin/contacts"`, and clicking it navigates to `/admin/contacts`
with the table rendered (heading "رسائل").

### Dev-environment note (not a code bug)

`APP_URL=http://localhost:8000` while the dev server is browsed at
`127.0.0.1:8000`. With `SESSION_DOMAIN=null` the session cookie is bound to
the login host, so clicking a generated link crosses origins, drops the
cookie, and bounces to the login page. On the host `APP_URL` names, the click
works end to end. **In production `APP_URL` must match the real domain**, or
every generated admin link will do this.

### Tests

`LeadNotificationsTest` gained 4 tests: the payload carries a view action with
the right url/colour/mark-as-read, each of the four lead types links to its own
resource list, a model with no resource degrades to null, and the panel renders
`fi-modal-slide-over-from-start` (not `-from-end`).

Suite: **194/194 green, 658 assertions** (was 190/642). Pint clean.

### 3. Panel no longer overlaps the sidebar

The slide-over is pinned to the viewport (`inset: 0`), so opening it from the
start edge landed it ON TOP of the sidebar and 128px into the content — the
opposite of "next to the bell".

Fixed in `resources/views/filament/panels/admin-chrome.blade.php` (unlayered
CSS, the established pattern here for beating Filament's `@layer components`):

- `margin-inline-start: var(--sidebar-width)` on the slide-over window, so it
  starts where the sidebar ends. `--sidebar-width` is set by Filament's layout
  (20rem), so this tracks the real sidebar rather than a hardcoded number.
- the same inset on `.fi-modal-close-overlay`, so the backdrop does not dim the
  sidebar the panel now sits beside.
- both scoped to `@media (min-width: 64rem)`: below `lg` the sidebar is an
  off-canvas drawer and the panel should still use the full width.

Logical properties (`margin-inline-start`, `inset-inline-start`) rather than
physical ones, so the offset flips with the panel's direction.

Verified in the browser at 1440px:
- LTR: sidebar `0–320`, panel `320–768`, `overlapsSidebar: false`
- forced RTL: sidebar `1120–1440`, panel `672–1120`, `overlapsSidebar: false`
  (`marginRight: 320px` — the logical property flipped as intended)

**Note:** the panel currently renders `lang="ar"` but `dir="ltr"` — a
pre-existing layout inconsistency, not caused by this change. The offset is
correct in both directions, so it keeps working if the direction is fixed.

Suite: **195/195 green, 661 assertions**. Pint clean.

### 4. Panel slides out from UNDER the sidebar

Filament stacks the slide-over container and its backdrop at `z-40`, above the
sidebar (`z-20` at `lg`), so the panel rendered over the sidebar rather than
emerging from behind it.

Added to the same `@media (min-width: 64rem)` block in
`admin-chrome.blade.php`:
- `z-index: 10` on `.fi-modal-window-ctn` — below the sidebar (z-20), above
  the page content.
- `z-index: 10` on `.fi-modal-close-overlay` — so the backdrop does not dim
  the sidebar either.

Verified in the browser at 1440px:
- stacking: container `z-10`, sidebar `z-20`
- hit-test at the panel centre returns `fi-modal-content` (`insidePanel: true`)
  — the panel is still above the page content and interactive
- hit-test over the sidebar returns a sidebar element (`insideSidebar: true`)
  — the sidebar is fully visible and not dimmed
- the notification link still navigates to `/admin/contacts`
- RTL: panel `672–1120`, sidebar `1120–1440`, no overlap

Suite: **196/196 green, 662 assertions**. Pint clean.

### 5. Bell toggles the panel; notifications persist until pressed

**Toggle.** Filament's modal trigger only ever dispatches `open-modal`
(`vendor/filament/support/resources/views/components/modal/index.blade.php:103`),
so a second click on the bell did nothing. The override's trigger slot now
wraps the button in a capture-phase handler that reads the modal's own
`fi-modal-open` class and dispatches `close-modal` instead when it is open,
with `stopImmediatePropagation()` so the open dispatch does not also fire.

**Persistence.** Every notification card is wrapped in Alpine's
`notificationComponent`, whose `init()` starts a `durationTimeout` unless
`duration === 'persistent'`. When it fires, `close()` dispatches
`notificationClosed`, which `DatabaseNotifications::removeNotification()`
handles by **DELETING the row** — a notification would vanish unread. The
payload already carried `duration: 'persistent'`; this is now covered by a
test so it cannot be dropped silently.

Verified in the browser:
- click 1 → `open: true`, 1 row; click 2 → `open: false`, 1 row; click 3 →
  `open: true`, 1 row
- 8s idle with the panel open (longer than the 6s auto-dismiss) → still
  `open: true`, still 1 row, and the row is still in the database
- pressing the notification's link → navigates to `/admin/contacts` and sets
  `read_at` on the row

Suite: **198/198 green, 667 assertions**. Pint clean.

### 6. Panel fits below the topbar

The slide-over is pinned to the viewport (`inset: 0`), so its top edge sat at
`top: 0` — behind the 60px topbar, hiding the panel header.

Added to the same `@media (min-width: 64rem)` block in
`admin-chrome.blade.php`:
- `margin-block-start: var(--topbar-height)` on the window, so it starts where
  the topbar ends.
- `height: calc(100dvh - var(--topbar-height))`, so it still reaches the
  bottom of the viewport instead of overflowing.
- the same `inset-block-start` on the backdrop, so the topbar is not dimmed.

`--topbar-height` is the variable the topbar itself uses (this project
re-points it to 60px), so the panel and the topbar cannot drift apart.

Verified in the browser at 1440px:
- panel `top: 60`, `bottom: 900`, height `840`; topbar bottom `60` — fits below
- hit-test 20px inside the panel's top edge returns `fi-modal-header`
  (`insidePanel: true`) — the header is now visible, where it was hidden before
- hit-test on the topbar returns `fi-topbar` (`insideTopbar: true`) — the
  topbar is not covered
- the notification link still navigates to `/admin/contacts`
- RTL: panel `top: 60`, fits below the topbar

Suite: **199/199 green, 669 assertions**. Pint clean.

### 7. Panel is an inbox: read notifications leave it

Filament's `getNotificationsQuery()` returns every stored notification
regardless of `read_at`, so a notification the admin had already handled on its
resource page stayed in the panel forever.

`app/Filament/Livewire/DatabaseNotifications.php` extends the panel component
and adds `whereNull('read_at')` to the query. Wired in via the
`livewireComponent:` argument of `->databaseNotifications()` in
`AdminPanelProvider`.

**Gotcha worth recording:** the subclass must extend
`Filament\Livewire\DatabaseNotifications` (the *panel* class), not
`Filament\Notifications\Livewire\DatabaseNotifications`. The panel class is
what supplies `getUser()`, `getPollingInterval()` and `getTrigger()`; extending
the lower class drops all three and the bell button silently vanishes from the
sidebar with no error. A test now asserts the correct parent.

Verified in the browser with 3 unread + 2 read:
- panel lists 3 rows, all unread; the 2 read ones are absent
- bell badge reads 3, matching the panel
- marking one read drops the panel to 2 rows and the badge to 2

Suite: **201/201 green, 673 assertions**. Pint clean.

### 8. Notification titles follow the reader's language

Titles were hardcoded English literals in `LeadController::notifyAdmins()`, so an
Arabic admin saw "New message" over an Arabic panel.

The title is now stored as a **translation key** (`admin.notifications.new_message`)
and resolved at render time in `App\Filament\Livewire\DatabaseNotifications::getNotification()`.

Translating at send time would have been the smaller diff and the wrong one: a
notification is written once but read by whoever opens the panel, so a literal
freezes the title in the sender's locale. Verified in the browser — the *same
stored rows* render `New message` under `en` and `رسالة جديدة` under `ar`.

`__()` returns the key unchanged when no translation exists, so an unknown key
degrades to readable text rather than an empty title (tested).

Keys added to `lang/{ar,en}/admin.php`: `new_message`, `new_subscriber`,
`new_land_offer`, `new_property_request`.

**Existing rows:** rows written before this change hold literals and keep their
English titles. Cleared in dev; production should clear `notifications` on
deploy (they are an inbox — read rows already leave the panel).

### 9. Bell moved above Dashboard

Filament only renders the bell in the sidebar **footer** (`.fi-sidebar-footer`,
`vendor/filament/filament/resources/views/livewire/sidebar.blade.php:207`), which
is why it sat at the bottom.

`resources/views/filament/panels/sidebar-notifications.blade.php` renders the
same Livewire component at `PanelsRenderHook::SIDEBAR_NAV_START`, and
`admin-chrome.blade.php` hides the footer instance (`.fi-sidebar-footer > .fi-no-database`).
Both instances would otherwise be live and the panel would open twice.

Verified: one visible bell at `top:92` inside `.fi-sidebar-nav`, Dashboard at
`top:170`; footer instance hidden; second click closes the panel (no
double-toggle).

Suite: **204/204 green, 677 assertions**. Pint clean.

### 10. Divider under the bell, stray rule removed from the sidebar foot

Two CSS changes in `admin-chrome.blade.php`:

- **Divider added** between the bell and Dashboard: the nav-start bell gets
  `padding-block-end` + `margin-block-end` (0.75rem each) and a 1px
  `border-block-end` in `currentColor` at 10% — logical properties, so it
  renders correctly in both LTR and RTL.
- **Stray rule removed** at the bottom: hiding the footer's only child left the
  footer itself rendering as a 13px-tall empty box carrying its own
  `border-top`. `.fi-sidebar-footer:not(:has(> :not(.fi-no-database)))` now drops
  the whole footer when nothing visible remains, while still keeping it if the
  user menu is ever moved into the sidebar.

Verified: bell bottom 145, divider 144, Dashboard top 185 (40px gap); footer
`display: none`, height 0; panel still opens on click.

Suite: **204/204 green, 677 assertions**. Pint clean.

### 11. Admin panel responsive for small screens

Filament's own mobile behaviour was already correct (off-canvas sidebar, full-width
main, topbar toggle). The gap was tables: a 5-column table in a 356px window
scrolled sideways, so a row could not be read without horizontal scrolling.

**Fix — Filament's built-in stacked mode, not hand-rolled CSS.**
`->stackedOnMobile()` on all nine `*Table::configure()` classes plus
`RecentListingsWidget` (a widget table, so the resource change did not reach it).
Filament then hides the header row below `sm` and emits `fi-ta-cell-label` from
`$column->getLabel()` — already translated, so no label duplication.

Verified at 390px: every table fits the viewport (356px), header hidden, labels
present, no page overflow. At 1440px the header is visible and tables are full
width — desktop unchanged.

**Two bugs found while verifying:**

1. **Pagination overflowed the viewport.** The Next button measured 386px wide in
   a 390px window (right edge 547). Root cause was not layout: the button
   rendered the raw key `filament::components.pagination.actions.next.label`
   instead of `التالي`. The untranslated key is a long string, so the button
   stretched. Previous resolved correctly from the same file and the same
   `__()` call — cause not identified despite checking the lang file (key
   present, parses, both locales), the compiled view, and the loaded lang paths.
   Worked around by using the project's own keys (`admin.pagination.previous` /
   `admin.pagination.next`) in the pagination override, which also puts the
   wording under the project's control. Next is now 56px and the nav fits (373
   of 390).
2. **Dashboard recent-listings table was not stacked** — it is a widget table, so
   `->stackedOnMobile()` on the resource tables did not reach it. Added there too.

Suite: **204/204 green, 677 assertions**. Pint clean.

### 12. Notification panel verified on mobile; stacked cards restyled

**Panel at 390px (the last open gap).** The sidebar is an off-canvas drawer, so
the bell is reached by opening the drawer first. Verified: bell present at
`top:92` once the drawer is open; the panel opens full-screen (390x844,
`left:0 right:0 top:0`) with 6 rows rendered and no page overflow. The
`min-width: 64rem` scoping is correct — below that the panel takes the full
width rather than being offset past a sidebar that is not on screen.

**Stacked cards restyled.** Filament's stacked mode produced a flat list: rows
transparent, only a hairline divider, label/value pairs running together. Below
40rem each row is now a card — `--admin-card-bg` surface, 12px radius, 14/16px
padding, 1px `--admin-card-line` border, `--admin-card-shadow`, and a 12px gap
between cards. Labels became 12px uppercase captions in `--admin-th-fg`; the
first data field (the record's identity) is 16px/600; the actions cell gets a
rule above it so it does not read as another field.

Reused the existing token set rather than adding new variables, so dark mode
comes for free — verified: dark card bg `rgba(96,165,250,0.07)`, label
`rgb(148,163,184)`, unread border blue.

`:first-of-type` initially hit the leading selection cell (no content), leaving
the name unstyled; fixed with `:has(.fi-ta-cell-content)` plus a
`.fi-ta-selection-cell + .fi-ta-cell` fallback.

Desktop verified unchanged at 1440px: `display: table-row`, no radius, no card
border, labels `display: none`.

Suite: **204/204 green, 677 assertions**. Pint clean. Dev DB notifications
restored to 0.

### 13. Stacked cards tightened

Card padding 14/16px -> 10/12px, gap between cards 12px -> 8px, space between
fields 10px -> 6px, actions separator 12px -> 8px. Row height 443px -> 407px
(36px shorter per row, ~9% more rows per screen).

Card surface, radius, border, unread accent, 16px/600 identity field and dark
mode all verified unchanged. Desktop still `display: table-row` with no card
styling at 1440px.

Suite: **204/204 green, 677 assertions**. Pint clean.

### 14. Stacked cards: label/value pairs on one row

Each field was a caption stacked above its value. Now the cell is a flex row —
label on the start edge, value on the end edge — so a card reads as a list of
label/value pairs.

The label column is a fixed `inline-size: 7rem` with `flex: none`, so every
value starts at the same x (measured: labels at x=30, values at x=154). A ragged
start edge would make values hard to scan down. The value takes the rest with
`flex: 1 1 auto; min-inline-size: 0` so long values wrap instead of overflowing.

Row height 407px -> 297px (110px shorter) — the label no longer takes its own
line.

Logical properties throughout (`inline-size`, `min-inline-size`), so the layout
flips with direction. Verified by forcing `dir="rtl"`: label moves to the right
edge (248-360), value to the left (30-236), no overflow. Note the panel renders
`dir="ltr"` today (pre-existing inconsistency — panel locale is `ar`), so this
is direction-safe but not yet exercised by the real page.

Identity field still 16px/600; dark mode and desktop unchanged (desktop still
`display: table-row`, labels `display: none`).

Suite: **204/204 green, 677 assertions**. Pint clean.

### 15. Table direction follows the language (dashboard + properties)

**Root cause of the LTR-in-Arabic panel:** `lang/vendor/filament-panels/ar/layout.php`
pins `'direction' => 'ltr'`, overriding the vendor default of `rtl`. That was
deliberate — it stops the sidebar and topbar swapping sides when the language is
toggled. Filament reads this key in
`vendor/filament/filament/resources/views/components/layout/base.blade.php:16`.

Owner chose to keep the chrome pinned and flip **only the table content**, so the
pin stays intact.

Added a locale-conditional `<style>` block at the end of `admin-chrome.blade.php`,
guarded by `@if (app()->getLocale() === 'ar')`:

- `.fi-ta-table { direction: rtl }` — columns read right-to-left
- `th, td { text-align: right }` — normalises both `text-align: start` and the
  physical `left` Filament sets on some cells
- `unicode-bidi: isolate` on `.admin-num` / `.fi-ta-text-item` so numbers, dates
  and prices keep LTR order inside the RTL table

Verified at 1440px:
- Dashboard AR: `tableDir: rtl`, first column x=1297 (was 353); EN: `ltr`, x=353
- Properties AR: checkbox 1392, Photo 1320, Title 1117, Type 1008 (descending =
  RTL); EN: 353, 401, 480, 683 (ascending = LTR)
- Chrome unchanged in both: `htmlDir`/`bodyDir` stay `ltr`, sidebar and topbar do
  not move
- Language switching confirmed: `الرقم` <-> `ID`

Stacked cards at 390px also flip correctly: AR label at x=248 (start/right),
value at x=30; EN label at x=30, value at x=154. Row height 297px in both, no
overflow.

**Separate gap found, not fixed (out of scope):** 70 column labels across all
nine tables are hardcoded English literals (`->label('Name')`) rather than
translation keys, so column headers stay English in Arabic. Needs a decision —
see the note below.

Suite: **204/204 green, 677 assertions**. Pint clean.

### 16. Table values centred, headers unchanged

Values are now centred in their column in **both** languages; headers keep their
start alignment (right in Arabic, left in English).

The rule targets the `td` **and** its inner wrappers (`.fi-ta-cell-content`,
`.fi-ta-text-item`, `.fi-ta-col`) — the inner wrapper carries its own
`text-align`, so setting only the `td` leaves the text aligned inside a centred
box.

Placed in an unconditional `<style>` block after the `@endif`, so it applies
whichever locale is active; the direction and header-alignment rules stay inside
the Arabic-only block.

Verified at 1440px:
- AR: header `right`, values `center`
- EN: header `start`, values `center`
- No overflow in either

Stacked cards at 390px unaffected (the cell is a flex row there, so the
label/value pair layout still holds): AR label x=248 / value x=30, EN label
x=30 / value x=154, row height 297px both, no overflow. All nine tables still
stack.

Suite: **204/204 green, 677 assertions**. Pint clean.

### 17. Header alignment fixed; column labels translated

**Header alignment — the real cause.** The header cell wraps its label in a
**flex sort button** (`fi-ta-header-cell-sort-btn`), so `text-align` on the `th`
has no effect on the text position — the button's `justify-content` is the
actual lever. Filament's own `fi-align-*` classes set both
(`vendor/filament/tables/resources/css/header-cell.css:15-40`), but this version
exposes no `alignment()` method, so both are set in CSS.

Added `justify-content: flex-end` on the sort button inside the Arabic block.
Verified: AR button content at the right edge (1304 of 1320), EN at the left
(496 of 480) — header at the start edge in both; values `center` in both.

**Column labels translated.** 70 hardcoded English literals across all nine
tables (`->label('Name')`) replaced with `__('admin.columns.*')`. 39 distinct
labels — keys are shared where a label repeats across resources ("Name", "Type",
"Governorate" each appear in several tables).

New `columns` section added to `lang/{ar,en}/admin.php`.

Verified in the browser, all nine tables:
- AR properties: الصورة، العنوان، النوع، السعر، المساحة، المحافظة، مميّز، منشور
- EN properties: Photo, Title, Type, Price, Area, Governorate, Featured, Published
- AR contacts: الاسم، البريد الإلكتروني، الموضوع، الرسالة، تاريخ الاستلام
- entrustments / property-requests / governorates / directorates /
  property-types / site-settings / newsletters all confirmed translated

No hardcoded `->label('...')` literals remain in any table or widget.

Suite: **204/204 green, 677 assertions**. Pint clean.

### 18. Correction: header alignment in Arabic was wrong

Section 17 recorded `justify-content: flex-end` as the fix. **That was wrong** —
measured, the Arabic header glyph sat 138px from the right edge, not at it.

Cause: in an RTL container `flex-end` is the **left** edge and `flex-start` is
the right. The value was set as if the container were LTR. Corrected to
`flex-start`.

The redundant `text-align: right` on the `th` was dropped at the same time — the
sort button is a flex container, so `text-align` on the `th` never affected the
label position.

Verified by measuring the glyph box (not the wrapper) against the cell box, all
nine tables, both languages — 18 combinations:

- AR: header 16px from the **right** edge, values centred
- EN: header 16px from the **left** edge, values centred
- `headersOffEdge: []` and `valuesOffCenter: 0` in every case

The 16px is the cell's own padding, so the header sits flush against the start
edge.

Suite: **204/204 green, 677 assertions**. Pint clean.

### 19. Correction: direction and alignment were mobile-only all along

Sections 15-18 applied RTL direction, header alignment and value centering to
the **whole table**. The owner's instructions were about the **mobile stacked
view** — the desktop table should never have been touched. All three are now
scoped to `max-width: 40rem`.

Removed from desktop:
- `.fi-ta-table { direction: rtl }` (Arabic)
- `justify-content` on the header sort button (Arabic)
- the unconditional `text-align: center` block on `td` and its wrappers

Kept on mobile: the RTL direction and the `unicode-bidi: isolate` guard for
numbers/dates/prices, both inside the Arabic `@media (max-width: 40rem)` block.

Verified:

| | desktop 1440 | mobile 390 |
|---|---|---|
| AR | `ltr`, `start`, `flex-start`, `table-row` | `rtl`, label x=248 (start/right), value x=30 |
| EN | `ltr`, `start`, `flex-start`, `table-row` | `ltr`, label x=30 (start/left), value x=154 |

Desktop is byte-identical in both languages and matches Filament's default.
Mobile cards keep the 12px radius, the label/value pair layout and no overflow.

Suite: **204/204 green, 677 assertions**. Pint clean.

### 20. Dashboard widget heading was left-aligned above an RTL table

The dashboard table cells were already correct (label x=248, value x=30 — same
as properties). The misalignment was the **widget heading** `أحدث العقارات`,
which sat at `left: 33` while the table below it read right-to-left.

Cause: `.fi-ta-header-heading` is a **sibling** of `.fi-ta-table`, not a
descendant, so the `direction: rtl` rule never reached it. It stayed
`text-align: start` in an LTR container, which is the left edge.

The properties page has no table heading — its title is the page `h1` — which is
why only the dashboard looked wrong.

Fixed inside the Arabic mobile block:

    .fi-wi-table .fi-ta-header-heading { text-align: right }

Verified by measuring the glyph box against the heading box:
- AR: glyph right edge 357, flush with the cell's right edge (`atStartEdge: true`)
- EN: heading at the left edge (`atStartEdge: true`)

Desktop unchanged (`ltr`, `start`, `table-row` in both languages); mobile cards
unchanged (AR label x=248 / value x=30, EN label x=30 / value x=154).

Suite: **204/204 green, 677 assertions**. Pint clean.

### 21. Units translated; dashboard numeric cells no longer flip LTR

**Units.** `' JOD'` and `' m²'` were hardcoded in three `formatStateUsing`
callbacks (PropertiesTable price + size, RecentListingsWidget price). Replaced
with `__('admin.units.currency')` / `__('admin.units.area')`; new `units` section
in `lang/{ar,en}/admin.php` (`د.أ` / `م²`).

Verified: AR `1 د.أ`, `1 م²`; EN `1 JOD`, `1 m²`.

**Dashboard misalignment — root cause.** The dashboard widget applies
`->extraAttributes(['class' => 'admin-num'])` to its **seq** and **price**
columns; the properties table does not. `.admin-num` sets `direction: ltr`
(admin-chrome.blade.php:514), so those two cells rendered LTR inside an RTL card
— the number landed on the left and the Arabic unit on the right. Measured:
dashboard price cell `deepDir: ltr`, properties price cell `deepDir: rtl`, same
value.

`.admin-num` is correct on the desktop table, where keeping numbers LTR is
intended. On mobile it fights the card layout.

Fixed inside the Arabic mobile block by overriding `direction: inherit` while
keeping `unicode-bidi: isolate` — the digits stay in order without flipping the
cell.

Verified: every cell in both tables now reports `deepDir: rtl`. Desktop
unchanged (`ltr`, `start`, `table-row`); mobile cards unchanged (AR label x=248 /
value x=30, EN label x=30 / value x=154).

Suite: **204/204 green, 677 assertions**. Pint clean.

### 22. Card checkbox now follows the language

The selection checkbox sat on the **left in Arabic** and the **right in
English** — backwards. Everything else in the card already flipped.

Cause: Filament absolutely positions the selection cell at the **end** edge
(`vendor/filament/tables/resources/css/table.css:84` —
`absolute end-4 top-0 pe-4`). In an RTL card the end edge is the left, so the
box landed opposite the right-aligned labels. Because the cell is
`position: absolute`, it takes no part in the row's layout — `display: flex`,
`margin-inline-start: auto`, `float: inline-end` and `align-self` were all tried
and none moved it.

Fixed by overriding the inset on mobile:

    inset-inline-end: auto;
    inset-inline-start: 1rem;

Verified: AR checkbox `l: 324` (right/start), EN `l: 34` (left/start), both
`checkboxAtStart: true`, width back to 16px.

**Regression caught and reverted:** an earlier attempt set `display: flex` on the
selection cell, which made the checkbox a flex item and collapsed it to
`width: 0px`. Reverted before shipping.

Desktop unchanged (`ltr`, `start`, `table-row`); mobile cards unchanged
(AR label x=248 / value x=30, EN label x=30 / value x=154).

Suite: **204/204 green, 677 assertions**. Pint clean.

### 23. Welcome band and stat cards now RTL in Arabic

Both were `dir: ltr` / `text-align: start`, so Arabic text sat on the left.

- `.admin-band` (welcome message) — no direction handling at all
- `.fi-wi-stats-overview-stat` — the label row used `flex-direction: row-reverse`
  to put the label left and the icon tile right. `row-reverse` is **physical**,
  so it does not follow the language.

Scoped with `html[lang="ar"]`, the same signal already used for the uppercase
override — the panel's `dir` stays `ltr`
(lang/vendor/filament-panels/ar/layout.php), so `lang` is the only locale signal
available in CSS.

Added:
- `text-align: right` on the band, its name, tagline and eyebrow
- `flex-direction: row` on the stat label row (undoing `row-reverse`, so the
  icon moves to the left and the label starts at the right edge)
- `text-align: right` on the stat label, value and description

Verified at 390px and 1440px:
- AR: band `right`; stat label `right` at x=302-349; icon tile left at x=41-81
- EN: band `start`; stat label `start` at x=41-100; icon tile right at x=309-349

Owner confirmed these apply on **both** mobile and desktop (unlike the table
direction, which is mobile-only).

Suite: **204/204 green, 677 assertions**. Pint clean.

### 24. Table chrome (toolbar, search, pagination) now follows the language

The table's surrounding controls did not flip at all — identical in both
languages, all `dir: ltr`.

Cause: the toolbar, search field and pagination sit **outside** `.fi-ta-table`
(they are siblings under `.fi-ta-ctn`), so the table's own `direction` never
reached them. The search stayed on the left while the cells read right-to-left.

Added, scoped to `.fi-ta-ctn` and applied at every width (these are the table's
controls, not the stacked-card layout):

    .fi-ta-ctn .fi-ta-header-toolbar,
    .fi-ta-ctn .fi-ta-search-field,
    .fi-ta-ctn .fi-pagination { direction: rtl }

Verified at 1440px and 390px:

| | Arabic | English |
|---|---|---|
| Search field | x=449-720 (left of actions) | x=1040-1311 |
| Toolbar actions | x=1383 (right) | x=377 (left) |
| Pagination "1" | x=612, then 573, 534... (RTL) | x=1114, then 1150, 1189... (LTR) |
| Mobile search | x=105-357 (right) | — |

The search and action buttons swap sides; the page numbers read in the correct
direction. No overflow at 390px.

Desktop table cells and mobile cards unchanged.

Suite: **204/204 green, 677 assertions**. Pint clean.
