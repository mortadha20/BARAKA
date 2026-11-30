# API

Base path: `/api`. All responses are JSON. Request bodies and responses use the same domain vocabulary as `frontend/src/types.ts`.

## Authentication

1. `POST /api/auth/login` returns `{ accessToken, expiresAt, user }`.
2. Send `Authorization: Bearer <accessToken>` on protected routes. The access token is opaque, database-backed, short-lived, and kept in browser memory only.
3. The refresh token is an httpOnly cookie scoped to `/api/auth`. `POST /api/auth/refresh` rotates it and returns a new access token.
4. `POST /api/auth/refresh` and cookie-only `POST /api/auth/logout` require `X-CSRF-Token`, matched against the readable `baraka_csrf` cookie.
5. `POST /api/auth/logout` revokes the refresh-token family and clears both cookies.
6. A browser may also authenticate with Google (see below). No frontend code ever receives a Google access token or ID token.

Other auth endpoints:

- `POST /api/auth/register`, `/verify-email`, `/resend-verification`
- `GET|PATCH /api/auth/me`, `POST /api/auth/change-password`
- `POST /api/auth/forgot-password`, `/reset-password`

Error format: `{ message, violations?, error? }` with an appropriate HTTP status. Rate-limited responses include `Retry-After`.

## Google OAuth

- `GET /api/auth/google/start` — creates a signed, short-lived state cookie with state, nonce and PKCE verifier, then returns `{ authorizationUrl }`. Add `?link=1` with a bearer token to link an existing account.
- `GET /api/auth/google/callback` — backend-only callback. It exchanges the code at Google, verifies the signed ID token (RS256/JWKS, issuer, audience, nonce, expiry and `email_verified`), then redirects to the frontend with a one-time exchange code.
- `POST /api/auth/google/exchange` — accepts `{ code }` and returns `{ accessToken, expiresAt, user }` plus session cookies. The exchange code is single-use and expires after two minutes.
- `GET /api/config` exposes `googleEnabled` so the UI only shows Google sign-in when credentials are configured.

## Public

- `GET /api/health`, `GET /api/config`
- `GET /api/catalog/categories`, `/governorates`, `/cities`, `GET /api/impact`
- `GET /api/baskets` with `q`, `category`, `city`, `minPrice`, `maxPrice`, `minDiscount`, `sort`, `page`, `limit`
- `GET /api/baskets/{id}`
- `GET /api/businesses` with `q`, `category`, `city`, `page`, `limit`
- `GET /api/businesses/{id}`, `GET /api/businesses/{id}/reviews`
- `POST /api/contact`, `POST /api/newsletter`
- `POST /api/payments/webhook/{gateway}` for sandbox gateway callbacks

## Customer (`ROLE_USER`)

- `POST /api/reservations`, `GET /api/me/reservations`, `GET /api/reservations/{reference}`, `POST /api/reservations/{reference}/cancel`
- `GET|POST|DELETE /api/me/favorites[/{id}]`
- `GET /api/me/notifications`, `PATCH /api/me/notifications/{id}/read`
- `GET|POST|DELETE /api/me/addresses[/{id}]`
- `POST /api/businesses/{id}/reviews`

## Merchant (`ROLE_MERCHANT`, approved only for management)

- `GET /api/merchant/me`, `POST /api/merchant/register`
- `GET|POST /api/merchant/businesses`, `PATCH /api/merchant/businesses/{id}`
- `GET|POST /api/merchant/baskets`, `PATCH|DELETE /api/merchant/baskets/{id}`
- `GET /api/merchant/reservations`, `POST /api/merchant/reservations/{id}/ready`, `POST /api/merchant/reservations/{id}/complete`
- `GET /api/merchant/stats`
- `POST /api/uploads`

## Admin (`ROLE_ADMIN` only)

- `GET /api/admin/overview`
- `GET /api/admin/users` with `q`, `status`, `role`, `page`, `limit`
- `GET /api/admin/audit-logs` with `action`, `page`, `limit`
- `GET /api/admin/auth-events` with `page`, `limit`
- `GET /api/admin/merchants|businesses|baskets|reservations|payments|reviews|messages`
- `PATCH /api/admin/users/{id}`, `POST /api/admin/merchants/{id}/review`
- `PATCH /api/admin/businesses/{id}`, `/baskets/{id}`, `/reviews/{id}`, `/messages/{id}`
- `GET|POST /api/admin/categories`, `PATCH|DELETE /api/admin/categories/{id}`
- `GET|POST /api/admin/governorates`, `/cities`
- `GET|POST /api/admin/impact`

Paginated endpoints return:

```json
{
  "items": [],
  "total": 0,
  "page": 1,
  "limit": 20,
  "pages": 1
}
```

The primary administrator is protected: admin APIs cannot suspend it or assign/remove privileged roles. Privileged roles are never accepted from an HTTP client.

## Money and time

- Monetary values in the API are integer millimes (1 TND = 1,000 millimes); the frontend displays TND with up to three decimal places and converts merchant-entered TND values to millimes.
- Basket search matches the listed product title, item description, or partner name. The `city` filter uses the partner business's city, and unavailable or expired baskets are excluded.
- Merchant basket offers require a nonblank item description and a reduced price strictly below the regular price.
- Reservations are cash-at-pickup only. Creating one requires the signed-in customer's name, city, and phone; the merchant reservations API includes those contact details for the relevant merchant.
- Timestamps are ISO 8601. Pickup windows are stored in `Africa/Tunis` for business rules.
