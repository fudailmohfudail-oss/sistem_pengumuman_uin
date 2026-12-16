#!/usr/bin/env bash
set -e

echo "======================================================================"
echo "  UPGRADE OTOMATIS: SISTEM PENGUMUMAN UIN (v7 - LARAVEL 13 + PHP 8.6)"
echo "======================================================================"

echo "[1/4] Memeriksa versi PHP..."
php -v
php -r "if (version_compare(PHP_VERSION, '8.3.0', '<')) { fwrite(STDERR, 'ERROR: Minimal PHP 8.3 (disarankan PHP 8.6) diperlukan untuk Laravel 13.' . PHP_EOL); exit(1); }"

echo "[2/4] Memasang Laravel 13.44+ dan dependensi..."
rm -f composer.lock
composer update -W --no-interaction

echo "[3/4] Membersihkan cache & menjalankan migrasi..."
php artisan optimize:clear
php artisan migrate --force || true

echo "[4/4] Verifikasi versi aktif:"
php -v
php artisan --version
echo "SELESAI! Jalankan 'php artisan serve' untuk pengujian lokal."
