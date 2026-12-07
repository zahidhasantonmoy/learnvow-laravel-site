---
name: test-role
description: >-
  Advanced human-like, codebase-driven A-to-Z QA audit for one LearnVow role (guest, reader, author,
  admin, super-admin, support, or print-partner). Brainstorms & clarifies ambiguities first, maps every
  route/feature from the codebase, auto-generates upload fixtures, tests directly in Chrome (1280x800 &
  375x812, EN & BN) with real form inputs, verifies cross-role data output in real time, audits design,
  UX, security/RBAC/IDOR, and performance, and writes a deep Bangla report + UX suggestions in qa-reports/YYYY-MM-DD/.
---

# `/test-role` — Advanced Human-Like A-to-Z Role QA Audit

Invoke as `/test-role <role>` (e.g., `/test-role author`, `/test-role reader`, `/test-role admin`). Optional second argument: target base URL (defaults to `https://vynixcore.top`).

> **Core Philosophy:** Test **exactly like a meticulous human QA engineer + real Bangladeshi end user** — never rely only on HTTP status codes. Read the codebase first so zero features are missed, log into Chrome directly with the role's test account, type real data, upload real files, follow the data into the receiving role's screen to prove it landed accurately, judge the human UX, and document deep root causes + proactive improvement suggestions.

---

## Stage 0 — Brainstorm, Plan & Clarification Gate (BEFORE Starting)

1. **Read Codebase Reference First:**
   - Read [references/role-matrix.md](./references/role-matrix.md) for the target role's routes, Filament slugs, forbidden probes, cross-role data handoffs, and Pest test files.
   - Quickly inspect the actual controllers, Filament resources, policies, and Blade views in `laravel/` for that role so any newly added features/buttons are discovered automatically (never rely on memory!).
   - Inspect the role's screens in `docs/12-prototype-v3.21.html` (via browser, NEVER reading raw HTML source) and `docs/03-roles-and-permissions.md`.
2. **Brainstorm Edge Cases & Plan:**
   - List every feature, happy path, sad path (empty submit, invalid formats, oversize/corrupt upload, duplicate TrxID, boundary limits), security/IDOR probe, cross-role handoff, and EN/BN/mobile scenario to test.
   - Check `qa-reports/YYYY-MM-DD/test-accounts-credentials.txt` for the role's credentials (and any receiving role needed for cross-role output checks).
3. **STOP & Ask Questions If Anything Is Unclear:**
   - If credentials are missing, a business rule is ambiguous, or a test would mutate sensitive live production data (e.g., real payouts, deleting an account, sending live SMS to real numbers), **ask the owner clearly BEFORE starting browser execution**. Never guess silently.
4. **Publish Live Checklist:** Once clear, call `update_steps` with your concrete test plan for this role.

---

## Stage 1 — Auto-Generate Upload Test Fixtures (When Needed)

If this role has any file upload flow (Author manuscript/cover/audio/NID, Admin banner, Support attachment, etc.), run the bundled PowerShell fixture generator BEFORE opening the upload screen:
```powershell
& "e:\My_Projects\LearnVow\Learnvow november 2026\.agents\skills\test-role\scripts\generate-qa-fixtures.ps1" -OutDir "e:\My_Projects\LearnVow\Learnvow november 2026\qa-reports\$(Get-Date -Format 'yyyy-MM-dd')\fixtures"
```
This automatically generates tiny, safe upload files:
- **Happy-path valid files:** `qa-cover.png`, `qa-banner.png`, `qa-id-doc.png`, `qa-manuscript.pdf`, `qa-book.epub`
- **Sad-path rejection files:** `qa-empty-corrupt.pdf` (`0-byte`), `qa-fake-epub.epub` (plain text disguised as `.epub`)

Use BOTH valid and invalid files in the live browser to verify acceptance AND server-side MIME/size rejection (`422`) + clear UI error messages!

---

## Stage 2 — Direct Live Browser Testing (Human-Like Execution)

Open a **fresh isolated browser context** for the target role (never share cookies with another role or disturb the owner's primary Super Admin tab). Log in directly via the live UI and test across all **7 Pillars**:

### Pillar 1: Auth, Session & `bfcache` Security
- Test wrong password / invalid input error message.
- Verify post-login landing destination (e.g., `print-partner` → `/print-partner`, staff → `/admin`, `reader`/`author` → `/`).
- Test **Log out → Browser Back button**: confirm `Cache-Control: no-store` prevents any cached private data from appearing.

### Pillar 2: A-to-Z Functional Testing (Happy + Sad Paths)
- Visit **every single screen, tab, modal, filter, search, sort, and pagination control** discovered in Stage 0.
- Submit real data (always prefix created titles/names/tickets/clubs/coupons with **`[QA-TEST]`** so they are traceable and safely cleanable!).
- Test both **English AND Bangla Unicode input** (e.g. `[QA-TEST] বাংলা টেস্ট`) to ensure UTF-8 & font rendering never break.
- After every write/submit: **hard reload (`F5`)** AND verify persistence across **re-login** where critical.
- Test **sad paths**: empty submits, negative/zero paid price, invalid TrxID/gift code, invalid file uploads, boundary values (`sample_percent`, payout `< ৳500`).

### Pillar 3: Real-Time Cross-Role Data-Flow Verification (Input → Output)
Whenever the role creates or mutates data meant for **another role**, open a **separate browser context** logged into the receiving role and verify in real time that the data landed intact, accurately formatted, and actionable!
- Follow the exact cross-role handoff table in [references/role-matrix.md](./references/role-matrix.md) (e.g. `Reader` ticket → `Support` inbox → reply back on `Reader`; `Author` book submit → `Admin` review queue; `Admin` print assign → `Print Partner` queue → status update back on `Admin`/`Reader`; state mutation → `Super Admin` `/admin/audit-logs`).

### Pillar 4: Security, RBAC & IDOR Deep Probing
- Probe every forbidden route & API endpoint listed in [references/role-matrix.md](./references/role-matrix.md) (expect exact `401` JSON / `403` / `404`).
- Test IDOR by accessing another user's book/order/payout/print-order/ticket IDs.
- Verify CSRF `_token` on forms, `{{ }}` XSS escaping on submitted text, masked/encrypted PII (`bKash`, `NID`), zero raw R2/storage path leaks in HTML/JSON, and paid-chapter entitlement enforcement.

### Pillar 5: Design, Responsive Layout, Prototype Parity & Bilingual (`EN`/`BN`)
- Test every primary screen at **Desktop (`1280×800`)** AND **Mobile (`375×812`)**:
  - Assert `document.documentElement.scrollWidth <= window.innerWidth` (`0` horizontal overflow).
  - Assert `0` broken images (`img.complete && img.naturalWidth > 0`) and `min-h-12` (48dp) mobile tap targets.
- Compare visually against `docs/12-prototype-v3.21.html` and LearnVow brand tokens (`#FDF8EE`, `#1B5E3B`, `#14304A`, `#D97706`).
- Switch to **বাংলা (`BN`)** and inspect every heading, button, badge, empty state, modal, and numeral (`BnNumeral` on both sides, formal **`আপনি`** pronoun everywhere).

### Pillar 6: Performance & Runtime Health (Live + Codebase)
- Check browser console (`0` JS errors, `0` Permissions-Policy errors) and Network tab (`0` 4xx/5xx asset errors).
- Record load time & TTFB on key screens — flag any page `> 3000ms` or primary page `> 1 MB`.
- Inspect the underlying controllers/Filament resources in `laravel/` for `N+1` queries (missing `with()`), unpaginated `->get()`, or slow synchronous external calls.

### Pillar 7: Human UX Evaluation & Proactive Improvement Suggestions
Think like a first-time Bangladeshi user on a budget Android phone with slow internet:
- Where did you hesitate? Was any button label unclear, flow too many clicks, feedback missing, or error message unhelpful?
- What **missing feature (from prototype)** or **smart new UX improvement (not even in prototype)** would genuinely make this role's experience dramatically better?

---

## Stage 3 — Deep Observation, Evidence & Standardized Bangla Report

1. Capture clean screenshots for every P0/P1/P2 visual/security issue (and key passing views) into `qa-reports/YYYY-MM-DD/screenshots/<role>-NN-<slug>.png` and link using relative paths (`screenshots/...`).
2. Write the full report to `qa-reports/YYYY-MM-DD/<01..07>-<role>-report.md` strictly following [references/report-template.md](./references/report-template.md).
3. Every issue MUST include:
   - Unique ID (`<Role>-01`), Severity (`P0`/`P1`/`P2`), **`Status: OPEN`**, Area, Route, কী হচ্ছে, কী হওয়া উচিত, **click-by-click Repro ধাপ**, Screenshot/Evidence, **Exact Code Location (`file:line`)**, and **Root Cause**.
4. Include dedicated sections for:
   - **Cross-Role Data-Flow Verification টেবিল**
   - **UX পর্যবেক্ষণ ও উন্নতির সাজেশন (কী যোগ করলে আরও ভালো হতো)**
   - **Prototype গ্যাপ টেবিল**
   - **Performance & Codebase Health নোট**
   - **`[QA-TEST]` তৈরি হওয়া ডেটা ও ক্লিনআপ তালিকা**
   - **মালিকের জন্য প্রশ্ন**
5. Finish by replying in concise Bangla with clickable links to the saved report, `P0 / P1 / P2` summary, top UX suggestions, and recommended next step (`/consolidate` or `/fix-phase 1`).
