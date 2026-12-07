---
name: new-learnvow-feature
description: >-
  Standard end-to-end engineering workflow for building any new feature or module in LearnVow
  (Laravel 13 + Livewire 4 + Filament + Sanctum API). Use whenever implementing a new product
  feature, database table, admin screen, or API endpoint to ensure architecture, RBAC, EN/BN
  localization, Pest tests, and clean Git commits are never missed.
---

# LearnVow New Feature Engineering Workflow

Follow these 6 steps in order for every new LearnVow feature.

## Step 1 — Product Law & Prototype Alignment
1. Check `AGENTS.md` (locked stack, 7 roles, integer poisha money math, manual TrxID payments, R2 streaming).
2. If the feature touches UI or roles, inspect the relevant section of `docs/02-roles-and-permissions.md` and `docs/05-prototype-v3.21.html` (via browser, never raw HTML source).
3. If any business rule, role limit, or UX choice is ambiguous, ask the owner **before** writing code.
4. For any task over ~30 minutes, create an Implementation Plan artifact and get approval first.

## Step 2 — Database, Models & Authorization
1. **Migration:** Add proper indexes (`slug`, `(status, ...)`, unique constraints like `trx_id`), integer poisha columns for money, and foreign keys.
2. **Model:** Define explicit `$fillable` (never `$request->all()`), `$hidden` for raw storage paths/secrets, and `'encrypted'` casts for PII/payout/KYC fields.
3. **Authorization:** Create/update a Laravel Policy or Gate. Never trust client-sent `user_id` or role parameters; enforce server-side checks on web, Filament (`canAccess` + `authorize`), and `/api/v1/*`.

## Step 3 — Shared Service Layer
1. Put ALL business logic inside `laravel/app/Services/*Service.php` (`BookService`, `BillingService`, `EntitlementService`, `AuthorEarningService`, `PrintService`, `AdminOperationsService`, `SmsGatewayService`, `SmsBroadcastService`, etc.).
2. Consume the **same** Service from Blade/Livewire web controllers, Filament pages/resources, and `/api/v1/*` controllers.
3. Wrap multi-table mutations in `DB::transaction(...)` and record `AdminOperationsService::recordAudit()` for every money, moderation, RBAC, or settings change.
4. Queue slow/external work (emails, EPUB processing, watermarking, cover WebP) via queued jobs.

## Step 4 — Thin Controllers, Views & Bilingual Strings
1. Validate inputs with Form Requests or strict `$request->validate(...)`; transform API output with API Resources.
2. Add all UI strings to BOTH `laravel/lang/en/` and `laravel/lang/bn/` (using formal `আপনি` in Bangla and `BnNumeral::convert()` for numbers).
3. In Blade views: escape all output with `{{ }}`, use `@php ... @endphp` blocks (never inline `@php($x = fn())`), set `'noIndex' => true` on private routes, and include full SEO/JSON-LD on public routes.
4. Ensure responsive layout at `375×812` and `1280×800` with `min-h-12` tap targets and accessible form `<label>` attributes.

## Step 5 — Automated & Manual Verification
1. Write Pest feature tests in `laravel/tests/Feature/` covering:
   - Happy path + persistence
   - Sad path / validation errors
   - Role boundaries (`403` / `401` / IDOR `404`)
   - Money/entitlement/audit invariants (if applicable)
2. Run checks:
   ```powershell
   Set-Location "e:\My_Projects\LearnVow\Learnvow november 2026\laravel"
   php artisan route:list
   php artisan test
   ```
   *(If JS/CSS changed, also run `npm run build`.)*
3. Click through the feature in the browser (happy path + one error case) at `1280×800` and `375×812`, confirming `0` console errors and `scrollWidth <= innerWidth`.

## Step 6 — Clean Git Commit & Push
1. Inspect `git status` and `git diff --staged` — ensure no `.env`, `vendor/`, `node_modules/`, `public/build/`, or debug code is staged.
2. Commit with a focused Conventional Commit message (`feat(...): ...`, `fix(...): ...`, `refactor(...): ...`) and push to `origin/main`.
3. Provide the End-of-Task Report (files changed with clickable links, tests & browser verification results, commit hash + push status, and any follow-up decisions).
