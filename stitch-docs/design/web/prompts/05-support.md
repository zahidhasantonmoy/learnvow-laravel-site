# LearnVow Web — Role 05: Support / Moderator (`prompts/05-support.md`)

- **Stitch Project:** `LearnVow Web 05 Support`
- **Design System:** Direction 2 — **Quiet Daylight** (`/stitch-docs/design/web/DESIGN.md`)
- **Coverage:** `8` screens across `2` Parts (all Support/Moderator queues plus shared `/admin/sms-broadcast` and `/admin/login` + optional 2FA `/admin/profile` where Support is the lowest staff role).

---

## Stitch Rapid Prompt (Clickable 5-Screen Core Flow — Same as Part 1)

```text
Create a clickable 5-screen desktop web prototype (1440px, English) for "LearnVow Web 05 Support" in Quiet Daylight style: ice-mist #F6F8FA canvas, #FFFFFF cards, 1px #DCE4EC borders, 14px radius, #111827 ink, #0F5C73 ocean slate-teal primary, #5B6AD0 periwinkle accents, Inter UI, fresh folded-page LearnVow logo. Left 260px sidebar scoped strictly to Support ("Support" badge): Tickets, Escalations, Reports, Reviews, FAQs, Broadcast, Profile/2FA. Support CANNOT see Books, Payments, Orders, Settings, Users, or Direct Hide Book buttons.

Clickable flow:
1. LV-072 Support — Ticket Queue: status tabs (Open/In Progress/Replied/Escalated/Closed), priority/unread rows. Ticket -> LV-073.
2. LV-073 Support — Ticket Thread: conversation, reply composer, status dropdown, Escalate to Admin modal. Escalations -> LV-074.
3. LV-074 Support — Escalations Queue: tickets escalated for Admin resolution.
4. LV-075 Support — 48h SLA Content Reports Queue: copyright/abuse queue with 48h countdown & triage/escalate ONLY (NO Direct Hide Book button).
5. LV-076 Support — Review Moderation: flagged/spoiler reviews with Approve / Hide Review actions.
```

---

## Part 1 — Core Support & Moderation Queues (`LV-072`, `LV-073`, `LV-074`, `LV-075`, `LV-076`)

```text
MASTER — LearnVow Web 05 Support (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow Support & Moderation Workspace (role = Support). Handles reader tickets, escalates billing/legal cases to Admin, triages 48h copyright/abuse reports, moderates reviews, manages FAQs, sends authorized SMS/Email notifications.
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards/tables, #EDF2F6 inputs, 1px #DCE4EC borders, 14px radius, pill badges/CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint), #5B6AD0 periwinkle accents. Zero cream/green/amber brand themes.
Fonts/Logo: Inter tables/chat; Source Serif 4 quotes; JetBrains Mono ticket/report IDs; fresh folded-page LearnVow logo.
Support Shell (1440px): 260px left white sidebar (Logo + "Support" pill; Tickets [badge "6"], Escalations ["2"], Content Reports ["3"], Reviews, FAQs, SMS/Email Broadcast, Profile & 2FA) + top bar (search, EN|BN, bell, avatar).
Rules: Support CANNOT access Books, Authors, Payments, Orders, Payouts, Settings, Users, Roles, Audit Logs, Backups, or SMS Gateway (403 blocked). On Reports, Support triages/escalates ONLY — NO "Direct Hide / Unhide Book" button (Admin/Super Admin only).

SCREENS (5 screens, 1440px):

1. LV-072 Support — Ticket Queue
Purpose: Fast triage of incoming reader and author support tickets by status and age.
Layout: Support shell; 4 KPI pills (Open 6 | In Progress 3 | Escalated 2 | Avg Response "28m"); status tabs + search + "+ Internal Ticket"; white table (`#SUP-204`, Reader & Masked Phone, Topic pill, Subject, Status badge, Unread dot, Updated, "Open Thread").
Content: `#SUP-204` "bKash TrxID not showing verified" (Open, 14m ago), `#SUP-202` "Offline download issue" (In Progress).
Actions: Filter status/topic, search, open thread (LV-073), assign self.
States: Loading; Empty "Inbox zero ✓"; Error retry.

2. LV-073 Support — Ticket Thread (Reply & Escalate)
Purpose: View reader conversation, reply with FAQ snippets, change status, or escalate to Admin.
Layout: Support shell; breadcrumb (Tickets / #SUP-204); 12-col split: left 8-col chat (Reader left #F6F8FA, Support right #E6F3F7 with staff name/time), Reply composer + FAQ snippet insert + Status dropdown + #0F5C73 "Send Reply"; right 4-col Context card (Reader, Plan/Status, Linked Order #) + amber outlined "Escalate to Admin" button + Reason modal.
Content: Thread resolving manual TrxID inquiry; zero passwords or raw secrets shown.
Actions: Send reply, insert FAQ snippet, change status, escalate with reason.
States: Sending spinner; Escalated banner; Closed read-only notice.

3. LV-074 Support — Escalations Queue
Purpose: Track tickets escalated to Admin/Super Admin until resolved.
Layout: Support shell; summary bar ("2 Active Escalations · 14 Resolved"); filter pills (Awaiting Admin | In Review | Resolved); table (Ticket #, Reader, Escalated By, Reason: "7d refund override" / "Duplicate TrxID", Age, Status, "View Thread").
Content: Transparent handoff status so Support keeps readers updated.
Actions: Filter escalations, inspect thread, add handoff note.
States: Loading; Empty "No pending escalations ✓"; Error retry.

4. LV-075 Support — 48h SLA Content Reports Queue
Purpose: Triage copyright claims, typos, and abuse flags within LearnVow's 48h takedown SLA.
Layout: Support shell; SLA alert ("1 Report due <12h — 48h SLA"); tabs (Open 3 | Escalated 1 | Resolved 19 | Dismissed 4); table (`#RPT-409`, Target: Book/Review/Club, Title, Reason: Copyright/Abuse/Typo, SLA Countdown "11h left", Status, "Inspect", "Escalate to Admin", "Resolve/Dismiss"). Explicitly NO "Direct Hide Book" button for Support (note: "Book takedown requires Admin escalation").
Content: `#RPT-409` Copyright claim (11h left -> Escalate) + `#RPT-412` Typo Ch. 4.
Actions: Inspect evidence, add note, escalate copyright claim, resolve/dismiss.
States: Loading; Empty "0 open reports ✓"; Overdue >48h red badge.

5. LV-076 Support — Review Moderation
Purpose: Moderate flagged or spoiler-marked reader reviews.
Layout: Support shell; tabs (Flagged 3 | Visible | Hidden 7) + Book filter; white 14px moderation cards (Book, Stars, Reviewer + "Verified Buyer", Flag Reason: Spoiler/Spam/Abuse, excerpt, #0F5C73 "Keep Visible", outlined "Mark Spoiler", red "Hide Review" with audit reason).
Content: Flagged ending-spoiler review on *Shadow and Light*.
Actions: Approve, add spoiler shield, hide abusive review (audit-logged).
States: Loading; Empty "No flagged reviews ✓"; Confirm toast.
```

---

## Part 2 — FAQs Manager, SMS/Email Broadcast & Staff Auth/2FA (`LV-110`, `LV-111`, `LV-112`)

```text
MASTER — LearnVow Web 05 Support (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow Support & Moderation Workspace (role = Support). Handles reader tickets, escalates billing/legal cases to Admin, triages 48h copyright/abuse reports, moderates reviews, manages FAQs, sends authorized SMS/Email notifications.
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards/tables, #EDF2F6 inputs, 1px #DCE4EC borders, 14px radius, pill badges/CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint), #5B6AD0 periwinkle accents. Zero cream/green/amber brand themes.
Fonts/Logo: Inter tables/chat; Source Serif 4 quotes; JetBrains Mono ticket/report IDs; fresh folded-page LearnVow logo.
Support Shell (1440px): 260px left white sidebar (Logo + "Support" pill; Tickets [badge "6"], Escalations ["2"], Content Reports ["3"], Reviews, FAQs, SMS/Email Broadcast, Profile & 2FA) + top bar (search, EN|BN, bell, avatar).
Rules: Support CANNOT access Books, Authors, Payments, Orders, Payouts, Settings, Users, Roles, Audit Logs, Backups, or SMS Gateway (403 blocked). On Reports, Support triages/escalates ONLY — NO "Direct Hide / Unhide Book" button (Admin/Super Admin only).

SCREENS (3 screens, 1440px):

1. LV-110 Support — FAQs Manager
Purpose: Maintain bilingual English & Bengali Help Center articles synced directly to `/en/help` & `/bn/help`.
Layout: Support shell; header + #0F5C73 "+ Add FAQ"; category pills (Payments, Premium, Reader, Print, Authors, Account); table (Order, Category, Question EN, Question BN, Published toggle, Edit/Delete); Create/Edit drawer with bilingual EN/BN editors + live "/help" link.
Content: 5 FAQs including "How do I fix a wrong bKash TrxID?".
Actions: Create/edit/reorder/publish FAQ, preview live page.
States: Loading; Empty category; Bilingual validation error.

2. LV-111 Support — SMS & Email Broadcast Campaigns
Purpose: Send individual reader alerts or targeted bulk SMS/Email campaigns with OTP-priority, Spin-Tax, and BD quiet-hours guards.
Layout: Support shell; tabs ("Individual" | "Bulk Campaign" | "History"); 12-col composer: left 7-col Channel (SMS/Email/Both), Segment dropdown (All Active, Premium, Expiring Soon, Authors — excludes banned), `{name}` & `{Hello|Hi}` Spin-Tax editor, BD Quiet-Hours pill ("10 PM–8 AM paused; OTPs always first"), #0F5C73 "Queue Campaign"; right 5-col Live Preview + Recipient Estimate + Pause/Cancel controls.
Content: Individual follow-up + Boimela campaign Spin-Tax preview.
Actions: Send individual alert, queue bulk broadcast, pause/cancel campaign, view delivery counts.
States: Queuing spinner; Quiet-hours scheduled banner; Empty history; Bulk confirm modal.

3. LV-112 Staff — Admin Login & Optional 2FA Profile
Purpose: Shared staff login (`/admin/login`) and optional TOTP 2FA self-setup (`/admin/profile`) for Support, Admin, and Super Admin (never forced on first login).
Layout: Two clean views: (A) Centered 460px white Staff Login card (Logo + "Team Console", Email, Password, #0F5C73 "Sign In" + inline 6-digit TOTP step ONLY when enrolled); (B) Inside workspace `/admin/profile` card (Name, Role Badge, Change Password, "Optional 2FA" toggle, QR setup, masked recovery codes).
Content: Note: "Failed sign-in attempts are written to audit logs."
Actions: Sign in, verify optional TOTP, toggle 2FA, regenerate recovery codes.
States: Wrong credentials error; Invalid TOTP error; 2FA active green pill.
```

---

## Reusable Localization & Mobile Prompts (Apply to Any Selected Support Screens)

### 1. Bengali Desktop (`1440px`)
```text
Follow DESIGN.md ("Quiet Daylight"). Convert the selected 1440px desktop Support screen(s) to Bengali (/bn) using Noto Sans Bengali for operational UI (1.60 line-height) and Noto Serif Bengali for quoted content, with an active EN | বাংলা toggle in the top bar. Use formal Bengali "আপনি", Bengali numerals (৪৮ ঘণ্টা, ৬টি খোলা টিকিট), keep Support's strict permission boundaries intact (no Direct Hide Book button on Reports), and localize FAQs & Broadcast composers cleanly.and change the tittle  add "BN" tag in the title
```

### 2. English Mobile (`360px`)
```text
Follow DESIGN.md ("Quiet Daylight"). Adapt the selected Support screen(s) to 360px mobile web in English (16px margins, >= 44px tap targets, zero horizontal overflow). Collapse the 260px sidebar into a slide-over drawer with "Support" badge, stack Ticket/Report/Review queues into scannable cards with SLA countdown pills, and pin the Ticket Thread reply input cleanly at bottom.and change the tittle   add mobile and  "EN" tag in the title
```

### 3. Bengali Mobile (`360px`)
```text
Follow DESIGN.md ("Quiet Daylight"). Adapt the selected Support screen(s) to 360px mobile web in Bengali (/bn) using Noto Sans Bengali (1.62 line-height), formal "আপনি", and Bengali numerals (৪৮ ঘণ্টা, ৬টি টিকিট). Enforce 16px side margins, >= 44px tap targets, zero horizontal overflow, zero Bengali matra clipping, and stacked mobile cards for all moderation queues. and change the tittle  add mobile and "BN" tag in the title
```
