#!/bin/bash
# Setup awal Laravel di Hostinger shared hosting (dijalankan sekali via cron).
# Rahasia (DB_*) dikirim lewat environment variable, tidak pernah disimpan di repo.
# Aman dijalankan ulang: langkah yang sudah selesai dilewati.

set -e
cd "$(dirname "$0")/.."
APP_DIR="$(pwd)"

# Cegah dua eksekusi bersamaan (cron tiap menit) dan eksekusi ulang setelah sukses
[ -f storage/.hostinger-setup-done ] && { echo "Setup sudah selesai sebelumnya."; exit 0; }
mkdir storage/.hostinger-setup-lock 2>/dev/null || { echo "Setup sedang berjalan."; exit 0; }
trap 'rmdir "$APP_DIR/storage/.hostinger-setup-lock" 2>/dev/null' EXIT

PHP=/opt/alt/php83/usr/bin/php
[ -x "$PHP" ] || PHP=/opt/alt/php82/usr/bin/php
[ -x "$PHP" ] || PHP=$(command -v php)
echo "== PHP: $($PHP -r 'echo PHP_VERSION;')"

COMPOSER=""
for c in /usr/local/bin/composer /usr/bin/composer "$(command -v composer 2>/dev/null)"; do
    [ -n "$c" ] && [ -f "$c" ] && { COMPOSER="$c"; break; }
done
if [ -z "$COMPOSER" ]; then
    echo "== composer tidak ditemukan, mengunduh composer.phar"
    $PHP -r "copy('https://getcomposer.org/download/latest-stable/composer.phar', '$HOME/composer.phar');"
    COMPOSER="$HOME/composer.phar"
fi
export COMPOSER_HOME="$HOME/.composer"

echo "== composer install"
$PHP "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction --no-progress 2>&1

if [ ! -f .env ]; then
    echo "== membuat .env"
    if [ -z "$DB_DATABASE" ] || [ -z "$DB_USERNAME" ] || [ -z "$DB_PASSWORD" ]; then
        echo "DB_DATABASE / DB_USERNAME / DB_PASSWORD belum diberikan"; exit 1
    fi
    cp .env.example .env
    set_env() { sed -i "s|^$1=.*|$1=$2|" .env; }
    set_env APP_ENV production
    set_env APP_DEBUG false
    set_env APP_URL "${APP_URL:-http://localhost}"
    set_env DB_HOST 127.0.0.1
    set_env DB_DATABASE "$DB_DATABASE"
    set_env DB_USERNAME "$DB_USERNAME"
    set_env DB_PASSWORD "$DB_PASSWORD"
    chmod 600 .env
fi

grep -q '^APP_KEY=base64' .env || $PHP artisan key:generate --force
$PHP artisan migrate --force

if [ "$RUN_SEEDERS" = "1" ]; then
    for s in VillageProfileSeeder ContactSettingSeeder NewsCategorySeeder VillageNewsSeeder VillageBudgetSeeder VillageStatisticSeeder; do
        $PHP artisan db:seed --class="$s" --force
    done
fi

# artisan storage:link butuh exec()/symlink() PHP yang dimatikan di Hostinger
[ -e public/storage ] || ln -s ../storage/app/public public/storage
$PHP artisan config:cache
# Sengaja tanpa route:cache: auto-deploy Git tidak bisa me-refresh cache,
# sehingga rute baru akan 404 / membuat halaman error sampai cache dibuat ulang.
$PHP artisan route:clear
$PHP artisan view:cache

touch storage/.hostinger-setup-done
echo "== SETUP SELESAI"
