---
name: fix-audit-all
description: >-
  Resumable, role-by-role QA fix campaign orchestrator after /audit-all: reads each role report
  one at a time (01-guest -> 02-reader -> 03-author -> 04-admin -> 05-super-admin -> 06-support ->
  07-print-partner), plans & fixes its issues per LearnVow rules, deduplicates already-fixed shared
  bugs, runs Blade view:cache + targeted Pest tests, commits & pushes per role, checkpoints
  fix-progress.json, and finishes with a full regression suite + deploy/retest handoff.
---

# `/fix-audit-all` — Role-by-Role Automated QA Fix Campaign

Invoke after `/audit-all` to systematically resolve every role's QA report one by one without overwhelming the context window or creating one giant risky commit.

## Invocation & Flags
- **Default (All P0/P1/P2 bugs across all 7 roles):** `/fix-audit-all` (uses latest `qa-reports/YYYY-MM-DD/` folder).
- **Specific Date:** `/fix-audit-all 2026-12-06`
- **Severity Filter:** `/fix-audit-all --severity=P0,P1` (recommended first pass before P2 polish).
- **Role Subset:** `/fix-audit-all --roles=author,support,print-partner`
- **Autonomous Mode (`--auto`):** Never block on ambiguous owner questions — mark ambiguous items `NEEDS-OWNER-DECISION` in `fix-progress.json` and continue fixing unambiguous bugs!
- **Include Prototype Gaps:** `--include-prototype` (by default, major new prototype features like Yearly Plan / Institution Plan / Order Author Copies are skipped and listed separately unless explicitly requested).
- **Fresh Run (`--fresh`):** Ignore prior `done` roles in `fix-progress.json`.

---

## Stage 0 — Pre-Flight & Safety Gate
1. **Clean Git Working Tree Check:**
   - Run `git status --short`. If unrelated uncommitted edits exist in `laravel/` or `android-app/`, warn the user BEFORE starting so QA fixes never mix with in-progress feature work.
2. **Locate Reports & Load Resume Checkpoint (`fix-progress.json`):**
   - Locate `qa-reports/<date>/` (latest date folder if omitted).
   - Verify available role reports (`01-guest-*.md` … `07-print-partner-*.md`). If `00-FINAL-SUMMARY.md` is missing, note it (we will still process every `0N-*.md` report present!).
   - Load or initialize `qa-reports/<date>/fix-progress.json` per `.agents/skills/test-role/references/progress-schema.json`.
   - Automatically skip any role already marked `"status": "done"` in `fix-progress.json` (unless `--fresh` is passed).
3. **Publish Campaign Tracker (Tool-Agnostic):**
   - Use `update_steps` if available; otherwise fall back to `TodoWrite` or a plain Markdown checklist synced with `fix-progress.json` covering each active role + Final Full Regression Suite.

---

## Stage 1 — Role-by-Role Fix Loop (One Report at a Time)

Process roles sequentially in clean order:
`01-guest` → `02-reader` → `03-author` → `04-admin` → `05-super-admin` → `06-support` → `07-print-partner`

For **EACH** role (do NOT load all 7 reports at once — keep context laser-focused!):

### 1.1 Read & Triage That Role's Report
- Read `qa-reports/<date>/0N-<role>-*.md`.
- Extract all `OPEN` and `REOPENED` findings matching the requested `--severity` filter (excluding big Prototype Feature Gaps unless `--include-prototype` was given), paying special attention to any correlated **`Laravel Log Trace (Exception + file:line)`**, **`DB Row & audit_logs` mismatches**, and **`slow_routes (> 3000ms)`** notes so root causes are fixed directly rather than patched superficially.
- If `0` actionable issues remain → mark `"status": "done"` (`"fixed": 0`) in `fix-progress.json` and move immediately to the next role!

### 1.2 Shared-Root-Cause Deduplication Check
- Check `fix-progress.json -> fixed_shared_files` from earlier roles in this campaign.
- If an issue shares an already-fixed root cause (e.g., `Author-01` header overflow already fixed while resolving `Reader HIGH-01` in `layouts/app.blade.php`):
  - Verify the existing fix covers this role's exact repro condition & test it.
  - Mark the issue **`FIXED-PENDING-RETEST (<earlier-commit>)`** without duplicating edits!

### 1.3 Mini-Plan & Decision Gate
- Briefly list the concrete files to edit and tests to add/update for this role (keep concise, 3–6 bullets).
- If any single item has an unanswered owner decision (e.g., pricing, business rule, or destructive production data change):
  - In **interactive mode** → ask the owner quickly before editing that item (or skip it after noting).
  - In **`--auto` mode** → mark ONLY that item **`NEEDS-OWNER-DECISION`** in `fix-progress.json` and continue fixing all other clear bugs in the role!

### 1.4 Implement Fixes Strictly Per `.agents/rules/*.md`
Enforce all LearnVow guardrails:
- Integer poisha math; dynamic `AdminOperationsService::currentSettings()` / `manualAccounts()` (never hardcoded bKash/Nagad/sample cap).
- Blade safety: `{{ }}` escaping, multi-line `@php ... @endphp` blocks (NEVER inline `@php($x = fn())`).
- Bilingual `EN` + `BN`, formal **`আপনি`** pronoun everywhere (including reader), `BnNumeral::convert()` on both sides of ratios.
- Filament: `->getStateUsing()` on null/array/computed columns, pair `->visible()` + `->authorize()`, `modifyQueryUsing(with(...))` against N+1, `recordAudit()` on mutations.
- Security: `Cache-Control: no-store` on private routes, JSON `401` on `/api/*`.
- If a fix requires a new migration, verify `down()` cleanly rolls back (`migrate:rollback --step=1`).

### 1.5 Per-Role Verification Gate (NEVER Push Broken Code!)
Before committing this role's fixes:
1. **Blade Syntax Gate (2 seconds):**
   ```powershell
   Set-Location "e:\My_Projects\LearnVow\Learnvow november 2026\laravel"
   php artisan view:clear; php artisan view:cache
   ```
   *(On Linux/macOS use `php artisan view:clear && php artisan view:cache`.)*
2. **Targeted Pest Tests:** Add/update Pest tests in `laravel/tests/Feature/QaAuditFixesTest.php` (or the role's mapped `*Qa*Test.php` from `.agents/skills/test-role/references/role-matrix.md`) and run them!
3. **Failure Recovery (Max 2 Attempts per Issue):**
   - If a specific fix breaks a test and cannot be cleanly resolved within 2 attempts: revert ONLY that broken item (keep the rest clean!), record it as **`BLOCKED`** with the exact error in `fix-progress.json`, and continue to the next role so the whole campaign never stalls.

### 1.6 Focused Per-Role Commit, Push & Checkpoint
1. Verify `git status --short` — NEVER stage `.env`, `vendor/`, `node_modules/`, `laravel/public/build/`, `local.properties`, `*.apk`, or `qa-reports/` credentials/fixtures.
2. Commit ONLY this role's verified code + test changes with a clear Conventional Commit and push:
   ```powershell
   git commit -m "fix(qa-<role>): resolve <N> audit issues (<ID1>, <ID2>)"
   if ($LASTEXITCODE -eq 0) { git push origin main }
   ```
   *(If a role has > 8 unrelated fixes, split into 2 small logical commits — e.g. Security/RBAC first, UI/Localization second — for easy revertability.)*
3. Update each fixed row in `0N-<role>-*.md` to **`FIXED-PENDING-RETEST (<short-hash>)`** and checkpoint `qa-reports/<date>/fix-progress.json` (`"status": "done"`, commit hash, modified files, fixed IDs).
4. Post a crisp 2-line Bangla progress update ("`<role>` শেষ — `N`টি ইস্যু ফিক্সড, commit `<hash>`, এখন পরের রোল `<next-role>` শুরু করছি") and proceed!

---

## Stage 2 — Final Cross-Role Regression & Asset Build
After the last role completes:
1. Run the **ENTIRE** Pest test suite once (`php artisan test`) to prove zero cross-role regressions!
2. If ANY `laravel/resources/js/` or `laravel/resources/css/` file was touched during the campaign, run `npm run build` once and explicitly remind the owner to upload `laravel/public/build/` to `/home/caovbldc/public_html/build/` during `/cpanel-deploy`.
3. Update `qa-reports/<date>/00-FINAL-SUMMARY.md` counts (`FIXED-PENDING-RETEST`, `BLOCKED`, `NEEDS-OWNER-DECISION`, `OPEN`).

---

## Stage 3 — Final Campaign Report & Next Steps
Deliver a clean Bangla final summary table:
- `Role | Issues Fixed | Shared/Deduped | Blocked / Needs Decision | Commit Hash | Pest Status`
- Total full-suite Pest assertions passed & Vite build status (if applicable).
- Explicit list of any `BLOCKED` or `NEEDS-OWNER-DECISION` items.
- Recommended next sequence: **`/cpanel-deploy` → `/smoke` → `/retest`** (and **`/audit-cleanup`** if `[QA-TEST]` data remains).

---

## Best-Practice Execution Tips (For Large 7-Role Campaigns)
1. **Two-Pass Strategy (Blockers First, Polish Second):** For large audits (15+ issues), run `/fix-audit-all --severity=P0,P1` first → deploy & verify via `/cpanel-deploy` → `/smoke` → `/retest`, then run a clean second pass with `/fix-audit-all --severity=P2`.
2. **Unattended Long Runs (`--auto` + `/goal`):** Use `/fix-audit-all --auto` when running all 7 roles end-to-end so ambiguous owner decisions are logged as `NEEDS-OWNER-DECISION` without stalling the campaign (pair with `/goal` for thorough long runs).
3. **Context Hygiene (`fix-progress.json` + `/compact`):** After fixing 4–5 heavy roles in one conversation, recommend `/compact` to keep context crisp — `qa-reports/<date>/fix-progress.json` ensures the next invocation resumes from the exact remaining role with zero repeated work.
