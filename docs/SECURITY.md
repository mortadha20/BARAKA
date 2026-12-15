# Security model

## Authentication and roles

- Access tokens are opaque random values, stored hashed server-side, short-lived, and kept only in browser memory. No token or user object is persisted in `localStorage`.
- Refresh tokens rotate on every use, are stored hashed with a client fingerprint, and are delivered as `refresh_token` httpOnly `SameSite=Strict` cookies scoped to `/api/auth`. Reuse or client mismatch revokes the whole token family.
- `POST /api/auth/refresh` and cookie-only `POST /api/auth/logout` require `X-CSRF-Token` to match the readable `baraka_csrf` cookie.
- Passwords are hashed by Symfony's password hasher. Authentication failures use a generic message and constant-time dummy hashing when the account does not exist.
- Passwords additionally pass a shared policy (`App\Security\PasswordPolicy`): common passwords and passwords containing the account's email local-part are rejected on registration, reset and change; the new password must differ from the current one. Suspended accounts cannot verify email, reset their password, or refresh tokens, and suspending a user, changing roles, or rejecting/suspending a merchant revokes all of that user's tokens immediately.
- Expired or long-revoked access/refresh tokens and OAuth exchange codes are purged on login (`TokenService::purgeExpiredForUser`) and in bulk via the scheduled `baraka:tokens:cleanup` console command.
- Role hierarchy: `ROLE_ADMIN` > `ROLE_MERCHANT` > `ROLE_USER`. The legacy `ROLE_SUPER_ADMIN` alias is stripped from stored roles.
- Exactly one verified identity can hold `ROLE_ADMIN`: `PRIMARY_ADMIN_EMAIL` (`mortadhaboufeden17@gmail.com` by default). `AdminProvisioner` is the only code allowed to grant it. There is no public admin registration, hardcoded password, demo admin, or secret grant URL.
- Admin APIs refuse to modify the primary administrator and refuse privileged roles from client payloads. The latest migration demotes all other admins.
- Merchant management routes require an approved merchant profile, not just the merchant role.
- Admin routes are enforced server-side by Symfony access controls and per-controller checks. Frontend route guards only improve UX.

## Google OAuth

- The backend owns the entire Authorization Code + PKCE flow. The frontend only opens the returned Google URL and posts the one-time backend exchange code.
- State, nonce and PKCE verifier are stored in a signed, short-lived cookie; state is compared with `hash_equals`.
- ID tokens are verified on the backend: RS256 with Google JWKS, issuer, audience, authorized party, expiry, issue time, nonce and `email_verified`.
- Google accounts are linked by `sub`; an existing email is only linked when the Google identity matches or is not already bound elsewhere. Linking to a pre-existing *unverified* password account neutralizes it first (random password, outstanding verification/reset tokens cleared, sessions revoked) so a pre-hijacked account cannot be taken over.
- The frontend session exchange code is hashed, single-use and expires after two minutes.
- Google credentials are environment-only. When they are absent, `/api/config` reports `googleEnabled: false` and the OAuth endpoints fail closed.

## Input validation and output

- All writes go through DTOs with Symfony Validator constraints; controller code does not trust raw request payloads. `AbstractRequest::fromArray()` also enforces declared PHP types (a string `"true"` is not accepted for a `bool`, etc.) before validation.
- `/api/auth/*` and `/api/admin/*` responses are marked `no-store` so authenticated payloads are never cached by intermediaries.
- Responses are serialized with explicit groups, limiting accidental field exposure.
- Query filters for marketplace and admin endpoints are validated before being passed to Doctrine query builders.
- Errors return controlled, non-enumerating messages and field violations without stack traces in production.
- API responses set a restrictive CSP, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Cross-Origin-Resource-Policy` and `Permissions-Policy`; HTTPS production responses add HSTS preload.
- Endpoint-specific rate limits cover login, registration, reset, verification, refresh, admin writes, uploads and general auth traffic, with `Retry-After` on 429 responses. Auth endpoints that key on email are *also* limited per client IP, so password spraying across many distinct emails from one address is throttled; Google OAuth start/callback, reviews, reservation creation/cancellation, merchant registration and payment webhooks have their own limits.

## Uploads

- Uploads are validated for MIME type and size before being moved, and the original extension must match the detected MIME type (`getimagesize` result must agree with the declared MIME). Empty files are rejected.
- Stored filenames are generated server-side; original client filenames are never used as paths, and uploads are restricted to the `baskets` and `businesses` directories.
- Image paths referenced through merchant APIs must match `/uploads/<path>.(jpg|jpeg|png|webp)` with no `..`; arbitrary local paths, query strings and other extensions (e.g. `.svg`) are rejected (`UploadService::assertSafeImagePath`). The frontend likewise refuses `..` and protocol-relative (`//…`) image URLs.
- Uploaded files are served from a separate path with a sandbox CSP and should be scanned in production according to your hosting policy.

## Payments

- Accepted methods are `CASH_ON_PICKUP` and a clearly labelled `SANDBOX_CARD`.
- No real card data is stored or transmitted by this repository.
- Webhook handlers verify gateway signatures before changing payment state; a real gateway must be configured with its own credentials and signature secret. Rejected and processed webhooks are audit-logged, a payload `amount` must match the stored payment amount, delivery of the current status is an idempotent no-op, and forbidden transitions (e.g. `PAID → FAILED`, anything out of `REFUNDED`) are rejected.
- The `baraka:payment:sandbox-confirm` console command refuses to run in the `prod` environment.
- Reservation totals are recomputed server-side from basket prices; client-provided amounts are ignored.

## Operational requirements

- Keep `APP_SECRET`, database, mailer and Google credentials in the environment/secret manager.
- Enable HTTPS at the edge; production cookies are marked Secure and HSTS is enabled.
- Restrict CORS to known frontend origins and set `TRUSTED_PROXIES` to the real reverse proxy.
- Keep production `APP_DEBUG=0`, rotate tokens after incidents, and monitor `AuditLog` and `auth.*` events in the admin dashboard.
- Do not load demo fixtures or expose the development demo panel in production.
