#!/bin/sh
# Render free-tier entrypoint: nginx config (PORT), cache, migrations,
# optional demo seed, admin provisioning, then nginx + php-fpm.
# Runs on every deploy/restart; every step below is idempotent.
set -eu

cd /var/www/html

# --- nginx: Render sets $PORT (default 10000 on this image) --------------
PORT="${PORT:-10000}"
export PORT
# The template is a complete nginx.conf (events + http + server); write it
# over the distro default instead of dropping a fragment into conf.d.
envsubst '${PORT}' \
    < /etc/nginx/templates/default.conf.template \
    > /etc/nginx/nginx.conf
nginx -t

mkdir -p var/cache var/log public/uploads
chown -R www-data:www-data var public/uploads || true

# --- Symfony cache (prod) ---------------------------------------------------
php bin/console cache:clear --env=prod --no-interaction || true

# --- Migrations (Neon Postgres; retries while a free DB wakes) -------------
echo "entrypoint: running migrations…"
attempt=0
until php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration --env=prod; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 5 ]; then
        echo "entrypoint: migrations failed after ${attempt} attempts" >&2
        exit 1
    fi
    echo "entrypoint: database not ready yet, retrying in 5s (attempt ${attempt})…"
    sleep 5
done

# --- Optional demo seed -------------------------------------------------------
# Only when SEED_DEMO=1 AND the user table is still empty, so restarts and
# redeploys never duplicate or purge data. NEVER enable this for a real
# production launch: the fixtures create publicly-known demo accounts
# (password Demo1234!). See docs/RENDER.md.
if [ "${SEED_DEMO:-0}" = "1" ]; then
    user_count="$(php bin/console dbal:run-sql 'SELECT COUNT(*) FROM "user"' --env=prod 2>/dev/null | grep -oE '[0-9]+' | head -n 1 || true)"
    if [ "${user_count:-1}" = "0" ]; then
        echo "entrypoint: SEED_DEMO=1 and empty database — loading demo fixtures…"
        # FixturesBundle is registered for dev/test only (config/bundles.php),
        # so run the loader with APP_ENV=dev. Real environment variables
        # (DATABASE_URL, APP_SECRET, …) still win over .env files, so this
        # seeds the production (Neon) database. --append: never purge.
        APP_ENV=dev php bin/console doctrine:fixtures:load --no-interaction --append --env=dev
    else
        echo "entrypoint: SEED_DEMO=1 but database already has ${user_count} user(s) — skipping seed."
    fi
fi

# --- Admin provisioning (idempotent) -----------------------------------------
# Creates the placeholder account for the primary admin email if missing;
# the admin role itself is only granted after a verified Google sign-in
# with that exact email (see src/Command/CreateAdminCommand.php).
php bin/console baraka:provision-admin \
    --email="${PRIMARY_ADMIN_EMAIL:-mortadhaboufeden17@gmail.com}" \
    --no-interaction --env=prod || true

echo "entrypoint: starting nginx (port ${PORT}) + php-fpm…"
exec supervisord -c /etc/supervisord.conf
