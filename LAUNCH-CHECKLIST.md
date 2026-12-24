# LearnVow — Production Launch & Operations Checklist

> **Platform:** LearnVow (শেখার অঙ্গীকার) — Laravel 13 + PHP 8.4 + MySQL 8 + Redis + Horizon + Cloudflare R2  
> **Launch Payment Mode:** Manual bKash/Nagad Send Money (TrxID verification in Filament) + COD for local BD print-on-demand.

---

## 1. Environment Variables (`.env`)

Confirm all secrets are set ONLY in server `.env` (never committed to Git):

```dotenv
APP_NAME="LearnVow"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://learnvow.com
APP_LOCALE=en
APP_FALLBACK_LOCALE=en

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=learnvow_prod
DB_USERNAME=learnvow_user
DB_PASSWORD=<STRONG_RANDOM_PASSWORD>

SESSION_DRIVER=redis
SESSION_SECURE_COOKIE=true
CACHE_STORE=redis
QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=<REDIS_AUTH_SECRET>
SCOUT_DRIVER=database

SANCTUM_STATEFUL_DOMAINS=learnvow.com,www.learnvow.com

# Super Admin Bootstrap (EXACTLY ONE Super Admin account)
SUPER_ADMIN_NAME="LearnVow Owner"
SUPER_ADMIN_EMAIL=owner@learnvow.com
SUPER_ADMIN_PHONE=+88017XXXXXXXX
SUPER_ADMIN_PASSWORD=<STRONG_UNIQUE_PASSWORD>

# Cloudflare R2 Private Bucket (EPUBs, Audio, Watermarked PDFs, Backups)
R2_ACCESS_KEY_ID=<R2_KEY_ID>
R2_SECRET_ACCESS_KEY=<R2_SECRET_KEY>
R2_BUCKET=learnvow-private-prod
R2_ENDPOINT=https://<ACCOUNT_ID>.r2.cloudflarestorage.com
R2_DEFAULT_REGION=auto
R2_USE_PATH_STYLE_ENDPOINT=false

# Launch Payments (Manual Only — No Gateway at Launch)
LEARNVOW_PAYMENT_DRIVER=manual
LEARNVOW_MANUAL_FEE_BPS=0
LEARNVOW_BKASH_NUMBER="017XX-XXXXXX"
LEARNVOW_NAGAD_NUMBER="018XX-XXXXXX"

# Mail (Queued Notifications: Order status, Subscription reminders, Payouts, Print updates, New books)
MAIL_MAILER=smtp
MAIL_HOST=<SMTP_HOST>
MAIL_PORT=587
MAIL_USERNAME=<SMTP_USER>
MAIL_PASSWORD=<SMTP_PASS>
MAIL_FROM_ADDRESS=hello@learnvow.com
MAIL_FROM_NAME="LearnVow"

# Feature Flags (toggle any module independently)
FEATURE_GIFTS=true
FEATURE_WISHLIST_COLLECTIONS=true
FEATURE_REVIEWS=true
FEATURE_READING_INSIGHTS=true
FEATURE_REFERRALS=true
FEATURE_NOTIFICATIONS=true
FEATURE_QUOTE_CARDS=true
FEATURE_TTS_AUDIOBOOK=true
FEATURE_READING_CIRCLES=true
FEATURE_COUPONS_V2=true
```

---

## 2. Cloudflare R2 Bucket & Security Configuration

- [ ] Bucket `learnvow-private-prod` has **Public Access = DISABLED**.
- [ ] Add CORS rule allowing `PUT` from `https://learnvow.com` (for Author Studio direct presigned uploads so large EPUB/audio files never pass through PHP).
- [ ] Verify private `r2` disk read/write from server:
  ```bash
  php artisan tinker --execute="Storage::disk('r2')->put('healthcheck.txt', 'ok'); dump(Storage::disk('r2')->get('healthcheck.txt')); Storage::disk('r2')->delete('healthcheck.txt');"
  ```
- [ ] Confirm NO paid EPUB, audiobook, or watermarked PDF is stored under `public/`.

---

## 3. Initial Deploy & 100-Book Catalogue Seed

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --class=RolesAndSuperAdminSeeder --force
php artisan db:seed --class=DictionarySeeder --force

# Dry-run & import the 100-book launch catalogue (public-domain classics + commissioned owner collection)
php artisan catalog:import-launch /path/to/launch-100-books.csv --disk=r2 --verify-files --dry-run
php artisan catalog:import-launch /path/to/launch-100-books.csv --disk=r2 --verify-files

# Confirm the catalogue is actually sellable (a non-zero exit means nothing is for sale)
php artisan learnvow:catalog-health

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan storage:link
```

---

## 4. Horizon Queue Worker (Supervisor)

Install `/etc/supervisor/conf.d/learnvow-horizon.conf`:

```ini
[program:learnvow-horizon]
process_name=%(program_name)s
command=php /var/www/learnvow/laravel/artisan horizon
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/www/learnvow/laravel/storage/logs/horizon.log
stopwaitsecs=3600
```

- [ ] Run `sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl status learnvow-horizon`.
- [ ] Verify queued jobs execute cleanly (OTP, email notifications, Social-DRM EPUB watermarking, watermarked print-ready PDF generation, quote card generation).
- [ ] Restrict `/horizon` dashboard strictly to `super-admin`.

---

## 5. Cron Scheduler

Add to `www-data` crontab (`crontab -u www-data -e`):

```cron
* * * * * cd /var/www/learnvow/laravel && php artisan schedule:run >> /dev/null 2>&1
```

Scheduled tasks defined in `laravel/routes/console.php`:
- `01:00` daily — `backup:clean`
- `01:30` daily — `backup:run --only-db` (to Cloudflare R2)
- `02:00` daily — `billing:process-subscriptions` (wallet auto-renew with consent → 3d/1d reminders → 3-day grace → downgrade to Free)
- `03:00` daily — `billing:reconcile-manual-payments` (daily audit log reconciliation)
- `03:30` daily — `learnvow:catalog-health` (exits non-zero when the published catalogue has **no sellable book** — the 2026-12-22 audit found production carrying 184 published books of which every one was free, so nothing was for sale and no commerce path could run)
- `04:00` Sundays — `backup:run` (full DB + files weekly archive to R2)

---

## 6. Backup Schedule & Monthly Restore Drill

- [ ] Verify `config/backup.php` targets the private `r2` disk.
- [ ] Run initial manual backup: `php artisan backup:run --only-db`.
- [ ] **Monthly Restore Drill (1st of every month):**
  1. Download the latest encrypted DB dump from Cloudflare R2 to a staging VM.
  2. Restore into a throwaway MySQL database (`mysql learnvow_restore_test < dump.sql`).
  3. Run row-count sanity checks on `users`, `books`, `orders`, `payments`, `wallet_transactions`, `user_books`, `audit_logs`.
  4. Record drill date & outcome in the owner ops log.

---

## 7. Mandatory Post-Deploy SEO / GEO & Security Verification

Run these checks after **EVERY** deploy (accidentally blocking AI answer bots is the #1 SEO/GEO failure):

1. **`robots.txt` check:**
   ```bash
   curl -s https://learnvow.com/robots.txt
   ```
   - [ ] `OAI-SearchBot`, `PerplexityBot`, `ClaudeBot`, `Google-Extended`: **ALLOWED** on `/`
   - [ ] `GPTBot`, `CCBot`, `Bytespider`: **DISALLOWED** (`Disallow: /`)
   - [ ] Private routes disallowed: `/reader/`, `/audiobook/`, `/checkout/`, `/wallet/`, `/account/`, `/admin/`, `/print-partner/`, `/api/`, `/author/`, `/orders/`, `/my-library`, `/library`, `/support*`, `/print-orders`, `/print-pdfs/`, `/offline-library`, `/gifts/`, `/notifications`, `/wishlist`, `/collections`, `/reading-stats`, `/vocabulary`, `/referrals`, `/subscription`, `/become-author`, `/reports/create`
2. **Sitemap & `llms.txt` check:**
   - [ ] `curl -I https://learnvow.com/sitemap.xml` returns `200 OK` (`application/xml`) with `en`/`bn`/`x-default` `hreflang` and NO unpublished/draft books.
   - [ ] `curl -s https://learnvow.com/llms.txt` returns `200 OK` (`text/plain`).
   - [ ] Submit `https://learnvow.com/sitemap.xml` in Google Search Console & Bing Webmaster Tools.
3. **`noindex` & Header check:**
   - [ ] Confirm `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, and HTTPS HSTS on Nginx.
   - [ ] Confirm `noindex` meta/header on `/reader/*`, `/audiobook/*`, `/checkout/*`, `/wallet`, `/account/*`, `/books?filter=free`, `/search?q=test`.
   - [ ] Run `php artisan route:list -v` and confirm zero sensitive `/admin/*`, `/print-partner/*`, `/author/*`, or `/api/v1/*` routes lack auth middleware.
   - [ ] Run `php artisan learnvow:catalog-health` and confirm `sellable` is greater than zero.
4. **Core Web Vitals & Payload check:**
   - [ ] Primary catalog pages (Home, Browse, Book Detail) total transfer < **1 MB**.
   - [ ] Run PageSpeed Insights / Lighthouse mobile test: targets **LCP <= 2.5s**, **INP <= 200ms**, **CLS <= 0.1**.

### Known pre-launch items (from the Guest role audit, 2026-12-23)

- [ ] **No rate limiter on guest-reachable API endpoints.** `throttleApi()` is never called in
      `bootstrap/app.php`, and `GET /api/v1/books`, `/books/{slug}`, `/search`, `/categories`,
      `/authors/{slug}`, `/dictionary`, `/books/{slug}/chapters` and `/books/{slug}/search` carry no
      `throttle:` middleware. `/books/{slug}/search` is the worst case: it runs `strip_tags()` over
      every sample chapter on each anonymous call. Deferred by the owner on 2026-12-23 — fix before
      public launch. See `qa-reports/guest-ui-ux-audit.md` §13.
- [ ] **Anonymous catalog pages are browser-cached, not CDN-cached.** `PublicCacheHeaders` now emits
      `private, max-age=60` whenever a response carries a session cookie, because a shared cache
      would otherwise replay one visitor's session cookie and CSRF token to the next. Restoring true
      CDN caching needs anonymous catalog pages served without a session, which the CSRF-protected
      locale/numeral toggle forms in `layouts/app.blade.php` currently prevent. See
      `qa-reports/guest-ui-ux-audit.md` §3.

---

## 8. Launch vs Phase 2 Payment Path (SSLCommerz Migration)

- **At Launch (Manual Only):** `LEARNVOW_PAYMENT_DRIVER=manual`. Readers pay via bKash/Nagad Send Money, submit TrxID (`payments.trx_id` unique), and Admin verifies in Filament (`/admin/payments`). Local `bd_pod` print orders also accept COD.
- **Phase 2 (SSLCommerz Gateway):** Once Private Limited company trade license, TIN, and bank account are onboarded:
  1. Implement live checkout init & IPN validation inside `App\Services\Billing\Drivers\SslCommerzPaymentDriver` (already wired into `BillingService` under `PaymentDriverInterface` and webhook route `POST /api/v1/webhooks/payments/sslcommerz`).
  2. Set `SSLCOMMERZ_STORE_ID`, `SSLCOMMERZ_STORE_PASSWORD`, `SSLCOMMERZ_WEBHOOK_SECRET`, and `LEARNVOW_PAYMENT_DRIVER=sslcommerz` in `.env`.
  3. Zero changes required in web controllers, Flutter mobile client, `orders`, `order_items`, `user_books`, or `author_earnings`.
