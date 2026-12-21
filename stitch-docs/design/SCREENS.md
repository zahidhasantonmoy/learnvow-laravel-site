# LearnVow — Master Screen Inventory & Feature Coverage (`SCREENS.md`)

> **Scope:** Fresh UI/UX design from zero for **LearnVow** (`শেখার অঙ্গীকার`) across **Web (responsive from 360px)** and **Android (Material 3, 360×800)**.  
> **Roles Covered:** All 7 launch roles — `Guest`, `Reader` (Free / Pay-per-book / Premium), `Author` (add-on), `Admin`, `Support`, `Print Partner`, `Super Admin`.  
> **Codebase Status Legend:**
> - `Done` — Implemented and working on Web (Android is `Missing` across all screens since `/android-app/learnvow-app` is new).
> - `Partial` — Exists on Web/Filament with functional, API, or localization gaps.
> - `Broken` — Exists in code with verified defects from Phase 0 audit.
> - `Missing` — Not implemented on Web and/or API yet (included in design now).
> - `Later` — Doc-only extended feature from `docs/01-features-128.html`; tracked here, **no Stitch prompts now**.
> - `No UI` — Backend/infrastructure/SEO-file-only feature with no visible UI; no screen invented.
>
> **Ads Rule:** Web uses **AdSense** on Free/Browse/Blog pages only (ad-free for Premium); Android uses **AdMob** placements on Home/Browse/Free pages only (ad-free for Premium). **No ads inside the reader without explicit owner approval.**

---

## Batch 1A — Style Lock (4 Core Screens)

| ID | Screen | Role(s) | Plan / Status Variants | Web (360px+) | Android (M3) | Code Status (Web / API) | Design Status | Notes (Broken / Missing Markers) |
|---|---|---|---|---|---|---|---|---|
| `LV-001` | **Home** | Guest, Reader | Guest / Free (with AdSense on Web, AdMob on Android) / Premium (ad-free) | Yes | Yes | `Partial` / `Missing` (`GET /home`) | `Prompted (1A)` | `[BROKEN]` Book cards ignore promos/`is_free` & hardcode EN category/Audio; `[MISSING]` AdSense (Web) & AdMob (Android) placements; `[BROKEN]` R2 public cover URL resolution. |
| `LV-002` | **Book Detail** | Guest, Reader | Free / Paid / Pre-order / Premium-included / Owned / Author-suspended | Yes | Yes | `Partial` / `Done` | `Prompted (1A)` | Must clearly display subscription badge (`Premium-এ আছে` vs `আলাদা কিনতে হবে`), sample CTA, print options, verified-purchase reviews, and link to license & report. `[MISSING]` Related books API & license API. |
| `LV-003` | **EPUB Reader — Main View** | Guest (sample), Reader | Free / Sample (~10% boundary paywall) / Owned / Premium; Light / Dark / Sepia | Yes | Yes | `Broken` / `Partial` | `Prompted (1A)` | `[BROKEN]` Paginated prev/next skips chapters; saved CFI never restored; highlights not rendered on text & blocked by `user-select:none`; heavy EN strings in `reader.js`. **No ads in reader.** |
| `LV-004` | **Login** | Guest | Phone + OTP / Email + Password / Google Sign-In / Suspended-Banned error | Yes | Yes | `Done` / `Partial` | `Prompted (1A)` | `[MISSING]` API `POST /auth/google`, Passkey sign-in option; staff roles auto-redirect (`print-partner` → partner workspace, staff → admin workspace). |

---

## Batch 1B — Reader Tools, PDF Reader & Remaining Auth (11 Screens)

| ID | Screen | Role(s) | Plan / Status Variants | Web (360px+) | Android (M3) | Code Status (Web / API) | Design Status | Notes (Broken / Missing Markers) |
|---|---|---|---|---|---|---|---|---|
| `LV-005` | **Reader — Table of Contents & In-Book Search** | Guest (sample), Reader | Sample locked chapters vs unlocked full TOC | Yes | Yes | `Partial` / `Partial` | `Planned` | Drawer/sheet with chapter jump, `%` + time left in chapter, and in-book search results. `[BROKEN]` Uploaded EPUBs lack chapter extraction job. |
| `LV-006` | **Reader — Typography & Display Settings** | Guest, Reader | Light / Dark / Sepia / Paper; Paginated vs Scroll | Yes | Yes | `Partial` / `Missing` (cloud sync) | `Planned` | Font family (Bengali + English), 5 size steps, line height, margin, brightness, keep-screen-awake toggle (Android), TTS read-aloud trigger. |
| `LV-007` | **Reader — Bengali/English Dictionary Popup** | Guest, Reader | Word tap / long-press bottom sheet | Yes | Yes | `Done` / `Done` | `Planned` | Shows Bangla meaning, English meaning, pronunciation, and one-tap **Save to My Vocabulary**. |
| `LV-008` | **Reader — Highlight, Note & Bookmark Sheet** | Reader | Owned / Premium (4 highlight colors + note + quote-card + typo report) | Yes | Yes | `Broken` / `Done` | `Planned` | `[BROKEN]` Currently manual textarea only (unusable on paid books where text selection is blocked); redesign for selection-anchored sheet + quote-card share + "Report book error". |
| `LV-009` | **Reader — Book Notebook (All Highlights, Notes & Bookmarks)** | Reader | Per-book unified view | Yes | Yes | `Partial` / `Done` | `Planned` | Filter by color/bookmarks/notes, jump back to CFI, generate shareable quote card. |
| `LV-010` | **PDF Fixed-Layout Reader** | Guest (sample), Reader | Sample cap vs Owned/Premium (zoom/pinch only) | Yes | Yes | `Broken` / `Broken` | `Planned` | `[BROKEN — CRITICAL]` Currently streams full paid PDF to unauthenticated guests without sample cap or 3-device enforcement; toolbar hardcoded English. **No ads in reader.** |
| `LV-011` | **Register & Account Verification (Email / Phone)** | Guest, Reader (unverified) | New user / Purchase gate prompt | Yes | Yes | `Done` / `Done` | `Planned` | Registration + 6-digit email verification code & phone OTP verification gate before paid purchases. |
| `LV-012` | **Phone OTP Verification** | Guest, Reader | 60s resend cooldown, 3/hr & 5/day limit states | Yes | Yes | `Done` / `Done` | `Planned` | Single phone input, 6-digit OTP boxes, clear cooldown timer and error feedback. |
| `LV-013` | **Google Sign-In & Account Linking** | Guest, Reader | First-time Google onboarding / Link confirmation | Yes | Yes | `Partial` / `Missing` | `Planned` | `[MISSING]` `POST /api/v1/auth/google` token exchange; `[BROKEN]` Security risk: must confirm before linking unverified email/password accounts. |
| `LV-014` | **Forgot & Reset Password** | Guest | Request link/code → Set new password | Yes | Yes | `Done` / `Missing` | `Planned` | `[MISSING]` API `POST /auth/forgot-password` & `POST /auth/reset-password`. |
| `LV-015` | **Onboarding (Language, Reading Interests & Passkey Opt-In)** | Guest, New Reader | First launch (Android) / First sign-up (Web) | Yes | Yes | `Missing` / `Missing` | `Planned` | `[MISSING]` Zero code exists today; lets user pick EN/BN (never auto-switched by IP), pick favorite categories, and optionally enable Passkey/biometric login. |

---

## Batch 2 — Discovery, Library, Audio, Premium & Payments (22 Screens)

| ID | Screen | Role(s) | Plan / Status Variants | Web (360px+) | Android (M3) | Code Status (Web / API) | Design Status | Notes (Broken / Missing Markers) |
|---|---|---|---|---|---|---|---|---|
| `LV-016` | **Catalog / Browse & Filters** | Guest, Reader | Free (Web AdSense / Android AdMob) vs Premium (ad-free) | Yes | Yes | `Done` / `Done` | `Planned` | 6 sort options + Free / Paid / Premium / Language / Audio filters; responsive filter drawer on 360px. |
| `LV-017` | **Search (Bangla + English + Transliteration)** | Guest, Reader | Recent searches, did-you-mean, trending tags | Yes | Yes | `Done` / `Done` | `Planned` | Highlight Bangla & transliterated matches, filter chips, zero-result suggestions. |
| `LV-018` | **Categories & Category Detail** | Guest, Reader | Unique SEO H1 + description on Web; AdMob/AdSense for Free | Yes | Yes | `Done` / `Done` | `Planned` | Category grid + per-category filtered catalog with sort & price-type tabs. |
| `LV-019` | **Book Series Detail** | Guest, Reader | Ordered volumes + "Next volume" highlight | Yes | Yes | `Done` / `Done` | `Planned` | Displays reading order, owned/Premium status per book, and series summary. |
| `LV-020` | **Author Public Profile** | Guest, Reader | Follow toggle, bio, verified badge, published books | Yes | Yes | `Done` / `Done` | `Planned` | Includes follower count, follow/unfollow notification bell, and author's catalog. |
| `LV-021` | **My Library** | Reader | Tabs: Bought Forever / Premium Catalog / Free / Completed | Yes | Yes | `Broken` / `Partial` | `Planned` | `[BROKEN]` Web reads nonexistent `progress_percent` (always shows `0%`); API `/me/library` lacks covers, `book_type`, `has_audiobook`, pagination. |
| `LV-022` | **Offline Library & Downloads Manager** | Reader | Downloaded EPUBs/Audio, storage size, 3-device sync status, expired-sub lock | Yes | Yes | `Partial` / `Partial` | `Planned` | `[BROKEN]` Audio offline cache wiped by SW & keyed by expiring signed URL; desktop web nav hides this page; Android must use app-private encrypted storage only. |
| `LV-023` | **Wishlist** | Reader | Saved books + price-drop indicator | Yes | Yes | `Partial` / `Done` | `Planned` | `[BROKEN]` Missing from desktop web header dropdown (mobile drawer only). |
| `LV-024` | **Collections & Custom Shelves** | Reader | Create/rename/delete shelf, reorder books, shareable shelf link | Yes | Yes | `Partial` / `Partial` | `Planned` | `[MISSING]` API lacks `PATCH/DELETE /collections/{id}`; hidden from desktop web dropdown. |
| `LV-025` | **Reading Stats, Goals & Streaks** | Reader | Daily/monthly/yearly goals, streak flame, minutes read, Year-in-Books card | Yes | Yes | `Partial` / `Done` | `Planned` | `[BROKEN]` Hidden from desktop web dropdown; ensure Bengali numerals (`BnNumeral`) on all counters. |
| `LV-026` | **My Vocabulary & Flashcard Quiz** | Reader | Saved words list + spaced-repetition flashcard quiz | Yes | Yes | `Partial` / `Partial` | `Planned` | `[BROKEN]` Hardcoded English (`Mastery 3/5`) & missing `BnNumeral`; API lacks `DELETE /vocabulary/{id}`. |
| `LV-027` | **Reading Circles (Book Clubs) — List & Room** | Guest (public preview), Reader | Public/Private clubs, spoiler-safe chapter threads, moderation | Yes | Yes | `Partial` / `Partial` | `Planned` | `[BROKEN]` Private clubs currently readable via API slug without membership check; XSS risk in club JSON-LD. |
| `LV-028` | **Shareable Quote Card Preview** | Guest (shared link), Reader | Highlight → stylized Bangla/English image card (WhatsApp/FB share) | Yes | Yes | `Done` / `Done` | `Planned` | Theme switcher for card background, book/author attribution, download/share sheet. |
| `LV-029` | **Audiobook Player** | Guest (sample), Reader | Play/Pause, ±15s, chapter list, 0.75×–2× speed, sleep timer, bookmark, mini-player | Yes | Yes | `Broken` / `Broken` | `Planned` | `[BROKEN]` No HTTP Range 206 (seeking broken); offline audio cache broken; no lock-screen MediaSession; almost entire web page hardcoded English. **No ads in player.** |
| `LV-030` | **LearnVow Premium & 7-Day Free Trial** | Guest, Reader | Free (start trial / subscribe ৳99/mo) / Trial / Active / Grace (3d) / Cancelled / Expired | Yes | Yes | `Broken` / `Partial` | `Planned` | `[BROKEN]` Super Admin dynamic price/trial changes ignored due to `SubscriptionPlan` slug mismatch; clearly state what's included vs bought forever. Android gated by `ENABLE_IN_APP_PAYMENT`. |
| `LV-031` | **Per-Book Checkout** | Reader | Apply coupon, pay via `অ্যাকাউন্ট ব্যালেন্স` (Account Balance) or Manual bKash/Nagad | Yes | Yes | `Partial` / `Partial` | `Planned` | `[BROKEN]` API hardcodes merchant accounts instead of dynamic Super Admin settings; Android payment CTA gated by `ENABLE_IN_APP_PAYMENT`. |
| `LV-032` | **Manual bKash / Nagad TrxID Submission** | Reader | Step-by-step Send Money instructions, copy merchant number, enter TrxID + sender number | Yes | Yes | `Partial` / `Partial` | `Planned` | Clear duplicate-TrxID warning, pending-verification expectation (auto-matched by SMS gateway or Admin verified), no entitlement until verified. |
| `LV-033` | **Payment Status & Fix Wrong TrxID** | Reader | Pending / Verified / Amount-Mismatch / Rejected → inline Fix TrxID form | Yes | Yes | `Broken` / `Done` | `Planned` | `[BROKEN]` Web `fixTrx()` uses float math instead of integer poisha parser; show clear step tracker (`Submitted → Checking → Verified`). |
| `LV-034` | **Account Balance (`অ্যাকাউন্ট ব্যালেন্স`) & Top-Up** | Reader | Ledger history (never call it "wallet"), preset top-up amounts, auto-renew consent toggle | Yes | Yes | `Done` / `Done` | `Planned` | Strictly labeled `"Account Balance"` (EN) / `"অ্যাকাউন্ট ব্যালেন্স"` (BN); integer Taka/poisha display; every balance change maps to a ledger row. |
| `LV-035` | **Gift a Book & Redeem Gift Code** | Reader | Send gift (phone/email) + Redeem 1-time code into library + Sent/Received gifts list | Yes | Yes | `Partial` / `Done` | `Planned` | `[BROKEN]` Author self-purchase via gift currently not blocked; gift code issued only after payment verification. |
| `LV-036` | **Coupons & Promo Code Sheet** | Reader | Inline coupon input + active campaign banner (Eid / Boimela / First-buy) | Yes | Yes | `Partial` / `Done` | `Planned` | Shows exact Taka discount breakdown before order creation. |
| `LV-037` | **Order History, Order Detail & PDF Invoice** | Reader | All order types (ebook, subscription, top-up, gift, print, print-PDF), refund status tracker, invoice download | Yes | Yes | `Partial` / `Partial` | `Planned` | `[MISSING]` API `GET /orders/{order}` single detail; `[BROKEN]` DomPDF Bengali glyph rendering (`DejaVu Sans`). |

---

## Batch 3 — Account, Devices, Print, Support, Notifications & Trust (13 Screens)

| ID | Screen | Role(s) | Plan / Status Variants | Web (360px+) | Android (M3) | Code Status (Web / API) | Design Status | Notes (Broken / Missing Markers) |
|---|---|---|---|---|---|---|---|---|
| `LV-038` | **Account Profile & Preferences** | Reader (all logged-in roles) | Edit name/phone/email, language (EN/BN), Bengali numerals (`১২৩` vs `123`), change password, role switcher | Yes | Yes | `Partial` / `Partial` | `Planned` | `[BROKEN]` Hardcoded English flashes & `'Digits: 123'` button on `/bn`; `[MISSING]` API `PUT /me/password` & numeral sync; shows current Role, Plan, and Status separately. |
| `LV-039` | **Account Deletion & Data Privacy** | Reader (blocked for Super Admin) | Confirm deletion warning, download/privacy notice, active-sub/author warning | Yes | Yes | `Broken` / `Missing` | `Planned` | `[MISSING]` `DELETE /api/v1/me` (mandatory for Google Play); `[BROKEN]` Web sets `status='banned'` instead of dedicated deleted state and leaves active sub/author KYC intact. |
| `LV-040` | **Active Devices (3-Device Limit)** | Reader | Active devices list (model, last seen, current badge), one-tap revoke | Yes | Yes | `Partial` / `Partial` | `Planned` | `[BROKEN]` 3-device limit bypassed when `X-Device-Id` omitted; `MAX_ACTIVE_DEVICES` ignores Super Admin DRM setting; `[MISSING]` explicit `POST /me/devices` FCM registration. |
| `LV-041` | **Print-on-Demand (BD POD) Checkout** | Reader | Address book/form, courier fee breakdown, COD vs manual bKash/Nagad, paperback specs | Yes | Yes | `Partial` / `Partial` | `Planned` | `[MISSING]` API `GET /books/{slug}/print` pricing/spec preview; `[BROKEN]` Author self-purchase not blocked on print orders. |
| `LV-042` | **Licensed Watermarked Print-Ready PDF** | Reader | Higher-price personal-print license terms, buyer watermark notice, download quota counter | Yes | Yes | `Partial` / `Done` | `Planned` | `[BROKEN]` DomPDF Bengali text garbled (`DejaVu Sans`); HTML sanitizer retains attributes in `{!! $chapter['clean_text'] !!}`. |
| `LV-043` | **Print Order Tracking** | Reader | 5-step pipeline (`Received → Printing → Ready → Shipped → Delivered`), courier + tracking number, damage reprint request | Yes | Yes | `Done` / `Done` | `Planned` | Real-time status synced from Print Partner updates. |
| `LV-044` | **Support Tickets List & New Ticket** | Reader | Open/Replied/In-Progress/Escalated/Closed tickets + create ticket form | Yes | Yes | `Done` / `Partial` | `Planned` | `[MISSING]` API lacks `GET /support/tickets` (only `POST` exists); hidden from desktop web header dropdown. |
| `LV-045` | **Support Ticket Thread** | Reader | Conversation view, reply composer, status badge, escalation notice | Yes | Yes | `Done` / `Missing` | `Planned` | `[MISSING]` API lacks `GET /support/tickets/{id}` & `POST /support/tickets/{id}/reply`. |
| `LV-046` | **Notifications Inbox & Preferences** | Reader, Author | Unread filter, mark all read, per-event push/email toggles (new release, 7/3/1d renewal, payment, print, sales) | Yes | Yes | `Partial` / `Partial` | `Planned` | `[MISSING]` Event-level notification preference toggles (`X20`) not yet persisted; unread count causes per-page query on web. |
| `LV-047` | **Refer & Earn** | Reader | Personal invite code/link, copy/WhatsApp share, invited friends count, 7-day Premium rewards & anti-abuse monthly cap | Yes | Yes | `Done` / `Done` | `Planned` | Clear reward rules (both get 7 days Premium, monthly limit shown transparently). |
| `LV-048` | **Help Center & Searchable FAQs** | Guest, Reader | Categorized BN/EN FAQs, search bar, "Contact Support" CTA | Yes | Yes | `Done` / `Missing` | `Planned` | `[MISSING]` API `GET /faqs`. |
| `LV-049` | **Book Copyright & License Page** | Guest, Reader | Tier, BD Copyright Act 2023 status, source link, verification notes, takedown email | Yes | Yes | `Partial` / `Missing` | `Planned` | `[BROKEN]` `Book::resolvedLicense()` mixes hardcoded BN and EN regardless of locale; `[MISSING]` API `GET /books/{slug}/license`. |
| `LV-050` | **Legal Policies, Royalty Guide, Blog & Abuse/Copyright Report** | Guest, Reader | Refund policy, Terms, Privacy, Publishing/Royalty guide, Blog index/article, **Report Abuse/Copyright Modal** | Yes | Yes | `Partial` / `Missing` | `Planned` | `[BROKEN]` Web serves hardcoded PHP arrays instead of DB `pages`; `[MISSING]` User-facing `POST /reports` form (48h takedown SLA) does not exist on Web or API yet! |

---

## Batch 4 — Author Studio (Add-On Role on Same Reader Account — 12 Screens)

| ID | Screen | Role(s) | Plan / Status Variants | Web (360px+) | Android (M3) | Code Status (Web / API) | Design Status | Notes (Broken / Missing Markers) |
|---|---|---|---|---|---|---|---|---|
| `LV-051` | **Become an Author (Application & Pending Status)** | Reader, Pending Author | Apply form (pen name, bio, bKash, NID upload, contract) / Pending review tracker / Rejected with reason | Yes | Yes | `Done` / `Partial` | `Planned` | `[MISSING]` API `GET /author/application` status check; clearly explains same account keeps Reader library. |
| `LV-052` | **Author Studio Dashboard** | Author | KPIs (sales, net earnings `৳0.00`, reading-time share, published/in-review books), quick actions, suspended-author banner | Yes | Yes | `Done` / `Done` | `Planned` | Role switcher pill back to Reader mode; never shows "Free" for `৳0.00` balance. |
| `LV-053` | **Author — My Books List** | Author | Tabs: Published / In Review / Draft / Rejected (with rejection reason & appeal) / Taken Down | Yes | Yes | `Done` / `Done` | `Planned` | Shows price, format badges (EPUB/PDF/Audio/POD), status pill, preview-in-reader action. |
| `LV-054` | **Author — Create / Edit Book & Direct R2 Upload** | Author | Step-by-step publish checklist (metadata, EN/BN title, price > 0 or Free, sample %, print flags, pre-order date, cover/EPUB/PDF presigned upload) | Yes | Yes | `Broken` / `Partial` | `Planned` | `[BROKEN]` Uploaded EPUB is never parsed into `book_chapters`; upload panel hardcoded English on `/bn`; `[MISSING]` API `GET /author/books/{book}` single show; confirmation lacks R2 existence/magic-byte check. |
| `LV-055` | **Author — Audio Chapters Manager** | Author | Upload/order audiobook MP3 chapters, duration, narrator info, sample chapter toggle | Yes | Yes | `Partial` / `Missing` | `Planned` | `[BROKEN]` Hardcoded English on `/bn`; `[MISSING]` API `/author/audio`. |
| `LV-056` | **Author — Analytics** | Author | Sales vs Subscription reads, chapter completion, top books, period filter, CSV export | Yes | Yes | `Partial` / `Missing` | `Planned` | `[MISSING]` API `GET /author/analytics`. |
| `LV-057` | **Author — Reader Reviews & Replies** | Author | Filter by book/rating, verified-purchase badge, inline author reply composer | Yes | Yes | `Partial` / `Partial` | `Planned` | `[BROKEN]` Web view hardcoded English on `/bn`; `[MISSING]` API `GET /author/reviews` (only reply POST exists). |
| `LV-058` | **Author — Earnings & Subscription Pool Ledger** | Author | Separate ledgers: Per-Book Sales (80% net: gross − fee) + Subscription Pool Share (≥10m or ≥10% qualifying reads) + Print Share | Yes | Yes | `Broken` / `Done` | `Planned` | `[BROKEN — CRITICAL]` Subscription pool calculation currently ignores active-subscriber filter & lacks monthly settlement cron; uses hardcoded 80% instead of dynamic setting. |
| `LV-059` | **Author — Payouts & Monthly Statements** | Author | `৳500` min progress bar, masked bKash (`017•••••002`), request payout, status history, DomPDF statement download | Yes | Yes | `Broken` / `Done` | `Planned` | `[BROKEN — CRITICAL]` Partial-withdrawal infinite balance bug + race condition; web hardcodes `৳500` instead of dynamic `min_payout_poisha`; DomPDF Bengali font issue. |
| `LV-060` | **Author — Promotions (Free Days & Discounts)** | Author | Schedule limited-time discount % or free days per book, active/upcoming/cancel controls | Yes | Yes | `Done` / `Done` | `Planned` | Clearly previews promotional price before activating. |
| `LV-061` | **Author — Studio Settings & bKash Payout Update** | Author | Pen name, bio, public profile preview, masked bKash update with password/OTP confirmation + audit note | Yes | Yes | `Done` / `Missing` | `Planned` | `[MISSING]` API `GET/PUT /author/settings` & `PUT /author/settings/bkash`. |
| `LV-062` | **Author — Tax/KYC & Print Copies Summary** | Author | Encrypted NID/bank status (`Verified / Masked`), publishing contract, BD POD print-sales summary | Yes | Yes | `Partial` / `Missing` | `Planned` | `[BROKEN]` `tax-kyc.blade.php` hardcoded English on `/bn`; `[MISSING]` API `/author/tax-kyc` & `/author/print-copies`. |

---

## Batch 5 — Staff Operations: Admin, Support/Moderator & Print Partner (18 Screens)

> **API Reality Note:** **100% of Batch 5 screens are `Missing` on `/api/v1/*` and Android** today (existing only in Filament `/admin` and `/print-partner`). Admin panel on Web is also currently English-only (`[MISSING]` BN toggle).

### 5A — Admin Operations (Cannot edit Settings/Pricing/80% share/Roles or approve Payouts)

| ID | Screen | Role(s) | Web (360px+) | Android (M3) | Code Status (Web / API) | Design Status | Notes (Broken / Missing Markers) |
|---|---|---|---|---|---|---|---|
| `LV-063` | **Admin — Operations Dashboard** | Admin, Super Admin | Yes | Yes | `Partial` / `Missing` | `Planned` | Pending payment count badge, books in review, author apps, print queue, support escalations; `[MISSING]` BN locale & API. |
| `LV-064` | **Admin — Manual Payment TrxID Verification Queue** | Admin, Super Admin | Yes | Yes | `Partial` / `Missing` | `Planned` | Pending TrxID list, duplicate-TrxID alert banner, amount-mismatch highlight, SMS auto-match indicator, Approve / Reject with audit reason. |
| `LV-065` | **Admin — Book Review & Catalog Queue** | Admin, Super Admin | Yes | Yes | `Partial` / `Missing` | `Planned` | Inspect `in_review` book metadata/files/sample, Approve (publish), Reject with reason, Hide/Unhide; `[MISSING]` full edit form & API. |
| `LV-066` | **Admin — Author Applications & Detail View** | Admin, Super Admin | Yes | Yes | `Partial` / `Missing` | `Planned` | Pending/approved/suspended list, masked payout details, approval history; `[BROKEN]` N+1 `books()->count()` on list. |
| `LV-067` | **Admin — Orders, Refunds & Transactions** | Admin, Super Admin | Yes | Yes | `Partial` / `Missing` | `Planned` | All orders, 7-day refund window enforcement for Admin (Super Admin override logged), wallet transactions ledger. |
| `LV-068` | **Admin — Subscriptions & Readers Directory** | Admin, Super Admin | Yes | Yes | `Partial` / `Missing` | `Planned` | Active/trial/grace/expired subscriptions + read-only Readers directory (plan, status, owned books count). |
| `LV-069` | **Admin — Print Orders Queue & Partner Assignment** | Admin, Super Admin | Yes | Yes | `Partial` / `Missing` | `Planned` | Unassigned/in-progress POD orders, assign to Print Partner dropdown, courier & reprint tracking. |
| `LV-070` | **Admin — Coupons, Categories, Banners, CMS Pages & Promotions** | Admin, Super Admin | Yes | Yes | `Partial` / `Missing` | `Planned` | Unified catalog/merchandising management hub (tabs/sections on mobile & web) with explicit Taka/poisha labels & date pickers. `[BROKEN]` CMS `pages` not yet rendered by Blog/Legal routes. |
| `LV-071` | **Admin — Author Payouts (Read-Only View)** | Admin | Yes | Yes | `Done` / `Missing` | `Planned` | Admin sees payout requests & status; Approve / Mark Paid / Reject actions strictly absent & server-blocked (Super Admin only). |

### 5B — Support / Moderator

| ID | Screen | Role(s) | Web (360px+) | Android (M3) | Code Status (Web / API) | Design Status | Notes (Broken / Missing Markers) |
|---|---|---|---|---|---|---|---|
| `LV-072` | **Support — Ticket Queue** | Support, Admin, Super Admin | Yes | Yes | `Done` / `Missing` | `Planned` | Status tabs (`Open`, `In Progress`, `Replied`, `Escalated`, `Closed`), unread indicator, search by user/subject. |
| `LV-073` | **Support — Ticket Thread (Reply & Escalate)** | Support, Admin, Super Admin | Yes | Yes | `Done` / `Missing` | `Planned` | Full message history, reply composer, status change, Escalate-to-Admin modal with reason. |
| `LV-074` | **Support — Escalations Queue** | Support, Admin, Super Admin | Yes | Yes | `Done` / `Missing` | `Planned` | Escalated tickets requiring Admin/Super Admin intervention (billing/account/legal). |
| `LV-075` | **Support — 48h SLA Content & Copyright Reports Queue** | Support (triage/escalate only), Admin/Super Admin (direct hide/unhide) | Yes | Yes | `Partial` / `Missing` | `Planned` | 48h SLA countdown badge; **Support** can triage/escalate/resolve ONLY (no Direct Hide/Unhide Book button); **Admin/Super Admin** get Hide/Unhide Book action. *(Resolves contradictory test drift noted in Phase 0.)* |
| `LV-076` | **Support — Review Moderation & FAQs Manager** | Support, Admin, Super Admin | Yes | Yes | `Done` / `Missing` | `Planned` | Flagged/spoiler reviews hide/approve + bilingual EN/BN FAQ editor synced directly to `/help`. |

### 5C — Print Partner (External — Isolated Assigned-Orders Only)

| ID | Screen | Role(s) | Web (360px+) | Android (M3) | Code Status (Web / API) | Design Status | Notes (Broken / Missing Markers) |
|---|---|---|---|---|---|---|---|
| `LV-077` | **Print Partner — Assigned Print Orders Queue** | Print Partner | Yes | Yes | `Done` / `Missing` | `Planned` | Strictly scoped to `assigned_partner_id`; hides buyer street/phone in list table; bilingual EN/BN toggle. |
| `LV-078` | **Print Partner — Order Detail & Status Pipeline** | Print Partner | Yes | Yes | `Done` / `Missing` | `Planned` | Forward-only status buttons (`received → printing → ready → shipped → delivered`), courier name, tracking number, print spec sheet. |
| `LV-079` | **Print Partner — Completed History** | Print Partner | Yes | Yes | `Done` / `Missing` | `Planned` | Delivered/completed print orders archive with date & courier filter. |
| `LV-080` | **Print Partner — Partner Profile** | Print Partner | Yes | Yes | `Done` / `Missing` | `Planned` | Contact details, fulfillment address, EN/BN language switcher, password/logout. |

---

## Batch 6 — Super Admin Governance & System Controls (12 Screens)

> **API Reality Note:** **100% of Batch 6 screens are `Missing` on `/api/v1/*` and Android** today. Only ONE `super-admin` account may ever exist.

| ID | Screen | Role(s) | Web (360px+) | Android (M3) | Code Status (Web / API) | Design Status | Notes (Broken / Missing Markers) |
|---|---|---|---|---|---|---|---|
| `LV-081` | **Super Admin — Platform Settings & Dynamic Pricing** | Super Admin | Yes | Yes | `Broken` / `Missing` | `Planned` | bKash/Nagad merchant numbers (placeholder warning), Premium ৳99/month, 7-day trial, 80% author share, `min_payout_poisha` (৳500), `max_sample_percent`, 7d refund window, fee bps. `[BROKEN]` Slug mismatch & hardcoded config calls currently ignore several fields. |
| `LV-082` | **Super Admin — Roles & Permissions** | Super Admin | Yes | Yes | `Done` / `Missing` | `Planned` | Core 7 roles locked against rename/delete; custom role creation & permission matrix. |
| `LV-083` | **Super Admin — Users & Staff Management** | Super Admin | Yes | Yes | `Partial` / `Missing` | `Planned` | Assign roles (Single Super Admin invariant enforced), Activate (with confirm modal) / Suspend / Ban, optional TOTP 2FA status; `[BROKEN]` N+1 on `isSuperAdmin()`. |
| `LV-084` | **Super Admin — Global Device Revocation** | Super Admin | Yes | Yes | `Done` / `Missing` | `Planned` | Search user devices, active green status badge, instant force-revoke & audit log. |
| `LV-085` | **Super Admin — Author Payout Approvals & Mark-Paid** | Super Admin | Yes | Yes | `Broken` / `Missing` | `Planned` | Approve / Reject / Mark Paid with bKash reference & batch payout view. `[BROKEN — CRITICAL]` Partial withdrawal bug & missing `rejectPayout()` test coverage. |
| `LV-086` | **Super Admin — Subscription Pool & Monthly Distribution** | Super Admin | Yes | Yes | `Broken` / `Missing` | `Planned` | Monthly pool preview (net subscription revenue × author share %, qualifying reads ≥10m or ≥10%), dry-run breakdown, and **"Run Monthly Distribution"** action. `[BROKEN]` Currently uses float `0.80`, ignores fees, and has no distribution trigger. |
| `LV-087` | **Super Admin — Executive Analytics & Finance Exports** | Super Admin | Yes | Yes | `Partial` / `Missing` | `Planned` | DAU/MAU, trial→paid conversion, churn, revenue by channel (ebook, subscription, gift, print, print-PDF), Excel export buttons (Orders & Payouts). `[BROKEN]` `print_pdf` missing from revenue breakdown. |
| `LV-088` | **Super Admin — Audit Logs Diff Viewer** | Super Admin | Yes | Yes | `Done` / `Missing` | `Planned` | Actor email, action type, expandable `before → after` structured diff (rendered once), failed login events, date/actor filters. |
| `LV-089` | **Super Admin — Backups & Recovery** | Super Admin | Yes | Yes | `Partial` / `Missing` | `Planned` | 24h freshness alert, backup archive list, trigger backup & verify restore check. `[BROKEN]` Currently `recordBackupCheck()` only writes an audit row without running/listing real backups. |
| `LV-090` | **Super Admin — Content Protection (DRM) & Maintenance Mode** | Super Admin | Yes | Yes | `Broken` / `Missing` | `Planned` | Configure max active devices, signed URL TTL, social-DRM watermark toggle, and Maintenance Mode toggle + custom Bangla/English downtime message. `[BROKEN]` All 4 settings currently dead/unwired in backend. |
| `LV-091` | **Super Admin — AI, Crawler & GEO Policy Controls** | Super Admin | Yes | Yes | `Broken` / `Missing` | `Planned` | `llms.txt` toggle, author AI opt-out toggle, answer-crawler vs training-crawler `robots.txt` status preview. `[BROKEN]` Toggles currently unwired in `LegalAndSeoController::llmsTxt()`. |
| `LV-092` | **Super Admin — SMS Gateway & Broadcast Campaigns** | Super Admin (Gateway + Broadcast), Admin/Support (Broadcast) | Yes | Yes | `Done` / `Missing` | `Planned` | Gateway device heartbeat, battery/SIM1/SIM2 balance, SMS Outbox priority queue (`OTP > Individual > Broadcast`), MFS SMS auto-match logs, and Individual/Bulk SMS & Email Broadcast composer with Spin-Tax & quiet-hours guard. |

---

## `Later` — Doc-Only Extended Features (Tracked Only — No Prompts Now)

| Feature ID(s) | Feature Name | Target Role(s) | Status | Reason Deferred |
|---|---|---|---|---|
| `N9`, `X29` | Yearly Plan (৳999/yr) & Tiered Read/Audio Subscriptions | Reader, Super Admin | `Later` | Doc-only; pricing/gateway decision pending |
| `N8` | Family / Shared Library, Multi-Profile & Kids Mode | Reader | `Later` | Doc-only extended feature |
| `X52` | School / Library / Coaching Institution Plan | Reader, Admin | `Later` | Doc-only extended feature |
| `X75` | 14-Day Book Lending to a Friend | Reader | `Later` | Doc-only; requires author contract update |
| `N10` | Author Copies / Wholesale / Institutional Print Orders | Author, Admin | `Later` | Doc-only extended feature |
| `X59` | Affiliate Print Book Links (e.g. Rokomari commission) | Guest, Reader, Admin | `Later` | Doc-only extended feature |
| `N5`, `X35`, `X50`, `X53`, `X56`, `X60` | AI Book Chat, AI Quizzes/Summaries, AI Cover/Blurb, AI Translation, AI Voice | Reader, Author | `Later` | Doc-only; AI quality/cost evaluation pending |
| `X51` | Immersion Reading (Synced Ebook + Audiobook) | Reader | `Later` | Doc-only extended feature |
| `X54` | Author Live Sessions & Virtual Boimela Calendar | Guest, Reader, Author | `Later` | Doc-only extended feature |
| `X41`, `X44`, `X55`, `X57`, `X58` | Author Tipping ("Cha Khawan"), Ask the Author Q&A, Live Readers Count, Book Video Trailers, Paid Promoted Listings | Reader, Author | `Later` | Doc-only extended features |
| `N2`, `N3`, `N6`, `N7` | Paragraph Inline Comments, Social Activity Feed, Own EPUB/PDF Import, Gamification Badges/Leagues | Reader | `Later` | Doc-only extended features |
| `S7`, `X24` (loyalty part) | Loyalty Points (Earn & Redeem) | Reader | `Later` | Doc-only; Account Balance ledger used at launch |
| `X15`, `X36`, `X39`, `X40`, `X43`, `X45`, `X46`, `X47`, `X48`, `X81` | Request a Book, Islamic/Ramadan Hub, Academic SSC/HSC/BCS Quiz Hub, Weekly Serialization, Low-Data Lite Mode, Pause Subscription, Stored-Value Gift Cards, Student Discount, Highlight PDF/CSV Export, Bangla Voice Search | Reader | `Later` | Doc-only extended features |
| `X31`, `X32` (intl POD) | Foreign Author Payouts (USD/Payoneer) & International POD Partner | Author, Reader | `Later` | International phase after Bangladesh launch |
| `N4` | Hard DRM (Readium LCP / Adobe ADEPT) | All | `Later` | Explicitly excluded from MVP (social-DRM locked) |

---

## Feature-to-Screen Coverage Matrix (128 Doc Features + Codebase Systems)

> **Rule:** Every feature maps to at least one `LV-xxx` screen, is explicitly marked **`Later`**, or is marked **`No UI`** when it has no visible user interface (no fake screens invented).

| Feature ID(s) | Feature Summary | Mapping (`Screen ID` / `Later` / `No UI`) |
|---|---|---|
| `M1`, `X1` | Phone-OTP / Email auth, cooldown, single account per phone, My Library split | `LV-004`, `LV-011`, `LV-012`, `LV-014`, `LV-021` |
| `M2`, `X62`, `X64` | EPUB reader: bundled Bangla fonts, sizes, line-height, margin, Light/Dark/Sepia, paginated/scroll, keep-awake | `LV-003`, `LV-006` |
| `M3`, `X68` | Offline downloads (ebook + audio) & resume | `LV-003`, `LV-022`, `LV-029` |
| `M4`, `N12` | Cross-device progress/highlight sync & offline conflict resolution | `LV-003`, `LV-009`, `LV-021`, `LV-022` (background sync engine: `No UI`) |
| `M5`, `X4` | Highlights, notes, bookmarks, Notebook view | `LV-008`, `LV-009` |
| `M6`, `X4`, `X67` | In-book search, TOC, chapter jump, `%` + time left, print page numbers | `LV-003`, `LV-005` |
| `M7`, `X6`, `X77` | Free sample / Look Inside (~10% / Chapter 1) + shareable sample link | `LV-002`, `LV-003`, `LV-010` |
| `M8`, `X10` | Bangla + English transliterated search, categories, trending, new | `LV-001`, `LV-016`, `LV-017`, `LV-018` |
| `M9`, `X5`, `X37` | Book detail, subscription inclusion badge, age rating & content warnings | `LV-002`, `LV-049` |
| `M10`, `M12`, `X9` | Per-book purchase, Premium ৳99/mo + 7-day trial, free books section, expiry/grace | `LV-001`, `LV-016`, `LV-030`, `LV-031` |
| `M11`, `X76` | Manual bKash/Nagad TrxID checkout, status tracker, Fix TrxID, Admin verification queue | `LV-031`, `LV-032`, `LV-033`, `LV-064` |
| `M13` | Gift a book (phone/email) & redeem code | `LV-035` |
| `M14`, `S11`, `X3`, `X19`, `X69` | Audiobook player (speed, sleep timer, ±15s, chapters, audio sample, auto-bookmark, lock-screen) | `LV-002`, `LV-029` |
| `M15`, `S15`, `X17`, `X82` | Ratings, written reviews, verified-purchase & "Finished book" badge, author reply, moderation | `LV-002`, `LV-050`, `LV-057`, `LV-075`, `LV-076` |
| `M16`, `X65`, `X66` | Author portal: apply, publish checklist, EPUB/cover upload, pricing, rejection reason/appeal | `LV-051`, `LV-052`, `LV-053`, `LV-054`, `LV-055` |
| `M17`, `X22` | Published royalty policy, 80% sales + pool + print ledger, monthly payouts & statements | `LV-050`, `LV-058`, `LV-059`, `LV-071`, `LV-085`, `LV-086` |
| `M18`, `X2`, `X21` | Admin/Super Admin operations, 2FA, single Super Admin, queues, roles, banners | `LV-063`–`LV-076`, `LV-081`–`LV-092` |
| `M19` | Social-DRM access control, 3-device limit, signed URL streaming | `LV-003`, `LV-010`, `LV-040`, `LV-084`, `LV-090` (signed-URL crypto/watermark worker: `No UI`) |
| `M20`, `X7`, `X8`, `X11` | Bangla support, FAQs, refund policy & tracker, order history & PDF invoices | `LV-037`, `LV-044`, `LV-045`, `LV-048`, `LV-050` |
| `S1`, `X38` | Recommendations ("For You", similar books, Editor's Pick), Author page & follow | `LV-001`, `LV-002`, `LV-020` |
| `S2`, `S14`, `X70`, `X72` | Sort/filter, Wishlist, custom Collections/Shelves, Continue Reading rail, shareable shelf | `LV-001`, `LV-016`, `LV-023`, `LV-024` |
| `S3`, `X42` | In-reader Bengali–English dictionary + Vocabulary builder & flashcard quiz | `LV-007`, `LV-026` |
| `S4`, `X26`, `X63`, `X71`, `X80` | Reading goals, streaks, stats, reminders, end-of-book screen, weekly/yearly summary | `LV-003`, `LV-025`, `LV-046` |
| `S5` | Coupons & seasonal campaigns | `LV-031`, `LV-036`, `LV-070` |
| `S6` | Refer & Earn | `LV-047` |
| `S8`, `X24` (quote card) | Shareable Bangla quote cards | `LV-008`, `LV-009`, `LV-028` |
| `S9` | Author Analytics v2 & CSV export | `LV-056` |
| `S10`, `X12`, `X18`, `X32` (print-PDF) | Local BD POD checkout, address book, licensed print-PDF, tracking & Print Partner portal | `LV-041`, `LV-042`, `LV-043`, `LV-069`, `LV-077`–`LV-080` |
| `S12`, `X20`, `X49`, `X73` | Notifications inbox, preferences, edition update & instant author sale alerts | `LV-046` |
| `S13`, `X23` | Future payment gateway (SSLCommerz) + auto-renew toggle | `LV-030`, `LV-031`, `LV-034` (driver swap & webhook handler: `No UI`) |
| `N1`, `X34` | Reading Circles / Book Clubs | `LV-027` |
| `N11`, `X33` | Web Reader | `LV-003`, `LV-005`–`LV-010` |
| `X13` | Account Balance (`অ্যাকাউন্ট ব্যালেন্স`) ledger & top-up | `LV-034` |
| `X14` | Book Series page | `LV-019` |
| `X16` | Pre-orders | `LV-002`, `LV-054` |
| `X25` | TTS Read-Aloud & Accessibility controls | `LV-003`, `LV-006` |
| `X27` | Data privacy, account deletion, device revocation | `LV-039`, `LV-040` |
| `X28` | Super Admin Executive Analytics & Finance Exports | `LV-087` |
| `X30` | Bilingual EN/BN switcher (user choice wins over IP) + Bengali numerals | `LV-015`, `LV-038`, `LV-080` |
| `X61` | Reader "Report typo/error in book" | `LV-008`, `LV-075` |
| `X74` | Author Promotions (free days & discounts) | `LV-060`, `LV-070` |
| `X102` | SMS OTP & bKash/Nagad Auto-Payment Verification Gateway + Broadcast | `LV-092` (operator gateway app is separate; HMAC webhook/polling: `No UI`) |
| `ADS` | Web AdSense & Android AdMob for non-Premium (never in reader) | `LV-001`, `LV-016`, `LV-018`, `LV-050` |
| `INFRA-1` | DB unique `trx_id` index, integer poisha splits, `WalletTransaction` `lockForUpdate()`, encrypted KYC/payout columns | `No UI` |
| `INFRA-2` | `robots.txt` AI crawler policy, dynamic XML `sitemap.xml`, `llms.txt`, JSON-LD, `hreflang`, OG tags | `No UI` (admin toggles in `LV-091`) |
| `INFRA-3` | Daily subscription lifecycle cron (auto-renew, 3d/1d reminders, 3d grace, downgrade), daily reconciliation job | `No UI` |
| `INFRA-4` | Sanctum auth/rate-limiting, `bfcache` `no-store` headers, API JSON error envelopes, R2 signed-URL TTL & watermark jobs | `No UI` |
| `INFRA-5` | `ENABLE_IN_APP_PAYMENT` Android build flag | `No UI` (conditionally hides payment CTAs on `LV-030`, `LV-031`, `LV-034`) |
| `EXTENDED` | All 30 doc-only extended items (`N2–N10`, `S7`, `X15`, `X29`, `X31`, `X35–X36`, `X39–X41`, `X43–X48`, `X50–X60`, `X75`, `X81`) | `Later` |
