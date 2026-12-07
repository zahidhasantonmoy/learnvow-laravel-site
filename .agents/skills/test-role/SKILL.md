---
name: test-role
description: >-
  Advanced human-like, codebase-driven A-to-Z QA audit for one LearnVow role (guest, reader, author,
  admin, super-admin, support, or print-partner). Staging-first safety gate (--prod double-confirmed),
  brainstorms & maps every route from codebase, generates cross-platform upload fixtures, tests directly
  in an isolated Chrome profile (1280x800 & 375x812, EN & BN), verifies cross-role data output in real time,
  retries gracefully on errors, and writes a deep Bangla report + UX suggestions in qa-reports/YYYY-MM-DD/.
---

# `/test-role` — Advanced Human-Like A-to-Z Role QA Audit

Invoke as `/test-role <role>` (e.g., `/test-role author`, `/test-role reader`).
- **Default Target URL:** Local/staging (`http://127.0.0.1:8000` or user-provided staging URL).
- **Live Production (`--prod`):** `/test-role <role> --prod` targets `https://vynixcore.top` — **always confirm explicitly before any write/submit on production** (unless `--prod --confirm-prod` was given).

> **Standardized Severity Scale:**
> - **`P0` (Blocker):** Login/auth broken, HTTP 500, data loss, broken money/entitlement math, or critical security/RBAC/IDOR bypass.
> - **`P1` (High):** Core flow broken or severely degraded (`bfcache` leak, overflow, wrong redirect, broken upload, untranslated core screen, JS console error) even if a workaround exists.
> - **`P2` (Medium):** UI/cosmetic/minor localization polish, wording/validation mismatch, non-critical N+1 query, or prototype gap.

---

## Stage 0 — Pre-Check, Brainstorm & Clarification Gate

1. **Check Bundled References (Graceful Fallback):**
   - Read [references/role-matrix.md](./references/role-matrix.md) and [references/report-template.md](./references/report-template.md) if present (if missing, notify user and use inline 7-pillar checklist & Bangla report table).
   - Inspect the live `laravel/` controllers, Filament resources, policies, and Blade views for this role so newly added features/buttons are never missed.
   - Check `docs/03-roles-and-permissions.md` and `docs/12-prototype-v3.21.html` (via browser, never raw HTML source).
2. **Brainstorm & Plan:**
   - Map all happy paths, sad paths, security/IDOR probes, cross-role data handoffs, upload fixtures, and EN/BN/mobile scenarios.
   - Use `update_steps` if available; otherwise fall back to `TodoWrite` or a plain markdown checklist.
3. **Clarify Before Starting (Interactive vs `--auto`):**
   - Read credentials from `qa-reports/YYYY-MM-DD/test-accounts-credentials.txt` (never commit or print passwords).
   - If credentials are missing or a business rule/prod write is ambiguous: in interactive mode **ask BEFORE executing**; in `--auto` mode mark the role **`SKIPPED (missing credentials)`** in `progress.json` and exit cleanly without blocking.

---

## Stage 1 — Cross-Platform Upload Fixtures (Windows / Linux / macOS)

If the role has upload flows (Author cover/PDF/EPUB/NID, Admin banner, etc.), generate tiny valid + invalid fixtures via the cross-platform PHP script:
```bash
php .agents/skills/test-role/scripts/generate-qa-fixtures.php qa-reports/YYYY-MM-DD/fixtures
```
*(Windows PowerShell wrapper also available at `.agents/skills/test-role/scripts/generate-qa-fixtures.ps1`; if PHP/script is missing, create minimal inline fixtures or mark upload tests `SKIPPED-NO-FIXTURE`.)*

Generated files: `qa-cover.png`, `qa-banner.png`, `qa-id-doc.png`, `qa-manuscript.pdf`, `qa-book.epub` (valid) + `qa-empty-corrupt.pdf` (`0-byte`) and `qa-fake-epub.epub` (sad-path MIME rejection).

---

## Stage 2 — Isolated Direct Browser Execution (7 Pillars + Fault Tolerance)

Always launch a **dedicated isolated browser context / incognito profile** for this role (including `super-admin` — never share cookies or depend on pre-existing browser tabs). Before starting, record **`started_at`** and the current byte/line offset of **`laravel/storage/logs/laravel.log`** (on local/staging directly; on remote `--prod`, use cPanel/SSH log tail if available or HTTP 500 response correlation).

**Retry Policy:** Retry transient login/network/timeout failures up to **2 times**. If still blocked after 2 retries, capture `screenshots/<01..07>-<role>-blocked.png`, attach any matched Laravel log trace, write a **`PARTIAL`** report with exact error details, update `progress.json` (with `duration_seconds`), and stop cleanly.

Test all **7 Pillars** like a real human Bangladeshi user:
1. **Auth, Session & `bfcache`:** Wrong password validation, post-login redirect (`print-partner` → `/print-partner`, staff → `/admin`), and **Log out → Browser Back** (`Cache-Control: no-store`, zero cached private data).
2. **A-to-Z Functional (Happy + Sad Paths):** Visit every screen, tab, modal, filter, search, and pagination control. Submit real EN + Bangla Unicode inputs prefixed with **`[QA-TEST]`**, hard-reload (`F5`) & re-login to verify persistence, and test sad paths (empty forms, invalid uploads, negative prices, duplicate TrxID).
3. **Real-Time Cross-Role Data-Flow & DB-Level Verification (UI + Backend):** Open a separate isolated context for the receiving role per [references/role-matrix.md](./references/role-matrix.md) AND verify the actual DB row after `[QA-TEST]` writes using read-only `php artisan tinker --execute="..."` (on local/staging; read-only Admin/Super Admin tables on `--prod`): confirm integer poisha math (`order_items.author_share` + `platform_share`), `wallet_transactions` ledger row, `user_books` entitlement, `payments.trx_id`/`verified_by`, encrypted PII, and `audit_logs` chain integrity!
4. **Security, RBAC & IDOR:** Probe every forbidden route/API (`401` JSON without `Accept`, `403`, `404`), cross-user IDOR IDs, CSRF `_token`, XSS escaping, masked PII (`bKash`/`NID`), and zero raw R2 path leaks.
5. **Design, Responsive (`1280×800` & `375×812`), Prototype Parity & Bilingual (`EN`/`BN`):** Zero horizontal overflow (`scrollWidth <= innerWidth`), zero broken images, `min-h-12` tap targets, LearnVow palette (`#FDF8EE`, `#1B5E3B`, `#14304A`, `#D97706`), formal **`আপনি`** pronoun, and consistent `BnNumeral` digits (`★ ৫/৫`).
6. **Performance, Laravel Log Correlation & Codebase Health:** `0` JS/Permissions-Policy console errors, `0` failed network assets, load time `< 3000ms` (record any slow route `> 3000ms` into `slow_routes[]` — persistent slowness is a `P1` signal), tail new `ERROR`/`CRITICAL` entries from `laravel/storage/logs/laravel.log` since role start and link exact `Exception + file:line + top 3 stack frames` to the failing test step, plus static check for `N+1` (`with()`), missing `paginate()`, `getStateUsing()`, and `authorize()`.
7. **Human UX Review & Proactive Suggestions:** Note friction points, confusing wording, or missing helpful touches and propose concrete UX/feature improvements in the report.

---

## Stage 3 — Evidence, Progress Checkpoint & Bangla Report

1. Save screenshots using the standardized naming convention: `qa-reports/YYYY-MM-DD/screenshots/<01..07>-<role>-<step-NN>-<slug>.png` (e.g., `03-author-05-upload-epub.png`) and link with relative paths.
2. Write the report to `qa-reports/YYYY-MM-DD/<01..07>-<role>-report.md` following [references/report-template.md](./references/report-template.md) (using prefixes `GUEST`/`READ`/`AUTH`/`ADM`/`SADM`/`SUP`/`PRINT`, standardized statuses `OPEN`/`REOPENED`/`VERIFIED-FIXED`, click-by-click Repro, screenshot + correlated Laravel log trace, DB check, exact `file:line`, and Root Cause), AND emit `qa-reports/YYYY-MM-DD/findings/<01..07>-<role>-findings.json` per [references/progress-schema.json](./references/progress-schema.json) (`findings_file_example`).
3. Update `qa-reports/YYYY-MM-DD/progress.json` per [references/progress-schema.json](./references/progress-schema.json) with `status` (`done` | `partial` | `skipped` | `blocked-by-upstream`), `started_at`, `finished_at`, `duration_seconds`, `slow_routes`, `db_checks`, `log_errors_matched`, `counts`, `findings_file`, and `created_qa_records`.
4. Reply concisely in Bangla with clickable report link, `P0/P1/P2` counts, duration, DB/log verification summary, top UX suggestions, and next step (`/audit-cleanup`, `/consolidate`, or `/fix-audit-all`).
