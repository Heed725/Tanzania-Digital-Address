# Launch checklist

- [ ] Approved hosting capacity and production ownership
- [ ] Real domain, DNS, TLS certificate, HTTPS redirect, and trusted proxy tested
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, HTTPS `APP_URL`, secure cookies
- [ ] Strong `APP_KEY` stored in secrets management and recovery copy secured
- [ ] PostgreSQL provisioned, TLS required, PostGIS enabled, migrations applied
- [ ] Redis or reviewed database queue/cache configuration
- [ ] Queue workers supervised and scheduler cron running once
- [ ] Authorized SMS credentials/provider acceptance test
- [ ] Production geocoder selected; public Nominatim not treated as national production service
- [ ] NIDA remains disabled unless official authorization, documentation, and credentials exist
- [ ] Admin accounts and recovery procedure verified
- [ ] Private evidence paths inaccessible from the web
- [ ] Daily backup runs, encrypted off-host retention, and isolated restore test completed
- [ ] Uptime, exception, queue, SMS, database, disk, and backup-age alerts configured
- [ ] `app:production-check`, migrations, tests, route/config caches, and production build pass
- [ ] `/health`, login, map, public lookup, QR, certificate, admin authorization smoke-tested
- [ ] Security/privacy/regulatory review and incident contacts approved
- [ ] Load test performed against local/staging backend only; capacity conclusions documented
