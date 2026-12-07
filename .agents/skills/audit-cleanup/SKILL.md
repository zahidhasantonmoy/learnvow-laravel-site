---
name: audit-cleanup
description: >-
  Safely preview and clean up [QA-TEST] records and temporary upload fixtures created during
  /test-role or /audit-all runs (using progress.json and strict [QA-TEST] prefix filtering),
  always requiring explicit user confirmation before any deletion or unpublishing.
---

# `/audit-cleanup` — Safe `[QA-TEST]` Data & Fixture Cleanup

Invoke as `/audit-cleanup` (defaults to the latest `qa-reports/YYYY-MM-DD/` folder) or `/audit-cleanup YYYY-MM-DD`.

> **Safety Invariant:** NEVER delete real user records, paid financial ledgers (`orders`, `payments`, `wallet_transactions`, `audit_logs`), or anything without the explicit `[QA-TEST]` prefix. Always show a **dry-run preview** and obtain **explicit user consent** before mutating any database rows!

## Step 1 — Inventory `[QA-TEST]` Artifacts
1. Read `qa-reports/<date>/progress.json` (including `created_qa_records` with both `"source": "ui"` and `"source": "fixture-fallback"`, plus `snapshot.path`) and all `qa-reports/<date>/0*-report.md` cleanup sections to collect recorded `[QA-TEST]` IDs.
2. Run a **read-only dry-run** scan (local `php artisan tinker` or cPanel `/usr/local/bin/ea-php84 artisan tinker` if `--prod`) to list matching records:
   - `Book`: `title LIKE '[QA-TEST]%'` or `title LIKE '[TEST]%'` (unpublish/archive — never hard-delete if referenced by orders)
   - `ReadingCircle` / Clubs: `name LIKE '[QA-TEST]%'`
   - `Collection`: `name LIKE '[QA-TEST]%'`
   - `Coupon`: `code LIKE 'QATEST%'` and `used_count = 0`
   - `Banner`: `title LIKE '[QA-TEST]%'`
   - `SupportTicket`: `subject LIKE '[QA-TEST]%'` (mark `closed` or archive)
   - Local temp artifacts: `qa-reports/<date>/fixtures/`, `qa-reports/<date>/db-snapshot*`, and any stale `progress.lock` / `fix-progress.lock` files.

## Step 2 — Confirm With User (Mandatory Gate)
Present the exact dry-run count and IDs per table in a short table and ask:
- Confirm which items to **unpublish/archive/delete**? *(On staging/local, if `db-snapshot.sql[.gz]` exists, also offer restoring the pre-audit DB snapshot as an alternative to record-by-record cleanup!)*
- Confirm deleting the local `qa-reports/<date>/fixtures/`, `db-snapshot*`, and any stale `.lock` files?

Do **NOT** run any destructive query until the user replies clearly approving it.

## Step 3 — Execute Safe Cleanup
1. After user approval:
   - Unpublish `[QA-TEST]` books (`status = 'draft'` or `'archived'`) so they vanish from `/`, `/books`, `/sitemap.xml`, and `/llms.txt` without breaking foreign keys.
   - Delete safe non-financial `[QA-TEST]` test artifacts (unused `QATEST%` coupons, `[QA-TEST]` banners/collections/empty clubs) and close `[QA-TEST]` support tickets.
   - Remove local `qa-reports/<date>/fixtures/`, `qa-reports/<date>/db-snapshot*` (after user confirms), and any stale `progress.lock` / `fix-progress.lock`.
2. Update `qa-reports/<date>/progress.json` with `"cleanup_completed_at": "<ISO timestamp>"` and list cleaned IDs.
3. Report final summary of cleaned records and confirm public `/` & `/sitemap.xml` no longer expose `[QA-TEST]` items.
