# LearnVow Web — Role 07: Super Admin (`prompts/07-super-admin.md`)

- **Stitch Project:** `LearnVow Web 07 Super Admin`
- **Design System:** Direction 2 — **Quiet Daylight** (`/stitch-docs/design/web/DESIGN.md`)
- **Coverage:** `13` screens across `3` Parts (strictly Super Admin ONLY governance, pricing, roles, users, payout approvals, analytics/exports, subscription pool, devices, backups, SMS gateway, DRM, maintenance mode, and AI/GEO policy — enforcing the Single Super Admin invariant).

---

## Stitch Rapid Prompt (Clickable 5-Screen Core Flow — Same as Part 1)

```text
Create a clickable 5-screen desktop web prototype (1440px, English) for "LearnVow Web 07 Super Admin" in Quiet Daylight style: ice-mist #F6F8FA canvas, #FFFFFF cards, 1px #DCE4EC borders, 14px radius, #111827 ink, #0F5C73 ocean slate-teal primary, #5B6AD0 periwinkle accents, Inter UI, JetBrains Mono audit diffs, fresh folded-page LearnVow logo. Left 260px sidebar with prominent "Super Admin" badge & EN|BN toggle.

Clickable flow:
1. LV-081 Super Admin — Platform Settings & Pricing: dynamic bKash/Nagad numbers, Premium ৳99/mo, 7d trial, 80% share, ৳500 min payout, max sample %, 7d refund window. Roles -> LV-082; Users -> LV-083; Payouts -> LV-085; Audit Logs -> LV-088.
2. LV-082 Super Admin — Roles & Permissions: core 7 roles locked + custom role creator.
3. LV-083 Super Admin — Users & Staff Management: role assignment (Single Super Admin invariant), Activate/Suspend/Ban modals.
4. LV-085 Super Admin — Author Payout Approvals: Approve / Reject / Mark Paid with bKash reference.
5. LV-088 Super Admin — Audit Logs Diff Viewer: actor email, action pill, expandable structured before -> after diff rendered cleanly once.
```

---

## Part 1 — Core Governance: Settings, Roles, Users, Payout Approvals & Audit Logs (`LV-081`, `LV-082`, `LV-083`, `LV-085`, `LV-088`)

```text
MASTER — LearnVow Web 07 Super Admin (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow Super Admin Governance Console (strictly ONE owner account ever). Controls platform settings, pricing, 80% share, roles/users, payout approvals, monthly subscription pool, analytics/exports, devices, backups, SMS gateway, DRM, maintenance, AI/GEO.
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards/tables, #EDF2F6 inputs, 1px #DCE4EC borders, 14px cards, pill badges/CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint), #5B6AD0 periwinkle accents. Zero cream/green/amber brand themes.
Fonts/Logo: Inter governance UI/tables; JetBrains Mono poisha/diffs/logs; fresh folded-page LearnVow logo.
Super Admin Shell (1440px): 260px left white sidebar (Logo + "Super Admin" periwinkle pill; Governance: Settings, Roles, Users, Payout Approvals, Pool, Analytics, Audit Logs, Devices, Backups, SMS Gateway, DRM, Maintenance, AI/GEO + Operations links) + top bar (search, EN|BN, bell, owner avatar).
Rules: Single Super Admin invariant (no 2nd super-admin, cannot ban self, core 7 roles locked). Integer poisha math (`৳1 = 100 poisha`). Every mutation requires confirm where destructive and writes a `before -> after` audit log.

SCREENS (5 screens, 1440px):

1. LV-081 Super Admin — Platform Settings & Pricing
Purpose: Dynamic control center for merchant accounts, pricing, splits, and limits.
Layout: Super Admin shell; grouped white cards (max-w-960px): (1) Manual Accounts (bKash/Nagad numbers + placeholder warning); (2) Pricing (Premium `9900` poisha = `৳99`, Trial `7`d, Fee `185` bps, Refund `7`d); (3) Author Economics (Share `80%`, Min Payout `50000` poisha = `৳500`, Max Sample `20%`); sticky save bar + #0F5C73 "Save Settings".
Content: Consistent "poisha" spelling with live Taka preview (`9900 poisha = ৳99.00`).
Actions: Edit values, validate ranges, save (audit-logged).
States: Saving spinner; Out-of-range error; Saved toast.

2. LV-082 Super Admin — Roles & Permissions
Purpose: Manage custom roles while locking all 7 core launch roles against delete/rename.
Layout: Super Admin shell; header + #0F5C73 "+ Create Custom Role"; table (Role Name, Core Lock badge on core 7 roles, Users count, Permissions count, "Edit Permissions", Delete disabled with lock tooltip on core 7); Permission Matrix drawer.
Content: Core 7 locked; custom `editorial-reviewer` editable/deletable.
Actions: Create role, toggle permissions, delete custom role.
States: Loading; Core-role lock tooltip; Duplicate name error.

3. LV-083 Super Admin — Users & Staff Management
Purpose: Manage users, assign staff roles, activate/suspend/ban, enforcing Single Super Admin.
Layout: Super Admin shell; filters (Role, Plan, Status, 2FA, Search); table (Name/Email, Role pills, Plan, Status, 2FA badge, "Edit Roles", "Activate" [confirm modal], "Suspend/Ban" — disabled on own Super Admin row).
Content: Role modal blocks assigning `super-admin` to any second user.
Actions: Filter/search, assign roles, activate/suspend/ban with confirm modal & audit reason.
States: Loading; Single-Super-Admin guard alert; Confirm modal.

4. LV-085 Super Admin — Author Payout Approvals
Purpose: Exclusive Super Admin workflow to approve, reject, or mark paid author bKash payouts.
Layout: Super Admin shell; summary strip (Pending: 3 · ৳9,840 | Approved: 2 · ৳4,120 | Paid/Mo: ৳42,500); tabs + table (Payout #, Author, Month, Requested ৳, Balance Check, Masked bKash `017•••••002`, Status, "Approve", "Mark Paid", "Reject"); Mark Paid modal requires bKash ref & atomic integer poisha settlement.
Content: Reject restores available balance cleanly and notifies author.
Actions: Approve, mark paid with bKash ref, reject with reason, view statement.
States: Processing spinner; Empty pending queue; Audit confirm modal.

5. LV-088 Super Admin — Audit Logs Diff Viewer
Purpose: Immutable security & operations audit trail with single-rendered `before -> after` diffs.
Layout: Super Admin shell; filters (Actor Email, Action: Settings/Payment/Payout/Role/Failed Login, Date, Search); table (Timestamp, Actor Email & Role, Action pill, Target, Summary, "Expand Diff"); expandable monospace 2-column `Before -> After` diff (rendered once, masking PII).
Content: "Platform Settings updated (`max_sample_percent`: 10 -> 15)", "Failed Sign-In (IP 103.x)".
Actions: Filter logs, expand diff, copy audit ID.
States: Loading; Empty filter; Error retry.
```

---

## Part 2 — Executive Analytics, Subscription Pool, Devices, Backups & SMS Gateway (`LV-087`, `LV-086`, `LV-084`, `LV-089`, `LV-092`)

```text
MASTER — LearnVow Web 07 Super Admin (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow Super Admin Governance Console (strictly ONE owner account ever). Controls platform settings, pricing, 80% share, roles/users, payout approvals, monthly subscription pool, analytics/exports, devices, backups, SMS gateway, DRM, maintenance, AI/GEO.
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards/tables, #EDF2F6 inputs, 1px #DCE4EC borders, 14px cards, pill badges/CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint), #5B6AD0 periwinkle accents. Zero cream/green/amber brand themes.
Fonts/Logo: Inter governance UI/tables; JetBrains Mono poisha/diffs/logs; fresh folded-page LearnVow logo.
Super Admin Shell (1440px): 260px left white sidebar (Logo + "Super Admin" periwinkle pill; Governance: Settings, Roles, Users, Payout Approvals, Pool, Analytics, Audit Logs, Devices, Backups, SMS Gateway, DRM, Maintenance, AI/GEO + Operations links) + top bar (search, EN|BN, bell, owner avatar).
Rules: Single Super Admin invariant (no 2nd super-admin, cannot ban self, core 7 roles locked). Integer poisha math (`৳1 = 100 poisha`). Every mutation requires confirm where destructive and writes a `before -> after` audit log.

SCREENS (5 screens, 1440px):

1. LV-087 Super Admin — Executive Analytics & Exports
Purpose: Executive health, integer Taka revenue across ALL 5 channels (incl. Print-PDF), and Excel finance exports.
Layout: Super Admin shell; Period selector (30d/90d/12m) + "Export Orders (.xlsx)" & "Export Payouts (.xlsx)" pills; 4 KPIs (Gross ৳2,84,500, Platform Keep ৳68,200, Trial→Paid 34.2%, Churn 4.1%); 2 charts (Revenue by Channel: Ebooks, Subscriptions, Gifts, BD POD, Print-PDF + DAU/Conversion trend); Top Books table.
Content: Strict integer poisha accuracy across all 5 channels.
Actions: Switch timeframe, download Orders/Payouts Excel, inspect channel.
States: Loading charts; Exporting spinner; Empty period fallback.

2. LV-086 Super Admin — Subscription Pool & Distribution
Purpose: Monthly subscription pool preview and settlement runner using dynamic author-share % and integer poisha math.
Layout: Super Admin shell; Month picker ("Nov 2026 — Ready"); 4 KPIs ("Net Sub Revenue: ৳31,000", "Author Pool 80%: ৳24,800", "Qualifying Sub Minutes: 92,400", "Authors: 18"); preview table (Author, Active-Subscriber Minutes, % Share, Calculated ৳, Preview/Settled); #0F5C73 "Run Monthly Distribution" CTA with confirm modal.
Content: Excludes non-subscribers & author self-reads; settles once per month.
Actions: Preview month, run dry-run, execute settlement.
States: Calculating spinner; Already-settled green read-only state; Zero-reads notice.

3. LV-084 Super Admin — Global Device Revocation
Purpose: Monitor active reading devices platform-wide and revoke shared/compromised sessions.
Layout: Super Admin shell; filters (Search User/Device ID, Active/Revoked, At 3/3 Limit toggle); table (User, Device "Chrome · Windows 11", Monospace ID, Platform, Last Seen, green "Active" / muted "Revoked", red "Force Revoke").
Content: Revoking invalidates tokens/signed streams immediately and writes audit log.
Actions: Search/filter, force-revoke with confirmation.
States: Loading; Empty filter; Revoked toast.

4. LV-089 Super Admin — Backups & Recovery
Purpose: Monitor daily DB & weekly R2 backups, 24h freshness health, and trigger/verify backups.
Layout: Super Admin shell; Health Banner (green "Latest DB Backup 4h ago ✓" or red ">24h Overdue!"); buttons: #0F5C73 "Run DB Backup Now" + outlined "Record Monthly Restore Test"; Archive table (Filename, Daily DB / Weekly R2, Size "48.2 MB", R2 Storage, Created At, Integrity, "Download" / "Verify").
Content: Displays last monthly restore-test date.
Actions: Trigger backup, verify checksum, log restore test, download.
States: Backup running bar; Overdue >24h red alert; Empty archive warning.

5. LV-092 Super Admin — SMS Gateway Monitor & Outbox
Purpose: Control center for the Android SMS OTP & bKash/Nagad auto-verification gateway (`com.learnvow.gateway`).
Layout: Super Admin shell; live Gateway Health Card (green Online "Heartbeat 18s ago", Battery 86%, SIM1 GP "942 SMS", SIM2 Robi "480 SMS", HMAC "Valid ✓"); tabs ("Outbox Queue" | "MFS Auto-Match Logs" | "Setup"): Outbox shows Priority (`10 OTP` > `5 Indiv` > `1 Broadcast`), Recipient, Status (`PENDING`/`SENT`/`FAILED`), Error; MFS Logs show Sender (`bKash`/`Nagad`), TrxID, ৳, Matched Order #.
Content: Redacts OTP digits (`Your code is ••••••`); never prints raw HMAC secret.
Actions: Ping gateway, retry failed SMS, inspect errors/MFS matches.
States: Offline (>3m) red alert; Low SIM balance amber badge; Empty outbox.
```

---

## Part 3 — Content Protection, Maintenance Mode & AI/GEO Policy (`LV-090`, `LV-114`, `LV-091`)

```text
MASTER — LearnVow Web 07 Super Admin (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow Super Admin Governance Console (strictly ONE owner account ever). Controls platform settings, pricing, 80% share, roles/users, payout approvals, monthly subscription pool, analytics/exports, devices, backups, SMS gateway, DRM, maintenance, AI/GEO.
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards/tables, #EDF2F6 inputs, 1px #DCE4EC borders, 14px cards, pill badges/CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint), #5B6AD0 periwinkle accents. Zero cream/green/amber brand themes.
Fonts/Logo: Inter governance UI/tables; JetBrains Mono poisha/diffs/logs; fresh folded-page LearnVow logo.
Super Admin Shell (1440px): 260px left white sidebar (Logo + "Super Admin" periwinkle pill; Governance: Settings, Roles, Users, Payout Approvals, Pool, Analytics, Audit Logs, Devices, Backups, SMS Gateway, DRM, Maintenance, AI/GEO + Operations links) + top bar (search, EN|BN, bell, owner avatar).
Rules: Single Super Admin invariant (no 2nd super-admin, cannot ban self, core 7 roles locked). Integer poisha math (`৳1 = 100 poisha`). Every mutation requires confirm where destructive and writes a `before -> after` audit log.

SCREENS (3 screens, 1440px):

1. LV-090 Super Admin — Content Protection & DRM
Purpose: Configure live social-DRM parameters enforced across reader, PDF streaming, and API.
Layout: Super Admin shell; max-w-880px white cards: (1) Access Limits (Max Active Devices `3`, Signed URL TTL `15` min, Chapter Stream rate limit); (2) Social-DRM Watermark toggle + locked badge "Free/Public-Domain Always DRM-Free"; (3) Protection Health strip (R2 private bucket & CSP check); #0F5C73 "Save Protection Settings".
Content: Live-wiring note confirming immediate enforcement in DeviceService & signed URLs.
Actions: Update limits, toggle watermark, save (audit-logged).
States: Saving spinner; Out-of-bounds validation (TTL 5–60m, devices 1–10); Saved toast.

2. LV-114 Super Admin — Maintenance Mode
Purpose: Toggle maintenance mode safely during deploys with bilingual downtime message & secret bypass URL.
Layout: Super Admin shell; centered 760px white card: Status banner (green "Site LIVE ✓" vs red "MAINTENANCE ACTIVE"), Bilingual Downtime Message EN & BN, masked Bypass Secret + "Copy Bypass URL" button, Retry-After (`60`s), red outlined "Enable Maintenance Mode" / #0F5C73 "Bring Site Online" CTA.
Content: Confirm modal prevents accidental owner lockout.
Actions: Edit message, copy bypass URL, toggle maintenance with confirm modal.
States: Live state; Active maintenance red banner; Switching spinner.

3. LV-091 Super Admin — AI, Crawler & GEO Policy
Purpose: Control AI answer-crawler visibility vs training-crawler blocking (`robots.txt` & `/llms.txt`) and author AI opt-out.
Layout: Super Admin shell; 12-col split: left 7-col Toggles ("Enable `/llms.txt`", "Allow Author AI Opt-Out", Allowed Answer Crawlers: `OAI-SearchBot`, `PerplexityBot`, `ClaudeBot`, `Google-Extended` green pills; Blocked Training Crawlers: `GPTBot`, `CCBot`, `Bytespider` red pills; Private routes blocked); right 5-col live monospace `robots.txt` / `/llms.txt` preview + "Verify Live robots.txt" button; #0F5C73 "Save GEO Policy".
Content: Note: "First-chapter samples stay indexable; full paid text stays behind login."
Actions: Toggle policies, verify live robots.txt, save (audit-logged).
States: Verifying spinner; Warning if answer crawler blocked; Saved toast.
```

---

## Reusable Localization & Mobile Prompts (Apply to Any Selected Super Admin Screens)

### 1. Bengali Desktop (`1440px`)
```text
Follow DESIGN.md ("Quiet Daylight"). Convert the selected 1440px desktop Super Admin screen(s) to Bengali (/bn) using Noto Sans Bengali for governance UI/tables (1.60 line-height), preserving monospace for JSON audit diffs, TrxIDs, and `robots.txt`. Use formal Bengali "আপনি", Bengali numerals (৳৯৯, ৮০%, ৳৫০০, ৯৯০০ পয়সা), consistent "পয়সা" spelling, and keep the distinct "Super Admin" badge and Single Super Admin guardrails intact.
```

### 2. English Mobile (`360px`)
```text
Follow DESIGN.md ("Quiet Daylight"). Adapt the selected Super Admin screen(s) to 360px mobile web in English (16px margins, >= 44px touch targets, zero horizontal overflow). Collapse the 260px sidebar into a slide-over Governance drawer, stack Platform Settings and Payout Approval cards cleanly with full-width confirm actions, and render Audit Log `before -> after` diffs inside horizontally scrollable monospace code blocks.
```

### 3. Bengali Mobile (`360px`)
```text
Follow DESIGN.md ("Quiet Daylight"). Adapt the selected Super Admin screen(s) to 360px mobile web in Bengali (/bn) using Noto Sans Bengali (1.62 line-height), formal "আপনি", and Bengali numerals (৳৯৯, ৮০%, ৳৫০০). Enforce 16px margins, >= 44px tap targets, zero horizontal overflow, zero Bengali matra clipping, and scrollable monospace blocks for audit diffs and SMS gateway logs.
```
