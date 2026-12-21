# LearnVow Web — Role 02: Reader (`prompts/02-reader.md`)

- **Stitch Project:** `LearnVow Web 02 Reader`
- **Design System:** Direction 2 — **Quiet Daylight** (`/stitch-docs/design/web/DESIGN.md`)
- **Coverage:** `30` screens across `6` Parts (all authenticated Reader screens: Library, Premium, Checkout & Manual TrxID, Account Balance, Highlights/Notebook, Offline Library, Engagement, Print POD/PDF, Support, Verification Gates, Profile/Devices, Abuse Report, and Become an Author).

---

## Stitch Rapid Prompt (Clickable 5-Screen Core Flow — Same as Part 1)

```text
Create a clickable 5-screen desktop web prototype (1440px, English) for "LearnVow Web 02 Reader" in Quiet Daylight style: ice-mist #F6F8FA canvas, #FFFFFF cards, 1px #DCE4EC borders, 14px radius, #111827 ink, #0F5C73 ocean slate-teal primary, #5B6AD0 periwinkle Premium accents, Source Serif 4 titles, Inter UI, fresh folded-page LearnVow logo. Always label balances "Account Balance" (never "wallet").

Clickable flow:
1. LV-021 My Library: Reader header (full desktop dropdown, bell, EN|BN), tabs (All / Bought Forever / Premium / Free / Completed), 4-col grid with real progress bars (40%, 75%) and Read/Listen CTAs. Upgrade -> LV-030; Account Balance -> LV-034.
2. LV-030 LearnVow Premium & 7-Day Free Trial: ৳99/mo comparison, 7d trial CTA, renewal/cancel card.
3. LV-031 Per-Book Checkout: summary, coupon input, Account Balance vs Manual bKash/Nagad. bKash/Nagad -> LV-032.
4. LV-032 Manual bKash / Nagad TrxID Submission: 3-step Send Money instructions, copyable merchant number, TrxID form, pending note.
5. LV-034 Account Balance & Top-Up: balance card, preset top-up pills, auto-renew toggle, ledger table.
```

---

## Part 1 — Library, Premium, Checkout, Manual TrxID & Account Balance (`LV-021`, `LV-030`, `LV-031`, `LV-032`, `LV-034`)

```text
MASTER — LearnVow Web 02 Reader (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow bilingual ebook/audiobook platform. Role = Reader (distinct from Plan: Free / Pay-per-book / Premium ৳99/mo, Status: active / trial / grace / expired).
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards, #EDF2F6 strips/inputs, 1px #DCE4EC borders, 14px cards, 10px covers, pill CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint), #5B6AD0 periwinkle Premium (#EEF0FC). Zero cream/green/amber.
Fonts/Logo: Source Serif 4 titles; Inter UI; JetBrains Mono TrxIDs; fresh folded-page LearnVow logo.
Reader Header (72px sticky): Logo | Home, Browse, My Library, Premium, Clubs | Search | EN|BN | Bell ("2") | Avatar dropdown with ALL Reader links (Library, Offline, Wishlist, Collections, Stats, Vocab, Account Balance, Orders, Print, Referrals, Support, Profile, Devices, Become Author, Log out).
Rules: Always say "Account Balance" (never "wallet"); integer Taka; manual TrxID unlocks ONLY after verification; ZERO ads in readers/paid screens.

SCREENS (5 screens, 1440px):

1. LV-021 My Library
Purpose: Bookshelf separating Bought Forever, Premium Catalog, and Free books with accurate progress.
Layout: Reader header; H1 "My Library" + "Reader · Pay-per-book" pill + quick links (Offline, Wishlist, Collections); tabs (All 14 | Bought Forever 6 | Premium 5 | Free 3 | Completed 4) + sort; 4-col cards with ownership pill, ocean-teal progress ("40% · Page 96 of 240"), "Continue Reading", "Listen", "Notebook".
Content: "Pather Panchali" (40%, Free), "Digital Marketing Playbook" (75%, Bought Forever), "Shadow and Light" (22%, Audio, Premium).
Actions: Open reader/audio, open Notebook, filter tabs, go to Offline Library.
States: Loading; Empty + Browse Free CTA; Expired-Premium lock on Premium-only books (bought stay open).

2. LV-030 LearnVow Premium & 7-Day Free Trial
Purpose: Subscription overview, one-time 7-day trial, and renewal/grace/cancel control.
Layout: Reader header; periwinkle (#EEF0FC) hero ("LearnVow Premium — ৳99/mo · 7-Day Free Trial · Ad-Free"); Free vs Pay-per-book vs Premium comparison table (bought books stay forever); active status card with renewal date, Account Balance auto-renew consent toggle, "Start 7-Day Trial" / "Renew via bKash/Nagad", "Cancel" link.
Content: Dynamic pricing ("৳99/month · 7d trial · 3d grace").
Actions: Start trial, renew, toggle auto-renew, cancel (keeps access until ends_at).
States: Trial-used notice; 3-day grace amber banner; Expired downgrade state.

3. LV-031 Per-Book Checkout
Purpose: Single-book checkout with coupons and Account Balance or Manual bKash/Nagad payment.
Layout: Reader header; 12-col split: left 7-col payment radio cards ("Account Balance — ৳320 available" vs "Manual bKash / Nagad"), inline Coupon input ("EID20 · Apply"), verified-account badge; right 5-col sticky Order Summary (cover, list ৳200, promo -৳50, coupon -৳20, Total ৳130, #0F5C73 "Confirm & Continue").
Content: "Digital Marketing Playbook" · Total ৳130 · Instant unlock on Account Balance.
Actions: Apply coupon, select method, continue, gift instead.
States: Validating spinner; Invalid coupon error; Low balance top-up prompt.

4. LV-032 Manual bKash / Nagad TrxID Submission
Purpose: Clear Send Money proof submission preventing duplicate or mistyped TrxIDs.
Layout: Centered 760px white 14px card: 3-step bar ("Send Money → Submit TrxID → Verify & Unlock"); bKash/Nagad pills; Step 1 mist box showing dynamic merchant number (`01700-000000`, Personal) + Copy + exact "৳130"; Step 2 form (Sender Phone, monospace TrxID `9H7K2M4P8Q`, #0F5C73 "Submit Payment Proof"); amber note ("Verified via SMS or Admin; unlocks once verified").
Content: Order #LV-2026-1088 · Exact ৳130.
Actions: Switch bKash/Nagad, copy number, submit TrxID.
States: Submitting spinner; Duplicate TrxID red error; Pending confirmation -> LV-033.

5. LV-034 Account Balance & Top-Up
Purpose: Prepaid Account Balance ledger (never "wallet") for one-tap buys & optional auto-renew.
Layout: Reader header; 12-col split: left 5-col Balance card ("Account Balance: ৳320", ledger invariant note), Top-Up card with presets (৳100, ৳200, ৳500, ৳1,000) & bKash/Nagad form, auto-renew consent toggle; right 7-col tabular Ledger (Date, Description, Ref, +৳500 green / -৳180 slate, Balance After).
Content: "bKash Top-Up #TX901 (+৳500)", "Book Purchase: Dhaka History (-৳180)".
Actions: Pick preset, submit top-up, toggle auto-renew, filter ledger.
States: Loading; Empty ledger; Pending top-up badge.
```

---

## Part 2 — Reader Notes, Offline Library, Wishlist & Shelves (`LV-008`, `LV-009`, `LV-022`, `LV-023`, `LV-024`)

```text
MASTER — LearnVow Web 02 Reader (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow bilingual ebook/audiobook platform. Role = Reader (distinct from Plan: Free / Pay-per-book / Premium ৳99/mo, Status: active / trial / grace / expired).
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards, #EDF2F6 strips/inputs, 1px #DCE4EC borders, 14px cards, 10px covers, pill CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint), #5B6AD0 periwinkle Premium (#EEF0FC). Zero cream/green/amber.
Fonts/Logo: Source Serif 4 titles; Inter UI; JetBrains Mono TrxIDs; fresh folded-page LearnVow logo.
Reader Header (72px sticky): Logo | Home, Browse, My Library, Premium, Clubs | Search | EN|BN | Bell ("2") | Avatar dropdown with ALL Reader links (Library, Offline, Wishlist, Collections, Stats, Vocab, Account Balance, Orders, Print, Referrals, Support, Profile, Devices, Become Author, Log out).
Rules: Always say "Account Balance" (never "wallet"); integer Taka; manual TrxID unlocks ONLY after verification; ZERO ads in readers/paid screens.

SCREENS (5 screens, 1440px):

1. LV-008 Reader — Highlight, Note & Bookmark Sheet
Purpose: Selection-anchored highlight, note, quote card, and typo report inside the EPUB reader (works on copy-protected paid books). ZERO ADS.
Layout: 400px right side-sheet over LV-003 prose: selected quote preview, 4 highlight swatches (Yellow #FEF08A, Mint #BBF7D0, Ice Blue #BAE6FD, Rose #FBCFE8), Note textarea, #0F5C73 "Save Highlight & Note", outlined "Create Quote Card", footer link "Report typo in passage".
Content: Passage from *Pather Panchali* Ch. 4; bookmark toggle "Page 96 Bookmarked".
Actions: Pick color, save/edit/delete note, create quote card, report typo.
States: Saving spinner; Quote-card queued toast; Delete confirm.

2. LV-009 Reader — Book Notebook
Purpose: Unified study view of all highlights, personal notes, and bookmarks for one book. ZERO ADS.
Layout: Reader header; book banner ("Pather Panchali — Notebook", "Back to Reader" pill); filter bar (All 18 | Highlights 11 | Notes 5 | Bookmarks 2 + 4 color dots + search); CFI-linked card list with colored left strip, serif quote, note, chapter/page, "Jump to Page", "Quote Card", "Edit/Delete".
Content: 4 realistic notes across Chapters 1–4 with dates.
Actions: Filter, search, jump to CFI, generate quote card, edit/delete.
States: Loading; Empty "Highlight while reading to fill your notebook"; Error retry.

3. LV-022 Offline Library & Downloads Manager
Purpose: Manage PWA offline ebooks & audio with storage size and entitlement status.
Layout: Reader header; storage bar ("3 Books Cached · 42 MB Used · Synced 5m ago" + "Clear Cache"); rows showing cover, format (EPUB/Audio), size, status ("Available Offline ✓" vs "Premium Expired — Renew"), progress bar, #0F5C73 "Read Offline", "Remove".
Content: "Pather Panchali" (Free, 3.2 MB), "Digital Marketing Playbook" (Owned, 6.8 MB), "Shadow and Light Audio" (32 MB, Premium).
Actions: Read offline, re-download, remove, renew Premium.
States: Downloading bar; Empty "Download books from Library"; Offline mode banner.

4. LV-023 Wishlist
Purpose: Track saved titles with price-drop and sale badges.
Layout: Reader header; H1 "My Wishlist (6)" + sort; 4-col book grid showing cover, current price ("-25% Price Drop!"), Premium pill, primary "Buy Now" / "Read with Premium" CTA, Remove heart.
Content: "Dhaka History" (৳180), "Digital Marketing Playbook" (৳150 was ৳200), "Bengal River Stories" (৳140).
Actions: Buy, open detail, add to collection, remove.
States: Loading; Empty "Save books for later" + Browse CTA; Error retry.

5. LV-024 Collections & Custom Shelves
Purpose: Organize books into custom shelves with drag-reorder and shareable links.
Layout: Reader header; 12-col split: left 3-col Shelf Sidebar ("Want to Read · 8", "Career & Tech · 5", "Favorites · 4", "+ New Collection" #0F5C73 pill); right 9-col Active Shelf header ("Share Shelf Link", "Rename/Delete") + sortable book cards with drag handles & "Remove".
Content: Active shelf "Career & Tech" with 4 numbered books.
Actions: Create/rename/delete shelf, add/remove/reorder books, copy share link.
States: Loading; Empty shelf prompt; New Collection modal.
```

---

## Part 3 — Reading Stats, Vocabulary, Quiz, Orders & Invoices (`LV-025`, `LV-026`, `LV-099`, `LV-037`, `LV-033`)

```text
MASTER — LearnVow Web 02 Reader (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow bilingual ebook/audiobook platform. Role = Reader (distinct from Plan: Free / Pay-per-book / Premium ৳99/mo, Status: active / trial / grace / expired).
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards, #EDF2F6 strips/inputs, 1px #DCE4EC borders, 14px cards, 10px covers, pill CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint), #5B6AD0 periwinkle Premium (#EEF0FC). Zero cream/green/amber.
Fonts/Logo: Source Serif 4 titles; Inter UI; JetBrains Mono TrxIDs; fresh folded-page LearnVow logo.
Reader Header (72px sticky): Logo | Home, Browse, My Library, Premium, Clubs | Search | EN|BN | Bell ("2") | Avatar dropdown with ALL Reader links (Library, Offline, Wishlist, Collections, Stats, Vocab, Account Balance, Orders, Print, Referrals, Support, Profile, Devices, Become Author, Log out).
Rules: Always say "Account Balance" (never "wallet"); integer Taka; manual TrxID unlocks ONLY after verification; ZERO ads in readers/paid screens.

SCREENS (5 screens, 1440px):

1. LV-025 Reading Stats, Goals & Streaks
Purpose: Track daily/yearly reading goals, streaks, minutes read, and personalized picks.
Layout: Reader header; 4 KPI cards ("12-Day Streak", "24h 30m This Month", "7 Books Finished", "320 Pages/Week"); 2-col row: left — Annual Goal ring ("7 of 24 · 29%" + Edit Goal) & Weekly Minutes bar chart (#0F5C73); right — "For You" 3-book rail + "Year in Books" teaser.
Content: Tabular Bangladeshi reader metrics.
Actions: Edit reading goal, view finished books, open recommendations.
States: Loading charts; Empty "Read 5 minutes to start your streak"; Goal saved toast.

2. LV-026 My Vocabulary List
Purpose: Review saved reader dictionary words with 5-level mastery tracking.
Layout: Reader header; H1 "My Vocabulary (42)" + #0F5C73 "Start Flashcard Quiz (10 Due)" CTA; filters (Search, All/Learning/Mastered, Book) + "+ Add Word"; white list/table showing Word, Bengali + English meanings, Source Book, 5-dot Mastery ("3/5"), Delete icon.
Content: "Serendipity", "Resilience", "Monsoon", "Ephemeral" with Bangla meanings.
Actions: Start quiz, add/delete word, filter/search.
States: Loading; Empty "Tap any word in the reader to save it here"; Error retry.

3. LV-099 Vocabulary Flashcard Quiz
Purpose: Focused spaced-repetition flashcard review for saved words.
Layout: Minimal focus bar ("Back to Vocabulary", "Card 4 of 10", ocean-teal bar); centered 560px white 14px card (front: serif "Resilience" + context + "Reveal Meaning"; back: Bangla meaning "সহনশীলতা", English definition, 3 rating pills: "Again", "Good", "Mastered").
Content: Keyboard shortcut hint ("Space to flip · 1-3 to rate").
Actions: Flip, rate recall, exit.
States: Loading; Empty "0 words due today!"; Session Complete card ("9/10 Correct").

4. LV-037 Order History
Purpose: Unified list of ebook, subscription, top-up, gift, and print orders.
Layout: Reader header; H1 "My Orders" + type pills (All/Ebooks/Sub/Top-Up/Gifts/Print) + status filter; white table (Order #, Date, Item & Type, Method, Amount ৳, Status badge: Verified / Pending / Action Needed / Refunded, "View Details", "Invoice PDF").
Content: 5 orders including 1 Pending TrxID with quick "Fix TrxID" link.
Actions: Filter orders, open Order Detail (LV-033), download PDF invoice.
States: Loading; Empty "No orders yet" + Browse CTA; Error retry.

5. LV-033 Order Detail, Fix TrxID & PDF Invoice
Purpose: Inspect order/refund timeline, fix a mistyped TrxID inline, and download PDF invoice.
Layout: Reader header; breadcrumb (Orders / #LV-1088); 2-col split: left 8-col Status Stepper (Placed → TrxID Submitted → Verifying → Completed), Items breakdown (Total ৳130), inline "Fix Wrong TrxID" card if Pending/Mismatch (Phone, Corrected TrxID, exact ৳ note, Submit); right 4-col Proof card (bKash, monospace TrxID), "Download PDF Invoice" pill, 7d Refund Policy note.
Content: Clear mismatch/duplicate alert if flagged.
Actions: Submit fixed TrxID, download invoice PDF, open book, contact support.
States: Submitting spinner; Refunded timeline + Account Balance entry; 404 unauthorized guard.
```

---

## Part 4 — Gifts, Coupons & Print Fulfillment (`LV-035`, `LV-036`, `LV-041`, `LV-042`, `LV-043`)

```text
MASTER — LearnVow Web 02 Reader (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow bilingual ebook/audiobook platform. Role = Reader (distinct from Plan: Free / Pay-per-book / Premium ৳99/mo, Status: active / trial / grace / expired).
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards, #EDF2F6 strips/inputs, 1px #DCE4EC borders, 14px cards, 10px covers, pill CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint), #5B6AD0 periwinkle Premium (#EEF0FC). Zero cream/green/amber.
Fonts/Logo: Source Serif 4 titles; Inter UI; JetBrains Mono TrxIDs; fresh folded-page LearnVow logo.
Reader Header (72px sticky): Logo | Home, Browse, My Library, Premium, Clubs | Search | EN|BN | Bell ("2") | Avatar dropdown with ALL Reader links (Library, Offline, Wishlist, Collections, Stats, Vocab, Account Balance, Orders, Print, Referrals, Support, Profile, Devices, Become Author, Log out).
Rules: Always say "Account Balance" (never "wallet"); integer Taka; manual TrxID unlocks ONLY after verification; ZERO ads in readers/paid screens.

SCREENS (5 screens, 1440px):

1. LV-035 Gift a Book & Redeem Gift Code
Purpose: Redeem one-time gift codes into My Library and track sent/received gifts.
Layout: Reader header; top 2-col split: left "Redeem Gift Code" card (monospace input `LV-GIFT-8K2P`, #0F5C73 "Redeem to Library"); right "Send a Book Gift" card; below: tabs "Received (2)" | "Sent (1)" with cover, recipient, status (Pending/Ready/Redeemed), Copy Code button.
Content: Sent *Shadow and Light* (৳120, Ready, `LV-GIFT-4M9Q`).
Actions: Redeem code, copy sent code, open redeemed book.
States: Redeeming spinner; Invalid/used code red error; Success "Read Now" modal.

2. LV-036 Coupons & Promo Code Sheet
Purpose: Validate seasonal or book-scoped coupons inside Checkout with exact Taka savings.
Layout: 460px modal over LV-031: monospace Coupon input + "Apply", validation banner (green "EID25 saved ৳38!" or red error), plus clickable eligible campaign list ("FIRSTBUY — 15% off", "BOIMELA26 — ৳30 off ৳150+").
Content: Explicit min-order & expiry terms per coupon.
Actions: Apply/remove coupon, pick active promo, close.
States: Validating spinner; Expired/wrong-book error; Empty no-promos state.

3. LV-041 Print-on-Demand (BD POD) Checkout
Purpose: Order locally printed Bangladesh paperback with transparent courier pricing & COD/manual pay.
Layout: Reader header; 12-col split: left 7-col format tabs ("Paperback BD POD" active | "Print-Ready PDF"), Address form (Name, BD Phone, District: Dhaka ৳60 / Outside ৳110, Street), Payment radio (COD vs bKash/Nagad); right 5-col Spec & Cost Card ("216p · 80gsm · Matte", Print ৳260 + Courier ৳60 = ৳320, #0F5C73 "Place Print Order").
Content: Delivery "3–5 business days via Steadfast/Pathao".
Actions: Switch format, pick district, choose COD/bKash, place order.
States: Submitting spinner; POD disabled notice; Author self-buy blocked alert.

4. LV-042 Licensed Watermarked Print-Ready PDF
Purpose: Buy and download a personal-use buyer-watermarked PDF for self-printing.
Layout: Same 12-col Print Checkout frame with "Licensed Print-Ready PDF" tab active: #E6F3F7 license card (৳250 personal print license, buyer watermark preview "Zahid H. · #LV-1091", quota "3 downloads left", payment CTA); post-purchase shows #0F5C73 "Download Print-Ready PDF" button.
Content: Clear non-redistribution notice.
Actions: Purchase Print-PDF, download watermarked PDF, check quota.
States: Generating PDF spinner; Quota exhausted notice; Disabled if author opted out.

5. LV-043 Print Order Tracking
Purpose: Track every BD POD order across all 5 fulfillment stages with courier tracking.
Layout: Reader header; H1 "My Print Orders"; vertical white 14px cards each showing cover, Order #, Qty, ৳320, 5-step progress tracker (`Received → Printing → Ready → Shipped → Delivered`), Courier + copyable Tracking ("Steadfast · SF-8841209"), ETA, "Report Damaged Copy" link.
Content: 1 "Shipped" order with tracking + 1 "Delivered" order.
Actions: Copy tracking, view courier info, request damaged-copy reprint.
States: Loading; Empty "No print orders yet" + Browse POD CTA; Error retry.
```

---

## Part 5 — Support, Notifications, Referrals & Verification Gates (`LV-044`, `LV-045`, `LV-046`, `LV-047`, `LV-100`)

```text
MASTER — LearnVow Web 02 Reader (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow bilingual ebook/audiobook platform. Role = Reader (distinct from Plan: Free / Pay-per-book / Premium ৳99/mo, Status: active / trial / grace / expired).
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards, #EDF2F6 strips/inputs, 1px #DCE4EC borders, 14px cards, 10px covers, pill CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint), #5B6AD0 periwinkle Premium (#EEF0FC). Zero cream/green/amber.
Fonts/Logo: Source Serif 4 titles; Inter UI; JetBrains Mono TrxIDs; fresh folded-page LearnVow logo.
Reader Header (72px sticky): Logo | Home, Browse, My Library, Premium, Clubs | Search | EN|BN | Bell ("2") | Avatar dropdown with ALL Reader links (Library, Offline, Wishlist, Collections, Stats, Vocab, Account Balance, Orders, Print, Referrals, Support, Profile, Devices, Become Author, Log out).
Rules: Always say "Account Balance" (never "wallet"); integer Taka; manual TrxID unlocks ONLY after verification; ZERO ads in readers/paid screens.

SCREENS (5 screens, 1440px):

1. LV-044 Support Tickets & New Ticket
Purpose: Open tracked support inquiries and monitor status updates in one screen.
Layout: Reader header; 12-col split: left 5-col "Open Ticket" form (Topic: Payment/Reader/Print/Account/Other, optional Order #, Subject, Message, #0F5C73 "Submit Ticket" + FAQs link); right 7-col "My Tickets (3)" list showing `#SUP-204`, Subject, Status pill (Open/In Progress/Replied/Escalated/Closed), timestamp, unread dot.
Content: `#SUP-204` "bKash payment pending" (Replied), `#SUP-198` "Print copy crease" (Closed).
Actions: Submit ticket, filter status, open thread (LV-045), view FAQs.
States: Submitting spinner; Empty "No tickets yet"; Validation error.

2. LV-045 Support Ticket Thread
Purpose: Two-way ticket conversation with LearnVow Support and visible escalation status.
Layout: Reader header; breadcrumb (Support / #SUP-204); centered 880px white 14px card: header (Subject, Order link, Status "Replied", "Escalated to Admin" badge if active); bubbles (Reader right #E6F3F7, Support left #F6F8FA with badge/time); bottom Reply box + #0F5C73 "Send Reply".
Content: Support reply confirming TrxID verified & book unlocked.
Actions: Send reply, open linked order, back to list.
States: Sending spinner; Closed read-only banner ("Open a new ticket if needed").

3. LV-046 Notifications Inbox & Preferences
Purpose: View platform alerts and configure per-event notification toggles.
Layout: Reader header; H1 "Notifications" + "Mark All Read" pill + tabs ("Inbox (2)" | "Preferences"); Inbox rows with icon, message, time, unread dot, deep-link; Preferences toggles (New Author Books, 7/3/1d Renewal Reminders, Order & Print Alerts, Reading Reminders, Announcements).
Content: "bKash payment #LV-1088 verified — Book unlocked (10m ago)".
Actions: Mark read, open linked screen, toggle preferences.
States: Loading; Empty "All caught up!"; Saved toast.

4. LV-047 Refer & Earn
Purpose: Share personal invite link so both friends get 7 free days of Premium with anti-abuse limits.
Layout: Reader header; 12-col split: left 7-col periwinkle (#EEF0FC) Invite card (code `ZAHID-7D`, Copy link pill, WhatsApp/FB share, 3-step visual); right 5-col Rewards card ("3 Joined · 21 Free Days", monthly cap "3/5 used") + Invite History table.
Content: Footnote "Same-device signups excluded for fairness".
Actions: Copy code/link, share on WhatsApp/FB, view history.
States: Loading; Empty "Invite your first friend"; Monthly cap reached note.

5. LV-100 Email & Phone Purchase Verification Gates
Purpose: One-time verification before paid checkout/subscription/top-up (free books skip this).
Layout: Minimal reader header; centered 520px white 14px card ("Quick Verification Before Checkout"): Email variant (6-digit code + #0F5C73 "Verify Email" + 60s Resend + 1-click email link note) and Phone variant (+880 input → 6-digit SMS OTP + "Verify & Continue to Checkout").
Content: "Free books need no verification. Paid accounts verify once for payment security."
Actions: Submit 6-digit code, resend, change phone/email, continue.
States: Verifying spinner; Invalid/expired code error; Cooldown timer.
```

---

## Part 6 — Profile, Deletion, Devices, Abuse Report & Become Author (`LV-038`, `LV-039`, `LV-040`, `LV-101`, `LV-051`)

```text
MASTER — LearnVow Web 02 Reader (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow bilingual ebook/audiobook platform. Role = Reader (distinct from Plan: Free / Pay-per-book / Premium ৳99/mo, Status: active / trial / grace / expired).
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards, #EDF2F6 strips/inputs, 1px #DCE4EC borders, 14px cards, 10px covers, pill CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint), #5B6AD0 periwinkle Premium (#EEF0FC). Zero cream/green/amber.
Fonts/Logo: Source Serif 4 titles; Inter UI; JetBrains Mono TrxIDs; fresh folded-page LearnVow logo.
Reader Header (72px sticky): Logo | Home, Browse, My Library, Premium, Clubs | Search | EN|BN | Bell ("2") | Avatar dropdown with ALL Reader links (Library, Offline, Wishlist, Collections, Stats, Vocab, Account Balance, Orders, Print, Referrals, Support, Profile, Devices, Become Author, Log out).
Rules: Always say "Account Balance" (never "wallet"); integer Taka; manual TrxID unlocks ONLY after verification; ZERO ads in readers/paid screens.

SCREENS (5 screens, 1440px):

1. LV-038 Account Profile & Preferences
Purpose: Edit account info, EN/BN language & Bengali numeral preferences, password, and inspect Role/Plan/Status separately.
Layout: Reader header; 12-col settings layout: left 3-col settings nav (Profile, Devices, Account Balance, Subscription, Delete Account); right 9-col stacked white cards: Identity pills (`Role: Reader` · `Plan: Free` · `Status: Active`), Edit Profile form, Language & Numerals (`English/বাংলা`, `123/১২৩`), Change Password card, #0F5C73 "Save Changes".
Content: "Zahid Hasan · +880 017••• ••42 · Email & Phone Verified ✓".
Actions: Save profile, toggle language/numerals, update password, open Devices/Become Author.
States: Saving spinner; Saved toast; Duplicate email validation error.

2. LV-039 Account Deletion & Data Privacy
Purpose: Safe self-service account deletion with explicit consequences and confirmation guard.
Layout: Inside Account Settings; 680px white 14px card with soft red border (#FECACA): H1 "Delete Your Account", impact checklist (revokes sessions/devices, cancels Premium auto-renew, removes library access; anonymized financial audit kept), input (`Type DELETE to confirm`), password/OTP verify, #DC2626 "Permanently Delete Account", "Cancel".
Content: Warning if Author has pending unpaid payouts.
Actions: Confirm delete, cancel, contact Support.
States: Deleting spinner; Wrong keyword error; Super Admin blocked notice.

3. LV-040 Active Devices (3-Device Limit)
Purpose: Manage active reading devices enforcing the 3-device DRM cap.
Layout: Inside Account Settings; meter card ("2 of 3 Active Devices Used" ocean-teal bar); white device cards showing Device Icon, Name ("Chrome · Windows 11" green "Current Device" pill; "Samsung Galaxy A54"), Dhaka BD location, Last Active, outlined red "Revoke Access" pill.
Content: "Revoking immediately logs out that device and clears offline access."
Actions: Revoke remote device, confirm modal, refresh.
States: Loading; 3/3 Limit Reached amber warning; Empty remote devices.

4. LV-101 Abuse & Copyright Takedown Report Form
Purpose: Submit copyright claims, abuse reports, or broken-book reports under LearnVow's 48h SLA. (New screen.)
Layout: Reader header; 680px white 14px card: H1 "Report Issue or Copyright Claim", "48-Hour SLA" pill, pre-filled Target chip (Book/Review/Club), Reason radios (Copyright, Plagiarism, Abuse, Broken File, Typo), Evidence textarea, Reference URL, Good-Faith checkbox, #0F5C73 "Submit Report".
Content: Post-submit tracking ID `#RPT-409`.
Actions: Select reason, add details, submit, return to target.
States: Submitting spinner; Validation error; Duplicate report notice; Confirmation card.

5. LV-051 Become an Author (Application & Pending Status)
Purpose: Apply for the Author add-on role on the exact same Reader account without losing library.
Layout: Reader header; 12-col split: left 4-col 80% Royalty & Same-Account Benefits card ("80% net sales · Monthly bKash from ৳500 · Keep your library"); right 8-col Form (Author/Publisher type, Pen Name, Bio, bKash Number with "Encrypted" lock note, NID upload dropzone, Contract checkbox, #0F5C73 "Submit Application").
Content: Includes Pending Review state ("Keep reading while we review") & Rejected state with Admin reason + Re-Apply.
Actions: Fill form, upload NID, accept contract, submit.
States: Uploading spinner; Pending tracker; Rejected reason; Approved banner ("Open Author Studio →").
```

---

## Reusable Localization & Mobile Prompts (Apply to Any Selected Reader Screens)

### 1. Bengali Desktop (`1440px`)
```text
Follow DESIGN.md ("Quiet Daylight"). Convert the selected 1440px desktop Reader screen(s) to Bengali (/bn) using Noto Serif Bengali for titles and Noto Sans Bengali for UI (1.65 line-height, 2px extra pill padding so Bengali matras never clip). Use formal Bengali "আপনি" everywhere, convert all prices and ratios to Bengali numerals (৳৯৯/মাস, ৳১৫০, ৳৩২০, ২৪০ পৃষ্ঠার ৯৬ পৃষ্ঠায়, ২/৩ ডিভাইস), strictly label balances "অ্যাকাউন্ট ব্যালেন্স" (never "wallet"), and keep strictly zero ads on reader and paid screens. and change the tittle  add "BN" tag in the title
```

### 2. English Mobile (`360px`)
```text
Follow DESIGN.md ("Quiet Daylight"). Adapt the selected Reader screen(s) to 360px mobile web in English (16px margins, >= 44px touch targets, zero horizontal overflow). Use the 56px mobile header + slide-over Reader drawer, collapse 2-column checkout/account layouts into clean single-column cards with sticky bottom submit bars on Checkout/Print/TrxID, convert Order/Ledger/Vocabulary tables into scannable stacked cards, and keep zero ads.and change the tittle  add "mobile" tag in the title  and add "EN" tag in the title
```

### 3. Bengali Mobile (`360px`)
```text
Follow DESIGN.md ("Quiet Daylight"). Adapt the selected Reader screen(s) to 360px mobile web in Bengali (/bn) using Noto Sans Bengali (1.62 line-height), formal "আপনি", and Bengali numerals (৳১৩০, ৳৩২০, ৭ দিন). Enforce 16px margins, >= 44px tap targets, zero horizontal overflow, zero matra clipping, stacked operational cards for tables, and "অ্যাকাউন্ট ব্যালেন্স" terminology.and change the tittle  add "mobile" tag in the title  and add "BN" tag in the title
```

### 3. Bengali Mobile (`360px`)
```text
Follow DESIGN.md ("Quiet Daylight"). Adapt the selected Reader screen(s) to 360px mobile web in Bengali (/bn) using Noto Serif Bengali + Noto Sans Bengali (1.65 UI line-height), formal "আপনি", Bengali numerals (৳৯৯, ৳১৫০, ৳৫০০), and "অ্যাকাউন্ট ব্যালেন্স" (never "wallet"). Enforce 16px side margins, >= 44px tap targets, zero horizontal overflow, zero Bengali matra clipping, and stacked mobile cards for tables.
```
