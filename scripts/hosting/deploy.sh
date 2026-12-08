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

# Replace only the contents of a validated managed static directory.
# The staged source has already been checked before public files are changed.
publish_static_tree() {
    local src=$1 dst=$2 item
    optional_dir "$dst"
    mkdir -p "$dst"
    check_regular_tree "$dst"
    chmod 0755 "$dst"
    for item in "$dst"/*; do
        rm -rf -- "$item"
    done
    stage_static_tree "$src" "$dst"
}

check_public_target() {
    local app dir file unexpected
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
}

shopt -s nullglob dotglob
home=$(cd "${HOME:?HOME must be set}" && pwd -P)
repo="$home/repositories/yii2-demographic"
public="$home/public_html"
target="$public/demographic"
source="$repo/storage/web/source"
guard="$repo/scripts/hosting/source.htaccess"

[[ $# -eq 0 || ( $# -eq 1 && "$1" == --check-target ) ]] || fail 'Usage: deploy.sh [--check-target]'
printf 'Checking deployment prerequisites...\n'
require_dir "$home/repositories"
require_dir "$repo"
require_dir "$public"
[[ "$(pwd -P)" == "$repo" ]] || fail "Run from $repo"
for tool in find install mkdir chmod rm mktemp cmp readlink ln; do
    command -v "$tool" >/dev/null || fail "$tool is required"
done
if [[ $# -eq 1 ]]; then
    check_public_target
    exit 0
fi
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

check_public_target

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
for app in frontend backend storage; do
    mkdir -p "$target/$app/web"
    chmod 0755 "$target" "$target/$app" "$target/$app/web"
done
for app in frontend backend; do
    mkdir -p "$target/$app/web/assets"
    chmod 0775 "$target/$app/web/assets"
    # Synchronize only checkout-managed static directories. Keep Yii-generated assets.
    for dir in bundle css js img; do
        publish_static_tree "$stage/$app/web/$dir" "$target/$app/web/$dir"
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
