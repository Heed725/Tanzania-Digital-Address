# Disaster recovery

## Recovery order

1. Declare incident, freeze writes or enable `php artisan down`, and preserve logs.
2. Provision a clean server and restore the verified application release.
3. Restore environment configuration and `APP_KEY` from the secrets system.
4. Restore PostgreSQL into an isolated target and validate it before promotion.
5. Restore both private evidence directories with private ownership/permissions.
6. Run forward migrations, rebuild Laravel caches, and start scheduler/queue workers.
7. Check `/health`, `app:production-check`, login, a known public address, QR/certificate, and admin protection.
8. Disable maintenance mode and monitor closely.

For a bad deployment, return the `current` symlink to the previous compatible release; do not reverse a data migration without a reviewed recovery plan. For queue failure, stop workers, inspect `queue:failed`, fix the cause, and retry only safe jobs. SMS outage leaves public lookup available; OTP actions fail closed and non-OTP jobs retry finitely. Geocoder outage must leave coordinate selection/GPS usable without place names. NIDA outage never marks identity verified; manual review remains separate.

Database loss requires the newest verified PostgreSQL backup plus subsequent transaction recovery if configured. Evidence loss requires the matching encrypted object/filesystem backup. Application-server loss should be recoverable from code, secrets, database, and private-storage backups. Record recovery time and recovery point results after every exercise.
