# Database

## Local development

The checked-in `backend/.env` uses SQLite:

```dotenv
DATABASE_URL="sqlite:///%kernel.project_dir%/var/data_%kernel.environment%.db"
```

SQLite is convenient for smoke tests and fixtures. `doctrine:database:create` and `doctrine:database:drop` are not supported by the SQLite platform; the file is created lazily by the first write. Run:

```bash
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
php bin/console doctrine:schema:validate --skip-sync
```

Use `--skip-sync` locally because SQLite quoting/foreign-key differences can produce a false schema diff. Mapping validation still runs. Reloading fixtures is destructive and should only happen in development/demo environments.

## Production

Use PostgreSQL 16+. The initial migration is portable: it detects the platform and rewrites SQLite-specific DDL to PostgreSQL equivalents (`SERIAL`, `TEXT`, `TIMESTAMP(0) WITHOUT TIME ZONE`).

Set a real DSN through the environment, never by committing it:

```dotenv
DATABASE_URL="postgresql://USER:PASSWORD@HOST:5432/baraka?serverVersion=16&charset=utf8"
```

Deployment sequence:

```bash
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
php bin/console doctrine:schema:validate --skip-sync
php bin/console cache:clear --env=prod
```

Do not load `AppFixtures` in production. All seeded records are explicitly demonstration data and the impact endpoint reports `isDemo: true`.

## Authentication-related schema

`Version20261129210000` adds:

- `user.google_sub`, unique, for a verified Google identity.
- `refresh_token.client_hash`, used to detect refresh-token theft and revoke the family.
- `idx_audit_action`, for filtered audit/auth-event queries.
- `oauth_exchange_code`, a short-lived single-use bridge from the backend OAuth callback to the frontend session exchange.

Its `postUp()` step removes `ROLE_ADMIN` and legacy `ROLE_SUPER_ADMIN` from every account except the exact `PRIMARY_ADMIN_EMAIL`. This makes the exclusivity rule true even for pre-existing data.

## Provisioning the administrator

Configure Google OAuth, run the command, then complete sign-in with the verified Google identity:

```bash
php bin/console baraka:provision-admin
```

The command only accepts `PRIMARY_ADMIN_EMAIL`. If no user exists it creates a placeholder with an unguessable password and no printed secret. The role is granted only when the account is verified, which happens after a successful Google sign-in with a verified `email_verified` claim. The event is recorded as `admin.provisioned`.

## Data model highlights

- `Business` belongs to a `Category` and `City`; a city belongs to a `Governorate`.
- `Basket` belongs to a business, has pickup windows, optional `PickupSlot`s and images.
- `Reservation` references a basket and optionally a slot; it owns a unique reference and pickup code.
- `Payment`, `Notification`, `Review`, `Address`, `ContactMessage`, `NewsletterSubscription`, `Impact` and `AuditLog` support the surrounding workflows.
- `AccessToken`, `RefreshToken` and `OAuthExchangeCode` store only hashes of random tokens.
- Enum-backed statuses prevent invalid transitions at the domain boundary.

## Backups

Back up PostgreSQL with `pg_dump` on a schedule and test restores regularly. Uploaded images live in the shared `uploads` Docker volume and need a separate backup. Audit logs are part of the security record and should be retained according to your policy.
