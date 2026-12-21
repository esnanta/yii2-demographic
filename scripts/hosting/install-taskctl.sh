#!/usr/bin/env bash
set -euo pipefail
umask 077

fail() { printf 'Error: %s\n' "$*" >&2; exit 1; }
[[ $# -eq 0 ]] || fail 'Usage: bash scripts/hosting/install-taskctl.sh'
[[ $(id -u) != 0 ]] || fail 'Run as the hosting account, not root'
home=$(cd "${HOME:?HOME must be set}" && pwd -P)
bin="$home/.local/bin"
export PATH="$bin:$PATH"

for tool in curl mktemp install sha256sum tar awk uname id mkdir rm chmod; do
    command -v "$tool" >/dev/null || fail "$tool is required"
done
[[ ! -L "$home/.local" && ! -L "$bin" ]] || fail 'Refusing symlinked installation directory'
mkdir -p "$bin"
[[ ! -L "$bin/taskctl" ]] || fail "Refusing symlink: $bin/taskctl"
[[ ! -e "$bin/taskctl" || -f "$bin/taskctl" ]] || fail "Unexpected path: $bin/taskctl"
tmp=$(mktemp -d "$bin/.install-taskctl.XXXXXX")
trap 'rm -rf -- "$tmp"' EXIT
download() {
    curl --proto '=https' --proto-redir '=https' --tlsv1.2 -fsSL --retry 2 -o "$2" "$1"
}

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
        *) fail 'Unsupported Taskctl architecture; install Taskctl manually' ;;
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

printf '%s\n' 'Add $HOME/.local/bin to PATH before running Taskctl.'
