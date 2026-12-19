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
    check_children "$target" .htaccess frontend backend storage error_log .user.ini php.ini cgi-bin .well-known
    optional_file "$target/.user.ini"
    optional_file "$target/php.ini"
    optional_dir "$target/cgi-bin"
    optional_dir "$target/.well-known"
    optional_file "$target/error_log"
    optional_file "$target/.htaccess"
    for app in frontend backend storage; do
        optional_dir "$target/$app"
        check_children "$target/$app" web error_log .user.ini php.ini
        optional_file "$target/$app/.user.ini"
        optional_file "$target/$app/php.ini"
        optional_file "$target/$app/error_log"
        optional_dir "$target/$app/web"
        optional_file "$target/$app/web/.htaccess"
        optional_file "$target/$app/web/index.php"
        optional_file "$target/$app/web/error_log"
        optional_file "$target/$app/web/.user.ini"
        optional_file "$target/$app/web/php.ini"
    done
    for app in frontend backend; do
        check_children "$target/$app/web" .htaccess index.php assets bundle css js img favicon.ico robots.txt error_log .user.ini php.ini
        for dir in assets bundle css js img; do optional_dir "$target/$app/web/$dir"; done
        for file in favicon.ico robots.txt; do optional_file "$target/$app/web/$file"; done
    done
    check_children "$target/storage/web" .htaccess index.php source error_log .user.ini php.ini
    link="$target/storage/web/source"
    if [[ -e "$link" || -L "$link" ]]; then
        [[ -L "$link" && "$(readlink "$link")" == "$source" ]] || fail "Existing storage source is not the expected symlink: $link"
    fi
}

shopt -s nullglob dotglob
home=$(cd "${HOME:?HOME must be set}" && pwd -P)
repo="$home/repositories/yii2-demographic"
source="$repo/storage/web/source"
guard="$repo/scripts/hosting/source.htaccess"

# Interpret a leading slash as relative to HOME, not as an absolute system path.
select_target() {
    local input part current answer
    local -a parts
    printf 'Deployment directory relative to HOME (e.g. /public_html/demographic or /demographic.example.com): ' >&2
    IFS= read -r input || fail 'Deployment directory is required'
    [[ "$input" =~ ^/?[A-Za-z0-9][A-Za-z0-9._-]*(/[A-Za-z0-9][A-Za-z0-9._-]*)*/?$ ]] || fail 'Invalid deployment directory'
    input=${input#/}
    input=${input%/}
    IFS=/ read -r -a parts <<< "$input"
    case "${parts[0]}" in
        repositories|etc|logs|mail|tmp|bin|ssl|access-logs|lscache) fail 'Private hosting directory is not a deployment target' ;;
        public_html) [[ ${#parts[@]} -ge 2 ]] || fail 'Select a dedicated directory below public_html' ;;
        *) [[ "${parts[0]}" == *.* ]] || fail 'Select a subdomain DocumentRoot or a directory below public_html' ;;
    esac
    current="$home"
    for part in "${parts[@]}"; do
        current="$current/$part"
        optional_dir "$current"
    done
    target="$current"
    depth=$((${#parts[@]} + 2))
    printf 'Repository: %s\nTarget: %s\nRoot depth: %s\n' "$repo" "$target" "$depth"
    printf 'Continue deployment? [y/N]: ' >&2
    IFS= read -r answer || fail 'Deployment cancelled'
    [[ "$answer" == y || "$answer" == Y ]] || fail 'Deployment cancelled'
}

# Validate all sources before publication.
prepare() {
    printf 'Checking deployment prerequisites...\n'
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
        grep -Fqx '$root = dirname(__DIR__, 4);' "$repo/$app/web/index-hosting.php" || fail "Unexpected hosting index template: $app"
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
    for dir in common/runtime frontend/runtime backend/runtime api/runtime storage/cache storage/web/source; do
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
    # Validate configuration merges before changing public files.
    stage=$(mktemp -d "$repo/.hosting-deploy.XXXXXX")
    trap 'rm -rf -- "$stage"' EXIT
    merge_htaccess "$repo/.htaccess" "$target/.htaccess" root "$stage/root"
    for app in frontend backend storage; do
        merge_htaccess "$repo/$app/web/.htaccess" "$target/$app/web/.htaccess" "$app" "$stage/$app"
    done
    rm -rf -- "$stage"
    trap - EXIT
}

# Replace managed routing while preserving hosting configuration.
merge_htaccess() {
    php "$repo/scripts/hosting/merge-htaccess.php" "$@"
}

publish_root() {
    mkdir -p "$target"
    chmod 0755 "$target"
    stage=$(mktemp -d "$repo/.hosting-deploy.XXXXXX")
    trap 'rm -rf -- "$stage"' EXIT
    merge_htaccess "$repo/.htaccess" "$target/.htaccess" root "$stage/.htaccess"
    install -m 0644 "$stage/.htaccess" "$target/.htaccess"
    rm -rf -- "$stage"
    trap - EXIT
}

publish_app() {
    local app=$1 dir file
    require_file "$repo/$app/web/.htaccess"
    mkdir -p "$target/$app/web"
    chmod 0755 "$target/$app" "$target/$app/web"
    stage=$(mktemp -d "$repo/.hosting-deploy.XXXXXX")
    trap 'rm -rf -- "$stage"' EXIT
    merge_htaccess "$repo/$app/web/.htaccess" "$target/$app/web/.htaccess" "$app" "$stage/.htaccess"
    install -m 0644 "$stage/.htaccess" "$target/$app/web/.htaccess"
    if [[ "$app" != storage ]]; then
        mkdir -p "$target/$app/web/assets"
        chmod 0775 "$target/$app/web/assets"
        for dir in bundle css js img; do
            check_regular_tree "$repo/$app/web/$dir"
            stage_static_tree "$repo/$app/web/$dir" "$stage/$dir"
        done
        for dir in bundle css js img; do
            publish_static_tree "$stage/$dir" "$target/$app/web/$dir"
        done
        for file in favicon.ico robots.txt; do
            require_file "$repo/$app/web/$file"
            install -m 0644 "$repo/$app/web/$file" "$target/$app/web/$file"
        done
    fi
    rm -rf -- "$stage"
    trap - EXIT
}

publish_indexes() {
    local app
    stage=$(mktemp -d "$repo/.hosting-deploy.XXXXXX")
    trap 'rm -rf -- "$stage"' EXIT
    for app in frontend backend storage; do
        require_file "$repo/$app/web/index-hosting.php"
        sed 's/^$root = dirname(__DIR__, 4);$/$root = dirname(__DIR__, '"$depth"');/' \
            "$repo/$app/web/index-hosting.php" > "$stage/$app.php"
        grep -Fqx "\$root = dirname(__DIR__, $depth);" "$stage/$app.php" || fail "Cannot render index: $app"
        php -l "$stage/$app.php"
    done
    for app in frontend backend storage; do
        install -m 0644 "$stage/$app.php" "$target/$app/web/index.php"
    done
    rm -rf -- "$stage"
    trap - EXIT
}

publish_permissions() {
    local dir
    for dir in common/runtime frontend/runtime backend/runtime api/runtime storage/cache; do
        require_dir "$repo/$dir"
        chmod 0770 "$repo/$dir"
    done
    require_dir "$source"
    require_file "$repo/.env"
    require_file "$guard"
    chmod 0775 "$source"
    chmod 0600 "$repo/.env"
    optional_file "$source/.htaccess"
    if [[ ! -f "$source/.htaccess" ]]; then
        install -m 0644 "$guard" "$source/.htaccess"
    else
        cmp -s "$guard" "$source/.htaccess" || fail 'Existing upload protection differs'
    fi
}

publish_symlink() {
    require_dir "$source"
    require_file "$source/.htaccess"
    cmp -s "$guard" "$source/.htaccess" || fail 'Existing upload protection differs'
    if [[ ! -L "$link" ]]; then ln -s "$source" "$link"; fi
}

[[ $# -eq 0 ]] || fail 'Usage: deploy.sh'
require_dir "$home/repositories"
require_dir "$repo"
[[ "$(pwd -P)" == "$repo" ]] || fail "Run from $repo"
for tool in find install mkdir chmod rm mktemp cmp readlink ln sed grep php; do
    command -v "$tool" >/dev/null || fail "$tool is required"
done
select_target
check_public_target
prepare
publish_permissions
publish_root
publish_app backend
publish_app frontend
publish_app storage
publish_indexes
publish_symlink
printf 'Published to %s\n' "$target"
