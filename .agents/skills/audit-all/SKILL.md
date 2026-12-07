---
name: audit-all
description: >-
  Resilient, resumable 7-role LearnVow QA audit campaign: dependency pre-check, staging-first
  safety gate (--prod requires double confirmation), domain-ordered execution (guest -> author ->
  admin -> reader -> support -> print-partner -> super-admin), per-role retries & progress.json
  resume, consolidated summary/fix-plan, and Stage 5 /audit-cleanup handoff.
---

# `/audit-all` — Resilient Full 7-Role LearnVow Audit Campaign

## Invocation & Safety Flags
- **Default (Safe Staging/Local):** `/audit-all` → targets local/staging URL (`http://127.0.0.1:8000` or user-specified staging URL).
- **Live Production (`--prod`):** `/audit-all --prod` → targets `https://vynixcore.top`. **Mandatory Double-Confirmation Gate:** Before executing ANY write/submit action on production, confirm the target URL and non-destructive `[QA-TEST]` rules explicitly with the owner (unless `--prod --confirm-prod` was explicitly supplied).
- **Autonomous Mode (`--auto`):** Never block waiting on missing credentials — test every role with available credentials and mark missing ones `SKIPPED` in `progress.json` and the final summary.
- **Role Subset (`--roles=author,admin`):** Run only the specified comma-separated roles instead of all 7.
- **Fresh Run (`--fresh`):** Ignore prior `done` entries in `progress.json` and re-run all selected roles from scratch.

---

## Standardized Severity Scale (Consistent Across All 7 Reports)
- **`P0` (Blocker):** Login/auth broken, HTTP 500, data loss, broken money/entitlement math, or critical security/RBAC/IDOR bypass.
- **`P1` (High):** Core role flow broken or severely degraded (`bfcache` leak, overflow, wrong redirect, broken upload, untranslated core screen, JS console error) even if a workaround exists.
- **`P2` (Medium):** UI/cosmetic/minor localization polish, wording/validation mismatch, non-critical N+1 query, or prototype parity gap.

---

## Stage 1 — Pre-Flight, Dependency Check & Resume Detection
1. **Verify Optional/External Skill Files (with Graceful Fallbacks):**
   - Check for `.agents/skills/test-role/SKILL.md`, `.agents/skills/consolidate/SKILL.md`, and `.agents/skills/test-role/scripts/generate-qa-fixtures.php`.
   - If any file is missing → **notify the user clearly and apply its fallback** (never halt mid-campaign):
     - Missing `test-role/SKILL.md` → run inline 7-pillar checklist (Auth/`bfcache`, Happy+Sad path, RBAC/IDOR, `1280×800`/`375×812`, EN/BN, Console, Code trace).
     - Missing `consolidate/SKILL.md` → build `00-FINAL-SUMMARY.md` & `00-FIX-PLAN.md` manually from completed reports.
     - Missing `generate-qa-fixtures.php` → create tiny inline temp files via `php -r` or mark upload cases `SKIPPED-NO-FIXTURE`.
2. **Target Health Pre-Check (Before Launching Chrome):**
   - Probe `<target_url>/api/v1/health` (`curl.exe` on Windows / `curl` on Linux-macOS). If unreachable on local default (`http://127.0.0.1:8000`), offer to start `php artisan serve` or ask for the staging URL immediately instead of wasting browser timeouts.
3. **Create/Load Campaign State (`qa-reports/YYYY-MM-DD/progress.json`):**
   - Follow `.agents/skills/test-role/references/progress-schema.json` strictly so `/test-role`, `/consolidate`, and `/audit-cleanup` share identical keys.
   - Create `qa-reports/YYYY-MM-DD/screenshots/` and inspect `progress.json` (if it already exists and `--fresh` is NOT set):
     - Any role already marked `"status": "done"` with a non-empty report file is **automatically skipped (resumed)**!
   - Record target URL, `mode` (`staging` | `prod`), current `git log -1 --oneline`, and per-role status object.
3. **Credentials & Autonomy Rule:**
   - Check `qa-reports/YYYY-MM-DD/test-accounts-credentials.txt` (never print passwords in reports or commit credentials).
   - **Interactive mode:** Ask once for missing credentials before starting.
   - **Autonomous mode (`--auto`) or partial credentials:** Do NOT stall — run all roles that have credentials (plus `guest`), mark unavailable roles `"status": "skipped"` (`reason: "missing credentials"`) in `progress.json`, and reflect them clearly in `00-FINAL-SUMMARY.md`.
4. **Cross-Platform Upload Fixtures:**
   - Run once for all roles (works on Windows, Linux, and macOS):
     ```bash
     php .agents/skills/test-role/scripts/generate-qa-fixtures.php qa-reports/YYYY-MM-DD/fixtures
     ```

---

## Stage 2 — Progress Tracker (Tool-Agnostic)
Track the 9 stages using **`update_steps`** if available in the active agent environment; otherwise fall back to **`TodoWrite`** or a plain Markdown checklist synced with `qa-reports/YYYY-MM-DD/progress.json`:
1. Audit `guest` (`01-guest-report.md`)
2. Audit `author` (`03-author-report.md`)
3. Audit `admin` (`04-admin-report.md`)
4. Audit `reader` (`02-reader-report.md`)
5. Audit `support` (`06-support-report.md`)
6. Audit `print-partner` (`07-print-partner-report.md`)
7. Audit `super-admin` (`05-super-admin-report.md`)
8. Consolidate all reports (`00-FINAL-SUMMARY.md` & `00-FIX-PLAN.md`)
9. Stage 5 Cleanup review (`/audit-cleanup`)

---

## Stage 3 — Domain-Ordered 7-Role Execution (Fault-Tolerant & Resumable)

Execute roles in **producer-before-consumer domain order** so every cross-role flow works naturally without broken dependencies:
1. **`guest`** — Public catalog, SEO/GEO, `robots.txt`, `/api/v1/*` `401` JSON checks.
2. **`author`** — Creates `[QA-TEST]` book with generated cover/PDF/EPUB, submits `in_review`, updates bKash, creates promotion.
3. **`admin`** — Approves `[QA-TEST]` book (making it live & purchasable for Reader!), tests coupons/banners/SMS broadcast, verifies Admin limits vs Super Admin.
4. **`reader`** — Reads/buys/reviews/bookmarks the published `[QA-TEST]` book, submits manual TrxID order, opens `[QA-TEST]` support ticket, places `[QA-TEST]` print order.
   - **Admin Mini-Handoff (10s):** Briefly verify/approve the `[QA-TEST]` manual payment & assign the `[QA-TEST]` print order to `QA Print Partner` so Step 6 is guaranteed to have a live assigned print order!
5. **`support`** — Replies to `[QA-TEST]` support ticket (verified back on Reader `/support`), escalates if needed, verifies NO `Direct Hide / Unhide Book` on `/admin/reports`.
6. **`print-partner`** — Verifies `/login` auto-redirect to `/print-partner`, updates assigned `[QA-TEST]` print order status + tracking (verified on Admin & Reader), verifies full BN localization.
7. **`super-admin`** — Verifies complete cross-role audit trail in `/admin/audit-logs`, checks `/admin/settings` (`bKash`/`Nagad`/`max_sample_percent`), `/admin/devices`, `/admin/backups`, `/admin/sms-gateway`, and Single Super Admin invariant.

### Mandatory Isolation & Failure-Handling Rules
- **Browser Isolation:** Every role — including `super-admin` — MUST run in its own **dedicated isolated browser context / incognito profile** (never share cookies or inspect existing browser tabs).
- **Retry & Partial Recovery (Zero Campaign Crashes):**
  - Retry transient login/network/timeout failures up to **2 times** per role.
  - If a role still fails after 2 retries: capture an error screenshot (`screenshots/<role>-blocked.png`), write a **`PARTIAL`** report documenting the exact blocker/timeout, set `"status": "partial"` in `progress.json`, and **immediately continue to the next role**.
- **Checkpoint After Every Role:** Update `qa-reports/YYYY-MM-DD/progress.json` after each role finishes (recording `status`, `report`, `counts`, and created `[QA-TEST]` IDs) so any crash can resume seamlessly.

---

## Stage 4 — Consolidation
Run `.agents/skills/consolidate/SKILL.md` on `qa-reports/YYYY-MM-DD/` (or inline fallback if missing) to produce `00-FINAL-SUMMARY.md` (clearly flagging any `SKIPPED` or `PARTIAL` roles) and `00-FIX-PLAN.md`.

---

## Stage 5 — `[QA-TEST]` Cleanup Handoff
1. Collect every `[QA-TEST]` record ID recorded across `progress.json` and the 7 role reports.
2. Present the cleanup summary to the owner and recommend running **`/audit-cleanup`** (which performs a safe dry-run preview and cleans `[QA-TEST]` data + `fixtures/` only after explicit confirmation).
3. Present final Bangla summary with clickable links to `00-FINAL-SUMMARY.md`, `00-FIX-PLAN.md`, all role reports, `P0/P1/P2` totals, and suggest **`/fix-audit-all`** (role-by-role automated fix campaign) or **`/fix-phase 1`** (phase-wise fix).
