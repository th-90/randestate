# Backend — Public API locale (`Accept-Language`) implementation

**Task:** Make the public read-only API respond in the client's language (`ar`/`en`), per the fixed contract, without changing existing behaviour or tests.
**State:** `done` — 85/85 tests green, Pint clean, no Arabic outside `lang/ar/`.

## Summary

| # | Item | Type | Location |
|---|------|------|----------|
| 1 | Symfony's test transport fabricates `Accept-Language: en-us,en;q=0.5` on every "no header" request — broke 4 existing Arabic tests until the harness was corrected | Defect found & fixed (test harness) | `vendor/symfony/http-foundation/Request.php:378`, fix at `backend/tests/TestCase.php:19` |
| 2 | Framework English validation fallback works for validator messages, but `validation.attributes` is an empty map in the bundled file — English inverted-range message printed raw keys (`validation.attributes.max_price`) | Defect found & fixed | `backend/lang/en/validation.php:205` |
| 3 | Unmatched-route 404 locale (`GET /api/does-not-exist`) — solved with a **globally prepended** middleware, before routing | Contract requirement | `backend/bootstrap/app.php:27`, `backend/app/Http/Middleware/SetApiLocaleFromAcceptLanguage.php:29` |
| 4 | All 9 hardcoded Arabic strings moved to translation files, byte-identical Arabic values | Contract requirement | `backend/lang/ar/api.php`, `backend/lang/en/api.php` |
| 5 | English success/error strings added (new client-facing English copy) | New content | `backend/lang/en/api.php` |

## Detail

### 1. The phantom `Accept-Language` (worst issue — it invalidated the contract's core assumption)

The contract says a request with **no** `Accept-Language` must fall back to `config('app.locale')`, and that the existing Arabic tests depend on this. In production that works: the middleware resolves no header → `config('app.locale')` → `ar` (`.env:7`).

But the test client does not reproduce production: Laravel's `MakesHttpRequests::call()` builds requests through `SymfonyRequest::create()` (`vendor/laravel/framework/src/Illuminate/Foundation/Testing/Concerns/MakesHttpRequests.php:633`), and Symfony's `create()` seeds `'HTTP_ACCEPT_LANGUAGE' => 'en-us,en;q=0.5'` as a server default (`vendor/symfony/http-foundation/Request.php:378`). So every test that "sends no header" actually arrives as an English client. Evidence — running the untouched existing contract test against the new middleware produced 4 failures:

```
$ php artisan test --compact tests/Feature/ApiErrorContractTest.php
# before the harness fix: 10 tests, 6 passed, 4 failed
- "message": "غير موجود."   + "message": "Not found."          (test_an_unknown_property…, line 24)
- "خطأ في الخادم."          + "Server error."                   (test_a_500…, line 65)
- "غير موجود."              + "Not found."                      (test_a_404…, line 74)
- "طلبات كثيرة جداً…"      + "Too many requests…"              (test_lead_throttling…, line 128)
```

The middleware cannot distinguish a fabricated header from a real one (they are byte-identical on the `Request`), and stripping `en-us,en;q=0.5` inside application code would mis-handle a genuine client sending that exact value — a contract violation, since `en;q=…` must resolve to `en`. The fix belongs in the layer that knows no header was ever sent: the test harness. `tests/TestCase.php:19` now seeds `protected $serverVariables = ['HTTP_ACCEPT_LANGUAGE' => ''];`, which `call()` merges before `Request::create()`, overriding the phantom default. Tests that pass an explicit header (`Accept-Language: en`) override the seed (`MakesHttpRequests.php:635`, `array_replace`). No existing test file or assertion was modified.

Verified: with the seed, a no-header `GET /api/does-not-exist` renders the Arabic default, and the full existing suite passes unchanged (see Verification).

### 2. English validation fallback — verdict

**The framework's English fallback does work** in this Laravel version (v13.34.0), for validator-generated messages:

- The translation loader is registered with the framework's bundled lang path: `FileLoader($app['files'], [__DIR__.'/lang', $app['path.lang']])` (`vendor/laravel/framework/src/Illuminate/Translation/TranslationServiceProvider.php:43`), so `lang/en/validation.php`'s absence is filled by the framework's English set.
- Missing `validation.attributes.*` keys fall back to humanisation: `return str_replace('_', ' ', Str::snake($attribute));` (`vendor/laravel/framework/src/Illuminate/Validation/Concerns/FormatsMessages.php:308`) → `first name`, not `first_name`.

Evidence — with **no** `lang/en/validation.php` present, this test passed on the first run:

```
$ php artisan test --compact tests/Feature/ApiLocaleTest.php
# test_validation_errors_render_in_english → PASSED
#   errors.first_name.0 === 'The first name field is required.'
#   (framework string: vendor/…/lang/en/validation.php:145)
```

**However**, the fallback does not cover lookups our own code makes with `__()` directly: `StorePropertyRequestRequest::validateRange()` interpolates `__('validation.attributes.'.$max)`, and the framework's bundled file ships `'attributes' => []`. Empirical failure from the first run:

```
'The validation.attributes.max_price must be greater than or equal to the validation.attributes.min_price.'
```

So I **did add** `lang/en/validation.php`: the framework's complete English set (copied from `vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php`, 202 lines) plus an `attributes` map mirroring the Arabic field list (`backend/lang/en/validation.php:205`, 20 entries matching `backend/lang/ar/validation.php:34-55`). The loader merges framework-then-app (`FileLoader::loadPaths`, `array_replace_recursive`), so the copy cannot drift into missing keys.

### 3. Unmatched-route 404 locale

Solved by registration scope, not by special-casing: the middleware is **prepended to the global stack** (`bootstrap/app.php:27`), which runs before routing — so it executes even for `GET /api/does-not-exist`, where the router itself throws `NotFoundHttpException`, and the locale is already set when `withExceptions`' renderer calls `__()`. Scoped (route-group) middleware would not run for unmatched routes at all. Proved by test rather than argued: `ApiLocaleTest::test_an_unmatched_api_path_renders_its_404_in_english` sends `Accept-Language: en` to an unmatched path and asserts `'Not found.'`.

The middleware is inert outside API paths (`SetApiLocaleFromAcceptLanguage.php:29`, `$request->is('api/*', 'api')`), so Filament (`/admin`) and web routes never have their locale touched.

### 4/5. Strings moved

Key namespace: one group file **`api`** — `lang/{ar,en}/api.php`:

| Key | Arabic (byte-identical to previous literal) | English |
|---|---|---|
| `api.not_found` | `غير موجود.` | `Not found.` |
| `api.rate_limited` | `طلبات كثيرة جداً. حاول مرة أخرى لاحقاً.` | `Too many requests. Please try again later.` |
| `api.server_error` | `خطأ في الخادم.` | `Server error.` |
| `api.contact_received` | `تم استلام رسالتك.` | `Your message has been received.` |
| `api.newsletter_subscribed` | `تم الاشتراك بنجاح.` | `Subscribed successfully.` |
| `api.entrustment_received` | `تم استلام عرضك.` | `Your offer has been received.` |
| `api.property_request_received` | `تم استلام طلبك.` | `Your request has been received.` |
| `api.range_inverted` | `يجب أن تكون قيمة %s أكبر من أو تساوي قيمة %s.` | `The %s must be greater than or equal to the %s.` |

Literals replaced with `__()`: `bootstrap/app.php:59,64,77`, `LeadController.php:22,33,40,47`, `StorePropertyRequestRequest.php:62`.

Parsing approach: `Request::getLanguages()` (quality-ordered by Symfony's `AcceptHeader`, region subtags already canonicalised) → collapse to primary tag → first supported tag wins → else `config('app.locale')`. `getPreferredLanguage()` was rejected deliberately: for a missing or unsupported header it returns `$locales[0]` — the first element of the supported list — which would return `ar` for `fr` instead of the configured fallback (`vendor/symfony/http-foundation/Request.php:1694-1714`, `if (!$preferredLanguages) return $locales[0];` … `return $locales[0];`).

## Verification

```
$ php artisan test --compact
{"tool":"phpunit","result":"passed","tests":85,"passed":85,"assertions":258,"duration_ms":2627}

$ vendor/bin/pint --dirty --format agent
{"tool":"pint","result":"passed"}

$ grep -rnP "[\x{0600}-\x{06FF}]" app bootstrap routes | grep -v lang/ || echo "CLEAN"
CLEAN
```

- Test counts: **before 75 tests / 219 assertions → after 85 tests / 258 assertions** (10 new tests in `tests/Feature/ApiLocaleTest.php`, 39 new assertions; the 75 existing tests and all their assertions untouched and passing).
- Because this directory is not a git repo, `--dirty`'s file selection is untrustworthy — I additionally ran Pint explicitly over every created/changed path (`vendor/bin/pint app/Http/Middleware/… tests/… bootstrap/app.php … lang/en lang/ar --format agent`) → `{"result":"passed"}`.
- New `ApiLocaleTest` covers: unmatched-path 404 in English; region subtag collapse (`en-US,en;q=0.9`); 422 message + `errors.*` in English; English inverted-range message with proper attribute names; all four lead success messages in English; 429 in English (11th post, with `Retry-After`); 500 in English; `fr` → Arabic default; no header → Arabic default; `ar-JO` → Arabic.

## Deliberately not done

- **`q=0` handling** (e.g. `en;q=0`): treated as present, not excluded. Not in the contract; real clients almost never send `q=0` for a language they list. Upgrade path: filter zero-quality items in `resolveLocale()` if a client ever needs it.
- **`config('app.locale')` default and `config/app.php`**: untouched, as required. Note the fallback value read is `config('app.locale')`, so it stays correct if `APP_LOCALE` changes.
- **Bare `/api` (no path segment)**: matched via `is('api/*', 'api')` so it also localises; there is no route there, so it 404s in the fallback locale — no contract case covers it.
- **Filament panel locale**: out of scope, untouched; the middleware early-returns for non-API paths.
- **`lang/ar/validation.php`**: unchanged (byte-for-byte) — its partial coverage merging with the framework fallback is pre-existing behaviour and still green.
