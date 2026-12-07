#!/usr/bin/env bash
set -euo pipefail
umask 022

fail() { printf 'Error: %s\n' "$*" >&2; exit 1; }

require_dir() { [[ -d "$1" && ! -L "$1" ]] || fail "Expected directory: $1"; }
require_file() { [[ -f "$1" && ! -L "$1" && -r "$1" ]] || fail "Expected readable file: $1"; }
optional_dir() { [[ ! -e "$1" && ! -L "$1" ]] || require_dir "$1"; }
optional_file() { [[ ! -e "$1" && ! -L "$1" ]] || require_file "$1"; }

# Refuse unexpected public entries instead of removing them.
check_children() {
    local dir=$1 path name allowed item
    shift
    [[ -d "$dir" ]] || return 0
    for path in "$dir"/*; do
        name=${path##*/}
        allowed=0
        for item in "$@"; do
            if [[ "$name" == "$item" ]]; then allowed=1; break; fi
        done
        [[ "$allowed" == 1 ]] || fail "Unexpected public entry: $path"
    done
}

check_regular_tree() {
    local unexpected
    unexpected=$(find "$1" ! -type d ! -type f -print -quit)
    [[ -z "$unexpected" ]] || fail "Unexpected symlink or special file: $unexpected"
}

shopt -s nullglob dotglob
home=$(cd "${HOME:?HOME must be set}" && pwd -P)
repo="$home/repositories/yii2-demographic"
public="$home/public_html"
target="$public/demographic"
source="$repo/storage/web/source"
guard="$repo/scripts/hosting/source.htaccess"

printf 'Checking deployment prerequisites...\n'
require_dir "$home/repositories"
require_dir "$repo"
require_dir "$public"
[[ "$(pwd -P)" == "$repo" ]] || fail "Run from $repo"
command -v rsync >/dev/null || fail 'rsync is required'
command -v php >/dev/null || fail 'PHP CLI is required'
for file in .env .htaccess vendor/autoload.php common/env.php "$guard"; do
    if [[ "$file" = /* ]]; then require_file "$file"; else require_file "$repo/$file"; fi
done

php -r '
if (PHP_VERSION_ID < 80400) { fwrite(STDERR, "PHP 8.4 or newer is required.\n"); exit(1); }
require "vendor/autoload.php";
require "common/env.php";
$expected = ["YII_ENV" => "prod", "YII_DEBUG" => "0", "LINK_ASSETS" => "0",
    "FRONTEND_BASE_URL" => "/demographic", "BACKEND_BASE_URL" => "/demographic/backend",
    "STORAGE_BASE_URL" => "/demographic/storage"];
foreach ($expected as $key => $value) {
    if ((string) env($key) !== $value) { fwrite(STDERR, "Invalid hosting setting: $key\n"); exit(1); }
}
$host = (string) env("FRONTEND_HOST_INFO");
$parts = parse_url($host);
if (!$parts || ($parts["scheme"] ?? "") !== "https" || empty($parts["host"]) ||
    isset($parts["path"]) || isset($parts["query"]) || isset($parts["fragment"]) ||
    isset($parts["user"]) || isset($parts["pass"]) ||
    env("BACKEND_HOST_INFO") !== $host || env("STORAGE_HOST_INFO") !== $host) {
    fwrite(STDERR, "Configure the same HTTPS host without a path for frontend, backend and storage.\n"); exit(1);
}
foreach (["FRONTEND_COOKIE_VALIDATION_KEY", "BACKEND_COOKIE_VALIDATION_KEY", "GLIDE_SIGN_KEY"] as $key) {
    $value = (string) env($key);
    if ($value === "" || $value === "<generated_key>") { fwrite(STDERR, "Missing generated key: $key\n"); exit(1); }
}
'

for app in frontend backend storage; do
    require_dir "$repo/$app/web"
    require_file "$repo/$app/web/.htaccess"
    require_file "$repo/$app/web/index-hosting.php"
    php -l "$repo/$app/web/index-hosting.php"
done
for app in frontend backend; do
    for dir in bundle css js img; do
        require_dir "$repo/$app/web/$dir"
        check_regular_tree "$repo/$app/web/$dir"
    done
    for file in favicon.ico robots.txt bundle/app.js bundle/style.css; do
        require_file "$repo/$app/web/$file"
    done
done
for dir in common/runtime frontend/runtime backend/runtime storage/cache storage/web/source; do
    require_dir "$repo/$dir"
    [[ -w "$repo/$dir" ]] || fail "Directory is not writable: $repo/$dir"
done

check_regular_tree "$source"
optional_file "$source/.htaccess"
if [[ -f "$source/.htaccess" ]]; then
    cmp -s "$guard" "$source/.htaccess" || fail "Existing upload .htaccess differs: $source/.htaccess"
fi
unexpected=$(find "$source" -type f \( -name .htaccess -o -name .user.ini \) ! -path "$source/.htaccess" -print -quit)
[[ -z "$unexpected" ]] || fail "Unexpected upload configuration: $unexpected"

optional_dir "$target"
if [[ -d "$target" ]]; then
    unexpected=$(find "$target" ! -type d ! -type f ! -path "$target/storage/web/source" -print -quit)
    [[ -z "$unexpected" ]] || fail "Unexpected public symlink or special file: $unexpected"
fi
check_children "$target" .htaccess frontend backend storage
optional_file "$target/.htaccess"
for app in frontend backend storage; do
    optional_dir "$target/$app"
    check_children "$target/$app" web
    optional_dir "$target/$app/web"
    optional_file "$target/$app/web/.htaccess"
    optional_file "$target/$app/web/index.php"
done
for app in frontend backend; do
    check_children "$target/$app/web" .htaccess index.php assets bundle css js img favicon.ico robots.txt
    for dir in assets bundle css js img; do optional_dir "$target/$app/web/$dir"; done
    for file in favicon.ico robots.txt; do optional_file "$target/$app/web/$file"; done
done
check_children "$target/storage/web" .htaccess index.php source
link="$target/storage/web/source"
if [[ -e "$link" || -L "$link" ]]; then
    [[ -L "$link" && "$(readlink "$link")" == "$source" ]] || fail "Existing storage source is not the expected symlink: $link"
fi

# Stage only managed public files; uploads, test entry points and published assets are excluded.
stage=$(mktemp -d "$repo/.hosting-deploy.XXXXXX")
trap 'rm -rf -- "$stage"' EXIT
printf 'Staging public files...\n'
install -m 0644 "$repo/.htaccess" "$stage/.htaccess"
for app in frontend backend storage; do
    mkdir -p "$stage/$app/web"
    install -m 0644 "$repo/$app/web/.htaccess" "$stage/$app/web/.htaccess"
    install -m 0644 "$repo/$app/web/index-hosting.php" "$stage/$app/web/index.php"
done
for app in frontend backend; do
    for dir in bundle css js img; do
        mkdir -p "$stage/$app/web/$dir"
        rsync -rtp --chmod=D755,F644 --exclude='.*' "$repo/$app/web/$dir/" "$stage/$app/web/$dir/"
    done
    for file in favicon.ico robots.txt; do
        install -m 0644 "$repo/$app/web/$file" "$stage/$app/web/$file"
    done
done

printf 'Preparing permissions and persistent upload protection...\n'
for dir in common/runtime frontend/runtime backend/runtime storage/cache; do
    chmod 0770 "$repo/$dir"
done
chmod 0775 "$source"
if [[ ! -f "$source/.htaccess" ]]; then install -m 0644 "$guard" "$source/.htaccess"; fi

printf 'Publishing frontend, backend and storage...\n'
for app in frontend backend storage; do
    mkdir -p "$target/$app/web"
    chmod 0755 "$target" "$target/$app" "$target/$app/web"
done
for app in frontend backend; do
    mkdir -p "$target/$app/web/assets"
    chmod 0775 "$target/$app/web/assets"
    # Synchronize only checkout-managed static directories. Keep Yii-generated assets.
    for dir in bundle css js img; do
        mkdir -p "$target/$app/web/$dir"
        rsync -rtp --chmod=D755,F644 --delete --delay-updates "$stage/$app/web/$dir/" "$target/$app/web/$dir/"
    done
    for file in favicon.ico robots.txt; do
        install -m 0644 "$stage/$app/web/$file" "$target/$app/web/$file"
    done
done
if [[ ! -L "$link" ]]; then ln -s "$source" "$link"; fi
for app in frontend backend storage; do
    install -m 0644 "$stage/$app/web/.htaccess" "$target/$app/web/.htaccess"
    install -m 0644 "$stage/$app/web/index.php" "$target/$app/web/index.php"
done
install -m 0644 "$stage/.htaccess" "$target/.htaccess"
printf 'Published to %s\n' "$target"
