# Tanzania Digital Address MVP v1.0.0

Release date: 2026-08-24

## Summary

v1.0.0 is the first consolidated engineering release of the Tanzania Digital Address MVP. It supports permanent server-generated address registration, public resolution, authenticated ownership, verification, controlled lifecycle changes, privacy-aware identity review, and operational administration.

This release is suitable for controlled staging evaluation. It is **not government approved**, does not claim national production readiness, and must not be represented as an official national addressing service.

## Highlights

- Permanent `TZ-DAR-...` identifiers generated only by the backend.
- Duplicate-location protection, public lookup, share links, QR codes, and verified-address PDF certificates.
- Registration/login, phone OTP verification, ownership claims, private evidence, policies, and admin workflows.
- Transfer, correction, archive, supersede, and audit-history lifecycle controls.
- Manual identity verification, encrypted identity references, explainable risk review, and suspension safeguards.
- PostgreSQL/PostGIS deployment support, Redis-ready queues/cache, health monitoring, security headers, and production readiness checks.

## Architecture

Laravel owns validation, authorization, permanent identifier generation, lifecycle workflows, and JSON/public endpoints. Blade and browser JavaScript provide the Leaflet/OpenStreetMap experience. SQLite remains the local/test database; the deployment architecture targets PostgreSQL/PostGIS with Redis-backed cache, sessions, and queues. SMS and identity providers are isolated behind interfaces and fail closed when production integrations are not confirmed.

## Security highlights

- Policy and middleware enforcement protects owner and administrator actions server-side.
- Private evidence remains outside the public web root and requires an authorized database-ID route.
- OTPs are hashed, rate-limited, short-lived, and never persisted as plaintext.
- Raw identity references are encrypted and excluded from serialization; public surfaces omit private account and review data.
- Request IDs, safe response headers, audit events, and a non-mutating production readiness command support operations.

## Validation snapshot

The release-preparation baseline passed 69 tests with 286 assertions, all 17 local migrations reported as run, 58 application routes loaded, and the Vite production build completed successfully.

## Deployment requirements

Use the staging environment template and follow [STAGING_DEPLOYMENT.md](STAGING_DEPLOYMENT.md). Staging must use HTTPS, `APP_ENV=staging`, `APP_DEBUG=false`, a generated `APP_KEY`, PostgreSQL/PostGIS, production-like queue workers, private evidence storage, and secrets supplied outside version control.

## Known limitations and external dependencies

- This release does **not** establish national production capacity.
- This release does **not** constitute official Tanzania Government approval.
- This release does **not** activate NIDA integration.
- This release does **not** configure a production SMS service.
- This release does **not** configure a production geocoder.
- NIDA integration remains deliberately inactive until official authorization, documentation, and credentials exist.
- SMS delivery requires a confirmed provider implementation and approved sender configuration; development logging must never be used in staging or production.
- Public Nominatim is a development default, not a national-scale production geocoder.
- Infrastructure capacity, disaster recovery, security assessment, privacy/legal approval, accessibility, and stakeholder acceptance are not proven by application tests.

## Upgrade notes

This is the first tagged release target. Back up the database and private evidence before deployment, run forward-only migrations, restart workers, run `php artisan app:production-check`, and execute the staging smoke checks after switching the release.
