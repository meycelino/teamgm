<#
  Membuat paket shared hosting siap ekstrak (tanpa npm/terminal di server).

  Pemakaian (PowerShell, dari root project):
    powershell -ExecutionPolicy Bypass -File scripts\build-shared-hosting-bundle.ps1 -AppUrl https://team.gunungmedia.com
    (opsional) -AppFolder nama-folder -DbName x -DbUser y -DbPass z

  Hasil: build\<AppFolder>-shared-hosting.zip berisi
    <AppFolder>\   -> aplikasi (vendor, .env, file upload)  [default: teamgm-app]
    public_html\   -> isi document root domain/subdomain

  Database MySQL dibuat terpisah: scriptsxport-mysql-sql.ps1 -> import .sql lewat phpMyAdmin.
#>
param(
    [string]$Php = '',
    [string]$AppUrl = '',
    [string]$AppFolder = 'teamgm-app',
    [string]$DbName = '',
    [string]$DbUser = '',
    [string]$DbPass = ''
)

$ErrorActionPreference = 'Stop'
$Root = Split-Path -Parent $PSScriptRoot
$BuildDir = Join-Path $Root 'build\shared-hosting'
$AppDir = Join-Path $BuildDir $AppFolder
$PublicDir = Join-Path $BuildDir 'public_html'
$ZipFile = Join-Path $Root "build\$AppFolder-shared-hosting.zip"

function Step($msg) { Write-Host "==> $msg" -ForegroundColor Cyan }

# --- 1. Cari PHP >= 8.3 ------------------------------------------------------
$candidates = @($Php, 'C:\php8.3\php.exe', 'php') | Where-Object { $_ }
$PhpExe = $null
foreach ($c in $candidates) {
    try {
        $v = & $c -r 'echo PHP_VERSION_ID;' 2>$null
        if ([int]$v -ge 80300) { $PhpExe = (Get-Command $c).Source; break }
    } catch {}
}
if (-not $PhpExe) { throw 'PHP >= 8.3 tidak ditemukan. Jalankan dengan -Php "C:\path\php.exe".' }

# Aktifkan lewat argumen -d ekstensi yang dibutuhkan tapi belum aktif di php.ini.
$PhpArgs = @()
$loaded = (& $PhpExe -m) | ForEach-Object { $_.Trim().ToLower() }
$extDir = Join-Path (Split-Path $PhpExe) 'ext'
$missing = @('openssl', 'mbstring', 'fileinfo', 'curl', 'zip', 'pdo_mysql', 'pdo_sqlite', 'gd') |
    Where-Object { $loaded -notcontains $_ -and (Test-Path (Join-Path $extDir "php_$_.dll")) }
if ($missing) {
    $PhpArgs += @('-d', "extension_dir=$extDir")
    foreach ($ext in $missing) { $PhpArgs += @('-d', "extension=$ext") }
}
function Invoke-Php { & $PhpExe @PhpArgs @args; if ($LASTEXITCODE -ne 0) { throw "Perintah PHP gagal: $args" } }
Step "PHP: $PhpExe"

# --- 2. Aset frontend ---------------------------------------------------------
Set-Location $Root
if (Get-Command npm -ErrorAction SilentlyContinue) {
    Step 'Build aset frontend (npm)'
    if (-not (Test-Path 'node_modules')) { npm ci; if ($LASTEXITCODE) { throw 'npm ci gagal' } }
    npm run build; if ($LASTEXITCODE) { throw 'npm run build gagal' }
} elseif (Test-Path 'public\build\manifest.json') {
    Write-Warning 'npm tidak ditemukan, memakai public\build yang sudah ada. Pastikan sudah di-build setelah perubahan terakhir.'
} else {
    throw 'public\build tidak ada dan npm tidak tersedia. Install Node.js lalu jalankan "npm install; npm run build".'
}

# --- 3. Salin aplikasi --------------------------------------------------------
Step 'Menyalin file aplikasi'
if (Test-Path $BuildDir) { Remove-Item $BuildDir -Recurse -Force }
if (Test-Path $ZipFile) { Remove-Item $ZipFile -Force }

$excludeDirs = @('.git', '.claude', '.idea', '.vscode', (Join-Path $Root 'node_modules'), (Join-Path $Root 'vendor'), (Join-Path $Root 'tests'), (Join-Path $Root 'build'),
    (Join-Path $Root 'public\storage'), (Join-Path $Root 'storage\logs'), (Join-Path $Root 'storage\framework'), (Join-Path $Root 'storage\pail'))
# Folder duplikat bersarang (sisa salinan lama) tidak perlu ikut.
$excludeDirs += @('public\public', 'bootstrap\bootstrap', 'config\config', 'database\database',
    'resources\resources', 'storage\storage', 'routes\routes') | ForEach-Object { Join-Path $Root $_ }
$excludeFiles = @('.env', '.env.backup', '.env.production', '.DS_Store', '.phpunit.result.cache', '*.sqlite', 'hot', 'Thumbs.db', '*.log')
robocopy $Root $AppDir /E /NFL /NDL /NJH /NJS /NP /XD $excludeDirs /XF $excludeFiles | Out-Null
if ($LASTEXITCODE -ge 8) { throw "robocopy gagal ($LASTEXITCODE)" }

foreach ($d in 'storage\logs', 'storage\framework\cache\data', 'storage\framework\sessions', 'storage\framework\views',
               'storage\app\public', 'storage\app\private', 'bootstrap\cache') {
    New-Item -ItemType Directory -Force (Join-Path $AppDir $d) | Out-Null
}
# Cache lokal berisi path Windows; jangan ikut di-upload.
Get-ChildItem (Join-Path $AppDir 'bootstrap\cache') -Filter *.php | Remove-Item -Force

# --- 4. Dependency PHP produksi ----------------------------------------------
Step 'composer install --no-dev'
$composerPhar = Join-Path (Split-Path (Get-Command composer).Source) 'composer.phar'
Push-Location $AppDir
try {
    Invoke-Php $composerPhar install --no-dev --optimize-autoloader --no-interaction --no-scripts --no-progress
    Invoke-Php artisan package:discover --ansi

    # --- 5. .env produksi dengan APP_KEY baru --------------------------------
    Step 'Membuat .env produksi'
    $bytes = New-Object byte[] 32
    [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    $envText = Get-Content '.env.shared-hosting.example' -Raw
    $envText = $envText -replace '(?m)^APP_KEY=.*$', ('APP_KEY=base64:' + [Convert]::ToBase64String($bytes))
    if ($AppUrl) {
        $envText = $envText -replace '(?m)^APP_URL=.*$', "APP_URL=$AppUrl"
        $envText = $envText -replace '(?m)^SESSION_DOMAIN=.*$', ('SESSION_DOMAIN=' + ([Uri]$AppUrl).Host)
    }
    if ($DbName) { $envText = $envText -replace '(?m)^DB_DATABASE=.*$', "DB_DATABASE=$DbName" }
    if ($DbUser) { $envText = $envText -replace '(?m)^DB_USERNAME=.*$', "DB_USERNAME=$DbUser" }
    if ($DbPass) { $envText = $envText -replace '(?m)^DB_PASSWORD=.*$', "DB_PASSWORD=`"$DbPass`"" }
    [IO.File]::WriteAllText((Join-Path $AppDir '.env'), $envText)

    Get-ChildItem 'storage\logs' -Filter *.log | Remove-Item -Force
} finally {
    Pop-Location
}

# --- 7. public_html ----------------------------------------------------------
Step 'Menyiapkan public_html'
robocopy (Join-Path $Root 'public') $PublicDir /E /NFL /NDL /NJH /NJS /NP /XD storage public /XF index.php storage hot .DS_Store | Out-Null
if ($LASTEXITCODE -ge 8) { throw "robocopy public gagal ($LASTEXITCODE)" }
$index = Get-Content (Join-Path $Root 'deployment\shared-hosting\public_html_index.php') -Raw
$index = $index -replace "(?m)^\`$appFolder = '.*';", "`$appFolder = '$AppFolder';"
[IO.File]::WriteAllText((Join-Path $PublicDir 'index.php'), $index)

# --- 8. Zip (tar menghasilkan path "/" yang aman untuk server Linux) ----------
Step 'Membuat zip'
tar.exe -a -c -f $ZipFile -C $BuildDir $AppFolder public_html
if ($LASTEXITCODE) { throw 'Gagal membuat zip' }

Step "Selesai: $ZipFile"
