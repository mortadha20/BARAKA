# Deploying the frontend on Netlify

> **Scope:** Netlify hosts static sites and serverless functions only. It
> cannot run the Symfony/PHP-FPM backend or PostgreSQL. This guide deploys
> the React frontend (`frontend/`) to Netlify; the backend must be hosted
> elsewhere (the existing `docker-compose.yml` on a VPS, or Render/Fly.io/
> Railway) and wired to Netlify as described in
> [Wiring the backend](#wiring-the-backend-api--uploads) below.
> Until that wiring is done, pages render but `/api` calls fail (no data,
> no login).

Configuration lives in `netlify.toml` at the repo root:

- `base = "frontend"`, `command = "npm run build"`, `publish = "dist"`
- Node 24, SPA fallback (`/* → /index.html`), and the same security
  headers / CSP as `docker/nginx.conf`.

## Option A — Netlify CLI (manual deploy from this machine)

```bash
npx netlify login          # opens the browser; approve access once
npx netlify deploy --build --prod   # builds frontend/ and publishes it
```

`netlify deploy --build` runs the `netlify.toml` build, so no dashboard
settings are needed. It prints the live URL (e.g.
`https://baraka-…​.netlify.app`); rename it any time with:

> **Local CLI quirk:** on this machine `netlify deploy --build --prod`
> from the repo root can fail with `The deploy directory "…\dist" has
> not been found` (the local CLI resolves `publish` from the root
> instead of the `frontend` base). Workaround that works:
>
> ```bash
> cd frontend && npm run build && cd ..
> npx netlify deploy --dir=frontend/dist --prod
> ```
>
> This applies the same `netlify.toml` redirects/headers. The live site
> is currently `https://barkatn.netlify.app`, proxied to the Render
> backend `https://baraka-backend-gini.onrender.com` (see
> `docs/RENDER.md`).

```bash
npx netlify sites:update --name baraka   # optional, if the name is free
```

Preview (non-production) deploys: `npx netlify deploy --build` without
`--prod`.

## Option B — Connect the GitHub repo (recommended for ongoing updates)

1. Netlify dashboard → **Add new site → Import an existing project →
   GitHub** → select `mortadha20/BARAKA`.
2. Build settings are read from `netlify.toml` automatically (base
   directory `frontend`, publish directory `dist`). Deploy.
3. Every push to `main` then redeploys automatically; pull requests get
   preview deployments. Note: uncommitted local changes are **not**
   deployed by this path — commit first.

## Option C — Drag-and-drop

In the Netlify dashboard, **Sites → drag the `frontend/dist` folder**
(after `npm run build` in `frontend/`) onto the deploy area. Manual
deploys do not auto-rebuild; rebuild and re-drag for each update. The
`frontend/public/_redirects` SPA fallback is copied into `dist/`
automatically for this path.

## Wiring the backend (`/api` + `/uploads`)

> **Recommended free backend:** Render (free web service) + Neon Postgres
> (free, no expiry) — full step-by-step in [`docs/RENDER.md`](RENDER.md).
> Once the backend is live, fill in its host in the proxy redirects below.

The frontend calls same-origin relative paths (`/api/…`, `/uploads/…`)
and relies on `SameSite=Strict` httpOnly refresh + CSRF cookies, so
*rather than* exposing the backend cross-origin, proxy it through
Netlify:

1. Deploy the backend (see `docs/DEPLOYMENT.md`) and note its public
   origin, e.g. `https://api.baraka.example` — it must be reachable over
   HTTPS and must already allow this site's origin where needed.
2. In `netlify.toml`, uncomment the two proxy redirects and replace
   `api.YOUR-BACKEND.example` with the real backend host for both
   `/api/*` and `/uploads/*`. Commit/push (or redeploy).
3. On the backend set, to this site's final Netlify origin:
   - `PUBLIC_APP_URL=https://<your-site>.netlify.app`
   - `CORS_ALLOW_ORIGIN=^https://<your-site>\.netlify\.app$`
   - `COOKIE_SECURE=1`, `APP_ENV=prod`
   - `GOOGLE_REDIRECT_URI=https://<backend-origin>/api/auth/google/callback`
     (this stays on the backend origin; the browser is proxied, so OAuth
     start/exchange still pass through `/api`).
   Then run migrations + `baraka:provision-admin` on the backend.
4. Verify: `https://<your-site>.netlify.app/api/health` and
   `/api/config` should return the backend's JSON through Netlify.

> Uploads (`/uploads`) are served from the backend's persistent volume
> via the proxy. Do not move them into Netlify — its filesystem is
> ephemeral/read-only at runtime.

## Custom domain

Netlify dashboard → Site settings → **Domain management → Add custom
domain**, then point the DNS record at Netlify per its instructions.
Afterwards update `PUBLIC_APP_URL` / `CORS_ALLOW_ORIGIN` on the backend
to the custom domain and add it to Google Cloud Console if OAuth is used.
