#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "$0")/.."
[[ $(git branch --show-current) == Mehbub-Final && -n "$CODESPACE_NAME" ]] || { echo "Use your Mehbub-Final Codespace."; exit 1; }
R=/workspaces/.vendigo-final
mkdir -p "$R"
chmod 700 "$R"
if [[ ! -e "$R/db.env" ]]; then
    [[ ! -e .env ]] || { echo 'Existing .env detected. Use a fresh M3 Codespace.'; exit 1; }
    (umask 077; printf 'MYSQL_RANDOM_ROOT_PASSWORD=yes\nMYSQL_DATABASE=vendigo_final\nMYSQL_USER=m3\nMYSQL_PASSWORD=%s\n' "$(openssl rand -hex 24)" > "$R/db.env")
fi
source "$R/db.env"
if ! docker run --pull=never --rm vendigo-m3-php php -v >/dev/null 2>&1; then
    if [[ ! -s "$R/php.tar" ]]; then
        B=m3builder-$(date +%s)
        docker buildx create --driver docker-container --name "$B"
        docker buildx build --builder "$B" -t vendigo-m3-php --output "type=docker,dest=$R/php.tmp" - <<'DOCKER'
FROM php:8.4-cli
RUN apt-get update && apt-get install -y git unzip libzip-dev libicu-dev libonig-dev && docker-php-ext-install -j2 zip intl bcmath pdo_mysql mbstring
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
DOCKER
        mv "$R/php.tmp" "$R/php.tar"
        docker buildx rm "$B" || true
    fi
    docker load -i "$R/php.tar"
fi
V=vendigo-final-data
if [[ -e "$R/seeded" ]]; then docker volume inspect "$V" >/dev/null; fi
DB=$(docker ps -q --filter "volume=$V")
if [[ -z "$DB" ]]; then
    printf '%s\n' "CREATE DATABASE IF NOT EXISTS vendigo_final_test; GRANT ALL ON vendigo_final_test.* TO 'm3'@'%';" > "$R/init.sql"
    chmod 644 "$R/init.sql"
    DB=$(docker run -d --env-file "$R/db.env" -v "$V:/var/lib/mysql" -v "$R/init.sql:/docker-entrypoint-initdb.d/test.sql:ro" mysql:8.0)
fi
for i in {1..90}; do
    if docker exec "$DB" sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -h127.0.0.1 -um3 vendigo_final -e "SELECT 1"' >/dev/null 2>&1; then break; fi
    if [[ $i == 90 ]]; then echo "MySQL did not become ready"; exit 1; fi
    sleep 2
done
IP=$(docker inspect -f '{{.NetworkSettings.Networks.bridge.IPAddress}}' "$DB")
[[ -n "$IP" ]]
host="$CODESPACE_NAME-8010.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN:-app.github.dev}"
if [[ ! -f .env ]]; then
    (umask 077; cp .env.example .env)
    sed -i -e 's/^DB_DATABASE=.*/DB_DATABASE=vendigo_final/' -e 's/^DB_USERNAME=.*/DB_USERNAME=m3/' -e "s/^DB_PASSWORD=.*/DB_PASSWORD=$MYSQL_PASSWORD/" -e 's/^BROADCAST_CONNECTION=.*/BROADCAST_CONNECTION=log/' -e 's/^QUEUE_CONNECTION=.*/QUEUE_CONNECTION=sync/' -e 's/^MAIL_MAILER=.*/MAIL_MAILER=log/' .env
fi
grep -qx 'DB_DATABASE=vendigo_final' .env || exit 1
sed -i -e "s/^DB_HOST=.*/DB_HOST=$IP/" -e '/^ASSET_URL=/d' -e "s|^APP_URL=.*|APP_URL=https://$host|" .env
printf '\nASSET_URL=https://%s\n' "$host" >> .env
run_m3() {
    docker run --rm --network host -u "$(id -u):$(id -g)" -e HOME=/tmp -v "$PWD:/app" -w /app vendigo-m3-php "$@"
}
if [[ ! -e vendor/autoload.php || ! -f "$R/composer-ok" ]]; then
    run_m3 composer install --no-interaction --prefer-dist --no-progress
    touch "$R/composer-ok"
fi
run_m3 php artisan config:clear
if grep -qx 'APP_KEY=' .env; then run_m3 php artisan key:generate; fi
run_m3 php artisan migrate --no-interaction
if [[ ! -e "$R/seeded" ]]; then
    run_m3 php artisan db:seed --no-interaction
    touch "$R/seeded"
fi
if [[ ! -f public/build/manifest.json ]]; then npm ci && npm run build; fi
test -s public/build/manifest.json
if [[ "${1:-}" == "check" ]]; then
    docker run --rm --network host -u "$(id -u):$(id -g)" -e APP_ENV=testing -e DB_DATABASE=vendigo_final_test -v "$PWD:/app" -w /app vendigo-m3-php php vendor/bin/pest tests/Feature/Stock tests/Feature/Restock tests/Feature/Machines/OfflineDetectionTest.php tests/Feature/Analytics tests/Feature/Notifications
    exit
fi
if [[ "${1:-}" == "offline" ]]; then run_m3 php artisan machines:detect-offline; exit; fi
echo "Open port 8010: https://$host"
run_m3 php -S 0.0.0.0:8010 -t public scripts/m3-router.php
