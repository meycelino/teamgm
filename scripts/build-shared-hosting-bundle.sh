#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_DIR="$ROOT_DIR/build/shared-hosting"
APP_DIR="$BUILD_DIR/gunungmedia-laravel"
PUBLIC_DIR="$BUILD_DIR/public_html"
ZIP_FILE="$ROOT_DIR/build/gunungmedia-shared-hosting.zip"

cd "$ROOT_DIR"

echo "==> Building frontend assets"
npm run build

echo "==> Clearing local Laravel caches"
php artisan optimize:clear

echo "==> Preparing shared hosting bundle"
rm -rf "$BUILD_DIR" "$ZIP_FILE"
mkdir -p "$APP_DIR" "$PUBLIC_DIR"

rsync -a \
  --exclude ".git" \
  --exclude ".claude" \
  --exclude ".DS_Store" \
  --exclude ".env" \
  --exclude ".phpunit.result.cache" \
  --exclude "node_modules" \
  --exclude "tests" \
  --exclude "build/shared-hosting" \
  --exclude "bootstrap/bootstrap" \
  --exclude "config/config" \
  --exclude "database/database" \
  --exclude "public/public" \
  --exclude "public/storage" \
  --exclude "resources/resources" \
  --exclude "storage/logs/*.log" \
  --exclude "storage/storage" \
  --exclude "routes/routes" \
  --exclude "storage/framework/cache/data/*" \
  --exclude "storage/framework/sessions/*" \
  --exclude "storage/framework/testing/*" \
  --exclude "storage/framework/views/*.php" \
  ./ "$APP_DIR/"

rsync -a --delete \
  --exclude "index.php" \
  --exclude "storage" \
  public/ "$PUBLIC_DIR/"

cp deployment/shared-hosting/public_html_index.php "$PUBLIC_DIR/index.php"
cp .env.shared-hosting.example "$APP_DIR/.env.shared-hosting.example"

mkdir -p "$APP_DIR/storage/logs" \
  "$APP_DIR/storage/framework/cache/data" \
  "$APP_DIR/storage/framework/sessions" \
  "$APP_DIR/storage/framework/views" \
  "$APP_DIR/storage/app/public"

touch "$APP_DIR/storage/logs/.gitignore"

echo "==> Creating zip archive"
mkdir -p "$ROOT_DIR/build"
(
  cd "$BUILD_DIR"
  zip -qr "$ZIP_FILE" gunungmedia-laravel public_html
)

echo "==> Done"
echo "Bundle directory: $BUILD_DIR"
echo "Zip file: $ZIP_FILE"
