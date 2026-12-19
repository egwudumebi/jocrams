#!/usr/bin/env bash
# Run from cPanel cron every minute to drain queued mail/notifications.
set -euo pipefail

PHP="${PHP:-php}"
if command -v /opt/alt/php83/usr/bin/php >/dev/null 2>&1; then
    PHP="/opt/alt/php83/usr/bin/php"
fi

for app in "$HOME/jocrams" "$HOME/secjournals.net"; do
    if [[ -f "$app/artisan" ]]; then
        cd "$app"
        $PHP artisan queue:work database --stop-when-empty --max-time=55 --tries=3 >> storage/logs/queue-cron.log 2>&1 || true
    fi
done
