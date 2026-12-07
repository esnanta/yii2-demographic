#!/usr/bin/env bash
set -euo pipefail
umask 027

fail() { printf 'Error: %s\n' "$*" >&2; exit 1; }
mode=${1:-}
[[ "$mode" == install || "$mode" == update ]] || fail 'Usage: prepare.sh install|update'
home=$(cd "${HOME:?HOME must be set}" && pwd -P)
repo="$home/repositories/yii2-demographic"
[[ "$(pwd -P)" == "$repo" && ! -L "$repo" && ! -L "$home/repositories" ]] || fail "Run from $repo"
[[ -d "$home/public_html" && ! -L "$home/public_html" ]] || fail 'Expected public_html directory'
[[ -f .env && ! -L .env && -r .env ]] || fail 'Configure .env from .env.dist using hosting settings first'
for tool in php composer node npm; do
    command -v "$tool" >/dev/null || fail "$tool is required"
done
php -r 'exit(PHP_VERSION_ID >= 80400 ? 0 : 1);' || fail 'PHP 8.4+ is required'
node -e 'process.exit(Number(process.versions.node.split(".")[0]) >= 24 ? 0 : 1)' || fail 'Node.js 24+ is required'
npm --version >/dev/null || fail 'npm is required'
[[ "$(composer --version --no-ansi)" == "Composer version 2."* ]] || fail 'Composer 2 is required'
for dir in common/runtime frontend/runtime backend/runtime api/runtime frontend/web/assets backend/web/assets storage/cache storage/web/source; do
    [[ -d "$dir" && ! -L "$dir" && -w "$dir" ]] || fail "Expected writable directory: $dir"
done
for file in backend/yii frontend/yii console/yii api/yii; do
    [[ -f "$file" && ! -L "$file" ]] || fail "Expected console entry point: $file"
done
if [[ "$mode" == install ]]; then
    [[ -w .env ]] || fail '.env must be writable for initial key generation'
    [[ ! -e "$home/public_html/demographic" && ! -L "$home/public_html/demographic" ]] || fail 'Public deployment already exists; use hosting:update'
fi

printf 'Installing locked PHP dependencies...\n'
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
php scripts/hosting/check-env.php "$mode"

printf 'Preparing application directories...\n'
for dir in common/runtime frontend/runtime backend/runtime api/runtime storage/cache; do chmod 0770 "$dir"; done
for dir in frontend/web/assets backend/web/assets storage/web/source; do chmod 0775 "$dir"; done
for file in backend/yii frontend/yii console/yii api/yii; do chmod 0755 "$file"; done
chmod 0600 .env
php console/yii help >/dev/null
if [[ "$mode" == install ]]; then
    php console/yii app/set-keys
    php scripts/hosting/check-env.php
fi

printf 'Building frontend and backend assets...\n'
HUSKY=0 npm ci --include=dev
npm run build
for app in frontend backend; do
    [[ -f "$app/web/bundle/app.js" && -s "$app/web/bundle/style.css" ]] || fail "Missing build output: $app"
done

printf 'Applying pending database and RBAC migrations...\n'
php console/yii migrate/up --interactive=0
php console/yii rbac-migrate/up --interactive=0
php console/yii project-migrate/up --interactive=0
php console/yii project-rbac-migrate/up --interactive=0
printf 'Application preparation completed.\n'
