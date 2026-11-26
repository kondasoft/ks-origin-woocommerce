#!/bin/bash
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

log_file=.dev-server.log
: > "$log_file"
printf 'KS Origin: http://localhost:8083\n'
printf 'PHP error log: %s/%s\n' "$PWD" "$log_file"

exec env PHP_CLI_SERVER_WORKERS=4 php -d cli_server.color=0 -d memory_limit=512M -d max_execution_time=120 -S 127.0.0.1:8083 -t wp wp-router.php 2> >(
    awk -v log_file="$log_file" '
        /^\[[^]]+\] 127\.0\.0\.1:[0-9]+ (Accepted|Closing)$/ { next }
        /^\[[^]]+\] 127\.0\.0\.1:[0-9]+ \[[23][0-9][0-9]\]: / { next }
        {
            print >> log_file
            fflush(log_file)
            print
            fflush()
        }
    ' >&2
)
