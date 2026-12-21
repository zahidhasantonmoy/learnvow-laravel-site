# LearnVow Web — Role 06: Print Partner (`prompts/06-print-partner.md`)

- **Stitch Project:** `LearnVow Web 06 Print Partner`
- **Design System:** Direction 2 — **Quiet Daylight** (`/stitch-docs/design/web/DESIGN.md`)
- **Coverage:** `5` screens across `1` Part (complete isolated Print Partner portal: login/auto-redirect, assigned print queue, order detail & status pipeline, completed history, and partner profile).

---

## Stitch Rapid Prompt (Clickable 5-Screen Core Flow — Same as Part 1)

```text
Create a clickable 5-screen desktop web prototype (1440px, English) for "LearnVow Web 06 Print Partner" in Quiet Daylight style: ice-mist #F6F8FA canvas, #FFFFFF cards, 1px #DCE4EC borders, 14px radius, #111827 ink, #0F5C73 ocean slate-teal primary, Inter UI, JetBrains Mono Order & Tracking IDs, fresh folded-page LearnVow logo. Isolated minimal top bar ("Print Partner" badge, Assigned Orders, History, Profile, EN|BN toggle, Log out). External partner sees ONLY their assigned print orders.

Clickable flow:
1. LV-113 Print Partner — Login & Auto-Redirect: clean partner sign-in card (note: signing in on /login also auto-redirects Print Partners here). Sign in -> LV-077.
2. LV-077 Print Partner — Assigned Print Orders Queue: scoped BD POD orders (hides buyer street & phone in list table), status pills. Order -> LV-078.
3. LV-078 Print Partner — Order Detail & Pipeline: forward-only status pipeline (Received -> Printing -> Ready -> Shipped -> Delivered), courier & tracking form, print specs.
4. LV-079 Print Partner — Completed Orders History: delivered archive with date/courier filter.
5. LV-080 Print Partner — Partner Profile: press details, pickup address, EN|BN preference, password update.
```

---

## Part 1 — Complete Print Partner Workspace (`LV-113`, `LV-077`, `LV-078`, `LV-079`, `LV-080`)

```text
MASTER — LearnVow Web 06 Print Partner (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow Print Partner Portal (external Bangladesh press fulfillment partner). Sees ONLY print orders assigned to their account (`assigned_partner_id`), advances forward-only production/shipping statuses, and records courier tracking.
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards/tables, #EDF2F6 inputs, 1px #DCE4EC borders, 14px cards, pill badges/CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint). Zero cream/green/amber brand themes.
Fonts/Logo: Inter UI/tables; Source Serif 4 book titles; JetBrains Mono Order/Tracking IDs; fresh folded-page LearnVow logo.
Partner Shell (1440px): Clean 68px white top bar (Logo + "Print Partner" pill | Assigned Orders [badge "5"], History, Profile | EN|BN toggle | Initials avatar & Log out). Zero links to /admin, /author, or catalog.
Rules: Scoped strictly to own assigned orders (unassigned IDs return 404). List table MUST hide buyer street & phone (visible only inside assigned Order Detail for dispatch label). Transitions strictly forward-only (`received -> printing -> ready -> shipped -> delivered`).

SCREENS (5 screens, 1440px):

1. LV-113 Print Partner — Login & Auto-Redirect
Purpose: Clean login for external Bangladesh presses (regular `/login` also auto-redirects Print Partners straight here).
Layout: Minimal top bar (Logo + "Print Partner Portal" pill left; EN|BN right); centered 460px white 14px card: H1 "Print Partner Sign In", subtitle "Access your assigned LearnVow print jobs", Email, Password, #0F5C73 "Sign In to Portal" CTA, subtle link for Readers/Authors.
Content: Placeholder `press@dhakaprint.com`.
Actions: Sign in, toggle password, switch EN/BN.
States: Signing in spinner; Invalid credentials error; Wrong-role 403/redirect banner.

2. LV-077 Print Partner — Assigned Print Orders Queue
Purpose: Daily production queue of active print orders assigned exclusively to this partner.
Layout: Partner shell; 4 compact KPIs ("Received: 2", "Printing: 2", "Ready: 1", "Shipped/Wk: 14"); status pills (All 5 | Received | Printing | Ready | Shipped) + search; white table (`#POD-312`, Book & Specs "216p · 80gsm Matte", Qty, District "Dhaka Metro" — NO street/phone in list, Status pill, Assigned Date, #0F5C73 "Update Status").
Content: 5 assigned jobs across received, printing, ready, and shipped stages.
Actions: Filter status, search order, open Order Detail (LV-078).
States: Loading; Empty "No active assigned orders"; Error retry.

3. LV-078 Print Partner — Order Detail & Pipeline
Purpose: Inspect print specs, packing-slip address, and advance an assigned order strictly forward with courier tracking.
Layout: Partner shell; breadcrumb (Assigned / #POD-312); 12-col split: left 7-col Forward-Only 5-Step Pipeline (`Received ✓ → Printing → Ready → Shipped → Delivered`), Print Spec card (Cover/Interior PDF link, 216p, 80gsm Cream Offset, Matte Paperback, Qty 1), Dispatch Label card (Name, District, Street & Phone shown here ONLY); right 5-col Action card (Next Forward Status dropdown, Courier "Steadfast/Pathao/RedX", Tracking monospace `SF-8841209`, Note, #0F5C73 "Save & Update Status").
Content: Note: "Updates notify Admin & Reader immediately and cannot move backward."
Actions: Download print PDF, print packing slip, advance status, save tracking.
States: Saving spinner; Tracking required before "Shipped" error; 404 unassigned order.

4. LV-079 Print Partner — Completed Orders History
Purpose: Archive of delivered print orders for monthly reconciliation and press invoicing.
Layout: Partner shell; H1 "Completed Orders" + date range + Courier filter + Search; summary strip ("128 Delivered · 142 Copies"); white table (Order #, Book, Qty, District, Courier & Tracking #, Delivered Date, green "Delivered ✓", "Summary").
Content: Delivered orders across Dhaka, Chattogram, Sylhet.
Actions: Filter month/courier, search tracking, view receipt summary.
States: Loading; Empty date range; Error retry.

5. LV-080 Print Partner — Partner Profile
Purpose: Manage press contact details, pickup address, bilingual EN/BN preference, and password.
Layout: Partner shell; centered 760px stacked white cards: Press Identity (Initials avatar, "Dhaka Offset & POD Press", Contact, Email, Phone, Pickup Address, #0F5C73 "Save Profile"), Language Preference (English/Bengali persisted), Password Update card.
Content: Clean pill "Print Partner · Active".
Actions: Save profile, switch EN/BN, change password, log out.
States: Saving spinner; Saved toast; Password validation error.
```

---and change the tittle  add mobie tag in the titile  and add "BN" tag in the title

## Reusable Localization & Mobile Prompts (Apply to Any Selected Print Partner Screens)

### 1. Bengali Desktop (`1440px`)
```text
Follow DESIGN.md ("Quiet Daylight"). Convert the selected 1440px desktop Print Partner screen(s) to Bengali (/bn) using Noto Sans Bengali for UI/tables (1.60 line-height) and Noto Serif Bengali for book titles, with "বাংলা" active in the top bar. Use formal Bengali "আপনি", Bengali numerals (২১৬ পৃষ্ঠা, ৫টি অর্ডার), full Bengali pipeline labels (গৃহীত → ছাপা হচ্ছে → প্রস্তুত → পাঠানো হয়েছে → ডেলিভারি সম্পন্ন), and preserve privacy (no street/phone in list table).and change the tittle  add mobie tag in the titile  and add "BN" tag in the title
```

### 2. English Mobile (`360px`)
```text
Follow DESIGN.md ("Quiet Daylight"). Adapt the selected Print Partner screen(s) to 360px mobile web in English (16px margins, >= 44px touch targets, zero horizontal overflow). Use a compact 56px top bar with drawer menu ("Assigned Orders", "History", "Profile", "EN | BN", "Log out"), convert the order queue into stacked fulfillment cards (still hiding street/phone in list view), and make the Order Detail status-update button full-width at bottom for quick shop-floor tapping. and change the tittle  add mobie tag in the titile  and add "EN" tag in the title
```

### 3. Bengali Mobile (`360px`)
```text
Follow DESIGN.md ("Quiet Daylight"). Adapt the selected Print Partner screen(s) to 360px mobile web in Bengali (/bn) using Noto Sans Bengali (1.62 line-height), formal "আপনি", and Bengali numerals (৫টি অর্ডার, ২১৬ পৃষ্ঠা). Enforce 16px side margins, >= 44px tap targets for shop-floor mobile use, zero horizontal overflow, zero Bengali matra clipping, and full Bangla status pipeline labels.and change the tittle  add mobie tag in the titile  and add "BN" tag in the title
```
