#!/bin/sh
# Start of the Patternarium container. "app" (default) prepares the database and runs
# Apache; "worker" runs the queue worker (tile images); "scheduler" runs timed tasks
# (automatic backup). All share the volumes.
set -e
cd /var/www/html

# Data lives in two volumes: /var/www/html/storage/app (files) and /data (database).
mkdir -p storage/app/patterns storage/app/inbox storage/app/staging storage/app/private storage/app/public storage/app/backups \
    storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
touch "$DB_DATABASE"

# The application key is created once and kept next to the database, so sessions and
# cookies survive updates of the container.
if [ -z "$APP_KEY" ]; then
    if [ ! -s /data/app.key ]; then
        php -r 'echo "base64:".base64_encode(random_bytes(32));' > /data/app.key
    fi
    APP_KEY="$(cat /data/app.key)"
    export APP_KEY
fi

php artisan optimize --quiet

case "${1:-app}" in
    app)
        php artisan migrate --force
        exec apache2-foreground
        ;;
    worker)
        # Wait until the app container has migrated the database.
        until php artisan migrate:status --no-ansi >/dev/null 2>&1; do sleep 2; done
        exec php artisan queue:work --timeout=300 --memory=1024 --tries=3 --sleep=3
        ;;
    scheduler)
        # Timed tasks, e.g. the automatic backup (Settings → Data). Runs them itself,
        # no cron needed in the container.
        until php artisan migrate:status --no-ansi >/dev/null 2>&1; do sleep 2; done
        exec php artisan schedule:work --no-ansi
        ;;
    *)
        exec "$@"
        ;;
esac
