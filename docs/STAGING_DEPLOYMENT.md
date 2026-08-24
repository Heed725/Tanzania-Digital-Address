# Staging deployment

This runbook deploys v1.0.0 to a controlled, non-public staging environment. Replace every placeholder through the hosting secret store; never commit a populated `.env`.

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
