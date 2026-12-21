# LearnVow Web — Role 01: Guest (`prompts/01-guest.md`)

- **Stitch Project:** `LearnVow Web 01 Guest`
- **Design System:** Direction 2 — **Quiet Daylight** (`/stitch-docs/design/web/DESIGN.md`)
- **Coverage:** `30` screens across `6` Parts (all public, guest-accessible reader/audio sample, auth entry, onboarding, public club, help/license/legal/blog, and branded error screens).

---

## Stitch Rapid Prompt (Clickable 5-Screen Core Flow — Same as Part 1)

```text
Create a clickable 5-screen desktop web prototype (1440px, English) for "LearnVow Web 01 Guest" in Quiet Daylight style: ice-mist #F6F8FA canvas, #FFFFFF cards, 1px #DCE4EC borders, 14px radius, #111827 ink, #0F5C73 ocean slate-teal primary, #5B6AD0 periwinkle Premium accents, Source Serif 4 titles, Inter UI, fresh geometric folded-page LearnVow logo. Zero cream, green, or amber.

Clickable flow:
1. LV-001 Home: sticky guest header (logo, nav, search, EN|BN toggle, Log in, Start Free Trial), hero banner, Premium ৳99/mo card, category pills, 5-col Trending grid, labeled AdSense banner, Free Classics rail. Browse -> LV-016; Book -> LV-002; Log in -> LV-004.
2. LV-016 Catalog / Browse & Filters: 280px filter sidebar + 4-col sortable grid + pagination. Book -> LV-002.
3. LV-002 Book Detail: 2-col hero with cover, Included in Premium pill, ৳150 Buy & Read Free Sample CTAs, About/Chapters/Reviews tabs. Read Free Sample -> LV-003.
4. LV-003 EPUB Reader — Main View: white 720px prose canvas, slim top bar (Back, title, TOC, Search, Aa, Bookmark), Free Sample badge, bottom progress bar, zero ads.
5. LV-004 Login: centered split card with Phone + OTP default tab, Email tab, Google & Passkey buttons.
```

---

## Part 1 — Core Discovery, Book Detail, Reader & Login (`LV-001`, `LV-002`, `LV-003`, `LV-004`, `LV-016`)

```text
MASTER — LearnVow Web 01 Guest (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow bilingual Bangladesh-first ebook/audiobook platform (৳99/mo Premium + 7d trial, free classics, social-DRM paid books).
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards, #EDF2F6 inputs, 1px #DCE4EC borders, 14px cards, 10px covers, pill CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint), #5B6AD0 periwinkle Premium (#EEF0FC). Zero cream/green/amber.
Fonts/Logo: Source Serif 4 headings/book titles/prose; Inter UI; fresh folded-page ocean-teal emblem + "LearnVow" wordmark.
Nav (72px sticky): Logo | Home, Browse, Free Books, Premium, Book Clubs | Pill Search | EN|BN | "Log in" + "#0F5C73 Start Free Trial".
Components & Rules: 2:3 book cards with Free/Premium/Audio pills; Guest browses, searches, reads free books & 10% Ch.1 samples; cannot buy/save notes without login. Labeled AdSense ONLY on public home/browse/blog; ZERO ads in readers/audio.

SCREENS (5 screens, 1440px):

1. LV-001 Home
Purpose: Showcase free classics, trending titles, and LearnVow Premium value.
Layout: Guest header; 12-col hero (8-col editorial card + 4-col periwinkle Premium ৳99/mo card); category pills; 5-col Trending grid; quiet bordered "Advertisement" AdSense card; New This Week & Free Classics rails; 4-col footer.
Content: Hero "Quiet reading for Bangladesh & beyond"; "Chander Pahar" (Free, ★4.9/5), "Digital Marketing Playbook" by Tanvir Ahmed (৳150 was ৳200 -25%, Premium), "Shadow and Light" by Nusrat Jahan (৳120, Audio), "Dhaka History" (৳180, Premium), "Practical Python" (Free).
Actions: Explore Free, Start 7d Trial, Search, Filter, Open book, Log in.
States: Loading skeletons; Error retry card; Logged-in banner note.

2. LV-002 Book Detail
Purpose: Full metadata, Free vs Buy vs Premium clarity, free sample, print choices, reviews, and license link.
Layout: Breadcrumb; 12-col hero card (4-col cover + Wishlist/Share/Gift pills; 8-col eligibility pills, H1, verified author + Follow, 4-metric mist strip, Buy & Sample box, Print strip); tabs (About, Chapters Ch.1 Free/Ch.2-12 locked, Reviews with Verified Buyer & author reply); License & Report links; Similar Books rail.
Content: "Digital Marketing Playbook" · Tanvir Ahmed · ★4.7/5 (128) · 216p · 12 ch · ৳150 (was ৳200) · BD POD ৳320 · Print-PDF ৳250.
Actions: Read Free Sample, Audio Sample, Buy (prompts login), Start Premium, View License.
States: Loading; Empty 0 reviews; Author-suspended paused-sales banner.

3. LV-003 EPUB Reader — Main View
Purpose: Distraction-free reading for free books and 10% samples. ZERO ADS.
Layout: 56px top bar (Back, title, "Free Sample" pill, TOC, Search, Aa, Bookmark, More); centered 720px white page on #F6F8FA matte with prev/next page chevrons, 19px Source Serif 4 prose (1.78 line-height); 56px bottom bar ("Page 12 of 240 · 6 min left", 5%, Light/Sepia/Dark toggle).
Content: "Pather Panchali — Ch. 1: The Village Morning" with 3 literary paragraphs.
Actions: Turn page, open TOC/Search/Aa, tap word for dictionary, sign in to bookmark.
States: Loading lines; Sample-end paywall (Buy ৳150 / Premium ৳99/mo); Error retry.

4. LV-004 Login
Purpose: Passwordless Phone + OTP (default), Email tab, Google & Passkey login.
Layout: Minimal header (Logo, EN|BN, Back); 960px split white card (left #EDF2F6 benefits panel; right form: "Phone + OTP | Email" tabs, +880 phone field, #0F5C73 "Send OTP Code" CTA, Google & Passkey pills, Create Account link).
Content: "+880 017XXXXXXXX", "6-digit SMS code", "One account for Readers, Authors & staff".
Actions: Send OTP, switch to Email, Google, Passkey, Register, Forgot Password.
States: Sending spinner; Invalid 11-digit phone error; 60s throttle/suspended alert.

5. LV-016 Catalog / Browse & Filters
Purpose: Full filterable, sortable book catalog.
Layout: Guest header; H1 + count + Sort dropdown (Popular, Newest, Price, Rating, A-Z); 280px filter sidebar (Price, Format, Language, Category) + 4-col book grid + quiet AdSense strip + pagination.
Content: "Browse Books — 428 titles", chips "Bangla ×", "Included in Premium ×".
Actions: Toggle filters, clear all, sort, open book, paginate.
States: Loading grid; Empty "No matching books" + Reset; Error retry.
```

---

## Part 2 — Reader Tools, PDF Reader & Audiobook Player (`LV-005`, `LV-006`, `LV-007`, `LV-010`, `LV-029`)

```text
MASTER — LearnVow Web 01 Guest (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow bilingual Bangladesh-first ebook/audiobook platform (৳99/mo Premium + 7d trial, free classics, social-DRM paid books).
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards, #EDF2F6 inputs, 1px #DCE4EC borders, 14px cards, 10px covers, pill CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint), #5B6AD0 periwinkle Premium (#EEF0FC). Zero cream/green/amber.
Fonts/Logo: Source Serif 4 headings/book titles/prose; Inter UI; fresh folded-page ocean-teal emblem + "LearnVow" wordmark.
Nav (72px sticky): Logo | Home, Browse, Free Books, Premium, Book Clubs | Pill Search | EN|BN | "Log in" + "#0F5C73 Start Free Trial".
Components & Rules: 2:3 book cards with Free/Premium/Audio pills; Guest browses, searches, reads free books & 10% Ch.1 samples; cannot buy/save notes without login. Labeled AdSense ONLY on public home/browse/blog; ZERO ads in readers/audio.

SCREENS (5 screens, 1440px):

1. LV-005 Reader — TOC & In-Book Search
Purpose: Navigate chapters and search text inside the book without leaving the reader. ZERO ADS.
Layout: 360px right slide-over drawer over LV-003 (#FFFFFF, 1px border) with tabs "Contents" | "Search"; mini book header (cover, title, 40%).
Content: 12 chapters with print page numbers ("Ch. 1 Village Morning · p. 1 · Free Sample", Ch. 2–12 locked for Guest, active tinted #E6F3F7); Search tab ("monsoon") with 6 highlighted snippets & jump links.
Actions: Jump chapter, search keyword, clear query, close drawer.
States: Searching spinner; Empty "No matches"; Locked chapter upgrade prompt.

2. LV-006 Reader — Typography & Display Settings
Purpose: Customize reading comfort for Bengali and English sessions. ZERO ADS.
Layout: 340px popover under top-right "Aa" icon over LV-003: 3 Theme cards (Light #FFFFFF, Sepia #F2EAD7, Dark #0B1117), Font Family (Serif/Sans), 5-step Size (A-/A+), Line Spacing, Margin slider, Paginated/Scroll toggle, Brightness slider, TTS Read-Aloud toggle.
Content: Live Bengali + English sample preview strip reflecting spacing changes.
Actions: Switch theme/font/size/spacing/mode, start TTS, reset defaults.
States: Live preview; Browser TTS unavailable hint.

3. LV-007 Reader — Bengali/English Dictionary Popup
Purpose: Instant word lookup on tap inside the reader. ZERO ADS.
Layout: Floating 380px white card anchored below tapped word in LV-003 (14px radius, subtle shadow, 1px #DCE4EC border).
Content: "Monsoon" (`/mon-soon/`), pill "Noun", Bengali meaning ("বর্ষাকাল; মৌসুমি বায়ু"), English meaning ("Seasonal prevailing wind bringing heavy rain in South Asia"), context sentence, footer CTA "Save to My Vocabulary" (Guest: "Sign in to save").
Actions: Pronounce, save word, copy meaning, dismiss.
States: Loading shimmer; Empty "Word not found"; Offline cached badge.

4. LV-010 PDF Fixed-Layout Reader
Purpose: Zoom-only fixed-layout PDF reader with strict sample page gating. ZERO ADS.
Layout: 56px top bar (Back, title, "Fixed Layout — Zoom Only" pill, "Page 4 / 120", Zoom -/100%/+/Fit Width, Search); centered PDF stage on #EDF2F6 with prev/next arrows; bottom scrubber.
Content: "Choosing a Vocation" (Page 4/120); paid PDFs show "Sample Preview: Pages 1–12 of 120" & stop after page 12.
Actions: Zoom, fit width, jump page, prev/next, buy full PDF.
States: Rendering spinner; Sample limit paywall; Error reload button.

5. LV-029 Audiobook Player
Purpose: Seekable web audiobook player for free audiobooks and 2-min paid samples. ZERO ADS.
Layout: Centered 960px white 14px card: left 280px cover + narrator ("Arif Hossain"); right playback studio with chapter title, seekable scrubber ("04:12 / 18:40"), #0F5C73 Play/Pause + ±15s, Speed pill (0.75×–2×), Sleep Timer pill (15m/30m/End), Bookmark; below: Chapter List with sample/locked badges.
Content: "Shadow and Light — Ch. 1 Free Audio Sample (2:30)" · 1.25× · Sleep 30m.
Actions: Play/pause, seek, ±15s, speed, sleep timer, switch chapter, buy audio.
States: Buffering spinner; Sample-ended buy card; Error reload.
```

---

## Part 3 — Discovery, Authors, Series & Quote Cards (`LV-017`, `LV-018`, `LV-019`, `LV-020`, `LV-028`)

```text
MASTER — LearnVow Web 01 Guest (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow bilingual Bangladesh-first ebook/audiobook platform (৳99/mo Premium + 7d trial, free classics, social-DRM paid books).
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards, #EDF2F6 inputs, 1px #DCE4EC borders, 14px cards, 10px covers, pill CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint), #5B6AD0 periwinkle Premium (#EEF0FC). Zero cream/green/amber.
Fonts/Logo: Source Serif 4 headings/book titles/prose; Inter UI; fresh folded-page ocean-teal emblem + "LearnVow" wordmark.
Nav (72px sticky): Logo | Home, Browse, Free Books, Premium, Book Clubs | Pill Search | EN|BN | "Log in" + "#0F5C73 Start Free Trial".
Components & Rules: 2:3 book cards with Free/Premium/Audio pills; Guest browses, searches, reads free books & 10% Ch.1 samples; cannot buy/save notes without login. Labeled AdSense ONLY on public home/browse/blog; ZERO ads in readers/audio.

SCREENS (5 screens, 1440px):

1. LV-017 Search (Bangla, English & Transliteration)
Purpose: Typo-tolerant search across Bengali, English, and transliterated terms.
Layout: Guest header; centered search bar + clear icon + trending chips ("Pather Panchali", "BCS Guide", "Rabindranath", "Free Classics"); "Did you mean: Bibhutibhushan?" bar; tabs (All 24 | Books 19 | Authors 3 | Series 2); filter pills + 5-col results grid.
Content: Query "pather panchali" showing matching ebook, audiobook, and author card with highlighted matches.
Actions: Search/clear, accept suggestion, switch tabs, filter, open result.
States: Loading grid; Empty "No results" + popular rail; Error retry.

2. LV-018 Categories & Category Detail
Purpose: SEO category landing with unique H1, 2-line description, and filtered catalog.
Layout: Guest header; breadcrumb (Home / Categories / Bengali Fiction); white 14px intro band (H1 "Bengali Fiction & Modern Literature", 2-line intro, "142 books", sub-tag pills); Sort + Filter bar; 5-col book grid; quiet labeled AdSense banner ("Advertisement"); pagination.
Content: 10 fiction titles with Free, Paid (৳110–৳240), Premium, and Audio badges.
Actions: Pick sub-tag, sort, filter, open book, switch category.
States: Loading cards; Empty category + Browse All CTA; Error retry.

3. LV-019 Book Series Detail
Purpose: Show multi-volume series in exact reading order with "Next Volume" clarity.
Layout: Guest header; breadcrumb (Home / Series / Apu Trilogy); white 14px hero (cover collage, H1 "The Apu Trilogy", author link, "3 Books · Complete Series", overview); numbered volume cards (#1, #2, #3) with cover, synopsis, price/Premium badge, "Read Sample" & "View Book" pills.
Content: #1 "Pather Panchali" (Free), #2 "Aparajito" (৳120 · Premium), #3 "Apu's World" (৳140 · Premium).
Actions: Open volume, read sample, follow author, start Premium.
States: Loading list; Empty series fallback; Error retry.

4. LV-020 Author Public Profile
Purpose: Showcase author bio, verified badge, follower count, and published books.
Layout: Guest header; white 14px hero (96px portrait, H1 "Tanvir Ahmed" + Verified badge, "8 Books · 1,240 Followers", bio, social links, #0F5C73 "Follow Author" CTA); tabs (All | Ebooks | Audiobooks | Free); 4-col book grid.
Content: Dhaka business & tech author catalog with ratings, prices, and Premium pills.
Actions: Follow author (prompts login), filter books, open book, share profile.
States: Loading profile; Empty "No published books yet"; 404 author not found.

5. LV-028 Shareable Quote Card Public Page
Purpose: Public OG landing page for reader-shared Bangla/English highlight quote cards.
Layout: Minimal guest header; centered 800px stage showing generated 1200x630 Quiet Daylight quote card (serif quote, ocean-teal mark, book/author, LearnVow watermark); action row ("Copy Link", "Download Image", #0F5C73 "Read This Book on LearnVow") + compact Book Preview card.
Content: Quote `"A quiet morning over a good book changes the rhythm of an entire week."` — *Shadow and Light*, Nusrat Jahan.
Actions: Download image, copy link, open Book Detail, read sample.
States: Loading shimmer; Invalid quote token 404 card.
```

---

## Part 4 — Auth Registration, OTP, Google & Password Recovery (`LV-011`, `LV-012`, `LV-013`, `LV-014`, `LV-093`)

```text
MASTER — LearnVow Web 01 Guest (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow bilingual Bangladesh-first ebook/audiobook platform (৳99/mo Premium + 7d trial, free classics, social-DRM paid books).
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards, #EDF2F6 inputs, 1px #DCE4EC borders, 14px cards, 10px covers, pill CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint), #5B6AD0 periwinkle Premium (#EEF0FC). Zero cream/green/amber.
Fonts/Logo: Source Serif 4 headings/book titles/prose; Inter UI; fresh folded-page ocean-teal emblem + "LearnVow" wordmark.
Nav (72px sticky): Logo | Home, Browse, Free Books, Premium, Book Clubs | Pill Search | EN|BN | "Log in" + "#0F5C73 Start Free Trial".
Components & Rules: 2:3 book cards with Free/Premium/Audio pills; Guest browses, searches, reads free books & 10% Ch.1 samples; cannot buy/save notes without login. Labeled AdSense ONLY on public home/browse/blog; ZERO ads in readers/audio.

SCREENS (5 screens, 1440px):

1. LV-011 Register Account
Purpose: Create a new Reader account via Email/Password with optional BD phone & referral code.
Layout: Minimal auth header (Logo, EN|BN); centered 960px split card (left #EDF2F6 benefits panel; right form: Full Name, Email, BD Phone +880 optional, Password + strength bar, Confirm Password, collapsible Referral Code field, Terms checkbox, #0F5C73 "Create Account" CTA, Google pill, "Log in" link).
Content: Referral hint "FRIEND7D — both get 7 free Premium days".
Actions: Submit signup, toggle password, apply referral, Google signup, go to Login.
States: Submitting spinner; Duplicate-email/weak-password validation; Rate-limit banner.

2. LV-012 Phone OTP Verification
Purpose: Verify 6-digit SMS OTP for passwordless login with transparent resend timer.
Layout: Minimal header; centered 480px white 14px card: SMS shield icon, H1 "Enter Verification Code", "Sent to +880 017••• ••42 · Change number", six 48x56px monospace boxes, 60s countdown ("Resend in 00:48"), #0F5C73 "Verify & Continue" CTA.
Content: Security note "Max 3 codes/hour, 5/day".
Actions: Paste/type 6 digits, verify, resend after 60s, change number.
States: Verifying spinner; Wrong/expired code red error; Hourly cap fallback to Email login.

3. LV-013 Google Sign-In & Account Linking
Purpose: Confirm ownership before linking Google login to an existing unverified email/password account (prevents account takeover).
Layout: Minimal header; centered 520px white 14px card: Google + LearnVow lockup, H1 "Confirm Account Link", #E6F3F7 info box showing masked "zah***@gmail.com", password confirmation input (or "Send OTP to linked phone"), #0F5C73 "Verify & Link Google" CTA, "Cancel" link.
Content: Plain security note explaining ownership verification.
Actions: Confirm password/OTP, cancel back to Login.
States: Linking spinner; Wrong password error; Success redirect.

4. LV-014 Forgot Password
Purpose: Request a single-use password reset email with anti-enumeration copy.
Layout: Minimal header; centered 480px white 14px card: lock-refresh icon, H1 "Reset Your Password", Email input, #0F5C73 "Send Reset Link" CTA, "Back to Login" link.
Content: Placeholder `you@example.com`.
Actions: Submit email, return to Login, switch to Phone OTP.
States: Sending spinner; Generic success ("If an account exists, a 60-min reset link was sent"); Throttle error.

5. LV-093 Reset Password
Purpose: Set a new password from a single-use token link.
Layout: Minimal header; centered 480px white 14px card: H1 "Choose a New Password", read-only email chip, New Password + live rules checklist, Confirm Password, #0F5C73 "Update Password" CTA.
Content: Note "Single-use link; signs out older sessions".
Actions: Toggle visibility, save new password, return to Login.
States: Updating spinner; Expired/used token card + "Request New Link"; Mismatch error.
```

---

## Part 5 — Onboarding, Public Clubs, Help Center & Copyright License (`LV-015`, `LV-027`, `LV-094`, `LV-048`, `LV-049`)

```text
MASTER — LearnVow Web 01 Guest (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow bilingual Bangladesh-first ebook/audiobook platform (৳99/mo Premium + 7d trial, free classics, social-DRM paid books).
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards, #EDF2F6 inputs, 1px #DCE4EC borders, 14px cards, 10px covers, pill CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint), #5B6AD0 periwinkle Premium (#EEF0FC). Zero cream/green/amber.
Fonts/Logo: Source Serif 4 headings/book titles/prose; Inter UI; fresh folded-page ocean-teal emblem + "LearnVow" wordmark.
Nav (72px sticky): Logo | Home, Browse, Free Books, Premium, Book Clubs | Pill Search | EN|BN | "Log in" + "#0F5C73 Start Free Trial".
Components & Rules: 2:3 book cards with Free/Premium/Audio pills; Guest browses, searches, reads free books & 10% Ch.1 samples; cannot buy/save notes without login. Labeled AdSense ONLY on public home/browse/blog; ZERO ads in readers/audio.

SCREENS (5 screens, 1440px):

1. LV-015 Onboarding (Language, Interests & Passkey)
Purpose: 3-step welcome to choose language (never overridden by IP), interests, and optional Passkey.
Layout: Minimal header (3 step dots, "Skip"); centered 680px white 14px card: Step 1 two large language cards ("English" vs "বাংলা" + numerals preview), Step 2 category chip grid (pick 3+), Step 3 optional Passkey card; bottom "Back" & #0F5C73 "Continue" pills.
Content: "Your chosen language always stays saved across devices."
Actions: Pick language, pick interests, enable/skip Passkey, finish.
States: Saving spinner; Min-1-interest hint; Skip to Home.

2. LV-027 Reading Circles (Book Clubs) Directory
Purpose: Discover public spoiler-safe book clubs grouped by currently read titles.
Layout: Guest header; hero (H1 "Reading Circles", search, "Create Circle" CTA prompting sign-in); filter chips (All Public, Active, Fiction, Non-Fiction); 3-col white 14px club cards (book cover, title, "148 members", weekly pace, "View Circle" pill).
Content: "Dhaka Classic Readers · Pather Panchali · 148 members", "Tech & Startup Club · 82 members".
Actions: Search, filter, open club room, create circle (prompts login).
States: Loading cards; Empty search; Error retry.

3. LV-094 Reading Circle Room & Discussion
Purpose: Public preview of a Reading Circle's schedule and spoiler-safe chapter threads.
Layout: Guest header; club banner (cover, H1 "Dhaka Classic Readers", "Public · 148 members", "Ch. 1–4 this week", "Join Circle" CTA); 2-col body: left 8-col chapter-tagged threads with spoiler shields ("Ch. 3 · Spoiler Safe") + Guest read-only composer prompt; right 4-col Pace & Guidelines card.
Content: 3 reader posts with chapter tags; private clubs strictly return 403/404.
Actions: Filter chapter, reveal spoiler, join circle (prompts login), open Book Detail.
States: Loading threads; Empty chapter; Private-club access denied.

4. LV-048 Help Center & Searchable FAQs
Purpose: Bilingual self-service Help Center synced directly from Support FAQs.
Layout: Guest header; calm mist hero (H1 "How can we help?", search "bKash TrxID, Premium, offline reader, print..."); 6 category cards; clean FAQ accordion list; bottom Contact Support card ("Sign in to open a Support Ticket").
Content: 6 realistic FAQs ("How long does bKash TrxID verification take?", "Do bought books stay after Premium ends?").
Actions: Search FAQs, filter category, expand answers, open Support/Login.
States: Loading; Empty "No matching answers" + Contact CTA; Error retry.

5. LV-049 Book Copyright & License Page
Purpose: Transparent copyright, public-domain tier, provenance link, and takedown contact.
Layout: Guest header; breadcrumb; 900px white 14px dossier card: book mini-header + green "Verified Public Domain (Tier 1)" or slate "Licensed Edition" pill; 2-col table (BD Copyright Act 2023 status, International status, Commercial/Derivative rights, Attribution, Publisher/Year, Archive Source link, Verification notes); bottom Takedown strip (`copyright@learnvow.com`).
Content: "Choosing a Vocation (1909)" · Frank Parsons · Tier 1 Public Domain (no raw R2 paths).
Actions: Open source link, back to Book Detail, report copyright claim.
States: Loading; Paid-book licensed variant.
```

---

## Part 6 — Legal Policies, Blog & Branded Error Pages (`LV-050`, `LV-095`, `LV-096`, `LV-097`, `LV-098`)

```text
MASTER — LearnVow Web 01 Guest (Desktop 1440px, English, Follow DESIGN.md)
Product: LearnVow bilingual Bangladesh-first ebook/audiobook platform (৳99/mo Premium + 7d trial, free classics, social-DRM paid books).
Colors (Quiet Daylight): #F6F8FA canvas, #FFFFFF cards, #EDF2F6 inputs, 1px #DCE4EC borders, 14px cards, 10px covers, pill CTAs; #111827 ink, #526071 muted, #0F5C73 ocean-teal primary (#E6F3F7 tint), #5B6AD0 periwinkle Premium (#EEF0FC). Zero cream/green/amber.
Fonts/Logo: Source Serif 4 headings/book titles/prose; Inter UI; fresh folded-page ocean-teal emblem + "LearnVow" wordmark.
Nav (72px sticky): Logo | Home, Browse, Free Books, Premium, Book Clubs | Pill Search | EN|BN | "Log in" + "#0F5C73 Start Free Trial".
Components & Rules: 2:3 book cards with Free/Premium/Audio pills; Guest browses, searches, reads free books & 10% Ch.1 samples; cannot buy/save notes without login. Labeled AdSense ONLY on public home/browse/blog; ZERO ads in readers/audio.

SCREENS (5 screens, 1440px):

1. LV-050 Legal Policies, Royalty & Publishing Guide
Purpose: Policy hub for Terms, Privacy, 7-Day Refund Policy, 80% Author Royalty Policy, and Publishing Guide.
Layout: Guest header; 12-col layout: left 3-col sticky policy nav; right 9-col white 14px document card (max-w-760px prose, updated date, callout boxes for 80% net share, ৳500 min payout, 7d refund window, 48h takedown SLA).
Content: Active "80% Author Royalty Policy" with transparent ৳150 sale net split & >=10m/10% pool rule.
Actions: Switch policy doc, jump anchors, open Become an Author or Help.
States: Loading doc; Clean print layout.

2. LV-095 Blog Index
Purpose: Reading guides, author spotlights, and platform updates for SEO/GEO.
Layout: Guest header; H1 "LearnVow Journal" + topic chips (Reading Guides, Author Spotlights, Bengali Classics, Updates); wide featured hero article; 3-col article grid; quiet labeled AdSense banner ("Advertisement"); pagination.
Content: Featured "How to Build a Daily 20-Minute Bengali Reading Habit" (5m read), "Inside LearnVow's 80% Royalty Model".
Actions: Filter topic, open article, paginate.
States: Loading skeletons; Empty topic fallback; Error retry.

3. LV-096 Blog Article Detail
Purpose: Long-form editorial post linking naturally to LearnVow catalog titles.
Layout: Guest header; breadcrumb; centered 800px white 14px canvas (topic pill, serif H1, author/date/read time, 16:9 image, 18px prose with pull-quote, inline Book Card with "Read Free Sample" CTA, quiet bottom AdSense card for Free/Guest, 3 Related Articles).
Content: "20-Minute Reading Habit" linking to *Pather Panchali*.
Actions: Share article, open linked book, view related posts.
States: Loading; 404 article fallback.

4. LV-097 Branded 404 Not Found Page
Purpose: Calm, helpful recovery when a route or slug does not exist.
Layout: Guest header; centered 560px white 14px card on #F6F8FA: ocean-teal open-book "404" line art, H1 "This page could not be found", inline catalog search input, #0F5C73 "Back to Home" + outlined "Browse Free Books".
Content: Friendly non-technical copy (zero stack traces).
Actions: Search catalog, return Home, browse Free Books.
States: Clean recovery state.

5. LV-098 Branded 403 Access Denied Page
Purpose: Secure forbidden-access screen leaking zero internal routes or policies.
Layout: Guest header; centered 560px white 14px card: ocean-teal lock emblem, H1 "You do not have access to this page", concise guidance, #0F5C73 "Log in" + outlined "Go to Home" + "Help Center" link.
Content: Generic safe message.
Actions: Sign in, return Home, open Help.
States: Guest vs signed-in wrong-role ("Switch Account") copy variant.
```

---

## Reusable Localization & Mobile Prompts (Apply to Any Selected Guest Screens)

### 1. Bengali Desktop (`1440px`)
```text
Follow DESIGN.md ("Quiet Daylight"). Convert the selected 1440px desktop screen(s) to Bengali (/bn). Use Noto Serif Bengali for editorial headings, book titles, and reader prose (1.88 reading line-height), and Noto Sans Bengali for UI (1.65 line-height, 2px extra vertical pill padding so Bengali matras never clip). Set "বাংলা" active in the EN | বাংলা switcher. Use formal Bengali "আপনি" everywhere, convert both sides of ratios and prices into Bengali numerals (৳৯৯/মাস, ৳১৫০, ★ ৪.৭/৫, ২৪০ পৃষ্ঠার ৯৬ পৃষ্ঠায়), label balances "অ্যাকাউন্ট ব্যালেন্স" (never "wallet"), and keep strictly zero ads inside any reader or audiobook screen. and change the tittle  add "BN" tag in the title
```

### 2. English Mobile (`360px`)
```text
Follow DESIGN.md ("Quiet Daylight"). Adapt the selected screen(s) to 360px mobile web in English (16px horizontal padding, 328px content width, >= 44px touch targets, zero horizontal overflow). Use the compact 56px mobile header (drawer menu + LearnVow logo left, search + compact EN|BN + action right), collapse multi-column grids to 1-column cards or 2-column book grids, convert sidebars into slide-over filter drawers, pin Book Detail primary Buy/Sample bar cleanly at bottom, and keep strictly zero ads inside reader/audiobook screens. and change the tittle  add "mobile" tag in the title  and add "EN" tag in the title
```

### 3. Bengali Mobile (`360px`)
```text
Follow DESIGN.md ("Quiet Daylight"). Adapt the selected screen(s) to 360px mobile web in Bengali (/bn) using Noto Serif Bengali + Noto Sans Bengali (1.65 UI / 1.88 reading line-height), formal "আপনি", and Bengali numerals (৳৯৯, ৳১৫০, ★ ৪.৯/৫). Enforce 16px margins, >= 44px tap targets, zero horizontal overflow, zero Bengali matra clipping in buttons/chips, "অ্যাকাউন্ট ব্যালেন্স" terminology, and strictly zero ads inside any reader or audiobook screen. and change the tittle  add "mobile" tag in the title  and add "BN" tag in the title
```
