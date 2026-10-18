# Handoff — Security → Front Office

**Task:** Read-only security audit of `/home/admin/AGY/randestate` (Laravel backend + React frontend) requested by the user/Human; findings only, no fixes.
**State:** `done`

## Changed

Nothing. This was a read-only audit; no file in the project was edited. One new report was written:

| File | Change |
|---|---|
| `audits/2026-10-10-security-expert-web-audit.md` | Full findings report (new) |

## Verified

The audit's evidence is the `path:line` citations and greps inside the report. The commands that back the two "not committed / clean" claims:

```
$ git -C /home/admin/AGY/randestate rev-list --all --count
0
$ git -C /home/admin/AGY/randestate check-ignore -v backend/.env
backend/.gitignore:3:.env	backend/.env
$ grep -rn "DB::raw\|whereRaw\|orderByRaw\|selectRaw\|DB::select\|unserialize(\|shell_exec\|proc_open\|exec(\|eval(" --include="*.php" app/ routes/ config/ database/
(no output)
$ grep -rn "dangerouslySetInnerHTML\|innerHTML\|eval(\|new Function\|document.write" frontend/src/
(no output)
```

`ls frontend/dist/assets/` → `index-BHNP6Vi9.js` + `index-BHNP6Vi9.js.map` (sourcemap shipped).

## Not done / do not redo

**Deliberately not done:**
- **No fixes.** Per the Security department rule (`TEAM.md:53-56`) this is a stop, not a patch. The report is for the human to decide.
- **No dynamic testing** — the app was not run and no HTTP requests were issued. Every finding is reasoned from source plus the existing PHPUnit assertions.
- **No dependency CVE scan** (`composer.lock` / `package-lock.json`) — out of scope.

**Do not redo:**
- The public API is *already* solid on the items most people check first: property IDOR is closed by `PropertyController.php:114` (`abort_unless($property->is_published, 404)`) and identical 404 bodies for hidden vs missing (`ApiErrorContractTest.php:27-38`); the sort allow-list at `PropertyController.php:24-32` is real; the `search` scope binds every value; there is no raw SQL, no SSRF, no `dangerouslySetInnerHTML`. Don't spend a pass re-confirming these — they are cited in the report's closing section.
- The working-tree `.env` is **not** a committed-secret finding: zero commits, and `.gitignore:3` excludes it. Do not report it as "secrets committed".

**Open questions for Front Office / the human:**
- Are `ADMIN_PASSWORD` and `TRUSTED_PROXIES` set in the Laravel Cloud production environment? Findings 1 and 4 are both conditional on that and cannot be resolved from the repo. Needs the operator, not another code review.
- Does the production nginx execute `.php` under `/storage`? Finding 2's escalation to RCE depends on it.

## Evidence

Full citations are in `audits/2026-10-10-security-expert-web-audit.md`. The three findings that need a routing decision:

1. `backend/database/seeders/AdminUserSeeder.php:13-14,28-29` — default admin password fallback (Owner: **backend-engineer**; also **devops-engineer** to confirm the prod env var).
2. `backend/app/Filament/Resources/Properties/Schemas/PropertyForm.php:167-188` + Filament's `BaseFileUpload.php:136-137,261-268` — extension-preserving, MIME-only upload on the public disk (Owner: **backend-engineer**; web-server config check **devops-engineer**).
3. `backend/.env:4` + `backend/config/session.php:172` + `backend/bootstrap/app.php:41-46` — env/secret/cookie/proxy posture (Owner: **devops-engineer**).
