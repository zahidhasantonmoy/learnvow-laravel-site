#!/bin/bash
# LearnVow — cPanel Git Version Control deployment script (called by .cpanel.yml).
# Safe to run repeatedly via cPanel -> Git Version Control -> Pull or Deploy.
# Keeps .env, storage/, and AutoSSL (.well-known/) intact across every deploy.
set -euo pipefail

REPO_DIR="$(pwd)"
APP_DIR="${1:-$HOME/learnvow_app}"
PUBLIC_DIR="${2:-$HOME/public_html}"

echo "==> LearnVow cPanel Deploy"
echo "    Repo:   ${REPO_DIR}"
echo "    App:    ${APP_DIR}"
echo "    Public: ${PUBLIC_DIR}"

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

find_composer() {
    for bin in \
        /opt/cpanel/composer/bin/composer \
        /usr/local/bin/composer \
        "$HOME/bin/composer" \
        "$HOME/composer.phar" \
        "$(command -v composer 2>/dev/null || true)"; do
        if [ -n "$bin" ] && [ -f "$bin" ]; then
            echo "$bin"
            return 0
        fi
    done
    return 1
}

find_npm() {
    for bin in \
        "$(command -v npm 2>/dev/null || true)" \
        /opt/cpanel/ea-nodejs20/bin/npm \
        /opt/alt/alt-nodejs20/root/usr/bin/npm \
        /opt/alt/alt-nodejs22/root/usr/bin/npm \
        /usr/local/bin/npm; do
        if [ -n "$bin" ] && [ -x "$bin" ]; then
            echo "$bin"
            return 0
        fi
    done
    return 1
}

PHP_BIN="$(find_php84)" || {
    echo "ERROR: PHP >= 8.4.1 CLI not found on this server."
    echo "       Enable PHP 8.4 in cPanel MultiPHP Manager / Select PHP Version."
    exit 1
}
echo "==> Using PHP: ${PHP_BIN} ($("$PHP_BIN" -r 'echo PHP_VERSION;'))"

# 1. Prepare target directories.
mkdir -p "$APP_DIR" "$PUBLIC_DIR"

# 2. Sync Laravel app code into $APP_DIR using tar (works even when rsync is absent in CageFS).
#    Never touches .env, storage/, vendor/, or built assets.
tar -C "${REPO_DIR}/laravel" -cf - \
    --exclude='./.env' \
    --exclude='./.env.*' \
    --exclude='./storage' \
    --exclude='./vendor' \
    --exclude='./node_modules' \
    --exclude='./public/build' \
    --exclude='./public/css/filament' \
    --exclude='./public/js/filament' \
    --exclude='./public/fonts/filament' \
    --exclude='./public/storage' \
    --exclude='./tests' \
    --exclude='./.git' \
    . | tar -xf - -C "${APP_DIR}"

# 3. Ensure writable Laravel runtime directories exist.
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

cd "$APP_DIR"

# 4. Install PHP production dependencies via Composer (using PHP 8.4).
if COMPOSER_BIN="$(find_composer)"; then
    echo "==> Running composer install (--no-dev)..."
    COMPOSER_MEMORY_LIMIT=-1 "$PHP_BIN" "$COMPOSER_BIN" install \
        --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-scripts
else
    echo "WARNING: Composer not found in standard paths. Skipping composer install."
fi

# 5. Build Vite frontend assets if Node/npm is available on cPanel.
if NPM_BIN="$(find_npm)"; then
    NODE_DIR="$(dirname "$NPM_BIN")"
    export PATH="${NODE_DIR}:${PATH}"
    echo "==> Building frontend assets with ${NPM_BIN}..."
    "$NPM_BIN" ci --ignore-scripts --no-audit --no-fund
    "$NPM_BIN" run build
else
    echo "NOTE: npm not found on cPanel. Use GitHub Actions auto-deploy (recommended)"
    echo "      or upload laravel/public/build/ if frontend CSS/JS changed."
fi

# 6. Publish Filament / Laravel package assets when vendor & .env exist.
if [ -f "${APP_DIR}/vendor/autoload.php" ] && [ -f "${APP_DIR}/.env" ]; then
    echo "==> Discovering packages & publishing Filament assets..."
    "$PHP_BIN" artisan package:discover --ansi
    "$PHP_BIN" artisan filament:assets --ansi || true
    "$PHP_BIN" artisan vendor:publish --tag=laravel-assets --ansi --force || true
fi

# 7. Sync public/ to public_html/ using tar (protects AutoSSL .well-known, cgi-bin, index.php, and storage symlink).
echo "==> Syncing public assets to ${PUBLIC_DIR}..."
rm -rf "${PUBLIC_DIR}/build"
tar -C "${APP_DIR}/public" -cf - \
    --exclude='./.well-known' \
    --exclude='./cgi-bin' \
    --exclude='./index.php' \
    --exclude='./storage' \
    --exclude='./error_log' \
    . | tar -xf - -C "${PUBLIC_DIR}"

# Install cPanel bridge index.php (points to ../learnvow_app).
cp "${REPO_DIR}/deploy/cpanel-index.php" "${PUBLIC_DIR}/index.php"

# Ensure public_html/storage symlink points to learnvow_app/storage/app/public.
ln -sfn "${APP_DIR}/storage/app/public" "${PUBLIC_DIR}/storage"

# 8. Run migrations and production caches if .env + APP_KEY are configured.
if [ -f "${APP_DIR}/.env" ] && grep -Eq '^APP_KEY=base64:.+' "${APP_DIR}/.env"; then
    echo "==> Running database migrations..."
    "$PHP_BIN" artisan migrate --force
    echo "==> Refreshing production caches..."
    "$PHP_BIN" artisan optimize:clear || true
    "$PHP_BIN" artisan config:cache || echo "!! config:cache skipped"
    "$PHP_BIN" artisan route:cache || echo "!! route:cache skipped"
    "$PHP_BIN" artisan view:cache || echo "!! view:cache skipped"
else
    echo "==> First-time setup notice: ${APP_DIR}/.env (with valid APP_KEY) is not configured yet."
    echo "    Create ${APP_DIR}/.env following CPANEL-DEPLOY-GUIDE.md, then run migrate & seed."
fi

echo "==> LearnVow cPanel deploy complete."
