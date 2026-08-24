# Staging validation — v1.0.0

Validation date: 2026-08-24

Environment: local Windows/XAMPP application with loopback-only Docker services

Scope: production-like technical validation, not a public staging deployment or production approval.

## Validated results

| Check | Result | Evidence |
|---|---|---|
| Docker | Pass | Docker Engine 29.6.2 and Compose v5.3.1; both containers healthy. |
| PostgreSQL | Pass | PostgreSQL 16.4 in `postgis/postgis:16-3.4`, separate staging database on loopback port 54329. |
| PostGIS | Pass | `PostGIS_Version()` returned 3.4 with GEOS/PROJ/stats. |
| Redis | Pass | `redis:7.4-alpine` healthy; authenticated `PING` returned `PONG` on loopback port 56379. |
| Migrations | Pass | All 17 migrations ran in one batch against PostgreSQL staging. |
| Spatial schema | Pass | `addresses.location` is geography; sync trigger exists; `addresses_location_gist` is a GiST index. |
| Spatial behavior | Pass | Opt-in suite registered synthetic data, populated location, executed `ST_DWithin`, found nearby data through PostGIS, and returned the existing record for a near duplicate. |
| SQLite regression | Pass | Normal suite remained 69 tests / 286 assertions / zero failures using its in-memory SQLite configuration. |
| Redis cache | Pass | Real Redis write/read succeeded; saving an address invalidated its public-address cache key. |
| Redis queue | Pass | Safe `StagingProbeJob` was dispatched, processed by `queue:work --stop-when-empty`, queue returned empty, and `failed_jobs` remained zero. |
| OTP behavior | Pass | Existing suite remained green, including the assertion that OTP delivery is not queued. No real SMS was sent. |
| Scheduler | Pass | `otp:cleanup` hourly and failed-queue pruning daily are registered. `schedule:run` reported no tasks due, so no records were changed. |
| Laravel caches | Pass | Staging config, route, and view cache commands completed successfully. |
| Frontend | Pass | `npm ci` completed with zero vulnerabilities; Vite built 56 modules without errors. |
| HTTP smoke | Pass | `/`, `/health`, and `/login` returned 200; guest `/admin` returned 302 to login. |
| Health/database | Pass | `/health` returned `status=ok,database=ok` while the application process used `pdo_pgsql`; the integration suite independently asserted the `pgsql` driver. |
| Request IDs | Pass | Every smoke response contained a non-duplicated `X-Request-ID`. |
| Security headers | Pass | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, and `Permissions-Policy` were present; geolocation remains same-origin. |
| Error/rate controls | Pass with scope note | Live 404 and CSRF 419 responses were observed. Existing tests cover 403 authorization and public lookup 429 throttling. The 500/503 templates compiled via `view:cache`; no artificial server failure was induced. |
| Private storage | Pass | Private disk remains rooted at `storage/app/private`; no public storage link or static private-evidence path was created. Evidence directories were empty/not yet created. |
| Map regression | Pass by suite/source review | Existing suite stayed green; Leaflet, OSM attribution/tiles, GPS geolocation, Nominatim architecture, lookup, and QR code paths remain present. Public Nominatim was not load-tested. |
| Backup/restore | Pass | A custom-format pg_dump was created under ignored `.staging-backups/`, restored into separate `tda_restore_probe`, verified with 17 migrations and PostGIS 3.4, then the temporary DB was removed. |
| Production check | Expected local failure | All checks passed except HTTPS `APP_URL`; localhost intentionally uses HTTP. NIDA inactive and private directory checks remained warnings. SMS uses the fail-closed production adapter. |
| PowerShell smoke | Pass | `deploy/staging-smoke.ps1` completed all safe endpoint/header/request-ID checks. |

The opt-in PostgreSQL suite passed 2 tests / 10 assertions before queue processing, followed by 1 test / 3 assertions verifying the processed queue marker and clean failed-jobs table.

## Safety and limitations

- `.env.staging`, the staging backup, Docker volumes, logs, SQLite, private evidence, and dependencies are ignored and were not prepared for commit.
- PostgreSQL and Redis ports bind only to `127.0.0.1`; no firewall, router, DNS, TLS, or public server setting changed.
- HSTS and secure cookies remain disabled only for local HTTP validation. A real staging host requires HTTPS before enabling them.
- NIDA is inactive. The SMS adapter is fail-closed and no SMS was sent. The public Nominatim service is not a production geocoder.
- This proves local production-like integration behavior, not national capacity, official government approval, real-server operations, penetration-test completion, or disaster-recovery readiness.
