# Local UAT report — Tanzania Digital Address v1.0.0

Date: 2026-08-24

Environment: `http://127.0.0.1:8001`, Windows/XAMPP, local SQLite database, headless installed Google Chrome via Playwright Core. No tunnel, public deployment, DNS, or live domain was used.

Test identities were clearly synthetic `@example.test` accounts. No real identity document, NIDA number, phone subscriber, or production SMS provider was used. Test database records were retained and clearly named rather than deleting user data.

## Results

| Feature | Result | Notes |
|---|---|---|
| Homepage and branding | PASS | HTTP 200; “Anwani ya Kidijitali” branding rendered. |
| Map | PASS | Leaflet loaded 18 OSM tiles; ready state, 500 px desktop height, zoom, pan, clicks, and one-marker replacement worked. |
| Search | PASS | Kariakoo, Kijitonyama, Mbezi Beach, Masaki, Ubungo, and Mwenge returned Tanzania-preferred results and moved the map. Requests were paced. |
| GPS | PASS | Mocked same-origin location produced a `LIVE-TZ-` temporary address, marker, and accuracy. Denial showed a friendly Swahili error. |
| Copy/share | PASS | Address, coordinates, and full-information clipboard flows plus share fallback completed without page exceptions. |
| Guest registration protection | PASS | Guest saw the required login/register prompt; address API returned expected 401. |
| Registration/login | PASS | Fresh owner and recipient accounts registered through Chrome, became logged in, and showed account navigation. |
| Phone OTP | PASS | Development SMS generated OTPs synchronously. One safe incorrect attempt was rejected for each account, then the latest correct OTP verified each phone. OTP values are intentionally omitted. |
| Permanent address | PASS | Backend generated `TZ-DAR-G2H4`; it appeared in My Addresses and resolved publicly. |
| Duplicate prevention | PASS | Re-registering the same map point returned `TZ-DAR-G2H4`, not a second address. |
| Public lookup/privacy | PASS | Public route returned 200 and safe address data without owner email, phone, identity, or risk data. |
| Ownership/metadata | PASS | Owner management worked; Makazi, “Nyumbani Test”, and “Test Building” persisted. |
| Verification | PASS | Owner submitted a request; admin reviewed map/phone/history and approved it. Address became verified. |
| Evidence security | PASS | No real evidence was uploaded. Existing green feature tests verify owner/admin access and guest/unrelated-user denial. Browser guest access followed the authentication redirect to the login page; no private file was exposed. |
| Certificate and QR | PASS | Verified active address returned a PDF certificate and displayed QR UI for its public address. After superseding/archive, certificate access returned 403. |
| Transfer | PASS | Owner initiated transfer, recipient accepted, admin approved, recipient gained management, and former owner received 403 on the management URL. |
| Minor correction | PASS | A sub-threshold location correction was approved; coordinates changed while `TZ-DAR-G2H4` remained unchanged. |
| Major replacement | PASS | A greater-than-100 m correction produced replacement `TZ-DAR-5PWG`; original became superseded. |
| Historical route | PASS | `/a/TZ-DAR-G2H4` remained HTTP 200 and rendered the replacement link. |
| Archive | PASS | Replacement address was archived, retained publicly, and active-only verification/certificate behavior was blocked. |
| Identity | PASS | Fake non-NIDA identity was submitted; admin saw a masked reference and approved it. Raw reference was absent from review/public UI. |
| Risk | PASS | Admin risk page rendered explainable level/flags and security events; public pages exposed none. |
| Suspension | PASS | Admin suspended disposable recipient; address registration returned 403. Account/public data remained. Unsuspension restored normal status. Existing tests cover the other sensitive actions. |
| SMS administration | PASS | Admin SMS UI rendered masked phones/types/statuses/attempts; no full phone, OTP plaintext, or credentials appeared. No real SMS was sent. |
| Admin | PASS | Dashboard metrics and verification, identity, transfer, correction, risk, and SMS workflows loaded without authorization errors. |
| Authorization/IDOR | PASS | Former owner management returned 403; existing green feature tests cover cross-user addresses, transfers, corrections, identity/address evidence, and admin routes. |
| Rate limiting/errors | PASS | Existing feature test safely reaches 429 for public lookup. Live nonexistent route returned 404; no artificial 500 was induced. |
| Mobile responsiveness | PASS | Chrome widths 320, 375, 768, and 1024 had no horizontal overflow; map heights were 400–460 px. |
| Security headers/health | PASS | `/health` returned 200/database OK. All responses checked contained nosniff, SAMEORIGIN, Referrer-Policy, same-origin geolocation Permissions-Policy, and unique request IDs. |
| Regression/build | PASS | Final results recorded below. |

## Browser console

There were zero uncaught JavaScript/page exceptions. Chrome logged one expected network-console 401 when the guest deliberately attempted permanent registration; this was the security behavior under test, not a normal page-load error.

## Test data

- Owner: `uat-owner-1787567541471@example.test`
- Recipient: `uat-recipient-1787567541471@example.test`
- Disposable admin: `uat-admin-20260824@example.test`
- Original/superseded address: `TZ-DAR-G2H4`
- Replacement/archived address: `TZ-DAR-5PWG`
- One earlier interrupted synthetic owner account may remain unverified; it is named `Local UAT Owner` with an `@example.test` email.

Passwords and OTP values are deliberately excluded. Local test records must never be copied to production.

## Bugs and limitations

No application bug was confirmed. Three initial browser harness assertions were corrected in assessment: the product uses Swahili branding, guest registration intentionally logs an HTTP 401 resource error, and historical replacement data is populated client-side rather than present in initial HTML.

Not performed with physical hardware: real mobile touch interaction, real GPS radio behavior, native Web Share UI, camera QR scanning, and visual PDF/QR scanning. Chrome emulation, response validation, source review, and the existing automated suite were used instead. Public Nominatim and OSM were exercised gently, not load-tested.

## Final automated validation

- Laravel test suite: **PASS — 69 tests, 286 assertions, zero failures**.
- Frontend production build: **PASS — Vite transformed 56 modules with zero errors**.
- Log review: expected local DEV OTP/SMS entries were present. No new UAT application exception was recorded. The only `local.ERROR` on the validation date predates UAT and is a PsySH history-permission error from an earlier CLI diagnostic, not a web request failure.
