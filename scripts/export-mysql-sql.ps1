<#
  Membuat file .sql (struktur + data) dari database SQLite lokal, siap di-import lewat phpMyAdmin.

  Syarat: MySQL/MariaDB XAMPP sedang berjalan (XAMPP Control Panel -> MySQL -> Start).

  Pemakaian (PowerShell, dari root project):
    powershell -ExecutionPolicy Bypass -File scripts\export-mysql-sql.ps1

  Hasil: build\teamgm-database.sql
#>
param(
    [string]$Php = 'C:\php8.3\php.exe',
    [string]$MysqlBin = 'C:\xampp82\mysql\bin',
    [string]$Sqlite = 'database\database.sqlite',
    [string]$Out = 'build\teamgm-database.sql'
)

$ErrorActionPreference = 'Stop'
$Root = Split-Path -Parent $PSScriptRoot
Set-Location $Root
$TempDb = 'teamgm_export_tmp'
$mysql = Join-Path $MysqlBin 'mysql.exe'
$mysqldump = Join-Path $MysqlBin 'mysqldump.exe'

function Step($msg) { Write-Host "==> $msg" -ForegroundColor Cyan }

# Aktifkan ekstensi yang dibutuhkan lewat -d jika belum aktif di php.ini.
$loaded = (& $Php -m) | ForEach-Object { $_.Trim().ToLower() }
$extDir = Join-Path (Split-Path $Php) 'ext'
$PhpArgs = @('-d', "extension_dir=$extDir")
foreach ($ext in 'openssl', 'mbstring', 'fileinfo', 'pdo_mysql', 'pdo_sqlite') {
    if ($loaded -notcontains $ext) { $PhpArgs += @('-d', "extension=$ext") }
}
function Invoke-Php { & $Php @PhpArgs @args; if ($LASTEXITCODE -ne 0) { throw "Perintah PHP gagal: $args" } }

& $mysql -uroot -e 'SELECT 1' *> $null
if ($LASTEXITCODE -ne 0) { throw 'MySQL tidak bisa dihubungi. Nyalakan MySQL di XAMPP Control Panel lalu ulangi.' }

Step "Membuat database sementara $TempDb"
& $mysql -uroot -e "DROP DATABASE IF EXISTS $TempDb; CREATE DATABASE $TempDb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

try {
    Step 'Membuat struktur tabel (migrate)'
    $env:DB_CONNECTION = 'mysql'; $env:DB_HOST = '127.0.0.1'; $env:DB_PORT = '3306'
    $env:DB_DATABASE = $TempDb; $env:DB_USERNAME = 'root'; $env:DB_PASSWORD = ''
    $env:CACHE_STORE = 'array'; $env:SESSION_DRIVER = 'array'
    Invoke-Php artisan migrate --force --no-interaction

    Step 'Menyalin data dari SQLite'
    Invoke-Php scripts\copy-sqlite-to-mysql.php $Sqlite 127.0.0.1 3306 $TempDb root

    Step "Export ke $Out"
    New-Item -ItemType Directory -Force (Split-Path $Out) | Out-Null
    & $mysqldump -uroot --skip-comments --single-transaction --no-tablespaces --default-character-set=utf8mb4 --result-file=$Out $TempDb
    if ($LASTEXITCODE -ne 0) { throw 'mysqldump gagal' }
} finally {
    foreach ($v in 'DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD', 'CACHE_STORE', 'SESSION_DRIVER') {
        Remove-Item "env:$v" -ErrorAction SilentlyContinue
    }
    & $mysql -uroot -e "DROP DATABASE IF EXISTS $TempDb;"
}

Step "Selesai: $Out (import file ini di phpMyAdmin)"
