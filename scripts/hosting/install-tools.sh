#!/usr/bin/env bash
set -euo pipefail
umask 077

fail() { printf 'Error: %s\n' "$*" >&2; exit 1; }
[[ $# -eq 0 ]] || fail 'Usage: bash scripts/hosting/install-tools.sh'
[[ $(id -u) != 0 ]] || fail 'Run as the hosting account, not root'
home=$(cd "${HOME:?HOME must be set}" && pwd -P)
bin="$home/.local/bin"
export PATH="$bin:$PATH"

for tool in php curl mktemp install sha256sum tar awk uname id mkdir chmod rm mv ln find cmp readlink; do
    command -v "$tool" >/dev/null || fail "$tool is required"
done
php -r 'exit(PHP_VERSION_ID >= 80400 ? 0 : 1);' || fail 'PHP CLI 8.4+ is required'
[[ ! -L "$home/.local" && ! -L "$bin" ]] || fail 'Refusing symlinked installation directory'
mkdir -p "$bin"
php -r 'foreach (["intl", "gd", "pdo_mysql", "fileinfo", "zip"] as $ext) { if (!extension_loaded($ext)) { fwrite(STDERR, "Missing PHP extension: $ext\n"); exit(1); } }'
tmp=$(mktemp -d "$bin/.install-tools.XXXXXX")
trap 'rm -rf -- "$tmp"' EXIT

download() {
    curl --proto '=https' --proto-redir '=https' --tlsv1.2 -fsSL --retry 2 -o "$2" "$1"
}
for name in composer taskctl; do
    [[ ! -L "$bin/$name" ]] || fail "Refusing symlink: $bin/$name"
    [[ ! -e "$bin/$name" || -f "$bin/$name" ]] || fail "Unexpected path: $bin/$name"
done

if command -v composer >/dev/null; then
    version=$(composer --version --no-ansi)
    [[ "$version" == "Composer version 2."* ]] || fail 'Existing Composer is not version 2; resolve it manually'
    printf 'Using existing %s\n' "$version"
elif [[ -e "$bin/composer" ]]; then
    fail 'Existing Composer file is not executable; resolve it manually'
else
    printf 'Installing Composer 2...\n'
    download https://getcomposer.org/installer "$tmp/composer-setup.php"
    download https://composer.github.io/installer.sig "$tmp/composer.sig"
    php -r 'exit(hash_equals(trim(file_get_contents($argv[1])), hash_file("sha384", $argv[2])) ? 0 : 1);' \
        "$tmp/composer.sig" "$tmp/composer-setup.php" || fail 'Composer installer checksum mismatch'
    php "$tmp/composer-setup.php" --2 --install-dir="$tmp" --filename=composer
    version=$("$tmp/composer" --version --no-ansi)
    [[ "$version" == "Composer version 2."* ]] || fail 'Unexpected Composer version'
    install -m 0755 "$tmp/composer" "$bin/composer"
fi

if command -v taskctl >/dev/null; then
    taskctl --version
    printf 'Using existing Taskctl\n'
elif [[ -e "$bin/taskctl" ]]; then
    fail 'Existing Taskctl file is not executable; resolve it manually'
else
    [[ $(uname -s) == Linux ]] || fail 'Automatic Taskctl installation supports Linux only'
    case "$(uname -m)" in
        x86_64) arch=amd64 ;;
        i386|i486|i586|i686) arch=386 ;;
        armv6l) arch=armv6 ;;
        armv7l) arch=armv7 ;;
        *) fail 'Unsupported Taskctl architecture; install manually or use Bash workflows' ;;
    esac
    version=1.4.2
    asset="taskctl_${version}_linux_$arch.tar.gz"
    base="https://github.com/taskctl/taskctl/releases/download/$version"
    printf 'Installing Taskctl %s...\n' "$version"
    download "$base/$asset" "$tmp/$asset"
    download "$base/checksums.txt" "$tmp/checksums.txt"
    checksum=$(awk -v name="$asset" '$2 == name || $2 == "*" name {print $1}' "$tmp/checksums.txt")
    [[ "$checksum" =~ ^[a-fA-F0-9]{64}$ ]] || fail 'Missing or invalid Taskctl checksum'
    (cd "$tmp" && printf '%s  %s\n' "$checksum" "$asset" | sha256sum -c -)
    # Extract only the executable, not other archive entries.
    tar -xOzf "$tmp/$asset" taskctl > "$tmp/taskctl"
    chmod 0755 "$tmp/taskctl"
    "$tmp/taskctl" --version
    install -m 0755 "$tmp/taskctl" "$bin/taskctl"
fi


# Install an account-local Node distribution without replacing the system Node.
if ! command -v node >/dev/null || ! node -e 'process.exit(Number(process.versions.node.split(".")[0]) >= 24 ? 0 : 1)' || ! command -v npm >/dev/null || ! npm --version >/dev/null; then
    [[ $(uname -s) == Linux ]] || fail 'Automatic Node installation supports Linux only'
    case "$(uname -m)" in
        x86_64) node_arch=x64 ;;
        aarch64|arm64) node_arch=arm64 ;;
        *) fail 'Unsupported Node architecture; select Node.js 24+ through the hosting provider' ;;
    esac
    node_version=v24.23.0
    node_name="node-$node_version-linux-$node_arch"
    node_asset="$node_name.tar.gz"
    node_base="https://nodejs.org/dist/$node_version"
    node_dir="$home/.local/$node_name"

    # Do not overwrite unrelated user-local executables or links.
    for name in node npm npx; do
        if [[ -e "$bin/$name" || -L "$bin/$name" ]]; then
            [[ -L "$bin/$name" && "$(readlink "$bin/$name")" == "$node_dir/bin/$name" ]] ||
                fail "Existing user-local $name must be resolved manually: $bin/$name"
        fi
    done
    [[ ! -L "$node_dir" ]] || fail "Refusing symlink: $node_dir"
    if [[ ! -e "$node_dir" ]]; then
        printf 'Installing Node.js %s and bundled npm...\n' "$node_version"
        download "$node_base/$node_asset" "$tmp/$node_asset"
        download "$node_base/SHASUMS256.txt" "$tmp/SHASUMS256.txt"
        checksum=$(awk -v name="$node_asset" '$2 == name || $2 == "*" name {print $1}' "$tmp/SHASUMS256.txt")
        [[ "$checksum" =~ ^[a-fA-F0-9]{64}$ ]] || fail 'Missing or invalid Node checksum'
        (cd "$tmp" && printf '%s  %s\n' "$checksum" "$node_asset" | sha256sum -c -)
        tar -xzf "$tmp/$node_asset" -C "$tmp"
        [[ -d "$tmp/$node_name" && ! -L "$tmp/$node_name" ]] || fail 'Unexpected Node archive layout'
        PATH="$tmp/$node_name/bin:$PATH" "$tmp/$node_name/bin/node" --version ||
            fail 'Node binary cannot run on this host; check libc compatibility'
        PATH="$tmp/$node_name/bin:$PATH" "$tmp/$node_name/bin/npm" --version
        mv -T -- "$tmp/$node_name" "$node_dir"
    fi
    [[ -d "$node_dir" ]] || fail "Invalid Node installation: $node_dir"
    PATH="$node_dir/bin:$PATH" "$node_dir/bin/node" -e 'process.exit(Number(process.versions.node.split(".")[0]) >= 24 ? 0 : 1)'
    PATH="$node_dir/bin:$PATH" "$node_dir/bin/npm" --version
    for name in node npm npx; do
        [[ -x "$node_dir/bin/$name" ]] || fail "Missing Node tool: $name"
        if [[ ! -L "$bin/$name" ]]; then ln -s "$node_dir/bin/$name" "$bin/$name"; fi
    done
    hash -r
fi

node -e 'process.exit(Number(process.versions.node.split(".")[0]) >= 24 ? 0 : 1)' || fail 'Node.js 24+ is required'
npm --version >/dev/null || fail 'npm is required'

printf '\nHosting CLI tools available (database and web server require separate verification):\n'
composer --version --no-ansi
taskctl --version
node --version
npm --version
printf '\nAdd this to your current shell and login profile if needed:\n'
printf '%s\n' 'export PATH="$HOME/.local/bin:$PATH"'
