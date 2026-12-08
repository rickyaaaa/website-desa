#!/bin/bash
# Perbaikan koneksi DB + jalankan ulang setup. Tidak mencetak rahasia apa pun.
cd "$(dirname "$0")/.."
[ -f storage/.hostinger-fix-done ] && { echo "Fix sudah selesai."; exit 0; }
# Cron Hostinger tidak menerima redirect di perintahnya, jadi log ditulis dari sini
exec >> storage/logs/fix.log 2>&1

PHP=/opt/alt/php83/usr/bin/php
[ -x "$PHP" ] || PHP=$(command -v php)
echo "== $(date) PHP $($PHP -r 'echo PHP_VERSION;')"
[ -f .env ] || { echo ".env tidak ada"; exit 1; }
echo "== DB_HOST sekarang: $(grep ^DB_HOST= .env)"

# Opsional: samakan password .env dengan password user MySQL (dikirim via env, tidak dicetak)
if [ -n "$NEW_DB_PASSWORD" ]; then
    sed -i "s|^DB_PASSWORD=.*|DB_PASSWORD=$NEW_DB_PASSWORD|" .env
    echo "== DB_PASSWORD di .env diperbarui"
fi

WORKING=$($PHP -r '
    $env = [];
    foreach (file(".env", FILE_IGNORE_NEW_LINES) as $l) {
        if (preg_match("/^(DB_[A-Z]+)=(.*)$/", $l, $m)) $env[$m[1]] = trim($m[2], "\"'"'"'");
    }
    foreach (["localhost", "127.0.0.1"] as $h) {
        try {
            new PDO("mysql:host=$h;dbname={$env["DB_DATABASE"]}", $env["DB_USERNAME"], $env["DB_PASSWORD"]);
            echo $h; exit;
        } catch (Throwable $e) {
            fwrite(STDERR, "host $h gagal: ".$e->getMessage().PHP_EOL);
        }
    }
')
if [ -z "$WORKING" ]; then
    echo "== Semua host gagal: kemungkinan password DB salah."
    exit 1
fi
echo "== Host yang berhasil: $WORKING"
sed -i "s|^DB_HOST=.*|DB_HOST=$WORKING|" .env

$PHP artisan config:clear
rm -f storage/.hostinger-setup-done
RUN_SEEDERS=1 bash scripts/hostinger-setup.sh || { echo "== setup gagal"; exit 1; }
touch storage/.hostinger-fix-done
echo "== jumlah user: $($PHP artisan tinker --execute='echo App\Models\User::count();')"
