# Non-destructive performance plan

Run only against a local seeded instance. Measure `/`, `/health`, and one known `/api/addresses/{id}` endpoint. Start with 10 concurrent clients for 60 seconds and increase gradually while observing application latency, database CPU, errors, and queue depth. Never load-test public Nominatim, OpenStreetMap tiles, SMS, or NIDA services. These measurements establish an MVP baseline only; they do not demonstrate national-scale capacity.
