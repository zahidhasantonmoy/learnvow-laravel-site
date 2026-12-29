# LearnVow Cycle-02 — Fix Prompt Pack: SECURITY (Cross-Cutting P0/P1/P2)

Paste this entire prompt into your coding agent to resolve all cross-cutting security vulnerabilities from `reports/cycle-02/LearnVow_Report_Security.md`:

```text
Fix every Cycle-02 Security defect below on branch fix/cycle-02-security (do NOT push straight to main; add Pest regression tests for every fix and verify `php artisan test` + `composer audit` pass):

1. [P0 — B9-SEC-027a] Supply-Chain Vulnerabilities (composer audit: 55 advisories, 1 CRITICAL livewire/livewire RCE + 15 HIGH)
   - Root cause: laravel/composer.json lines 10-27 use wildcard "*" version constraints.
   - Evidence: screenshots/cycle-02/evidence-composer-audit.json (livewire/livewire CRITICAL RCE via paginated components, spatie/laravel-medialibrary arbitrary file read/delete, symfony/http-foundation CVE-2026-149628/149603/151726, eloquent-power-joins SQLi, egulias/email-validator SMTP command injection, guzzlehttp/guzzle, openspout/openspout, masterminds/html5, symfony/html-sanitizer, symfony/mime).
   - Fix: Pin explicit semver constraints in laravel/composer.json, run `composer update` to patched releases, run `composer audit`, and evaluate upgrading `epubjs`/`@xmldom/xmldom` for npm audit.

2. [P0 — C2-SUPER-001 / B9-SEC-018] Partial Author Payout Double-Dip
   - Root cause: laravel/app/Services/AuthorEarningService.php:343-358 only marks an AuthorEarning row `paid` if `net_poisha <= remaining`. A ৳500 payout against a ৳600 earning leaves ৳600 `available`.
   - Fix: Track settled amounts properly (either deduct `paid` payouts in `availableBalancePoisha()` + add `author_payout_items` allocation table, or split earning rows inside a DB transaction using `lockForUpdate()`). Add Pest test asserting 60000 - 50000 = 10000 available.

3. [P0 — C2-SUPER-002 / B9-SEC-019] Subscription Author Pool reading_seconds Hijack
   - Root cause: laravel/app/Http/Controllers/Api/V1/ReaderSyncController.php:34-77 accepts unbounded `reading_seconds` with no entitlement/Premium check; laravel/app/Services/AuthorEarningService.php:111-125 sums all `reading_progress` rows without restricting to active Premium subscribers.
   - Fix: Cap per-request delta `reading_seconds` (server-side elapsed-time guard, e.g. max 120s per sync), require published + entitled access, and restrict pool queries to active Premium subscribers (and exclude author's own reads).

4. [P0 — C2-AUTH-001 / B9-SEC-018] Self-Gift Royalty Bypass
   - Root cause: laravel/app/Services/BillingService.php:195-204 (`createGiftOrder`) and 742-796 (`redeemGiftCode`) never block self-gift or self-redemption.
   - Fix: Throw AuthorizationException when `$book->author?->user_id === $sender->id` in `createGiftOrder()` and when `$gift->sender_user_id === $recipient->id` in `redeemGiftCode()`.

5. [P1 — C2-READER-001 / B9-SEC-012] Reader DOM XSS Surface + Banner URL Scheme
   - Root cause: laravel/resources/js/reader.js:954 sets `this.fallbackEl.innerHTML = chapter.content_html || ''` under `'unsafe-inline' 'unsafe-eval'` CSP (ReaderSecurityHeaders.php:20); BannerResource.php:86 accepts `javascript:` in `link_url`.
   - Fix: Sanitize `chapter.content_html` with DOMPurify (or server-side allowlist sanitizer) before `innerHTML`, tighten CSP where possible, and validate `link_url` starts with `https://`, `http://`, or `/`.

6. [P1 — C2-READER-002 / B9-SEC-020a] PDF Streaming Missing 3-Device Limit
   - Root cause: laravel/app/Http/Controllers/Api/V1/ReaderChapterController.php:176-371 (`pdfMeta` and `streamPdf`) omit `DeviceService::enforceForContentAccess()`.
   - Fix: Enforce 3-device limit on both `pdfMeta()` and `streamPdf()` for paid books, matching EPUB/audio streaming.

7. [P1 — C2-READER-003 / C2-AUTH-004 / B9-SEC-025] 4 API PII Leaks (`READER-013`+)
   - Root causes:
     - laravel/app/Services/ReadingCircleService.php:219 (`moderatePost` returns raw `user` + `moderator`)
     - laravel/app/Services/ReviewService.php:145 (`replyToReview` returns raw `user` exposing reviewer email/phone to Author)
     - laravel/app/Services/BillingService.php:795 (`redeemGiftCode` returns raw `sender`)
     - laravel/app/Services/ReferralService.php:175 (`referee_phone` exposed)
   - Fix: Return explicit API Resources projecting ONLY `['id', 'name']` for nested `user`/`moderator`/`sender` objects, and mask/omit `referee_phone`.

8. [P1 — C2-READER-005 / B9-SEC-022b] Shared Global `otp-phone:unknown` Rate-Limit Bucket on Email Verification
   - Root cause: laravel/app/Providers/AppServiceProvider.php:176-200 keys `otp`/`otp-verify` on `phone`, but routes/web.php:106-112 & routes/api.php:159-165 (email verify/resend) have no `phone` field → entire site shares one 3/min bucket!
   - Fix: Register dedicated `email-otp` and `email-otp-verify` RateLimiters keyed by `$request->user()->id` + IP, and apply them to the 4 email verification routes. Also add a failed-attempt cap (max 5) in EmailVerificationService.php:48.

9. [P1 — C2-READER-006 / B9-SEC-022c] OTP Cross-Purpose Replay
   - Root cause: laravel/app/Services/AuthService.php:115-121 & 173-185 do not filter `otp_codes.purpose`.
   - Fix: Add `->where('purpose', 'phone_verify')` in `verifyPhoneForUser()` and `->where('purpose', 'auth')` in `verifyOtp()`.

10. [P1 — C2-READER-004 / B9-SEC-021] Unverified Email Signup Referral Farming
    - Root cause: AuthService.php:335 calls `applyReferralOnSignup()` immediately on unverified registration.
    - Fix: Record referral as `pending` at signup and grant the 7-day Premium reward ONLY after the referee verifies email & phone.

11. [P1 — C2-READER-007 / B9-SEC-002] Web Password Reset Leaves Sanctum Tokens Active
    - Root cause: laravel/app/Http/Controllers/Auth/PasswordResetController.php:53-65 never deletes Sanctum tokens.
    - Fix: Call `$user->tokens()->delete()` inside the password reset callback (matching API PasswordResetService). Also return a neutral message on web forgot-password to prevent user enumeration.

12. [P1 — C2-GUEST-002 / B9-SEC-010] Private Reading Circles Viewable & Joinable by Strangers
    - Root cause: ReadingCircleWebController.php:36-67, EngagementController.php:405-420, ReadingCircleService.php:76-92 ignore `is_public`.
    - Fix: Require membership or `is_public === true` (or admin/support) to view/join a circle; return 403 otherwise.

13. [P1 — C2-ADMIN-006 / C2-SUPER-006 / B9-SEC-003] Optional 2FA for Admin/Super Admin + Print Partner 2FA
    - Root cause: AdminPanelProvider.php:44 sets `isRequired: false`; PrintPartnerPanelProvider has no MFA.
    - Fix: After owner enrolls TOTP, enforce `isRequired: true` for `super-admin`/`admin` and enable optional TOTP on `PrintPartnerPanelProvider`.

14. [P1 — C2-SUP-005 / B9-SEC-009] Support Access to `/admin/sms-broadcast`
    - Root cause: SmsBroadcastPage.php:77-81 allows `support` role.
    - Fix: Restrict `canAccess()` to `['super-admin', 'admin']`.

15. [P2 — B9-SEC-020c / B9-SEC-022d / B9-SEC-023b / B9-SEC-026] Remaining Hardening
    - Remove default `'learnvow-sslcommerz-stub-secret'` fallback in `config/learnvow.php:55` (fail closed when empty).
    - Add `throttle:60,1` on guest catalog APIs and `throttle:20,1` on `/api/v1/books/{slug}/search` in `routes/api.php`.
    - Append `SecurityHeaders` (HSTS, `X-Frame-Options`, `X-Content-Type-Options`) to `api` middleware group in `bootstrap/app.php`.
    - Dispatch `event(new Failed('web', $user, ['email' => $email]))` in `AuthService.php:257-263` so web/API failed logins appear in `audit_logs`.
    - Check `PhoneVerificationController.php:47` to verify phone uniqueness BEFORE sending SMS OTP.
```
