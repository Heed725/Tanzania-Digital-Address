# v1.0.0 release checklist

Release date: 2026-08-24

Scope: controlled MVP staging release; not government approved or nationally production ready.

## Code and artifacts

- [ ] Tests are green.
- [ ] Migrations are current.
- [ ] Frontend production build is green.
- [ ] Route cache succeeds in the target environment.
- [ ] Config cache succeeds in the target environment.
- [ ] Secret scan is completed and findings are resolved or documented.
- [ ] `CHANGELOG.md` is updated.
- [ ] Release notes are complete.
- [ ] README version/status is updated.
- [ ] Staging environment template is ready and contains placeholders only.
- [ ] Production-check output is reviewed.
- [ ] Backup and restore procedures are documented.
- [ ] Known blockers are documented with owners.
- [ ] Git status, branch, remote, intended commit, and tag are reviewed.
- [ ] Confirm the release source comes from the intended repository, branch, and reviewed commit.
- [ ] Confirm `APP_VERSION=1.0.0` and review `CHANGELOG.md` plus release notes.
- [ ] Run `composer install --no-dev --optimize-autoloader --no-interaction` and `npm ci && npm run build`.
- [ ] Run `php artisan test`, `php artisan migrate:status`, and `php artisan route:list`.
- [ ] Confirm `.env`, SQLite databases, private evidence, logs, dumps, credentials, and generated build output are not committed.

## Staging configuration

- [ ] Use an isolated PostgreSQL/PostGIS database and take a pre-deploy backup.
- [ ] Set `APP_ENV=staging`, `APP_DEBUG=false`, HTTPS `APP_URL`, and a newly generated secret `APP_KEY`.
- [ ] Configure secure cookies, Redis/cache/queue isolation, TLS, trusted proxies, and least-privilege file permissions.
- [ ] Configure an approved SMS provider and non-production test recipients; never use the development log driver.
- [ ] Confirm geocoder usage policy and do not treat public Nominatim as a national production service.
- [ ] Keep NIDA disabled unless official authorization, documentation, credentials, and privacy approval are present.

## Deploy and verify

- [ ] Run forward-only `php artisan migrate --force` and cache configuration/routes/views.
- [ ] Run `php artisan app:production-check`; resolve every failure and review every warning.
- [ ] Start/restart PHP-FPM, queue workers, and scheduler; inspect failed jobs.
- [ ] Run `STAGING_URL=https://... bash deploy/staging-smoke.sh`.
- [ ] Verify home, map/search/GPS consent, registration/login/logout, phone verification, address registration, public lookup, and QR link.
- [ ] Verify owner-only pages, claims, verification evidence access, transfers, corrections, archive/supersede behavior, and certificates.
- [ ] Verify admin authorization, verification/identity/risk/SMS queues, suspension safeguards, and audit history.
- [ ] Confirm public responses expose no owner contact, OTP, identity reference, private evidence, review notes, or credentials.
- [ ] Confirm health monitoring, request IDs, error reporting, queue alerts, disk/database capacity alerts, and backup-age alerts.

## Acceptance and rollback

- [ ] Complete accessibility, browser/mobile, performance, security, privacy/legal, disaster-recovery, and stakeholder acceptance reviews.
- [ ] Test database and private-evidence restoration in an isolated environment.
- [ ] Record release owner, approvers, deployment window, rollback owner, previous compatible release, and incident contacts.
- [ ] Obtain explicit go/no-go approval for staging only.
- [ ] After deployment, record evidence and unresolved limitations; do not claim government approval or national readiness.
