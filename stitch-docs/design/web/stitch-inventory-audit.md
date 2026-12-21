# LearnVow Web — Stitch Inventory & Missing Screens Audit

> **Audit Date:** 2026-12-16  
> **Source of Truth:** `stitch-docs/design/web/screen-map.md` (`114` screens: `LV-001`–`LV-114`)  
> **Design Direction:** Direction 2 — **Quiet Daylight** (`stitch-docs/design/web/DESIGN.md`)  
> **Target Variants per Screen:** 4 (`Desktop EN` · `Desktop BN` · `Mobile EN` · `Mobile BN`)

---

## 1. Executive Summary

- **Expected Unique Screens (`screen-map.md`):** `114` across `7` role-based Stitch projects
- **Present in Stitch:** `94` unique screen IDs (`376` total screen nodes)
- **Completely Missing Screens:** `20` screen IDs (0 variants in Stitch — listed in Section 3 for later generation)
- **Extra / Unmapped / Cross-Project Duplicate IDs:** `0`
- **Variant Health Across the `94` Present Screens:**
  - **Ready with all 4 clean variants (`Desktop EN`, `Desktop BN`, `Mobile EN`, `Mobile BN`):** `20` screens (`04 Admin` 10 + `07 Super Admin` 10)
  - **All 4 viewports present, minor title label typo on Desktop BN:** `13` screens (`05 Support` 8 + `06 Print Partner` 5 — Desktop BN `1440px` is titled with `[Mobile]`, matching the Mobile BN title)
  - **Duplicate Desktop EN instead of Mobile BN:** `61` screens (`01 Guest` 30 + `02 Reader` 23 + `03 Author` 8 — each has `2x Desktop EN (1440px)` + `1x Desktop BN (1440px)` + `1x Mobile EN (390px)` and **`0x Mobile BN (390px)`**)

---

## 2. Role-by-Role Summary

| Stitch Project | Project ID | Expected | Present | Missing | Desktop EN | Desktop BN | Mobile EN | Mobile BN | Variant / Duplicate Status |
|---|---|---:|---:|---:|---:|---:|---:|---:|---|
| `LearnVow Web 01 Guest` | `5462844347298577282` | 30 | 30 | **0** | 30 | 30 | 30 | 0 | ⚠️ 30 dup Desktop EN / missing Mobile BN |
| `LearnVow Web 02 Reader` | `5506302507857505807` | 30 | 23 | **7** | 23 | 23 | 23 | 0 | ⚠️ 23 dup Desktop EN / missing Mobile BN |
| `LearnVow Web 03 Author` | `9903581268569942816` | 13 | 8 | **5** | 8 | 8 | 8 | 0 | ⚠️ 8 dup Desktop EN / missing Mobile BN |
| `LearnVow Web 04 Admin` | `17560532097170960458` | 15 | 10 | **5** | 10 | 10 | 10 | 10 | ✅ Clean 4/4 variants |
| `LearnVow Web 05 Support` | `1202769670594585872` | 8 | 8 | **0** | 8 | 8 | 8 | 8 | ✅ 4/4 viewports (8 Desktop BN title typo) |
| `LearnVow Web 06 Print Partner` | `11860828161839226307` | 5 | 5 | **0** | 5 | 5 | 5 | 5 | ✅ 4/4 viewports (5 Desktop BN title typo) |
| `LearnVow Web 07 Super Admin` | `276072977032959623` | 13 | 10 | **3** | 10 | 10 | 10 | 10 | ✅ Clean 4/4 variants |
| **Total** | **7 projects** | **114** | **94** | **20** | **94** | **94** | **94** | **33** | **61 missing Mobile BN, 13 title typos** |

---

## 3. Missing Screens Checklist (`20` Screens — To Generate Later)

These `20` screens exist in `screen-map.md` and `prompts/*.md`, but have **0 nodes** in Stitch.

| # | Screen ID | Screen Name | Stitch Project | Prompt File | Part | Route | Blade / Filament Target |
|---:|---|---|---|---|---:|---|---|
| 1 | `LV-032` | Manual bKash / Nagad TrxID Submission | `LearnVow Web 02 Reader` | `prompts/02-reader.md` | 1 | `/checkout/books/{slug}#trx` | `billing/checkout.blade.php` |
| 2 | `LV-034` | Account Balance & Top-Up | `LearnVow Web 02 Reader` | `prompts/02-reader.md` | 1 | `/wallet` | `billing/wallet.blade.php` |
| 3 | `LV-008` | Reader — Highlight, Note & Bookmark Sheet | `LearnVow Web 02 Reader` | `prompts/02-reader.md` | 2 | `/reader/{slug}#highlight` | `reader/show.blade.php` |
| 4 | `LV-009` | Reader — Book Notebook | `LearnVow Web 02 Reader` | `prompts/02-reader.md` | 2 | `/reader/{slug}/notebook` | `reader/notebook.blade.php` |
| 5 | `LV-022` | Offline Library & Downloads Manager | `LearnVow Web 02 Reader` | `prompts/02-reader.md` | 2 | `/offline-library` | `reader/offline-library.blade.php` |
| 6 | `LV-023` | Wishlist | `LearnVow Web 02 Reader` | `prompts/02-reader.md` | 2 | `/wishlist` | `engagement/wishlist.blade.php` |
| 7 | `LV-024` | Collections & Custom Shelves | `LearnVow Web 02 Reader` | `prompts/02-reader.md` | 2 | `/collections` | `engagement/collections.blade.php` |
| 8 | `LV-052` | Author Studio Dashboard | `LearnVow Web 03 Author` | `prompts/03-author.md` | 1 | `/author/dashboard` | `author/dashboard.blade.php` |
| 9 | `LV-053` | Author — My Books List | `LearnVow Web 03 Author` | `prompts/03-author.md` | 1 | `/author/books` | `author/books.blade.php` |
| 10 | `LV-054` | Author — Create/Edit Book & Direct R2 Upload | `LearnVow Web 03 Author` | `prompts/03-author.md` | 1 | `/author/books/create`, `/author/books/{book}/edit` | `author/book-form.blade.php` |
| 11 | `LV-058` | Author — Per-Book Sales Earnings Ledger | `LearnVow Web 03 Author` | `prompts/03-author.md` | 1 | `/author/earnings` | `author/earnings.blade.php` |
| 12 | `LV-059` | Author — Payouts & Monthly Statements | `LearnVow Web 03 Author` | `prompts/03-author.md` | 1 | `/author/payouts` | `author/payouts.blade.php` |
| 13 | `LV-063` | Admin — Operations Dashboard | `LearnVow Web 04 Admin` | `prompts/04-admin.md` | 1 | `/admin` | `Filament: AdminOperationsStatsWidget` |
| 14 | `LV-064` | Admin — Manual Payment TrxID Queue | `LearnVow Web 04 Admin` | `prompts/04-admin.md` | 1 | `/admin/payments` | `Filament: PaymentResource` |
| 15 | `LV-065` | Admin — Book Review & Catalog Queue | `LearnVow Web 04 Admin` | `prompts/04-admin.md` | 1 | `/admin/books` | `Filament: BookResource` + `filament/modals/book-preview.blade.php` |
| 16 | `LV-066` | Admin — Author Applications & Detail | `LearnVow Web 04 Admin` | `prompts/04-admin.md` | 1 | `/admin/authors`, `/admin/authors/{id}` | `Filament: AuthorResource` |
| 17 | `LV-067` | Admin — Orders & 7-Day Refunds | `LearnVow Web 04 Admin` | `prompts/04-admin.md` | 1 | `/admin/orders` | `Filament: OrderResource` |
| 18 | `LV-090` | Super Admin — Content Protection & DRM | `LearnVow Web 07 Super Admin` | `prompts/07-super-admin.md` | 3 | `/admin/protection` | `filament/pages/content-protection.blade.php` |
| 19 | `LV-114` | Super Admin — Maintenance Mode | `LearnVow Web 07 Super Admin` | `prompts/07-super-admin.md` | 3 | `/admin/maintenance` | `filament/pages/maintenance-mode.blade.php` |
| 20 | `LV-091` | Super Admin — AI, Crawler & GEO Policy | `LearnVow Web 07 Super Admin` | `prompts/07-super-admin.md` | 3 | `/admin/ai-features` | `filament/pages/ai-features.blade.php` |

### Missing Screens Grouped by Batch (For Easy Stitch Generation Later)

1. **`LearnVow Web 02 Reader` (`7` missing — `prompts/02-reader.md`)**
   - Part 1 (2): `LV-032` (Manual bKash / Nagad TrxID Submission), `LV-034` (Account Balance & Top-Up)
   - Part 2 (5 — entire Part 2): `LV-008` (Reader — Highlight, Note & Bookmark Sheet), `LV-009` (Reader — Book Notebook), `LV-022` (Offline Library & Downloads Manager), `LV-023` (Wishlist), `LV-024` (Collections & Custom Shelves)
2. **`LearnVow Web 03 Author` (`5` missing — `prompts/03-author.md`)**
   - Part 1 (5 — entire Part 1): `LV-052` (Author Studio Dashboard), `LV-053` (Author — My Books List), `LV-054` (Author — Create/Edit Book & Direct R2 Upload), `LV-058` (Author — Per-Book Sales Earnings Ledger), `LV-059` (Author — Payouts & Monthly Statements)
3. **`LearnVow Web 04 Admin` (`5` missing — `prompts/04-admin.md`)**
   - Part 1 (5 — entire Part 1): `LV-063` (Admin — Operations Dashboard), `LV-064` (Admin — Manual Payment TrxID Queue), `LV-065` (Admin — Book Review & Catalog Queue), `LV-066` (Admin — Author Applications & Detail), `LV-067` (Admin — Orders & 7-Day Refunds)
4. **`LearnVow Web 07 Super Admin` (`3` missing — `prompts/07-super-admin.md`)**
   - Part 3 (3 — entire Part 3): `LV-090` (Super Admin — Content Protection & DRM), `LV-114` (Super Admin — Maintenance Mode), `LV-091` (Super Admin — AI, Crawler & GEO Policy)

---

## 4. Duplicate & Variant Issues to Fix Later in Stitch

### A. Missing `Mobile BN (390px)` + Duplicate `Desktop EN (1440px)` — `61` Screen IDs
Every present screen in these 3 projects currently has **3 `DESKTOP 1440px` nodes + 1 `MOBILE 390px` node** (the 4th node is an exact duplicate of Desktop EN instead of Mobile BN):
- **`LearnVow Web 01 Guest` (`30` IDs):** All 30 screens (`LV-001`–`LV-007`, `LV-010`–`LV-020`, `LV-027`–`LV-029`, `LV-048`–`LV-050`, `LV-093`–`LV-098`)
- **`LearnVow Web 02 Reader` (`23` IDs):** All 23 present screens (`LV-021`, `LV-025`, `LV-026`, `LV-030`, `LV-031`, `LV-033`, `LV-035`–`LV-047`, `LV-051`, `LV-099`–`LV-101`)
- **`LearnVow Web 03 Author` (`8` IDs):** All 8 present screens (`LV-055`–`LV-057`, `LV-060`–`LV-062`, `LV-102`, `LV-103`)

> **Note for implementation:** You can still start implementing these 61 screens in Laravel right now using **Desktop EN + Desktop BN + Mobile EN** (since Bangla copy is already in Desktop BN and mobile layout is already in Mobile EN).

### B. Title-Only Duplicate on `Desktop BN` — `13` Screen IDs (Safe to Use Now)
All 4 viewports (`2 DESKTOP 1440px` + `2 MOBILE 390px`) exist, but the Desktop BN screen title mistakenly includes `[Mobile]`:
- **`LearnVow Web 05 Support` (`8` IDs):** `LV-072`–`LV-076`, `LV-110`–`LV-112` — Desktop BN (`1440px`) is titled `[BN] [Mobile]`
- **`LearnVow Web 06 Print Partner` (`5` IDs):** `LV-113`, `LV-077`–`LV-080` — Desktop BN (`1440px`) is titled `[Mobile] [BN]`

---

## 5. Complete 114-Screen Variant Matrix (By Role Project)

Legend: `✅` = Present (1 node) · `✅*` = Present (`DESKTOP 1440px`) with `[Mobile]` title typo · `⚠️ 2x` = Duplicate node · `❌` = Missing

### LearnVow Web 01 Guest (Project ID: `5462844347298577282`)

| Screen ID | Screen Name | Part | Desktop EN | Desktop BN | Mobile EN | Mobile BN | Status / Notes |
|---|---|---:|:---:|:---:|:---:|:---:|---|
| `LV-001` | Home | 1 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-002` | Book Detail | 1 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-003` | EPUB Reader — Main View | 1 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-004` | Login | 1 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-016` | Catalog / Browse & Filters | 1 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-005` | Reader — TOC & In-Book Search | 2 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-006` | Reader — Typography & Display Settings | 2 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-007` | Reader — Bengali/English Dictionary Popup | 2 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-010` | PDF Fixed-Layout Reader | 2 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-029` | Audiobook Player | 2 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-017` | Search (Bangla, English & Transliteration) | 3 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-018` | Categories & Category Detail | 3 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-019` | Book Series Detail | 3 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-020` | Author Public Profile | 3 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-028` | Shareable Quote Card Public Page | 3 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-011` | Register Account | 4 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-012` | Phone OTP Verification | 4 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-013` | Google Sign-In & Account Linking | 4 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-014` | Forgot Password | 4 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-093` | Reset Password | 4 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-015` | Onboarding (Language, Interests & Passkey) | 5 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-027` | Reading Circles (Book Clubs) Directory | 5 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-094` | Reading Circle Room & Discussion | 5 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-048` | Help Center & Searchable FAQs | 5 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-049` | Book Copyright & License Page | 5 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-050` | Legal Policies, Royalty & Publishing Guide | 6 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-095` | Blog Index | 6 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-096` | Blog Article Detail | 6 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-097` | Branded 404 Not Found Page | 6 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-098` | Branded 403 Access Denied Page | 6 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |

### LearnVow Web 02 Reader (Project ID: `5506302507857505807`)

| Screen ID | Screen Name | Part | Desktop EN | Desktop BN | Mobile EN | Mobile BN | Status / Notes |
|---|---|---:|:---:|:---:|:---:|:---:|---|
| `LV-021` | My Library | 1 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-030` | LearnVow Premium & 7-Day Free Trial | 1 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-031` | Per-Book Checkout | 1 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-032` | Manual bKash / Nagad TrxID Submission | 1 | ❌ | ❌ | ❌ | ❌ | **MISSING (all 4 variants)** |
| `LV-034` | Account Balance & Top-Up | 1 | ❌ | ❌ | ❌ | ❌ | **MISSING (all 4 variants)** |
| `LV-008` | Reader — Highlight, Note & Bookmark Sheet | 2 | ❌ | ❌ | ❌ | ❌ | **MISSING (all 4 variants)** |
| `LV-009` | Reader — Book Notebook | 2 | ❌ | ❌ | ❌ | ❌ | **MISSING (all 4 variants)** |
| `LV-022` | Offline Library & Downloads Manager | 2 | ❌ | ❌ | ❌ | ❌ | **MISSING (all 4 variants)** |
| `LV-023` | Wishlist | 2 | ❌ | ❌ | ❌ | ❌ | **MISSING (all 4 variants)** |
| `LV-024` | Collections & Custom Shelves | 2 | ❌ | ❌ | ❌ | ❌ | **MISSING (all 4 variants)** |
| `LV-025` | Reading Stats, Goals & Streaks | 3 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-026` | My Vocabulary List | 3 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-099` | Vocabulary Flashcard Quiz | 3 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-037` | Order History | 3 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-033` | Order Detail, Fix TrxID & PDF Invoice | 3 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-035` | Gift a Book & Redeem Gift Code | 4 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-036` | Coupons & Promo Code Sheet | 4 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-041` | Print-on-Demand (BD POD) Checkout | 4 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-042` | Licensed Watermarked Print-Ready PDF | 4 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-043` | Print Order Tracking | 4 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-044` | Support Tickets & New Ticket | 5 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-045` | Support Ticket Thread | 5 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-046` | Notifications Inbox & Preferences | 5 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-047` | Refer & Earn | 5 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-100` | Email & Phone Purchase Verification Gates | 5 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-038` | Account Profile & Preferences | 6 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-039` | Account Deletion & Data Privacy | 6 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-040` | Active Devices (3-Device Limit) | 6 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-101` | Abuse & Copyright Takedown Report Form | 6 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-051` | Become an Author (Application & Pending) | 6 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |

### LearnVow Web 03 Author (Project ID: `9903581268569942816`)

| Screen ID | Screen Name | Part | Desktop EN | Desktop BN | Mobile EN | Mobile BN | Status / Notes |
|---|---|---:|:---:|:---:|:---:|:---:|---|
| `LV-052` | Author Studio Dashboard | 1 | ❌ | ❌ | ❌ | ❌ | **MISSING (all 4 variants)** |
| `LV-053` | Author — My Books List | 1 | ❌ | ❌ | ❌ | ❌ | **MISSING (all 4 variants)** |
| `LV-054` | Author — Create/Edit Book & Direct R2 Upload | 1 | ❌ | ❌ | ❌ | ❌ | **MISSING (all 4 variants)** |
| `LV-058` | Author — Per-Book Sales Earnings Ledger | 1 | ❌ | ❌ | ❌ | ❌ | **MISSING (all 4 variants)** |
| `LV-059` | Author — Payouts & Monthly Statements | 1 | ❌ | ❌ | ❌ | ❌ | **MISSING (all 4 variants)** |
| `LV-102` | Author — Subscription Reading-Time Pool | 2 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-056` | Author — Analytics | 2 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-055` | Author — Audio Chapters Manager | 2 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-057` | Author — Reader Reviews & Replies | 2 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-060` | Author — Promotions (Free Days & Discounts) | 2 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-061` | Author — Studio Settings & bKash Update | 3 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-062` | Author — Tax & KYC Verification | 3 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |
| `LV-103` | Author — Print Copies & BD POD Sales | 3 | ⚠️ 2x | ✅ | ✅ | ❌ | Duplicate Desktop EN (1440px); Mobile BN missing |

### LearnVow Web 04 Admin (Project ID: `17560532097170960458`)

| Screen ID | Screen Name | Part | Desktop EN | Desktop BN | Mobile EN | Mobile BN | Status / Notes |
|---|---|---:|:---:|:---:|:---:|:---:|---|
| `LV-063` | Admin — Operations Dashboard | 1 | ❌ | ❌ | ❌ | ❌ | **MISSING (all 4 variants)** |
| `LV-064` | Admin — Manual Payment TrxID Queue | 1 | ❌ | ❌ | ❌ | ❌ | **MISSING (all 4 variants)** |
| `LV-065` | Admin — Book Review & Catalog Queue | 1 | ❌ | ❌ | ❌ | ❌ | **MISSING (all 4 variants)** |
| `LV-066` | Admin — Author Applications & Detail | 1 | ❌ | ❌ | ❌ | ❌ | **MISSING (all 4 variants)** |
| `LV-067` | Admin — Orders & 7-Day Refunds | 1 | ❌ | ❌ | ❌ | ❌ | **MISSING (all 4 variants)** |
| `LV-104` | Admin — Account Balance Transactions Ledger | 2 | ✅ | ✅ | ✅ | ✅ | Ready (all 4 variants clean) |
| `LV-068` | Admin — Subscriptions Management | 2 | ✅ | ✅ | ✅ | ✅ | Ready (all 4 variants clean) |
| `LV-105` | Admin — Readers Directory (Read-Only) | 2 | ✅ | ✅ | ✅ | ✅ | Ready (all 4 variants clean) |
| `LV-069` | Admin — Print Orders Queue & Assignment | 2 | ✅ | ✅ | ✅ | ✅ | Ready (all 4 variants clean) |
| `LV-071` | Admin — Author Payouts (Read-Only) | 2 | ✅ | ✅ | ✅ | ✅ | Ready (all 4 variants clean) |
| `LV-070` | Admin — Coupons Management | 3 | ✅ | ✅ | ✅ | ✅ | Ready (all 4 variants clean) |
| `LV-106` | Admin — Categories Management | 3 | ✅ | ✅ | ✅ | ✅ | Ready (all 4 variants clean) |
| `LV-107` | Admin — Homepage Banners Management | 3 | ✅ | ✅ | ✅ | ✅ | Ready (all 4 variants clean) |
| `LV-108` | Admin — CMS Pages Management | 3 | ✅ | ✅ | ✅ | ✅ | Ready (all 4 variants clean) |
| `LV-109` | Admin — Author Promotions Moderation | 3 | ✅ | ✅ | ✅ | ✅ | Ready (all 4 variants clean) |

### LearnVow Web 05 Support (Project ID: `1202769670594585872`)

| Screen ID | Screen Name | Part | Desktop EN | Desktop BN | Mobile EN | Mobile BN | Status / Notes |
|---|---|---:|:---:|:---:|:---:|:---:|---|
| `LV-072` | Support — Ticket Queue | 1 | ✅ | ✅* | ✅ | ✅ | Desktop BN (1440px) title mistakenly has `[Mobile]` |
| `LV-073` | Support — Ticket Thread (Reply & Escalate) | 1 | ✅ | ✅* | ✅ | ✅ | Desktop BN (1440px) title mistakenly has `[Mobile]` |
| `LV-074` | Support — Escalations Queue | 1 | ✅ | ✅* | ✅ | ✅ | Desktop BN (1440px) title mistakenly has `[Mobile]` |
| `LV-075` | Support — 48h SLA Content Reports Queue | 1 | ✅ | ✅* | ✅ | ✅ | Desktop BN (1440px) title mistakenly has `[Mobile]` |
| `LV-076` | Support — Review Moderation | 1 | ✅ | ✅* | ✅ | ✅ | Desktop BN (1440px) title mistakenly has `[Mobile]` |
| `LV-110` | Support — FAQs Manager | 2 | ✅ | ✅* | ✅ | ✅ | Desktop BN (1440px) title mistakenly has `[Mobile]` |
| `LV-111` | Support — SMS & Email Broadcast Campaigns | 2 | ✅ | ✅* | ✅ | ✅ | Desktop BN (1440px) title mistakenly has `[Mobile]` |
| `LV-112` | Staff — Admin Login & Optional 2FA Profile | 2 | ✅ | ✅* | ✅ | ✅ | Desktop BN (1440px) title mistakenly has `[Mobile]` |

### LearnVow Web 06 Print Partner (Project ID: `11860828161839226307`)

| Screen ID | Screen Name | Part | Desktop EN | Desktop BN | Mobile EN | Mobile BN | Status / Notes |
|---|---|---:|:---:|:---:|:---:|:---:|---|
| `LV-113` | Print Partner — Login & Auto-Redirect | 1 | ✅ | ✅* | ✅ | ✅ | Desktop BN (1440px) title mistakenly has `[Mobile]` |
| `LV-077` | Print Partner — Assigned Print Orders Queue | 1 | ✅ | ✅* | ✅ | ✅ | Desktop BN (1440px) title mistakenly has `[Mobile]` |
| `LV-078` | Print Partner — Order Detail & Pipeline | 1 | ✅ | ✅* | ✅ | ✅ | Desktop BN (1440px) title mistakenly has `[Mobile]` |
| `LV-079` | Print Partner — Completed Orders History | 1 | ✅ | ✅* | ✅ | ✅ | Desktop BN (1440px) title mistakenly has `[Mobile]` |
| `LV-080` | Print Partner — Partner Profile | 1 | ✅ | ✅* | ✅ | ✅ | Desktop BN (1440px) title mistakenly has `[Mobile]` |

### LearnVow Web 07 Super Admin (Project ID: `276072977032959623`)

| Screen ID | Screen Name | Part | Desktop EN | Desktop BN | Mobile EN | Mobile BN | Status / Notes |
|---|---|---:|:---:|:---:|:---:|:---:|---|
| `LV-081` | Super Admin — Platform Settings & Pricing | 1 | ✅ | ✅ | ✅ | ✅ | Ready (all 4 variants clean) |
| `LV-082` | Super Admin — Roles & Permissions | 1 | ✅ | ✅ | ✅ | ✅ | Ready (all 4 variants clean) |
| `LV-083` | Super Admin — Users & Staff Management | 1 | ✅ | ✅ | ✅ | ✅ | Ready (all 4 variants clean) |
| `LV-085` | Super Admin — Author Payout Approvals | 1 | ✅ | ✅ | ✅ | ✅ | Ready (all 4 variants clean) |
| `LV-088` | Super Admin — Audit Logs Diff Viewer | 1 | ✅ | ✅ | ✅ | ✅ | Ready (all 4 variants clean) |
| `LV-087` | Super Admin — Executive Analytics & Exports | 2 | ✅ | ✅ | ✅ | ✅ | Ready (all 4 variants clean) |
| `LV-086` | Super Admin — Subscription Pool & Distribution | 2 | ✅ | ✅ | ✅ | ✅ | Ready (all 4 variants clean) |
| `LV-084` | Super Admin — Global Device Revocation | 2 | ✅ | ✅ | ✅ | ✅ | Ready (all 4 variants clean) |
| `LV-089` | Super Admin — Backups & Recovery | 2 | ✅ | ✅ | ✅ | ✅ | Ready (all 4 variants clean) |
| `LV-092` | Super Admin — SMS Gateway Monitor & Outbox | 2 | ✅ | ✅ | ✅ | ✅ | Ready (all 4 variants clean) |
| `LV-090` | Super Admin — Content Protection & DRM | 3 | ❌ | ❌ | ❌ | ❌ | **MISSING (all 4 variants)** |
| `LV-114` | Super Admin — Maintenance Mode | 3 | ❌ | ❌ | ❌ | ❌ | **MISSING (all 4 variants)** |
| `LV-091` | Super Admin — AI, Crawler & GEO Policy | 3 | ❌ | ❌ | ❌ | ❌ | **MISSING (all 4 variants)** |

