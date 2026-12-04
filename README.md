# PASEBAN APP - Deployment Guide

PASEBAN (Pemantauan dan Pendampingan Statistik Sektoral Bantul) adalah aplikasi BPS Kabupaten Bantul yang dibangun dengan Laravel 13 dan Filament 4. Berikut langkah instalasi dan checklist penting saat *deployment* ke *server production*.

## Kebutuhan Server

- PHP 8.3 atau lebih baru (ekstensi umum Laravel: `mbstring`, `openssl`, `pdo_mysql`, `zip`, `gd`, `intl`, `fileinfo`)
- Composer 2
- Node.js 20+ dan npm (untuk membangun aset tampilan)
- MySQL 8

## Langkah Instalasi

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
cp .env.example .env
php artisan key:generate
```

Lalu isi `.env` (lihat checklist di bawah), kemudian:

```bash
php artisan migrate --seed
php artisan storage:link
```

## Checklist Deployment (Production)

Pastikan konfigurasi di file `.env` di server telah disesuaikan:

1. **Environment & Debugging:**
   ```env
   APP_ENV=production
   APP_DEBUG=false
   ```
   > **PENTING:** Jangan pernah mengatur `APP_DEBUG=true` di server *live* untuk mencegah kebocoran kredensial dan struktur database.

2. **Keamanan URL & HTTPS:**
   Aplikasi **WAJIB** dijalankan menggunakan HTTPS (sertifikat SSL aktif).
   ```env
   APP_URL=https://domain-anda.go.id
   SESSION_SECURE_COOKIE=true
   ```

3. **Database:**
   Isi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` sesuai server.

4. **Data Awal (Seeder):**
   Seeder membuat akun Admin BPS, Diskominfo, Bappeda, dan satu akun untuk setiap Dinas/OPD. Sebelum menjalankan `php artisan migrate --seed`, isi:
   ```env
   SEED_DEFAULT_PASSWORD=isi-password-awal-yang-kuat
   SEED_EMAIL_DOMAIN=bpsbantul.com
   ```
   Seeder akan berhenti dengan pesan error bila `SEED_DEFAULT_PASSWORD` kosong. Email akun berformat `admin@<SEED_EMAIL_DOMAIN>` untuk Admin BPS dan `<slug-dinas>@<SEED_EMAIL_DOMAIN>` untuk akun lainnya.
   > **PENTING:** Semua akun memakai password awal yang sama. **Segera ganti password** setiap akun setelah login pertama, lalu kosongkan kembali `SEED_DEFAULT_PASSWORD` di `.env`.

5. **API Sedata Sebantul (menu Aliran Data):**
   ```env
   API_BANTUL_BASE_URL=https://data.bantulkab.go.id/api
   ```

6. **Optimasi Cache:**
   Jalankan perintah berikut untuk mempercepat performa aplikasi di *production*:
   ```bash
   php artisan optimize
   php artisan view:cache
   php artisan filament:optimize
   ```

7. **Storage Link:**
   Pastikan folder penyimpanan terhubung agar file unggahan (berita acara, materi pembinaan, gambar kegiatan pendampingan) bisa diakses publik:
   ```bash
   php artisan storage:link
   ```

## Pembaruan Aplikasi

Setiap kali menarik versi baru dari repository:

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
```
