#!/usr/bin/env bash
# Builds the Laravel app: fresh Laravel + Sanctum, then overlays this repo's code.
# Usage: scripts/install-backend.sh [target-dir]   (default: ./backend)
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
TARGET="${1:-$ROOT/backend}"

composer create-project laravel/laravel "$TARGET" --no-interaction --prefer-dist
cd "$TARGET"

# Landlord and tenant migrations live in separate folders; drop Laravel's defaults.
rm -f database/migrations/*.php
mkdir -p database/migrations/tenant database/migrations/landlord

php artisan install:api --without-migration-prompt --no-interaction
# Sanctum tokens belong to tenant users, so that table is a tenant migration.
rm -f database/migrations/*personal_access_tokens*

cp -R "$ROOT/backend-overlay/." "$TARGET/"
echo "Backend ready in $TARGET"
