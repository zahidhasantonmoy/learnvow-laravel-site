---
name: fix-phase
description: >-
  Implement a phase of issues from qa-reports/YYYY-MM-DD/00-FIX-PLAN.md (e.g. /fix-phase 1 or
  /fix-phase P1) following all LearnVow rules, write/run Pest tests, build Vite assets if needed,
  mark fixed items FIXED-PENDING-RETEST, commit with Conventional Commit, and push to origin/main.
---

# `/fix-phase` — Phase-Wise QA Bug Fixer (with Tests, Commit & Push)

Invoke as `/fix-phase 1`, `/fix-phase 2`, `/fix-phase P1`, or `/fix-phase <Issue-IDs>`.

## Step 1 — Load Phase Scope
1. Open the latest `qa-reports/YYYY-MM-DD/00-FIX-PLAN.md` (or specified date).
2. Extract every `OPEN` or `REOPENED` issue in the requested phase.
3. If any issue has an unanswered owner decision (e.g., pricing/scope ambiguity), ask BEFORE editing that item.
4. Set `update_steps` grouping the phase's fixes into 3–7 logical steps.

## Step 2 — Implement Fixes Strictly Per `.agents/rules/`
Enforce every LearnVow guardrail while editing:
- **Money & Settings:** Integer poisha only; dynamic merchant/sample settings via `AdminOperationsService::currentSettings()` / `manualAccounts()`.
- **Blade Safety:** Always `{{ }}` escaping; NEVER inline `@php($x = fn())` with nested parentheses — always multi-line `@php ... @endphp`.
- **Localization:** Both `lang/en/` and `lang/bn/`, formal **`আপনি`** pronoun everywhere (including reader), `BnNumeral::convert()` on both sides of ratios.
- **Filament & RBAC:** Pair `->visible()` with `->authorize()`; use `->getStateUsing()` on null/array/computed columns; eager-load relations with `modifyQueryUsing()`; audit-log state mutations.
- **Security:** Keep `Cache-Control: no-store` on authenticated/private routes (`SecurityHeaders.php`) and JSON `401` on `/api/*` (`bootstrap/app.php`).

## Step 3 — Automated Tests & Build Verification
1. Add or update Pest tests in `laravel/tests/Feature/QaAuditFixesTest.php` (or the role's existing `*Qa*Test.php`) covering every fixed bug.
2. Run targeted tests first, then the **entire** Pest suite (Windows PowerShell 5.1 syntax — use `;`, never `&&`):
   ```powershell
   Set-Location "e:\My_Projects\LearnVow\Learnvow november 2026\laravel"
   php artisan test
   ```
   **Zero failures required.**
3. If ANY file in `laravel/resources/js/` or `laravel/resources/css/` was modified, run:
   ```powershell
   Set-Location "e:\My_Projects\LearnVow\Learnvow november 2026\laravel"
   npm run build
   ```
   *(Remember: `laravel/public/build/` is gitignored; remind the user / `/cpanel-deploy` to upload `public/build/` to `/home/caovbldc/public_html/build/` since `npm` is not installed on cPanel.)*

## Step 4 — Update Report Statuses & Commit/Push
1. Verify `git status --short` — NEVER stage `.env`, `vendor/`, `node_modules/`, `laravel/public/build/`, `local.properties`, `*.apk`, or `qa-reports/**/test-accounts-credentials.txt`.
2. Commit ONLY the verified code/test changes with a descriptive Conventional Commit (e.g. `fix(qa): resolve Phase 1 QA blockers (header overflow, bfcache, RBAC)`), then push:
   ```powershell
   git commit -m "fix(qa): ..."
   if ($LASTEXITCODE -eq 0) { git push origin main }
   ```
3. In the relevant role report(s) and `qa-reports/<date>/00-FINAL-SUMMARY.md`, mark each fixed issue's status as **`FIXED-PENDING-RETEST`** alongside the commit hash (e.g. `FIXED-PENDING-RETEST (395a78f)`).

## Step 5 — Report & Next Step
Deliver the standard End-of-Task Report in Bangla (files changed with clickable links, Pest test count + Vite build status, commit hash pushed, and suggest `/cpanel-deploy` → `/smoke` → `/retest`).
