# LearnVow — Batch 1A (Style Lock) Android Stitch Prompts

> **Platform:** Android Material 3 (`360×800` frames, built in `/android-app/learnvow-app`)  
> **Direction:** Direction 3 — **Dhaka Electric** (follow `DESIGN.md`)  
> **Scope:** `LV-001` Home, `LV-002` Book Detail, `LV-003` EPUB Reader Main View, `LV-004` Login.  
> **Android Rules:** AdMob placements on Home/Browse/Free only (never in reader); zero SMS permissions requested; `FLAG_SECURE` screenshot protection on paid reader; payment CTAs cleanly isolatable via `ENABLE_IN_APP_PAYMENT`.  
> **Budget:** Every main prompt covers 1 screen and is strictly under 3,000 characters; Loading, Empty, Error, and Offline states follow as short prompts.

---

## `LV-001` — Android Home

### Main Prompt
```text
Follow DESIGN.md ("Dhaka Electric" — snow #FAFAFF canvas, white #FFFFFF cards, soft lilac #F1EFFA tonal cards, royal violet #6D28D9 primary, coral-rose #E11D62 badges, obsidian plum #181129 ink, Tiro Bangla/Noto Serif Bengali book titles, Anek Bangla/DM Sans UI; zero cream, green, or amber).

Platform: Android Material 3 (360x800 frame, 16dp side margins, 48dp minimum touch targets).
Goal: Immediate reading continuation, crisp Bangla & English book discovery, and clear Free vs Premium value on budget Android screens.
User context: Logged-in Reader · Plan: Free · Status: Active · Locale: Bengali (/bn) with bilingual labels.

Layout top to bottom:
1. M3 Top App Bar (64dp, #FAFAFF): Left — fresh LearnVow folded-V royal-violet emblem with coral spark dot + "LearnVow" wordmark. Right — compact lilac "EN | বাংলা" toggle pill (বাংলা active violet), search icon, notification bell with coral-rose "২" badge.
2. Continue Reading card (20dp soft lilac #F1EFFA card): 56x84dp cover of "পথের পাঁচালী — বিভূতিভূষণ বন্দ্যোপাধ্যায়", rounded violet progress bar, "আপনি ২৪০ পৃষ্ঠার ৯৬ পৃষ্ঠায় আছেন (৪০%)", compact violet pill CTA "পড়া চালিয়ে যান".
3. LearnVow Premium promo banner (20dp solid royal-violet #6D28D9 card, coral-rose "৭ দিন ফ্রি" chip): "LearnVow Premium — ৳৯৯/মাস · বিজ্ঞাপনমুক্ত পড়া", crisp white pill CTA "শুরু করুন" (isolated component for ENABLE_IN_APP_PAYMENT flag).
4. Horizontal M3 Filter Chips: সব (filled violet), উপন্যাস, ইতিহাস, ক্যারিয়ার, অডিওবুক, ফ্রি বই.
5. "ট্রেন্ডিং বই · Trending" horizontal rail (3 visible 2:3 book cards, 12dp rounded covers):
   - "চাঁদের পাহাড়" · বিভূতিভূষণ বন্দ্যোপাধ্যায় · "ফ্রি" badge
   - "ডিজিটাল মার্কেটিং গাইড" · তানভীর আহমেদ · "৳১৫০" (coral "-২৫%") + violet pill "Premium-এ আছে"
   - "ছায়া ও আলো" · নুসরাত জাহান · "৳১২০" + coral pill "অডিও"
6. Clearly labeled subtle AdMob native banner card ("বিজ্ঞাপন · Ad") inside a 16dp bordered white card (shown only for Free/Guest; hidden for Premium).
7. "ফ্রি বই · Free Classics" horizontal rail peek at bottom.
8. M3 Navigation Bar (80dp, #FFFFFF, 1dp #E2DCF5 top divider): হোম (active lilac pill + violet icon), খুঁজুন, লাইব্রেরি, প্রোফাইল.

Actions: Resume book, open Premium, tap category chip, open book detail, open search/notifications, switch EN/BN.
```

### State Follow-Up Prompts (`LV-001`)
- **Loading:** `Follow DESIGN.md. Show LV-001 Android Home (360x800) in Loading state: soft lilac M3 shimmer skeletons for Continue Reading card, filter chips, and 3 horizontal book cards while keeping top/bottom bars visible.`
- **Empty (First-Time User):** `Follow DESIGN.md. Show LV-001 Android Home (360x800) for a new reader with empty reading history: replace Continue Reading with a friendly lilac welcome card ("আপনার প্রথম বই বেছে নিন · Start reading") and a violet "ফ্রি বই দেখুন" pill CTA.`
- **Error:** `Follow DESIGN.md. Show LV-001 Android Home (360x800) in Error state: centered illustration + "বই লোড করা যায়নি — Couldn't refresh home" with a royal-violet "আবার চেষ্টা করুন · Retry" pill button.`
- **Offline:** `Follow DESIGN.md. Show LV-001 Android Home (360x800) in Offline state: compact top banner ("অফলাইন — ডাউনলোড করা বই পড়ুন") with a direct button to Offline Library and dimmed online rails.`

---

## `LV-002` — Android Book Detail

### Main Prompt
```text
Follow DESIGN.md ("Dhaka Electric" — snow #FAFAFF canvas, white #FFFFFF cards, soft lilac #F1EFFA tonal blocks, royal violet #6D28D9 primary, coral-rose #E11D62 badges, obsidian plum #181129 ink, Tiro Bangla/Noto Serif Bengali book titles, Anek Bangla/DM Sans UI; zero cream, green, or amber).

Platform: Android Material 3 (360x800 frame, 16dp margins, sticky bottom action bar, 48dp touch targets).
Goal: Show full book info, ownership vs Premium clarity, free sample access, print options, verified reviews, and copyright link in one scannable mobile flow.
User context: Logged-in Reader · Plan: Free (not owned) · Status: Active · Locale: Bengali + English labels.

Layout top to bottom:
1. M3 Top App Bar (transparent over soft lilac top tint): Back arrow left; Wishlist heart, Share Sample, and More menu ("বই রিপোর্ট করুন · Report", "কপিরাইট লাইসেন্স") right.
2. Centered Book Hero: elevated 16dp cover ("ডিজিটাল মার্কেটিং গাইড", 140x210dp) with coral "-২৫%" badge, eligibility chips underneath: violet "Premium-এ আছে" + coral "অডিও আছে" + "সব বয়স".
3. Title & Author block: "ডিজিটাল মার্কেটিং গাইড" (`Tiro Bangla` 22sp bold), English subtitle "Practical Digital Marketing Playbook", author chip "তানভীর আহমেদ ✓" with compact "ফলো" pill.
4. 4-metric tonal strip (#F1EFFA, 16dp radius): "★ ৪.৭/৫" (১২৮) | "২১৬ পৃষ্ঠা" | "১২ অধ্যায়" | "বাংলা".
5. Quick action row: outlined violet pill "ফ্রি নমুনা পড়ুন (১০%)" + soft lilac icon pill "অডিও নমুনা" + "উপহার দিন".
6. Segmented M3 tabs: বিবরণ (active) | সূচিপত্র | রিভিউ.
7. Active tab content: concise 4-line Bangla description with "আরও পড়ুন", followed by compact Print Options card ("ছাপা বই অর্ডার · ৳৩২০" and "প্রিন্ট PDF · ৳২৫০") and verified-buyer review preview card ("যাচাইকৃত ক্রেতা · বইটি শেষ করেছেন" + author reply preview) + "কপিরাইট ও লাইসেন্স তথ্য" row.
8. Sticky M3 Bottom Purchase Bar (white #FFFFFF, 1dp top border, isolated for ENABLE_IN_APP_PAYMENT): Left — price "৳১৫০" (strikethrough ৳২০০) + subtle "বা Premium ৳৯৯/মাস". Right — bold royal-violet pill CTA "কিনুন — ৳১৫০".

Actions: Buy book, read free sample, play audio sample, gift book, toggle wishlist, follow author, order print, view license, report book.
```

### State Follow-Up Prompts (`LV-002`)
- **Loading:** `Follow DESIGN.md. Show LV-002 Android Book Detail (360x800) in Loading state: centered 2:3 cover shimmer, 4-metric bar skeleton, text line skeletons, and disabled shimmer CTA in bottom bar.`
- **Empty (No Reviews):** `Follow DESIGN.md. Show LV-002 Android Book Detail on the Reviews tab with 0 reviews: soft lilac empty card ("এখনো কোনো রিভিউ নেই — প্রথম রিভিউ লিখুন") with outlined "রিভিউ লিখুন" pill.`
- **Error (Author Suspended):** `Follow DESIGN.md. Show LV-002 Android Book Detail with a warning banner ("নতুন বিক্রি সাময়িকভাবে বন্ধ; আগের ক্রেতারা পড়তে পারবেন") and disabled Buy button in bottom bar.`
- **Offline:** `Follow DESIGN.md. Show LV-002 Android Book Detail offline: cached overview shown with subtle offline pill and "অফলাইনে কেনা যাবে না" message in sticky bottom bar.`

---

## `LV-003` — Android EPUB Reader (Main View)

### Main Prompt
```text
Follow DESIGN.md ("Dhaka Electric" — ultra-clean reading canvas, royal violet #6D28D9 progress & active icons, coral-rose #E11D62 highlight/note cue, Tiro Bangla / Noto Serif Bengali prose at 19sp with 1.8 line-height; zero ads in reader).

Platform: Android Material 3 (360x800 frame, edge-to-edge reading canvas with tap-to-toggle chrome bars, 48dp touch targets).
Goal: Deliver an eye-friendly, responsive Bengali & English mobile EPUB reader with restored CFI position, visual selection highlights, copy/screenshot protection, and clear human-language progress.
User context: Logged-in Reader · Plan: Owned/Premium · Status: Active · Theme shown: Light (#FFFFFF canvas; also supports Dark #0E0A18 & Sepia #F3ECDC) · Paid book (FLAG_SECURE screenshot-protected, NO ads).

Layout top to bottom:
1. Translucent M3 Top Reader Bar (56dp, #FFFFFF 95% alpha, 1dp #E2DCF5 bottom border):
   - Left: Back arrow + single-line title "পথের পাঁচালী" with muted subtitle "অধ্যায় ৪ · বল্লালী বালাই".
   - Right: 4 crisp icons (48dp targets): Search, "Aa" Settings, Bookmark (filled royal violet), More ("নোটবুক", "ভুল জানান").
2. Edge-to-edge reading canvas (#FFFFFF, 20dp side margins):
   - Chapter title in `Tiro Bangla` 21sp Bold: "অধ্যায় ৪: বল্লালী বালাই".
   - 3 crisp Bengali prose paragraphs ("অপুর বয়স তখন ছয় বছর... বর্ষার বিকেলে নিশ্চিন্দিপুরের বাঁশবাগানে...") in `Noto Serif Bengali` 19sp, line-height `1.85`, comfortable paragraph spacing.
   - 1 sentence visually highlighted in Soft Yellow (`#FEF08A`) with a tiny violet note indicator dot; floating compact M3 pill toolbar above a selected word showing 4 color dots + "নোট" + "শব্দার্থ" + "কোট কার্ড".
   - Subtle bottom-of-page social-DRM watermark (10sp muted): "Licensed to Zahid H. · #LV-1042".
3. Bottom Reader Chrome Bar (84dp, #FFFFFF, 1dp top border):
   - Rounded royal-violet progress slider (`40%`) with subtle chapter ticks.
   - Human-language progress row: "২৪০ পৃষ্ঠার ৯৬ পৃষ্ঠায় · ৮ মিনিট বাকি" left, "৪০%" tabular pill right.
   - Compact bottom utility row (3 icons, 48dp targets): TOC drawer icon ("সূচিপত্র"), Theme quick-cycle (Light/Sepia/Dark), TTS Read-Aloud speaker icon.

Actions: Swipe/tap edges to turn page, scrub progress bar, tap center to hide/show chrome, select text to highlight/define/note, toggle bookmark, open TOC/Settings/TTS.
```

### State Follow-Up Prompts (`LV-003`)
- **Loading:** `Follow DESIGN.md. Show LV-003 Android EPUB Reader (360x800) in Loading state: clean white canvas with centered violet circular progress indicator and muted Bangla/English text "অধ্যায় প্রস্তুত হচ্ছে... Loading chapter".`
- **Empty (Sample Limit Reached):** `Follow DESIGN.md. Show LV-003 Android EPUB Reader at the end of a 10% free sample: centered 20dp lilac paywall card ("ফ্রি নমুনা শেষ · Continue Reading") with violet "বইটি কিনুন — ৳১৫০" and outlined "Premium ৳৯৯/মাস" buttons.`
- **Error (3-Device Limit Reached):** `Follow DESIGN.md. Show LV-003 Android EPUB Reader blocked by 3-device limit: centered error sheet ("সর্বোচ্চ ৩টি ডিভাইস সক্রিয় আছে") with a royal-violet "ডিভাইস সরান · Manage Devices" button.`
- **Offline:** `Follow DESIGN.md. Show LV-003 Android EPUB Reader in Offline mode: downloaded chapter renders cleanly, subtle lilac chip "অফলাইন · Offline" in top bar, bottom caption "অনলাইনে এলে অগ্রগতি সিঙ্ক হবে".`

---

## `LV-004` — Android Login

### Main Prompt
```text
Follow DESIGN.md ("Dhaka Electric" — snow #FAFAFF canvas, white #FFFFFF cards, soft lilac #F1EFFA tonal container, royal violet #6D28D9 primary CTA, coral-rose #E11D62 spark dot, obsidian plum #181129 ink, Anek Bangla/DM Sans UI; zero cream, green, or amber).

Platform: Android Material 3 (360x800 frame, 16dp side margins, keyboard-safe vertical layout, 48dp touch targets; ZERO SMS permissions requested).
Goal: Effortless mobile-first Phone + OTP sign-in (primary), optional Email + Password tab, Google Sign-In, and Passkey/Biometric entry.
User context: Guest · Unauthenticated · Locale: Top-right EN | বাংলা switcher (BN primary with English labels).

Layout top to bottom:
1. Top bar: compact "EN | বাংলা" lilac toggle pill right; subtle "গেস্ট হিসেবে দেখুন · Browse as Guest" text button left.
2. Brand header block (centered, generous breathing room): fresh LearnVow folded-V royal-violet emblem with coral spark dot (48dp), "LearnVow" bold wordmark, tagline "শেখার অঙ্গীকার".
3. Main M3 form card (20dp white #FFFFFF card, 1dp #E2DCF5 border, 20dp internal padding):
   - Title: "লগইন করুন · Welcome back".
   - M3 Segmented Pill Switch: "ফোন ও OTP" (active royal violet) | "ইমেইল".
   - Phone input (14dp rounded outlined M3 TextField): fixed "+৮৮০" Bangladesh flag/code prefix, placeholder "017XXXXXXXX", helper text "৬ সংখ্যার ওটিপি এসএমএস-এ পাঠানো হবে".
   - Full-width 52dp royal-violet pill CTA: "ওটিপি পাঠান · Send OTP".
4. Clean horizontal divider: "অথবা · Or".
5. Social & Passkey buttons (full-width 48dp outlined white pills, 12dp gap):
   - Google "G" icon + "Google দিয়ে লগইন করুন"
   - Passkey / Biometric icon + "পাসকি ব্যবহার করুন · Passkey" (`[MISSING]` planned feature)
6. Bottom helper row: "নতুন ব্যবহারকারী?" + bold violet text link "অ্যাকাউন্ট তৈরি করুন · Register".
7. Compact footer: "একই অ্যাকাউন্টে পাঠক, লেখক ও স্টাফ অ্যাক্সেস · Terms & Privacy".

Actions: Request OTP, switch to Email+Password tab, continue with Google, sign in with Passkey, browse as Guest, go to Register, toggle EN/BN.
```

### State Follow-Up Prompts (`LV-004`)
- **Loading:** `Follow DESIGN.md. Show LV-004 Android Login (360x800) in Loading state: phone input disabled, royal-violet pill CTA displaying white Material spinner + "ওটিপি পাঠানো হচ্ছে...", Google/Passkey buttons disabled.`
- **Empty (Invalid Phone Validation):** `Follow DESIGN.md. Show LV-004 Android Login (360x800) with inline error on phone field: #DC2626 outline and helper text "সঠিক ১১ সংখ্যার নম্বর দিন (017XXXXXXXX)".`
- **Error (OTP Cooldown / Banned Account):** `Follow DESIGN.md. Show LV-004 Android Login (360x800) with a compact #FEE2E2 error banner above the CTA: "অনুগ্রহ করে ৬০ সেকেন্ড অপেক্ষা করুন · Try again in 60s" (with Support link if account suspended).`
- **Offline:** `Follow DESIGN.md. Show LV-004 Android Login (360x800) offline: soft warning strip at top ("ইন্টারনেট সংযোগ নেই · No internet connection") with Send OTP disabled and "গেস্ট হিসেবে অফলাইন তথ্য দেখুন" fallback.`
