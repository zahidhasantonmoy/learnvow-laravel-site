# LearnVow Test Cycle-02 — Super Admin Role Report

> **Role:** `super-admin` (sole owner account) | **Panel:** `/admin` (Governance group + all Admin/Support)  
> **Live Login Status:** `BLOCKED` on live (`monekostomathanosto@gmail.com` via `/login/email` returned to `/login`; **did NOT retry** to avoid locking out the sole owner account). All Super Admin permissions, policies, settings, pool math, payouts, and governance screens were thoroughly verified via **codebase audit + isolated in-memory SQLite proofs + 281-test Pest suite (`SuperAdminQaCycle1Test`)**.  
> **Date:** 2026-12-29 | **Role Verdict:** **NO-GO** (P0 partial-payout double-dip + P0 subscription pool hijack + P1 config/backup/2FA/dynamic-settings bugs)

---

## 1. Executive Summary

- **Privilege Isolation (Verified Live & Local):** All 16 Super-Admin-only URLs (`/admin/users`, `/roles`, `/devices`, `/audit-logs`, `/settings`, `/pool`, `/maintenance`, `/backups`, `/protection`, `/ai-features`, `/sms-gateway`, `/exports/orders`, `/exports/payouts`) returned **`403`** for Reader, Author, Print Partner, Support, and Admin on live `https://vynixcore.top/` (`live-rbac-matrix.csv`).
- **Critical Financial Bugs Owned by Super Admin Flows:**
  1. **`P0` Partial Payout Double-Dip** (`AuthorEarningService.php:343-358`): Paying `৳500` against a `৳600` earning row leaves **`৳600` still `available`**!
  2. **`P0` Subscription Pool Hijack & Wrong Dashboard Query** (`AuthorEarningService.php:111-125`, `SubscriptionPoolPage.php:67,78`): Unentitled Free reader inflates `reading_seconds` to hijack **100%** of the pool; `/admin/pool` uses float `floor(gross * 0.80)` and queries `source='subscription_pool'` (always empty vs real `'subscription_read'`).
- **Critical Operational / Config Gaps:** `config/backup.php` alerts `your@example.com` and monitors `'local'` instead of `'r2'`; `5` Governance settings (`AiFeaturesPage` & `ContentProtectionPage`) are completely dead/unwired; live placeholder merchant numbers `01700-000000` remain active; 2FA is optional (`isRequired: false`).

---

## 2. Role Coverage Table

| Route / Screen | Role Allowed | Test ID | Result | Evidence |
|---|---|---|---|---|
| `/admin/settings` | SA only | `B0-SUPER-004`, `B1-SUPER-002` | **FAIL** | Live `403` for non-SA; `BillingService`/`PrintWebController`/`home.blade.php` ignore DB overrides (`c2-bug-proofs.json`) |
| `/admin/exports/orders`, `/admin/exports/payouts` | SA only | `B1-SUPER-003` | PASS (blocked) | Live `403` for all non-SA; live SA download `BLOCKED` (owner login) |
| `/admin/roles`, `/create`, `/{id}/edit` | SA only | `B0-SUPER-001`, `B1-SUPER-004` | PASS | Core-7 non-deletable verified in `SuperAdminQaCycle1Test` |
| `/admin/users`, `/create`, `/{id}/edit` | SA only | `B1-SUPER-005` | PASS | Live `403` for all non-SA; sole SA delete/ban lock verified in `UserPolicy` |
| `/admin/devices` | SA only | `B1-SUPER-006` | PASS | Live `403` for all non-SA; `DevicePolicy::revoke` verified |
| `/admin/author-payouts` (Approve / Mark Paid / Reject) | SA only | `B1-SUPER-007`, `B5-PRICE-021` | **FAIL (P0)** | Partial payout double-dip confirmed (`60000→50000` leaves `60000` available!) |
| `/admin/pool` & `/admin/subscription-pool` | SA only | `B1-SUPER-008`, `B5-PRICE-022` | **FAIL (P0)** | Float gross math, wrong `source='subscription_pool'`, no distribution runner, 100% hijack |
| `/admin/audit-logs` | SA only | `B0-SUPER-003`, `B1-SUPER-009` | WARN | Live `403` for all non-SA; diff viewer works; `/login/email` failed logins NOT audited |
| `/admin/backups` | SA only | `B1-SUPER-010`, `B10-PROD-005` | **FAIL (P1)** | `config/backup.php:255` = `your@example.com`; `:305` monitors `'local'` not `'r2'` |
| `/admin/protection` | SA only | `B1-SUPER-011` | **FAIL (P2)** | 3 `drm_*` settings saved to DB but never read anywhere in codebase |
| `/admin/ai-features` | SA only | `B1-SUPER-012` | **FAIL (P2)** | 2 `ai_*` settings saved to DB but never read anywhere (`llms.txt` ungated) |
| `/admin/sms-gateway` | SA only | `B1-SUPER-012`, `B6-COMM-001` | WARN | Live `403` for non-SA; live SIM/Android phone delivery `BLOCKED` (no test phone supplied) |
| `/admin/maintenance` | SA only | `B1-SUPER-013`, `B10-PROD-002` | **FAIL (P2)** | `$maintenance_message` unused; missing branded `503.blade.php`; no auto bypass cookie |
| `/admin/authors/{id}` (unmasked bKash, suspend, share %) | SA only | `B1-SUPER-014` | PASS | Strictly SA-only via `AuthorPolicy` |
| `/admin/profile` (2FA) | SA / Staff | `B0-SUPER-002` | **FAIL (P1)** | 2FA optional (`isRequired: false`), not mandatory |

---

## 3. Bugs & Findings (§8 Format)

| ID | Title | Severity | Role(s) | Relation/Flow | Preconditions | Steps to reproduce | Expected | Actual | Evidence | Root cause (file:line) | Suggested fix |
|---|---|---|---|---|---|---|---|---|---|---|---|
| `C2-SUPER-001` | Partial author payout leaves entire earning row `available` (double-dip!) | **P0** | Super Admin, Author | GP Step 6 / B5 Payouts | Author has one `৳600` (`60000`) `available` earning | Author requests `৳500` (`50000`); SA approves & marks paid | Earning split/settled so `available = ৳100` (`10000`) | `e1.status` stays `'available'`; `availableBalancePoisha()` returns **`60000` (`৳600`)** | `c2-bug-proofs.json` `P0_PARTIAL_PAYOUT_DOUBLE_DIP` | `laravel/app/Services/AuthorEarningService.php:343-358` | Subtract `paid` payouts in `availableBalancePoisha()` AND split/record partial allocation table (`author_payout_items`) or disallow partial below row sum |
| `C2-SUPER-002` | Subscription Pool dashboard uses float gross math, wrong `source` enum, and lacks settlement job | **P0** | Super Admin, Author | B5 Pool | Paid subscription exists | Open `/admin/pool` & run `calculateSubscriptionPoolForAuthor()` | Integer net poisha × `default_author_share_pct`, queries `'subscription_read'`, automated monthly command | Uses float `floor(gross * 0.80)`, queries `'subscription_pool'` (always empty), no settlement command | `SubscriptionPoolPage.php:67,78` + `c2-bug-proofs.json` `P0_SUBSCRIPTION_POOL_HIJACK` | `laravel/app/Filament/Pages/SubscriptionPoolPage.php:67,78`, `laravel/routes/console.php` | Replace float with `intdiv($net * $pct, 100)`, query `'subscription_read'`, add scheduled monthly pool settlement command with SA review |
| `C2-SUPER-003` | Backup failure alerts sent to `your@example.com` and monitor checks `'local'` instead of `'r2'` | P1 | Super Admin | B10 Ops | Inspect `config/backup.php` | Trigger `backup:monitor` or backup failure | Alerts sent to real owner email; monitors active `BACKUP_DISK` (`r2`); excludes `.git`/`storage/logs` | `mail.to = 'your@example.com'`, `monitor_backups.disks = ['local']`, `.git` included | `laravel/config/backup.php:27-40,255,305` | `laravel/config/backup.php:255,305` | Use `env('BACKUP_ALERT_EMAIL')`, `env('BACKUP_DISK','r2')`, exclude `.git`, `storage/logs`, `storage/app/backup-temp` |
| `C2-SUPER-004` | Dynamic `PlatformSetting` overrides ignored in Billing, Payout, Print & Home (`manual_fee_bps` = 0 instead of 250 bps) | P1 | Super Admin, Reader, Author | B5 Pricing | SA sets `manual_fee_bps=250`, `default_author_share_pct=75`, `min_payout_poisha=60000` | Call `BillingService::calculateFeePoisha(15000,'manual')` | Returns `375` poisha | Returns **`0`** poisha; `home.blade.php:9` hardcodes `99`; `PrintWebController:36` reads `config()` | `c2-bug-proofs.json` `P1_DYNAMIC_SETTINGS_BYPASSED` | `BillingService.php:77,137,211,285`, `AuthorEarningService.php:95,206`, `PrintWebController.php:36`, `home.blade.php:9`, `BillingService.php:1690` | Read every fee, share %, min payout, Premium price, and merchant number from `AdminOperationsService::currentSettings()` / `manualAccounts()` |
| `C2-SUPER-005` | Live merchant bKash/Nagad numbers still set to placeholder `01700-000000` | P1 | Super Admin, Reader | Launch Blocker | Logged-in Reader | Visit `https://vynixcore.top/wallet` | Real production merchant numbers configured | `has_placeholder_01700=True` | `live-rbac-matrix.csv` row `Reader,/wallet` | Live `platform_settings` / `.env` config | Set real distinct bKash & Nagad numbers in `/admin/settings` before launch |
| `C2-SUPER-006` | Super Admin 2FA optional (`isRequired: false`) (`SUPER-002`) | P1 | Super Admin | B9 Security | Unenrolled SA logs in | Visit `/admin/settings` | Mandatory TOTP 2FA | Allowed without 2FA | `AdminPanelProvider.php:42-45` | `laravel/app/Providers/Filament/AdminPanelProvider.php:44` | Enroll owner TOTP first, then switch `isRequired: true` for `super-admin` & `admin` |
| `C2-SUPER-007` | 5 Governance settings (`drm_*`, `ai_*`) are dead/unwired in runtime | P2 | Super Admin | B1 Governance | Save toggles on `/admin/protection` or `/admin/ai-features` | Inspect runtime callers for all 5 keys | Settings gate device limit, TTL, watermark, `/llms.txt`, author opt-out | Zero files read those 5 DB keys | Phase A codebase grep proof | `ContentProtectionPage.php`, `AiFeaturesPage.php`, `LegalAndSeoController.php:376` | Wire each setting into its service (`DeviceService`, `ReaderService`, `WatermarkService`, `llmsTxt()`) or remove dead toggles |
| `C2-SUPER-008` | Maintenance mode ignores `$maintenance_message`, lacks `503.blade.php`, and sets no auto bypass cookie | P2 | Super Admin, Guest | B10 Ops | Enable maintenance mode in `/admin/maintenance` | Visit site & admin panel | Custom EN/BN message shown on branded `503`; owner keeps bypass cookie | Unused `$maintenance_message`, raw default 503, owner risks lockout | `MaintenanceModePage.php:42,76-79` | `laravel/app/Filament/Pages/MaintenanceModePage.php:42,76-79` | Add `resources/views/errors/503.blade.php`, persist EN/BN message, set bypass cookie on response, sync Android flag |
| `C2-SUPER-009` | Failed web/API `/login/email` attempts NOT logged in `audit_logs` | P2 | Super Admin | B9 Audit | Wrong password on `/login/email` | Check `AuditLog::where('action','auth.login_failed')` | Every failed login logged | `audit_log_count: 0` (only Filament logins emit `Failed` event) | `c2-bug-proofs.json` `P2_EMAIL_LOGIN_FAIL_NOT_AUDITED` | `laravel/app/Services/AuthService.php:257-263` | Dispatch `event(new Failed('web', $user, ['email' => $email]))` on failure |
| `C2-SUPER-010` | `SubscriptionPoolPage` & `app/config.php` use `UTC` instead of `Asia/Dhaka` for billing/pool boundaries | P3 | Super Admin | B10 Ops | Monthly pool cutoff & daily cron | Check `config/app.php:67` & `routes/console.php` | BD midnight (`Asia/Dhaka`) cutoffs + `withoutOverlapping()` | All crons run in `UTC` without overlap guards | `laravel/config/app.php:67`, `laravel/routes/console.php:12-22` | `laravel/routes/console.php:12-22` | Add `->timezone('Asia/Dhaka')->withoutOverlapping()` on scheduled billing/backup jobs |
