# Handoff — Backend → Frontend

**Task:** Backend implements server-side locale negotiation for the public API; the parallel client-side agent must now send `Accept-Language`.
**State:** `done`

## Changed

| File | Change |
|---|---|
| `backend/app/Http/Middleware/SetApiLocaleFromAcceptLanguage.php:1` | New global middleware: first supported tag in `Accept-Language` (`ar`/`en`, region subtags collapsed) sets the app locale; absent/unsupported header falls back to `config('app.locale')` (`ar`). Inert outside `/api`. |
| `backend/bootstrap/app.php:27` | Prepends that middleware to the global stack so the locale is set before routing/validation/exception rendering — unmatched-path 404s localise too. Lines 59/64/77 now use `__('api.*')`. |
| `backend/app/Http/Controllers/Api/LeadController.php:22,33,40,47` | Four success literals → `__('api.contact_received' / 'newsletter_subscribed' / 'entrustment_received' / 'property_request_received')`. |
| `backend/app/Http/Requests/StorePropertyRequestRequest.php:62` | Inverted-range literal → `__('api.range_inverted')` (sprintf `%s` args unchanged: max attribute, then min). |
| `backend/lang/ar/api.php` | New — 8 Arabic strings, byte-identical to the previous literals. |
| `backend/lang/en/api.php` | New — English mirror (copy deck below). |
| `backend/lang/en/validation.php` | New — framework English set + English `attributes` map (the framework's bundled file ships an empty one, which made English 422s print raw `validation.attributes.max_price` keys). |
| `backend/tests/Feature/ApiLocaleTest.php` | New — 10 tests covering the contract. |
| `backend/tests/TestCase.php:19` | Seeds `HTTP_ACCEPT_LANGUAGE => ''` — see "Do not redo". No existing test/assertion touched. |

**API contract for the client:** send `Accept-Language: <tag>` on `/api/*` requests. Supported: `ar`, `en` (region subtags like `en-US`/`ar-JO` collapse to the primary tag). No supported tag in the header → response is Arabic (`config('app.locale') = ar`). The response carries no locale indicator — the client picks the tag from its own UI locale.

English copy now live in `backend/lang/en/api.php` (e.g. `Not found.`, `Subscribed successfully.`, `Too many requests. Please try again later.`, `Server error.`) — coordinate there if copy changes; do not duplicate strings client-side.

## Verified

```
$ cd /home/admin/AGY/randestate/backend && php artisan test --compact
{"tool":"phpunit","result":"passed","tests":85,"passed":85,"assertions":258,"duration_ms":2627}
  (was 75 tests / 219 assertions before this task; the 75 are unchanged)

$ vendor/bin/pint --dirty --format agent
{"tool":"pint","result":"passed"}

$ grep -rnP "[\x{0600}-\x{06FF}]" app bootstrap routes | grep -v lang/ || echo "CLEAN"
CLEAN
```

Not run: browser-level checks (no frontend changes made); Filament `/admin` smoke beyond the existing `AdminPanelAccessTest`, which passes in the suite above.

## Not done / do not redo

**Deliberately not done:**
- `q=0` exclusion (`en;q=0` still resolves to `en`) — not in the contract; upgrade path noted in the audit.
- Response-side locale indicator (`Content-Language` header) — not in the contract; add only if `api-designer` asks.
- Filament panel locale — out of scope by task; the middleware early-returns for non-`/api` paths (`SetApiLocaleFromAcceptLanguage.php:29`).

**Do not redo:**
- **The phantom header trap.** Symfony's `Request::create()` fabricates `Accept-Language: en-us,en;q=0.5` for every request the Laravel test client makes (`vendor/symfony/http-foundation/Request.php:378`). A "no header" test is actually an English client until `tests/TestCase.php:19` neutralises it. If client-side tests suddenly get English responses — or Arabic when they expect English — look there first, not in the locale logic.
- Do not "fix" the middleware by special-casing the string `en-us,en;q=0.5`: a real client may legitimately send it, and the contract requires it to resolve to `en`.
- Do not move locale parsing to route-middleware scope: group middleware never runs for unmatched routes, which is exactly the `GET /api/does-not-exist` 404 case the contract requires localised.

**Open questions for Frontend:**
- Which UI states map to which tag (only `ar`/`en` are served; a device set to `fr` gets Arabic by fallback — confirm that is the product intent or raise it with `product-analyst`).

## Evidence

Full analysis, failure outputs before the harness fix, and citations: `audits/2026-10-07-backend-engineer-api-locale.md`.
