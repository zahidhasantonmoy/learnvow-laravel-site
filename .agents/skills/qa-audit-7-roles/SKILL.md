---
name: qa-audit-7-roles
description: >-
  Structured 7-role QA, RBAC security, bilingual EN/BN, responsive viewport, and prototype parity
  audit procedure for LearnVow. Use when auditing the live site or staging across Guest, Reader,
  Author, Admin, Super Admin, Support, and Print Partner roles and generating reports in qa-reports/.
---

# LearnVow 7-Role QA & Security Audit Runbook

Use this workflow as the shared QA standard across all 7 launch roles, or invoke the specialized slash commands directly:
- `/test-role <role>` — Deeply audit one role and write its Bangla report
- `/audit-all` — Run all 7 roles in domain order (`guest → author → admin → reader → support → print-partner → super-admin`) with `progress.json` resume & `--prod` safety gate
- `/audit-cleanup` — Safely preview & remove `[QA-TEST]` records and temp fixtures after confirmation
- `/consolidate` — Build `00-FINAL-SUMMARY.md` & `00-FIX-PLAN.md` (with regression diff vs previous run)
- `/fix-audit-all` — Automated role-by-role fix campaign across all 7 reports with per-role commits & `fix-progress.json` resume
- `/fix-phase <phase>` — Fix a specific phase of issues with Pest tests, commit & push
- `/retest` — Re-verify `FIXED-PENDING-RETEST` issues live (`FIXED-VERIFIED` / `REOPENED`)
- `/smoke` — Fast 60-second post-deploy health check

## Output Folder Structure
Save all reports for a run in a single dated folder (never split across two folders):
```text
qa-reports/YYYY-MM-DD/
├── 01-guest-audit.md
├── 02-reader-audit.md
├── 03-author-report.md
├── 04-admin-report.md
├── 05-super-admin-report.md
├── 06-support-report.md
├── 07-print-partner-report.md
└── screenshots/
```
*(Keep test credentials out of committed Git history.)*

---

## Core Audit Matrix (Run for Every Role)

For the complete codebase-verified route table, cross-role data-flow handoff map, Bangla report template, and auto-generated upload fixture script, always use:
- `.agents/skills/test-role/SKILL.md`
- `.agents/skills/test-role/references/role-matrix.md`
- `.agents/skills/test-role/references/report-template.md`
- `.agents/skills/test-role/scripts/generate-qa-fixtures.ps1`

For each role, brainstorm & clarify ambiguities before starting, use an **isolated browser context**, and check all 7 dimensions:

1. **Auth, Session & `bfcache` Security:**
   - Wrong password shows friendly validation error.
   - Login lands on the right destination (`print-partner` → `/print-partner`, `admin`/`support`/`super-admin` → `/admin`, `reader`/`author` → `/`).
   - Log out → press browser **Back** button → confirm NO cached private data is displayed (`Cache-Control: no-store`).
2. **RBAC & IDOR Boundary Matrix:**
   - Probe forbidden panels & routes directly (`403`/`404`):
     - `guest`: `/admin`, `/my-library`, `/author/dashboard`, `/api/v1/me` (`401` JSON even without `Accept` header), paid `/chapters/1` (sample only).
     - `reader`: `/admin`, `/author/dashboard`, `/print-partner`, paid `/chapters/1` without `?mode=sample` (`403`), `/checkout/...` with unverified phone/email.
     - `author`: `/admin`, `/print-partner`, another author's `/author/books/{other}/edit` (`403`), `/author/payouts/{other}/statement` (`404`).
     - `admin`: `/admin/users`, `/admin/roles`, `/admin/settings`, `/admin/audit-logs`, `/admin/backups`, `/admin/sms-gateway` (`403`); cannot edit book prices/share % or approve payouts.
     - `support`: `/admin/books`, `/admin/payments`, `/admin/orders`, `/admin/settings`, `/admin/audit-logs` (`403`); MUST NOT see `Direct Hide / Unhide Book` on `/admin/reports`.
     - `print-partner`: `/admin`, `/author/dashboard` (`403`); unassigned print order IDs (`404`).
     - `super-admin`: Single Super Admin invariant (cannot create 2nd `super-admin`, cannot ban self, cannot rename `super-admin` role).
3. **Responsive Layout & Console (`1280×800` & `375×812`):**
   - Measure `document.documentElement.scrollWidth <= window.innerWidth` on every primary screen.
   - Verify `0` JS console errors (including `Permissions policy violation: unload`), `0` 4xx/5xx network assets, and `0` broken images (`img.complete && img.naturalWidth > 0`).
4. **Bilingual Localization (`EN` & `BN`):**
   - Toggle between `EN` and `BN` and verify zero untranslated headings, buttons, badges, or mixed numerals (`★ ৫/৫`).
   - Verify formal Bengali pronoun **`আপনি`** is used consistently (including reader).
   - Verify mobile drawer includes `Reading Circles` and `Digits` toggle.
5. **Happy Path + Sad Path + Data-Flow Persistence:**
   - Prefix any created QA test records with `[QA-TEST]` so they can be cleaned up cleanly afterward!
   - Submit empty/invalid forms (sad path) AND valid forms (happy path), then reload AND verify cross-role visibility (e.g., Author submits book → Admin sees `in_review` → Audit Log records action).
6. **SEO & GEO (Guest Role):**
   - Verify `/robots.txt` (AI answer crawlers allowed, training crawlers blocked, absolute `Sitemap:`), `/sitemap.xml`, `canonical`, `hreflang`, `og:image` (1200×630), and JSON-LD validity.
7. **Performance:**
   - Flag any page taking `> 3000ms` total load time and scan resource/controller code for missing eager loading (`N+1`) or unpaginated `->get()` queries.

---

## Report Severity & Format Standard
Classify every finding cleanly:
- **P0 (Blocker):** 500 error, data loss, broken payment/entitlement, or critical auth bypass.
- **P1 (High):** Security/RBAC gap, `bfcache` leak, horizontal overflow, broken login redirect, console error, or untranslated core flow.
- **P2 (Medium):** Minor UI/Filament bug, partial translation, validation mismatch, N+1 query, or prototype gap.

Each report MUST include:
1. Executive summary + issue counts (`P0 / P1 / P2`)
2. Findings table: `ID | Severity | Area | Route | Observed | Expected | Repro Steps | Evidence (relative screenshots/...) | Code Location | Root Cause`
3. Verified passing checks ("What works — no need to re-test")
4. Data-flow verification table + Performance notes + Cleanup of `[QA-TEST]` records.
