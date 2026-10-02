# MWork Project Hub

Aplikasi internal untuk mengelola workspace, project, task board, dokumen, shortcut, quote, kalender, tim, notifikasi, dan CRM.
Dibangun dengan Laravel, Inertia, dan Vue.

## Daftar Isi

1. [Fitur](#fitur)
2. [Tech Stack](#tech-stack)
3. [Menjalankan di Laptop (Lokal)](#menjalankan-di-laptop-lokal)
4. [Akun Login](#akun-login)
5. [Perintah Sehari-hari](#perintah-sehari-hari)
6. [Upload ke Hosting](#upload-ke-hosting)
7. [Struktur Folder](#struktur-folder)
8. [Troubleshooting](#troubleshooting)

## Fitur

| Modul | Isi |
|---|---|
| Dashboard | Ringkasan workspace |
| Workspace & Tim | Anggota workspace, role, dan hak akses |
| Project & Task | Board kolom, task, checklist, komentar, reaksi emoji, lampiran |
| Dokumen | Document manager |
| Shortcut | Kumpulan link cepat |
| Kalender | Event dan jadwal |
| Quote | Pembuatan dan pengelolaan penawaran |
| CRM | Business unit, company, contact, lead, prospect, opportunity, follow-up, pipeline, KPI |
| Pencarian | Global search lintas project, task, CRM, shortcut, dan dokumen |

## Tech Stack

- **Backend:** PHP 8.3+, Laravel 13, Spatie Permission, Spatie Activity Log
- **Frontend:** Vue 3 + TypeScript, Inertia 2, Vite, Tailwind CSS
- **Database:** SQLite (lokal), MySQL/MariaDB (hosting)

## Menjalankan di Laptop (Lokal)

### Yang perlu terpasang

- PHP **8.3+** dengan ekstensi `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`
- [Composer](https://getcomposer.org)
- [Node.js](https://nodejs.org) **22.12+** (sudah termasuk npm)

Cek dengan:

```bash
php -v
composer -V
node -v
```

### Instalasi pertama kali

Dari folder project:

```bash
composer run setup
```

Perintah ini otomatis:

1. Menginstal dependency PHP (`composer install`)
2. Membuat file `.env` dari `.env.example` dan membuat `APP_KEY`
3. Membuat `database/database.sqlite`, menjalankan migrasi, dan mengisi data awal (seeder)
4. Menginstal dependency frontend dan mem-build tampilan (`npm install`, `npm run build`)

### Menjalankan aplikasi

```bash
composer run dev
```

Buka **http://127.0.0.1:8000**. Perintah ini menyalakan web server, queue, log viewer, dan Vite sekaligus,
jadi setiap perubahan file `.vue` langsung terlihat di browser tanpa build ulang.

Alternatif jika ingin dijalankan terpisah (dua terminal):

```bash
php artisan serve
npm run dev
```

## Akun Login

Seeder membuat satu akun super-admin:

| Email | Password |
|---|---|
| `admin@mwork.local` | `password` |

Jika database lokal sudah berisi data lain (bukan hasil seeder baru), akun tersebut mungkin belum ada.
Jalankan `php artisan db:seed` untuk membuatnya. Perintah ini aman: data yang sudah ada tidak dihapus.

> **Penting:** ganti password semua akun setelah aplikasi online. Password `password` hanya untuk lokal.

## Perintah Sehari-hari

| Kebutuhan | Perintah |
|---|---|
| Menjalankan aplikasi | `composer run dev` |
| Build tampilan untuk production | `npm run build` |
| Menjalankan test backend | `composer test` |
| Menambah tabel/kolom baru (setelah pull) | `php artisan migrate` |
| Mengisi data awal / akun admin | `php artisan db:seed` |
| Membersihkan cache konfigurasi | `php artisan optimize:clear` |

> Jika mengubah file `.vue` tanpa `composer run dev` / `npm run dev`, jalankan `npm run build` agar perubahan muncul.

## Upload ke Hosting

Target: **shared hosting cPanel** (PHP + MySQL + phpMyAdmin). Server **tidak perlu** npm, Composer, atau terminal.
Semua proses build dilakukan di laptop.

Ringkasnya:

```powershell
# 1. Database -> build\teamgm-database.sql  (nyalakan MySQL di XAMPP dulu)
powershell -ExecutionPolicy Bypass -File scripts\export-mysql-sql.ps1

# 2. Aplikasi -> build\teamgm-app-shared-hosting.zip
powershell -ExecutionPolicy Bypass -File scripts\build-shared-hosting-bundle.ps1 -AppUrl https://team.gunungmedia.com
```

3. cPanel → buat database + user MySQL → phpMyAdmin → **Import** `teamgm-database.sql`
4. Upload zip ke folder home → **Extract** → pindahkan isi `public_html/` ke document root domain
5. Edit `teamgm-app/.env`, isi `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`

Langkah lengkap dengan gambar struktur folder, cara update, backup, dan troubleshooting ada di
**[deployment/shared-hosting/README.md](deployment/shared-hosting/README.md)**.

## Struktur Folder

```text
app/                      Controller, model, service (logika backend)
database/migrations/      Struktur tabel
database/seeders/         Data awal dan akun admin
resources/js/Pages/       Halaman Vue (mis. Task/Show.vue = halaman detail task)
resources/js/Components/  Komponen Vue yang dipakai ulang
routes/web.php            Daftar URL aplikasi
scripts/                  Skrip build dan ekspor untuk hosting
deployment/shared-hosting Panduan dan file khusus hosting
tests/                    Test otomatis
build/                    Hasil build hosting (tidak masuk git)
```

## Troubleshooting

| Masalah | Solusi |
|---|---|
| Tampilan tidak berubah setelah edit `.vue` | Jalankan `npm run build` atau gunakan `composer run dev` |
| `npm` tidak dikenali | Install Node.js, lalu buka ulang terminal |
| Error `Vite manifest not found` | Jalankan `npm run build` |
| Lampiran/avatar tidak tampil | Pastikan `APP_URL` di `.env` sesuai alamat yang dibuka di browser |
| Login gagal di lokal | Jalankan `php artisan db:seed`, lalu login dengan akun di atas |
| Konfigurasi `.env` tidak terbaca | `php artisan optimize:clear` |
| Emoji/teks berubah jadi karakter aneh (`ðŸ‘`, `Â·`) | File tersimpan bukan UTF-8. Simpan ulang sebagai **UTF-8** di editor |
