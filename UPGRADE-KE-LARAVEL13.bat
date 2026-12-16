@echo off
title Upgrade Otomatis Sistem Pengumuman UIN ke Laravel 13 + PHP 8.6
color 0A
echo ============================================================================
echo   UPGRADE OTOMATIS: SISTEM PENGUMUMAN UIN (v7 - LARAVEL 13 + PHP 8.6)
echo ============================================================================
echo.

echo [1/5] Memeriksa versi PHP yang aktif di sistem...
where php >nul 2>&1
if errorlevel 1 (
    echo [ERROR] PHP tidak ditemukan di PATH Windows!
    echo Silakan instal Laravel Herd atau Laragon dengan PHP 8.6 terlebih dahulu.
    pause
    exit /b 1
)

php -v
echo.

php -r "if (version_compare(PHP_VERSION, '8.3.0', '<')) { echo '[ERROR] Versi PHP Anda saat ini ' . PHP_VERSION . ' (masih di bawah PHP 8.3).' . PHP_EOL; echo 'Laravel 13 mewajibkan minimal PHP 8.3 (disarankan PHP 8.6 via Laravel Herd / Laragon).' . PHP_EOL; exit(1); }"
if errorlevel 1 (
    echo.
    echo Langkah cepat: Instal Laravel Herd / Laragon, pilih PHP 8.6, lalu jalankan file ini lagi.
    pause
    exit /b 1
)

echo [2/5] Memeriksa Composer...
where composer >nul 2>&1
if errorlevel 1 (
    echo [ERROR] Composer tidak ditemukan!
    echo Instal Laravel Herd (sudah termasuk Composer) atau unduh di https://getcomposer.org
    pause
    exit /b 1
)
composer --version
echo.

echo [3/5] Mengunduh & memasang Laravel 13.44+ dan seluruh dependensi PHP 8.6...
if exist composer.lock del /f /q composer.lock
composer update -W --no-interaction
if errorlevel 1 (
    echo.
    echo [ERROR] Gagal menjalankan composer update. Pastikan koneksi internet aktif
    echo dan ekstensi PHP (openssl, pdo_mysql, mbstring, fileinfo, zip) aktif.
    pause
    exit /b 1
)

echo.
echo [4/5] Membersihkan cache lama & menyiapkan aplikasi...
php artisan optimize:clear
php artisan storage:link 2>nul

echo.
echo [5/5] Verifikasi versi aktif...
echo ----------------------------------------------------------------------------
php -v
php artisan --version
echo ----------------------------------------------------------------------------
echo.
echo SELESAI! Aplikasi Anda sekarang sudah berjalan di Laravel 13 + PHP terbaru.
echo Jangan lupa cek .env (DB_DATABASE, MAIL_USERNAME, MAIL_PASSWORD, APP_DEBUG=false).
echo Untuk menjalankan server lokal, ketik: php artisan serve
echo.
pause
