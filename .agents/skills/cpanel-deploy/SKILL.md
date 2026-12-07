---
name: cpanel-deploy
description: >-
  End-to-end production deployment, database migration, static asset sync, and live verification
  runbook for LearnVow on cPanel (https://vynixcore.top). Use whenever deploying committed changes
  to production, syncing public_html assets, seeding production reference tables, or verifying a deploy.
---

# LearnVow cPanel Production Deployment Runbook

Use this procedure whenever deploying verified commits from `origin/main` to `https://vynixcore.top/` on cPanel.

## Server Paths & Important Facts
- **Git repo on cPanel:** `/home/caovbldc/repositories/learnvow-laravel-site`
- **Live Laravel app:** `/home/caovbldc/learnvow_app` (NOT a git repo)
- **Web public root:** `/home/caovbldc/public_html` (separate directory — NOT symlinked to `learnvow_app/public`!)
- **PHP 8.4 CLI binary:** `/usr/local/bin/ea-php84` (IMPORTANT: default `php` on cPanel is 8.3 and will fail composer/Laravel 13 checks!)
- **Unavailable tools on cPanel:** `rsync` and `npm` are NOT installed on the server. Use `tar` for syncing and build Vite assets locally when JS/CSS changes.

---

## Step 1 — Local Pre-Flight (Before Touching cPanel)
1. Confirm tests pass locally:
   ```powershell
   Set-Location "e:\My_Projects\LearnVow\Learnvow november 2026\laravel"
   php artisan test
   ```
2. If any `resources/js/` or `resources/css/` files changed, run `npm run build` locally and note that `laravel/public/build/` must be uploaded to `/home/caovbldc/public_html/build/` via cPanel File Manager.
3. Confirm `git status` is clean and all commits are pushed to `origin/main`.

## Step 2 — Pull & Safely Sync Laravel App on cPanel Terminal
Run in cPanel Terminal (NEVER overwrite `.env*`, `storage/`, `vendor/`, `bootstrap/cache/`, `public/storage`, `public/hot`, or `public/build`):
```bash
cd /home/caovbldc/repositories/learnvow-laravel-site
git fetch origin main && git reset --hard origin/main

(cd /home/caovbldc/repositories/learnvow-laravel-site/laravel && tar cf - \
  --exclude='.env*' \
  --exclude='./storage' \
  --exclude='./vendor' \
  --exclude='./node_modules' \
  --exclude='./bootstrap/cache' \
  --exclude='./public/storage' \
  --exclude='./public/hot' \
  --exclude='./public/build' .) | (cd /home/caovbldc/learnvow_app && tar xf -)
```

## Step 3 — Sync Static Public Files to `public_html`
Whenever `public/robots.txt`, `public/images/*`, or other static public files changed:
```bash
cp /home/caovbldc/learnvow_app/public/robots.txt /home/caovbldc/public_html/robots.txt
mkdir -p /home/caovbldc/public_html/images
cp -r /home/caovbldc/learnvow_app/public/images/. /home/caovbldc/public_html/images/
```
*(If `resources/js/` or `resources/css/` changed, upload the freshly built local `laravel/public/build/` directory into `/home/caovbldc/public_html/build/` via cPanel File Manager.)*

## Step 4 — Migrate, Optional Idempotent Seeds & Cache Refresh
```bash
cd /home/caovbldc/learnvow_app
/usr/local/bin/ea-php84 artisan migrate --force
/usr/local/bin/ea-php84 artisan optimize:clear
/usr/local/bin/ea-php84 artisan config:cache
/usr/local/bin/ea-php84 artisan route:cache
/usr/local/bin/ea-php84 artisan view:cache
```
If seeding reference data (only idempotent seeders):
```bash
/usr/local/bin/ea-php84 artisan db:seed --class=DictionarySeeder --force
```

## Step 5 — Mandatory Post-Deploy Verification
Verify every single item before declaring the deploy complete:
1. **robots.txt & AI Crawler Policy:**
   ```bash
   curl -s https://vynixcore.top/robots.txt | grep -E "OAI-SearchBot|GPTBot|Sitemap"
   ```
   Confirm `OAI-SearchBot` allowed, `GPTBot` disallowed, and `Sitemap: https://vynixcore.top/sitemap.xml`.
2. **API Auth & Gateway HMAC:**
   ```bash
   curl -s -o /dev/null -w "%{http_code}\n" https://vynixcore.top/api/v1/me
   curl -s -o /dev/null -w "%{http_code}\n" https://vynixcore.top/api/v1/gateway/ping
   ```
   Both MUST return `401` (and `Content-Type: application/json`).
3. **Browser Live Check (`1280×800` & `375×812`):**
   - Open `https://vynixcore.top/` and `https://vynixcore.top/bn`.
   - Confirm `HTTP 200`, `0` console errors, `0` broken images, and `document.documentElement.scrollWidth <= window.innerWidth`.
   - Open the newly deployed page/feature and verify the happy path works live.

## Rollback Procedure
If a deploy introduces a 500 error:
1. Check `/home/caovbldc/learnvow_app/storage/logs/laravel.log` (`tail -n 60`).
2. In `/home/caovbldc/repositories/learnvow-laravel-site`, `git reset --hard <previous_good_commit>`, re-run Step 2 `tar` sync and Step 4 cache refresh.
