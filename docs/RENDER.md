# Backend on Render (free) + Neon Postgres (free)

Architecture after this setup:

```
Browser → Netlify (React frontend, https://deft-crepe-9b08b5.netlify.app)
        → Netlify proxy redirects  /api/*, /uploads/*   (netlify.toml)
        → Render free web service  (Symfony: nginx + php-fpm, one container)
        → Neon Postgres            (free, no expiry — unlike Render's 30-day free DB)
```

Everything below is a one-time, ~10-minute setup. You need two free
accounts (no credit card): **Neon** and **Render**. The code/config is
already in the repo: `render.yaml`, `backend/Dockerfile.render`,
`docker/render/` (nginx template, supervisord, entrypoint).

## Free-tier limits to expect

| Thing | Limit |
| --- | --- |
| Render free web service | 750 hours/month; **sleeps after 15 min idle**, takes ~1 min to wake (first page load after idle is slow) |
| Render filesystem | **Ephemeral** — files written at runtime (uploaded images in `public/uploads`) are lost on redeploy/restart. Database data lives in Neon and is safe. |
| Neon free Postgres | 1 GB storage per project, no expiry, no credit card |
| Mail | `MAILER_DSN=null://null` in the blueprint: verification/reset emails are discarded until you set a real SMTP DSN |
| Cron commands | `baraka:reservations:expire` / `baraka:tokens:cleanup` don't run automatically on the free plan (no cron/worker) — harmless for a demo, revisit before real launch |

## Step 1 — Create the Neon database

1. Sign up at <https://neon.tech> (GitHub login works) → **New project**,
   name it `baraka`, region closest to you.
2. Open the project → **Connect** → copy the connection string. It looks
   like `postgresql://user:password@ep-cool-…​.aws…​/neondb?sslmode=require`.
   Append `&serverVersion=<major>` (e.g. `&serverVersion=18`) to the
   string — Doctrine needs it with Neon or migrations fail with
   `Invalid platform version ""`. Keep the tab open — you'll paste this
   into Render in Step 3. (Don't commit this string anywhere.)

## Step 2 — Push this repo to GitHub

Render builds from GitHub, so the code (including `render.yaml`) must be
on `main`. If you haven't already:

```bash
git add -A && git commit -m "..." && git push
```

## Step 3 — Create the Render service (Blueprint)

1. Sign up at <https://render.com> → **New + → Blueprint**.
2. Select this repo (`mortadha20/BARAKA`) → **Apply**.
3. Render reads `render.yaml` and prompts for the `sync: false`
   variables — fill in:
   - `DATABASE_URL` → the Neon connection string from Step 1
   - `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` → leave blank unless
     you configure Google OAuth (Step 5)
   - `GOOGLE_REDIRECT_URI` → leave blank for now (Step 5)
   `APP_SECRET` is generated automatically; the rest have values in the
   blueprint, including `PUBLIC_APP_URL` (the Netlify origin) and
   `CORS_ALLOW_ORIGIN` for it.
4. Click **Apply** — the first build takes a few minutes. The entrypoint
   (`docker/render/entrypoint.sh`) runs migrations and admin provisioning
   automatically on every boot. Watch the logs until you see
   `entrypoint: starting nginx …`.
5. Note the service URL, e.g. `https://baraka-backend.onrender.com`
   (if that name was taken, Render gives a different subdomain).

## Step 4 — (Optional) Load demo data

By default the site starts **empty** (no demo accounts — production
rules). For a demo deployment only:

1. Render dashboard → your service → **Environment** →
   set `SEED_DEMO` to `1` → **Save Changes** (this redeploys).
2. The entrypoint loads the fixtures **only if the user table is empty**
   (demo accounts, password `Demo1234!`, plus catalog data) and never
   purges or duplicates on later restarts.
3. ⚠️ Anyone who knows this URL can sign in with the demo accounts.
   Use it for demos only; set `SEED_DEMO` back to `0` afterwards.

## Step 5 — (Optional) Google sign-in

1. In the backend service **Environment**, set
   `GOOGLE_REDIRECT_URI=https://<your-render-host>/api/auth/google/callback`
   (use the exact host from Step 3.5), plus the client ID/secret if you
   didn't fill them in Step 3.
2. In Google Cloud Console, add that same redirect URI, then redeploy
   if needed. `GET /api/config` should then report `googleEnabled: true`.

## Step 6 — Verify the backend, then wire Netlify

```bash
curl https://<your-render-host>/api/health    # {"status":"ok",…} (may take ~1 min to wake)
curl https://<your-render-host>/api/config
```

Then tell the assistant (or edit `netlify.toml` yourself): replace
`api.YOUR-BACKEND.example` in the two commented proxy redirects with
`<your-render-host>`, uncomment them, push, and redeploy Netlify
(`npx netlify deploy --build --prod`). Site and API are then same-origin
through Netlify, so the `SameSite=Strict` refresh/CSRF cookies work.

Verify the full stack:

```bash
curl https://deft-crepe-9b08b5.netlify.app/api/health   # now proxied to Render
```

## Updating later

- **Code**: push to `main` → Render auto-builds; Netlify auto-builds if
  the GitHub repo is connected there too (otherwise
  `npx netlify deploy --build --prod`).
- **Secrets/env**: Render dashboard → service → **Environment**.
  `DATABASE_URL` changes require a redeploy to take effect (the
  entrypoint re-runs automatically).
- **Neon**: connection string and branch management are in the Neon
  dashboard; the pooled endpoint (`-pooler` host) also works as
  `DATABASE_URL` if connections ever pile up.
