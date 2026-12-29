# LearnVow Cycle-02 — Fix Prompt Pack: READER

```text
Fix every Cycle-02 Reader defect below (write Pest regression tests for each):

1. [P1 — C2-READER-001] Reader DOM XSS Surface (`fallbackEl.innerHTML`)
   - Root cause: laravel/resources/js/reader.js:954 sets `this.fallbackEl.innerHTML = chapter.content_html || ''` under `'unsafe-inline' 'unsafe-eval'` CSP (`ReaderSecurityHeaders.php:20`).
   - Fix: Sanitize `chapter.content_html` with DOMPurify before assigning `innerHTML`, and tighten CSP (remove `'unsafe-eval'` if compatible with epub.js/pdf.js build).

2. [P1 — C2-READER-002] PDF Streaming Skips 3-Device Limit
   - Root cause: laravel/app/Http/Controllers/Api/V1/ReaderChapterController.php:176-371 (`pdfMeta` and `streamPdf`).
   - Fix: Call `DeviceService::enforceForContentAccess()` for paid books in both methods.

3. [P1 — C2-READER-003 / READER-013+] API PII Leaks (`clubs/moderate`, `gifts/redeem`, `referrals`)
   - Root causes: `ReadingCircleService.php:219`, `BillingService.php:795`, `ReferralService.php:175`.
   - Fix: Use explicit API Resources exposing ONLY `id, name` on `user`/`moderator`/`sender`, and mask/omit `referee_phone`.

4. [P1 — C2-READER-004] Unverified Email Signup Referral Farming
   - Root cause: `AuthService.php:335` grants 7d Premium immediately to both users before email/phone verification.
   - Fix: Create referral as `pending` and award Premium days only after verification completes.

5. [P1 — C2-READER-005] Global `otp-phone:unknown` Rate-Limit Bucket on Email Verification
   - Root cause: `AppServiceProvider.php:176-200`, `routes/web.php:106-112`, `routes/api.php:159-165`.
   - Fix: Register dedicated `email-otp` and `email-otp-verify` limiters keyed by `$request->user()->id` + IP, and add max-5 failed-attempt lockout in `EmailVerificationService.php:48`.

6. [P1 — C2-READER-006] OTP Cross-Purpose Replay (`phone_verify` <-> `auth`)
   - Root cause: `AuthService.php:115-121, 173-185`.
   - Fix: Filter `->where('purpose', 'phone_verify')` vs `->where('purpose', 'auth')`.

7. [P1 — C2-READER-007] Web `/reset-password` Leaves Sanctum Tokens Active
   - Root cause: `PasswordResetController.php:53-65`.
   - Fix: Call `$user->tokens()->delete()` inside reset callback (matching API `PasswordResetService`).

8. [P1 — C2-READER-008] Homepage `Continue Reading` Always Shows `0% · Ch. 1`
   - Root cause: `laravel/resources/views/catalog/home.blade.php:113` accesses `$prog->progress_percent` and `$prog->chapter_number` instead of real DB columns `$prog->percent` and `$prog->chapter`.
   - Fix: Change to `round((float) $prog->percent)` and `$prog->chapter ?: 1` (with `BnNumeral::convert()` on BN!).

9. [P2 — C2-READER-009] `/bn/collections` 404 & Unpublished `book_id` Allowed in Collections
   - Root cause: `routes/web.php:235` lacks `/{locale}/collections`; `LibraryEngagementWebController.php:101` & `EngagementController.php:117` omit `->published()`.
   - Fix: Add localized `/{locale}/collections` route, translate `"Select a book…"` & `#idx` on `collections.blade.php:67`, and add `->published()` check.

10. [P2 — C2-READER-010] Logged-in Unentitled Reader Blocked From Sample Chapter 1 Without `?mode=sample`
    - Root cause: `laravel/app/Services/ReaderService.php:117`.
    - Fix: Allow sample chapters (`chapter_number <= $maxSampleChapter`) for any user regardless of `?mode=sample`.

11. [P2 — C2-READER-011] Reader Mixed EN+BN Digits & Sub-44px Mobile PDF Toolbar
    - Evidence: `screenshots/cycle-02/b8-reader-gitanjali-360x800-toolbar.png`, `b8-reader-gitanjali-1440x900-digits.png`.
    - Fix: Fully localize bottom footer (`"You are on page ২ of ২০০ (১%)"`) and topbar (`2/200`) to match active locale numerals, and raise mobile PDF toolbar buttons from `28x32` to `>=44px` (moving `1P`/`2P`/`Pin`/`Fullscreen` into overflow/settings drawer on `<640px`).

12. [P3 — C2-READER-012 / C2-READER-013] Nav Parity, Web Change Password, Notification Prefs, Float & Plan Downgrade
    - Add desktop links for `/reading-stats`, `/vocabulary`, `/referrals`, `/gifts/redeem`, `/print-orders`, `/offline-library`, and add `My Reports` to mobile drawer (`layouts/app.blade.php:213-353`).
    - Add Change Password form on `/account/profile` (web) and per-channel notification toggles.
    - Replace float math in `BillingWebController.php:90` with `bdtStringToPoisha()`.
    - Call `syncUserPlan()` instead of forcing `'free'` in `BillingService.php:1711`.
```
