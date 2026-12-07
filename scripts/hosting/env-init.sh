#!/usr/bin/env bash
set -euo pipefail
umask 077

# Initialize the hosting environment without replacing an existing configuration.
cd "$(dirname -- "${BASH_SOURCE[0]}")/../.."
if [[ -L .env || ( -e .env && ! -f .env ) ]]; then
    printf 'Error: .env must be a regular file, not a symlink or special file.\n' >&2
    exit 1
fi
if [[ -f .env ]]; then
    printf 'Existing .env preserved.\n'
    exit 0
fi
[[ -f .env.dist && ! -L .env.dist && -r .env.dist ]] || {
    printf 'Error: missing readable .env.dist template.\n' >&2
    exit 1
}
# noclobber prevents replacing an environment created by another process.
(set -o noclobber; cat .env.dist > .env)
printf 'Created .env. Edit the hosting settings before installation.\n'
