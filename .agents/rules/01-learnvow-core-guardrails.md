---
trigger: always_on
description: Core engineering guardrails for LearnVow (poisha math, Blade safety, EN/BN localization, bfcache security, PowerShell syntax, and Git discipline).
---

# LearnVow Core Guardrails

Follow these non-negotiable engineering rules across every task in this repository (alongside `AGENTS.md`):

## 1. Money, Ledger & Dynamic Settings
- **Integer poisha only:** All money math (`price_bdt`, `author_share`, `platform_share`, `amount_poisha`, payouts, wallet) MUST use integer poisha (`৳1 = 100`). Never use floats.
- **Wallet ledger invariant:** Never mutate a user's balance without inserting a `wallet_transactions` row. UI label is always `"অ্যাকাউন্ট ব্যালেন্স"` (BN) / `"Account Balance"` (EN) — never `"wallet"`.
- **Dynamic platform settings:** Never hardcode merchant numbers (`bkash_number`, `nagad_number`), pricing, revenue share, or `max_sample_percent`. Always read via `AdminOperationsService::currentSettings()` or `AdminOperationsService::manualAccounts()` so Super Admin `/admin/settings` overrides take effect immediately.

## 2. Blade & Security Safety
- **Output escaping:** Always use `{{ }}` in Blade. Never use `{!! !!}` with user-supplied data.
- **Blade `@php` directive safety:** NEVER write inline `@php($var = someCall())` when the expression contains nested parentheses `()` — Blade's regex truncates at the first `)` and causes a fatal `ParseError`. Always use a multi-line `@php ... @endphp` block.
- **Prevent `bfcache` logout leaks:** Keep `Cache-Control: no-store, no-cache, must-revalidate, max-age=0` on all authenticated/private responses (`SecurityHeaders.php`).
- **API auth responses:** `/api/*` routes MUST always return JSON (`401`/`403`/`422`) regardless of whether the client sends `Accept: application/json`.

## 3. Bilingual Localization (`EN` + `BN`)
- Every user-facing string MUST exist in both `lang/en/` and `lang/bn/` (or explicit locale-aware translation). Never leave hardcoded English labels on Bangla (`/bn`) pages.
- **Formal Bengali pronoun:** Standardize on **`আপনি`** across the entire site including the web reader (`lang/bn/reader.php`). Never mix `তুমি` and `আপনি`.
- **Bengali numerals:** Convert BOTH sides of ratios and counters with `\App\Support\BnNumeral::convert()` (e.g. `★ ৫/৫`, never `★ ৫/5`), and handle English singular/plural properly (`1 member` vs `2 members`).

## 4. Local Shell & Git Hygiene
- **Windows PowerShell 5.1:** Never chain commands with `&&` or `||`; use `;` and check `$LASTEXITCODE`.
- **Verify before commit:** Run `php artisan test` (Pest) and confirm all tests pass before committing.
- **Never commit:** `.env`, credentials, `vendor/`, `node_modules/`, `laravel/public/build/`, `local.properties`, `*.apk`, or unrequested binary files. Push to `origin/main` (or the active `fix/qa-*` branch during `/fix-audit-all`) after every verified commit.
