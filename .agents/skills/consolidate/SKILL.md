---
name: consolidate
description: >-
  Read all role QA reports inside qa-reports/YYYY-MM-DD/, deduplicate cross-role bugs, compute
  P0/P1/P2, trend diff (qa-reports/metrics.json), role time-profile & ETA, update feature coverage
  matrix (qa-reports/00-COVERAGE.md), and generate Bangla 00-FINAL-SUMMARY.md & 00-FIX-PLAN.md.
---

# `/consolidate` — QA Report Consolidator & Phase-Wise Fix Planner

Invoke as `/consolidate` (defaults to the latest dated folder in `qa-reports/`) or `/consolidate YYYY-MM-DD`.

## Step 1 — Discover & Read All Role Reports
1. Locate the target folder under `qa-reports/` (latest `YYYY-MM-DD` folder if not specified).
2. Read every role report file present (`01-guest-*.md`, `02-reader-*.md`, `03-author-*.md`, `04-admin-*.md`, `05-super-admin-*.md`, `06-support-*.md`, `07-print-partner-*.md`).
3. Verify screenshot links resolve to files inside `qa-reports/<date>/screenshots/`.

## Step 2 — Deduplicate & Normalize Findings
Use the unified LearnVow severity definitions across all reports:
- **`P0` (Blocker):** Login/auth broken, HTTP 500, data loss, broken money/entitlement math, or critical security/RBAC/IDOR bypass.
- **`P1` (High):** Core role flow broken or severely degraded (`bfcache` leak, overflow, wrong redirect, broken upload, untranslated core screen, JS console error) even if a workaround exists.
- **`P2` (Medium):** UI/cosmetic/minor localization polish, wording/validation mismatch, non-critical N+1 query, or prototype parity gap.

1. Read `qa-reports/<date>/progress.json` and `qa-reports/<date>/findings/<file_no>-<role>-findings.json` (preferring findings JSON for counts/fingerprints and falling back to Markdown only if JSON is missing) so any **`SKIPPED`**, **`PARTIAL`**, or **`BLOCKED-BY-UPSTREAM`** roles/steps are prominently flagged in `00-FINAL-SUMMARY.md` instead of silently counted as passing or fake bugs.
2. Extract every finding's `ID` (`GUEST`/`READ`/`AUTH`/`ADM`/`SADM`/`SUP`/`PRINT`), `fingerprint`, `Role`, `Severity` (`P0` / `P1` / `P2` — map `CRITICAL`→`P0`, `HIGH`→`P1`, `MEDIUM`→`P2`), `Status` (`OPEN`, `REOPENED`, `FIXED-PENDING-RETEST`, `VERIFIED-FIXED`, `BLOCKED`, `NEEDS-OWNER-DECISION`, `NOT-REPRODUCIBLE`, `WONT-FIX`), `Route`, `Code Location`, `Log Trace`, and `Root Cause`.
3. Group duplicate root causes across roles under a single fix item while preserving all original IDs (for example: `Reader HIGH-01` + `Author-01` → shared header overflow fix in `layouts/app.blade.php`; `Admin-03` + `Support-04` → shared `ReportResource` eager loading).
4. Separate genuine bugs/security/UX issues from larger **Prototype Feature Gaps** (e.g., Yearly Plan, Institution Plan, Order Author Copies).

## Step 3 — Update `qa-reports/metrics.json`, `qa-reports/00-COVERAGE.md` & Write `00-FINAL-SUMMARY.md`
1. **Update Trend History (`qa-reports/metrics.json`):**
   - Append or upsert today's run (`date`, `target_url`, `mode`, `commit`, `total_duration_seconds`, `counts: { P0, P1, P2 }`, per-role `{ status, duration_seconds, P0, P1, P2 }`, and normalized `open_issues` fingerprints) per `.agents/skills/test-role/references/progress-schema.json`.
   - Compare against the previous run in `metrics.json` (or prior `00-FINAL-SUMMARY.md` if `metrics.json` is new) to compute exact **Fixed**, **New (Regression)**, and **Still Open** counts per severity!
2. **Update Persistent Coverage Matrix (`qa-reports/00-COVERAGE.md`):**
   - Update every LearnVow feature row (`Auth/OTP & bfcache`, `Catalog & SEO/GEO`, `Book Upload/EPUB/PDF`, `Web Reader & Sample`, `Manual TrxID Payment`, `Wallet/Balance Ledger`, `Subscription`, `Coupons & Banners`, `Print Order Pipeline`, `Support Tickets & Takedown`, `Author Payouts`, `Dynamic Settings`, `SMS Gateway & Broadcast`, `Audit Logs & Backups`) with `Last Tested Date`, `Role(s)`, `Status` (`PASS`/`FAIL`/`PARTIAL`), and `Freshness`.
   - Flag any feature untouched for `> 14 days` or `NEVER` as **`STALE / UNTESTED`** (critical after `--roles` subset runs).
3. **Write `qa-reports/<date>/00-FINAL-SUMMARY.md`** (crisp Bangla executive summary containing):
   - **Audit Metadata:** Date, target URL, audited commit, roles covered (`COMPLETE` / `PARTIAL` / `SKIPPED`).
   - **Role-wise Scorecard & Timing Table:** `Role | Status | Duration | Slow Routes >3s | DB Checks | Log Errors | Blocked-by-Upstream | P0 | P1 | P2 | OPEN | VERIFIED-FIXED | Report Link` + Grand Total & **Next-Run ETA**.
   - **Trend Diff vs Previous Run (Bangla — Fingerprint-Matched):** Compare by stable `fingerprint` (restricted to roles tested today) and state exact delta counts — e.g., `"আগের রানের ১২টা P1-এর মধ্যে ৮টা ঠিক হয়েছে, ২টা নতুন (Regression), ২টা এখনো খোলা"` — listing **Newly Fixed**, **Still Open**, and **New Regressions**.
   - **Production Readiness Verdict:** `READY` (0 P0, 0 P1 open, 0 DB integrity failures) vs `NEEDS FIXES` (list every open P0/P1 blocker).
   - **Master Deduplicated Issue Tracker:** Sorted by Severity (`P0` → `P1` → `P2`) with `Fix Group ID | Original Issue IDs | Severity | Status | File(s) | Log Trace | Short Description`.
   - **Coverage Blind-Spots:** List any `STALE (>14d)` or `NEVER` tested features from `qa-reports/00-COVERAGE.md`.
   - **Owner Decisions Needed:** Consolidate all "মালিকের জন্য প্রশ্ন" items from the 7 reports into one numbered list.

## Step 4 — Write `qa-reports/<date>/00-FIX-PLAN.md`
Group all `OPEN` / `REOPENED` items into executable phases:
- **Phase 1 — P0 & P1 Blockers (Security, RBAC, `bfcache`, Layout Overflow, Broken Flows, Console Errors, Production Data)**
- **Phase 2 — P2 Polish (Filament UI, Bangla Localization, Validation, Accessibility, N+1 Performance, SEO/GEO)**
- **Phase 3 — Optional Prototype Gaps (New Features requiring owner confirmation)**

For every item in each phase, include:
- Exact LearnVow file paths to modify
- Concrete root-cause fix approach (aligned with `.agents/rules/*.md`)
- Exact Pest test file(s) in `laravel/tests/Feature/` to run/update

## Step 5 — Report Back
Reply concisely in Bangla with clickable links to `00-FINAL-SUMMARY.md`, `00-FIX-PLAN.md`, `qa-reports/00-COVERAGE.md`, and `qa-reports/metrics.json`, trend diff vs previous run, role timing & ETA, total counts, any owner questions, and suggest `/fix-audit-all` or `/fix-phase 1`.
