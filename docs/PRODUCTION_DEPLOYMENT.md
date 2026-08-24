# Production deployment

## Platform

Recommended: supported Ubuntu LTS, Nginx, PHP 8.2+ with FPM and required Laravel extensions, Composer, Node LTS, PostgreSQL with PostGIS, and Redis for cache/queues. Apache remains compatible when its document root is the Laravel `public/` directory. Never expose the repository root, `.env`, `vendor`, or `storage/app/private`.

Create the production database and enable PostGIS using a privileged database administrator before migrations:

```sql
CREATE EXTENSION IF NOT EXISTS postgis;
```

Use `DB_CONNECTION=pgsql`, `DB_SSLMODE=require`, `APP_ENV=production`, `APP_DEBUG=false`, an HTTPS `APP_URL`, `SESSION_SECURE_COOKIE=true`, `CACHE_STORE=redis`, and `QUEUE_CONNECTION=redis` (database queues remain supported). Credentials belong only in the deployment secret store or `.env`, never Git. Public Nominatim is not a production national geocoder; configure a self-hosted, commercial, or authorized provider before launch. `GEOCODER_DRIVER=nominatim` is a development default.

## Release

Install into versioned release directories and switch a `current` symlink after successful build/migrations. Review `deploy/deploy.sh`; it uses maintenance mode and forward-only `migrate --force` but intentionally does not pull code or manipulate symlinks. Run:

```bash
composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan app:production-check
php artisan queue:restart
```

Use the Nginx and Supervisor examples under `deploy/`. Configure real TLS certificates and trusted proxies at the load balancer/web tier. Enable HSTS only after every route and subdomain is reliably HTTPS.

Scheduler cron (one entry per server cluster):

```cron
* * * * * cd /var/www/tanzania-digital-address/current && php artisan schedule:run >> /dev/null 2>&1
```

Inspect failures with `queue:failed`, retry selected IDs with `queue:retry ID`, and use `queue:flush` only after operational review. OTP remains synchronous.

## Backups and retention

Back up PostgreSQL plus `storage/app/private/verification-evidence` and `storage/app/private/identity-evidence`. Store `.env`/keys separately in a secrets manager. Use infrastructure encryption and off-host copies. A reasonable starting rotation is 7 daily, 5 weekly, and 12 monthly backups, adjusted for policy and law. Core addresses, audits, transfers, corrections, and verification histories are long-term records; expired OTPs and operational logs have shorter retention.

```bash
pg_dump --format=custom --file=/secure-backup/tda.dump "$DATABASE_URL"
createdb tda_restore_test
pg_restore --dbname=tda_restore_test --clean --if-exists /secure-backup/tda.dump
```

Never validate restoration against the live database. Restore into an isolated database, run migrations/read-only smoke checks, and verify evidence file integrity.

## Monitoring

Monitor `/health`, HTTP latency/error rate, queue depth and failed jobs, PostgreSQL connectivity/storage, Redis, failed SMS counts, disk capacity, CPU/memory, backup age, and exception volume grouped by `X-Request-ID`. Do not export OTPs, identity references, authorization headers, evidence, or secrets to monitoring.
