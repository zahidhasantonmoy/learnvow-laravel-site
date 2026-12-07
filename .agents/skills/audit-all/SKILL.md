---
name: audit-all
description: >-
  Resilient, resumable 7-role LearnVow QA audit campaign (guest, author, admin, reader, support,
  print-partner, super-admin). Use whenever the user types /audit-all, says "audit all", "full QA",
  "audit chalao", "test every role", "run the 7-role audit", or wants to re-verify fixes after
  /fix-audit-all (--retest-only), even if they never name the skill. Staging-first with --prod
  double-confirmation, run lock, DB snapshot, credential-leak guard, upstream-aware execution
  (BLOCKED-BY-UPSTREAM instead of fake bugs), DB-row and Laravel-log correlation, flake guard,
  machine-readable findings JSON with stable fingerprints, trend tracking (metrics.json), feature
  coverage matrix (00-COVERAGE.md), standardized screenshots, and Stage 5 /audit-cleanup handoff.
---

# `/audit-all` — Resilient Full 7-Role LearnVow Audit Campaign

## Invocation & Safety Flags
- **Default (Safe Staging/Local):** `/audit-all` → targets local/staging URL (`http://127.0.0.1:8000` or user-specified staging URL).
- **Live Production (`--prod`):** `/audit-all --prod` → targets `https://vynixcore.top`. **Mandatory Double-Confirmation Gate:** Before executing ANY write/submit action on production, confirm the target URL and non-destructive `[QA-TEST]` rules explicitly with the owner (unless `--prod --confirm-prod` was explicitly supplied).
- **Autonomous Mode (`--auto`):** Never block waiting on missing credentials — test every role with available credentials and mark missing ones `SKIPPED` in `progress.json` and the final summary.
- **Role Subset (`--roles=author,admin`):** Run only the specified comma-separated roles instead of all 7.
- **Fresh Run (`--fresh`):** Ignore prior `done` entries in `progress.json` and re-run all selected roles from scratch.
- **Retest Only (`--retest-only`, optional `--retest-from=YYYY-MM-DD`):** Re-verify only findings marked `FIXED-PENDING-RETEST` (see "Retest-Only Mode"). Combine with `--roles` freely.
- **Skip Trend/Coverage (`--skip-metrics`):** Still produces reports, findings JSON and consolidation, but skips `metrics.json` and `00-COVERAGE.md` updates (use for quick partial runs).
- **No Snapshot (`--no-snapshot`):** Skip the staging/local DB snapshot.
- **Force Unlock (`--force-unlock`):** Take over a run lock left behind by a crashed run.

---

## Standardized Severity Scale (Consistent Across All 7 Reports)
- **`P0` (Blocker):** Login/auth broken, HTTP 500, data loss, broken money/entitlement math, or critical security/RBAC/IDOR bypass.
- **`P1` (High):** Core role flow broken or severely degraded (`bfcache` leak, overflow, wrong redirect, broken upload, untranslated core screen, JS console error) even if a workaround exists.
- **`P2` (Medium):** UI/cosmetic/minor localization polish, wording/validation mismatch, non-critical N+1 query, or prototype parity gap.

## Status Vocabulary (Shared With `/test-role`, `/consolidate`, `/fix-audit-all`, `/audit-cleanup`)
- **Role status (`progress.json`):** `pending`, `running`, `done`, `partial`, `skipped`, `blocked-by-upstream`.
- **Finding status (findings JSON + report rows):** `OPEN`, `REOPENED`, `FIXED-PENDING-RETEST`, `VERIFIED-FIXED`, `BLOCKED`, `NEEDS-OWNER-DECISION`, `NOT-REPRODUCIBLE`, `WONT-FIX`. This skill only ever writes `OPEN`, `REOPENED`, `VERIFIED-FIXED`; the rest are written by `/fix-audit-all`.
- **Step status inside a role report:** `PASS`, `FAIL`, `SKIPPED`, `SKIPPED-NO-FIXTURE`, `UI-ONLY-PROD`, `BLOCKED-BY-UPSTREAM`. A `BLOCKED-BY-UPSTREAM` step is **never** a bug and is **never** counted in `P0/P1/P2`.

## Role Map (Execution Order vs Report File Numbers)
Report filenames keep the legacy numbering on purpose (stable keys shared with `/test-role`, `/consolidate`, `/fix-audit-all`). Always store both `order` and `file_no` in `progress.json` so nothing is ever inferred from position.

| order | role | file_no | report | findings file |
|---|---|---|---|---|
| 1 | `guest` | 01 | `01-guest-report.md` | `findings/01-guest-findings.json` |
| 2 | `author` | 03 | `03-author-report.md` | `findings/03-author-findings.json` |
| 3 | `admin` | 04 | `04-admin-report.md` | `findings/04-admin-findings.json` |
| 4 | `reader` | 02 | `02-reader-report.md` | `findings/02-reader-findings.json` |
| 4b | `admin-handoff` | 04 | appendix `## Handoff` inside `04-admin-report.md` | `findings/04-admin-findings.json` (`phase: "handoff"`) |
| 5 | `support` | 06 | `06-support-report.md` | `findings/06-support-findings.json` |
| 6 | `print-partner` | 07 | `07-print-partner-report.md` | `findings/07-print-partner-findings.json` |
| 7 | `super-admin` | 05 | `05-super-admin-report.md` | `findings/05-super-admin-findings.json` |

Finding ID prefixes: `GUEST`, `READ`, `AUTH`, `ADM`, `SADM`, `SUP`, `PRINT` (e.g. `AUTH-003`).

## Upstream Dependency Map (Capabilities)
Each producer role sets a capability to `true` in `progress.json -> capabilities` **only after verifying it in the database/admin table**, never from UI text alone.

| Capability | Produced by | Consumed by |
|---|---|---|
| `book_submitted` (`[QA-TEST]` book in review) | `author` | `admin` |
| `book_published` (approved, live, purchasable) | `admin` | `reader` |
| `payment_submitted` (manual TrxID order) | `reader` | `admin-handoff` |
| `print_order_placed` | `reader` | `admin-handoff` |
| `ticket_opened` (`[QA-TEST]` support ticket) | `reader` | `support` |
| `print_order_assigned` (to `QA Print Partner`) | `admin-handoff` | `print-partner` |

`super-admin` audit-trail checks are a soft dependency: a missing upstream action makes only that audit-trail row `BLOCKED-BY-UPSTREAM`.

**Before every consumer role, check its capabilities:**
1. All present → proceed normally.
2. Missing on **local/staging** → create the minimum `[QA-TEST]` record through `php artisan tinker --execute="..."` or a throwaway seeder, register it in `created_qa_records` with `"source": "fixture-fallback"`, and state the fallback in the role report header.
3. Missing on **`--prod`** → never fabricate data. Mark every dependent step `BLOCKED-BY-UPSTREAM`, run the remaining independent checks of that role, and set the role status to `partial` (or `blocked-by-upstream` if nothing could run).
4. The upstream role's own failure stays a normal finding with its real severity; the downstream steps are listed in `blocked_by_upstream[]` of the findings JSON so they never inflate counts or create false P0/P1.

---

## Stage 1 — Pre-Flight, Dependency Check & Resume Detection

1. **Run Lock & Atomic State Writes:**
   - Create `qa-reports/YYYY-MM-DD/progress.lock` containing `run_id`, start time and session identifier. If a lock younger than 120 minutes already exists → stop and report who holds it (unless `--force-unlock`); a lock older than 120 minutes is stale and is taken over. Always remove the lock when the campaign ends or aborts.
   - Every write to `progress.json`, `metrics.json` and findings JSON is **atomic**: write `<file>.tmp`, then rename over the target, and keep the previous version as `<file>.bak`. If `progress.json` is unreadable/corrupt on resume, restore from `.bak` and note it in the audit header.
2. **Verify Optional/External Skill Files (with Graceful Fallbacks):**
   - Check for `.agents/skills/test-role/SKILL.md`, `.agents/skills/consolidate/SKILL.md`, and `.agents/skills/test-role/scripts/generate-qa-fixtures.php`.
   - If any file is missing → **notify the user clearly and apply its fallback** (never halt mid-campaign):
     - Missing `test-role/SKILL.md` → run inline 7-pillar checklist (Auth/`bfcache`, Happy+Sad path, RBAC/IDOR, `1280×800`/`375×812`, EN/BN, Console, Code trace).
     - Missing `consolidate/SKILL.md` → build `00-FINAL-SUMMARY.md` & `00-FIX-PLAN.md` manually from completed reports and findings JSON.
     - Missing `generate-qa-fixtures.php` → create tiny inline temp files via `php -r` or mark upload cases `SKIPPED-NO-FIXTURE`.
3. **Target Health Pre-Check (Before Launching Chrome):**
   - Probe `<target_url>/api/v1/health` (`curl.exe` on Windows / `curl` on Linux-macOS). If unreachable on local default (`http://127.0.0.1:8000`), offer to start `php artisan serve` or ask for the staging URL immediately instead of wasting browser timeouts.
4. **Credential & Secret-Leak Guard (Before Anything Is Written):**
   - Verify each of these paths is git-ignored with `git check-ignore -q`: `qa-reports/*/test-accounts-credentials.txt`, `qa-reports/*/fixtures/`, `qa-reports/*/db-snapshot*`, `qa-reports/*/progress.lock`.
   - Any path that is not ignored → append the pattern to `.git/info/exclude` (local-only, leaves the working tree clean so it never mixes with fix commits), tell the user in one line, and recommend adding it to `.gitignore` later.
   - Never write passwords, OTPs, tokens, API keys, or decrypted payout/NID values into reports, findings JSON, logs, or terminal output. For encrypted fields record only `encrypted: yes/no`. Take login-form screenshots **before** typing secrets, never after.
5. **Create/Load Campaign State & Previous Baseline (`qa-reports/YYYY-MM-DD/progress.json`):**
   - Follow `.agents/skills/test-role/references/progress-schema.json` so `/test-role`, `/consolidate`, `/fix-audit-all` and `/audit-cleanup` share identical keys. **Extension rule:** new keys defined in this skill (`run_id`, `order`, `file_no`, `capabilities`, `snapshot`, `retest_of`, `findings_file`, `retries`, `counts.blocked_by_upstream`) are strictly additive — never rename or remove an existing key. If the schema file is missing, use the inline schema below and note the fallback in the audit header.
   - Create `qa-reports/YYYY-MM-DD/screenshots/` and `qa-reports/YYYY-MM-DD/findings/`. If `progress.json` already exists and `--fresh` is NOT set: any role marked `"status": "done"` with a non-empty report file is **automatically skipped (resumed)**.
   - If `qa-reports/metrics.json` exists, read the most recent run to display **estimated total run time (ETA)** and the prior open `P0/P1/P2` baseline before starting.
   - **Laravel Log Baseline Checkpoint:** Record the current byte size / line count of `laravel/storage/logs/laravel.log` into `laravel_log_baseline_bytes` (on local/staging directly; on remote `--prod`, note cPanel/SSH log-check availability or fall back to HTTP 500 + response error correlation).
6. **Credentials & Autonomy Rule:**
   - Check `qa-reports/YYYY-MM-DD/test-accounts-credentials.txt`.
   - **Interactive mode:** If the environment can actually receive a user reply, ask once for missing credentials before starting. If no reply is possible (non-interactive/agent run), behave exactly like `--auto`.
   - **Autonomous mode (`--auto`) or partial credentials:** Do NOT stall — run all roles that have credentials (plus `guest`), mark unavailable roles `"status": "skipped"` (`reason: "missing credentials"`) in `progress.json`, and reflect them clearly in `00-FINAL-SUMMARY.md`.
   - Stop retrying a login after 2 failed attempts per role to avoid account lockout/throttling.
7. **Cross-Platform Upload Fixtures:**
   - Run once for all roles (works on Windows, Linux, and macOS):
     ```bash
     php .agents/skills/test-role/scripts/generate-qa-fixtures.php qa-reports/YYYY-MM-DD/fixtures
     ```
8. **Staging/Local DB Snapshot (Safety Net — Skipped with `--no-snapshot`):**
   - On local/staging only, read `DB_*` values from `laravel/.env` (never print them) and dump the database before the first write:
     - **Windows PowerShell 5.1** *(NEVER pipe `mysqldump | Out-File` — PowerShell 5.1 decodes stdout via OEM codepage, corrupting Bengali UTF-8 text and writing a UTF-8 BOM; always use `--default-character-set=utf8mb4 --result-file=` so `mysqldump` writes lossless UTF-8 directly to disk)*:
       ```powershell
       $env:MYSQL_PWD = $dbPass
       try { mysqldump --single-transaction --no-tablespaces --default-character-set=utf8mb4 -h $dbHost -P $dbPort -u $dbUser --result-file="qa-reports/YYYY-MM-DD/db-snapshot.sql" $dbName } finally { Remove-Item Env:MYSQL_PWD -ErrorAction SilentlyContinue }
       ```
     - **Linux / macOS (bash):**
       ```bash
       MYSQL_PWD="$DB_PASSWORD" mysqldump --single-transaction --no-tablespaces --default-character-set=utf8mb4 -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USERNAME" "$DB_DATABASE" | gzip > qa-reports/YYYY-MM-DD/db-snapshot.sql.gz
       ```
     For SQLite copy the database file instead.
   - Record `snapshot: { status: "taken", path }` in `progress.json`. If the tool is missing or the dump fails → record `snapshot.status = "skipped"`, warn once, and continue (the `created_qa_records` list remains the cleanup fallback).
   - On `--prod` → `snapshot.status = "no-snapshot-prod"`; never attempt a production dump.
   - The snapshot contains real user data: it stays git-ignored and is removed by `/audit-cleanup` when the owner confirms.

### `progress.json` Schema Reference
Read the full example in [.agents/skills/test-role/references/progress-schema.json](../test-role/references/progress-schema.json) (`audit_progress_example`). If that file is missing, use these minimal keys: `date`, `run_id`, `target_url`, `mode` (`local|staging|prod|retest`), `commit`, `retest_of`, `laravel_log_baseline_bytes`, `snapshot { status, path }`, `total_duration_seconds`, `capabilities { book_submitted, book_published, payment_submitted, print_order_placed, ticket_opened, print_order_assigned }`, and `roles.<role> { order, file_no, status, report, findings_file, started_at, finished_at, duration_seconds, retries, slow_routes[], db_checks, log_errors_matched, counts { P0, P1, P2, blocked_by_upstream }, created_qa_records[{ type, id, source }] }`.

---

## Stage 2 — Progress Tracker (Tool-Agnostic)
Track the campaign steps using **`update_steps`** if available in the active agent environment; otherwise fall back to **`TodoWrite`** or a plain Markdown checklist synced with `qa-reports/YYYY-MM-DD/progress.json`:
1. Pre-flight (lock, guard, fixtures, snapshot)
2. Audit `guest` (`01-guest-report.md`)
3. Audit `author` (`03-author-report.md`)
4. Audit `admin` (`04-admin-report.md`)
5. Audit `reader` (`02-reader-report.md`)
6. Admin handoff (appendix in `04-admin-report.md`)
7. Audit `support` (`06-support-report.md`)
8. Audit `print-partner` (`07-print-partner-report.md`)
9. Audit `super-admin` (`05-super-admin-report.md`)
10. Consolidate all reports (`00-FINAL-SUMMARY.md` & `00-FIX-PLAN.md`)
11. Stage 5 Cleanup review (`/audit-cleanup`)

---

## Stage 3 — Domain-Ordered 7-Role Execution (Fault-Tolerant & Resumable)

Execute roles in **producer-before-consumer domain order** so every cross-role flow works naturally without broken dependencies:
1. **`guest`** — Public catalog, SEO/GEO, `robots.txt`, `/api/v1/*` `401` JSON checks.
2. **`author`** — Creates `[QA-TEST]` book with generated cover/PDF/EPUB, submits `in_review`, updates bKash, creates promotion. Sets `book_submitted`.
3. **`admin`** — Approves `[QA-TEST]` book (making it live & purchasable for Reader!), tests coupons/banners/SMS broadcast, verifies Admin limits vs Super Admin. Sets `book_published`.
4. **`reader`** — Reads/buys/reviews/bookmarks the published `[QA-TEST]` book, submits manual TrxID order, opens `[QA-TEST]` support ticket, places `[QA-TEST]` print order. Sets `payment_submitted`, `print_order_placed`, `ticket_opened`.
4b. **`admin-handoff` (its own step, own isolated browser context, 5-minute budget)** — Verify/approve the `[QA-TEST]` manual payment and assign the `[QA-TEST]` print order to `QA Print Partner`. Never perform this inside the reader's browser context. Sets `print_order_assigned`. Results are appended as `## Handoff` in `04-admin-report.md`; its findings carry `"phase": "handoff"`.
5. **`support`** — Replies to `[QA-TEST]` support ticket (verified back on Reader `/support`), escalates if needed, verifies NO `Direct Hide / Unhide Book` on `/admin/reports`.
6. **`print-partner`** — Verifies `/login` auto-redirect to `/print-partner`, updates assigned `[QA-TEST]` print order status + tracking (verified on Admin & Reader), verifies full BN localization.
7. **`super-admin`** — Verifies complete cross-role audit trail in `/admin/audit-logs`, checks `/admin/settings` (`bKash`/`Nagad`/`max_sample_percent`), `/admin/devices`, `/admin/backups`, `/admin/sms-gateway`, and Single Super Admin invariant.

### Mandatory Isolation, Safety, Verification & Telemetry Rules
- **Browser Isolation:** Every role — including `super-admin` and `admin-handoff` — MUST run in its own **dedicated isolated browser context / incognito profile** (never share cookies or inspect existing browser tabs). Close each context when its role ends.
- **Non-destructive safety (highest priority):** NEVER delete real user accounts or alter real production settings; prefix every test record with `[QA-TEST]`; append each created record's type + ID to `progress.json` (`created_qa_records`) immediately after creation; only delete records listed there (see Stage 5).
- **Upstream Check:** Apply the "Upstream Dependency Map" rules before every consumer role.
- **Database-Level Row & `audit_logs` Verification (Beyond UI Checks):**
  - After every `[QA-TEST]` write/submit, verify the actual database row — do NOT trust UI text alone!
  - On **local/staging**, run read-only `php artisan tinker --execute="..."` (or read-only SQL) to confirm: integer poisha math (`order_items.author_share + platform_share`), `wallet_transactions` ledger row matches balance delta, `user_books` entitlement activates ONLY after payment verification, `payments.trx_id` uniqueness & `verified_by`, encrypted `authors` payout/NID fields, `print_orders`/`reports` state, and corresponding `audit_logs` chain rows.
  - On **remote `--prod`**, verify via read-only Admin/Super Admin tables (`/admin/audit-logs`, `/admin/transactions`, `/admin/orders`) or read-only SSH tinker if available; clearly mark any uninspectable DB column as `UI-ONLY-PROD`.
  - Mismatched backend data, float poisha math, or missing `audit_logs` entries MUST be logged as **`P0`/`P1`** even if the UI looked fine.
- **Laravel Log Correlation (`storage/logs/laravel.log`):**
  - Before starting each role, note the current byte/line offset of `laravel/storage/logs/laravel.log`.
  - After each role (or immediately on any HTTP `500`/failed action), extract all new `ERROR`/`CRITICAL`/`ALERT` entries written since that role's offset and correlate each error to the exact test step (`Exception class + message + file:line + top 3 stack frames`) inside the role report's findings table and the finding's `log_trace` field — giving `/fix-audit-all` exact stack traces instead of vague "button failed" notes.
- **Standardized Screenshot Filenames:**
  - Always save screenshots as `qa-reports/YYYY-MM-DD/screenshots/<01..07>-<role>-<step-NN>-<slug>.png` (e.g., `03-author-05-upload-epub.png`, `04-admin-02-approve-payment.png`, `03-author-blocked.png`) so every bug report and `/fix-audit-all` can link and locate evidence effortlessly.
- **Flake Guard (Before Logging Any P0/P1):**
  - Repeat the failing step once from a clean state (fresh page load; for state-changing steps, a fresh `[QA-TEST]` record). Still fails → `confidence: "confirmed"`. Passes on repeat → `confidence: "flaky"`, cap severity at `P2`, tag it `flaky`.
  - Exception: security/RBAC/IDOR, money math, and data-loss findings are never re-executed as writes; confirm them with a read-only DB/UI recheck and a code trace instead.
- **Evidence Requirement:** Every finding must carry route, numbered repro steps, expected vs actual, a screenshot path, and (when applicable) log trace, DB mismatch, `load_ms`, and suspected files.
- **Time-Profiling, Timeout & Slow-Route Detection:**
  - Record `started_at`, `finished_at`, `duration_seconds`, and any `slow_routes` (`load_ms > 3000`) for every role inside `progress.json`.
  - Flag consistently slow roles or routes (`> 3000ms`) as a potential **`P1` performance/N+1 signal** in the role report and compute next-run ETA from total duration.
  - Each role has a hard time budget of **30 minutes** (`admin-handoff`: 5 minutes). Exceeding it counts as a timeout failure and follows the retry/partial rule below.
- **Retry & Partial Recovery (Zero Campaign Crashes):**
  - Retry transient login/network/timeout failures up to **2 times** per role (store the count in `retries`).
  - If a role still fails after 2 retries: capture an error screenshot (`screenshots/<01..07>-<role>-blocked.png`), write a **`PARTIAL`** report documenting the exact blocker/timeout + correlated Laravel log trace, set `"status": "partial"` in `progress.json`, and **immediately continue to the next role**.
- **Cross-Role De-Duplication:** If the same fingerprint shows up in several roles, keep one canonical entry in the earliest role processed and add `also_seen_in: [<finding IDs>]`; later roles reference it by ID in their report and count it once.

### Role Completion Protocol (Run After Every Role)
1. Write the role report (`0N-<role>-report.md`) with a findings table: `ID | Severity | Status | Route | Symptom | Screenshot | Laravel Log Trace (Exception + file:line) | DB Row & audit_logs | Suspected Files`.
2. Write the role's findings JSON (contract below). If `/test-role` already produced one, validate and complete it; if it only produced Markdown, **derive the JSON from the report table now** so downstream skills never have to parse Markdown.
3. Update `capabilities` in `progress.json` for everything this role verified.
4. Checkpoint `progress.json` (`status`, `report`, `findings_file`, `started_at`, `finished_at`, `duration_seconds`, `retries`, `slow_routes`, `db_checks`, `log_errors_matched`, `counts`, `created_qa_records`) so any crash can resume seamlessly.

---

## Findings JSON Contract (`qa-reports/YYYY-MM-DD/findings/<file_no>-<role>-findings.json`)
Full example lives in [.agents/skills/test-role/references/progress-schema.json](../test-role/references/progress-schema.json) (`findings_file_example`).
- **Top-level keys:** `role`, `file_no`, `run_date`, `target_url`, `commit`, `findings[]`, `blocked_by_upstream[{ step, needs }]`.
- **Each finding key:** `id` (`AUTH-003`), `fingerprint`, `severity` (`P0|P1|P2`), `status`, `confidence` (`confirmed|flaky`), `category` (`defect|prototype-gap|perf-signal`), `symptom_class`, `phase` (`main|handoff`), `route`, `title`, `repro[]`, `expected`, `actual`, `screenshot`, `log_trace`, `db_mismatch`, `load_ms`, `suspected_files[]`, `also_seen_in[]`, `first_seen`, `last_seen`.
- `symptom_class` (fixed vocabulary, never free text): `http-500`, `auth`, `rbac-idor`, `money-math`, `data-mismatch`, `bfcache`, `overflow`, `redirect`, `untranslated`, `console-error`, `upload`, `validation`, `perf-n1`, `wording`, `prototype-gap`.
- **Fingerprint (stable across runs):** first 12 hex chars of `sha1("<route_pattern>|<symptom_class>|<primary_suspected_file or unknown>")`, where `route_pattern` is the lowercase route with query string removed and numeric IDs/UUIDs/slugs replaced by `{id}`. Never include free-text titles, timestamps, or screenshot names in the hash.
- When a fingerprint already exists in earlier runs, keep its `first_seen` and update `last_seen`; a previously `FIXED-PENDING-RETEST`/`VERIFIED-FIXED` fingerprint that fails again becomes `REOPENED`.

---

## Retest-Only Mode (`--retest-only`)
Purpose: verify `/fix-audit-all` results in minutes instead of re-running the whole campaign.
1. **Source:** read the findings JSON of the latest previous run (or `--retest-from=<date>`) and collect every finding with `status = FIXED-PENDING-RETEST`. If none exist → report that and stop.
2. **New Run Folder:** create today's `qa-reports/YYYY-MM-DD/` with `mode: "retest"` and `retest_of: "<source date>"`; reuse the same pre-flight (lock, guard, health check, credentials), skip fixtures unless a finding needs an upload, and skip the snapshot unless the retest creates records.
3. **Scope:** run only the roles that own those findings, in domain order, executing only each finding's `repro` steps plus the minimum upstream capabilities (using the fixture-fallback rule). All isolation, DB verification, log correlation, flake-guard and screenshot rules still apply.
4. **Verdict per finding:** reproduces no more → `VERIFIED-FIXED`; still fails → `REOPENED` with fresh evidence. Any brand-new bug noticed along the way is logged as a normal `OPEN` finding.
5. **Output:** copy updated statuses forward into today's findings JSON, write `00-RETEST-SUMMARY.md` in Bangla (verified / reopened / new counts and links), upsert `metrics.json` with `mode: "retest"` (unless `--skip-metrics`), and update only the coverage rows actually exercised.

---

## Stage 4 — Consolidation, Trend Tracking & Coverage Matrix
1. Run `.agents/skills/consolidate/SKILL.md` on `qa-reports/YYYY-MM-DD/` (or inline fallback if missing) to produce `00-FINAL-SUMMARY.md` and `00-FIX-PLAN.md` (clearly flagging any `SKIPPED`, `PARTIAL` or `BLOCKED-BY-UPSTREAM` roles/steps). Counts come from the findings JSON files, never from re-reading Markdown.
2. **Trend Tracking (`qa-reports/metrics.json`) — skipped with `--skip-metrics`:**
   - Append/upsert today's run (`date`, `target_url`, `mode`, `commit`, `total_duration_seconds`, `counts: { P0, P1, P2 }`, per-role `status` + `duration_seconds`, and `open_issues` as a list of fingerprints) into `qa-reports/metrics.json` per `progress-schema.json`.
   - Compare with the previous run **by fingerprint**, restricted to the roles actually tested today (untested roles are reported as "unchanged, not retested"):
     - `fixed` = open in the previous run, absent now (or `VERIFIED-FIXED`).
     - `regression` = previously `FIXED-PENDING-RETEST`/`VERIFIED-FIXED`, present again (`REOPENED`).
     - `new` = fingerprint never seen before.
     - `still open` = open in both runs.
   - State the comparison in `00-FINAL-SUMMARY.md` with exact Bangla counts — e.g.: `"আগের রানের ১২টা P1-এর মধ্যে ৮টা ঠিক হয়েছে, ২টা নতুন (Regression), ২টা এখনো খোলা।"` — so `/fix-audit-all` effectiveness is objectively measurable.
3. **Feature Coverage Matrix (`qa-reports/00-COVERAGE.md`) — skipped with `--skip-metrics`:**
   - Create/update the persistent cross-run matrix tracking core LearnVow features (`Auth/OTP & bfcache`, `Public Catalog & SEO/GEO`, `Book Upload/EPUB/PDF`, `Web Reader & Sample`, `Manual TrxID Payment`, `Wallet/Balance Ledger`, `Subscription`, `Coupons & Banners`, `Print Order Pipeline`, `Support Tickets & Takedown`, `Author Payouts`, `Dynamic Settings`, `SMS Gateway & Broadcast`, `Audit Logs & Backups`) with `Last Tested Date | Role(s) | Status (PASS/FAIL/PARTIAL) | Freshness`.
   - Whenever `--roles` subset runs leave any feature untested for `> 14 days` or `NEVER`, highlight it as **`STALE / UNTESTED`** in both `00-COVERAGE.md` and `00-FINAL-SUMMARY.md`.
4. **Role Time-Profile & Next-Run ETA:**
   - Include a per-role timing breakdown table (`Role | Duration | Slow Routes >3s | DB Checks | Log Errors | Blocked-by-Upstream Steps`) and estimated next full-run ETA in `00-FINAL-SUMMARY.md`.

---

## Stage 5 — `[QA-TEST]` Cleanup Handoff
1. Collect every `[QA-TEST]` record ID recorded across `progress.json` (including `fixture-fallback` records) and the 7 role reports.
2. Present the cleanup summary to the owner and recommend running **`/audit-cleanup`** (which performs a safe dry-run preview and cleans `[QA-TEST]` data, `fixtures/`, and the DB snapshot only after explicit confirmation). Never delete records not listed in `progress.json`. If a snapshot exists, mention that it can restore staging to its pre-audit state if the owner prefers that over record-by-record cleanup.
3. Remove `progress.lock`.
4. Present final Bangla summary with clickable links to `00-FINAL-SUMMARY.md`, `00-FIX-PLAN.md`, `qa-reports/00-COVERAGE.md`, `qa-reports/metrics.json`, `findings/` JSON files, all role reports, trend diff vs previous run, role timing & ETA, `P0/P1/P2` totals (with `BLOCKED-BY-UPSTREAM` listed separately), and suggest **`/fix-audit-all`** (severity-first, branch-based automated fix campaign) or **`/fix-phase 1`** (phase-wise fix). After fixes are deployed to staging, suggest **`/audit-all --retest-only`**.