# LearnVow — Shared / Public (Guest) UI/UX & Stitch Parity Audit

- **Audit Date:** 2026-12-20
- **Environment:** Local `http://127.0.0.1:8000` (isolated scratch SQLite QA database; zero production visits, zero real payments, payouts, SMS, or emails)
- **Viewports:** Desktop `1280×800` & Mobile `375×812`
- **Locales:** English (`EN`) & Bengali (`BN`)
- **Stitch Reference:** `LearnVow Web 01 Guest` (`5462844347298577282`) — Quiet Daylight (`#F6F8FA` canvas, `#FFFFFF` cards, `#EDF2F6` inputs/panels, `#DCE4EC` borders, `#0F5C73` primary, `#5B6AD0` / `#EEF0FB` periwinkle Premium)
- **Screenshots:** Saved locally (untracked via `.gitignore`) in `qa-reports/screenshots/shared/` (`16` verified PNGs)

---

## 1. Executive Summary

- **Total Shared Entries:** `30` (`LV-001`–`LV-007`, `LV-010`–`LV-020`, `LV-027`–`LV-029`, `LV-048`–`LV-050`, `LV-093`–`LV-098`)
- **Browser-Verified `DONE`:** **`28` / `30`** (passed Round 2 & Round 3 Chrome verification after Blade/CSS/JS/i18n fixes and Vite rebuild)
- **Deferred `MISSING_SCREEN` (Requires Backend Work):** **`2` / `30`** (`LV-013` Google Account Linking confirmation, `LV-015` `/onboarding` 3-step wizard)
- **Critical Issues Caught Live in Chrome & Resolved:**
  1. **`LV-004`/`LV-011`/`LV-012` Auth Page Regression (Critical):** Standalone `login.blade.php` lacked Alpine.js, causing `x-show`/`x-cloak` panels to collapse (`height: 0px`) and `:type` password fields to render as plaintext `type="text"`. Fixed by converting tabs and password visibility toggles to zero-dependency vanilla JS with static `type="password"` and inline responsive split-grid CSS (`5fr 7fr`).
  2. **`LV-029` Audiobook Layout & Stale Vite CSS (Critical):** Compiled bundle `app-CAtce6Gm.css` was missing `md:grid-cols-12`/`md:col-span-4`, causing an empty `798×1198px` white block pushing controls off-screen. Fixed with inline responsive `.audio-card-grid` (`220px 1fr`), Quiet Daylight white card, full EN/BN localization, zero amber text, plus full `npm run build` (`app-gW8GH2Bl.css`, `reader-VUA1PmYG.js`).
  3. **`LV-003` Reader Default Cream Canvas (High):** `resources/js/reader.js` defaulted to `'paper'` (`#FDF8EE`/`#FAF5EA`). Updated default theme to Quiet Daylight `'white'` (`#F6F8FA` matte / `#FFFFFF` panels / `#DCE4EC` borders), keeping Paper/Sepia/Night strictly opt-in.

---

## 2. Screen-by-Screen Findings, Fixes & Open Items

| Screen | What Was Wrong | What Was Fixed | What Is Still Open | Status |
|---|---|---|---|---|
| `LV-001` Home | Desktop `1280px` search placeholder clipped (`"Search books, aut"`); BN header showed `"Digits: 123"`; guest login CTAs used unprefixed `/login`; legacy green cover tone `#3f5d47` in `book-card.blade.php` | Shortened EN placeholder to `"Search books…"`; localized BN digit toggle (`সংখ্যা: 123` / `সংখ্যা: ১২৩`); prefixed guest header login links (`/{locale}/login`); replaced `#3f5d47` cover tone with Quiet Daylight `#3E4BB3`→`#0F5C73` | Mobile sticky header `133px` tall; author/rail badge tap targets `20–26px`; BN footer keeps parenthetical English legal names; `Publish`/`Author Studio`/`Support` redirect guests to `/login` | **DONE** |
| `LV-002` Book Detail | Legacy emerald `DRM-Free` badges & amber series badge; hardcoded `"BANGLA LITERATURE"` on BN cover; `"First 100% free to preview"` awkward copy; `26px` `📜 License & Copyright` badge | Replaced emerald/amber with `#E6F3F7`/`#0B4759` & `#EEF0FB`/`#3E4BB3`; localized placeholder cover category; tightened copy to `":percent% free preview"`; bumped License pill to `min-h-9` & removed `📜` emoji | `🎧`/`🖨` emojis remain on secondary buttons; no sticky bottom mobile CTA bar; primary guest CTA on free books points to `/login` above sample reader link | **DONE** |
| `LV-003` Reader Main | Default theme painted warm cream `#FDF8EE`/`#FAF5EA`; mobile `375px` toolbar buttons `28–32px` tall & 3 tools hidden (`Dictionary`, `Listen`, `Offline`); legacy cream PDF stage `#F2EDE2`; sample badge `bg-amber-100` | Switched `reader.js` default theme to `'white'` (`#F6F8FA` / `#FFFFFF` / `#DCE4EC`); bumped mobile toolbar buttons to `min-h-10`; added `More Tools` section inside `Aa` drawer on mobile; updated PDF stage to `#EDF2F6` & sample badge to `#EEF0FB` | BN footer progress line still outputs Latin digits from JS (`164`, `1`, `0%`, `3`); desktop toolbar buttons sit at `36–40px` | **DONE** |
| `LV-005` Reader TOC/Search | Locked chapter icon used `text-amber-700`; BN duration showed `"৩m"` suffix | Switched locked state to neutral slate-muted text (`লকড`/`Locked`); localized BN duration suffix to `"মিনিট"` | None | **DONE** |
| `LV-006` Reader Typography | Line-height options showed Latin digits in BN; mobile lacked access to hidden toolbar tools | Converted line-height options with `BnNumeral::convert()`; exposed `Dictionary`, `Listen`, and `Offline` inside `Aa` drawer below `md` | Opens as full-height right slide-over drawer rather than compact Stitch popover | **DONE** |
| `LV-007` Reader Dictionary | Hidden on mobile `375px` with no menu path | Exposed inside `Aa` drawer `More Tools` section on mobile | None | **DONE** |
| `LV-010` PDF Fixed-Layout Reader | Cream backdrop `#F2EDE2`; `Aa` drawer lacked offline/bookmarks mobile parity | Updated `#pdf-canvas-wrap` backdrop to `#EDF2F6` & Quiet Daylight default theme | Full PDF rendering verified structurally (no sample PDF file attached to `gitanjali`) | **DONE** |
| `LV-004` Login | Narrow `max-w-md` stacked card; Email button used near-black `bg-navy`; missing `autocomplete="current-password"`; tiny `16px` `Forgot password?`; Round 2 Alpine regression hid forms & exposed `type="text"` | Rebuilt as Stitch `max-w-4xl` `5fr 7fr` split card (`#EDF2F6` benefits panel + tabs); unified submit CTAs to `#0F5C73`; added vanilla-JS tabs & Show/Hide toggle; static `type="password"`; `autocomplete="current-password"`; `min-h-10` `Forgot password?` | Tiny copy capitalization: lowercase `"staff"` in `"One account for Readers, Authors & staff"` | **DONE** |
| `LV-011` Register (inside `login.blade.php`) | Hidden inside `<details>` accordion; missing `autocomplete="new-password"`; no password visibility toggle | Promoted to first-class `Register` / `নতুন অ্যাকাউন্ট` tab inside `login.blade.php` with static `type="password"`, Show/Hide toggle, `autocomplete="new-password"`, helper text, `#0F5C73` CTA | Kept inside `login.blade.php` by decision; password strength meter bar not added | **DONE** |
| `LV-012` Phone OTP (inside `login.blade.php`) | No hint copy under phone field; Step 2 code input lacked `autocomplete="one-time-code"` & centered monospace styling | Added SMS hint copy, centered monospace `tracking-[0.4em]` OTP field, `autocomplete="one-time-code"`, BN numeral countdown | Full Step 2 OTP submission not executed (no real SMS sent per safety rules) | **DONE** |
| `LV-013` Google Account Linking | No confirmation Blade screen or backend pending-link session flow | Not built (out of scope — requires backend work) | **Backend needed:** store short-lived signed pending-link payload when Google email matches existing `google_id === null` account; add `GET/POST /auth/google/link` (rate-limited) verifying password or phone OTP before setting `google_id` | **MISSING_SCREEN** |
| `LV-014` Forgot Password | Missing `← Back to Login` link inside card; unlocalized `/login` header link; missing `autocomplete="email"` | Added `min-h-11` `← Back to Login` link inside card; localized `/{locale}/login`; added `autocomplete="email"` | None | **DONE** |
| `LV-015` Onboarding (`/onboarding`) | No route, controller, Blade view, or DB schema | Not built (out of scope — requires backend work) | **Backend needed:** `users.onboarding_completed_at` column, `category_user` pivot table, optional WebAuthn package/migration, `GET/POST /onboarding` & `POST /onboarding/skip`, post-signup redirect hook | **MISSING_SCREEN** |
| `LV-016` Catalog / Browse | `"12 book(s) found"` unpluralized EN & `"১২ টি"` spacing BN; verbose filter chips; `28px` category pills; `amber-50` suggestion banner | Updated EN/BN plural copy (`12 books found`, `১২টি বই পাওয়া গেছে`); concise chips (`All`, `Free`, `Paid`, `Premium`); bumped category pills to `min-h-10`; replaced amber suggestion box with `#EEF0FB`/`#3E4BB3` | Pagination UI only renders when `>12` books exist (local seed has `12`) | **DONE** |
| `LV-017` Search | Breadcrumb omitted `Search`; empty search had no shortcuts to Free Classics or categories; unpluralized result count | Added `Search` / `অনুসন্ধান` breadcrumb; added `Browse Free Classics` CTA + top 5 category pills to empty-search card; fixed count copy | None | **DONE** |
| `LV-018` Category Detail | Inherited `book(s)` / `টি` spacing and small category chip tap targets from shared catalog view | Fixed via `catalog/browse.blade.php` & `lang/*/catalog.php` | None | **DONE** |
| `LV-019` Book Series Detail | Hardcoded English `"Series"` eyebrow on BN; redundant `"series series"` copy; missing breadcrumb | Localized eyebrow (`বই সিরিজ` / `Book Series`); added breadcrumb; removed redundant suffix | None | **DONE** |
| `LV-020` Author Public Profile | Unpluralized `"book(s)"` / `"follower(s)"` in EN & `"টি"` spacing in BN | Fixed in `lang/en/catalog.php` & `lang/bn/catalog.php` | Breadcrumb `"Authors"` links to `/books` (no dedicated authors index route); sample seed website URL is placeholder | **DONE** |
| `LV-027` Reading Circles Directory | Hardcoded English `"1 member"`, `"Reading:"`, `"Hosted by"`, and modal book option on BN; `/en/clubs` leaked Bengali `"গীতাঞ্জলি"` | Localized all club card & form labels in EN/BN with `BnNumeral`; eager-loaded `title_en` in `ReadingCircleWebController` (`Reading: Gitanjali` verified on `/en/clubs`) | None | **DONE** |
| `LV-028` Shareable Quote Card | Hardcoded English `"Explore Book →"` on BN; no Copy Link button | Localized button (`বইটি দেখুন →` / `Explore Book →`); added instant `Copy Link` button with feedback | No locale-prefixed `/en/quotes/...` route (uses session locale) | **DONE** |
| `LV-029` Audiobook Player | Dark `brand-deep` card + `text-amber-*`; hardcoded English (`Online`, `5 min`, `Loading chapters…`); contradictory empty message; Round 2 stale CSS blew cover to `798×1198px` | Rebuilt as white `#FFFFFF` Quiet Daylight card with inline `.audio-card-grid` (`220px 1fr`, `440px` card height); removed all amber text; 100% EN/BN localized with BN digits; clear `previewUnavailable` copy | Sample audio files are not uploaded in local SQLite seed; uses native `<audio controls>` element | **DONE** |
| `LV-048` Help Center & FAQs | Missing FAQ search bar (`LV-048` Stitch spec) | Added calm mist hero + live client-side Alpine FAQ search input (verified filtering `6`→`3` on `"bKash"`) | Category filter chips not added; `/support` CTA redirects guests to `/login` | **DONE** |
| `LV-049` Book Copyright & License | Legacy emerald badges; severe EN↔BN cross-locale leaks (Bengali values on EN page & English defaults on BN page) | Replaced emerald with `#E6F3F7` & `#EEF0FB`; added bidirectional display translation mapping in `book-license.blade.php` (`0` BN chars on EN page verified) | BN decision subtitle keeps parenthetical `"(DRM-Free)"` | **DONE** |
| `LV-050` Legal, Royalty & Publishing Guide | Hardcoded English `"LearnVow Policy · Updated"`; missing sticky policy sidebar nav | Added `12-col` layout with sticky sidebar nav (`Privacy`, `Terms`, `Refund`, `Copyright`, `Royalty`, `Publishing Guide`); localized eyebrow & date digits | Publishing guide body copy mentions raw `"/become-author"` & `"Cloudflare R2"` text (controller copy) | **DONE** |
| `LV-093` Reset Password | Missing `autocomplete="email"` / `"new-password"`; missing `← Back to Login` link | Added `autocomplete` attributes & `min-h-11` `← Back to Login` link | No show/hide password toggle; unprefixed route inherits session locale | **DONE** |
| `LV-094` Reading Circle Room | Hardcoded English `"Hosted by"`, `"member"`, `"View Book →"` on BN; Latin digits in timestamps; amber/emerald moderation pills; missing breadcrumb | Added breadcrumb; localized all strings & BN digits; swapped amber/emerald moderation pills for Quiet Daylight slate/teal/periwinkle; localized join link | None | **DONE** |
| `LV-095` Blog Index | Plain 2-col grid; missing featured hero & topic filter chips; `20px` `"Read article →"` link; Latin dates on BN | Upgraded to featured hero card + client-side Alpine topic pills + `lg:grid-cols-3` grid; bumped CTA to `min-h-10`; localized dates with `BnNumeral` | Articles currently have no cover images in controller array | **DONE** |
| `LV-096` Blog Article Detail | `20px` `"← Back to all articles"` tap target; Latin date on BN | Bumped back link to `min-h-11`; localized date with `BnNumeral` | No reading-time estimate, share buttons, or related articles (controller data only) | **DONE** |
| `LV-097` Branded 404 | `/bn/*` URLs rendered English 404 (bypassed locale middleware) | Added `/bn` path prefix + `learnvow_locale` cookie + session detection in `errors/404.blade.php` (`"এই পেজটি পাওয়া যায়নি"` verified!) | None | **DONE** |
| `LV-098` Branded 403 | `23px` `"Visit Help Center →"` tap target; `/bn` fallback check | Bumped link to `min-h-11`; added `/bn` path prefix + cookie + session detection (verified HTTP `403` on `/books/an-afternoon-in-dhaka/download-free`) | Generic message does not specify reason (e.g., paid book requires purchase/Premium) | **DONE** |

---

## 3. Verification Screenshots (`qa-reports/screenshots/shared/`)

- `shared-lv001-home-en.png` — Desktop EN Home (`1280×800`)
- `shared-lv001-home-bn-mobile.png` — Mobile BN Home (`375×812`)
- `shared-lv002-book-en.png` — Desktop EN Book Detail
- `shared-lv049-license-en.png` — Desktop EN License (0 Bengali leaks)
- `shared-lv049-license-bn.png` — Desktop BN License
- `shared-lv003-reader-desktop.png` — Desktop Reader (Quiet Daylight `#F6F8FA` / `#FFFFFF` default)
- `shared-lv003-reader-mobile.png` — Mobile `375px` Reader (`40px` toolbar + `Aa` More Tools)
- `shared-lv029-audiobook-en.png` — Desktop EN Audiobook (`220px 1fr` white card)
- `shared-lv029-audiobook-bn.png` — Desktop BN Audiobook (Bengali numerals & labels)
- `shared-lv004-login-en.png` — Desktop EN Login (`5fr 7fr` split card, OTP tab)
- `shared-lv011-register-bn.png` — Desktop BN Register (`নতুন অ্যাকাউন্ট` tab)
- `shared-lv004-login-mobile.png` — Mobile `375px` Login
- `shared-lv048-help-en.png` — Desktop EN Help Center (with live FAQ search)
- `shared-lv050-legal-bn.png` — Desktop BN Legal Policy (with sticky sidebar nav)
- `shared-lv095-blog-en.png` — Desktop EN Blog Index (featured hero + topic chips + 3-col grid)
- `shared-lv097-404-bn.png` — Desktop BN Branded 404
