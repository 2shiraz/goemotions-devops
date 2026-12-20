#!/bin/sh
set -e

# The SQLite file lives on a Docker volume; make sure PHP-FPM can write to it.
db_dir="$(dirname "${DB_PATH:-/var/www/html/var/app.sqlite}")"
mkdir -p "$db_dir"
chown -R www-data:www-data "$db_dir"

php-fpm -D
exec nginx -g 'daemon off;'
