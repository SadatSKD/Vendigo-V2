#!/usr/bin/env bash
set -e
cd /app

# Stable APP_KEY kept in the persistent data volume (generated on first run)
KEYFILE=/data/app_key
if [ -z "$APP_KEY" ]; then
  [ -f "$KEYFILE" ] || echo "base64:$(head -c 32 /dev/urandom | base64)" > "$KEYFILE"
  export APP_KEY="$(cat "$KEYFILE")"
fi
# artisan serve does not forward the container environment, so write it to .env
: > .env
for v in APP_NAME APP_KEY APP_ENV APP_DEBUG APP_URL DB_CONNECTION DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD \
  SESSION_DRIVER QUEUE_CONNECTION CACHE_STORE BROADCAST_CONNECTION MAIL_MAILER DIRECTIONS_DRIVER PAYMENT_DRIVER \
  SHEETS_DRIVER GOOGLE_SERVICE_ACCOUNT_JSON SIMULATOR_URL SIMULATOR_KEY VENDIGO_URL REVERB_APP_ID REVERB_APP_KEY REVERB_APP_SECRET \
  REVERB_HOST REVERB_PORT REVERB_SCHEME MAPS_KEY \
  CLOUDINARY_CLOUD_NAME CLOUDINARY_API_KEY CLOUDINARY_API_SECRET \
  MAIL_SCHEME MAIL_HOST MAIL_PORT MAIL_USERNAME MAIL_PASSWORD MAIL_FROM_ADDRESS MAIL_FROM_NAME \
  MAILTRAP_API_KEY MAILTRAP_HOST MAILTRAP_SANDBOX_ID; do
  printf '%s="%s"\n' "$v" "${!v}" >> .env
done
cat >> .env <<'ENVEOF'
VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST="${REVERB_HOST}"
VITE_REVERB_PORT="${REVERB_PORT}"
VITE_REVERB_SCHEME="${REVERB_SCHEME}"
ENVEOF

echo "Waiting for MySQL..."
until php -r 'new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD"));' 2>/dev/null; do sleep 2; done

php artisan migrate --force
php artisan db:seed --force
php artisan storage:link 2>/dev/null || true

php artisan serve --host=0.0.0.0 --port=8000 &
php artisan queue:listen --tries=1 &
php artisan reverb:start --host=0.0.0.0 --port=8080 &
php -S 0.0.0.0:8001 -t simulator/public &
php artisan schedule:work &

echo "Vendigo is ready: http://localhost:8000  (simulator: http://localhost:8001)"
trap 'kill $(jobs -p) 2>/dev/null' TERM INT
wait -n
exit 1
