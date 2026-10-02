# Panduan Upload Shared Hosting (MySQL + phpMyAdmin, tanpa npm di server)

Semua proses build dilakukan di laptop. Server cukup menerima 1 file zip + 1 file `.sql`.

## Syarat hosting

- PHP **8.3+** (cPanel → *Select PHP Version* / *MultiPHP Manager*).
- Ekstensi PHP: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `curl`, `zip`.
- MySQL 8 / MariaDB 10.4+ dan Apache `mod_rewrite` (standar cPanel).

## 1. Siapkan file di laptop

Dari root project, di PowerShell:

```powershell
# a. Database: nyalakan MySQL di XAMPP Control Panel dulu
powershell -ExecutionPolicy Bypass -File scripts\export-mysql-sql.ps1

# b. Aplikasi
powershell -ExecutionPolicy Bypass -File scripts\build-shared-hosting-bundle.ps1 -AppUrl https://team.gunungmedia.com
```

Hasil di folder `build\`:

- `teamgm-database.sql` → struktur + data dari `database\database.sqlite` lokal
- `teamgm-app-shared-hosting.zip` → aplikasi (`teamgm-app\`) + `public_html\`

Opsi skrip zip: `-AppFolder nama` (default `teamgm-app`, **pakai nama unik per project** agar tidak saling menimpa),
`-DbName`, `-DbUser`, `-DbPass` untuk langsung mengisi `.env`.

## 2. Buat database di cPanel

1. cPanel → **MySQL Databases** → buat database, mis. `namauser_teamgm`.
2. Buat user + password, lalu **Add User To Database** dengan *ALL PRIVILEGES*.
3. cPanel → **phpMyAdmin** → pilih database tadi → tab **Import** → pilih `teamgm-database.sql` → **Go**.

## 3. Upload aplikasi

1. File Manager → folder **home** (satu level di atas `public_html`) → upload zip → **Extract**.
2. Pindahkan **isi** folder `public_html` hasil ekstrak ke document root subdomain
   (cPanel → *Domains*, mis. `public_html/team`). Aktifkan *Show Hidden Files* agar `.htaccess` ikut.
   Jangan menimpa `index.php`/`.htaccess` milik website utama.
3. Edit `teamgm-app/.env`, isi bagian database sesuai langkah 2:

```env
DB_DATABASE=namauser_teamgm
DB_USERNAME=namauser_teamgm
DB_PASSWORD="password-database"
```

Struktur akhir:

```text
/home/namauser/
├── teamgm-app/          ← aplikasi (tidak bisa diakses publik)
└── public_html/team/    ← index.php, .htaccess, build/
```

## 4. Selesai

Buka situs dan login dengan akun yang ada di data laptop.
File upload (avatar, lampiran) disajikan lewat Laravel di `/storage/...`, tidak perlu `storage:link`.

## Backup & update

- **Backup data**: phpMyAdmin → *Export* (database) + download `teamgm-app/storage/app` (file upload).
- **Update kode**: upload zip baru, ekstrak, kembalikan `teamgm-app/.env` lama. Database MySQL tidak tersentuh.
  Jika ada migrasi baru, jalankan di terminal cPanel: `cd ~/teamgm-app && php artisan migrate --force`.

## Troubleshooting

- Error 500: lihat `teamgm-app/storage/logs/laravel.log`.
- "Access denied for user": cek `DB_USERNAME`/`DB_PASSWORD` dan pastikan user sudah ditambahkan ke database.
- Login kembali ke halaman login: `SESSION_DOMAIN` di `.env` harus sama dengan domain yang dipakai.
- Tampilan tanpa CSS: pastikan folder `build/` ada di document root.
