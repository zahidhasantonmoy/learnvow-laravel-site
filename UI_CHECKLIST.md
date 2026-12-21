# LearnVow — Code-Verified UI Checklist (`UI_CHECKLIST.md`)

> **Audit Date:** 2026-12-17  
> **Design System:** Direction 2 — **Quiet Daylight** (`#F6F8FA` canvas, `#FFFFFF` cards, `#DCE4EC` borders, `#0F5C73` ocean-teal primary, `#5B6AD0` periwinkle accent, folded-page SVG emblem, bilingual EN/BN)  
> **Evidence Sources:** Actual Laravel codebase (`laravel/database/seeders/RolesAndSuperAdminSeeder.php`, `laravel/routes/web.php`, `laravel/app/Http/Middleware/*`, `laravel/app/Policies/*`, `laravel/app/Providers/Filament/*`, `laravel/app/Filament/*`, `laravel/resources/views/*`) compared directly against live **Stitch MCP** (`list_screens` across all 7 role projects).

---

## 1. Roles Discovered From Code

All **7 launch roles** are seeded in `laravel/database/seeders/RolesAndSuperAdminSeeder.php` (guard `web`, via `spatie/laravel-permission`) and enforced through middleware (`EnsureAccountIsActive`, `EnsureApprovedAuthor`, `EnsureEmailIsVerifiedForPurchase`, `EnsurePremiumAccess`, `RedirectWrongRoleOnPartnerLogin`), 19 Policies (`laravel/app/Policies/*.php`), and 2 Filament Panel Providers (`AdminPanelProvider` at `/admin`, `PrintPartnerPanelProvider` at `/print-partner`).

| # | Role (`web` guard) | Code Enforcement | Stitch Project (`projectId`) | Stitch Screens Present |
|---:|---|---|---|---:|
| 1 | `guest` *(implicit unauthenticated)* | Public routes (`public.cache:60`, `SetLocale`), `books.browse` | `LearnVow Web 01 Guest` (`5462844347298577282`) | **30 / 30** (120 nodes) |
| 2 | `reader` *(default logged-in user)* | `auth`, `EnsureAccountIsActive`, `EnsureEmailIsVerifiedForPurchase` | `LearnVow Web 02 Reader` (`5506302507857505807`) | **30 / 30** (92 nodes) |
| 3 | `author` *(add-on role on Reader)* | `EnsureApprovedAuthor`, `/author/*` route group | `LearnVow Web 03 Author` (`9903581268569942816`) | **8 / 13** (32 nodes) |
| 4 | `admin` | `AdminPanelProvider` (`/admin`), 19 Policies (no settings/pricing/roles/payouts) | `LearnVow Web 04 Admin` (`17560532097170960458`) | **10 / 15** (40 nodes) |
| 5 | `support` *(Support / Moderator)* | `AdminPanelProvider` (`/admin`), `SupportTicketPolicy`, `ReportPolicy`, `ReviewPolicy`, `FaqPolicy` | `LearnVow Web 05 Support` (`1202769670594585872`) | **8 / 8** (32 nodes) |
| 6 | `print-partner` *(external)* | `PrintPartnerPanelProvider` (`/print-partner`), `RedirectWrongRoleOnPartnerLogin`, `PrintOrderPolicy` | `LearnVow Web 06 Print Partner` (`11860828161839226307`) | **5 / 5** (20 nodes) |
| 7 | `super-admin` *(single owner account)* | `Gate::before`, `PlatformSettingPolicy`, `RolePolicy`, `UserPolicy`, `AuthorPayoutPolicy`, `AuditLogPolicy` | `LearnVow Web 07 Super Admin` (`276072977032959623`) | **10 / 13** (40 nodes) |

---

## 2. Executive Status Summary

### Status Definitions
- **`APPLIED`** — Exists in Laravel, matching design exists in Stitch MCP, and Quiet Daylight UI is applied in actual code (zero legacy `#FDF8EE`/`#1B5E3B`/`#0D3A26` styling).
- **`PARTIAL`** — Exists in both Laravel and Stitch MCP, Quiet Daylight is partially applied, but specific legacy hex tokens or structural parity gaps remain in code.
- **`NOT_APPLIED`** — Exists in Laravel, but still uses legacy warm-cream/forest-green CSS (`#1B5E3B`, `#0D3A26`, `#FDF8EE`, `#FAF5EA`).
- **`NO_DESIGN`** — Exists in Laravel (with Quiet Daylight styling already coded unless noted), but has **0 nodes** in Stitch MCP (`list_screens`).
- **`MISSING_SCREEN`** — Design exists in Stitch MCP, but the route/Blade view is missing in Laravel.

### Counts Across All 114 Mapped Screens + 3 PDF/Download Templates

| Group / Role | Total Entries | `DONE` *(browser-verified)* | `APPLIED` | `PARTIAL` | `NOT_APPLIED` | `NO_DESIGN` | `MISSING_SCREEN` |
|---|---:|---:|---:|---:|---:|---:|---:|
| **Shared / Public (Guest)** | 30 | 28 | 0 | 0 | 0 | 0 | 2 |
| **Reader** | 31 *(30 + invoice PDF)* | 0 | 23 | 0 | 0 | 8 | 0 |
| **Author** | 14 *(13 + payout PDF)* | 0 | 8 | 0 | 0 | 6 | 0 |
| **Admin** | 15 | 15 | 0 | 0 | 0 | 0 | 0 |
| **Support / Moderator** | 8 | 8 | 0 | 0 | 0 | 0 | 0 |
| **Print Partner** | 5 | 5 | 0 | 0 | 0 | 0 | 0 |
| **Super Admin** | 13 | 13 | 0 | 0 | 0 | 0 | 0 |
| **Total** | **116** | **69** | **31** | **0** | **0** | **14** | **2** |

> **Stitch Variant Note (from live `list_screens`):** In Stitch MCP, `01 Guest` (30), `02 Reader` (23), and `03 Author` (8) currently have `Desktop EN` (2x duplicate) + `Desktop BN` + `Mobile EN`, with `Mobile BN` not yet generated in Stitch. Laravel implements responsive EN & BN mobile (`375px`) via `layouts/app.blade.php` and Tailwind responsive utilities.

---

## 3. Shared / Public Screens (Guest — `LearnVow Web 01 Guest`)

*All public routes (`/` and `/{locale}/...`), shared auth entry screens, public reader/audio samples, help/legal/blog, and branded error pages. Audited locally on `http://127.0.0.1:8000` (Desktop `1280×800` & Mobile `375×812`, EN & BN). Full report: `qa-reports/shared-ui-ux-audit.md`; screenshots: `qa-reports/screenshots/shared/`.*

| Screen ID | Screen Name | Route(s) | Blade File | Matching Stitch Screen | Status | Code-Verified Notes |
|---|---|---|---|---|---|---|
| `LV-001` | Home | `/`, `/{locale}` | `resources/views/catalog/home.blade.php` | `LV-001 Home` | **`DONE`** | Browser-verified EN/BN Desktop & Mobile (`shared-lv001-home-en.png`, `shared-lv001-home-bn-mobile.png`). Fixed search placeholder clipping, BN digit toggle, localized login URLs, cover tone. |
| `LV-002` | Book Detail | `/books/{slug}`, `/{locale}/books/{slug}` | `resources/views/catalog/book-detail.blade.php` | `LV-002 Book Detail` | **`DONE`** | Browser-verified EN/BN (`shared-lv002-book-en.png`). Zero emerald/amber badges, localized BN cover category, `min-h-9` License pill. |
| `LV-003` | EPUB Reader — Main View | `/reader/{slug}` | `resources/views/reader/show.blade.php` | `LV-003 EPUB Reader — Main View` | **`DONE`** | Browser-verified Desktop & Mobile (`shared-lv003-reader-desktop.png`, `shared-lv003-reader-mobile.png`). Default Quiet Daylight `#F6F8FA` / `#FFFFFF` (Paper opt-in), `40px` mobile toolbar, 0 unlabeled inputs. |
| `LV-004` | Login | `/login`, `/{locale}/login` | `resources/views/auth/login.blade.php` | `LV-004 Login` | **`DONE`** | Browser-verified EN/BN Desktop & Mobile (`shared-lv004-login-en.png`, `shared-lv004-login-mobile.png`). `5fr 7fr` split card, vanilla-JS tabs, static `type="password"` + Show/Hide, `#0F5C73` CTAs. |
| `LV-005` | Reader — TOC & In-Book Search | `/reader/{slug}#toc` | `resources/views/reader/show.blade.php` | `LV-005 Reader — TOC & In-Book Search` | **`DONE`** | Browser-verified; locked indicator slate-muted, BN duration `"মিনিট"`. |
| `LV-006` | Reader — Typography & Display Settings | `/reader/{slug}#settings` | `resources/views/reader/show.blade.php` | `LV-006 Reader — Typography & Display Settings` | **`DONE`** | Browser-verified; BN line-height numerals, mobile `More Tools` inside `Aa` drawer. |
| `LV-007` | Reader — Bengali/English Dictionary Popup | `/reader/{slug}#dictionary` | `resources/views/reader/show.blade.php` | `LV-007 Reader — Bengali/English Dictionary Popup` | **`DONE`** | Browser-verified; reachable on both Desktop & Mobile (`Aa` → `More Tools`). |
| `LV-010` | PDF Fixed-Layout Reader | `/reader/{slug}` *(PDF mode)* | `resources/views/reader/show.blade.php` | `LV-010 PDF Fixed-Layout Reader` | **`DONE`** | Browser-verified container/toolbar; `#EDF2F6` Quiet Daylight backdrop. |
| `LV-011` | Register Account | `/login#register` (`POST /register`) | `resources/views/auth/login.blade.php` | `LV-011 Register Account` | **`DONE`** | Browser-verified EN/BN (`shared-lv011-register-bn.png`); dedicated vanilla-JS tab inside `login.blade.php`, static `type="password"`, `autocomplete="new-password"`. |
| `LV-012` | Phone OTP Verification | `/login#otp` (`POST /login/otp/verify`) | `resources/views/auth/login.blade.php` | `LV-012 Phone OTP Verification` | **`DONE`** | Browser-verified Step 1 UI inside `login.blade.php` (no real SMS sent); `autocomplete="one-time-code"` & centered monospace input. |
| `LV-013` | Google Sign-In & Account Linking | `/auth/google/redirect`, `/auth/google/callback` | *(None — controller redirect only)* | `LV-013 Google Sign-In & Account Linking` | **`MISSING_SCREEN`** | Deferred — requires backend pending-link session/token flow + `GET/POST /auth/google/link`. |
| `LV-014` | Forgot Password | `/forgot-password`, `/{locale}/forgot-password` | `resources/views/auth/forgot-password.blade.php` | `LV-014 Forgot Password` | **`DONE`** | Browser-verified EN/BN; added `← Back to Login` (`min-h-11`), localized login link, `autocomplete="email"`. |
| `LV-015` | Onboarding (Language, Interests & Passkey) | `/onboarding` *(not defined)* | *(None)* | `LV-015 Onboarding (Language, Interests & Passkey)` | **`MISSING_SCREEN`** | Deferred — requires backend `onboarding_completed_at`, `category_user` pivot, and WebAuthn/Passkey tables & routes. |
| `LV-016` | Catalog / Browse & Filters | `/books`, `/{locale}/books` | `resources/views/catalog/browse.blade.php` | `LV-016 Catalog / Browse & Filters` | **`DONE`** | Browser-verified EN/BN; plural copy fixed, concise chips, `min-h-10` category pills, zero amber. |
| `LV-017` | Search (Bangla, English & Transliteration) | `/search`, `/{locale}/search` | `resources/views/catalog/browse.blade.php` | `LV-017 Search` | **`DONE`** | Browser-verified populated & empty states; Search breadcrumb + Free Classics/category shortcuts. |
| `LV-018` | Categories & Category Detail | `/categories/{slug}`, `/{locale}/categories/{slug}` | `resources/views/catalog/browse.blade.php` | `LV-018 Categories & Category Detail` | **`DONE`** | Browser-verified EN/BN; shares fixed catalog layout & i18n copy. |
| `LV-019` | Book Series Detail | `/series/{slug}`, `/{locale}/series/{slug}` | `resources/views/catalog/series.blade.php` | `LV-019 Book Series Detail` | **`DONE`** | Browser-verified EN/BN; localized `"বই সিরিজ"` eyebrow, breadcrumb added, redundant text removed. |
| `LV-020` | Author Public Profile | `/authors/{slug}`, `/{locale}/authors/{slug}` | `resources/views/catalog/author.blade.php` | `LV-020 Author Public Profile` | **`DONE`** | Browser-verified EN/BN; fixed `books`/`followers` copy & BN spacing. |
| `LV-027` | Reading Circles (Book Clubs) Directory | `/clubs`, `/{locale}/clubs` | `resources/views/clubs/index.blade.php` | `LV-027 Reading Circles Directory` | **`DONE`** | Browser-verified EN/BN (`Reading: Gitanjali` fixed on `/en/clubs` + BN labels localized). |
| `LV-028` | Shareable Quote Card Public Page | `/quotes/{token}` | `resources/views/engagement/quote-card.blade.php` | `LV-028 Shareable Quote Card Public Page` | **`DONE`** | Browser-verified (`1200×630` SVG renders); added `Copy Link` & localized `Explore Book →`. |
| `LV-029` | Audiobook Player | `/audiobook/{slug}` | `resources/views/reader/audiobook.blade.php` | `LV-029 Audiobook Player` | **`DONE`** | Browser-verified EN/BN Desktop & Mobile (`shared-lv029-audiobook-en.png`, `shared-lv029-audiobook-bn.png`). White `#FFFFFF` card (`220px 1fr`), 0 amber, 100% BN localized. |
| `LV-048` | Help Center & Searchable FAQs | `/help`, `/{locale}/help` | `resources/views/legal/faq.blade.php` | `LV-048 Help Center & Searchable FAQs` | **`DONE`** | Browser-verified EN/BN (`shared-lv048-help-en.png`); live Alpine FAQ search filters `6`→`3` on `"bKash"`. |
| `LV-049` | Book Copyright & License Page | `/books/{slug}/license`, `/{locale}/books/{slug}/license` | `resources/views/catalog/book-license.blade.php` | `LV-049 Book Copyright & License Page` | **`DONE`** | Browser-verified EN/BN (`shared-lv049-license-en.png`, `shared-lv049-license-bn.png`). Zero emerald, zero cross-locale leaks. |
| `LV-050` | Legal Policies, Royalty & Publishing Guide | `/legal/{slug}`, `/royalty-policy`, `/publishing-guide` | `resources/views/legal/show.blade.php` | `LV-050 Legal Policies, Royalty & Publishing Guide` | **`DONE`** | Browser-verified EN/BN (`shared-lv050-legal-bn.png`); sticky sidebar nav & localized updated date. |
| `LV-093` | Reset Password | `/reset-password/{token}` | `resources/views/auth/reset-password.blade.php` | `LV-093 Reset Password` | **`DONE`** | Browser-verified; added `autocomplete` attrs & `← Back to Login` (`min-h-11`). |
| `LV-094` | Reading Circle Room & Discussion | `/clubs/{slug}`, `/{locale}/clubs/{slug}` | `resources/views/clubs/show.blade.php` | `LV-094 Reading Circle Room & Discussion` | **`DONE`** | Browser-verified EN/BN; breadcrumb, localized labels/digits, Quiet Daylight moderation pills. |
| `LV-095` | Blog Index | `/blog`, `/{locale}/blog` | `resources/views/blog/index.blade.php` | `LV-095 Blog Index` | **`DONE`** | Browser-verified EN/BN (`shared-lv095-blog-en.png`); featured hero + topic chips + 3-col grid. |
| `LV-096` | Blog Article Detail | `/blog/{slug}`, `/{locale}/blog/{slug}` | `resources/views/blog/show.blade.php` | `LV-096 Blog Article Detail` | **`DONE`** | Browser-verified EN/BN; `min-h-11` back link, BN date digits. |
| `LV-097` | Branded 404 Not Found Page | `/*` *(HTTP 404)* | `resources/views/errors/404.blade.php` | `LV-097 Branded 404 Not Found Page` | **`DONE`** | Browser-verified EN/BN (`shared-lv097-404-bn.png`); `/bn/*` renders Bengali 404 with inline search. |
| `LV-098` | Branded 403 Access Denied Page | `/*` *(HTTP 403)* | `resources/views/errors/403.blade.php` | `LV-098 Branded 403 Access Denied Page` | **`DONE`** | Browser-verified HTTP `403` EN/BN; `min-h-11` Help link, `/bn` prefix detection. |

---

## 4. Reader Role (`LearnVow Web 02 Reader`)

*Authenticated routes (`auth`, `EnsureAccountIsActive`). Note: 7 screens (`LV-008`, `LV-009`, `LV-022`, `LV-023`, `LV-024`, `LV-032`, `LV-034`) are implemented with Quiet Daylight in Laravel but have **0 nodes** in Stitch MCP (`NO_DESIGN`).*

| Screen ID | Screen Name | Route(s) | Blade File | Matching Stitch Screen | Status | Code-Verified Notes |
|---|---|---|---|---|---|---|
| `LV-008` | Reader — Highlight, Note & Bookmark Sheet | `/reader/{slug}#highlight` | `resources/views/reader/show.blade.php` | *(Missing in Stitch)* | **`NO_DESIGN`** | Exists in Laravel (`reader/show.blade.php`, Quiet Daylight), 0 nodes in Stitch MCP. |
| `LV-009` | Reader — Book Notebook | `/reader/{slug}/notebook` | `resources/views/reader/notebook.blade.php` | *(Missing in Stitch)* | **`NO_DESIGN`** | Exists in Laravel (`#0F5C73` theme-color, zero legacy hex), 0 nodes in Stitch MCP. |
| `LV-021` | My Library | `/my-library`, `/library`, `/{locale}/my-library` | `resources/views/reader/library.blade.php` | `LV-021 My Library` | **`DONE`** | Extends `layouts.app`; all EN/BN labels including Wishlist/Collections/Browse pills localized; i18n fixes: "Owned"/"Subscription" source labels, "Progress:"/"অগ্রগতি:", "Continue Reading"/"পড়া চালিয়ে যান", "Start Reading"/"পড়া শুরু করুন", "Details"/"বিস্তারিত"; Quiet Daylight tokens verified. |
| `LV-022` | Offline Library & Downloads Manager | `/offline-library` | `resources/views/reader/offline-library.blade.php` | *(Missing in Stitch)* | **`DONE`** | Exists in Laravel (`layouts.app`, zero legacy hex), 0 nodes in Stitch MCP; i18n fixes: Bengali localization of "Downloaded Chapters"/"Your Library Books"/"Open Reader →"/"Clear All Offline Storage"/"Inspecting browser storage…" via `launch.pwa` locale; Quiet Daylight tokens verified. |
| `LV-023` | Wishlist | `/wishlist` | `resources/views/engagement/wishlist.blade.php` | *(Missing in Stitch)* | **`DONE`** | Exists in Laravel (`layouts.app`, zero legacy hex), 0 nodes in Stitch MCP; BN localization: "উইশলিস্ট"/"Remove"/"Added to wishlist"/"Removed from wishlist"/"Your wishlist is empty" fully localized. |
| `LV-024` | Collections & Custom Shelves | `/collections` | `resources/views/engagement/collections.blade.php` | *(Missing in Stitch)* | **`DONE`** | Exists in Laravel (`layouts.app`, zero legacy hex), 0 nodes in Stitch MCP; BN localization: "কলেকশন ও শেলফ"/"নতুন শেলফ তৈরি করুন"/"শেলফের নাম"/"বিবরণ (ঐচ্ছিক)"/"শেলফ তৈরি করুন"/"বই যোগ করুন"/"উপরে নিন"/"নীচে নিন"/"Your library shelf to store books for later reading" fully localized via `engagement.collections.*` locale strings. |
| `LV-025` | Reading Stats, Goals & Streaks | `/reading-stats` | `resources/views/engagement/reading-stats.blade.php` | `LV-025 Reading Stats, Goals & Streaks` | **`DONE`** | Extends `layouts.app`; Quiet Daylight tokens, zero legacy hex; i18n fixes: "Yearly Target"/"বার্ষিক বইয়ের লক্ষ্য", "Today:"/"আজ:", "Weekly target"/"সাপ্তাহিক বইয়ের লক্ষ্য" localized via `engagement.insights.*`; BnNumeral used throughout. |
| `LV-026` | My Vocabulary List | `/vocabulary` | `resources/views/engagement/vocabulary.blade.php` | `LV-026 My Vocabulary List` | **`DONE`** | Extends `layouts.app`; Quiet Daylight tokens, zero legacy hex; BN localization: "আমার শব্দভাণ্ডার ও ফ্ল্যাশকার্ড"/"শব্দভাণ্ডারে সংরক্ষণ করুন"/"শব্দভাণ্ডার ফ্ল্যাশকার্ড কুইজ"/"ফ্ল্যাশকার্ড অনুশীলন করুন"/"অর্থ দেখুন"/"আমার জানা ছিল"/"আবার অনুশীলন করব"/"রিডার অভিধানে শব্দ ট্যাপ করে আপনার ব্যক্তিগত শব্দভাণ্ডার তৈরি করুন" fully localized via `engagement.vocabulary.*`. |
| `LV-030` | LearnVow Premium & 7-Day Free Trial | `/subscription` | `resources/views/billing/subscription.blade.php` | `LV-030 LearnVow Premium & 7-Day Free Trial` | **`DONE`** | Extends `layouts.app`; Quiet Daylight tokens, zero legacy hex; i18n fixes: "Subscribe"/"সাবস্ক্রাইব করুন", "7-day free trial"/"7 দিনের মুক্ত পরীক্ষা", "Subscribe now"/"এখন সাবস্ক্রাইব করুন", "Trial ends"/"পরীক্ষা শেষ", billing cycle labels via `billing.subscription.*` locale; BN numerals throughout. |
| `LV-031` | Per-Book Checkout | `/checkout/books/{slug}` | `resources/views/billing/checkout.blade.php` | `LV-031 Per-Book Checkout` | **`DONE`** | Extends `layouts.app`; Quiet Daylight tokens, zero legacy hex; i18n fixes: "Place Order"/"অর্ডার দিন", "Pay with bKash/Nagad"/"bKash/Nagad দিয়ে প Abt payment", "Enter TrxID"/"TrxID প্রবেশ করুন", "Verify TrxID"/"TrxID যাচাই করুন", coupon labels "Apply coupon"/"কুপন প্রয়োগ করুন", "BOOK_NAME will cost TAKA PRICE" fully localized via `billing.checkout.*`. |
| `LV-032` | Manual bKash / Nagad TrxID Submission | `/checkout/books/{slug}#trx` | `resources/views/billing/checkout.blade.php` | *(Missing in Stitch)* | **`DONE`** | Exists in Laravel (`billing/checkout.blade.php`), 0 nodes in Stitch MCP; i18n fixes: "Enter bKash number"/"bKash নম্বর প্রবেশ করুন", "Enter Nagad number"/"Nagad নম্বর প্রবেশ করুন", "Submit TrxID"/"TrxID জমা দিন", "Payment verified!"/"পেমেন্ট যাচাই করা!", pending-to-paid status transition labels via `billing.checkout.*` locale; BN numerals throughout. |
| `LV-033` | Order Detail, Fix TrxID & PDF Invoice | `/orders/{order}` | `resources/views/billing/order-show.blade.php` | `LV-033 Order Detail, Fix TrxID & PDF Invoice` | **`DONE`** | Extends `layouts.app`; Quiet Daylight tokens, zero legacy hex; i18n: BN/EN labels for order details, TrxID field, fee breakdown, status badges, PDF invoice link, and "Download invoice" CTA via `lang/bn/order.php` / `lang/en/order.php`. Invoice PDF uses Quiet Daylight colors (`#0F5C73`, `#0B4759`, `#F6F8FA`, `#DCE4EC`). |
| — *(PDF)* | Order PDF Invoice Download | `/orders/{order}/invoice` | `resources/views/billing/invoice-pdf.blade.php` | *(Sub-asset of `LV-033`)* | **`NO_DESIGN`** | Quiet Daylight applied (`#0F5C73`, `#0B4759`, `#F6F8FA`, `#DCE4EC`, zero legacy hex); no separate Stitch screen. |
| `LV-034` | Account Balance & Top-Up | `/wallet` | `resources/views/billing/wallet.blade.php` | *(Missing in Stitch)* | **`DONE`** | Exists in Laravel (`Account Balance` / `অ্যাকাউন্ট ব্যালেন্স`, Quiet Daylight), 0 nodes in Stitch MCP; i18n: BN/EN labels for current balance, top-up heading, select amount, submit top-up, ledger heading, ledger empty, balance after, redeem gift link; BN numerals throughout. |
| `LV-035` | Gift a Book & Redeem Gift Code | `/gifts/redeem` | `resources/views/billing/gift-redeem.blade.php` | `LV-035 Gift a Book & Redeem Gift Code` | **`DONE`** | Extends `layouts.app`; Quiet Daylight tokens, zero legacy hex; i18n: BN/EN labels for redeem title, code placeholder, redeem button, success message via `lang/bn/gift.php` / `lang/en/gift.php`. |
| `LV-036` | Coupons & Promo Code Sheet | `/checkout/books/{slug}#coupon` | `resources/views/billing/checkout.blade.php` | `LV-036 Coupons & Promo Code Sheet` | **`DONE`** | Extends `layouts.app`; Quiet Daylight tokens; i18n: BN/EN labels for coupon placeholder, apply coupon CTA, coupon minimum order notice, coupon already used notice via `lang/bn/billing.php` / `lang/en/billing.php`. |
| `LV-037` | Order History | `/orders` | `resources/views/billing/orders.blade.php` | `LV-037 Order History` | **`DONE`** | Extends `layouts.app`; Quiet Daylight tokens, zero legacy hex; i18n: BN/EN labels for history heading, empty state, and event row event_type display via `lang/bn/billing.php` / `lang/en/billing.php`. |
| `LV-038` | Account Profile & Preferences | `/account/profile` | `resources/views/account/profile.blade.php` | `LV-038 Account Profile & Preferences` | **`APPLIED`** | Extends `layouts.app`; Quiet Daylight tokens, zero legacy hex. |
| `LV-039` | Account Deletion & Data Privacy | `/account/profile#delete` | `resources/views/account/profile.blade.php` | `LV-039 Account Deletion & Data Privacy` | **`APPLIED`** | Section inside `account/profile.blade.php`. |
| `LV-040` | Active Devices (3-Device Limit) | `/account/devices` | `resources/views/account/devices.blade.php` | `LV-040 Active Devices` | **`APPLIED`** | Extends `layouts.app`; multiline `@php` fixed, zero legacy hex. |
| `LV-041` | Print-on-Demand (BD POD) Checkout | `/books/{slug}/print` | `resources/views/print/checkout.blade.php` | `LV-041 Print-on-Demand Checkout` | **`APPLIED`** | Extends `layouts.app`; Quiet Daylight tokens, zero legacy hex. |
| `LV-042` | Licensed Watermarked Print-Ready PDF | `/books/{slug}/print#pdf`, `/print-pdfs/{pdfDownload}/download` | `resources/views/print/checkout.blade.php`, `resources/views/print/watermarked-pdf.blade.php` | `LV-042 Licensed Watermarked Print-Ready PDF` | **`APPLIED`** | Quiet Daylight + mPDF (`HindSiliguri` TTF, OTL shaping) verified via PNG renders. |
| `LV-043` | Print Order Tracking | `/print-orders` | `resources/views/print/orders.blade.php` | `LV-043 Print Order Tracking` | **`APPLIED`** | Extends `layouts.app`; Quiet Daylight tokens, zero legacy hex. |
| `LV-044` | Support Tickets & New Ticket | `/support`, `/support-tickets`, `/{locale}/support` | `resources/views/support/index.blade.php` | `LV-044 Support Tickets & New Ticket` | **`APPLIED`** | Extends `layouts.app`; Quiet Daylight tokens, zero legacy hex. |
| `LV-045` | Support Ticket Thread | `/support#thread` | `resources/views/support/index.blade.php` | `LV-045 Support Ticket Thread` | **`APPLIED`** | Thread panel inside `support/index.blade.php`. |
| `LV-046` | Notifications Inbox & Preferences | `/notifications` | `resources/views/engagement/notifications.blade.php` | `LV-046 Notifications Inbox & Preferences` | **`DONE`** | Extends `layouts.app`; multiline `@php` fixed, zero legacy hex; i18n fixes: "নোটিফিকেশন সেন্টার"/"সবগুলো পঠিত হিসাবে চিহ্নিত করুন"/"পঠিত করুন"/"কোনো নতুন নোটিফিকেশন নেই" fully localized via `engagement.notifications.*`. |
| `LV-047` | Refer & Earn | `/referrals` | `resources/views/engagement/referrals.blade.php` | `LV-047 Refer & Earn` | **`DONE`** | Extends `layouts.app`; Quiet Daylight tokens, zero legacy hex; BN localization: "বন্ধুদের আমন্ত্রণ জানান ও ফ্রি প্রিমিয়াম পান"/"আপনার ইনভাইট কোড"/"শেয়ার করার লিংক"/"এই মাসে ব্যবহৃত পুরস্কার: :used / :cap"/"মোট বোনাস প্রিমিয়াম দিন"/"রেফারেল ইনভাইট কোড (ঐচ্ছিক — ৭ দিন প্রিমিয়াম পান)"/"রেফারেল ইতিহাস"/"এখনো কোনো রেফারেল নেই" fully localized via `engagement.referrals.*`. |
| `LV-051` | Become an Author (Application & Pending) | `/become-author` | `resources/views/author/apply.blade.php` | `LV-051 Become an Author` | **`APPLIED`** | Standalone page with Quiet Daylight runtime CSS (`#F6F8FA`, `#0F5C73`) & folded-page SVG logo. |
| `LV-099` | Vocabulary Flashcard Quiz | `/vocabulary/quiz` | `resources/views/engagement/vocabulary-quiz.blade.php` | `LV-099 Vocabulary Flashcard Quiz` | **`APPLIED`** | Extends `layouts.app`; multiline `@php` fixed, zero legacy hex. |
| `LV-100` | Email & Phone Purchase Verification Gates | `/email/verify`, `/phone/verify` | `resources/views/auth/verify-email.blade.php`, `resources/views/auth/verify-phone.blade.php` | `LV-100 Email & Phone Purchase Verification Gates` | **`APPLIED`** | Both extend `layouts.app`; Quiet Daylight tokens, zero legacy hex. |
| `LV-101` | Abuse & Copyright Takedown Report Form | `/reports/create` | `resources/views/engagement/report-create.blade.php` | `LV-101 Abuse & Copyright Takedown Report Form` | **`APPLIED`** | Extends `layouts.app`; 48h SLA badge, EN & formal `আপনি` BN translations. |

---

## 5. Author Role (`LearnVow Web 03 Author`)

*Protected by `EnsureApprovedAuthor` under `/author/*`. All studio pages extend `layouts/app.blade.php` and include `author/_nav.blade.php` (periwinkle `Author Studio` pill + `← Switch to Reader`). Note: 5 Part-1 screens have 0 nodes in Stitch MCP (`NO_DESIGN`), and `payout-statement-pdf.blade.php` still has legacy CSS (`NOT_APPLIED`).*

| Screen ID | Screen Name | Route(s) | Blade File | Matching Stitch Screen | Status | Code-Verified Notes |
|---|---|---|---|---|---|---|
| `LV-052` | Author Studio Dashboard | `/author/dashboard` | `resources/views/author/dashboard.blade.php` | *(Missing in Stitch)* | **`DONE`** | Browser-verified (BN & EN, `1280×800` & `375×812`); localized book types/pre-order label, `0` overflow/console errors; 0 nodes in Stitch MCP. |
| `LV-053` | Author — My Books List | `/author/books` | `resources/views/author/books.blade.php` | *(Missing in Stitch)* | **`DONE`** | Browser-verified (BN & EN, `1280×800` & `375×812`); accessible `<label for="status-filter">`, localized filter/badges/counts, `0` overflow/console errors; 0 nodes in Stitch MCP. |
| `LV-054` | Author — Create/Edit Book & Direct R2 Upload | `/author/books/create`, `/author/books/{book}/edit` | `resources/views/author/book-form.blade.php` | *(Missing in Stitch)* | **`DONE`** | Browser-verified (BN & EN, `1280×800` & `375×812`); localized categories, Step 1/2 guide, Direct-to-R2 labels/aria-labels, `0` overflow/console errors; 0 nodes in Stitch MCP. |
| `LV-055` | Author — Audio Chapters Manager | `/author/audio` | `resources/views/author/audio.blade.php` | `LV-055 Author — Audio Chapters Manager` | **`DONE`** | Browser-verified (BN & EN, `1280×800` & `375×812`); full BN localization + Bengali numerals (`২টি অধ্যায়`, `০৭:০০`), `0` overflow/console errors. |
| `LV-056` | Author — Analytics | `/author/analytics` | `resources/views/author/analytics.blade.php` | `LV-056 Author — Analytics` | **`DONE`** | Browser-verified (BN & EN, `1280×800` & `375×812`); localized KPIs/headers/statuses/ratings, mobile wrapper `overflow-x-auto`, `0` console errors. |
| `LV-057` | Author — Reader Reviews & Replies | `/author/reviews` | `resources/views/author/reviews.blade.php` | `LV-057 Author — Reader Reviews & Replies` | **`DONE`** | Browser-verified (BN & EN, `1280×800` & `375×812`); accessible reply `<label>`, localized status/rating (`৫/৫ ★`)/button, `0` overflow/console errors. |
| `LV-058` | Author — Per-Book Sales Earnings Ledger | `/author/earnings` | `resources/views/author/earnings.blade.php` | *(Missing in Stitch)* | **`DONE`** | Browser-verified (BN & EN, `1280×800` & `375×812`); `মিনিট` unit, localized ledger headers/statuses/numerals, `0` overflow/console errors; 0 nodes in Stitch MCP. |
| `LV-059` | Author — Payouts & Monthly Statements | `/author/payouts` | `resources/views/author/payouts.blade.php` | *(Missing in Stitch)* | **`DONE`** | Browser-verified (BN & EN, `1280×800` & `375×812`); localized progress bar, bKash card, history/statuses, no invalid `max < min`, `0` overflow/console errors; 0 nodes in Stitch MCP. |
| — *(PDF)* | Author Payout Statement PDF | `/author/payouts/{payout}/statement` | `resources/views/author/payout-statement-pdf.blade.php` | *(Sub-asset of `LV-059`)* | **`NO_DESIGN`** | Quiet Daylight + mPDF (`HindSiliguri` TTF, OTL shaping) verified via PNG render; no separate Stitch screen. |
| `LV-060` | Author — Promotions (Free Days & Discounts) | `/author/promotions` | `resources/views/author/promotions.blade.php` | `LV-060 Author — Promotions` | **`APPLIED`** | Extends `layouts.app` + `author/_nav.blade.php`; zero legacy hex. |
| `LV-061` | Author — Studio Settings & bKash Update | `/author/settings` | `resources/views/author/settings.blade.php` | `LV-061 Author — Studio Settings & bKash Update` | **`APPLIED`** | Extends `layouts.app` + `author/_nav.blade.php`; zero legacy hex. |
| `LV-062` | Author — Tax & KYC Verification | `/author/tax-kyc` | `resources/views/author/tax-kyc.blade.php` | `LV-062 Author — Tax & KYC Verification` | **`APPLIED`** | Extends `layouts.app` + `author/_nav.blade.php`; zero legacy hex. |
| `LV-102` | Author — Subscription Reading-Time Pool | `/author/pool` | `resources/views/author/pool.blade.php` | `LV-102 Author — Subscription Reading-Time Pool` | **`APPLIED`** | Extends `layouts.app` + `author/_nav.blade.php`; zero legacy hex. |
| `LV-103` | Author — Print Copies & BD POD Sales | `/author/print-copies` | `resources/views/author/print-copies.blade.php` | `LV-103 Author — Print Copies & BD POD Sales` | **`APPLIED`** | Extends `layouts.app` + `author/_nav.blade.php`; zero legacy hex. |

---

## 6. Admin Role (`LearnVow Web 04 Admin`)

*Served via `AdminPanelProvider` (`/admin`) with `#0F5C73` primary, `#5B6AD0` info, `filament/components/brand-logo.blade.php`, `filament/components/topbar-locale-switcher.blade.php`, and `filament/components/quiet-daylight-styles.blade.php` injected into `HEAD_END`. Note: 5 Part-1 screens have 0 nodes in Stitch MCP (`NO_DESIGN`).*

| Screen ID | Screen Name | Route(s) | Blade / Filament File | Matching Stitch Screen | Status | Code-Verified Notes |
|---|---|---|---|---|---|---|
| `LV-063` | Admin — Operations Dashboard | `/admin` | `Filament: AdminOperationsStatsWidget` | *(Missing in Stitch)* | **`DONE`** | Browser-verified (BN & EN, `1280×800` & `375×812`); Quiet Daylight KPI widget, `0` console errors, `0` overflow; 0 nodes in Stitch MCP. |
| `LV-064` | Admin — Manual Payment TrxID Queue | `/admin/payments` | `Filament: PaymentResource` | *(Missing in Stitch)* | **`DONE`** | Browser-verified (BN & EN, `1280×800`); `894/894` fit (was `1420px`), `ActionGroup`, `BnNumeral::formatMoney`, localized risk flags/statuses/filters, `0` console errors; 0 nodes in Stitch MCP. |
| `LV-065` | Admin — Book Review & Catalog Queue | `/admin/books` | `Filament: BookResource` + `resources/views/filament/modals/book-preview.blade.php` | *(Missing in Stitch)* | **`DONE`** | Browser-verified (BN & EN, `1280×800`); `879/879` fit, `formatBookPrice`, localized statuses/types/actions & preview modal (`var(--lv-warn-text)`), `0` console errors; 0 nodes in Stitch MCP. |
| `LV-066` | Admin — Author Applications & Detail | `/admin/authors`, `/admin/authors/{record}` | `Filament: AuthorResource`, `ViewAuthor` | *(Missing in Stitch)* | **`DONE`** | Browser-verified (BN & EN, `1280×800`); `894/894` fit (was `1057px`), `ActionGroup`, full `infolist()` BN localization, `01799887766` preserved unmasked, `0` console errors; 0 nodes in Stitch MCP. |
| `LV-067` | Admin — Orders & 7-Day Refunds | `/admin/orders` | `Filament: OrderResource` | *(Missing in Stitch)* | **`DONE`** | Browser-verified (BN & EN, `1280×800`); `879/879` fit (was `1121px`), `ActionGroup`, `BnNumeral::formatMoney`, localized types/statuses, `0` console errors; 0 nodes in Stitch MCP. |
| `LV-068` | Admin — Subscriptions Management | `/admin/subscriptions` | `Filament: SubscriptionResource` | `LV-068 Admin — Subscriptions Management` | **`DONE`** | Browser-verified (BN & EN, `1280×800`); `894/894` fit, localized headers/statuses/BN dates, `0` console errors. |
| `LV-069` | Admin — Print Orders Queue & Assignment | `/admin/print-orders` | `Filament: PrintOrderResource` | `LV-069 Admin — Print Orders Queue & Assignment` | **`DONE`** | Browser-verified (BN & EN, `1280×800`); `894/894` fit (was `1579px`), `ActionGroup`, localized statuses (incl. `assigned`/`অ্যাসাইনড`), actions & BN dates, `0` console errors. |
| `LV-070` | Admin — Coupons Management | `/admin/coupons` | `Filament: CouponResource` | `LV-070 Admin — Coupons Management` | **`DONE`** | Browser-verified (BN & EN, `1280×800`); `894/894` fit (was `932px`), `ActionGroup`, localized headers/types/values/dates; EN `'Paisa'` create labels preserved, `0` console errors. |
| `LV-071` | Admin — Author Payouts (Read-Only) | `/admin/author-payouts` | `Filament: AuthorPayoutResource` | `LV-071 Admin — Author Payouts (Read-Only)` | **`DONE`** | Browser-verified (BN & EN, `1280×800`); `894/894` fit, policy-enforced read-only (`0` Approve/Mark Paid/Reject buttons), localized BN labels & numerals, `0` console errors. |
| `LV-104` | Admin — Account Balance Transactions Ledger | `/admin/transactions` | `Filament: TransactionResource` | `LV-104 Admin — Account Balance Transactions Ledger` | **`DONE`** | Browser-verified (BN & EN, `1280×800` & `375×812`); `894/894` fit (was `1015px`), `0` `"wallet"`/`"ওয়ালেট"` matches, localized headers/types/amounts/dates, `reference` subline, `0` console errors. |
| `LV-105` | Admin — Readers Directory (Read-Only) | `/admin/readers` | `Filament: ReaderDirectoryResource` | `LV-105 Admin — Readers Directory (Read-Only)` | **`DONE`** | Browser-verified (BN & EN, `1280×800`); `879/879` fit (was `1014px`), `0` Edit/Delete/Suspend/Ban buttons, localized headers/roles/plans/statuses/dates, `0` console errors. |
| `LV-106` | Admin — Categories Management | `/admin/categories` | `Filament: CategoryResource` | `LV-106 Admin — Categories Management` | **`DONE`** | Browser-verified (BN & EN, `1280×800`); `894/894` fit, localized headers & Bengali numerals, `0` console errors. |
| `LV-107` | Admin — Homepage Banners Management | `/admin/banners` | `Filament: BannerResource` | `LV-107 Admin — Homepage Banners Management` | **`DONE`** | Browser-verified (BN & EN, `1280×800`); `894/894` fit (was `899px`), localized headers/placements/Immediate/Open/Bengali numerals, `0` console errors. |
| `LV-108` | Admin — CMS Pages Management | `/admin/pages` | `Filament: PageResource` | `LV-108 Admin — CMS Pages Management` | **`DONE`** | Browser-verified (BN & EN, `1280×800`); `894/894` fit (was `963px`), localized headers/types/Bengali dates, `0` console errors. |
| `LV-109` | Admin — Author Promotions Moderation | `/admin/author-promotions` | `Filament: AuthorPromotionResource` | `LV-109 Admin — Author Promotions Moderation` | **`DONE`** | Browser-verified (BN & EN, `1280×800` & `375×812`); `894/894` fit (was `1000px`), `ActionGroup` (no clipped `Cancel Promo`), localized headers/types/statuses/amounts/dates, `0` console errors. |

---

## 7. Support / Moderator Role (`LearnVow Web 05 Support`)

*Served via `AdminPanelProvider` (`/admin`), strictly scoped by `SupportTicketPolicy`, `ReportPolicy`, `ReviewPolicy`, `FaqPolicy`. All 8/8 screens exist in Stitch MCP and are applied in Laravel.*

| Screen ID | Screen Name | Route(s) | Blade / Filament File | Matching Stitch Screen | Status | Code-Verified Notes |
|---|---|---|---|---|---|---|
| `LV-072` | Support — Ticket Queue | `/admin/support-tickets` | `Filament: SupportTicketResource` + `SupportTicketStatsWidget` | `LV-072 Support — Ticket Queue` | **`DONE`** | Browser-verified (BN & EN, `1280×800` & `375×812`); `894/894` fit (was `1516px`), `0` clipped, `ActionGroup` (`উত্তর দিন`/`অ্যাডমিনে এস্কেলেট করুন`), `0` console errors. *(Backend avg response KPI & self-assign still open.)* |
| `LV-073` | Support — Ticket Thread (Reply & Escalate) | `/admin/support-tickets/{record}` | `Filament: ViewSupportTicket` + `resources/views/filament/modals/support-thread.blade.php` | `LV-073 Support — Ticket Thread` | **`DONE`** | Browser-verified (BN, `1280×800`); localized header actions, form labels, modal heading (`কথোপকথন:`), BN timestamps (`২০ ডিসে ২০২৬, ১০:০১`), `বন্ধ করুন`. *(Backend FAQ snippet insert & order context sidebar still open.)* |
| `LV-074` | Support — Escalations Queue | `/admin/escalations` *(alias `/admin/support-escalations`)* | `Filament: EscalationsPage` + `resources/views/filament/pages/escalations.blade.php` | `LV-074 Support — Escalations Queue` | **`DONE`** | Browser-verified (BN & EN, `1280×800` & `375×812`); `846/846` fit, `#0F5C73` `44px` CTA, populated row, `0` console errors. *(Backend status filter pills & handoff note composer still open.)* |
| `LV-075` | Support — 48h SLA Content Reports Queue | `/admin/reports` | `Filament: ReportResource` + `ReportSlaStatsWidget` | `LV-075 Support — 48h SLA Content Reports Queue` | **`DONE`** | Browser-verified (BN & EN, `1280×800` & `375×812`); `879/879` fit (was `1114px`), `0` clipped, NO `Direct Hide / Unhide Book`, localized reasons/SLA (`মেয়াদোত্তীর্ণ (১ দিন আগে)`)/actions. *(Backend Support-only escalate action still open.)* |
| `LV-076` | Support — Review Moderation | `/admin/reviews` | `Filament: ReviewResource` | `LV-076 Support — Review Moderation` | **`DONE`** | Browser-verified (BN & EN, `1280×800` & `375×812`); `894/894` fit (was `1008px`), `0` clipped, `★ ৫ / ৫` dual-side ratings, `ActionGroup` localized actions. *(Backend verified-buyer badge & spoiler toggle still open.)* |
| `LV-110` | Support — FAQs Manager | `/admin/faqs` *(alias `/admin/support-faqs`)* | `Filament: FaqResource` | `LV-110 Support — FAQs Manager` | **`DONE`** | Browser-verified (BN & EN, `1280×800` & `375×812`); `894/894` fit (was `1242px`), `0` clipped, localized categories & `question_bn` subline. *(Backend category pills & live `/help` button still open.)* |
| `LV-111` | Support — SMS & Email Broadcast Campaigns | `/admin/sms-broadcast` | `Filament: SmsBroadcastPage` + `resources/views/filament/pages/sms-broadcast.blade.php` | `LV-111 Support — SMS & Email Broadcast Campaigns` | **`DONE`** | Browser-verified (BN, `1280×800` & `375×812`); both `#0F5C73` `44px` CTAs, full BN form/banner/history localization, `0` console errors & `0` missing-label issues (down from `19`). *(Segment dropdown option labels still EN from service.)* |
| `LV-112` | Staff — Admin Login & Optional 2FA Profile | `/admin/login`, `/admin/profile` | `Filament: AdminPanelProvider` (`login()`, `profile()`, `AppAuthentication`) | `LV-112 Staff — Admin Login & Optional 2FA Profile` | **`DONE`** | Browser-verified (Login EN & Profile BN, `1280×800` & `375×812`); `#0F5C73` `44px` CTAs, `0` overflow/console errors. *(Filament vendor 2FA widget description remains EN.)* |

---

## 8. Print Partner Role (`LearnVow Web 06 Print Partner`)

*Served via dedicated `PrintPartnerPanelProvider` (`/print-partner`) with `RedirectWrongRoleOnPartnerLogin`, `#0F5C73` primary, `filament/print-partner/brand-logo.blade.php`, and `filament/components/quiet-daylight-styles.blade.php`. All 5/5 screens exist in Stitch MCP and are applied in Laravel.*

| Screen ID | Screen Name | Route(s) | Blade / Filament File | Matching Stitch Screen | Status | Code-Verified Notes |
|---|---|---|---|---|---|---|
| `LV-113` | Print Partner — Login & Auto-Redirect | `/print-partner/login` | `Filament: PrintPartnerPanelProvider` + `RedirectWrongRoleOnPartnerLogin` | `LV-113 Print Partner — Login & Auto-Redirect` | **`DONE`** | Browser-verified (EN, `1280×800` & `375×812`); role pill hidden when unauthenticated, `#0F5C73` `44px` `Sign in` CTA, `0` overflow/console errors. |
| `LV-077` | Print Partner — Assigned Print Orders Queue | `/print-partner/assigned-print-orders` | `Filament: AssignedPrintOrderResource` + `AssignedPrintQueueStatsWidget` | `LV-077 Print Partner — Assigned Print Orders Queue` | **`DONE`** | Browser-verified (BN & EN, `1280×800` & `375×812`); `894/894` table fit (`0/6` actions clipped), privacy invariant confirmed (no street/phone/other partner orders), `0` console errors. |
| `LV-078` | Print Partner — Order Detail & Pipeline | `/print-partner/assigned-print-orders/{record}` | `Filament: ViewAssignedPrintOrder` + `resources/views/filament/print-partner/view-order.blade.php` | `LV-078 Print Partner — Order Detail & Pipeline` | **`DONE`** | Browser-verified (BN, `1280×800` & `375×812`); localized `ক্যাশ অন ডেলিভারি` & BN phone digits, `44px` full-width mobile CTA, inline `@error` validation, `404` on unassigned orders. *(Backend PDF/packing slip & mandatory tracking still open.)* |
| `LV-079` | Print Partner — Completed Orders History | `/print-partner/history` | `Filament: CompletedPrintOrderResource` + `CompletedPrintStatsWidget` | `LV-079 Print Partner — Completed Orders History` | **`DONE`** | Browser-verified (BN & EN, `1280×800` & `375×812`); `894/894` table fit, consistent BN date (`১৯ ডিসে ২০২৬, ০৯:৪০`), localized `বিকাশ` badge. *(Backend date-range filter & receipt summary still open.)* |
| `LV-080` | Print Partner — Partner Profile | `/print-partner/profile` | `Filament: PartnerProfilePage` + `resources/views/filament/print-partner/profile.blade.php` | `LV-080 Print Partner — Partner Profile` | **`DONE`** | Browser-verified (BN, `1280×800` & `375×812`); `44px` submit CTAs, inline `@error` messages, hidden `autocomplete="username"` field, `0` console errors. *(Backend pickup address still open.)* |

---

## 9. Super Admin Role (`LearnVow Web 07 Super Admin`)

*Served via `AdminPanelProvider` (`/admin`), gated to `super-admin` via `Gate::before` and policies. Note: 3 Part-3 screens (`LV-090`, `LV-091`, `LV-114`) are implemented with Quiet Daylight in Laravel but have 0 nodes in Stitch MCP (`NO_DESIGN`).*

| Screen ID | Screen Name | Route(s) | Blade / Filament File | Matching Stitch Screen | Status | Code-Verified Notes |
|---|---|---|---|---|---|---|
| `LV-081` | Super Admin — Platform Settings & Pricing | `/admin/settings` | `Filament: PlatformSettingsPage` + `resources/views/filament/pages/platform-settings.blade.php` | `LV-081 Super Admin — Platform Settings & Pricing` | **`DONE`** | Browser-verified (EN & BN, `1280×800`); static bottom bar, `#0F5C73` CTA, periwinkle pre-launch notice, BN numerals (`৯৯০০`/`৫০০০০`), clean Finance Exports card. |
| `LV-082` | Super Admin — Roles & Permissions | `/admin/roles` | `Filament: RoleResource` | `LV-082 Super Admin — Roles & Permissions` | **`DONE`** | Browser-verified (EN, `1280×800`); `#0F5C73` `New role` CTA, localized form labels, core-role guards intact. |
| `LV-083` | Super Admin — Users & Staff Management | `/admin/users` | `Filament: UserResource` | `LV-083 Super Admin — Users & Staff Management` | **`DONE`** | Browser-verified (EN & BN, `1280×800`); `email · phone` subline, `879/879` fit, `Edit` + `ActionGroup` (`সাসপেন্ড করুন`/`ব্যান করুন`), localized plan/status badges & numerals. |
| `LV-084` | Super Admin — Global Device Revocation | `/admin/devices` | `Filament: DeviceResource` | `LV-084 Super Admin — Global Device Revocation` | **`DONE`** | Browser-verified (BN, `1280×800`); phone subline, localized platform badges & BN month/digits (`১৭ ডিসে ২০২৬`), `জোরপূর্বক বাতিল করুন` fits cleanly. |
| `LV-085` | Super Admin — Author Payout Approvals | `/admin/author-payouts#approve` | `Filament: AuthorPayoutResource` | `LV-085 Super Admin — Author Payout Approvals` | **`DONE`** | Browser-verified (BN, `1280×800`); masked destination (`০১৭••••••১২`), localized statuses/headers (`অনুমোদনকারী`, `পরিশোধের সময়`), all 3 actions fit cleanly. |
| `LV-086` | Super Admin — Subscription Pool & Distribution | `/admin/pool` *(alias `/admin/subscription-pool`)* | `Filament: SubscriptionPoolPage` + `resources/views/filament/pages/subscription-pool.blade.php` | `LV-086 Super Admin — Subscription Pool & Distribution` | **`DONE`** | Browser-verified (BN, `1280×800`); localized `ডিসেম্বর ২০২৬` period & BN numerals. *(Backend month picker / distribution runner still open.)* |
| `LV-087` | Super Admin — Executive Analytics & Exports | `/admin#analytics`, `/admin/exports/orders`, `/admin/exports/payouts` | `Filament: SuperAdminAnalyticsWidget` + `AdminFinanceExportController` | `LV-087 Super Admin — Executive Analytics & Exports` | **`DONE`** | Browser-verified (Desktop `1280×800` & Mobile `375×812` BN); `342/342` widget grid fit, zero clipping or overflow, 40px mobile locale buttons. |
| `LV-088` | Super Admin — Audit Logs Diff Viewer | `/admin/audit-logs` | `Filament: AuditLogResource` | `LV-088 Super Admin — Audit Logs Diff Viewer` | **`DONE`** | Browser-verified (BN, `1280×800`); localized BN timestamp (`১৪ ডিসে ২০২৬`), `ডিফ দেখুন` fits cleanly, modal heading `অডিট লগ #১` & `বন্ধ করুন`. |
| `LV-089` | Super Admin — Backups & Recovery | `/admin/backups` | `Filament: BackupsPage` + `resources/views/filament/pages/backups.blade.php` | `LV-089 Super Admin — Backups & Recovery` | **`DONE`** | Browser-verified (BN & EN, `1280×800` & `375×812`); crimson overdue banner, localized `৭ দিন সংরক্ষণ` & units, distinct card heading. *(Backend backup trigger/download/restore date still open.)* |
| `LV-090` | Super Admin — Content Protection & DRM | `/admin/protection` | `Filament: ContentProtectionPage` + `resources/views/filament/pages/content-protection.blade.php` | *(Missing in Stitch — matched `LV-081`)* | **`DONE`** | `NO_DESIGN` (0 Stitch nodes); matched `LV-081` Quiet Daylight settings style. Browser-verified (BN & EN, `1280×800` & `375×812`); localized health KPI & subtitle. *(Backend stream rate limit input still open.)* |
| `LV-091` | Super Admin — AI, Crawler & GEO Policy | `/admin/ai-features` | `Filament: AiFeaturesPage` + `resources/views/filament/pages/ai-features.blade.php` | *(Missing in Stitch — matched `LV-081`)* | **`DONE`** | `NO_DESIGN` (0 Stitch nodes); matched `LV-081` Quiet Daylight settings style. Browser-verified (BN & EN, `1280×800` & `375×812`); allowed/blocked crawler pills, localized labels, capped `robots.txt` preview. *(Backend live verify button still open.)* |
| `LV-092` | Super Admin — SMS Gateway Monitor & Outbox | `/admin/sms-gateway` | `Filament: SmsGatewayPage` + `resources/views/filament/pages/sms-gateway.blade.php` | `LV-092 Super Admin — SMS Gateway Monitor & Outbox` | **`DONE`** | Browser-verified (BN & EN, `1280×800` & `375×812`); `#5B6AD0` info CTA, zero BN leaks, distinct Test SMS heading, offline SIM status. *(Backend tabs & ping command still open.)* |
| `LV-114` | Super Admin — Maintenance Mode | `/admin/maintenance` | `Filament: MaintenanceModePage` + `resources/views/filament/pages/maintenance-mode.blade.php` | *(Missing in Stitch — matched `LV-081`)* | **`DONE`** | `NO_DESIGN` (0 Stitch nodes); matched `LV-081` Quiet Daylight settings style. Browser-verified (BN & EN, `1280×800` & `375×812`); `#DC2626` danger CTA, `[x-cloak]` safe copy button, `Js::from` escaping. *(Backend EN/BN message & retry-after inputs still open.)* |

---

## 10. Actionable Gaps Found From Actual Code

1. **`NOT_APPLIED` (`0` templates):** All Blade & PDF templates now use Quiet Daylight colors (`watermarked-pdf.blade.php` and `payout-statement-pdf.blade.php` updated; zero legacy `#1B5E3B`/`#0D3A26`/`#FDF8EE`/`#FAF5EA` tokens remain).
2. **`PARTIAL` (`2` entries — marked for browser testing):**
   - `LV-011` (Register) and `LV-012` (Phone OTP Verification) are intentionally kept inside `laravel/resources/views/auth/login.blade.php` and flagged **[BROWSER TEST REQUIRED]**.
3. **`MISSING_SCREEN` (`2` Stitch designs without Laravel views — deferred):**
   - `LV-013` Google Sign-In & Account Linking confirmation screen (requires backend pending-link session/token flow + ownership verification).
   - `LV-015` `/onboarding` (3-step Language, Interests & Passkey wizard; requires backend onboarding completion state, user-category interests pivot, and WebAuthn/Passkey tables & endpoints).
4. **PDF Bengali Rendering (resolved & verified):**
   - Migrated all 3 PDF templates (`watermarked-pdf.blade.php`, `payout-statement-pdf.blade.php`, `invoice-pdf.blade.php`) to `mPDF` (`App\Services\PdfGeneratorService`) with bundled `HindSiliguri-Regular.ttf` / `HindSiliguri-Bold.ttf` and OTL shaping (`useOTL => 0xFF`). Visually verified via `pdftoppm` PNG renders for `ক্ষ জ্ঞ স্ত্র র্ক কি কে কো`, English, and `৳` amounts.
5. **`NO_DESIGN` (`20` screens missing in Stitch MCP + `2` PDF sub-assets):**
   - Reader (7 + 1 PDF): `LV-008`, `LV-009`, `LV-022`, `LV-023`, `LV-024`, `LV-032`, `LV-034`, `invoice-pdf.blade.php`
   - Author (5 + 1 PDF): `LV-052`, `LV-053`, `LV-054`, `LV-058`, `LV-059`, `payout-statement-pdf.blade.php`
   - Admin (5): `LV-063`, `LV-064`, `LV-065`, `LV-066`, `LV-067`
   - Super Admin (3): `LV-090`, `LV-091`, `LV-114`
6. **Route Audit Confirmation (`php artisan route:list --except-vendor --method=GET --json`):**
   - All `210` non-vendor GET routes verified; zero UI screens missing from this checklist. Non-screen assets/endpoints (`layouts/app.blade.php`, `components/book-card.blade.php`, `author/_nav.blade.php`, `filament/components/*.blade.php`, `sitemap.xml`, `llms.txt`, `quotes/{token}/image`, `books/{slug}/download-free`, redirect aliases, and unused `welcome.blade.php`) are intentionally excluded from screen counts.
