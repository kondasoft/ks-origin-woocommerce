#!/bin/sh
set -e

cd "$(dirname "$0")"
platform_dir=../../local-platforms

if ! nc -z 127.0.0.1 3307 2>/dev/null; then
    "$platform_dir/start.sh"
    if ! nc -z 127.0.0.1 3307 2>/dev/null; then
        printf '%s\n' 'MySQL did not start on 127.0.0.1:3307.' >&2
        exit 1
    fi
fi

exec php -S 127.0.0.1:8083 -t wp wp-router.php
