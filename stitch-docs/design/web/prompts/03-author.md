# LearnVow Web — Role 03: Author (`prompts/03-author.md`)

- **Stitch Project:** `LearnVow Web 03 Author`
- **Design System:** Direction 2 — **Quiet Daylight** (`/stitch-docs/design/web/DESIGN.md`)
- **Coverage:** `13` screens across `3` Parts (all approved Author Studio screens under `/author/*`; `/become-author` `LV-051` lives in `02-reader.md` since Readers apply before becoming Authors).

---

## Stitch Rapid Prompt (Clickable 5-Screen Core Flow — Same as Part 1)

```text
Create a clickable 5-screen desktop web prototype (1440px, English) for "LearnVow Web 03 Author" in Quiet Daylight style: ice-mist #F6F8FA canvas, #FFFFFF cards, 1px #DCE4EC borders, 14px radius, #111827 ink, #0F5C73 ocean slate-teal primary, #5B6AD0 periwinkle accents, Source Serif 4 titles, Inter UI, fresh folded-page LearnVow logo. Left 260px sidebar with "Back to Reader" switch (same account).

Clickable flow:
1. LV-052 Author Studio Dashboard: 4 KPI cards (Net Sales, Pool Estimate, Available Balance, Published Books), recent sales table, "+ New Book" CTA. My Books -> LV-053; New Book -> LV-054; Earnings -> LV-058; Payouts -> LV-059.
2. LV-053 Author — My Books List: status tabs (Published/In Review/Draft/Rejected), book rows with Edit/Preview actions. Edit -> LV-054.
3. LV-054 Author — Create/Edit Book & Direct R2 Upload: Details, Pricing/Print, Direct R2 Cover/EPUB/PDF Upload, Submit for Review.
4. LV-058 Author — Per-Book Sales Earnings Ledger: transparent 80% net split table (Gross - Fee -> 80% Author Share).
5. LV-059 Author — Payouts & Monthly Statements: ৳500 threshold bar, masked bKash (017•••••002), Request Payout CTA, statements.
```

---

## Part 1 — Core Author Studio: Dashboard, Books, Upload, Earnings & Payouts (`LV-052`, `LV-053`, `LV-054`, `LV-058`, `LV-059`)

```text
MASTER — LearnVow Web 03 Author (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow Author Studio (add-on role on same Reader account). Authors earn 80% net per-book sales + share of 80% monthly subscription pool (>=10m or >=10% read) + print share; monthly bKash payouts, min ৳500, Super Admin approved.
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards, #EDF2F6 inputs, 1px #DCE4EC borders, 14px cards, pill CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint), #5B6AD0 periwinkle accents. Zero cream/green/amber.
Fonts/Logo: Source Serif 4 titles; Inter UI; JetBrains Mono IDs/amounts; fresh folded-page LearnVow logo.
Author Shell (1440px): 260px left white sidebar (Logo + "Author Studio" pill; Dashboard, My Books, Audio, Analytics, Reviews, Earnings, Reading Pool, Payouts, Promotions, Print Copies, Settings, Tax/KYC; "← Switch to Reader") + top bar (EN|BN, bell, avatar).
Rules: Zero balances show "৳0.00" (never "Free"). Paid books require price > 0. Mask bKash/NID (`017•••••002`). Cannot approve own books or self-buy.

SCREENS (5 screens, 1440px):

1. LV-052 Author Studio Dashboard
Purpose: Overview of book sales, 80% net earnings, payout balance, and pending actions.
Layout: Author shell; header ("Welcome, Tanvir Ahmed" + "+ New Book" #0F5C73 pill); 4 KPI cards ("Net Earnings: ৳48,240.00", "Available: ৳3,420.00", "Month Pool Est.: ৳1,180.00", "Books: 6 Live · 1 In Review"); 2-col row: left 7-col Recent Sales table (Date, Book, Gross, Fee, Your 80%); right 5-col Action Alerts (2 unanswered reviews, 1 draft ready).
Content: Zero-state displays "৳0.00" (never "Free").
Actions: New book, request payout, reply to reviews, switch to Reader.
States: Loading KPIs; New-author empty card; Suspended-author banner (buyers keep access, new sales paused).

2. LV-053 Author — My Books List
Purpose: Manage books across all statuses with rejection feedback & Reader preview.
Layout: Author shell; header + "+ Create Book"; tabs (All 8 | Published 5 | In Review 1 | Draft 1 | Rejected 1 | Taken Down) + search; white table rows (cover, Title EN/BN, Formats EPUB/PDF/Audio/POD, Price ৳150/Free, Status pill, Sales, "Edit", "Preview in Reader", "Submit").
Content: Rejected row displays amber callout ("Cover below 1200px — update and resubmit").
Actions: Filter status, create/edit, preview, resubmit.
States: Loading; Empty tab; Error retry.

3. LV-054 Author — Create/Edit Book & Direct R2 Upload
Purpose: Book metadata, pricing/print opt-ins, and direct-to-R2 presigned upload with chapter-extraction feedback.
Layout: Author shell; 12-col split: left 8-col stacked cards (1. Metadata EN/BN, Category, Tags, Age Rating; 2. Pricing > 0 or Free, Sample % cap, Premium opt-in, Pre-order date, BD POD & Print-PDF toggles; 3. Direct R2 dropzones for Cover & EPUB/PDF with progress bar & "12 Chapters Extracted ✓"); right 4-col Publish Checklist + "Save Draft" & #0F5C73 "Submit for Review".
Content: Live 80% earning preview ("At ৳150 -> ~৳117.60 net").
Actions: Save draft, upload to R2, preview in reader, submit.
States: Upload progress; Invalid MIME/0-byte/price<=0 errors; Locked in-review state.

4. LV-058 Author — Per-Book Sales Earnings Ledger
Purpose: Line-by-line 80% net royalty ledger across ebook, gift, and print sales.
Layout: Author shell; summary strip (Gross ৳61,500 | Fees ৳1,200 | Net ৳60,300 | Your 80%: ৳48,240); filters (Date, Book, Source, Status); table (Date, Order Ref, Book, Source pill, Gross, Share %, Net ৳, Status).
Content: Exact integer poisha `order_items.author_share`.
Actions: Filter ledger, inspect split, open Subscription Pool (LV-102).
States: Loading; Empty ("৳0.00 in period"); Error retry.

5. LV-059 Author — Payouts & Monthly Statements
Purpose: Request monthly bKash payouts once >= ৳500 threshold and download PDF statements.
Layout: Author shell; top 2-col: left Payout card ("Available: ৳3,420.00", ocean-teal "৳500 min reached ✓" bar, masked `017•••••002`, Amount input, #0F5C73 "Request Payout"); right Cycle info card; below Payout History table (Month, Amount ৳, Masked bKash, Status: Requested/Approved/Paid/Rejected, "Statement PDF").
Content: Also notes under-threshold state ("৳320.00 · ৳180.00 more needed").
Actions: Request payout, download statement PDF, jump to Settings.
States: Submitting spinner; Below-৳500 disabled CTA; Rejected with restored balance.
```

---

## Part 2 — Subscription Pool, Analytics, Audio, Reviews & Promotions (`LV-102`, `LV-056`, `LV-055`, `LV-057`, `LV-060`)

```text
MASTER — LearnVow Web 03 Author (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow Author Studio (add-on role on same Reader account). Authors earn 80% net per-book sales + share of 80% monthly subscription pool (>=10m or >=10% read) + print share; monthly bKash payouts, min ৳500, Super Admin approved.
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards, #EDF2F6 inputs, 1px #DCE4EC borders, 14px cards, pill CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint), #5B6AD0 periwinkle accents. Zero cream/green/amber.
Fonts/Logo: Source Serif 4 titles; Inter UI; JetBrains Mono IDs/amounts; fresh folded-page LearnVow logo.
Author Shell (1440px): 260px left white sidebar (Logo + "Author Studio" pill; Dashboard, My Books, Audio, Analytics, Reviews, Earnings, Reading Pool, Payouts, Promotions, Print Copies, Settings, Tax/KYC; "← Switch to Reader") + top bar (EN|BN, bell, avatar).
Rules: Zero balances show "৳0.00" (never "Free"). Paid books require price > 0. Mask bKash/NID (`017•••••002`). Cannot approve own books or self-buy.

SCREENS (5 screens, 1440px):

1. LV-102 Author — Subscription Reading-Time Pool
Purpose: Track monthly LearnVow Premium reading-time shares transparently.
Layout: Author shell; periwinkle (#EEF0FC) rule banner ("80% net Premium revenue shared by qualifying subscriber reads >=10 min or >=10%"); 3 KPIs ("Qualifying Minutes: 4,280", "Pool Share: 4.62%", "Est. Payout: ৳1,180.00"); month selector + Per-Book table (Book, Qualifying Readers, Minutes, % Share, Est./Settled ৳, Status).
Content: Distinguishes current-month Estimate vs past-month Settled.
Actions: Switch month, filter book, open Royalty Policy.
States: Loading; Empty "Opt a book into Premium"; Zero reads `৳0.00`.

2. LV-056 Author — Analytics
Purpose: Reader engagement, completion rate, and channel revenue insights.
Layout: Author shell; period selector (7d/30d/90d/12m) + Book filter + "Export CSV" pill; 4 KPIs (Total Reads, Avg Completion "68%", New Followers "+94", Direct vs Premium split); 2 charts (Sales & Minutes trend; Chapter Drop-off); Top Books table.
Content: *Digital Marketing Playbook* — 74% completion · ৳28,400 direct · ৳4,120 pool.
Actions: Change range, filter book, export CSV.
States: Loading charts; Empty pre-publish state; Error retry.

3. LV-055 Author — Audio Chapters Manager
Purpose: Upload, order, and manage MP3 audiobook chapters and narrator info.
Layout: Author shell; book dropdown + narrator field + #0F5C73 "+ Upload MP3 Chapter"; sortable table (Ch. #, Title, Duration "14:22", Size "12.4 MB", "Free Sample" toggle, Play preview, Delete); direct-to-R2 upload progress card.
Content: 5 chapters for *Shadow and Light* with Ch. 1 marked Free Sample.
Actions: Select book, upload MP3, reorder, toggle sample, preview, delete.
States: Uploading bar; Empty "No audio chapters yet"; Invalid MIME error.

4. LV-057 Author — Reader Reviews & Replies
Purpose: Read verified buyer reviews and post official Author Replies.
Layout: Author shell; summary bar (★4.8/5 · 214 reviews · 3 unanswered); filters (Book, Stars, Unanswered); white 14px review cards with cover, stars, "Verified Buyer" & "Finished Book" pills, comment, inline Reply box + #0F5C73 "Post Reply".
Content: Reader review on *Digital Marketing Playbook* + courteous author reply.
Actions: Filter reviews, post/edit reply, flag abuse for Support.
States: Loading; Empty filter; Posting spinner.

5. LV-060 Author — Promotions (Free Days & Discounts)
Purpose: Schedule limited-time discounts or Free Days campaigns.
Layout: Author shell; 12-col split: left 5-col "Create Promotion" card (Book, Type: Discount % / Free Days, 10–70% slider, Start/End dates, live preview "৳200 → ৳150 (-25%)", #0F5C73 "Schedule"); right 7-col Active/Scheduled table (Book, Type, Promo Price, Window, Status, "Cancel" red pill).
Content: Active -25% campaign on *Digital Marketing Playbook* (5d left).
Actions: Schedule promo, preview price, cancel campaign.
States: Submitting spinner; Overlap error; Empty "No active promos".
```

---

## Part 3 — Author Settings, Tax/KYC & Print Copies (`LV-061`, `LV-062`, `LV-103`)

```text
MASTER — LearnVow Web 03 Author (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow Author Studio (add-on role on same Reader account). Authors earn 80% net per-book sales + share of 80% monthly subscription pool (>=10m or >=10% read) + print share; monthly bKash payouts, min ৳500, Super Admin approved.
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards, #EDF2F6 inputs, 1px #DCE4EC borders, 14px cards, pill CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint), #5B6AD0 periwinkle accents. Zero cream/green/amber.
Fonts/Logo: Source Serif 4 titles; Inter UI; JetBrains Mono IDs/amounts; fresh folded-page LearnVow logo.
Author Shell (1440px): 260px left white sidebar (Logo + "Author Studio" pill; Dashboard, My Books, Audio, Analytics, Reviews, Earnings, Reading Pool, Payouts, Promotions, Print Copies, Settings, Tax/KYC; "← Switch to Reader") + top bar (EN|BN, bell, avatar).
Rules: Zero balances show "৳0.00" (never "Free"). Paid books require price > 0. Mask bKash/NID (`017•••••002`). Cannot approve own books or self-buy.

SCREENS (3 screens, 1440px):

1. LV-061 Author — Studio Settings & bKash Payout Update
Purpose: Edit public author profile and securely update encrypted bKash payout number with audit logging.
Layout: Author shell; 2 stacked white cards (max-w-820px): (1) Public Profile (Avatar, Pen Name, Author/Publisher badge, Bio, Social links, "Preview Public Profile", #0F5C73 "Save Profile"); (2) Payout Security card showing masked bKash (`017•••••002`, "Encrypted" lock pill), New/Confirm bKash inputs, Password/OTP verify, audit-log note, "Update bKash".
Content: Never displays raw unmasked bKash after save.
Actions: Save profile, update bKash with confirmation, preview public profile.
States: Saving spinner; Mismatch error; Updated masked success toast.

2. LV-062 Author — Tax & KYC Verification
Purpose: View encrypted KYC verification status, masked bank info, optional TIN, and signed publishing agreement.
Layout: Author shell; green verified banner ("Identity Verified ✓ — 14 Nov 2026"); 2-col cards: left Encrypted KYC Dossier (Type: Individual, NID `•••• •••• ••48` Encrypted pill, Bank Masked, optional TIN + Save); right Publishing Contract ("80% Royalty Agreement v1.2 ✓", "Download Copy" pill, tax summary note).
Content: Zero unmasked NID or bank numbers exposed.
Actions: Update TIN, download contract, contact support for re-KYC.
States: Pending KYC amber banner; Verified green state; Re-verify alert.

3. LV-103 Author — Print Copies & BD POD Sales
Purpose: Track Bangladesh POD paperback & Licensed Print-PDF sales and print royalties.
Layout: Author shell; 3 KPIs ("BD POD Sold: 42", "Print-PDF Sales: 19", "Print Royalty: ৳7,840.00"); Book Print Eligibility strip showing each book's BD POD / Print-PDF toggles with "Edit Settings" link; Print Sales table (Date, Book, Format, Qty, Status: Printing/Shipped/Delivered, Author Net ৳).
Content: Notes buyer street/phone privacy (never shown to authors).
Actions: Filter book/format, jump to edit print opt-ins, review royalties.
States: Loading; Empty "Enable BD POD or Print-PDF on a book"; Zero balance `৳0.00`.
```

---

## Reusable Localization & Mobile Prompts (Apply to Any Selected Author Screens)

### 1. Bengali Desktop (`1440px`)
```text
Follow DESIGN.md ("Quiet Daylight"). Convert the selected 1440px desktop Author Studio screen(s) to Bengali (/bn) using Noto Serif Bengali for titles and Noto Sans Bengali for UI (1.65 line-height, 2px extra pill padding). Use formal Bengali "আপনি", Bengali numerals (৳০.০০, ৳৫০০, ৮০%, ৳৪৮,২৪০.০০), never show "ফ্রি" for ৳০.০০ balances, keep bKash/NID masked (০১৭•••••০০২), and localize all Audio, Reviews, Upload, and Tax/KYC sections cleanly.and change the tittle  add "BN" tag in the title
```

### 2. English Mobile (`360px`)
```text
Follow DESIGN.md ("Quiet Daylight"). Adapt the selected Author Studio screen(s) to 360px mobile web in English (16px margins, >= 44px touch targets, zero horizontal overflow). Replace the 260px sidebar with a 56px mobile header + slide-over Author Studio drawer ("Switch to Reader" at top), stack KPI cards in 2x2 grids, collapse Earnings/Payout/Books tables into scannable bordered cards, and stack Book Create/Upload steps cleanly.and change the tittle  add "mobile" tag in the title  and add "EN" tag in the title
```

### 3. Bengali Mobile (`360px`)
```text
Follow DESIGN.md ("Quiet Daylight"). Adapt the selected Author Studio screen(s) to 360px mobile web in Bengali (/bn) using Noto Serif Bengali + Noto Sans Bengali (1.65 line-height), formal "আপনি", and Bengali numerals (৳০.০০, ৳৫০০, ৮০%). Enforce 16px side margins, >= 44px touch targets, zero horizontal overflow, zero Bengali matra clipping, and stacked mobile cards for all ledgers and book lists.and change the tittle  add "mobile" tag in the title  and add "BN" tag in the title
```
