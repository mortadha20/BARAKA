# BARAKA

BARAKA is a Tunisian food-surplus marketplace: local businesses publish unsold-but-good baskets, customers reserve them for pickup, and the platform tracks the social and environmental impact. The brand and product are original, with French, English and Arabic interfaces.

## Stack

- Backend: Symfony 7.4, Doctrine ORM, PostgreSQL in production / SQLite for local development.
- Frontend: React 19, TypeScript, Vite 8, Tailwind CSS 4, React Query, React Router.
- Auth: opaque database-backed access token held only in browser memory, rotating httpOnly refresh cookie, CSRF cookie/header, optional Google OAuth.
- Roles: customer, approved merchant, and one exclusive primary administrator (`mortadhaboufeden17@gmail.com`).

## Quick start (local)

Requirements: PHP 8.2+, Composer 2, Node 24+, npm.

```bash
cd backend
composer install
cp .env .env.local
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
php -S 127.0.0.1:8000 -t public public/index.php
```

In another terminal:

```bash
cd frontend
npm install
npm run dev
```

Open `http://localhost:5173`. The Vite dev server proxies `/api` and `/uploads` to `http://127.0.0.1:8000`.

## Authentication and the admin account

- There is no public admin registration, hardcoded admin password, or secret grant URL.
- Copy `backend/.env` to `backend/.env.local` and fill `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` and `GOOGLE_REDIRECT_URI` with values from Google Cloud Console.
- Provision the account from the backend:

  ```bash
  cd backend
  php bin/console baraka:provision-admin
  ```

- Sign in with the verified Google identity `mortadhaboufeden17@gmail.com`. Only that exact verified email receives `ROLE_ADMIN`; every other account is stripped of administrative roles on migration and on identity verification.
- The command creates a placeholder account with an unguessable password if needed; no password is printed or stored in source.

## Demo accounts

Password for all demo accounts: `Demo1234!`

| Email | Role |
| --- | --- |
| `client@demo.baraka.tn` | Customer |
| `amel@demo.baraka.tn`, `karim@demo.baraka.tn`, `sonia@demo.baraka.tn` | Approved merchants |
| `nabil@demo.baraka.tn` | Pending merchant |

The demo panel is only rendered in Vite development builds. All demo content is labelled as demonstration data. Payment is cash-on-pickup or a clearly marked sandbox card adapter; no real gateway credentials are required.

## Tests and quality checks

```bash
cd backend
php vendor/bin/phpunit
php bin/console doctrine:schema:validate --skip-sync
php bin/console lint:container

cd ../frontend
npm test
npm run lint
npm run build
```

## Docker

See `docs/DEPLOYMENT.md`. Docker requires `APP_SECRET`, `POSTGRES_PASSWORD`, `MAILER_DSN`, `PUBLIC_APP_URL`, `CORS_ALLOW_ORIGIN` and `GOOGLE_REDIRECT_URI` in the environment; no secret values are committed.

## Documentation

- `docs/API.md` — endpoint map and authentication contract.
- `docs/DATABASE.md` — local vs production database workflow.
- `docs/SECURITY.md` — authorization, validation, uploads, OAuth and payment boundaries.
- `docs/DEPLOYMENT.md` — Docker Compose deployment and operations.

## Main directories

- `backend/src/Controller` — public, auth, customer, merchant and admin API controllers.
- `backend/src/DTO`, `backend/src/Entity`, `backend/src/Enum` — validated API input and domain model.
- `backend/src/Service` — reservation, payment, basket, token, Google OAuth, mail and audit services.
- `backend/src/DataFixtures` — demonstration dataset; no admin fixture.
- `backend/migrations` — portable schema migrations.
- `frontend/src/api` — typed API client and endpoint map.
- `frontend/src/components`, `frontend/src/pages` — shared UI and route pages.
- `frontend/src/i18n` — FR/EN/AR dictionaries and RTL-aware context.
- `frontend/public/images`, `frontend/public/brand` — local original demo imagery and brand assets.
