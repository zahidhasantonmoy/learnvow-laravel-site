# LearnVow Test Cycle-02 — Reader Role Report

> **Role:** `reader` (default logged-in user; plans: Free / Pay-per-book / Premium) | **Live Account:** `reader@learnvow.test`  
> **Live Target:** `https://vynixcore.top/` (`origin/main @ 0bd0324`) | **Local Verification:** `ReaderAndGoldenPathQaTest` + `c2-bug-proofs.json`  
> **Date:** 2026-12-29 | **Role Verdict:** **NO-GO** (P0 pool hijack + P1 XSS/PDF-device/PII/OTP/referral/nav bugs + `/bn/collections` 404)

---

## 1. Executive Summary

- **Live RBAC Boundary:** **100% PASS** — `reader@learnvow.test` received **`403` on all `/author/*`, `/admin/*`, `/admin/exports/*`, and `/print-partner/*` routes** (`live-rbac-matrix.csv`).
- **Cycle-01 Regressions:** `READER-001` (device delete API), `READER-002` (`/collections` 200), `READER-003` (support tickets), `READER-004/005/006/010/014..025` **FIXED** in Pest (`281/281`). However, **`READER-013` is STILL-OPEN on `PATCH /api/v1/clubs/{slug}/posts/{post}/moderate`** (+ 3 bonus PII leaks discovered)!
- **Critical Reader Security & Functional Bugs Proven:**
  - `reader.js:954` `fallbackEl.innerHTML` unsanitized DOM XSS surface under `'unsafe-inline' 'unsafe-eval'` CSP.
  - `ReaderChapterController.php:176-371` skips 3-device limit on PDF streaming.
  - `home.blade.php:113` Continue Reading shows **`0% · Ch. 1`** (`$prog->progress_percent` vs `$prog->percent`).
  - `/bn/collections` returns **`404`** on live!
  - `desktop` header/dropdown omits 6 Reader screens; `mobile` drawer omits `My Reports`.

---

## 2. Role Coverage Table

| Route / Screen | Test ID | Result | Evidence |
|---|---|---|---|
| `/library`, `/my-library`, `/en/my-library`, `/bn/my-library` (`LV-021`) | `B0-READER-004`, `B1-READER-002` | PASS | Live `200` |
| `/` Continue Reading & For You | `B0-READER-007`, `B1-READER-003` | **FAIL (P1)** | `home.blade.php:113` uses `$prog->progress_percent` / `chapter_number` (always `0% · Ch. 1`) |
| `/reader/{slug}` EPUB & PDF (`LV-003..010`) | `B1-READER-004..007`, `B9-SEC-012` | **FAIL (P1)** | `reader.js:954` `innerHTML` XSS; PDF skips 3-device limit; mixed EN+BN digits (`page ২ of ২০০`); `28×32` mobile buttons |
| `/reader/{slug}/notebook` (`LV-009`), `/offline-library` (`LV-022`) | `B1-READER-006/009` | PASS | Live `200` |
| `/wishlist` (`LV-023`), `/collections` (`LV-024`) | `B0-READER-002`, `B1-READER-010/011` | **FAIL (P2)** | `/collections` `200`, **`/bn/collections` = `404` live**; accepts unpublished `book_id` |
| `/reading-stats` (`LV-025`), `/vocabulary` (`LV-026`), `/quiz` (`LV-099`) | `B1-READER-012..014` | PASS | Live `200`; **missing from desktop nav** |
| `/referrals` (`LV-047`) | `B1-READER-015`, `B9-SEC-021` | **FAIL (P1)** | Live `200`; unverified signup farms 7d Premium (`c2-bug-proofs.json`); API exposes `referee_phone` |
| `/notifications` (`LV-046`) | `B1-READER-016/017` | WARN | Live `200`; no per-channel preference toggles (Proto `#65`) |
| `/wallet` (`LV-034`), `/orders` (`LV-037`), `/subscription` (`LV-030`), `/gifts/redeem` (`LV-035`) | `B1-READER-029`, `B5-PRICE-*` | WARN | Live `200`; `/wallet` shows placeholder **`01700-000000`**; `gifts/redeem` leaks sender PII |
| `/print-orders` (`LV-043`) | `B1-READER-029`, `B7-PRINT-006` | WARN | Live `200`; API leaks internal `partner_cost_poisha`/`author_share_poisha` |
| `/account/profile` (`LV-038/039`), `/account/devices` (`LV-040`) | `B0-READER-001/005`, `B1-READER-023..025` | PASS (warn) | Live `200`; `DELETE /api/v1/me/devices/{id}` works (uses numeric `id`); web UI lacks Change Password form |
| `/support`, `/support-chat`, `/reports`, `/reports/create` | `B0-READER-003`, `B1-READER-027` | **FAIL (P0/P1)** | Live `200`; staff reply 500, escalation leak, closed reopen, Review-report SQL bug |
| `/author/*`, `/admin/*`, `/print-partner/*` | `B1-READER-034` | **PASS** | 100% **`403`** (`live-rbac-matrix.csv`) |

---

## 3. Bugs & Findings (§8 Format)

| ID | Title | Severity | Role(s) | Relation/Flow | Preconditions | Steps to reproduce | Expected | Actual | Evidence | Root cause (file:line) | Suggested fix |
|---|---|---|---|---|---|---|---|---|---|---|---|
| `C2-READER-001` | Reader `fallbackEl.innerHTML` unsanitized DOM XSS surface under `'unsafe-inline' 'unsafe-eval'` CSP | P1 | Reader | B9 XSS | Malicious HTML in chapter body | Open `/reader/{slug}` in fallback HTML mode | Sanitized HTML / strict CSP | `this.fallbackEl.innerHTML = chapter.content_html \|\| ''` | `resources/js/reader.js:954`, `ReaderSecurityHeaders.php:20` | Same | Sanitize with DOMPurify before `innerHTML` & tighten CSP |
| `C2-READER-002` | Fixed-layout PDF streaming skips 3-device limit | P1 | Reader | B9 Logic | Reader at 3/3 devices requests PDF from 4th `X-Device-Id` | `GET /api/v1/books/{pdfSlug}/pdf` & `/pdf/stream` | `403 device_limit_reached` | Allowed! | `ReaderChapterController.php:176-371` | Missing `DeviceService::enforceForContentAccess()` | Call `enforceForContentAccess()` in both `pdfMeta()` & `streamPdf()` |
| `C2-READER-003` | `READER-013` still open on `PATCH /api/v1/clubs/{slug}/posts/{post}/moderate` (+ `gifts/redeem` & `referrals` PII leaks) | P1 | Reader, Support | B9 PII | Moderate club post or redeem gift via API | Inspect JSON response | Only `id, name` returned | Exposes `email`, `phone`, `status`, `plan`, `referral_code` (`club_moderate_exposes_user_email: true`, `mod_email: true`) | `c2-bug-proofs.json` `P1_API_PII_LEAKS` | `ReadingCircleService.php:219`, `BillingService.php:795`, `ReferralService.php:175` | Use API Resources projecting `id, name` only; mask/omit `referee_phone` |
| `C2-READER-004` | Unverified email signup grants immediate 7-day Premium referral reward to both accounts | P1 | Reader | B9 Logic | Register via `referral_code` with unverified email | `POST /api/v1/auth/register` with `referral_code` | Reward granted ONLY after email+phone verification | Both `ref3` & `r1` immediately got **`active` Premium** (`email_verified_at: null`)! | `c2-bug-proofs.json` `P1_REFERRAL_FARMING_UNVERIFIED` | `AuthService.php:335`, `ReferralService.php` | Defer referral reward until referee verifies email/phone |
| `C2-READER-005` | Shared global `otp-phone:unknown` rate-limit bucket on email verification (3/min site-wide DoS) | P1 | Reader | B6 / B9 Abuse | Two users verify email in same minute | Call `POST /email/verify/code` or `/resend` | Per-user throttle key | Shares global `otp-phone:unknown` (3/min for ENTIRE site!) | `AppServiceProvider.php:176-200`, `routes/web.php:106-112` | Missing `email-otp` limiter keyed by `$request->user()->id` | Add dedicated `email-otp` & `email-otp-verify` limiters keyed by user ID |
| `C2-READER-006` | OTP cross-purpose replay (`phone_verify` logs into `/login/otp/verify`) | P1 | Reader | B6 / B9 Auth | Request `phone_verify` OTP | Call `AuthService::verifyOtp()` with that code | Rejected (wrong purpose) | **`REPLAYED_SUCCESS_USER_ID_4`**! | `c2-bug-proofs.json` `P1_OTP_CROSS_PURPOSE_REPLAY` | `AuthService.php:115-121,173-185` | Add `->where('purpose', $expectedPurpose)` on both verify queries |
| `C2-READER-007` | Web `/reset-password` does NOT revoke existing Sanctum Bearer tokens | P1 | Reader | B9 Auth | User resets password on web | Replay old Bearer token on `/api/v1/me` | `401 Unauthorized` | Token stays valid forever (`sanctum.expiration = null`) | `PasswordResetController.php:53-65` | Bypasses `PasswordResetService` | Call `$user->tokens()->delete()` on web password reset |
| `C2-READER-008` | Homepage `Continue Reading` always shows `0% · Ch. 1` (wrong property names) | P1 | Reader | B4 / B8 Home | Reader has reading progress | Load `/` as logged-in Reader | Real `%` & chapter | `$prog->progress_percent` & `$prog->chapter_number` are undefined (`percent` & `chapter` are real columns) | `laravel/resources/views/catalog/home.blade.php:113` | `home.blade.php:113` | Change to `$prog->percent` & `$prog->chapter` |
| `C2-READER-009` | `/bn/collections` returns `404` live & `collections` accepts unpublished `book_id` | P2 | Reader | B1 Reader | Visit `/bn/collections` | `GET /bn/collections` | `200 OK` localized shelves | Live **`404`**; `addBookToCollection` omits `->published()` | `live-rbac-matrix.csv`, `LibraryEngagementWebController.php:101` | `routes/web.php:235`, `EngagementController.php:117` | Add `/{locale}/collections` route; enforce `->published()` |
| `C2-READER-010` | Unentitled logged-in Reader gets `403` on sample chapter 1 without `?mode=sample` | P2 | Reader | B1 Reader API | Authenticated free Reader | `GET /api/v1/books/{paidSlug}/chapters/1` | `200` sample chapter (same as Guest) | `403 entitlement_required` | `ReaderService.php:117` | `laravel/app/Services/ReaderService.php:117` | Remove `($user === null \|\| $requestedSampleMode)` guard on sample chapters |
| `C2-READER-011` | Mixed EN+BN digits on `/reader/gitanjali` (`page ২ of ২০০`, `2/200`) + `28×32` mobile toolbar buttons | P2 | Reader | B8 Reader UX | Open `/reader/gitanjali` on `360×800` | Inspect topbar, toolbar & bottom bar | Consistent locale digits + `>=44px` buttons | Mixed EN+BN digits; 3-row toolbar with `28×32`–`32×32` buttons | `b8-reader-gitanjali-360x800-toolbar.png`, `b8-reader-gitanjali-1440x900-digits.png` | `resources/js/reader.js`, `resources/views/reader/show.blade.php` | Localize full footer string & digits; increase mobile tap targets or move secondary tools into drawer |
| `C2-READER-012` | Desktop nav omits 6 Reader screens; mobile drawer omits `My Reports`; no web Change Password form or notification preferences | P3 | Reader | B8 Nav / Proto | Logged-in Reader on desktop vs mobile | Inspect nav menus & `/account/profile` | Parity between desktop, mobile & Proto | 6 screens mobile-only; `My Reports` desktop-only; no web password form | `layouts/app.blade.php:213-353` | Same | Add desktop links + mobile `My Reports` + web Change Password form |
| `C2-READER-013` | `fixTrx` uses float math; `downgradeSubscriptionToFree()` sets `plan='free'` instead of `'pay_per_book'` | P3 | Reader | B5 Billing | Fix TrxID with decimal; expire sub with owned books | Check `BillingWebController:90` & `BillingService:1711` | Integer parser & `syncUserPlan()` | Float `round((float)*100)` & forced `'free'` | Code proof | `BillingWebController.php:90`, `BillingService.php:1711` | Use `bdtStringToPoisha()` and `syncUserPlan()` |
