---
name: audit-all
description: >-
  Orchestrate a full 7-role LearnVow QA audit end-to-end: discovery, structured plan, sequential
  deep testing of all 7 roles (guest, reader, author, admin, super-admin, support, print-partner),
  and final consolidated summary + phase-wise fix plan in qa-reports/YYYY-MM-DD/.
---

# `/audit-all` — Full 7-Role LearnVow Audit Campaign

Invoke as `/audit-all` (optional target URL, default `https://vynixcore.top`).

## Stage 1 — Discovery, Brainstorm & Clarification Gate
1. Create today's dated output directory: `qa-reports/YYYY-MM-DD/screenshots/`.
2. Check current deployed commit on target URL or local `git log -1 --oneline` so the audit header records the exact audited commit.
3. Verify test accounts exist for the 6 authenticated roles (`reader`, `author`, `admin`, `super-admin`, `support`, `print-partner`) via `qa-reports/YYYY-MM-DD/test-accounts-credentials.txt` (if missing or if any scope/destructive-test rule is unclear, **ask the owner BEFORE starting**).
4. Verify Chrome remote debugging is reachable and pre-generate shared upload fixtures once using `.agents/skills/test-role/scripts/generate-qa-fixtures.ps1` so Author/Admin/Support upload tests run smoothly.

## Stage 2 — Execution Checklist
Call `update_steps` with 8 ordered steps:
1. Audit Guest (`01-guest-report.md`)
2. Audit Reader (`02-reader-report.md`)
3. Audit Author (`03-author-report.md`)
4. Audit Admin (`04-admin-report.md`)
5. Audit Super Admin (`05-super-admin-report.md`)
6. Audit Support (`06-support-report.md`)
7. Audit Print Partner (`07-print-partner-report.md`)
8. Consolidate all 7 reports (`00-FINAL-SUMMARY.md` & `00-FIX-PLAN.md`)

## Stage 3 — Sequential 7-Role Human-Like Execution + Cross-Role Verification
Run the full human-like A-to-Z procedure from `.agents/skills/test-role/SKILL.md` for each role in order:
- `guest` → `reader` → `author` → `admin` → `super-admin` → `support` → `print-partner`.
- **Session isolation is mandatory:** Never share cookies or browser storage between roles.
- **Cross-role data-flow chaining:** Because roles run in natural order (`reader` creates `[QA-TEST]` ticket/order → `author` submits `[QA-TEST]` book → `admin` reviews/assigns print order → `super-admin` checks `audit_logs` → `support` replies to `[QA-TEST]` ticket → `print-partner` updates assigned print order), verify live end-to-end data output across roles!
- **Non-destructive production safety:** Never delete real user accounts or alter real production settings; prefix all test records with `[QA-TEST]` and record their IDs for cleanup.
- Keep `Super Admin` session untouched if the owner is logged in on their primary browser tab.

## Stage 4 — Consolidation & Final Handoff
1. Run the `.agents/skills/consolidate/SKILL.md` workflow on `qa-reports/YYYY-MM-DD/` to produce:
   - `qa-reports/YYYY-MM-DD/00-FINAL-SUMMARY.md`
   - `qa-reports/YYYY-MM-DD/00-FIX-PLAN.md`
2. Present a concise Bangla executive summary to the user with:
   - Clickable links to `00-FINAL-SUMMARY.md`, `00-FIX-PLAN.md`, and all 7 role reports.
   - Total `P0 / P1 / P2` counts and Go/No-Go verdict.
   - Complete list of `[QA-TEST]` records created (for safe cleanup).
   - Recommended next command: `/fix-phase 1`.
