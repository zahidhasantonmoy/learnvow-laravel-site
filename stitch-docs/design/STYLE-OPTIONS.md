# LearnVow — Fresh Visual Style Options (`STYLE-OPTIONS.md`)

> **Fresh Design Guarantee:** All 3 directions below are built from zero. **None** reuse the legacy cream (`#FDF8EE`), forest green (`#1B5E3B`), or amber (`#D97706`) palette, and all 3 are clearly distinct from each other in hue, typography, geometry, and brand feel.
> **Shared Rules Across All 3 Directions:**
> - **Brand Name & Logo:** Fresh LearnVow wordmark + minimal emblem designed from zero (pairing `LearnVow` + `শেখার অঙ্গীকার`).
> - **Bilingual First-Class:** Native Bengali + English font stacks with generous Bangla line-height (`1.65–1.8`) and WCAG AA (`>= 4.5:1`) contrast.
> - **3 Themes Supported:** Light, Dark, and **Reader Sepia** (Sepia applies *only* inside the reading canvas as an opt-in eye-comfort theme).
> - **Android Ads:** AdMob native banner placement on Home/Browse/Free screens for non-Premium users (**never** inside the reader without approval).

---

## Side-by-Side Comparison

| Dimension | Direction 1: Crimson Ink & Porcelain | Direction 2: Quiet Daylight | Direction 3: Dhaka Electric |
|---|---|---|---|
| **Mood** | Modern Literary Press (Criterion / Dhaka bookshop craft) | Minimalist Focus Studio (Nordic-tech calm clarity) | Expressive Contemporary Consumer App (Mobile-first energy) |
| **Light Canvas** | Cool Porcelain `#F7F7F9` + Pure White `#FFFFFF` | Ice Mist `#F6F8FA` + White `#FFFFFF` | Crisp Snow `#FAFAFF` + Soft Lilac `#F1EFFA` |
| **Primary Ink** | Carbon Black `#141418` | Charcoal Slate `#111827` | Obsidian Plum `#181129` |
| **Primary Accent** | Literary Crimson `#B91C3C` (Dark: `#F4728A`) | Deep Ocean Slate-Teal `#0F5C73` (Dark: `#56C2DE`) | Royal Violet `#6D28D9` (Dark: `#C4B5FD`) |
| **Secondary Accent** | Cool Steel Indigo `#3B4D7A` | Muted Periwinkle `#5B6AD0` | Vibrant Coral-Rose `#E11D62` (Dark: `#FB7185`) |
| **Reader Sepia** | Warm Parchment `#F4ECD8` / Ink `#2B2318` | Soft Sandstone `#F2EAD7` / Ink `#24211B` | Muted Sand `#F3ECDC` / Ink `#261F2E` |
| **Typography (BN + EN)** | Display/Reading: `Noto Serif Bengali` + `Literata`<br>UI: `Hind Siliguri` + `Plus Jakarta Sans` | Reading: `Noto Serif Bengali` + `Source Serif 4`<br>UI: `Noto Sans Bengali` + `Inter` | Reading: `Tiro Bangla` + `Noto Serif Bengali`<br>UI: `Anek Bangla` + `DM Sans` |
| **Geometry & Depth** | Crisp `1px` hairline borders, `8px` cards, flat editorial discipline | Airy whitespace, `14px` soft cards, subtle `1px` mist dividers, pill chips | Expressive Material 3 `20px` rounded tonal cards, bold icon pills, high contrast on budget LCDs |
| **Fresh Logo Concept** | Open-book serif monogram `LV` with crimson bookmark ribbon cut | Geometric folded-page mark in ocean-teal + clean humanist wordmark | Rounded ribbon-vow emblem (`V` folded from two pages) in royal violet + coral dot |
| **Best For** | Premium bookish authority & editorial trust | Marathon distraction-free reading & low eye fatigue | Youthful BD mobile discovery, streaks & social reading |

---

## Direction 1 — "Crimson Ink & Porcelain" (Modern Literary Press)

- **Visual DNA:** Unmistakably book-first without looking vintage or beige. Cool porcelain backgrounds let colorful Bengali book covers pop like prints in a gallery, anchored by carbon-black editorial typography and disciplined literary crimson actions.
- **Light Tokens:** Background `#F7F7F9`, Surface `#FFFFFF`, Border `#E4E4E9`, Text `#141418`, Muted `#5A5A68`, Primary `#B91C3C`, On-Primary `#FFFFFF`, Secondary `#3B4D7A`.
- **Dark Tokens:** Background `#0E0E12`, Surface `#17171E`, Border `#2B2B36`, Text `#F4F4F7`, Primary `#F4728A`, Secondary `#93A8DB`.
- **Material 3 Mapping:** Crisp outlined/flat `Card` (`8dp` radius, `1dp` `#E4E4E9` stroke), crimson filled pill CTA only for primary action, steel-indigo `Premium` chips.

### Direction 1 — Android Home Comparison Prompt (`360×800`, Material 3)

```text
Design an Android Material 3 mobile screen (360x800) for LearnVow ("শেখার অঙ্গীকার") Home in "Crimson Ink & Porcelain" style — a modern literary press editorial aesthetic with zero cream, zero green, and zero amber.

Visual style:
- Light theme: cool porcelain background (#F7F7F9), pure white cards (#FFFFFF) with crisp 1dp hairline borders (#E4E4E9), 8dp corner radius, zero heavy drop shadows.
- Ink & accents: carbon black text (#141418), muted slate secondary text (#5A5A68), literary crimson primary accent (#B91C3C), steel indigo secondary accent (#3B4D7A) for Premium badges.
- Typography: Noto Serif Bengali + Literata for editorial section headings and book titles; Hind Siliguri + Plus Jakarta Sans for UI labels and tabular Bengali numerals.
- Fresh logo top-left: minimal geometric open-book "LV" emblem with a crimson bookmark cut beside clean "LearnVow" wordmark.

User context: Logged-in Reader (Free plan, active status, Bengali locale /bn).

Layout top to bottom:
1. Top app bar: fresh LearnVow logo left; compact "EN | বাংলা" pill switcher (বাংলা active in crimson outline), search icon, and notification bell with unread dot ("২") right.
2. Continue Reading card (full-width bordered white card): cover thumbnail of "পথের পাঁচালী — বিভূতিভূষণ বন্দ্যোপাধ্যায়", thin crimson progress bar, text "আপনি ২৪০ পৃষ্ঠার ৯৬ পৃষ্ঠায় আছেন (৪০%)", compact crimson "পড়া চালিয়ে যান" button.
3. LearnVow Premium promo strip (steel indigo #3B4D7A tonal surface): "LearnVow Premium — ৳৯৯/মাস · ৭ দিন ফ্রি ট্রায়াল · বিজ্ঞাপনমুক্ত পড়া", outlined white button "শুরু করুন".
4. Horizontal category chips: "সব", "উপন্যাস", "ইতিহাস", "ক্যারিয়ার", "অডিওবুক", "ফ্রি বই" (active chip filled carbon black).
5. "ট্রেন্ডিং বই" (Trending Books) horizontal rail with 3 crisp book cards (2:3 covers, title, author, price/badge):
   - "চাঁদের পাহাড়" · বিভূতিভূষণ বন্দ্যোপাধ্যায় · badge "ফ্রি"
   - "ডিজিটাল মার্কেটিং গাইড" · তানভীর আহমেদ · "৳১৫০" + steel tag "Premium-এ আছে"
   - "ছায়া ও আলো" · নুসরাত জাহান · "৳১২০" + headphones icon "অডিও"
6. Clearly labeled subtle AdMob native banner slot ("বিজ্ঞাপন · Ad") styled cleanly inside a 1dp bordered white card (only shown to Free-plan users).
7. Bottom Material 3 navigation bar (4 items, 48dp targets): হোম (active crimson indicator), খুঁজুন, লাইব্রেরি, প্রোফাইল.
```

---

## Direction 2 — "Quiet Daylight" (Minimalist Ocean-Slate Focus)

- **Visual DNA:** Built around calm readability and zero visual clutter. Cool ice-mist surfaces and a single ocean slate-teal accent give LearnVow the serene precision of a modern reading instrument, making dense Bengali catalogs and multi-role dashboards effortless to scan.
- **Light Tokens:** Background `#F6F8FA`, Surface `#FFFFFF`, Elevated `#EDF2F6`, Border `#DCE4EC`, Text `#111827`, Muted `#526071`, Primary `#0F5C73`, On-Primary `#FFFFFF`, Secondary `#5B6AD0`.
- **Dark Tokens:** Background `#0B1117`, Surface `#121B24`, Border `#22303D`, Text `#ECF2F8`, Primary `#56C2DE`, Secondary `#9AA6F8`.
- **Material 3 Mapping:** Soft `14dp` rounded white containers on `#F6F8FA`, airy spacing (`16dp` margins), ocean-teal tonal active states, subtle periwinkle `Premium` badges.

### Direction 2 — Android Home Comparison Prompt (`360×800`, Material 3)

```text
Design an Android Material 3 mobile screen (360x800) for LearnVow ("শেখার অঙ্গীকার") Home in "Quiet Daylight" style — an airy, minimalist Nordic-tech reading studio aesthetic with zero cream, zero forest green, and zero amber.

Visual style:
- Light theme: cool ice-mist canvas (#F6F8FA), clean white cards (#FFFFFF), soft mist-tinted containers (#EDF2F6), subtle 1dp dividers (#DCE4EC), 14dp rounded corners, generous whitespace.
- Ink & accents: deep charcoal slate text (#111827), cool muted text (#526071), deep ocean slate-teal primary (#0F5C73), soft periwinkle secondary (#5B6AD0) for Premium badges.
- Typography: Noto Serif Bengali + Source Serif 4 for book titles and calm editorial headers; Noto Sans Bengali + Inter for ultra-clean UI labels and numerals.
- Fresh logo top-left: clean folded-page geometric emblem in ocean slate-teal (#0F5C73) paired with a balanced humanist "LearnVow" wordmark.

User context: Logged-in Reader (Free plan, active status, Bengali locale /bn).

Layout top to bottom:
1. Top app bar: fresh LearnVow logo left; soft pill toggle "EN | বাংলা" (বাংলা active in pale ocean tint), search icon, and notification bell with unread dot ("২") right.
2. Continue Reading card (soft 14dp white card on #F6F8FA): cover thumbnail of "পথের পাঁচালী — বিভূতিভূষণ বন্দ্যোপাধ্যায়", calm ocean-teal progress bar, text "আপনি ২৪০ পৃষ্ঠার ৯৬ পৃষ্ঠায় আছেন (৪০%)", filled ocean-teal pill button "পড়া চালিয়ে যান".
3. LearnVow Premium promo card (soft periwinkle #EEF0FC container with #5B6AD0 accent): "LearnVow Premium — ৳৯৯/মাস · ৭ দিন ফ্রি ট্রায়াল · বিজ্ঞাপনমুক্ত পড়া", tonal periwinkle button "শুরু করুন".
4. Horizontal pill category chips: "সব", "উপন্যাস", "ইতিহাস", "ক্যারিয়ার", "অডিওবুক", "ফ্রি বই" (active chip ocean-teal tint).
5. "ট্রেন্ডিং বই" (Trending Books) horizontal rail with 3 airy book cards (rounded 10dp 2:3 covers, title, author, price/badge):
   - "চাঁদের পাহাড়" · বিভূতিভূষণ বন্দ্যোপাধ্যায় · badge "ফ্রি"
   - "ডিজিটাল মার্কেটিং গাইড" · তানভীর আহমেদ · "৳১৫০" + periwinkle pill "Premium-এ আছে"
   - "ছায়া ও আলো" · নুসরাত জাহান · "৳১২০" + headphones icon "অডিও"
6. Clearly labeled quiet AdMob native banner slot ("বিজ্ঞাপন · Ad") inside a soft 14dp mist-bordered container (only shown to Free-plan users).
7. Bottom Material 3 navigation bar (4 items, 48dp targets): হোম (ocean-teal pill indicator), খুঁজুন, লাইব্রেরি, প্রোফাইল.
```

---

## Direction 3 — "Dhaka Electric" (Contemporary Violet & Coral Consumer App)

- **Visual DNA:** Energetic, expressive, and unapologetically modern for Bangladesh's mobile-first Android audience. Royal violet navigation/actions paired with bright coral-rose discovery highlights deliver crisp contrast even on low-brightness budget Android displays, while keeping reading canvases clean snow white.
- **Light Tokens:** Background `#FAFAFF`, Surface `#FFFFFF`, Tonal Surface `#F1EFFA`, Border `#E2DCF5`, Text `#181129`, Muted `#5B5270`, Primary `#6D28D9`, On-Primary `#FFFFFF`, Secondary `#E11D62`.
- **Dark Tokens:** Background `#0E0A18`, Surface `#181228`, Border `#2D2446`, Text `#F5F2FF`, Primary `#C4B5FD`, Secondary `#FB7185`.
- **Material 3 Mapping:** Expressive `20dp` tonal cards, vibrant royal-violet primary buttons, coral-rose trending/audio badges, punchy pill navigation indicator.

### Direction 3 — Android Home Comparison Prompt (`360×800`, Material 3)

```text
Design an Android Material 3 mobile screen (360x800) for LearnVow ("শেখার অঙ্গীকার") Home in "Dhaka Electric" style — a vibrant, expressive mobile-first South Asian consumer app aesthetic with zero cream, zero green, and zero amber.

Visual style:
- Light theme: crisp snow background (#FAFAFF), pure white cards (#FFFFFF), soft lilac tonal containers (#F1EFFA), subtle violet-gray borders (#E2DCF5), expressive 20dp rounded cards.
- Ink & accents: deep obsidian plum text (#181129), muted plum-gray secondary text (#5B5270), royal violet primary (#6D28D9), vibrant coral-rose secondary (#E11D62) for trending, audio, and notification highlights.
- Typography: Tiro Bangla + Noto Serif Bengali for expressive book titles; Anek Bangla + DM Sans for punchy modern UI headings, badges, and numerals.
- Fresh logo top-left: bold rounded ribbon-vow "V" emblem folded from two pages in royal violet (#6D28D9) with a coral-rose accent dot beside modern geometric "LearnVow" wordmark.

User context: Logged-in Reader (Free plan, active status, Bengali locale /bn).

Layout top to bottom:
1. Top app bar: fresh LearnVow logo left; lilac tonal pill switcher "EN | বাংলা" (বাংলা active in royal violet), search icon, and notification bell with coral-rose badge ("২") right.
2. Continue Reading card (20dp soft lilac #F1EFFA tonal card): cover thumbnail of "পথের পাঁচালী — বিভূতিভূষণ বন্দ্যোপাধ্যায়", thick rounded royal-violet progress bar, text "আপনি ২৪০ পৃষ্ঠার ৯৬ পৃষ্ঠায় আছেন (৪০%)", bold royal-violet pill CTA "পড়া চালিয়ে যান".
3. LearnVow Premium promo banner (solid deep royal-violet #6D28D9 card with crisp white text and coral-rose "৭ দিন ফ্রি" pill): "LearnVow Premium — ৳৯৯/মাস · বিজ্ঞাপনমুক্ত পড়া", bright white pill CTA "শুরু করুন".
4. Horizontal expressive pill chips: "সব", "উপন্যাস", "ইতিহাস", "ক্যারিয়ার", "অডিওবুক", "ফ্রি বই" (active chip filled royal violet).
5. "ট্রেন্ডিং বই" (Trending Books) horizontal rail with 3 crisp book cards (14dp rounded 2:3 covers, title, author, price/badge):
   - "চাঁদের পাহাড়" · বিভূতিভূষণ বন্দ্যোপাধ্যায় · crisp badge "ফ্রি"
   - "ডিজিটাল মার্কেটিং গাইড" · তানভীর আহমেদ · "৳১৫০" + violet pill "Premium-এ আছে"
   - "ছায়া ও আলো" · নুসরাত জাহান · "৳১২০" + coral-rose headphones pill "অডিও"
6. Clearly labeled AdMob native banner slot ("বিজ্ঞাপন · Ad") inside a clean 16dp bordered white card (only shown to Free-plan users).
7. Bottom Material 3 navigation bar (4 items, 48dp targets): হোম (active lilac pill + violet icon), খুঁজুন, লাইব্রেরি, প্রোফাইল.
```

---

## Shared State Follow-Up Prompts (Optional Visual Check in Stitch)

Paste after any of the 3 prompts above to preview non-happy states:
- **Loading:** `Keep the exact same LearnVow style and layout, but render the Loading state: shimmer skeleton blocks for Continue Reading, category chips, and 3 book cards with zero text flicker.`
- **Empty:** `Keep the exact same style, but render a first-time Free user with no Continue Reading history: replace section 2 with a friendly "আপনার পড়ার যাত্রা শুরু করুন" card linking to Free Books.`
- **Offline / Error:** `Keep the exact same style, but show a compact top offline banner ("ইন্টারনেট সংযোগ নেই — ডাউনলোড করা বই পড়ুন") with an "অফলাইন লাইব্রেরি" button and a retry card for failed rails.`
