---
name: fix-audit-all
description: >-
  Resumable, branch-safe QA fix campaign orchestrator that runs after /audit-all. Use whenever the user
  types /fix-audit-all, says "fix audit all", "audit er bug fix koro", "fix the QA findings", "resolve the
  audit reports", or wants P0/P1/P2 issues from qa-reports fixed, even if they never name the skill.
  Works on a dedicated fix/qa-<date> branch (never pushes straight to main), reads machine-readable
  findings JSON, builds a cross-role root-cause map first, fixes severity-first (P0 across all roles, then
  P1, then P2), reproduces every issue with a failing Pest test or code trace before editing, deduplicates
  shared-root-cause bugs, runs Blade view:cache + targeted Pest + early full-suite regression gates,
  commits per severity/role, checkpoints fix-progress.json, and ends with a full regression suite plus a
  merge, deploy and retest handoff.
---

# `/fix-audit-all` — Branch-Safe, Severity-First Automated QA Fix Campaign

Invoke after `/audit-all` to systematically resolve every QA finding without overwhelming the context window, without one giant risky commit, and without ever touching `main` until the full suite is green.

## Invocation & Flags
- **Default (all P0/P1/P2, all 7 roles, severity-first):** `/fix-audit-all` (uses latest `qa-reports/YYYY-MM-DD/` folder).
- **Specific Date:** `/fix-audit-all 2026-12-06`
- **Severity Filter:** `/fix-audit-all --severity=P0,P1` (recommended first pass before P2 polish).
- **Role Subset:** `/fix-audit-all --roles=author,support,print-partner`
- **Autonomous Mode (`--auto`):** Never block on ambiguous owner questions — mark ambiguous items `NEEDS-OWNER-DECISION` in `fix-progress.json` and continue fixing unambiguous bugs!
- **Include Prototype Gaps:** `--include-prototype` (by default, major new prototype features like Yearly Plan / Institution Plan / Order Author Copies are skipped and listed separately unless explicitly requested).
- **Fresh Run (`--fresh`):** Ignore prior `done` entries in `fix-progress.json`.
- **Processing Order (`--order=severity|role`):** `severity` (default) runs P0 across all roles, then P1, then P2. `role` restores the legacy role-by-role order.
- **Branch (`--branch=<name>`):** Override the default branch name `fix/qa-YYYY-MM-DD`.
- **Merge When Green (`--merge-when-green`):** After the final full suite passes with zero failures, merge the fix branch into `main` with `--no-ff` and push. Without this flag the campaign stops at a ready-to-merge branch (interactive mode asks once; `--auto` never merges on its own).
- **Direct To Main (`--direct-main`):** Opt out of the branch workflow and commit/push straight to `main`. Not recommended; print a one-line warning when used.
- **No Push (`--no-push`):** Commit locally only.
- **Force Unlock (`--force-unlock`):** Take over a stale `fix-progress.lock`.

---

## Status Vocabulary (Single Source Of Truth)
Same words as `/audit-all`, so both skills and `/audit-cleanup` always agree.
- **Finding status:** `OPEN`, `REOPENED`, `FIXED-PENDING-RETEST (<short-hash>)`, `VERIFIED-FIXED` (written by retest only), `BLOCKED` (fix attempted, failed twice, reverted), `NEEDS-OWNER-DECISION`, `NOT-REPRODUCIBLE` (could not confirm the defect — no edit made), `WONT-FIX` (owner-approved only).
- **Pass/role status in `fix-progress.json`:** `pending`, `running`, `done`, `partial`, `skipped`.
- Findings with `confidence: "flaky"` are processed last in their severity pass and go through reproduce-first like everything else; they are the most likely to end as `NOT-REPRODUCIBLE`.

## Inputs (Source Of Truth)
- **Primary:** `qa-reports/<date>/findings/<file_no>-<role>-findings.json` (machine-readable, stable `fingerprint`, `suspected_files`, `log_trace`, `db_mismatch`, `load_ms`).
- **Human reports:** `qa-reports/<date>/0N-<role>-report.md` — kept in sync (status column updated) but never parsed when JSON exists.
- **Backfill:** if an older audit has no findings JSON, build it once from the Markdown report table before starting (mark `"source": "backfilled-from-markdown"`, derive `symptom_class` and fingerprint with the same rules as `/audit-all`).

---

## Stage 0 — Pre-Flight, Safety Gate & Cross-Role Triage

1. **Run Lock & Atomic Writes:**
   - Create `qa-reports/<date>/fix-progress.lock` (run id + start time). A lock younger than 120 minutes stops the campaign unless `--force-unlock`; an older one is stale and taken over. Remove the lock when the campaign ends or aborts.
   - Write `fix-progress.json` and every findings JSON atomically (`<file>.tmp` → rename, keep `<file>.bak`); restore from `.bak` if the file is corrupt on resume.
2. **Git Safety & Branch Setup:**
   - Run `git status --short`. If unrelated uncommitted edits exist in `laravel/` or `android-app/`, warn the user BEFORE starting so QA fixes never mix with in-progress feature work. Stage ONLY explicit paths in every commit (never `git add -A` or `git add .`).
   - Create or resume the fix branch from the repo's default branch (normally `main`), unless `--direct-main`:
     ```bash
     git fetch origin
     git switch -c fix/qa-YYYY-MM-DD origin/main
     ```
     If the branch already exists (resuming) run `git switch fix/qa-YYYY-MM-DD` instead. Record `branch` and `base_commit` in `fix-progress.json`.
3. **Locate Reports & Load Resume Checkpoint (`fix-progress.json`):**
   - Locate `qa-reports/<date>/` (latest date folder if omitted).
   - Verify available role findings/reports (`01-guest-*` … `07-print-partner-*`). If `00-FINAL-SUMMARY.md` is missing, note it (we will still process every role file present!).
   - Load or initialize `qa-reports/<date>/fix-progress.json` using the inline schema below (additive to `.agents/skills/test-role/references/progress-schema.json` if present — never rename or remove its keys).
   - Automatically skip any `(pass, role)` already marked `"status": "done"` (unless `--fresh` is passed).
4. **Cross-Role Triage (Root-Cause Map — Before Any Edit):**
   - Load only the **metadata** of every in-scope finding across all roles (`id`, `severity`, `fingerprint`, `symptom_class`, `suspected_files`, `log_trace` file:line) — not the full reports.
   - Group findings that share a `fingerprint` or any `suspected_files` entry into `root_cause_groups` (`RC-01`, `RC-02`, …). Pick as `primary` the group member that is processed first; the others are `dependents`. Save the map in `fix-progress.json` and print it as a short table (group, files, finding IDs).
   - Mark prototype gaps (`category: "prototype-gap"`) as skipped unless `--include-prototype`, and list them separately.
5. **Publish Campaign Tracker (Tool-Agnostic):**
   - Use `update_steps` if available; otherwise fall back to `TodoWrite` or a plain Markdown checklist synced with `fix-progress.json`, covering each active `(severity pass × role)`, the early regression gates, and the Final Full Regression Suite.

### `fix-progress.json` Schema Reference
Read the full example in [.agents/skills/test-role/references/progress-schema.json](../test-role/references/progress-schema.json) (`fix_progress_example`). Required keys: `date`, `audit_date`, `run_id`, `branch`, `base_commit`, `order` (`severity|role`), `severity_filter[]`, `root_cause_groups[{ group_id, files[], primary, dependents[] }]`, `fixed_shared_files`, `passes.<P0|P1|P2>.roles.<role> { status, commit, files[], fixed[], deduped[], blocked[], needs_owner_decision[], not_reproducible[], pest }`, `regression_checks[{ after, result, assertions }]`, `vite_build` (`not-needed|passed|failed`), and `merge { status, commit }`.

---

## Stage 1 — Severity-First Fix Loop (One Role Report Slice At A Time)

Passes run in the order of the severity filter: `P0` → `P1` → `P2`. Inside each pass, roles are processed in clean order:
`01-guest` → `02-reader` → `03-author` → `04-admin` → `05-super-admin` → `06-support` → `07-print-partner`

With `--order=role` the loops are swapped: each role is processed once with all of its severities.

For **EACH** `(pass, role)` slice (never load all 7 reports at once — keep context laser-focused!):

### 1.1 Read & Triage That Slice
- Load `findings/<file_no>-<role>-findings.json` and select findings with `status` in `OPEN`/`REOPENED` matching the pass severity (excluding big Prototype Feature Gaps unless `--include-prototype`). Open the Markdown report only for rows that need extra narrative.
- Pay special attention to each finding's **`log_trace` (Exception + file:line)**, **`db_mismatch` (DB Row & audit_logs)** and **`load_ms` slow-route (> 3000ms)** data so root causes are fixed directly rather than patched superficially.
- If `0` actionable issues remain → mark the slice `"status": "done"` (`"fixed": []`) in `fix-progress.json` and move immediately to the next slice!

### 1.2 Shared-Root-Cause Deduplication Check
- Look up each finding in `root_cause_groups` and `fixed_shared_files`.
- If it is a `dependent` of a group whose `primary` is already fixed (e.g., `AUTH-001` header overflow already fixed while resolving `READ-HIGH-01` in `layouts/app.blade.php`):
  - Verify the existing fix covers this finding's exact repro condition (run its repro as a Pest assertion when cheap, otherwise by code trace).
  - Mark it **`FIXED-PENDING-RETEST (<earlier-commit>)`** without duplicating edits, and list it under `deduped`.
- If the repro is NOT covered by the earlier fix, treat it as a normal finding and extend the shared fix.

### 1.3 Reproduce-First Gate (Test-First — Never Fix Blind)
For every remaining finding, before editing production code:
1. **Confirm the root cause** by code-tracing the `suspected_files` and the correlated log trace/DB mismatch.
2. **Write a failing Pest test** in `laravel/tests/Feature/QaAuditFixesTest.php` (or the role's mapped `*Qa*Test.php` from `.agents/skills/test-role/references/role-matrix.md`) whenever the defect is testable at HTTP/feature level: RBAC/IDOR, status codes, redirects, validation, integer poisha math, ledger/entitlement rules, `Cache-Control: no-store`, JSON `401`, localization strings, audit-log rows. Run it and watch it fail (red).
3. For purely visual/browser defects (overflow, `bfcache` rendering) that Pest cannot observe, assert what is observable (markup/classes/headers) or record `trace-verified` with the exact code evidence.
4. If the defect cannot be confirmed by trace or test → set **`NOT-REPRODUCIBLE`** with a one-line note of what was checked, make NO edit, and move on.

### 1.4 Mini-Plan & Decision Gate
- Briefly list the concrete files to edit and tests to add/update for this slice (keep concise, 3–6 bullets).
- **Always `NEEDS-OWNER-DECISION` — even in `--auto` — for:** any data-changing migration (backfill, column drop/rename/type change, `UPDATE`/`DELETE` of existing rows), pricing or commission changes, business-rule changes, and destructive production data actions. Never guess these.
- For any other single item with an unanswered owner decision:
  - In **interactive mode** → ask the owner quickly before editing that item (or skip it after noting).
  - In **`--auto` mode** → mark ONLY that item **`NEEDS-OWNER-DECISION`** in `fix-progress.json` and continue fixing all other clear bugs in the slice!

### 1.5 Implement Fixes Strictly Per `.agents/rules/*.md`
Enforce all LearnVow guardrails:
- Integer poisha math; dynamic `AdminOperationsService::currentSettings()` / `manualAccounts()` (never hardcoded bKash/Nagad/sample cap).
- Blade safety: `{{ }}` escaping, multi-line `@php ... @endphp` blocks (NEVER inline `@php($x = fn())`).
- Bilingual `EN` + `BN`, formal **`আপনি`** pronoun everywhere (including reader), `BnNumeral::convert()` on both sides of ratios.
- Filament: `->getStateUsing()` on null/array/computed columns, pair `->visible()` + `->authorize()`, `modifyQueryUsing(with(...))` against N+1, `recordAudit()` on mutations.
- Security: `Cache-Control: no-store` on private routes, JSON `401` on `/api/*`.
- If a fix requires a new migration (non-data-changing, schema-only), verify `down()` cleanly rolls back (`migrate:rollback --step=1`).

### 1.6 Per-Slice Verification Gate (NEVER Push Broken Code!)
Before committing this slice's fixes:
1. **Blade Syntax Gate (2 seconds), portable from any working directory:**
   ```powershell
   Set-Location "$(git rev-parse --show-toplevel)/laravel"
   php artisan view:clear; php artisan view:cache
   ```
   *(On Linux/macOS: `cd "$(git rev-parse --show-toplevel)/laravel" && php artisan view:clear && php artisan view:cache`.)*
2. **Targeted Pest Tests:** run the new red tests (they must now be green) plus the role's mapped test file.
3. **Failure Recovery (Max 2 Attempts per Issue):**
   - If a specific fix breaks a test and cannot be cleanly resolved within 2 attempts: revert ONLY that broken item (keep the rest clean!), record it as **`BLOCKED`** with the exact error in `fix-progress.json`, and continue to the next slice so the whole campaign never stalls.

### 1.7 Focused Commit, Push & Checkpoint
1. Verify `git status --short` — NEVER stage `.env`, `vendor/`, `node_modules/`, `laravel/public/build/`, `local.properties`, `*.apk`, `qa-reports/` credentials/fixtures/snapshots, or anything outside this slice's code + test files. Stage by explicit path.
2. Commit ONLY this slice's verified code + test changes with a clear Conventional Commit, then push the fix branch:
   ```powershell
   git commit -m "fix(qa-<role>): resolve <N> <severity> audit issues (<ID1>, <ID2>)"
   if ($LASTEXITCODE -eq 0) { git push -u origin fix/qa-YYYY-MM-DD }
   ```
   On every push after the first, sync safely with **`git pull --rebase --autostash origin fix/qa-YYYY-MM-DD`** before pushing (prevents `cannot pull with rebase: You have unstaged changes` when tracked report/metadata files are modified; if a rebase conflict occurs, run `git rebase --abort`, report the conflicting paths, and stop cleanly). Skip the push with `--no-push`; with `--direct-main` use `main` instead of the fix branch.
   *(If a slice has > 8 unrelated fixes, split into 2 small logical commits — e.g. Security/RBAC first, UI/Localization second — for easy revertability.)*
3. Update each fixed row in `0N-<role>-*.md` and the finding in `findings/<file_no>-<role>-findings.json` to **`FIXED-PENDING-RETEST (<short-hash>)`**, add edited shared files to `fixed_shared_files`, and checkpoint `fix-progress.json` (`"status": "done"`, commit hash, modified files, `fixed`/`deduped`/`blocked`/`needs_owner_decision`/`not_reproducible` IDs, Pest result). Keep updated `qa-reports/` files outside `fix(qa-<role>):` code commits so every code commit stays cleanly revertable.
4. Post a crisp 2-line Bangla progress update ("`<role>` শেষ — `N`টি ইস্যু ফিক্সড, commit `<hash>`, এখন পরের স্লাইস `<next>` শুরু করছি") and proceed!

### 1.8 Early Regression Gates (Catch Breakage While It Is Cheap To Find)
- Run the full suite (`php artisan test --parallel`; if `brianium/paratest` is not installed, `php artisan test`) at these points: **after each severity pass completes**, and **after every 3 slice commits** inside a pass.
- Record each run in `regression_checks` (`after`, `result`, `assertions`).
- If it fails: map the failing test files to the most recent commits (`git log --name-only`). Try to fix the culprit (max 2 attempts). If it still fails, `git revert --no-edit <culprit-hash>`, mark that commit's issues `BLOCKED` with the failing test name, push the revert, and continue. If the culprit cannot be identified, stop the pass, report the failing tests, and do not start the next pass.

---

## Stage 2 — Final Cross-Role Regression & Asset Build
After the last slice completes:
1. Run the **ENTIRE** Pest test suite once (`php artisan test`) to prove zero cross-role regressions!
2. If ANY `laravel/resources/js/` or `laravel/resources/css/` file was touched during the campaign, run `npm run build` once (record `vite_build`) and explicitly remind the owner to upload `laravel/public/build/` to `/home/caovbldc/public_html/build/` during `/cpanel-deploy`.
3. Update `qa-reports/<date>/00-FINAL-SUMMARY.md` counts (`FIXED-PENDING-RETEST`, `BLOCKED`, `NEEDS-OWNER-DECISION`, `NOT-REPRODUCIBLE`, `OPEN`) from the findings JSON files.
4. Remove `fix-progress.lock`.

---

## Stage 3 — Final Campaign Report, Merge Handoff & Next Steps
Deliver a clean Bangla final summary table:
- `Role | Issues Fixed | Shared/Deduped | Blocked / Needs Decision / Not Reproducible | Commit Hash(es) | Pest Status`
- Total full-suite Pest assertions passed, early-gate results, and Vite build status (if applicable).
- Explicit list of every `BLOCKED`, `NEEDS-OWNER-DECISION` and `NOT-REPRODUCIBLE` item with the reason.

**Merge handoff (full suite must be green):**
- With `--merge-when-green` (or after the owner says yes in interactive mode):
  ```bash
  git fetch origin main
  git switch main
  git pull --rebase --autostash origin main
  git merge --no-ff fix/qa-YYYY-MM-DD
  git push origin main
  ```
  *(If `git switch` or `git pull --rebase --autostash` hits a conflict on tracked files, run `git rebase --abort` if in rebase, never force-push, and report the exact conflicting paths to the owner.)*
  and record `merge.status = "merged"` with the merge commit.
- Otherwise print the exact commands above (or `gh pr create --base main --head fix/qa-YYYY-MM-DD` when `gh` is available), set `merge.status = "ready"`, and do NOT touch `main`.

**Recommended next sequence:** deploy the branch to staging → **`/audit-all --retest-only`** (re-checks only the `FIXED-PENDING-RETEST` findings; `/retest` if that command is configured) → merge to `main` → **`/cpanel-deploy`** → **`/smoke`** → **`/audit-cleanup`** (if `[QA-TEST]` data remains).

---

## Best-Practice Execution Tips (For Large 7-Role Campaigns)
1. **Two-Pass Deploy Strategy (Blockers First, Polish Second):** For large audits (15+ issues), run `/fix-audit-all --severity=P0,P1` first → verify on staging via `/audit-all --retest-only` → merge to `main` → `/cpanel-deploy` → `/smoke`, then run a clean second pass with `/fix-audit-all --severity=P2`.
2. **Unattended Long Runs (`--auto` + `/goal`):** Use `/fix-audit-all --auto` when running all 7 roles end-to-end so ambiguous owner decisions are logged as `NEEDS-OWNER-DECISION` without stalling the campaign (pair with `/goal` for thorough long runs). The branch workflow keeps `main` safe even if an unattended run misbehaves.
3. **Context Hygiene (`fix-progress.json` + `/compact`):** After finishing 4–5 slices in one conversation, recommend `/compact` to keep context crisp — `qa-reports/<date>/fix-progress.json` ensures the next invocation resumes from the exact remaining `(pass, role)` slice with zero repeated work.