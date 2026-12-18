#!/bin/sh
# Runs before every Vendigo container's command.
#  1. waits until MySQL accepts connections
#  2. web container only (VENDIGO_SETUP=1): creates the tables, and loads the demo data the first time
set -e
cd /var/www/html

echo "Waiting for the database at ${DB_HOST}:${DB_PORT}..."
until php -r 'try { new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); exit(0); } catch (Throwable $e) { exit(1); }'; do
    sleep 2
done

if [ "${VENDIGO_SETUP:-0}" = "1" ]; then
    php artisan config:clear >/dev/null
    php artisan migrate --force

    USERS=$(php -r 'try { $p = new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); echo $p->query("select count(*) from users")->fetchColumn(); } catch (Throwable $e) { echo 0; }')
    if [ "$USERS" = "0" ]; then
        echo "First start: loading the demo data..."
        php artisan db:seed --force
    fi

    php artisan storage:link >/dev/null 2>&1 || true
    echo "Vendigo is ready: http://localhost:8000"
fi

exec "$@"
