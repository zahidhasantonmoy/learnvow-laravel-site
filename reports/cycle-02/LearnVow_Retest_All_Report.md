# LearnVow Cycle-02 Retest-All Report (`Cycle-02R`)

> **Date:** 2026-12-29 | **Retested Fix Branch:** `origin/fix/qa-2026-12-28 @ f4dd605` (`26` commits ahead of `origin/main`)  
> **Live Production State:** `https://vynixcore.top/` is **STILL on `origin/main @ 0bd0324`** (NOT yet deployed)  
> **Local Code Verdict:** **🟡 READY TO DEPLOY** (pending 1 newly disclosed `nette/php-generator` HIGH advisory patch)  
> **Live Public Launch Verdict:** **🔴 NO-GO (Deploy + Manual Config Required)**

---

## 1. Go / No-Go Gate Summary (Local `f4dd605` vs. Live `0bd0324`)

| Gate Criterion | Target for GO | Local `f4dd605` | Live `0bd0324` | Status |
|---|---|---|---| :---: |
| **Pest Full Suite** | `100%` pass | **`337 / 337` passed (`4,516` assertions, `181.73s`)** | N/A (stale code) | **PASS (Local)** |
| **Blade View Cache** | Exit `0` | **`php artisan view:cache` succeeded** | Stale | **PASS (Local)** |
| **Composer Security Audit** | `0` advisories | **1 NEW HIGH** (`nette/php-generator` `GHSA-gf66-crvh-w4mc`, published 2026-12-28T18:24Z; prior 55 advisories incl. `livewire/livewire` Critical RCE are **CLOSED**) | **55+ advisories** (unupdated vendor) | **FAIL (1 new HIGH)** |
| **Code P0 Bugs** | `0` | **`0` open** (all 5 Cycle-02 code P0s fixed & covered by Pest) | **5 open** (pending deploy) | **PASS (Local)** / **FAIL (Live)** |
| **Code P1 Bugs** | `0` | **`0` open** (all Cycle-02 code P1s fixed & covered by Pest) | **25 open** (pending deploy) | **PASS (Local)** / **FAIL (Live)** |
| **Owner Ops / Commercial (`C2-SUPER-005` & `C2-GUEST-001`)** | Resolved live | Local seed has `12` published / `6` sellable / `0` missing files | `184` free / `0` paid, placeholder `01700-000000`, optional 2FA, MySQL pw rotation | **OWNER-PENDING** |
| **Frontend Vite Build (`dompurify`)** | Present & cached | `reader-Cc99_A4y.js` (`82.9 KB`, DOMPurify verified `True`), `app-IIG3SEyW.js` (`53.9 KB`), `app-CTSlur_M.css` (`95.9 KB`) | Serving stale **`reader-BlW_KswR.js`**, no `Cache-Control` on JS | **PENDING DEPLOY** |
| **Scheduler (`Asia/Dhaka`)** | All jobs guarded | **9/9 jobs** configured with `Asia/Dhaka` + `withoutOverlapping()` (incl. `backup:monitor`, `author:settle-subscription-pool`, `learnvow:prune-otp-and-outbox`) | Pending deploy & cron check | **PASS (Local)** |

---

## 2. Live Production Drift Evidence (`2026-12-29`)

Read-only `curl.exe` probes against `https://vynixcore.top/` confirm live is still serving `origin/main @ 0bd0324`:

| Probe | Live Result | Expected After Deploy |
|---|---|---|
| `GET /` headers | `200 OK`, `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Strict-Transport-Security: max-age=31536000; includeSubDomains` | Same + `Cache-Control` on `/build/assets/*` |
| `HEAD https://www.vynixcore.top/` | **`200 OK`** (no redirect) | **`301` → `https://vynixcore.top/`** (`.htaccess`) |
| `GET /api/v1/me` | `401 application/json` | `401 application/json` |
| `GET /api/v1/gateway/ping` | `401 application/json` | `401 application/json` |
| `GET /build/manifest.json` | **`reader-BlW_KswR.js`**, `app-DWBWbZb2.css` | **`reader-Cc99_A4y.js`** (`dompurify`), `app-CTSlur_M.css` |
| `HEAD /build/assets/app-IIG3SEyW.js` | **No `Cache-Control` header** | `Cache-Control: public, max-age=31536000, immutable` |
| `GET /bn/collections` | **`404`** | **`200 OK`** |
| `GET /robots.txt` | Missing `/search`, `/en/my-library`, `/bn/my-library`, `/reports` | Updated `public/robots.txt` |
| `GET /llms.txt` | `200 OK` | `200 OK` (or `404` when `ai_llms_txt_enabled=0`) |
| `GET /api/v1/books?per_page=1` | **`total: 184`** (free catalog) | Sellable paid/audio/POD titles live |

---

## 3. Newly Disclosed Security Advisory (Action Required Before Launch)

- **`composer audit` (`2026-12-29`):** **55 → 1 advisory**!
  - **Package:** `nette/php-generator`
  - **Severity:** **HIGH** (`GHSA-gf66-crvh-w4mc` / `PKSA-x6zg-wxpr-hcw1`)
  - **Title:** *untrusted input can be printed as code (incomplete fix in 4.2.5)*
  - **Affected:** `>=4.0.0,<4.2.7|<3.6.10` (published `2026-12-28T18:24:32+00:00`)
  - **Fix:** Run `composer update nette/php-generator` (upgrading to `>=4.2.7`), re-run `composer audit` (expect `0`), and run `composer install --no-dev --optimize-autoloader` on cPanel during deploy.

---

## 4. Pack-by-Pack Retest Matrix (Local `f4dd605` Verification)

All **8 Cycle-02 Fix Prompt Packs** passed full local automated regression (`337 / 337` tests, `4,516` assertions):

| Fix Pack | Commits on `fix/qa-2026-12-28` | Regression Suite | Local Status | Live Status |
|---|---|---|---|---|
| **Admin** (`C2-ADMIN-001..012`) | `acaf51c`, `63281ab` | `AdminCycleTwoFixesTest` + `AdminQaCycleOneTest` | **VERIFIED-FIXED ✅** | PENDING DEPLOY |
| **Author** (`C2-AUTH-001..010`) | `fcd4565`, `c2021e1` | `AuthorCycleTwoFixesTest` + `AuthorStudioTest` | **VERIFIED-FIXED ✅** | PENDING DEPLOY |
| **Guest / SEO / Perf / i18n** (`C2-GUEST-001..010`) | `bbf95f5`, `9fc4806` | `GuestCycleTwoFixesTest` + `PrintAndLaunchPrepTest` | **VERIFIED-FIXED ✅** (`001` catalog data pending live) | PENDING DEPLOY |
| **Print Partner** (`C2-PP-001..007`) | `dfce088`, `7135899` | `PrintPartnerCycleTwoFixesTest` | **VERIFIED-FIXED ✅** | PENDING DEPLOY |
| **Reader** (`C2-READER-001..013`) | `a1177ac`, `f69842e` | `ReaderCycleTwoFixesTest` + `ReaderAndStreamingTest` + `EngagementAndGrowthTest` | **VERIFIED-FIXED ✅** | PENDING DEPLOY |
| **Security** (`B9-SEC-001..027a`) | `d55c8a0`, `0d4f954`, `511e65e` | `SecurityCycleTwoFixesTest` + `composer audit` | **1 NEW HIGH (`nette/php-generator`) ⚠️** (all 55 prior closed) | PENDING DEPLOY |
| **Support** (`C2-SUP-001..010`) | `3b4a9c1`, `71c0cf5` | `SupportCycleTwoFixesTest` + `SupportQaCycle1Test` + `FlutterApiReadinessTest` + `SmsBroadcastTest` | **VERIFIED-FIXED ✅** | PENDING DEPLOY |
| **Super Admin** (`C2-SUPER-001..010`) | `b500b51`, `f4dd605` | `SuperAdminCycleTwoFixesTest` + `SuperAdminQaCycle1Test` | **VERIFIED-FIXED ✅** (`005` owner ops pending live) | PENDING DEPLOY |

---

## 5. Exact cPanel Deploy & Live Retest Checklist (Next Step)

1. **Patch `nette/php-generator`:** Run `composer update nette/php-generator` → verify `composer audit` returns `0` → commit & push `composer.lock`.
2. **Merge `fix/qa-2026-12-28` → `main` & push `origin/main`.**
3. **cPanel Terminal deploy (`/home/caovbldc/learnvow_app`):**
   - Pull & `tar` sync per `.agents/skills/cpanel-deploy/SKILL.md`.
   - Run `/usr/local/bin/ea-php84 <composer> install --no-dev --optimize-autoloader`.
   - Run `/usr/local/bin/ea-php84 artisan migrate --force` (adds `users.notification_preferences` and `support_messages.is_internal`).
   - Copy `public/.htaccess` & `public/robots.txt` AND upload local `laravel/public/build/` (`reader-Cc99_A4y.js` + `manifest.json`) to `/home/caovbldc/public_html/`.
   - Rebuild caches: `optimize:clear`, `config:cache`, `route:cache`, `view:cache`.
4. **Owner Manual Config (`C2-SUPER-005` & `C2-GUEST-001`):**
   - Replace placeholder `01700-000000` bKash/Nagad numbers in `/admin/settings`.
   - Rotate cPanel MySQL password for `caovbldc_lvuser` and update `.env` + `config:cache`.
   - Enroll TOTP 2FA on sole `super-admin` account before setting `LEARNVOW_REQUIRE_ADMIN_2FA=true`.
   - Set `BACKUP_ALERT_EMAIL`, `BACKUP_DISK=r2`, `LOG_STACK=daily`, `LOG_LEVEL=warning`, Sentry/Flare DSN.
   - Publish real sellable paid/audio/POD/Print-PDF titles and approve `author@learnvow.test` (or `[TEST]` author).
5. **Post-Deploy Live Smoke & Retest:** Re-run `curl.exe` probes (expect `www.` `301`, `reader-Cc99_A4y.js`, `Cache-Control: immutable`, `/bn/collections` `200`, updated `robots.txt`) + isolated browser walkthrough across EN/BN (`360px` & `1440px`) + live Golden Path `11/11` verification.
