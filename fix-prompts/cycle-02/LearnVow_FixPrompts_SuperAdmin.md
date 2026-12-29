# LearnVow Cycle-02 — Fix Prompt Pack: SUPER ADMIN

```text
Fix every Cycle-02 Super Admin / Governance defect below (write Pest regression tests for each):

1. [P0 — C2-SUPER-001] Partial Author Payout Double-Dip (`60000 - 50000 -> 60000 available`)
   - Root cause: laravel/app/Services/AuthorEarningService.php:343-358 only marks an `AuthorEarning` row `paid` if `net_poisha <= remaining`.
   - Fix: Implement proper partial payout settlement (add `author_payout_items` table or split the earning row inside a `DB::transaction` with `lockForUpdate()`) AND deduct `paid` payouts consistently in `availableBalancePoisha()`. Verify with Pest test: 60000 earning - 50000 paid payout = 10000 available.

2. [P0 — C2-SUPER-002] Subscription Pool Hijack, Float Gross Math, Wrong `source` Enum & Missing Settlement Job
   - Root causes:
     - `ReaderSyncController.php:34-77`: unbounded `reading_seconds`, no entitlement/Premium check.
     - `AuthorEarningService.php:111-125`: counts ALL `reading_progress` rows instead of active Premium subscribers only.
     - `SubscriptionPoolPage.php:67`: float `floor($monthlyGrossPoisha * 0.80)` on GROSS instead of integer `intdiv($net * $sharePct, 100)`.
     - `SubscriptionPoolPage.php:78`: queries `source = 'subscription_pool'` instead of `'subscription_read'` (always empty).
     - `routes/console.php`: no scheduled monthly pool settlement command.
   - Fix: Enforce server-side delta cap + active Premium check on pool reads; replace float gross math with integer net poisha reading `default_author_share_pct`; fix query to `'subscription_read'`; add monthly scheduled command `author:settle-subscription-pool` creating reviewable pending earnings.

3. [P1 — C2-SUPER-003] `config/backup.php` Misconfigurations
   - Root cause: `laravel/config/backup.php:255` alerts `'your@example.com'`, line `305` monitors `['local']` instead of `env('BACKUP_DISK', 'r2')`, and lines `27-40` do not exclude `.git`, `storage/logs`, `storage/app/backup-temp`.
   - Fix: Update `mail.to` to `env('BACKUP_ALERT_EMAIL')`, `monitor_backups.disks` to `[env('BACKUP_DISK', 'r2')]`, exclude `.git`, `storage/logs`, `storage/app/backup-temp`, and verify `backup:monitor` runs in `routes/console.php`.

4. [P1 — C2-SUPER-004] Dynamic `PlatformSetting` Overrides Bypassed Across Billing/Payout/Print/Home
   - Root causes:
     - `BillingService.php:77,137,211,285` (reads `config()` instead of `manual_fee_bps` & `default_author_share_pct`)
     - `AuthorEarningService.php:95,206` & `AuthorStudioWebController.php:299` & `AuthorStudioController.php:194` (hardcodes `MIN_PAYOUT_POISHA` instead of `currentSettings()['min_payout_poisha']`)
     - `PrintWebController.php:36` (reads `config()` instead of `AdminOperationsService::manualAccounts()`)
     - `resources/views/catalog/home.blade.php:9` (hardcodes `$premiumMonthlyBdt = 99`)
     - `BillingService.php:1690` (hardcodes `'keep ৳99'`)
   - Fix: Wire every one to `AdminOperationsService::currentSettings()` / `manualAccounts()` and add a Pest test confirming changing `manual_fee_bps=250` immediately returns `375` poisha on a `15000`-poisha order.

5. [P1 — C2-SUPER-005] Live Production Config Actions (Owner Manual Checklist)
   - Replace placeholder merchant bKash/Nagad `01700-000000` in `/admin/settings` with real distinct merchant numbers.
   - Rotate cPanel MySQL password for `caovbldc_lvuser` (previously rated `0/100` in Dec 22 audit) and update `.env` + `config:cache`.
   - Enroll owner TOTP 2FA on sole Super Admin account before switching `AdminPanelProvider.php:44` to `isRequired: true`.
   - Configure error tracking (Sentry/Flare) and daily log rotation (`LOG_STACK=daily`, `LOG_LEVEL=warning`).

6. [P2 — C2-SUPER-007] 5 Dead/Unwired Governance Settings (`drm_*`, `ai_*`)
   - Root cause: `ContentProtectionPage` (`drm_max_active_devices`, `drm_signed_url_ttl_minutes`, `drm_social_watermark_enabled`) and `AiFeaturesPage` (`ai_author_optout_enabled`, `ai_llms_txt_enabled`) are never read anywhere else.
   - Fix: Wire all 5 into `DeviceService`, `ReaderService`, `WatermarkService`, and `LegalAndSeoController::llmsTxt()`.

7. [P2 — C2-SUPER-008] Maintenance Mode Branded `503.blade.php`, Message & Auto Bypass Cookie
   - Root cause: `MaintenanceModePage.php:42,76-79` never passes `$maintenance_message` to `artisan down`, and `resources/views/errors/503.blade.php` does not exist.
   - Fix: Create Quiet Daylight EN/BN `errors/503.blade.php`, persist custom EN/BN downtime messages, auto-attach bypass cookie for the owner enabling maintenance mode, and sync Android flag.

8. [P2 — C2-SUPER-009] Audit Failed Web/API Email Logins
   - Root cause: `AuthService.php:257-263` throws `ValidationException` without dispatching `Illuminate\Auth\Events\Failed`.
   - Fix: Dispatch `event(new Failed('web', $user, ['email' => $email]))` on every invalid login attempt.

9. [P3 — C2-SUPER-010] Bangladesh Timezone (`Asia/Dhaka`) & Overlap Guards on Scheduler
   - Root cause: `laravel/config/app.php:67` = `'UTC'`; `routes/console.php:12-22` omits `timezone()` and `withoutOverlapping()`.
   - Fix: Add `->timezone('Asia/Dhaka')->withoutOverlapping()` on scheduled jobs, plus add daily expired OTP/outbox pruning.
```
