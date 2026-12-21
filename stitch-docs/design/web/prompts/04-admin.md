# LearnVow Web — Role 04: Admin (`prompts/04-admin.md`)

- **Stitch Project:** `LearnVow Web 04 Admin`
- **Design System:** Direction 2 — **Quiet Daylight** (`/stitch-docs/design/web/DESIGN.md`)
- **Coverage:** `15` screens across `3` Parts (Admin operational queues, finance ledgers, merchandising & CMS — strictly enforcing Admin permission boundaries vs Super Admin).

---

## Stitch Rapid Prompt (Clickable 5-Screen Core Flow — Same as Part 1)

```text
Create a clickable 5-screen desktop web prototype (1440px, English) for "LearnVow Web 04 Admin" in Quiet Daylight style: ice-mist #F6F8FA canvas, #FFFFFF cards, 1px #DCE4EC borders, 14px radius, #111827 ink, #0F5C73 ocean slate-teal primary, #5B6AD0 periwinkle accents, Inter UI, JetBrains Mono TrxIDs, fresh folded-page LearnVow logo. Left 260px sidebar with "Admin" badge & EN|BN toggle. Admin CANNOT see Settings, Roles, Users, Audit Logs, or Payout Approve buttons.

Clickable flow:
1. LV-063 Admin — Operations Dashboard: live KPIs (Pending Payments badge, Books in Review, Author Apps, Print Queue). Payments -> LV-064; Books -> LV-065; Authors -> LV-066; Orders -> LV-067.
2. LV-064 Admin — Manual Payment TrxID Queue: pending bKash/Nagad rows, duplicate/mismatch flags, Approve & Reject modals.
3. LV-065 Admin — Book Review & Catalog Queue: in-review queue + Book Preview modal + Approve/Reject/Hide actions.
4. LV-066 Admin — Author Applications & Detail: pending authors + detail view with masked payout info & history.
5. LV-067 Admin — Orders & 7-Day Refunds: orders table with 7-day refund window guard for Admin.
```

---

## Part 1 — Core Operations: Dashboard, Payments, Books, Authors & Orders (`LV-063`, `LV-064`, `LV-065`, `LV-066`, `LV-067`)

```text
MASTER — LearnVow Web 04 Admin (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow Admin Operations Workspace (role = Admin). Admin verifies manual bKash/Nagad TrxID payments, approves books/authors, manages orders/refunds (7d window), subscriptions, print queue, coupons, categories, banners, CMS pages, promotions.
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards/tables, #EDF2F6 inputs, 1px #DCE4EC borders, 14px cards, pill badges/CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint), #5B6AD0 periwinkle accents. Zero cream/green/amber brand themes.
Fonts/Logo: Inter tables/UI; Source Serif 4 book titles; JetBrains Mono TrxIDs; fresh folded-page LearnVow logo.
Admin Shell (1440px): 260px left white sidebar (Logo + "Admin" pill; Operations: Dashboard, Payments [badge "4"], Orders, Transactions, Subscriptions, Print Orders; Catalog: Books, Authors, Promotions, Coupons, Categories, Banners, Pages, Readers; Payouts [Read-Only]; Support links) + top bar (search, EN|BN, bell, avatar).
Rules: Admin CANNOT see/use Settings, Pricing, 80% Share, Roles, Users, Audit Logs, Backups, SMS Gateway, or Payout Approve/Mark-Paid (403 blocked). All actions audit-logged. Always say "Account Balance" (never "wallet").

SCREENS (5 screens, 1440px):

1. LV-063 Admin — Operations Dashboard
Purpose: Real-time operational pulse showing queues needing Admin action.
Layout: Admin shell; 4 clickable KPI cards ("Pending TrxID: 4" amber dot, "Books In Review: 3", "Pending Authors: 2", "Unassigned Print: 5"); 2-col row: left 7-col Priority Action Queue (latest pending payments & books with "Review" pills); right 5-col Today Snapshot (Verified Orders, Active Trials, Open Escalations, 48h Report SLA).
Content: Sidebar badge clears cleanly to null when 0 pending payments.
Actions: Jump to queues, open review, switch EN/BN.
States: Loading cards; All-clear green empty queue; Error retry.

2. LV-064 Admin — Manual Payment TrxID Queue
Purpose: Verify manual bKash/Nagad Send Money proofs with duplicate-TrxID & amount-mismatch protection.
Layout: Admin shell; tabs (Submitted 4 | Flagged 1 | Verified | Rejected) + search; white table (Order #, Reader, bKash/Nagad, Monospace TrxID, Expected vs Submitted ৳, SMS Match pill, Risk Flag: red "Duplicate!" / amber "Mismatch", #0F5C73 "Verify & Unlock" + red "Reject"); Reject Reason modal.
Content: `#LV-1088` · bKash · `9H7K2M4P8Q` · ৳130 · "SMS Auto-Matched ✓" vs flagged duplicate `8A1B2C3D4E`.
Actions: Filter, inspect proof, approve (unlocks entitlement + audit), reject with reason.
States: Processing spinner; Empty "All payments verified ✓"; Audit confirm modal.

3. LV-065 Admin — Book Review & Catalog Queue
Purpose: Inspect author-submitted manuscripts, preview metadata/sample, approve, reject with feedback, or hide/unhide live books.
Layout: Admin shell; tabs (In Review 3 | Published 184 | Draft | Rejected | Taken Down) + filters; table (Cover, Title EN/BN, Author, Price ৳/Free, Files Count, Premium, Status, "Preview", "Approve", "Reject", "Hide/Unhide"); Book Preview modal (cover, synopsis, sample, file summary — no raw R2 path, Reject Reason box).
Content: "Practical AI Study Habits" · Farhana Rahman · ৳160 · EPUB + Cover · In Review.
Actions: Preview, approve/publish, reject with reason, hide/unhide.
States: Loading; Empty review queue; Confirmation dialog.

4. LV-066 Admin — Author Applications & Detail
Purpose: Review pending author applications with masked payout/KYC info and approval history.
Layout: Admin shell; tabs (Pending 2 | Approved 18 | Suspended 1) + table (Pen Name, Type, Email, Books Count, Status, "View Details", "Approve", "Reject"); Author Detail View showing masked bKash (`017•••••002`), KYC verified badge, approval history timeline, and published books.
Content: Applicant "Mehedi Hasan" (Pending) with Approve / Reject modal.
Actions: View detail, approve (grants author add-on role on same account), reject.
States: Loading; Empty pending queue; Approved toast.

5. LV-067 Admin — Orders & 7-Day Refunds
Purpose: Manage orders and issue audited refunds within Admin's 7-day window.
Layout: Admin shell; filters (Type: Ebook/Sub/Top-Up/Gift/Print/Print-PDF, Status, Date, Search); table (Order #, Buyer, Type, Total ৳, Payment Status, Age "3d ago", "View", outlined red "Refund" — disabled with tooltip "7-day window expired — Super Admin override required" on older orders); Refund modal noting entitlement reversal & Account Balance ledger entry.
Content: `#LV-1082` (3d old, Refundable) vs `#LV-0940` (14d old, locked for Admin).
Actions: Filter, inspect order, refund within 7 days.
States: Loading; Empty search; Refunding spinner; Locked-window tooltip.
```

---

## Part 2 — Transactions, Subscriptions, Readers, Print Queue & Read-Only Payouts (`LV-104`, `LV-068`, `LV-105`, `LV-069`, `LV-071`)

```text
MASTER — LearnVow Web 04 Admin (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow Admin Operations Workspace (role = Admin). Admin verifies manual bKash/Nagad TrxID payments, approves books/authors, manages orders/refunds (7d window), subscriptions, print queue, coupons, categories, banners, CMS pages, promotions.
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards/tables, #EDF2F6 inputs, 1px #DCE4EC borders, 14px cards, pill badges/CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint), #5B6AD0 periwinkle accents. Zero cream/green/amber brand themes.
Fonts/Logo: Inter tables/UI; Source Serif 4 book titles; JetBrains Mono TrxIDs; fresh folded-page LearnVow logo.
Admin Shell (1440px): 260px left white sidebar (Logo + "Admin" pill; Operations: Dashboard, Payments [badge "4"], Orders, Transactions, Subscriptions, Print Orders; Catalog: Books, Authors, Promotions, Coupons, Categories, Banners, Pages, Readers; Payouts [Read-Only]; Support links) + top bar (search, EN|BN, bell, avatar).
Rules: Admin CANNOT see/use Settings, Pricing, 80% Share, Roles, Users, Audit Logs, Backups, SMS Gateway, or Payout Approve/Mark-Paid (403 blocked). All actions audit-logged. Always say "Account Balance" (never "wallet").

SCREENS (5 screens, 1440px):

1. LV-104 Admin — Account Balance Transactions Ledger
Purpose: Read-only audit ledger of user Account Balance credits, debits, top-ups, and refund reversals.
Layout: Admin shell; 3 summary pills (Credits Today, Debits Today, Net Flow); filters (Type: Top-Up/Purchase/Refund/Referral, User, Date); table (Tx #, Timestamp, User, Type pill, Order Ref, `+৳500` green / `-৳150` slate, Balance After).
Content: Strictly labeled "Account Balance Transactions" (never "Wallet").
Actions: Search user/ref, filter type/date, open linked order.
States: Loading; Empty filter; Error retry.

2. LV-068 Admin — Subscriptions Management
Purpose: Monitor LearnVow Premium trials, active plans, 3-day grace accounts, and expirations.
Layout: Admin shell; 4 mini pills (Active 312 | Trials 48 | Grace 9 | Expired 64); status tabs + search; table (User, "LearnVow Premium ৳99/mo", Status pill, Auto-Renew pill, Starts/Ends dates, "View Events").
Content: Drawer showing trial start, 3d/1d reminders, auto-renew attempts.
Actions: Filter status, inspect events timeline, search subscriber.
States: Loading; Empty tab; Error retry.

3. LV-105 Admin — Readers Directory (Read-Only)
Purpose: Operational lookup of Reader accounts, Plan, Status, owned books, and order counts.
Layout: Admin shell; calm banner ("Read-Only Directory — Role changes & bans are Super Admin only"); filters (Plan, Status, Verified); table (Name, Email, Masked Phone, Plan pill, Status pill, Owned Books, Orders, Joined, "View Summary").
Content: Clean visual separation of Role, Plan, and Status.
Actions: Search readers, filter, view read-only summary drawer.
States: Loading; Empty search; Error retry.

4. LV-069 Admin — Print Orders Queue & Assignment
Purpose: Assign verified BD POD print orders to external Print Partners and track fulfillment.
Layout: Admin shell; tabs (Unassigned 5 | Printing 8 | Ready/Shipped 6 | Delivered 42 | Reprint 1); table (Order #, Book, Qty, District, COD/Paid, Assigned Partner, Pipeline Status, Courier/Tracking, "Assign Partner", "Details"); Assign Partner modal.
Content: `#POD-312` · *Digital Marketing Playbook* ×1 · Dhaka -> Assign "Dhaka Press Partner".
Actions: Assign/reassign partner, approve damaged-copy reprint, track courier.
States: Loading; Empty unassigned queue; Assignment saved toast.

5. LV-071 Admin — Author Payouts (Read-Only)
Purpose: Monitor monthly author payout requests WITHOUT any approval or mark-paid power.
Layout: Admin shell; #E6F3F7 info banner ("Read-Only for Admin — Only Super Admin approves or marks payouts paid"); status tabs (Requested 3 | Approved 2 | Paid 14 | Rejected 1); table (Payout #, Author, Month, Amount ৳, Masked bKash `017•••••002`, Status, Requested/Processed At). ZERO Approve/Reject/Mark-Paid buttons.
Content: Safe visibility for answering author support questions.
Actions: Search author, filter status, view read-only statement.
States: Loading; Empty state; Read-only guard enforced.
```

---

## Part 3 — Merchandising, Coupons, Categories, Banners, CMS & Promotions (`LV-070`, `LV-106`, `LV-107`, `LV-108`, `LV-109`)

```text
MASTER — LearnVow Web 04 Admin (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow Admin Operations Workspace (role = Admin). Admin verifies manual bKash/Nagad TrxID payments, approves books/authors, manages orders/refunds (7d window), subscriptions, print queue, coupons, categories, banners, CMS pages, promotions.
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards/tables, #EDF2F6 inputs, 1px #DCE4EC borders, 14px cards, pill badges/CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint), #5B6AD0 periwinkle accents. Zero cream/green/amber brand themes.
Fonts/Logo: Inter tables/UI; Source Serif 4 book titles; JetBrains Mono TrxIDs; fresh folded-page LearnVow logo.
Admin Shell (1440px): 260px left white sidebar (Logo + "Admin" pill; Operations: Dashboard, Payments [badge "4"], Orders, Transactions, Subscriptions, Print Orders; Catalog: Books, Authors, Promotions, Coupons, Categories, Banners, Pages, Readers; Payouts [Read-Only]; Support links) + top bar (search, EN|BN, bell, avatar).
Rules: Admin CANNOT see/use Settings, Pricing, 80% Share, Roles, Users, Audit Logs, Backups, SMS Gateway, or Payout Approve/Mark-Paid (403 blocked). All actions audit-logged. Always say "Account Balance" (never "wallet").

SCREENS (5 screens, 1440px):

1. LV-070 Admin — Coupons Management
Purpose: Create and manage discount coupons (% or fixed integer poisha/Taka, per-book or site-wide).
Layout: Admin shell; header + #0F5C73 "+ Create Coupon"; table (Monospace Code `EID25`, Type %/৳, Value, Scope: All/Book, Min Order ৳, Used/Cap "14/200", Valid Until, Active toggle, Edit/Delete); Create/Edit drawer clearly showing Taka & poisha ("100 poisha = ৳1") with native date pickers.
Content: `EID25` (25%), `FIRSTBUY` (15%), `BOIMELA30` (৳30 off).
Actions: Create/edit/deactivate coupon, scope to book, view usage.
States: Loading; Empty; Duplicate-code/date validation error.

2. LV-106 Admin — Categories Management
Purpose: Maintain bilingual catalog categories with SEO slugs, descriptions, and sort order.
Layout: Admin shell; header + "+ Add Category"; table (Order, Name EN, Name BN, Slug, Books Count, Active toggle, Edit/Delete); drawer with Name EN/BN, Slug, 2-line SEO Intro EN/BN, Sort Order.
Content: 6 core categories (Fiction, History, Career, Science, Academic, Free Classics).
Actions: Create/edit/reorder categories, toggle active.
States: Loading; Delete blocked when category has published books; Saved toast.

3. LV-107 Admin — Homepage Banners Management
Purpose: Manage promotional homepage banners with WebP uploads, links, and schedules.
Layout: Admin shell; header + "+ New Banner"; visual list with 16:5 thumbnail, Title EN/BN, CTA URL, Schedule Window, Active toggle, Order, Edit/Delete; form with upload dropzone, bilingual copy, CTA, start/end dates.
Content: "Boimela 2026 Picks — Up to 30% Off Bengali Ebooks".
Actions: Upload banner, preview crop, schedule, reorder, toggle active.
States: Uploading spinner; Empty fallback; Invalid image MIME error.

4. LV-108 Admin — CMS Pages Management
Purpose: Manage bilingual Legal, Policy, Publishing Guide, and Blog CMS pages wired to public routes.
Layout: Admin shell; header + "+ New Page"; tabs (All | Legal & Policy | Blog); table (Title EN/BN, Slug, Type, Status, Updated, Edit/Preview); Editor with EN/BN tabs, Title, Slug, Meta Description, Markdown/Rich Text, Publish toggle.
Content: Refund Policy, Terms, Privacy, 80% Royalty Policy, Publishing Guide, Blog posts.
Actions: Create/edit/publish page, preview public EN/BN URL.
States: Saving spinner; Unsaved guard; Duplicate slug error.

5. LV-109 Admin — Author Promotions Moderation
Purpose: Monitor author Free Days & Discount campaigns and stop abusive promos.
Layout: Admin shell; tabs (Active 4 | Scheduled 2 | Ended 15 | Cancelled 1); table (Book, Author, Type, Base -> Promo Price `৳200 -> ৳150`, Window, Status, red "End Early" button with audit reason modal).
Content: Active -25% promo on *Digital Marketing Playbook* by Tanvir Ahmed.
Actions: Filter promos, inspect pricing, end abusive promo (audit-logged).
States: Loading; Empty active promos; Confirm cancel modal.
```

---

## Reusable Localization & Mobile Prompts (Apply to Any Selected Admin Screens)

### 1. Bengali Desktop (`1440px`)
```text
Follow DESIGN.md ("Quiet Daylight"). Convert the selected 1440px desktop Admin screen(s) to Bengali (/bn) using Noto Sans Bengali for operational tables/UI (1.60 line-height) and Noto Serif Bengali for book titles, adding a visible EN | বাংলা switcher in the Admin top bar. Use formal Bengali "আপনি", Bengali numerals (৳১৩০, ৳৫০০, ৭ দিন), label ledger screens "অ্যাকাউন্ট ব্যালেন্স" (never "wallet"), and preserve strict Admin read-only/permission boundaries. and change the tittle  add "BN" tag in the title
```

### 2. English Mobile (`360px`)
```text
Follow DESIGN.md ("Quiet Daylight"). Adapt the selected Admin screen(s) to 360px mobile web in English (16px margins, >= 44px touch targets, zero horizontal overflow). Collapse the 260px sidebar into a slide-over drawer with the "Admin" badge, convert dense tables (Payments, Books, Orders, Print Queue) into scannable stacked action cards with sticky filter chips and clear Approve/Reject buttons, keeping TrxIDs in monospace.and change the tittle  add "mobile" tag in the title  and add "EN" tag in the title
```

### 3. Bengali Mobile (`360px`)
```text
Follow DESIGN.md ("Quiet Daylight"). Adapt the selected Admin screen(s) to 360px mobile web in Bengali (/bn) using Noto Sans Bengali (1.62 line-height), formal "আপনি", and Bengali numerals (৳১৩০, ৳৩২০, ৭ দিন). Enforce 16px margins, >= 44px tap targets, zero horizontal overflow, zero matra clipping, stacked operational cards for tables, and "অ্যাকাউন্ট ব্যালেন্স" terminology.and change the tittle  add "mobile" tag in the title  and add "BN" tag in the title
```
