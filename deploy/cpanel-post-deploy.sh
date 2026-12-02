#!/bin/bash
# LearnVow — Post-deploy script executed over SSH by GitHub Actions after rsync.
# Runs migrations, links storage, and refreshes Laravel production caches.
set -euo pipefail

APP_DIR="${1:-$HOME/learnvow_app}"
PUBLIC_DIR="${2:-$HOME/public_html}"

find_php84() {
    for bin in \
        /opt/cpanel/ea-php84/root/usr/bin/php \
        /usr/local/bin/ea-php84 \
        /opt/alt/php84/usr/bin/php \
        "$(command -v php84 2>/dev/null || true)" \
        "$(command -v php 2>/dev/null || true)"; do
        if [ -n "$bin" ] && [ -x "$bin" ]; then
            if "$bin" -r 'exit(version_compare(PHP_VERSION, "8.4.1", ">=") ? 0 : 1);' 2>/dev/null; then
                echo "$bin"
                return 0
            fi
        fi
    done
    return 1
}

PHP_BIN="$(find_php84)" || {
    echo "ERROR: PHP >= 8.4.1 CLI not found on cPanel server."
    echo "       Enable PHP 8.4 in cPanel MultiPHP Manager / Select PHP Version."
    exit 1
}
echo "==> Using PHP: ${PHP_BIN} ($("$PHP_BIN" -r 'echo PHP_VERSION;'))"

# Ensure writable storage & cache directories exist.
mkdir -p \
    "${APP_DIR}/storage/app/public" \
    "${APP_DIR}/storage/app/private" \
    "${APP_DIR}/storage/app/r2-local" \
    "${APP_DIR}/storage/framework/cache/data" \
    "${APP_DIR}/storage/framework/sessions" \
    "${APP_DIR}/storage/framework/views" \
    "${APP_DIR}/storage/logs" \
    "${APP_DIR}/bootstrap/cache"
chmod -R 775 "${APP_DIR}/storage" "${APP_DIR}/bootstrap/cache" || true

# Ensure public_html/storage symlink is present.
ln -sfn "${APP_DIR}/storage/app/public" "${PUBLIC_DIR}/storage"

cd "$APP_DIR"

if [ -f "${APP_DIR}/.env" ] && grep -Eq '^APP_KEY=base64:.+' "${APP_DIR}/.env"; then
    "$PHP_BIN" artisan package:discover --ansi
    "$PHP_BIN" artisan migrate --force
    "$PHP_BIN" artisan optimize:clear || true
    "$PHP_BIN" artisan config:cache || echo "!! config:cache skipped"
    "$PHP_BIN" artisan route:cache || echo "!! route:cache skipped"
    "$PHP_BIN" artisan view:cache || echo "!! view:cache skipped"
    echo "==> Migrations and production caches updated."
else
    echo "==> First-time setup: ${APP_DIR}/.env (with valid APP_KEY) is not created yet."
    echo "    Files are uploaded! Follow Step 4 & Step 6 in CPANEL-DEPLOY-GUIDE.md."
fi
