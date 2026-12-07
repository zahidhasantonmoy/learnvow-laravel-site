---
name: consolidate
description: >-
  Read all role QA reports inside qa-reports/YYYY-MM-DD/, deduplicate cross-role bugs, compute
  P0/P1/P2 and status counts, and generate a Bangla 00-FINAL-SUMMARY.md and phase-wise 00-FIX-PLAN.md.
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

1. Read `qa-reports/<date>/progress.json` (if present) so any **`SKIPPED`** or **`PARTIAL`** roles are prominently flagged in `00-FINAL-SUMMARY.md` instead of silently counted as passing.
2. Extract every finding's `ID`, `Role`, `Severity` (`P0` / `P1` / `P2` — map `CRITICAL`→`P0`, `HIGH`→`P1`, `MEDIUM`→`P2`), `Status` (`OPEN`, `FIXED-PENDING-RETEST`, `FIXED-VERIFIED`, `REOPENED`), `Route`, `Code Location`, and `Root Cause`.
3. Group duplicate root causes across roles under a single fix item while preserving all original IDs (for example: `Reader HIGH-01` + `Author-01` → shared header overflow fix in `layouts/app.blade.php`; `Admin-03` + `Support-04` → shared `ReportResource` eager loading).
4. Separate genuine bugs/security/UX issues from larger **Prototype Feature Gaps** (e.g., Yearly Plan, Institution Plan, Order Author Copies).

## Step 3 — Write `qa-reports/<date>/00-FINAL-SUMMARY.md`
Generate a crisp Bangla executive summary containing:
1. **Audit Metadata:** Date, target URL, audited commit, roles covered.
2. **Role-wise Scorecard Table:** `Role | P0 | P1 | P2 | OPEN | FIXED-PENDING-RETEST | FIXED-VERIFIED | REOPENED | Report Link` + Grand Total row.
3. **Production Readiness Verdict:** `READY` (0 P0, 0 P1 open) vs `NEEDS FIXES` (list every open P0/P1 blocker).
4. **Master Deduplicated Issue Tracker:** Sorted by Severity (`P0` → `P1` → `P2`) with `Fix Group ID | Original Issue IDs | Severity | Status | File(s) | Short Description`.
5. **Regression Diff vs Previous Audit (when an older `qa-reports/YYYY-MM-DD/00-FINAL-SUMMARY.md` exists):** Automatically compare against the previous audit folder and list **Newly Fixed**, **Still Open**, and **New Regressions**.
6. **Owner Decisions Needed:** Consolidate all "মালিকের জন্য প্রশ্ন" items from the 7 reports into one numbered list.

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
Reply concisely in Bangla with clickable links to `00-FINAL-SUMMARY.md` and `00-FIX-PLAN.md`, total counts, any owner questions, and suggest `/fix-phase 1`.
