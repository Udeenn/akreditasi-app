#!/bin/bash
# ===========================================
# Entrypoint script untuk local development
# ===========================================
set -e

echo "=========================================="
echo "  Akreditasi App - Local Development"
echo "=========================================="

# 1. Pastikan direktori runtime & permission di volume tersedia sebelum composer/artisan
echo "[1/4] Preparing storage directories..."
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage/framework storage/logs bootstrap/cache 2>/dev/null || true
chmod -R 775 storage/framework storage/logs bootstrap/cache 2>/dev/null || true

# 2. Install/sync Composer ke volume Docker hanya jika belum ada atau composer.lock berubah
echo "[2/4] Checking Composer dependencies..."
if [ ! -f "vendor/autoload.php" ] || [ "${FORCE_COMPOSER_INSTALL:-0}" = "1" ] || { [ -f "composer.lock" ] && ! cmp -s composer.lock vendor/.composer.lock; }; then
    composer install --no-interaction --optimize-autoloader
    [ -f "composer.lock" ] && cp composer.lock vendor/.composer.lock || true
else
    echo "Vendor volume up to date, skipping composer install."
fi

# 3. Clear route/view cache saja (jangan cache:clear agar Redis dashboard tetap hangat)
echo "[3/4] Clearing dev route/view/config caches..."
php artisan config:clear 2>/dev/null || true
php artisan route:clear 2>/dev/null || true
php artisan view:clear 2>/dev/null || true

# 4. Create storage link jika belum ada
if [ ! -L "public/storage" ]; then
    echo "[4/4] Creating storage link..."
    php artisan storage:link 2>/dev/null || true
else
    echo "[4/4] Storage link already exists, skipping..."
fi

# Warm dashboard cache di background agar kunjungan pertama langsung cepat
(sleep 3 && php artisan dashboard:warm >/dev/null 2>&1) &

echo "=========================================="
echo "  Setup selesai! Menjalankan PHP-FPM..."
echo "=========================================="

exec php-fpm
