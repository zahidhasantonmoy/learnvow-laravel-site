# LearnVow — Batch 1A (Style Lock) Web Stitch Prompts

> **Platform:** Responsive Web (`360px` mobile to `1440px` desktop, designed at `1280×800` desktop + `360px` mobile adaptation)  
> **Direction:** Direction 3 — **Dhaka Electric** (follow `DESIGN.md`)  
> **Scope:** `LV-001` Home, `LV-002` Book Detail, `LV-003` EPUB Reader Main View, `LV-004` Login.  
> **Budget:** Every main prompt covers 1 screen and is strictly under 3,000 characters; Loading, Empty, Error, and Offline states follow as short prompts.

---

## `LV-001` — Web Home

### Main Prompt
```text
Follow DESIGN.md ("Dhaka Electric" — snow #FAFAFF canvas, white #FFFFFF cards, soft lilac #F1EFFA tonal blocks, royal violet #6D28D9 primary, coral-rose #E11D62 badges, obsidian plum #181129 ink, Tiro Bangla/Noto Serif Bengali titles, Anek Bangla/DM Sans UI; zero cream, green, or amber).

Platform: Responsive Web (1280px desktop layout, cleanly stacking down to 360px mobile).
Goal: Help Bangladeshi readers discover Bengali and English ebooks/audiobooks, resume reading immediately, and explore LearnVow Premium.
User context: Logged-in Reader · Plan: Free · Status: Active · Locale: Bilingual toggle shown (BN active /bn with EN preview labels).

Layout top to bottom:
1. Sticky top header (white #FFFFFF, 1px #E2DCF5 bottom border): Left — fresh LearnVow violet folded-V emblem with coral spark dot + "LearnVow" wordmark ("শেখার অঙ্গীকার"). Center — nav links (হোম, বই খুঁজুন, ফ্রি বই, প্রিমিয়াম, বুক ক্লাব) + rounded lilac search bar ("বই বা লেখক খুঁজুন / Search books..."). Right — "EN | বাংলা" pill switcher (বাংলা active), notification bell with coral "২" badge, profile avatar menu showing full desktop links (লাইব্রেরি, উইশলিস্ট, কালেকশন, অ্যাকাউন্ট ব্যালেন্স, প্রিন্ট অর্ডার, সাপোর্ট).
2. Hero split strip (12-col): Left 8 cols — Continue Reading soft lilac 20px card with "পথের পাঁচালী — বিভূতিভূষণ বন্দ্যোপাধ্যায়" cover, violet progress bar, "আপনি ২৪০ পৃষ্ঠার ৯৬ পৃষ্ঠায় আছেন (৪০%)", violet pill CTA "পড়া চালিয়ে যান". Right 4 cols — solid royal-violet LearnVow Premium card ("LearnVow Premium — ৳৯৯/মাস · ৭ দিন ফ্রি ট্রায়াল · বিজ্ঞাপনমুক্ত", coral "৭ দিন ফ্রি" pill, white CTA "ট্রায়াল শুরু করুন").
3. Category pill rail: সব (active violet), উপন্যাস, ইতিহাস, ক্যারিয়ার, বিজ্ঞান, অডিওবুক, ফ্রি বই.
4. "ট্রেন্ডিং বই · Trending Now" 4-column book grid (2:3 covers, 12px radius):
   - "চাঁদের পাহাড়" · বিভূতিভূষণ বন্দ্যোপাধ্যায় · ★ ৪.৯/৫ · pill "ফ্রি"
   - "ডিজিটাল মার্কেটিং গাইড" · তানভীর আহমেদ · ★ ৪.৭/৫ · "৳১৫০" (strikethrough ৳২০০, coral "-২৫%") + violet pill "Premium-এ আছে"
   - "ছায়া ও আলো" · নুসরাত জাহান · ★ ৪.৮/৫ · "৳১২০" + coral pill "অডিও"
   - "Atomic Habits (Bangla Companion)" · Rafiqul Islam · ★ ৪.৬/৫ · "৳১৮০"
5. Cleanly labeled AdSense horizontal banner ("বিজ্ঞাপন · Advertisement") inside a 16px bordered white card (shown only for Free/Guest; hidden for Premium).
6. "নতুন প্রকাশিত" (New This Week) + "ফ্রি বই সংগ্রহ" (Free Classics) 4-column rails with "সব দেখুন" link.
7. Clean multi-column footer: LearnVow brand, About, Royalty Policy, Help/FAQs, Copyright/Takedown, Contact, Language switcher.

Actions: Resume reading, start 7-day trial, filter category, search, open book detail, switch EN/BN.
```

### State Follow-Up Prompts (`LV-001`)
- **Loading:** `Follow DESIGN.md. Show LV-001 Web Home in Loading state: soft lilac shimmer skeletons for the Continue Reading hero card, category pills, and 4-column book cards with fixed 2:3 aspect ratio (zero layout shift).`
- **Empty (New User):** `Follow DESIGN.md. Show LV-001 Web Home for a Guest / first-time reader with no reading history: replace the Continue Reading card with a welcoming lilac hero ("বাংলা ও ইংরেজি ইবুক ও অডিওবুকের জগতে স্বাগতম — Welcome to LearnVow") and dual CTAs ("ফ্রি বই পড়ুন", "৭ দিন ফ্রি ট্রায়াল").`
- **Error:** `Follow DESIGN.md. Show LV-001 Web Home with a catalog load error: keep top navigation intact, display a clean bordered error card ("বইয়ের তালিকা লোড করা যায়নি — Could not load catalog") with a royal-violet "আবার চেষ্টা করুন · Retry" pill button.`
- **Offline:** `Follow DESIGN.md. Show LV-001 Web Home with a slim top offline strip ("আপনি অফলাইনে আছেন — সংরক্ষিত বই পড়তে অফলাইন লাইব্রেরিতে যান") and a quick link button to Offline Library.`

---

## `LV-002` — Web Book Detail

### Main Prompt
```text
Follow DESIGN.md ("Dhaka Electric" — snow #FAFAFF canvas, white #FFFFFF cards, soft lilac #F1EFFA tonal blocks, royal violet #6D28D9 primary, coral-rose #E11D62 accents, obsidian plum #181129 ink, Tiro Bangla/Noto Serif Bengali book titles, Anek Bangla/DM Sans UI; zero cream, green, or amber).

Platform: Responsive Web (1280px desktop 2-column hero, collapsing cleanly to 360px single-column mobile with sticky bottom buy bar).
Goal: Give readers full book metadata, clear ownership vs Premium eligibility, free sample reading, print choices, verified reviews, and copyright transparency.
User context: Logged-in Reader · Plan: Free (does not own book yet) · Status: Active · Locale: Bilingual BN/EN.

Layout top to bottom:
1. Breadcrumb bar: হোম / ক্যারিয়ার / ডিজিটাল মার্কেটিং গাইড.
2. Main 2-column Hero (12-col):
   - Left (4 cols): Elevated 16px book cover ("ডিজিটাল মার্কেটিং গাইড") with coral "-২৫%" discount badge + subtle action row underneath: Wishlist heart ("উইশলিস্ট"), Share Sample Link/QR ("নমুনা শেয়ার"), Gift Book ("উপহার দিন").
   - Right (8 cols):
     - Clear eligibility pills: violet pill "Premium-এ আছে · Included in Premium" + coral pill "অডিওবুক আছে · Audio Available" + age rating "সব বয়স".
     - H1 title: "ডিজিটাল মার্কেটিং গাইড" and English subtitle "Practical Digital Marketing Playbook".
     - Author row: avatar + "তানভীর আহমেদ" (verified author badge) + outlined "ফলো করুন · Follow" pill.
     - Rating & stats strip: "★ ৪.৭/৫ (১২৮ রিভিউ)" · "২১৬ পৃষ্ঠা" · "১২ অধ্যায়" · "বাংলা" · "EPUB + অডিও".
     - Pricing & primary CTA card (soft lilac #F1EFFA 20px box): price "৳১৫০" (strikethrough ৳২০০) · primary royal-violet pill CTA "বইটি কিনুন — ৳১৫০" · secondary outlined violet pill "ফ্রি নমুনা পড়ুন (প্রথম অধ্যায়)" · inline Premium upsell row ("অথবা LearnVow Premium ৳৯৯/মাসে বিনামূল্যে পড়ুন →").
     - Compact Print options strip: "ছাপা বই অর্ডার (BD POD — ৳৩২০)" and "লাইসেন্সড প্রিন্ট PDF (৳২৫০)" links.
3. Tabbed content section: "বিবরণ (About)", "সূচিপত্র (Chapters — Ch.1 Free Sample, Ch.2–12 Locked)", "রিভিউ (Reviews)".
4. Reviews section: rating breakdown bars, "রিভিউ লিখুন" button, 2 realistic cards with "যাচাইকৃত ক্রেতা · Verified Buyer" & "বইটি শেষ করেছেন" badges, plus an indented Author Reply card from তানভীর আহমেদ.
5. Trust & transparency footer strip inside detail page: "কপিরাইট ও লাইসেন্স তথ্য দেখুন" link (`/license`) + subtle "সমস্যা বা কপিরাইট রিপোর্ট করুন" link (`[MISSING]` user report trigger).
6. "একই ধরনের বই · Similar Books" 4-column horizontal rail.

Actions: Buy book, read free sample, listen audio sample, start Premium, toggle wishlist, gift book, order print, follow author, view license, report issue.
```

### State Follow-Up Prompts (`LV-002`)
- **Loading:** `Follow DESIGN.md. Show LV-002 Web Book Detail in Loading state: 2-column skeleton with 2:3 cover shimmer left, title/badges/CTA box shimmers right, and 3 text-line placeholders below.`
- **Empty (No Reviews Yet):** `Follow DESIGN.md. Show LV-002 Web Book Detail Reviews tab in Empty state: friendly lilac card ("এখনো কোনো রিভিউ নেই — বইটি পড়ে প্রথম রিভিউ দিন · Be the first to review") with outlined "রিভিউ লিখুন" button.`
- **Error (404 / Suspended Author):** `Follow DESIGN.md. Show LV-002 Web Book Detail with an author-suspended notice banner ("এই বইটির নতুন বিক্রি সাময়িকভাবে বন্ধ আছে; আগের ক্রেতারা লাইব্রেরি থেকে পড়তে পারবেন") with Buy CTA disabled and Library link active.`
- **Offline:** `Follow DESIGN.md. Show LV-002 Web Book Detail offline state: cached metadata visible with a top offline bar and disabled Purchase CTA ("কেনাকাটার জন্য ইন্টারনেট সংযোগ প্রয়োজন").`

---

## `LV-003` — Web EPUB Reader (Main View)

### Main Prompt
```text
Follow DESIGN.md ("Dhaka Electric" — distraction-free reading canvas, royal violet #6D28D9 active progress & bookmark accents, coral-rose #E11D62 streak/highlight indicator, Tiro Bangla / Noto Serif Bengali prose at 19px with 1.8 line-height; zero ads in reader).

Platform: Responsive Web (1280px desktop centered reading column max 68ch, scaling cleanly to 360px mobile edge-to-edge).
Goal: Provide a serene, high-craft Bengali & English EPUB reading experience with full pagination, restored CFI position, visual text highlights, and zero visual clutter.
User context: Logged-in Reader · Plan: Owned/Premium · Status: Active · Theme shown: Light (#FFFFFF reading canvas; also note Sepia #F3ECDC & Dark #0E0A18 support) · Paid book (copy-protected, NO ads).

Layout top to bottom:
1. Slim auto-hiding top chrome bar (white #FFFFFF, 1px #E2DCF5 border, 56px height):
   - Left: Back arrow ("লাইব্রেরি") + truncated book title "পথের পাঁচালী" and chapter subtitle "অধ্যায় ৪ · বল্লালী বালাই".
   - Right: 5 crisp SVG icon buttons with tooltips (44px tap targets): TOC list, In-book Search, Typography Settings ("Aa"), Notebook/Highlights, Bookmark toggle (filled violet when active), plus overflow ("ভুল জানান · Report typo").
2. Centered reading prose canvas (`max-w-[680px]` centered on snow `#FAFAFF` outer matte, `#FFFFFF` inner reading sheet):
   - Chapter heading in `Tiro Bangla` Bold: "অধ্যায় ৪: বল্লালী বালাই".
   - 3 crisp paragraphs of realistic Bengali literary prose ("অপুর বয়স তখন ছয় বছর... বর্ষার বিকেলে নিশ্চিন্দিপুরের বাঁশবাগানে...") plus 1 bilingual English footnote quote, rendered at `19px`, line-height `1.85`, comfortable `32px` padding.
   - Show 1 clean visual highlight in Soft Yellow (`#FEF08A`) on a sentence with a tiny subtle violet note badge in the right margin (fixing the broken invisible-highlight defect) and an unobtrusive selection popover prototype ("হাইলাইট · নোট · শব্দার্থ · কোট কার্ড").
   - Left and right subtle translucent hover arrows on desktop for page-turn (`Prev Page` / `Next Page`, fixing the broken chapter-skip bug).
3. Slim bottom progress footer (56px height, white #FFFFFF, 1px top border):
   - Rounded royal-violet progress track (`40%`) with draggable scrub thumb.
   - Human-language Bengali progress text: "আপনি ২৪০ পৃষ্ঠার ৯৬ নম্বর পৃষ্ঠায় আছেন · এই অধ্যায়ে আরও ৮ মিনিট বাকি" and compact "৪০%" tabular badge + "সিঙ্ক করা হয়েছে ✓" subtle sync indicator.
   - Subtle per-buyer social-DRM footer watermark line (muted 11px): "Licensed to Zahid H. · Order #LV-2026-1042".

Actions: Turn page (paginated/scroll), jump via progress scrubber, toggle bookmark, open TOC/Search/Aa/Notebook, tap word for dictionary, highlight/note selection.
```

### State Follow-Up Prompts (`LV-003`)
- **Loading:** `Follow DESIGN.md. Show LV-003 Web EPUB Reader in Loading state: clean top bar with book title, centered animated paragraph line skeletons on white reading canvas, and muted "অধ্যায় লোড হচ্ছে... Loading chapter" text.`
- **Empty (Sample Boundary Reached):** `Follow DESIGN.md. Show LV-003 Web EPUB Reader when a Guest/Free user finishes the 10% free sample: clean centered lilac paywall card ("ফ্রি নমুনা এখানেই শেষ · Sample Ended") with dual CTAs ("বইটি কিনুন — ৳১৫০", "LearnVow Premium ৳৯৯/মাস").`
- **Error (3-Device Limit / Expired Session):** `Follow DESIGN.md. Show LV-003 Web EPUB Reader blocked by the 3-device limit: centered error card ("সর্বোচ্চ ৩টি ডিভাইস সক্রিয় আছে — Device Limit Reached") with royal-violet CTA "ডিভাইস পরিচালনা করুন · Manage Devices".`
- **Offline:** `Follow DESIGN.md. Show LV-003 Web EPUB Reader reading a cached offline book: subtle top pill "অফলাইন মোড · Offline" in lilac, prose fully readable, footer note "অনলাইনে এলে অগ্রগতি সিঙ্ক হবে".`

---

## `LV-004` — Web Login

### Main Prompt
```text
Follow DESIGN.md ("Dhaka Electric" — snow #FAFAFF canvas, white #FFFFFF elevated 20px card, soft lilac #F1EFFA panel, royal violet #6D28D9 primary CTA, coral-rose #E11D62 accent dot, obsidian plum #181129 ink, Anek Bangla/DM Sans UI; zero cream, green, or amber).

Platform: Responsive Web (1280px split 2-column centered layout; stacks cleanly to a single centered card on 360px mobile).
Goal: Fast, trustworthy passwordless Phone + OTP login (primary for Bangladesh), optional Email + Password tab, Google Sign-In, and Passkey entry.
User context: Guest · Unauthenticated · Locale: EN/BN switcher at top-right (showing BN primary with EN labels).

Layout:
1. Minimal top header: Fresh LearnVow emblem + wordmark left; "EN | বাংলা" pill toggle right.
2. Centered split container (`max-w-[960px]`, 20px rounded card, `1px #E2DCF5` border):
   - Left editorial brand panel (desktop only, soft lilac #F1EFFA with subtle geometric open-book line illustration): fresh LearnVow logo lockup, headline "আপনার পরবর্তী প্রিয় বই অপেক্ষা করছে", English subline "Read & listen anywhere — one account for Web & Android", 3 crisp bullet badges ("৳৯৯/মাসে আনলিমিটেড প্রিমিয়াম", "অফলাইন রিডার ও বাংলা ফন্ট", "একই অ্যাকাউন্টে পাঠক ও লেখক").
   - Right form panel (white #FFFFFF, generous 32px padding):
     - Heading: "লগইন করুন · Sign in to LearnVow".
     - Segmented pill tabs: "ফোন ও OTP" (active royal violet) | "ইমেইল ও পাসওয়ার্ড".
     - Active tab (Phone + OTP): Bangladeshi phone field with "+৮৮০" fixed prefix ("017XXXXXXXX"), helper text "আপনার ফোনে ৬ সংখ্যার ওটিপি পাঠানো হবে", full-width royal-violet pill CTA "ওটিপি পাঠান · Send OTP".
     - Subtle divider ("অথবা · Or continue with").
     - Outlined white pill button: Google "G" icon + "Google দিয়ে লগইন করুন".
     - Secondary subtle button: Passkey fingerprint icon + "পাসকি ব্যবহার করুন · Sign in with Passkey" (`[MISSING]` planned feature).
     - Bottom link row: "অ্যাকাউন্ট নেই? নতুন অ্যাকাউন্ট তৈরি করুন" (links to Register) + "পাসওয়ার্ড ভুলে গেছেন?" (visible in Email tab).
3. Footer trust note: "লগইন করলে আপনার শর্তাবলি ও গোপনীয়তা নীতিতে সম্মতি থাকবে।"

Actions: Request phone OTP, switch to Email+Password tab, sign in with Google, sign in with Passkey, switch EN/BN, navigate to Register.
```

### State Follow-Up Prompts (`LV-004`)
- **Loading:** `Follow DESIGN.md. Show LV-004 Web Login in Loading state: phone input disabled, royal-violet CTA showing inline spinner and "ওটিপি পাঠানো হচ্ছে... Sending OTP", Google/Passkey buttons muted.`
- **Empty (Validation Needed):** `Follow DESIGN.md. Show LV-004 Web Login with inline field validation after submitting an invalid phone number: red #DC2626 border on phone input and clear message "সঠিক ১১ সংখ্যার বাংলাদেশি মোবাইল নম্বর দিন (যেমন 017XXXXXXXX)".`
- **Error (Rate-Limited / Suspended Account):** `Follow DESIGN.md. Show LV-004 Web Login with an error alert box (#FEE2E2 background, #DC2626 icon/text): "অনেকবার চেষ্টা করা হয়েছে — ৬০ সেকেন্ড পর আবার চেষ্টা করুন" (and a variant note for suspended/banned account with Support link).`
- **Offline:** `Follow DESIGN.md. Show LV-004 Web Login offline state: compact warning banner above form ("ইন্টারনেট সংযোগ নেই — লগইন করতে অনলাইন হোন") with disabled Send OTP button.`
