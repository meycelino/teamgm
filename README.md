# MWork Project Hub

MWork Project Hub adalah aplikasi internal berbasis Laravel, Inertia, dan Vue untuk mengelola workspace, project, task board, dokumen, shortcut, quote, kalender, tim, notifikasi, dan CRM.

## Tech Stack

- PHP 8.3+
- Laravel 13
- Inertia Laravel 2
- Vue 3 + TypeScript
- Vite
- Tailwind CSS
- SQLite untuk development lokal
- Spatie Permission dan Activity Log

## Modul Utama

- Dashboard workspace
- Workspace dan team management
- Project, board, task, checklist, komentar, reaction, dan attachment
- Document manager
- Shortcut manager
- Calendar event
- Quote manager
- CRM: business unit, company, contact, lead, prospect, opportunity, follow-up, pipeline, dan KPI
- Global search lintas project, task, CRM, shortcut, dan dokumen

## Setup Lokal

Pastikan PHP 8.3+ beserta ekstensi SQLite, Composer, dan Node.js 22.12+ tersedia di `PATH`. Dari PowerShell pada folder proyek, jalankan:

```bash
composer run setup
```

Jalankan server development:

```bash
composer run dev
```

Atau jalankan backend dan frontend secara terpisah:

```bash
php artisan serve
npm run dev
```

## Akun Demo

Seeder membuat user admin:

- Email: `admin@mwork.local`
- Password: `password`

## Validasi

Backend test:

```bash
composer test
```

Frontend type-check dan production build:

```bash
npm run build
```

Migrasi dan seeder bersih dapat diuji dengan database SQLite terpisah:

```bash
touch /tmp/teamgm_audit.sqlite
DB_CONNECTION=sqlite DB_DATABASE=/tmp/teamgm_audit.sqlite php artisan migrate:fresh --seed --force
```

## Catatan Operasional

- Pastikan `public/storage` sudah terhubung ke `storage/app/public` agar attachment bisa diakses.
- Untuk production, ubah `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, database, mailer, queue, cache, dan session driver sesuai environment.
- Jalankan `php artisan optimize:clear` setelah perubahan konfigurasi lokal yang membingungkan cache.
