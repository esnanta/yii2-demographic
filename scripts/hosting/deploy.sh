#!/usr/bin/env bash
set -euo pipefail
umask 022

fail() { printf 'Error: %s\n' "$*" >&2; exit 1; }

require_dir() { [[ -d "$1" && ! -L "$1" ]] || fail "Expected directory: $1"; }
require_file() { [[ -f "$1" && ! -L "$1" && -r "$1" ]] || fail "Expected readable file: $1"; }
optional_file() { [[ ! -e "$1" && ! -L "$1" ]] || require_file "$1"; }

check_regular_tree() {
    local unexpected
    unexpected=$(find "$1" ! -type d ! -type f -print -quit)
    [[ -z "$unexpected" ]] || fail "Unexpected symlink or special file: $unexpected"
}

# Copy only regular, non-hidden static entries; normalize permissions during staging.
stage_static_tree() {
    local src=$1 dst=$2 item name
    require_dir "$src"
    mkdir -p "$dst"
    chmod 0755 "$dst"
    for item in "$src"/*; do
        name=${item##*/}
        [[ "$name" != .* ]] || continue
        if [[ -d "$item" && ! -L "$item" ]]; then
            stage_static_tree "$item" "$dst/$name"
        else
            require_file "$item"
            install -m 0644 -- "$item" "$dst/$name"
        fi
    done
}

shopt -s nullglob dotglob
home=$(cd "${HOME:?HOME must be set}" && pwd -P)
repo="$home/repositories/yii2-demographic"
public="$home/public_html"
target="$public/demographic"
source="$repo/storage/web/source"
guard="$repo/scripts/hosting/source.htaccess"

[[ $# -eq 0 ]] || fail 'Usage: deploy.sh'
printf 'Checking deployment prerequisites...\n'
require_dir "$home/repositories"
require_dir "$repo"
require_dir "$public"
[[ "$(pwd -P)" == "$repo" ]] || fail "Run from $repo"
for tool in find install mkdir chmod rm mktemp cmp readlink ln; do
    command -v "$tool" >/dev/null || fail "$tool is required"
done
command -v php >/dev/null || fail 'PHP CLI is required'
for file in .env .htaccess vendor/autoload.php common/env.php "$guard"; do
    if [[ "$file" = /* ]]; then require_file "$file"; else require_file "$repo/$file"; fi
done

php scripts/hosting/check-env.php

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

[[ ! -e "$target" && ! -L "$target" ]] || fail "Public target already exists: $target"
link="$target/storage/web/source"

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
        stage_static_tree "$repo/$app/web/$dir" "$stage/$app/web/$dir"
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
mkdir -- "$target"
for app in frontend backend storage; do
    mkdir -p "$target/$app/web"
    chmod 0755 "$target" "$target/$app" "$target/$app/web"
done
for app in frontend backend; do
    mkdir -p "$target/$app/web/assets"
    chmod 0775 "$target/$app/web/assets"
    for dir in bundle css js img; do
        stage_static_tree "$stage/$app/web/$dir" "$target/$app/web/$dir"
    done
    for file in favicon.ico robots.txt; do
        install -m 0644 "$stage/$app/web/$file" "$target/$app/web/$file"
    done
done
ln -s "$source" "$link"
for app in frontend backend storage; do
    install -m 0644 "$stage/$app/web/.htaccess" "$target/$app/web/.htaccess"
    install -m 0644 "$stage/$app/web/index.php" "$target/$app/web/index.php"
done
install -m 0644 "$stage/.htaccess" "$target/.htaccess"
printf 'Published to %s\n' "$target"
