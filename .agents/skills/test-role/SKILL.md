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

Always launch a **dedicated isolated browser context / incognito profile** for this role (including `super-admin` — never share cookies or depend on pre-existing browser tabs).

**Retry Policy:** Retry transient login/network/timeout failures up to **2 times**. If still blocked after 2 retries, capture `screenshots/<role>-blocked.png`, write a **`PARTIAL`** report with exact error details, update `progress.json`, and stop cleanly.

Test all **7 Pillars** like a real human Bangladeshi user:
1. **Auth, Session & `bfcache`:** Wrong password validation, post-login redirect (`print-partner` → `/print-partner`, staff → `/admin`), and **Log out → Browser Back** (`Cache-Control: no-store`, zero cached private data).
2. **A-to-Z Functional (Happy + Sad Paths):** Visit every screen, tab, modal, filter, search, and pagination control. Submit real EN + Bangla Unicode inputs prefixed with **`[QA-TEST]`**, hard-reload (`F5`) & re-login to verify persistence, and test sad paths (empty forms, invalid uploads, negative prices, duplicate TrxID).
3. **Real-Time Cross-Role Data-Flow (Input → Output):** Open a separate isolated context for the receiving role per [references/role-matrix.md](./references/role-matrix.md) and confirm submitted data landed accurately in real time!
4. **Security, RBAC & IDOR:** Probe every forbidden route/API (`401` JSON without `Accept`, `403`, `404`), cross-user IDOR IDs, CSRF `_token`, XSS escaping, masked PII (`bKash`/`NID`), and zero raw R2 path leaks.
5. **Design, Responsive (`1280×800` & `375×812`), Prototype Parity & Bilingual (`EN`/`BN`):** Zero horizontal overflow (`scrollWidth <= innerWidth`), zero broken images, `min-h-12` tap targets, LearnVow palette (`#FDF8EE`, `#1B5E3B`, `#14304A`, `#D97706`), formal **`আপনি`** pronoun, and consistent `BnNumeral` digits (`★ ৫/৫`).
6. **Performance & Codebase Health:** `0` JS/Permissions-Policy console errors, `0` failed network assets, load time `< 3000ms`, plus static codebase check for `N+1` (`with()`), missing `paginate()`, `getStateUsing()`, and `authorize()`.
7. **Human UX Review & Proactive Suggestions:** Note friction points, confusing wording, or missing helpful touches and propose concrete UX/feature improvements in the report.

---

## Stage 3 — Evidence, Progress Checkpoint & Bangla Report

1. Save screenshots to `qa-reports/YYYY-MM-DD/screenshots/<role>-NN-<slug>.png` (linked with relative paths).
2. Write the report to `qa-reports/YYYY-MM-DD/<01..07>-<role>-report.md` following [references/report-template.md](./references/report-template.md) (every finding has `P0`/`P1`/`P2`, `Status: OPEN`, click-by-click Repro, Evidence, exact `file:line`, and Root Cause).
3. Update `qa-reports/YYYY-MM-DD/progress.json` with this role's status (`done` | `partial` | `skipped`), counts, and created `[QA-TEST]` record IDs.
4. Reply concisely in Bangla with clickable report link, `P0/P1/P2` counts, top UX suggestions, and next step (`/audit-cleanup`, `/consolidate`, or `/fix-phase 1`).
