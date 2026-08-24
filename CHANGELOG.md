# Changelog

All notable changes to this project are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project uses semantic versioning.

## [1.0.0] - 2026-08-24

### Added

- Server-generated permanent Tanzania digital addresses, public lookup, sharing links, and QR/certificate support.
- Account registration, authentication, ownership claims, private owner views, and server-side authorization policies.
- Address verification requests with private evidence, admin review, immutable audit history, and verified certificates.
- Tanzania phone normalization, hashed OTP verification, fail-closed SMS provider architecture, queued notifications, and admin SMS operations.
- Address lifecycle management for metadata, archives, ownership transfers, corrections, superseding replacements, and historical resolution.
- Privacy-first identity assurance, manual admin review, explainable risk signals, account suspension controls, and future NIDA integration boundaries.
- PostgreSQL/PostGIS-compatible deployment path while retaining SQLite for local development and automated tests.
- Health checks, request IDs, security headers, rate limits, production readiness checks, deployment examples, backup guidance, and operational checklists.

### Security

- Sensitive evidence is stored outside the public web root and served only through authorized routes.
- OTPs, raw identity references, credentials, and private review data are excluded from public APIs, QR codes, certificates, logs, and SMS records.

### Known limitations

- This MVP is not government approved and is not evidence of national production readiness.
- Official NIDA integration is not active; no undocumented government endpoint is called.
- A confirmed production SMS provider and an appropriate production geocoder must be configured before launch.
- Staging infrastructure, capacity, accessibility, penetration, restore, and stakeholder acceptance tests remain deployment responsibilities.
