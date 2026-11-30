# Deployment

## Docker Compose

The repository contains:

- `backend/Dockerfile` — PHP 8.4 FPM with PostgreSQL, intl, zip and opcache extensions.
- `frontend/Dockerfile` — React production build served by nginx.
- `docker/nginx.conf` — SPA fallback, `/api` FastCGI routing, `/uploads` serving, security headers and CSP.
- `docker-compose.yml` — PostgreSQL, PHP-FPM and nginx services.

Prepare secrets and public origins in your shell or deployment secret store:

```bash
export APP_SECRET="replace-with-a-long-random-value"
export POSTGRES_PASSWORD="replace-with-a-long-random-value"
export MAILER_DSN="smtps://user:password@smtp.example.com:465"
export PUBLIC_APP_URL="https://frontend-origin"
export CORS_ALLOW_ORIGIN="^https://frontend-origin$"
export GOOGLE_CLIENT_ID="your-google-client-id"
export GOOGLE_CLIENT_SECRET="your-google-client-secret"
export GOOGLE_REDIRECT_URI="https://api-origin/api/auth/google/callback"
```

`PRIMARY_ADMIN_EMAIL` defaults to `mortadhaboufeden17@gmail.com`; override it only to change the sole administrator identity deliberately. `TRUSTED_PROXIES` defaults to the Docker private network.

Then:

```bash
docker compose build
docker compose up -d
docker compose exec php php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
docker compose exec php php bin/console doctrine:schema:validate --skip-sync
docker compose exec php php bin/console cache:clear --env=prod
docker compose exec php php bin/console baraka:provision-admin
```

The app is available on port `8080` by default (`WEB_PORT` overrides it). After provisioning, sign in with the verified Google account for the primary email to grant the admin role.

## Google Cloud Console

1. Create an OAuth client of type **Web application**.
2. Add `${GOOGLE_REDIRECT_URI}` to **Authorized redirect URIs**.
3. Copy the client ID and secret into `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET`; never commit them.
4. Confirm the OAuth consent screen publishes the `email`, `profile` and `openid` scopes for the administrator account.
5. `GET /api/config` should return `googleEnabled: true` after deployment.

## TLS and edge

Terminate TLS in your reverse proxy or load balancer and forward to the nginx container. `docker-compose.yml` sets `COOKIE_SECURE=1` and trusts the Docker proxy network so Symfony sees HTTPS correctly.

The shipped `docker/nginx.conf` sends HSTS and a strict CSP. Do not expose it over plain HTTP; for local HTTP-only testing, use a local override without the HSTS header. Update `CORS_ALLOW_ORIGIN` to the exact public frontend origin.

## Persistent data

- `pg_data` holds PostgreSQL data.
- `uploads` is shared read-only with nginx and writable by PHP-FPM.
- Back up both volumes; test restore procedures before go-live.

## Health and verification

```bash
curl http://localhost:8080/api/health
curl http://localhost:8080/api/config
docker compose logs -f php nginx db
docker compose exec php php bin/console about
```

Deployments should fail closed if migrations fail. Never run fixtures in production, and never expose demo accounts there.

## Environments and secrets

- `APP_ENV=prod`, `APP_DEBUG=0`.
- `DATABASE_URL` is injected by Compose from `POSTGRES_*`.
- Required secrets/origins: `APP_SECRET`, `POSTGRES_PASSWORD`, `MAILER_DSN`, `PUBLIC_APP_URL`, `CORS_ALLOW_ORIGIN`, `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`.
- No secret values are committed; generate unique values per environment.
- Use a real mailer DSN for verification/reset emails and a real payment gateway adapter only with validated credentials and signature verification.
