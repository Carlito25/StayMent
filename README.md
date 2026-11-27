# Staycation Reservation System

Multi-tenant (database-per-tenant) reservation system: Laravel API + Vue 3 / Nuxt UI frontend + PostgreSQL, run with Docker.
Built from `docs/DEVELOPMENT_GUIDE.md`.

## Quick start

```bash
cp .env.example .env
# set DB_PASSWORD and APP_KEY (command is in .env.example)
docker compose up --build -d

# create your first business (provisions its own database + admin login)
docker compose exec app php artisan tenant:create "Sunset Haven" --admin-password=change-me-now
```

Open http://localhost:8080 → choose the business → **Admin login** or **Book a stay**.
Add rates under Admin → Rates so guests have something to pick on the form.

## Layout

| Path | What it is |
|---|---|
| `backend-overlay/` | All custom Laravel code. `scripts/install-backend.sh` creates a fresh Laravel + Sanctum app and copies this on top (the Docker build does this for you). |
| `frontend/` | Vue 3 + Vite + Nuxt UI app |
| `docker/`, `docker-compose.yml` | `db` (PostgreSQL), `app` (php-fpm), `web` (nginx: SPA + `/api` → php-fpm) |
| `docs/DEVELOPMENT_GUIDE.md` | Source-of-truth spec |

## How multi-tenancy works

- Landlord DB holds `business_name` (migrations in `database/migrations/landlord`).
- Each tenant has its own database named by `conn_name` (migrations in `database/migrations/tenant`, including Sanctum tokens and `users`).
- Every tenant request sends `X-Tenant: <slug>`. `ResolveTenant` middleware looks it up, builds the connection at runtime and switches the default connection. It runs before `auth:sanctum`.
- `conn_name` and `org_key` are hidden from all API output. `org_key` is a random token.
- New tenant migrations: add a file under `database/migrations/tenant`, then `php artisan tenant:migrate`. (Also runs on container start.)

## API summary

Public: `GET /api/tenants`, `GET /api/tenants/{slug}`, then with `X-Tenant`: `GET /rates`, `POST /reservations`, `POST /login`.
Admin (Bearer token): `/me`, `/logout`, `/dashboard?month=YYYY-MM`, `/reservations` (+ `/addons`), `/rates`, `/expenses`, `/fix-expenses`.

## Decisions made on the guide's open questions

- **`reservation_guests`**: normalized now; the public form submits `guests[]`.
- **`stancl/tenancy`**: not used. A ~60-line custom `TenantManager` + middleware covers the guide's `conn_name` design with no package coupling. Revisit if you need per-tenant queues/cache/storage.
- **`fix_expenses` rounding**: stored as entered; monthly equivalents are rounded to 2 decimals per item, then summed. Factors: weekly ×52/12, bi-weekly ×26/12, monthly ×1, quarterly ÷3, yearly ÷12.

## Assumptions to confirm

- A fixed expense counts in a month if `created_at <= month end` and (`deleted_at` is null or after month end). The guide only states the `deleted_at` rule; the `created_at` bound is implied.
- Dashboard income = `total_amount_paid` of non-cancelled reservations checking in that month + their add-ons.
- Guests can't set `status` or the SD/GAF/passcode flags; those are admin-only.
- No double-booking check yet (the guide doesn't say whether there's one unit or several).
- Not yet built: admin UI for reservation details, parking, and add-ons (API endpoints exist), and file upload for logos (store URLs for now).
- This was written without running it: first `docker compose up --build` is the real test.
