# Shared Hosting Upload Guide

Panduan ini untuk menampilkan MWork Project Hub di shared hosting tanpa SSH, misalnya ketika semua proses build dilakukan di laptop lalu file diupload lewat File Manager/cPanel.

## Struktur Upload Yang Disarankan

Pakai struktur ini kalau hosting mengizinkan folder di luar `public_html`:

```text
home_user/
├── gunungmedia-laravel/
│   ├── app/
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   ├── resources/
│   ├── routes/
│   ├── storage/
│   ├── vendor/
│   ├── .env
│   └── ...
└── public_html/
    ├── index.php
    ├── .htaccess
    ├── build/
    ├── favicon.svg
    └── robots.txt
```

Jangan taruh seluruh source Laravel langsung di `public_html` kalau bisa dihindari. Folder `app`, `vendor`, `.env`, `database`, dan `storage` sebaiknya tidak bisa diakses publik.

## Langkah Lokal Sebelum Upload

Jalankan dari laptop:

```bash
composer install
npm install
npm run build
php artisan migrate --seed
php artisan storage:link
```

Kalau ingin memakai data lokal sebagai demo/display, upload juga:

```text
database/database.sqlite
```

## Membuat Bundle Otomatis

Jalankan:

```bash
bash scripts/build-shared-hosting-bundle.sh
```

Output akan dibuat di:

```text
build/shared-hosting/
```

Upload isi:

- `build/shared-hosting/gunungmedia-laravel` ke folder `gunungmedia-laravel`
- `build/shared-hosting/public_html` ke folder `public_html`

Lalu rename:

```text
gunungmedia-laravel/.env.shared-hosting.example
```

menjadi:

```text
gunungmedia-laravel/.env
```

Isi `APP_KEY` dari `.env` lokal atau hasil:

```bash
php artisan key:generate --show
```

## Setting `.env` Untuk Display/Demo

Gunakan SQLite supaya tidak perlu import MySQL:

```env
APP_URL=https://gunungmedia.com
APP_DEBUG=true
DB_CONNECTION=sqlite
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=public
```

Untuk demo, `APP_DEBUG=true` memudahkan melihat error. Untuk production serius, ubah ke `false`.

## Jika Hosting Tidak Bisa Folder Di Luar public_html

Alternatif terakhir:

```text
public_html/
├── app/
├── bootstrap/
├── config/
├── database/
├── public/
├── resources/
├── routes/
├── storage/
├── vendor/
├── .env
└── index.php
```

Pada pola ini, perlu proteksi `.htaccess` tambahan agar folder Laravel tidak terbuka publik. Pola ini kurang ideal dan hanya disarankan untuk demo.

## Batasan Shared Hosting Tanpa SSH

- Tidak bisa menjalankan migration langsung di server.
- Tidak ideal untuk queue worker.
- Update aplikasi harus upload ulang file hasil build.
- Kalau error 500, debugging bergantung pada log hosting dan `storage/logs/laravel.log`.
- Untuk aplikasi yang dipakai serius setiap hari, VPS tetap lebih sehat.
