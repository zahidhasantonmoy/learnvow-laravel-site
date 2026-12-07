---
name: fix-phase
description: >-
  Implement a phase of issues from qa-reports/YYYY-MM-DD/00-FIX-PLAN.md (e.g. /fix-phase 1 or
  /fix-phase P1) following all LearnVow rules, with clean git pre-check, Blade view:cache syntax
  gate, logical sub-batch commits, full Pest tests, Vite build if needed, and FIXED-PENDING-RETEST tracking.
---

# `/fix-phase` — Phase-Wise QA Bug Fixer (with Tests, Commit & Push)

Invoke as `/fix-phase 1`, `/fix-phase 2`, `/fix-phase P1`, or `/fix-phase <Issue-IDs>`.
*(Want to fix all 7 roles one report at a time automatically? Use **`/fix-audit-all`** instead!)*

## Step 1 — Pre-Flight & Load Phase Scope
1. **Clean Git Check:** Run `git status --short`. If unrelated uncommitted code edits exist, warn the user before mixing QA fixes into them.
2. **Load Plan (with Fallback):** Open the latest `qa-reports/YYYY-MM-DD/00-FIX-PLAN.md` (or specified date). If `00-FIX-PLAN.md` does not exist yet, either run `.agents/skills/consolidate/SKILL.md` first OR read `01-*.md` … `07-*.md` directly to collect matching `OPEN` / `REOPENED` items.
3. **Clarification Gate:** If any issue has an unanswered owner decision (pricing/scope/destructive rule), ask BEFORE editing that item.
4. **Progress Checklist (Tool-Agnostic):** Use `update_steps` if available; otherwise fall back to `TodoWrite` or a plain Markdown checklist synced with `fix-progress.json`.

## Step 2 — Implement Fixes Strictly Per `.agents/rules/`
Enforce every LearnVow guardrail while editing:
- **Money & Settings:** Integer poisha only; dynamic merchant/sample settings via `AdminOperationsService::currentSettings()` / `manualAccounts()`.
- **Blade Safety:** Always `{{ }}` escaping; NEVER inline `@php($x = fn())` with nested parentheses — always multi-line `@php ... @endphp`.
- **Localization:** Both `lang/en/` and `lang/bn/`, formal **`আপনি`** pronoun everywhere (including reader), `BnNumeral::convert()` on both sides of ratios.
- **Filament & RBAC:** Pair `->visible()` with `->authorize()`; use `->getStateUsing()` on null/array/computed columns; eager-load relations with `modifyQueryUsing()`; audit-log state mutations.
- **Security:** Keep `Cache-Control: no-store` on authenticated/private routes (`SecurityHeaders.php`) and JSON `401` on `/api/*` (`bootstrap/app.php`).
- **Migrations (if any):** Verify `down()` cleanly rolls back (`php artisan migrate:rollback --step=1`).

## Step 3 — Blade Syntax Gate, Automated Tests & Build Verification
1. **Blade Compile Gate (2s — catches `@php(...)` & syntax errors across ALL views):**
   - Windows PowerShell: `Set-Location "$(git rev-parse --show-toplevel)/laravel"; php artisan view:clear; php artisan view:cache`
   - Linux/macOS: `cd "$(git rev-parse --show-toplevel)/laravel" && php artisan view:clear && php artisan view:cache`
2. Add or update Pest tests in `laravel/tests/Feature/QaAuditFixesTest.php` (or the role's existing `*Qa*Test.php`) covering every fixed bug.
3. Run targeted tests first, then the **entire** Pest suite (`php artisan test`). **Zero failures required.**
4. If ANY file in `laravel/resources/js/` or `laravel/resources/css/` was modified, run `npm run build` locally and remind the owner to upload `laravel/public/build/` to `/home/caovbldc/public_html/build/` during `/cpanel-deploy` (since `npm` is not installed on cPanel).

## Step 4 — Logical Sub-Batch Commits, Push & Status Updates
1. Verify `git status --short` — NEVER stage `.env`, `vendor/`, `node_modules/`, `laravel/public/build/`, `local.properties`, `*.apk`, or `qa-reports/` credentials/fixtures.
2. If the phase has > 6 distinct issues across unrelated areas, group into **clean logical sub-batch commits** (e.g., Security/RBAC commit → Layout/UI commit → Localization commit) so any fix can be reverted independently. Commit & push:
   ```powershell
   git commit -m "fix(qa): ..."
   if ($LASTEXITCODE -eq 0) { git push origin main }
   ```
3. Immediately after each commit, mark those fixed issues **`FIXED-PENDING-RETEST (<short-hash>)`** in their role report(s), `findings/<file_no>-<role>-findings.json` (if present), `00-FINAL-SUMMARY.md`, and `fix-progress.json` (enabling clean resume if interrupted).

## Step 5 — Report & Next Step
Deliver the End-of-Task Report in Bangla (files changed with clickable links, Pest test count + Blade cache + Vite status, commit hash(es) pushed, and suggest `/cpanel-deploy` → `/smoke` → `/retest`).
