# Staycation Reservation System — Development Guide

This file is the source of truth for building this system. Reference it at the start of any development session.

## 1. Project Overview

A multi-tenant web application for staycation rental businesses. Each business ("tenant") gets its own isolated database and branded login/reservation experience under one shared codebase. Guests submit reservations through a public form; business owners (admins) manage reservations, track guest documentation status, and monitor income/expenses via a dashboard.

## 2. Tech Stack

- **Backend:** Laravel
- **Frontend:** Vue.js
- **Database:** PostgreSQL
- **UI Toolkit:** Nuxt UI for Vue
- **Deployment:** Docker (multi-container: app, db, web server)

## 3. Architecture: Multi-Tenancy

This is a **database-per-tenant** architecture, not row-level tenant scoping.

- A **central "landlord" database** holds the `business_name` table (tenant registry), including each tenant's `conn_name` (the dynamic DB connection identifier used to route queries to that tenant's isolated database).
- Consider adopting **`stancl/tenancy`** (Laravel package) to handle tenant DB provisioning and dynamic connection switching, rather than building this by hand.
- **Tenant resolution flow:** user lands on a "Select Business" screen → picks their business → is routed to that tenant's login, using its branding (`logo`, `icon`, `background_image`, `host_name`).
- `org_key` is a tenant identifier — generate it as a random token, not derived from the business name, since it may be exposed in routing/config.
- **Guests never get a `users` account.** They interact only through the public reservation form. `users` holds business owners/admins only — no `role` column needed.

## 4. Database Schema

### `business_name` (landlord DB)
| Column | Notes |
|---|---|
| id | |
| business_name | |
| slug | for clean URLs/selection screen |
| logo | |
| conn_name | dynamic DB connection key |
| icon | |
| background_image | |
| host_name | |
| org_key | random token, not guessable |
| deleted_at, created_at, updated_at | |

### `users` (per-tenant DB)
| Column | Notes |
|---|---|
| id | |
| first_name, last_name | |
| username, email | |
| password | |
| deleted_at, created_at, updated_at | |

### `reservations` (per-tenant DB)
| Column | Notes |
|---|---|
| id | |
| first_name, last_name | |
| email | |
| rate_id | FK → `rates.id` |
| datetime_of_check_in | |
| datetime_of_check_out | |
| number_of_pax | Enum 1,2,3,4 |
| pool_access_count | nullable int |
| parking_count | nullable int — motorcycle/car detail lives in `parking` table |
| payment_type_made | Enum: downpayment, downpayment + security_deposit |
| total_amount_paid | |
| facebook_link | |
| contact_number | |
| with_surprise_package | boolean |
| is_sd_paid | boolean |
| is_gaf_complete | boolean |
| is_passcode_complete | boolean |
| status | Enum: on-going, completed, cancelled, no_show |
| deleted_at, created_at, updated_at | |

### `reservation_guests` (per-tenant DB)
| Column | Notes |
|---|---|
| id | |
| reservation_id | FK → `reservations.id` |
| guest_name | |

### `parking` (per-tenant DB)
| Column | Notes |
|---|---|
| id | |
| reservation_id | FK → `reservations.id` |
| driver_name | |
| vehicle_model | |
| plate_number | |
| color | |
| cp_number | |
| created_at, updated_at, deleted_at | |

### `addons_income` (per-tenant DB)
| Column | Notes |
|---|---|
| id | |
| reservation_id | FK → `reservations.id` |
| name | |
| amount | |
| created_at, updated_at | |

### `expenses` (per-tenant DB)
| Column | Notes |
|---|---|
| id | |
| expense_date | |
| name | |
| amount | |
| notes | |
| reference_no | |
| created_at, updated_at | |

### `fix_expenses` (per-tenant DB)
| Column | Notes |
|---|---|
| id | |
| name | |
| amount | |
| notes | |
| frequency | Enum: weekly, bi_weekly, monthly, quarterly, yearly |
| created_at, updated_at, deleted_at | |

### `rates` (per-tenant DB)
| Column | Notes |
|---|---|
| id | |
| name | |
| rates | |
| created_at, updated_at | |

## 5. Business Logic: `fix_expenses` Dashboard Calculation

`fix_expenses` is a separate table of recurring expense definitions that the dashboard calculates and displays alongside actual `expenses` entries — it does not create real rows in `expenses`.

- For a given month being viewed on the dashboard, a `fix_expenses` row counts toward that month's total if it was active during that period:
  - `deleted_at IS NULL` (still active), **OR**
  - `deleted_at` falls **after** the end of that month (it was active during that month, cancelled later).
- `deleted_at` acts as a cutoff — e.g., cancelling a Netflix subscription in October still shows it in September's dashboard total, but excludes it from October onward.
- Normalize `amount` by `frequency` when combining with monthly totals (e.g., a quarterly ₱3,000 expense contributes ~₱1,000/month equivalent).
- Dashboard total for a period = sum of matching `expenses.amount` (by `expense_date`) + normalized sum of active `fix_expenses.amount` for that period.

## 6. Public Reservation Form

- No authentication — guests submit directly.
- All other routes (dashboard, reservation management, expense tracking) require authenticated admin access (Laravel Sanctum recommended for API auth).

## 7. Open Questions

- [ ] Finalize whether `reservation_guests` is normalized now or deferred.
- [ ] Confirm exact rounding/display rules for `fix_expenses` normalization.
- [ ] Decide on `stancl/tenancy` adoption vs. custom dynamic-connection implementation.

## 8. Docker Notes

- Multi-database setup: landlord DB + N tenant DBs, all within the same PostgreSQL container (or separate containers per environment need).
- `.env` / config must support dynamic connection resolution per tenant at runtime — not static `.env` DB credentials only.
