#!/bin/sh
set -eu

export APP_URL="${RENDER_EXTERNAL_URL:?Missing Render service URL}"
export APP_KEY="base64:${DORMFINDER_KEY:?Missing generated application key}"
: "${DB_URL:?Missing DormFinder database URL}"

# Only the web process needs to write Laravel's storage and cache directories.
su -s /bin/sh www-data -c '
    set -e
    php artisan package:discover --ansi
    php artisan config:cache
    php artisan migrate --force
    php artisan db:seed --force
    php artisan view:cache
'
exec apache2-foreground
