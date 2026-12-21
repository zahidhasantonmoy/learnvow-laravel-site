# LearnVow Web — Stitch Prompts (`Batch 1A`: Style Lock)

> **Direction:** Direction 2 — **Quiet Daylight** (follow `/stitch-docs/design/web/DESIGN.md`)  
> **Screens:** `LV-001` Home · `LV-002` Book Detail · `LV-003` EPUB Reader Main View · `LV-004` Login  
> **Structure per screen:** **A.** Main Desktop `1440px` (English, `< 3,000` chars) · **B.** Bengali Desktop `1440px` · **C.** English Mobile `360px` · **D.** Bengali Mobile `360px` · **E.** Short Loading / Empty / Error / Role (`Guest`, `Free`, `Premium`) follow-ups.  
> **Hard Rules:** Zero legacy cream/green/amber; formal Bengali `আপনি`; `"Account Balance"` / `"অ্যাকাউন্ট ব্যালেন্স"` (never `"wallet"`); **zero ads in the reader**.

---

## 1. `LV-001` — Home

### A. Main Prompt (Desktop `1440px`, English)
```text
Follow DESIGN.md ("Quiet Daylight" — ice-mist #F6F8FA canvas, white #FFFFFF cards, #EDF2F6 mist inputs, 1px #DCE4EC dividers, 14px radius, #111827 ink, #526071 muted text, #0F5C73 ocean slate-teal primary, #5B6AD0 periwinkle Premium accents, Source Serif 4 titles, Inter UI; zero cream, green, or amber).

Platform: Web Desktop 1440px (centered 1320px 12-col grid, airy whitespace).
Goal: Let readers immediately resume reading, discover Bengali & English ebooks/audiobooks, and compare Free vs LearnVow Premium clearly.
User context: Logged-in Reader · Plan: Free · Status: Active · Locale: English (/).

Layout top to bottom:
1. Sticky Header (72px, #FFFFFF, 1px #DCE4EC bottom border):
   - Left: Fresh LearnVow ocean-teal folded-page emblem + "LearnVow" wordmark.
   - Nav: Home (active ocean-teal underline), Browse, Free Books, Premium, Book Clubs.
   - Center-right: #EDF2F6 pill search input ("Search books, authors, Bangla or English...").
   - Right: "EN | BN" pill toggle (EN active #E6F3F7), notification bell ("2"), avatar menu with full desktop links (My Library, Wishlist, Collections, Reading Stats, Vocabulary, Account Balance, Orders, Print Orders, Support, Profile).
2. Hero Bento Row (12 cols, 24px gap):
   - Left 8 cols — Continue Reading white 14px card: 72x108px cover "Pather Panchali" by Bibhutibhushan Bandyopadhyay, 6px ocean-teal progress bar (40%), "You are on page 96 of 240 (40%) · 8 min left in chapter", filled #0F5C73 pill "Continue Reading".
   - Right 4 cols — LearnVow Premium soft periwinkle (#EEF0FC) 14px card: "7-Day Free Trial" badge, "LearnVow Premium", "৳99/month · Unlimited Premium catalog · Ad-free reading", filled #5B6AD0 pill "Start Free Trial".
3. Category Filter Pills: All (active ocean-teal tint), Fiction, History, Career, Science, Audiobooks, Free Classics.
4. "Trending Now" 5-column book grid (2:3 covers, 10px radius):
   - "Chander Pahar" · Bibhutibhushan Bandyopadhyay · ★ 4.9/5 · Free pill
   - "Digital Marketing Playbook" · Tanvir Ahmed · ★ 4.7/5 · ৳150 (was ৳200, -25%) + "Included in Premium" pill
   - "Shadow and Light" · Nusrat Jahan · ★ 4.8/5 · ৳120 + Audio pill
   - "Dhaka History Chronicles" · Kamrul Hasan · ★ 4.6/5 · ৳180 + "Included in Premium"
   - "Practical Python for Students" · Farhana Rahman · ★ 4.8/5 · Free pill
5. Quiet labeled AdSense banner ("Advertisement") inside a 14px white bordered card (Free/Guest only).
6. "New This Week" & "Free Classics" 5-column rails with "View all →" links.
7. Clean 4-column footer: LearnVow brand, Explore, Royalty Policy & Author Studio, Help & Copyright/Takedown, EN/BN switcher.

Actions: Resume book, start trial, filter categories, search, open book detail, switch EN/BN, open profile menu.
```

### B. Follow-Up — Bengali Desktop (`1440px`)
```text
Follow DESIGN.md. Create a separate 1440px desktop Bengali (/bn) version of LV-001 Home using Noto Serif Bengali for book titles and Noto Sans Bengali for UI with comfortable 1.65 UI line height and generous pill padding. Set "বাংলা" active in the EN | বাংলা switcher. Use formal Bengali "আপনি" and Bengali numerals everywhere: nav (হোম, বই খুঁজুন, ফ্রি বই, প্রিমিয়াম, বুক ক্লাব), Continue Reading ("পথের পাঁচালী — বিভূতিভূষণ বন্দ্যোপাধ্যায়", "আপনি ২৪০ পৃষ্ঠার ৯৬ পৃষ্ঠায় আছেন (৪০%) · অধ্যায়ে আরও ৮ মিনিট বাকি", button "পড়া চালিয়ে যান"), Premium card ("LearnVow Premium — ৳৯৯/মাস · ৭ দিন ফ্রি ট্রায়াল · বিজ্ঞাপনমুক্ত পড়া", button "ফ্রি ট্রায়াল শুরু করুন"), categories (সব, উপন্যাস, ইতিহাস, ক্যারিয়ার, বিজ্ঞান, অডিওবুক, ফ্রি বই), Trending Books ("ট্রেন্ডিং বই": "চাঁদের পাহাড় · ফ্রি", "ডিজিটাল মার্কেটিং গাইড · ৳১৫০ · Premium-এ আছে", "ছায়া ও আলো · ৳১২০ · অডিও"), subtle AdSense slot ("বিজ্ঞাপন"), and profile menu labeled "অ্যাকাউন্ট ব্যালেন্স" (never "wallet").
```

### C. Follow-Up — English Mobile (`360px`)
```text
Follow DESIGN.md. Create a separate 360px mobile web version of LV-001 Home in English (16px horizontal padding, zero horizontal overflow, >= 44px tap targets). Compact 56px top bar with drawer menu icon + LearnVow folded-page logo left, search icon + compact "EN" switcher + bell right. Stack Continue Reading full-width card above a compact single-line periwinkle Premium banner ("Premium ৳99/mo · 7-day free trial" + "Try Free"). Horizontally scrollable category pills, 2-column Trending Books grid (or horizontal peeking cards), compact labeled AdSense card ("Advertisement"), and clean collapsible mobile footer.
```

### D. Follow-Up — Bengali Mobile (`360px`)
```text
Follow DESIGN.md. Create a separate 360px mobile web version of LV-001 Home in Bengali (/bn) with Noto Serif Bengali + Noto Sans Bengali, comfortable 1.65 line height, formal "আপনি", and Bengali numerals (৳৯৯/মাস, ৳১৫০, ২৪০ পৃষ্ঠার ৯৬ পৃষ্ঠায়, ★ ৪.৯/৫). Keep 16px margins, zero text clipping on Bengali matras, zero horizontal overflow, and >= 44px tap targets across top bar, Continue Reading card, Premium strip, scrollable category pills, 2-column book grid, and labeled "বিজ্ঞাপন" AdSense slot.
```

### E. Short State & Role Follow-Ups (`LV-001`)
- **Loading:** `Follow DESIGN.md. Show LV-001 Home in Loading state: soft mist (#EDF2F6) shimmer skeletons for Continue Reading, category pills, and 5-column 2:3 book cards with zero layout shift.`
- **Empty:** `Follow DESIGN.md. Show LV-001 Home for a newly registered Free user with zero reading history: replace Continue Reading with a calm welcome card ("Start your first book on LearnVow") and dual pills ("Explore Free Classics", "Start 7-Day Trial").`
- **Error:** `Follow DESIGN.md. Show LV-001 Home with a catalog fetch error: keep sticky header intact, render a bordered error state ("We could not load the catalog right now") with an ocean-teal "Try Again" pill button.`
- **Role — Guest:** `Follow DESIGN.md. Adapt LV-001 Home for Guest: replace avatar/bell with "Log in" and "Start Free Trial" header pills, replace Continue Reading with an editorial value hero ("Read Bengali & English ebooks anywhere — Free classics or ৳99/month Premium"), keep labeled AdSense banner.`
- **Role — Free Reader:** `Follow DESIGN.md. Standard logged-in Free Reader state shown in Main Prompt A: Continue Reading card, Premium ৳99/month upsell card, and clearly labeled AdSense placement.`
- **Role — Premium Reader:** `Follow DESIGN.md. Adapt LV-001 Home for an active Premium subscriber: completely REMOVE the AdSense banner and Premium upsell card; expand Continue Reading to full width alongside a compact "Premium Active · Ad-Free" status chip and a "Included in Your Premium" curated rail.`

---

## 2. `LV-002` — Book Detail

### A. Main Prompt (Desktop `1440px`, English)
```text
Follow DESIGN.md ("Quiet Daylight" — cool ice-mist #F6F8FA canvas, pure white #FFFFFF cards, soft mist #EDF2F6 strips, 1px #DCE4EC borders, 14px radius, charcoal slate #111827 ink, muted #526071 copy, deep ocean slate-teal #0F5C73 primary, periwinkle #5B6AD0 Premium accents, Source Serif 4 titles, Inter UI; zero cream, forest green, or amber).

Platform: Web Desktop 1440px (centered 1320px 12-column grid).
Goal: Communicate exact book eligibility (Free vs Buy vs Included in Premium), let users read a free sample before buying, compare ebook/audio/print formats, read verified reviews, and check copyright license transparently.
User context: Logged-in Reader · Plan: Free (does not own book yet) · Status: Active · Locale: English (/).

Layout top to bottom:
1. Sticky LearnVow header + subtle breadcrumb trail: Home / Career / Digital Marketing Playbook.
2. Main 2-Column Hero Card (white #FFFFFF, 14px radius, 32px padding, 12-col internal split):
   - Left 4 cols: Elevated 14px 2:3 book cover ("Digital Marketing Playbook") with compact "-25%" red-tinted badge; underneath, 3 quiet outlined pill buttons: "Wishlist", "Share Sample", "Gift Book".
   - Right 8 cols:
     - Eligibility pill row: periwinkle pill "Included in Premium" + mist pill "Audiobook Available" + quiet badge "All Ages".
     - H1 title (`Source Serif 4` 32px): "Digital Marketing Playbook" and subtitle "Practical Growth & Analytics Guide for Bangladesh".
     - Author row: circular avatar + "Tanvir Ahmed" (verified checkmark) + outlined ocean-teal "Follow Author" pill ("1,240 followers").
     - Clean 4-item metadata strip (#EDF2F6, 10px radius): "★ 4.7/5 (128 reviews)" | "216 pages" | "12 chapters" | "EPUB + Audio · Bangla & English".
     - Purchase & Sample Action Box (#F6F8FA, 14px radius, 1px #DCE4EC border): price "৳150" (strikethrough ৳200) · primary filled #0F5C73 pill CTA "Buy Ebook — ৳150" · secondary outlined #0F5C73 pill "Read Free Sample (Chapter 1)" · quiet text button "Listen to 2-min Audio Sample" · soft periwinkle sub-strip ("Or read free with LearnVow Premium · ৳99/month (7-day trial) →").
     - Print Editions strip: "Order Paperback (BD Print-on-Demand — ৳320)" and "Licensed Print-Ready PDF (৳250)".
3. Clean Tab Bar: About (active ocean-teal underline) | Chapters (Ch.1 Free Sample, Ch.2–12 Locked) | Reviews (128).
4. Reviews Block: star distribution bars, "Write a Review" button, 2 verified cards with "Verified Buyer" and "Finished Book" badges + an indented Author Reply card from Tanvir Ahmed.
5. Trust & Transparency row: "View Copyright & License Details" link + subtle "Report an Issue or Copyright Claim" link.
6. "Similar Books" 5-column horizontal grid.

Actions: Buy ebook, read free sample, play audio sample, start Premium, toggle wishlist, gift book, order print/print-PDF, follow author, view license, report issue.
```

### B. Follow-Up — Bengali Desktop (`1440px`)
```text
Follow DESIGN.md. Create a separate 1440px desktop Bengali (/bn) version of LV-002 Book Detail using Noto Serif Bengali for headings/title and Noto Sans Bengali for UI (1.65 line height), formal "আপনি", and Bengali numerals throughout. Translate breadcrumb (হোম / ক্যারিয়ার / ডিজিটাল মার্কেটিং গাইড), pills ("Premium-এ আছে", "অডিওবুক আছে", "সব বয়স"), H1 "ডিজিটাল মার্কেটিং গাইড", author "তানভীর আহমেদ ✓" ("ফলো করুন · ১,২৪০ ফলোয়ার"), metadata ("★ ৪.৭/৫ (১২৮ রিভিউ) · ২১৬ পৃষ্ঠা · ১২ অধ্যায়"), CTAs ("বইটি কিনুন — ৳১৫০", strikethrough ৳২০০, "ফ্রি নমুনা পড়ুন (প্রথম অধ্যায়)", "অডিও নমুনা শুনুন", "অথবা LearnVow Premium ৳৯৯/মাসে পড়ুন"), print links ("ছাপা বই অর্ডার — ৳৩২০", "লাইসেন্সড প্রিন্ট PDF — ৳২৫০"), tabs (বিবরণ, সূচিপত্র, রিভিউ), badges ("যাচাইকৃত ক্রেতা", "বইটি শেষ করেছেন"), and links ("কপিরাইট ও লাইসেন্স তথ্য", "সমস্যা বা কপিরাইট রিপোর্ট করুন").
```

### C. Follow-Up — English Mobile (`360px`)
```text
Follow DESIGN.md. Create a separate 360px mobile web version of LV-002 Book Detail in English (16px padding, zero horizontal overflow, >= 44px tap targets). Compact top bar with Back, Wishlist, Share, and More menu ("Copyright License", "Report"). Centered 148x222px cover hero, eligibility pills, title, author + Follow button, 2x2 metadata mist grid, full-width outlined "Read Free Sample" + "Audio Sample" + "Gift" row, tabs (About / Chapters / Reviews), Print Options card, and a sticky bottom purchase bar (#FFFFFF, 1px top border) showing "৳150" + filled ocean-teal "Buy Now — ৳150" pill.
```

### D. Follow-Up — Bengali Mobile (`360px`)
```text
Follow DESIGN.md. Create a separate 360px mobile web version of LV-002 Book Detail in Bengali (/bn) using Noto Serif Bengali + Noto Sans Bengali, comfortable 1.65 line height, formal "আপনি", and Bengali numerals (৳১৫০, ৳২০০, ★ ৪.৭/৫, ২১৬ পৃষ্ঠা). Keep 16px margins, zero matra clipping, full-width "ফ্রি নমুনা পড়ুন" button, print options card, and sticky bottom bar ("৳১৫০ · বইটি কিনুন") with >= 44px tap targets.
```

### E. Short State & Role Follow-Ups (`LV-002`)
- **Loading:** `Follow DESIGN.md. Show LV-002 Book Detail in Loading state: 2-column mist skeleton with 2:3 cover block left, title/badges/CTA box shimmers right, and 4 text line placeholders below.`
- **Empty (No Reviews):** `Follow DESIGN.md. Show LV-002 Book Detail Reviews tab in Empty state: clean mist card ("No reviews yet — finish the book and share your thoughts") with an outlined "Write a Review" pill.`
- **Error (Author Suspended / Unavailable):** `Follow DESIGN.md. Show LV-002 Book Detail with a calm warning banner (#FEF3C7 / #B45309): "New purchases for this title are temporarily paused. Existing buyers can continue reading from My Library." Buy CTA disabled.`
- **Role — Guest:** `Follow DESIGN.md. Adapt LV-002 Book Detail for Guest: clicking "Buy Ebook — ৳150", "Wishlist", or "Write a Review" shows subtle "Sign in required" context; "Read Free Sample" works immediately without login.`
- **Role — Free Reader:** `Follow DESIGN.md. Standard Free Reader state shown in Main Prompt A: full buy price ৳150, free sample CTA, and periwinkle Premium upsell strip (no ads on paid book detail).`
- **Role — Premium Reader:** `Follow DESIGN.md. Adapt LV-002 Book Detail for an active Premium subscriber (when book is Premium-included): replace Buy/upsell box with a calm ocean-teal primary CTA "Read Now with Premium" + "Listen Audiobook" + secondary subtle link "Buy Forever (৳150)" and "Download Offline".`

---

## 3. `LV-003` — EPUB Reader (Main View)

### A. Main Prompt (Desktop `1440px`, English)
```text
Follow DESIGN.md ("Quiet Daylight" — ultra-calm distraction-free reading instrument, #F6F8FA outer matte, pure white #FFFFFF centered 720px prose page, #DCE4EC 1px chrome hairlines, #111827 ink, #0F5C73 ocean-teal progress bar and active icons, Source Serif 4 reading prose at 19px with 1.75 line-height, Inter chrome UI; STRICTLY ZERO ADS in reader).

Platform: Web Desktop 1440px (centered 720px reading column with generous outer whitespace; also supports Dark #0B1117 and Reader Sepia #F2EAD7 via Aa settings).
Goal: Provide marathon-comfort reading with accurate page-by-page pagination, restored reading position, visible inline highlights, quick dictionary lookup, and clear human-language progress.
User context: Logged-in Reader · Plan: Owned / Premium · Status: Active · Theme shown: Light (#FFFFFF canvas) · Paid book (copy-protected, NO ads).

Layout top to bottom:
1. Slim Auto-Hiding Top Chrome Bar (56px, #FFFFFF, 1px #DCE4EC bottom border):
   - Left: Back arrow + "Library" link, vertical hairline, book title "Pather Panchali" and muted subtitle "Chapter 4 · The Bamboo Grove".
   - Right: 6 quiet icon buttons with clean tooltips (44px hit areas): Table of Contents, In-Book Search, Typography & Theme ("Aa"), Notebook, Bookmark (filled ocean-teal when active), More menu ("Report a typo in book").
2. Centered Reading Canvas (max-w-720px white page resting cleanly on #F6F8FA matte, 48px internal horizontal padding):
   - Subtle left & right translucent circular chevron buttons outside the text column for true page-by-page turning (Prev Page / Next Page).
   - Chapter header in Source Serif 4 Bold (24px): "Chapter 4: The Bamboo Grove".
   - 3 airy paragraphs of literary prose at 19px, line-height 1.78, generous paragraph spacing, crisp dark slate ink (#111827).
   - One sentence cleanly highlighted in Soft Yellow (#FEF08A) with a subtle ocean-teal note indicator dot in the right margin, plus a compact floating white selection popover above a highlighted phrase ("Highlight [4 color dots] · Add Note · Dictionary · Quote Card").
   - Subtle muted 11px per-buyer social-DRM footer inside the bottom of the page: "Licensed to Zahid H. · Order #LV-2026-1042".
3. Slim Bottom Progress Bar (56px, #FFFFFF, 1px #DCE4EC top border):
   - Thin 4px ocean-teal progress track (40%) with accessible circular scrub thumb.
   - Left label: "You are on page 96 of 240 · 8 min left in chapter".
   - Right cluster: tabular "40%" indicator + quiet "Synced ✓" status + compact Light/Sepia/Dark quick-toggle icon.

Actions: Turn page (paginated/scroll), scrub progress bar, select text to highlight/note/lookup/quote-card, toggle bookmark, open TOC/Search/Aa/Notebook, report typo.
```

### B. Follow-Up — Bengali Desktop (`1440px`)
```text
Follow DESIGN.md. Create a separate 1440px desktop Bengali (/bn) version of LV-003 EPUB Reader with Noto Serif Bengali at 19px and generous 1.88 line-height for effortless Bangla reading, and Noto Sans Bengali for chrome UI. Use formal "আপনি" and Bengali numerals: top bar ("লাইব্রেরি", "পথের পাঁচালী · অধ্যায় ৪: বল্লালী বালাই"), 3 paragraphs of natural Bengali literary prose ("অপুর বয়স তখন ছয় বছর... বর্ষার বিকেলে নিশ্চিন্দিপুরের বাঁশবাগানে..."), floating popover ("হাইলাইট · নোট · শব্দার্থ · কোট কার্ড"), social-DRM watermark footer, and bottom progress ("আপনি ২৪০ পৃষ্ঠার ৯৬ নম্বর পৃষ্ঠায় আছেন · এই অধ্যায়ে আরও ৮ মিনিট বাকি", "৪০%", "সিঙ্ক করা হয়েছে ✓"). Strictly zero ads.
```

### C. Follow-Up — English Mobile (`360px`)
```text
Follow DESIGN.md. Create a separate 360px mobile web version of LV-003 EPUB Reader in English (edge-to-edge #FFFFFF reading canvas with 20px side margins, >= 44px tap targets, zero ads). Slim 52px top bar (Back arrow, truncated "Pather Panchali", Search, "Aa", Bookmark, More). Single-column 18px Source Serif 4 prose with 1.75 line-height, 1 soft-yellow highlight, compact floating selection pill above text, subtle DRM line, and 60px bottom bar with ocean-teal progress slider, "Page 96 of 240 · 8m left", and TOC icon.
```

### D. Follow-Up — Bengali Mobile (`360px`)
```text
Follow DESIGN.md. Create a separate 360px mobile web version of LV-003 EPUB Reader in Bengali (/bn) using Noto Serif Bengali 18px with 1.88 line-height and 20px side margins (zero horizontal overflow, zero matra clipping, zero ads). Top bar ("পথের পাঁচালী"), Bangla prose with 1 soft-yellow highlight and compact floating toolbar ("হাইলাইট · নোট · শব্দার্থ"), and bottom progress bar ("২৪০ পৃষ্ঠার ৯৬ পৃষ্ঠায় · ৮ মিনিট বাকি", "৪০%") with TOC icon.
```

### E. Short State & Role Follow-Ups (`LV-003`)
- **Loading:** `Follow DESIGN.md. Show LV-003 EPUB Reader in Loading state: clean top bar with book title, centered soft mist paragraph-line skeletons on the white 720px page, muted caption "Loading chapter...", zero ads.`
- **Empty (Sample Limit Reached):** `Follow DESIGN.md. Show LV-003 EPUB Reader when reaching the end of the 10% free sample: centered 14px white card over #F6F8FA matte ("You have reached the end of the free sample") with ocean-teal "Buy Ebook — ৳150" and periwinkle "Start Premium ৳99/month" pills, zero ads.`
- **Error (3-Device Limit / Expired Access):** `Follow DESIGN.md. Show LV-003 EPUB Reader blocked by the 3-device limit: centered bordered card ("3 active devices reached — remove a device to keep reading") with filled ocean-teal "Manage Devices" button, zero ads.`
- **Role — Guest:** `Follow DESIGN.md. Adapt LV-003 EPUB Reader for Guest reading a free sample: subtle top pill "Free Sample (Ch. 1)", bookmark/highlight icons prompt "Sign in to save notes", sample-end gate after Chapter 1, strictly zero ads.`
- **Role — Free Reader:** `Follow DESIGN.md. Adapt LV-003 EPUB Reader for Free Reader on a free public-domain book: full chapter access, bookmarks/highlights/progress sync active, zero social-DRM watermark (DRM-free by design), strictly zero ads.`
- **Role — Premium Reader:** `Follow DESIGN.md. Adapt LV-003 EPUB Reader for Premium Reader on a Premium-included paid book: full chapters unlocked, subtle "Included in Premium" info in TOC header, copy-protection & social-DRM footer active, strictly zero ads.`

---

## 4. `LV-004` — Login

### A. Main Prompt (Desktop `1440px`, English)
```text
Follow DESIGN.md ("Quiet Daylight" — cool ice-mist #F6F8FA canvas, pure white #FFFFFF 14px card, soft mist #EDF2F6 brand panel, 1px #DCE4EC borders, charcoal slate #111827 ink, muted #526071 copy, deep ocean slate-teal #0F5C73 primary CTA, periwinkle #5B6AD0 accent badge, Source Serif 4 editorial headline, Inter UI; zero cream, forest green, or amber).

Platform: Web Desktop 1440px (centered balanced 2-column split card, max-w-960px, generous whitespace around card).
Goal: Provide fast, calm passwordless Phone + OTP sign-in (default for Bangladesh), optional Email + Password tab, Google Sign-In, and Passkey sign-in under one unified account for all roles.
User context: Guest · Unauthenticated · Locale: English (/) with visible EN | বাংলা switcher.

Layout top to bottom:
1. Minimal Top Bar (72px, transparent over #F6F8FA): Left — fresh LearnVow ocean-teal geometric folded-page emblem + "LearnVow" wordmark. Right — "EN | বাংলা" pill toggle (EN active) + subtle "Back to Browse" text link.
2. Centered Split Card (max-w-960px, #FFFFFF, 14px radius, 1px #DCE4EC border, 2 equal columns):
   - Left Editorial Panel (#EDF2F6 soft mist surface, 44px padding):
     - Subtle periwinkle pill: "One Account · All Devices".
     - Editorial serif headline (`Source Serif 4` 28px): "Quiet reading, crafted for Bengali and English."
     - 3 concise value rows with clean ocean-teal SVG icons:
       1. "Read free classics or unlock LearnVow Premium for ৳99/month"
       2. "Sync reading progress, highlights, and bookmarks across web & Android"
       3. "One account for Readers, Authors, and team roles"
   - Right Form Panel (#FFFFFF, 44px padding):
     - H1 (24px): "Sign in to LearnVow".
     - Soft mist segmented pill switcher: "Phone + OTP" (active white pill with #0F5C73 text) | "Email & Password".
     - Active tab (Phone + OTP): Label "Mobile number (Bangladesh)", 10px outlined input with "+880" prefix and placeholder "017XXXXXXXX", helper copy "We will send a 6-digit verification code via SMS."
     - Full-width 48px filled ocean-teal (#0F5C73) pill CTA: "Send OTP Code".
     - Clean horizontal divider ("Or continue with").
     - Outlined white pill button (44px): Google "G" mark + "Continue with Google".
     - Quiet outlined pill button (44px): Passkey icon + "Sign in with Passkey" (`[MISSING]` planned feature).
     - Footer links inside card: "New to LearnVow? Create an account" (ocean-teal link) + "Forgot password?" note for Email tab.
3. Subtle page footer: "By signing in, you agree to LearnVow Terms & Privacy Policy."

Actions: Request phone OTP, switch to Email+Password tab, continue with Google, use Passkey, switch EN/BN, navigate to Register or Browse.
```

### B. Follow-Up — Bengali Desktop (`1440px`)
```text
Follow DESIGN.md. Create a separate 1440px desktop Bengali (/bn) version of LV-004 Login using Noto Serif Bengali for the left editorial headline and Noto Sans Bengali for UI (1.65 line height), formal "আপনি", and Bengali numerals. Set "বাংলা" active in EN | বাংলা toggle. Translate headline ("বাংলা ও ইংরেজি বইয়ের শান্ত ও আধুনিক পাঠাগার"), value bullets ("৳৯৯/মাসে আনলিমিটেড প্রিমিয়াম বা ফ্রি ক্লাসিক", "ওয়েব ও অ্যান্ড্রয়েডে অগ্রগতি ও নোট সিঙ্ক", "একই অ্যাকাউন্টে পাঠক ও লেখক সুবিধা"), form title "LearnVow-এ লগইন করুন", tabs ("ফোন ও OTP" | "ইমেইল ও পাসওয়ার্ড"), phone label ("মোবাইল নম্বর · +৮৮০", "আপনার ফোনে ৬ সংখ্যার ওটিপি পাঠানো হবে"), primary CTA "ওটিপি পাঠান", "Google দিয়ে লগইন করুন", "পাসকি ব্যবহার করুন", and "অ্যাকাউন্ট নেই? নতুন অ্যাকাউন্ট তৈরি করুন".
```

### C. Follow-Up — English Mobile (`360px`)
```text
Follow DESIGN.md. Create a separate 360px mobile web version of LV-004 Login in English (16px horizontal padding, >= 44px tap targets, zero horizontal overflow). Minimal top bar with LearnVow logo left and "EN | বাংলা" pill right. Hide the desktop left editorial panel to keep the form immediately above the fold inside a clean white 14px bordered card: "Sign in to LearnVow", segmented "Phone + OTP | Email" switch, "+880" phone field, full-width 48px ocean-teal "Send OTP Code" button, Google & Passkey outlined pills, and "Create an account" link below.
```

### D. Follow-Up — Bengali Mobile (`360px`)
```text
Follow DESIGN.md. Create a separate 360px mobile web version of LV-004 Login in Bengali (/bn) using Noto Sans Bengali (1.65 line height), formal "আপনি", and Bengali numerals (+৮৮০, ৬ সংখ্যার ওটিপি). Single centered white 14px card on #F6F8FA canvas with "LearnVow-এ লগইন করুন", "ফোন ও OTP | ইমেইল" tabs, phone field, full-width ocean-teal "ওটিপি পাঠান" CTA, Google & Passkey buttons, and "নতুন অ্যাকাউন্ট তৈরি করুন" link with >= 44px tap targets.
```

### E. Short State & Role Follow-Ups (`LV-004`)
- **Loading:** `Follow DESIGN.md. Show LV-004 Login in Loading state: phone input disabled, filled ocean-teal CTA showing inline spinner + "Sending OTP...", Google and Passkey buttons dimmed.`
- **Empty (Validation Error):** `Follow DESIGN.md. Show LV-004 Login with inline validation after an invalid phone input: #DC2626 input border and clear error text below field ("Enter a valid 11-digit Bangladesh mobile number, e.g. 017XXXXXXXX").`
- **Error (Rate Limit / Suspended):** `Follow DESIGN.md. Show LV-004 Login with a soft red alert banner (#FEE2E2 background, #DC2626 icon/text): "Too many attempts. Please wait 60 seconds before requesting another OTP." (Also show variant for suspended/banned account with Support link.)`
- **Role — Guest:** `Follow DESIGN.md. Default unauthenticated Guest state shown in Main Prompt A (after login, regular accounts enter Reader Home, Print Partners auto-redirect to /print-partner, and Admin/Support/Super Admin enter /admin with optional 2FA challenge).`
- **Role — Free Reader (Already Signed In):** `Follow DESIGN.md. If an already-authenticated Free Reader visits /login, show a clean redirect card ("Signed in as Zahid H. · Reader · Free") with ocean-teal "Go to My Library" CTA and subtle "Switch Account" link.`
- **Role — Premium Reader (Already Signed In):** `Follow DESIGN.md. If an already-authenticated Premium Reader visits /login, show a clean redirect card ("Signed in as Zahid H. · Reader · Premium") with periwinkle Premium badge, ocean-teal "Go to My Library" CTA, and "Switch Account" link.`
