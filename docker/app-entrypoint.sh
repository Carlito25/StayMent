#!/usr/bin/env bash
set -euo pipefail
cd /var/www/html

until pg_isready -h "$DB_HOST" -U "$DB_USERNAME" -q; do echo "Waiting for PostgreSQL…"; sleep 1; done

# Landlord schema, then every existing tenant's schema.
php artisan migrate --database=landlord --path=database/migrations/landlord --force
php artisan tenant:migrate

chown -R www-data:www-data storage bootstrap/cache
exec "$@"
