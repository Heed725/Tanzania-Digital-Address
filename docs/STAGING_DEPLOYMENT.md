# Staging deployment

This runbook deploys v1.0.0 to a controlled, non-public staging environment. Replace every placeholder through the hosting secret store; never commit a populated `.env`.

## Local Windows production-like stack

The application may run from Windows/XAMPP while pinned PostgreSQL/PostGIS and Redis services run in Docker. Docker publishes both services to loopback only and retains their data in named volumes.

```powershell
Copy-Item .env.staging.example .env.staging
# Replace local placeholders, generate a unique APP_KEY, and keep this ignored file private.
docker compose --env-file .env.staging -f docker-compose.staging.yml config
docker compose --env-file .env.staging -f docker-compose.staging.yml up -d
docker compose --env-file .env.staging -f docker-compose.staging.yml ps
```

XAMPP may have PostgreSQL extensions installed but disabled. For a temporary CLI validation, use `php -d extension=pdo_pgsql -d extension=pgsql ...`; a real server must enable and verify these extensions in its managed PHP configuration. This repository uses the pure-PHP Predis client, selected with `REDIS_CLIENT=predis`.

Verify the services without exposing credentials:

```powershell
docker compose --env-file .env.staging -f docker-compose.staging.yml exec -T postgres `
  psql -U tda_staging -d tanzania_digital_address_staging -c "SELECT version(); SELECT PostGIS_Version();"
docker compose --env-file .env.staging -f docker-compose.staging.yml exec -T redis `
  sh -c 'redis-cli -a "$REDIS_PASSWORD" --no-auth-warning ping'
php -d extension=pdo_pgsql -d extension=pgsql artisan --env=staging migrate --force
```

Run the opt-in integration suite and one-shot queue worker:

```powershell
$env:APP_ENV = 'staging'
$env:RUN_POSTGRES_STAGING_TESTS = 'true'
php -d extension=pdo_pgsql -d extension=pgsql vendor/bin/phpunit -c phpunit.staging.xml
php -d extension=pdo_pgsql -d extension=pgsql artisan --env=staging queue:work redis --stop-when-empty --tries=1
$env:ASSERT_STAGING_QUEUE_PROCESSED = 'true'
php -d extension=pdo_pgsql -d extension=pgsql vendor/bin/phpunit -c phpunit.staging.xml --filter redis_queue
```

For local HTTP validation, keep HSTS and secure cookies disabled because localhost is HTTP. Run the application only on loopback, then execute:

```powershell
powershell.exe -NoProfile -ExecutionPolicy Bypass -File deploy/staging-smoke.ps1 -BaseUrl http://127.0.0.1:8000
```

Stop containers without deleting their volumes:

```powershell
docker compose --env-file .env.staging -f docker-compose.staging.yml down
```

The following reset is **DESTRUCTIVE** and must never be the default; it permanently deletes local staging database and Redis volumes:

```powershell
docker compose --env-file .env.staging -f docker-compose.staging.yml down -v
```

## Local backup/restore validation

Create backups below ignored `.staging-backups/`. Restore only into a separate temporary database, verify it, then remove that temporary database—never restore over the active staging database.

```powershell
New-Item -ItemType Directory -Force .staging-backups
docker compose --env-file .env.staging -f docker-compose.staging.yml exec -T postgres `
  pg_dump -U tda_staging -d tanzania_digital_address_staging -Fc -f /tmp/tda-staging-v1.dump
docker cp tanzania-digital-address-staging-postgres-1:/tmp/tda-staging-v1.dump .staging-backups/tda-staging-v1.dump
docker compose --env-file .env.staging -f docker-compose.staging.yml exec -T postgres createdb -U tda_staging tda_restore_probe
docker compose --env-file .env.staging -f docker-compose.staging.yml exec -T postgres `
  pg_restore -U tda_staging -d tda_restore_probe /tmp/tda-staging-v1.dump
docker compose --env-file .env.staging -f docker-compose.staging.yml exec -T postgres `
  psql -U tda_staging -d tda_restore_probe -c "SELECT COUNT(*) FROM migrations; SELECT PostGIS_Version();"
docker compose --env-file .env.staging -f docker-compose.staging.yml exec -T postgres dropdb -U tda_staging tda_restore_probe
```

## Deployment steps

1. Provision a supported Ubuntu LTS server with restricted SSH access, a firewall, time synchronization, and a non-root deployment user.
2. Install Nginx, PHP 8.2+ FPM and required Laravel extensions, Composer, and Node LTS.
3. Install PostgreSQL, create a dedicated staging database/user, and enable PostGIS with `CREATE EXTENSION IF NOT EXISTS postgis;` as a privileged administrator.
4. Install Redis and allocate an authenticated, staging-only instance or namespace for cache, sessions, and queues.
5. Configure Nginx from `deploy/nginx/tanzania-digital-address.conf.example`, pointing the document root only to Laravel's `public/` directory.
6. Clone the intended repository into a versioned release directory and check out the reviewed v1.0.0 release commit/tag.
7. Copy `.env.staging.example` to `.env`, replace every placeholder through the hosting secret store, and generate a unique key with `php artisan key:generate`.
8. Install PHP dependencies with `composer install --no-dev --optimize-autoloader --no-interaction`.
9. Install locked frontend dependencies with `npm ci`.
10. Build production frontend assets with `npm run build`.
11. Back up the staging database/private evidence, then run forward-only migrations with `php artisan migrate --force`.
12. Cache application metadata with `php artisan optimize` (or the explicit config/route/view cache commands below).
13. Configure and start a queue worker using `deploy/supervisor/tanzania-address-worker.conf.example`.
14. Configure the Laravel scheduler using the single cluster-wide cron entry below.
15. Install and verify HTTPS, secure cookies, proxy handling, and the complete certificate chain; enable HSTS only after every staging path is reliably HTTPS.
16. Run `php artisan app:production-check` and treat every failure as a blocker.
17. Run `STAGING_URL=https://staging.example.tz bash deploy/staging-smoke.sh`, then complete authenticated role-based checks from the release checklist.
18. Verify encrypted, off-host database and private-evidence backups by restoring them into an isolated environment.

A confirmed staging SMS provider is required. The current Beem adapter intentionally fails closed until its API contract is implemented and verified. Never use real citizen identity data in staging.

## Command sequence

```bash
cd /var/www/tanzania-digital-address/releases/1.0.0
composer install --no-dev --optimize-autoloader --no-interaction
npm ci
npm run build
cp .env.staging.example .env
php artisan key:generate
```

Populate `.env` before generating the key. Keep `APP_VERSION=1.0.0`, `APP_ENV=staging`, and `APP_DEBUG=false`.

## Database and application caches

Back up the database and private evidence first. Enable PostGIS as a privileged database administrator, then run:

```bash
php artisan migrate --force
php artisan optimize
php artisan app:production-check
```

Treat any production-check failure as a deployment blocker. Review warnings explicitly; never suppress them merely to pass the check.

## Web and workers

Point Nginx only at the release's `public/` directory and adapt `deploy/nginx/tanzania-digital-address.conf.example`. Configure Supervisor from `deploy/supervisor/tanzania-address-worker.conf.example`, then restart PHP-FPM and workers through the platform's approved process.

The scheduler needs one cluster-wide cron entry:

```cron
* * * * * cd /var/www/tanzania-digital-address/current && php artisan schedule:run >> /dev/null 2>&1
```

## Verify

Run the non-mutating smoke script from a trusted operator machine:

```bash
STAGING_URL=https://staging.example.tz bash deploy/staging-smoke.sh
```

Then complete authenticated, role-based manual checks from the release checklist. Never use real citizen identity data in staging.

## Rollback

Do not reverse database migrations blindly. Put the application in maintenance mode, preserve logs and request IDs, switch the `current` symlink back to the previous compatible release, restart PHP-FPM/workers, and re-run smoke checks. If the new release wrote data incompatible with the prior version, restore into an isolated environment first and follow the approved recovery plan in `docs/DISASTER_RECOVERY.md`.
