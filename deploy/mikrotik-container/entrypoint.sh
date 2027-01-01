#!/bin/sh
set -e

APP_DIR="/var/www/dwifi"
DATA_DIR="/data"
SHM_DIR="/dev/shm/dwifi"
DB_FILE="${DATA_DIR}/database/dwifi.sqlite"

# 1. Create persistent folders on USB (/data) and high-speed RAM disk (/dev/shm) for ephemeral files
mkdir -p \
    "${DATA_DIR}/database" \
    "${DATA_DIR}/storage/app/public/branding" \
    "${DATA_DIR}/storage/app/public/transfer_proofs" \
    "${DATA_DIR}/storage/app/backups" \
    "${SHM_DIR}/framework/sessions" \
    "${SHM_DIR}/framework/cache/data" \
    "${SHM_DIR}/framework/views" \
    "${SHM_DIR}/logs"

# Preserve bundled logo onto USB on first boot
if [ -f "${APP_DIR}/public/images/dwifi-logo.png" ] && [ ! -f "${DATA_DIR}/storage/app/public/branding/dwifi-logo.png" ]; then
    cp "${APP_DIR}/public/images/dwifi-logo.png" "${DATA_DIR}/storage/app/public/branding/dwifi-logo.png"
fi

# Link persistent storage to USB /data and hot ephemeral storage (sessions, cache, views, logs) to RAM /dev/shm
rm -rf "${APP_DIR}/storage/app/public" "${APP_DIR}/storage/app/backups" "${APP_DIR}/public/storage" \
       "${APP_DIR}/storage/framework" "${APP_DIR}/storage/logs"
ln -s "${DATA_DIR}/storage/app/public" "${APP_DIR}/storage/app/public"
ln -s "${DATA_DIR}/storage/app/backups" "${APP_DIR}/storage/app/backups"
ln -s "${DATA_DIR}/storage/app/public" "${APP_DIR}/public/storage"
ln -s "${SHM_DIR}/framework" "${APP_DIR}/storage/framework"
ln -s "${SHM_DIR}/logs" "${APP_DIR}/storage/logs"

# 2. Initialize persistent .env on USB if first boot
if [ ! -f "${DATA_DIR}/.env" ]; then
    cat > "${DATA_DIR}/.env" <<EOF
APP_NAME="D.WIFI"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=${APP_URL:-http://172.17.0.2}
APP_DISPLAY_TIMEZONE=Africa/Lagos
APP_LOCALE=en
APP_FALLBACK_LOCALE=en
BCRYPT_ROUNDS=10

LOG_CHANNEL=single
LOG_LEVEL=warning

DB_CONNECTION=sqlite
DB_DATABASE=${DB_FILE}

DWIFI_CURRENCY=NGN
DWIFI_NODE_MODE=local
DWIFI_ROUTER_DRIVER=${DWIFI_ROUTER_DRIVER:-routeros}
DWIFI_PORTAL_URL=${DWIFI_PORTAL_URL:-http://172.17.0.2}
DWIFI_SUPPORT_PHONE="${DWIFI_SUPPORT_PHONE:-08179371592}"
DWIFI_WHATSAPP_PHONE="${DWIFI_WHATSAPP_PHONE:-08179371592}"
DWIFI_NETWORK_NAME="D.WIFI"

PAYSTACK_SECRET_KEY=${PAYSTACK_SECRET_KEY:-}
PAYSTACK_PUBLIC_KEY=${PAYSTACK_PUBLIC_KEY:-}
PAYSTACK_WEBHOOK_SECRET=${PAYSTACK_WEBHOOK_SECRET:-}
PAYSTACK_BASE_URL=https://api.paystack.co

SESSION_DRIVER=file
SESSION_LIFETIME=120
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database
CACHE_STORE=file
EOF
fi

ln -sf "${DATA_DIR}/.env" "${APP_DIR}/.env"

# 3. Create SQLite DB & enable WAL mode for high concurrency
if [ ! -f "${DB_FILE}" ]; then
    touch "${DB_FILE}"
fi
sqlite3 "${DB_FILE}" "PRAGMA journal_mode=WAL; PRAGMA synchronous=NORMAL; PRAGMA busy_timeout=5000;" >/dev/null

chown www-data:www-data "${DATA_DIR}" "${DATA_DIR}/database" "${DB_FILE}" 2>/dev/null || true
chown -R www-data:www-data "${SHM_DIR}" "${APP_DIR}/bootstrap/cache" 2>/dev/null || true

cd "${APP_DIR}"

# 4. Generate APP_KEY once if empty
if ! grep -q "^APP_KEY=base64:" "${DATA_DIR}/.env"; then
    php artisan key:generate --force
fi

# 5. Run migrations & first-boot seed
php artisan migrate --force

USER_COUNT=$(sqlite3 "${DB_FILE}" "SELECT COUNT(*) FROM users;" 2>/dev/null || echo "0")
if [ "${USER_COUNT}" = "0" ]; then
    php artisan db:seed --force
    # Point default router to internal RouterOS container gateway (172.17.0.1)
    php artisan tinker --execute="
        \$r = App\Models\Router::first();
        if (\$r) {
            \$r->update(['management_host' => env('MIKROTIK_HOST', '172.17.0.1'), 'api_port' => (int) env('MIKROTIK_PORT', 8728), 'use_tls' => false]);
            if (env('MIKROTIK_USER') && env('MIKROTIK_PASS')) {
                App\Models\RouterCredential::updateOrCreate(['router_id' => \$r->id], ['username' => env('MIKROTIK_USER'), 'encrypted_secret' => env('MIKROTIK_PASS'), 'rotated_at' => now('UTC')]);
            }
        }
        App\Support\Settings::set('brand_logo', 'branding/dwifi-logo.png');
    "
fi

# 6. Cache config, routes & views into RAM for instant response times
php artisan optimize
chown -R www-data:www-data "${DATA_DIR}/database" "${DATA_DIR}/storage" "${SHM_DIR}" "${APP_DIR}/bootstrap/cache" 2>/dev/null || true

# 7. Launch Nginx, PHP-FPM, Queue Worker & Scheduler
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/dwifi.conf
