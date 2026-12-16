# Panduan Upgrade & Keamanan UAS — Sistem Pengumuman UIN Datokarama Palu (v7 — Laravel 13 + PHP 8.6)

Versi **v7** ini disiapkan khusus agar aplikasi **Sistem Pengumuman Resmi UIN Datokarama Palu** berjalan penuh di atas **PHP 8.6** dan **Laravel 13 (13.44+)** beserta seluruh fitur keamanan SSMS, 2FA OTP, CAPTCHA, OWASP Top 10, dan Log Aktivitas.

---

## 1. Pembaruan Keamanan Bawaan Laravel 13 & PHP 8.6 di v7

- **`composer.json` diperbarui ke Laravel 13.44+ & PHP 8.6:** Memakai `"php": "^8.3"`, `"laravel/framework": "^13.44"` (rilis dengan dukungan resmi PHP 8.6), `"laravel/tinker": "^3.0"`, dan `"phpunit/phpunit": "^12.5"`.
- **Laravel 13 `PreventRequestForgery` (CSRF + `Sec-Fetch-Site`):** Pengganti `VerifyCsrfToken` yang otomatis menambahkan pemeriksaan header `Sec-Fetch-Site` untuk mencegah serangan Cross-Site Request Forgery lintas origin.
- **Anti PHP Object Injection pada Cache & Session:**
  - `config/cache.php`: `'serializable_classes' => false` (menonaktifkan deserialisasi objek PHP dari cache).
  - `config/session.php`: `'serialization' => env('SESSION_SERIALIZATION', 'json')` (menggunakan format JSON alih-alih PHP `unserialize()`).
- **Seluruh fitur keamanan v6 tetap utuh:** SSMS (*Single Active Session*, *idle timeout* 15 menit kembali ke Landing Page, sinkronisasi logout multi-tab, blokir *copy-paste* URL & tombol *Back*), 2FA Email OTP khusus Super Admin, SVG CAPTCHA, Anti-SSRF, validasi *Magic Bytes* `%PDF-`, dan Log Aktivitas.

---

## 2. Langkah Cepat Upgrade ke PHP 8.6 + Laravel 13 di Windows

### Tahap A — Pasang PHP 8.6 (Pilih Salah Satu, Paling Praktis: Laravel Herd)
1. **Opsi 1 — Laravel Herd (Paling Instan untuk Windows):**
   - Unduh dan instal **Laravel Herd** dari `https://herd.laravel.com` (gratis).
   - Buka **Herd → PHP → pilih & unduh PHP 8.6**, lalu jadikan versi PHP default.
   - MySQL tetap bisa dijalankan dari **XAMPP Control Panel** (cukup klik **Start** pada MySQL saja, Apache tidak perlu dinyalakan).
2. **Opsi 2 — Laragon (Full):**
   - Unduh **Laragon** terbaru dari `https://laragon.org/download`, lalu aktifkan **PHP 8.6** melalui menu *PHP → Version* serta nyalakan **MySQL**.

### Tahap B — Jalankan Skrip Upgrade Instan
1. Ekstrak **`sistem-pengumuman-aman-v7-laravel13-php86.zip`**.
2. Buka file **`.env`** dan isikan kembali pengaturan Gmail OTP Super Admin milikmu (`MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `OTP_DEMO_MODE=false`) serta atur `APP_DEBUG=false` saat siap diuji dosen.
3. Klik dua kali file **`UPGRADE-KE-LARAVEL13.bat`** di dalam folder `sistem-pengumuman` (pastikan internet aktif). Skrip akan otomatis mengunduh seluruh paket **Laravel 13.44+** sesuai PHP 8.6 dan menampilkan hasil `php -v` serta `php artisan --version`.
4. Jalankan server:
   ```bash
   php artisan migrate
   php artisan serve
   ```
5. Cek di browser: `http://127.0.0.1:8000` dan `http://127.0.0.1:8000/admin/login`.

---

## 3. Catatan Penting Saat Upload ke Hosting
- Pastikan di panel hosting (misalnya **Alwaysdata** → *Environment → PHP*), versi PHP sudah dipilih ke **8.6** (atau minimal **8.3+** yang tersedia di server hosting) sebelum menjalankan `./upgrade-laravel13.sh` atau `composer install --no-dev --optimize-autoloader`.
- Pastikan di `.env` produksi tertulis:
  ```env
  APP_ENV=production
  APP_DEBUG=false
  SESSION_SECURE_COOKIE=true
  OTP_DEMO_MODE=false
  ```
