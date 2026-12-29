# LearnVow Test Cycle-02 — Cross-Cutting Flows Report

> **Scope:** Content Lifecycle (B3) · Merchandising (B4) · Pricing & Purchase (B5) · Communications (B6) · Print Pipeline & Support Flow (B7)  
> **Evidence:** Live probes (`https://vynixcore.top/`), `c2-bug-proofs.json` (19 deterministic SQLite proofs), `live-rbac-matrix.csv`, `281`-test Pest suite  
> **Date:** 2026-12-29 | **Verdict:** **NO-GO**

---

## 1. Content Lifecycle (B3 — Upload → Approve → Publish → Edit → Unpublish)

- **State Machine Results:**
  - `draft → in_review`: Works on web; **FAIL on API** — `accept_author_contract` is omitted from API validation (`AuthorStudioService.php:184-191`) and auto-stamped without consent.
  - `in_review → published` (Admin): Works; `BookResource.php:185` also allows approving unsubmitted `draft` books directly.
  - `in_review → rejected → resubmit → approved`: Works in DB/UI; **missing Author notification** on both approval and rejection (`AuthorStudioService.php:283-375`).
  - **CRITICAL GAP — Post-Approval Live Edits (`P1`, `C2-AUTH-003`):** Editing title, **price (`৳150→৳200`)**, `is_preorder`+future date, or replacing EPUB/PDF/audio/cover on an ALREADY-`published` book **never re-enters `in_review`** (`c2-bug-proofs.json`: `status_after_edit: "published"`). Partial `saveBook()` also resets omitted print flags (`bd_pod`/`print_pdf`) to `false`!
  - `published → taken_down`: Existing direct buyers **retain permanent access** (`32458c9` verified in Pest); Premium-only loses access; disappears from public catalog.
  - **Upload Security (`P1`, `C2-AUTH-005`):** Presigned upload validates client-declared JSON metadata only — **no real magic-byte check**, `confirmUploadedAsset()` **creates ghost `BookFile` rows without verifying R2 existence**, and checksum hashes `$key.'|'.$sizeBytes` instead of file bytes (`PresignedUploadService.php:184-205`). Raw paths remain `$hidden`.

---

## 2. Merchandising — Ordering, Highlighting & Pagination (B4)

- **Homepage Sections Observed Live (`live-home.html`):**
  1. Static Hero + Hardcoded **`৳99/month` Premium card** (`home.blade.php:9`)
  2. `Trending Now` (`reads_count DESC, rating_avg DESC, id DESC`)
  3. `New This Week` (`published_at DESC, id DESC`)
  4. `Free Books & Public-Domain Classics`
  5. `Browse by Category` (6 active categories: `fiction` 93, `self-help` 40, `academic` 37, `technology` 9, `history` 4, `islamic` 1)
  - *Note:* `Bestsellers` is cleanly hidden live because `paid=0` (out of `184` published books, **`184` are free**!).
- **Defects Proven:**
  - **`P1` Dead Banners & Ignored Schedule (`C2-ADMIN-005`):** `catalog/home.blade.php` **never renders `$banners`**; `home_mid`/`catalog_top` unused; `BookService::getHomeRails()` returned BOTH `"Expired Banner"` and `"Future Banner"` (`c2-bug-proofs.json`)!
  - **`P1` Broken Continue Reading Rail:** `home.blade.php:113` reads `$prog->progress_percent` & `$prog->chapter_number` instead of real DB columns `$prog->percent` & `$prog->chapter` → **always displays `0% · Ch. 1`**!
  - **`P2` Missing Featured/Show-on-Top Flags:** `books` table has NO `is_featured`, `featured_order`, `show_on_top`, `is_bestseller`, or `sort_order`; Admin cannot edit book merchandising fields.
  - **`P2` Promotion Card Inconsistency:** `book-card.blade.php:13` & API `BookResource` show raw `price_bdt` (not discounted promo price / `"Promoted"` badge).
  - **`P2` Cache Invalidation Gaps (`C2-ADMIN-010`):** Only `BookObserver` calls `CatalogCache::flush()`; Banner (10m), Category (15m), AuthorPromotion, and Author edits stay stale!
  - **Live Pagination Check (`B4-MERCH-007`):** Pages `1..5` (`60` slots) across ALL 6 sorts on live `https://vynixcore.top/api/v1/books?per_page=12` returned **`60 unique / 0 duplicates`** on this snapshot — **however**, `BookService::applySort()` still lacks an `id` tie-breaker on `popularity`, `rating`, `price_asc`, `price_desc`, `title_az` (risking drift when rows update).

---

## 3. Pricing, Purchase, Royalties, Coupons, Premium & Refunds (B5)

- **Core Integer-Poisha Split:** `OrderItem::splitPoisha()` (`intdiv`) produces exact `author_share + platform_share === net` (`15000 → 12000 + 3000` when fee = 0 bps). **Verified.**
- **Live Commerce Blocker (`P1`):** **`184/184` live books are free (`paid=0`)** and live `/wallet` displays placeholder **`01700-000000`**.
- **Critical Money Bugs Proven (`c2-bug-proofs.json`):**
  1. **`P0` Partial Payout Double-Dip** (`AuthorEarningService.php:343-358`): `60000` earning − `50000` paid leaves **`60000` available**!
  2. **`P0` Self-Gift Royalty Bypass** (`BillingService.php:195,742`): Author earned **`12000` poisha** gifting own book!
  3. **`P0` Subscription Pool Hijack** (`ReaderSyncController.php:34`, `AuthorEarningService.php:111`): Free reader's `9999999`s captured **`100.00%` (`7920/7920` poisha)** of the pool!
  4. **`P1` Dynamic Settings Bypassed** (`BillingService.php:77`): `manual_fee_bps=250` returned **`0`** instead of `375` poisha!
  5. **`P1` Coupon Abandoned-Order Burn** (`BillingService.php:159`): `used_count` increments to `1` while order is still `pending`, plus no `lockForUpdate()` race guard!
  6. **`P1` Refund Gaps:** `print_pdf` refund leaves `PdfDownload.revoked_at = null`; spent `wallet_topup` refund drives balance to **`-10000` poisha**!
  7. **`P2` Float Math Violations:** `BillingWebController.php:90` (`fixTrx`) and `SubscriptionPoolPage.php:67` (`floor(gross * 0.80)`).
  8. **`P2` Downgrade Plan Bug:** `BillingService.php:1711` sets `users.plan='free'` instead of `'pay_per_book'` when buyer also owns individual books.

---

## 4. Communications — SMS, OTP & Email (B6)

- **Live External Delivery Status:** `BLOCKED` — no designated BD test phone or test email inbox was provided, so **zero real SMS/emails** were sent (preventing spam to real users!).
- **Code & Deterministic Security Proofs:**
  - **`P1` Shared Global Email-Verification Rate Limit (`AppServiceProvider.php:186-214`, `routes/web.php:106-112`):** Email verification uses `throttle:otp`/`otp-verify` keyed on `phone` (absent!) → **every user on the site shares `otp-phone:unknown` (3/min global DoS!)**.
  - **`P1` OTP Cross-Purpose Replay (`AuthService.php:114,173`):** **CONFIRMED** — `phone_verify` OTP logged user in via `verifyOtp()` (`REPLAYED_SUCCESS_USER_ID_4`)!
  - **`P1` Phone Verify Spam-Before-Check (`PhoneVerificationController.php:47`):** Sends SMS OTP to another user's phone before checking uniqueness!
  - **`P1` Missing Email Code Attempt Counter (`EmailVerificationService.php:48`):** No max-attempt lockout on 6-digit email code (60-min TTL).
  - **`P1` Zero Support Notifications (`AdminOperationsService.php:432-565`)** & **Missing Author Approve/Reject Notifications**.
  - **`P2` Web Password Reset Leaves Sanctum Tokens Active (`PasswordResetController.php:53`)** + **Web Forgot Password User Enumeration (`passwords.user`)**.
  - **`P2` Bengali Digits Rejected in Phone/OTP (`PhoneNormalizer.php:14`, `VerifyOtpRequest.php:21`)**.
  - **`P2` Hardcoded EN-Only Mail Templates:** `BillingNotification.php:39`, `LearnVowNotification.php:42`, default `ResetPassword`, legacy Warm Heritage `#FDF8EE`/`#1B5E3B` colors in `emails/admin-broadcast.blade.php`.
  - **OTP Secrecy:** Never returned in API responses; `SendOtpJob.php:35` redacts OTP in production logs (`[REDACTED]`).

---

## 5. Print Pipeline & Support Flow (B7)

- **Print Pipeline (Golden Path Steps 8–10):**
  - **`P1` COD Delivered Royalty Missing (`C2-PP-001`):** `order.status` stays `cod_confirmed`, **`cod_earning_created: false` (`৳0`)**!
  - **`P1` Partner Missing COD Collection Amount (`C2-PP-002`):** `view-order.blade.php:60-69` omits `total_poisha`.
  - **`P1` Bengali `"ঢাকা"` Shipping Overcharge (`C2-PP-003`):** `Dhaka = 6000` (`৳60`), **`ঢাকা = 11000` (`৳110`)**!
  - **`P2` Blank Tracking Allowed on `shipped` (`C2-PP-004`)**.
  - **`P2` Static Manual Payment Numbers (`PrintWebController.php:36`)**: ignores Super Admin `/admin/settings`.
  - **`P2` Reader API `/api/v1/print-orders` Leaks Internal Margins (`PrintController.php:22`)**: exposes `partner_cost_poisha`, `author_share_poisha`, `platform_share_poisha`.
  - *Working:* `bd_pod` forward-only pipeline enforced (`PARTNER-007`), `print_pdf` watermarked mPDF max-3 downloads verified.
- **Support Flow (Golden Path Step 11):**
  - **`P0` `ViewSupportTicket` Reply Fatal HTTP `500` (`C2-SUP-001`)**.
  - **`P1` `'in_progress'` Rejected (`C2-SUP-002`)**.
  - **`P1` Internal Escalation Note Leaked to Reader (`C2-SUP-003`)**.
  - **`P1` Zero Notifications on Reply/Escalation/Resolution (`C2-SUP-004`)**.
  - **`P2` Closed Tickets Reopenable via Direct POST (`C2-SUP-006`)**.
  - **`P2` Review-Report SQL Crash Risk on `GET /reports` (`C2-SUP-007`)**.
  - **`P2` `/contact` Not Saved to Ticket Inbox (`C2-SUP-008`)**.
  - *Note:* `/support-chat` is a synchronous form-based ticket thread (no WebSocket live chat as depicted in Prototype `#61`).
