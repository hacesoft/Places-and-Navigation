# Tests 1.7.1 – 2026-12-10

Actual 1.7.0 source baseline, Core 0.31.6. Development RAW-SOURCE, not certification.

Passed: HDS smoke 25/25 (11 locales, 449 keys); group workflow browser desktop and 390 px mobile; ride detail, multi-ride comparison and both section zoom controls; map gap and hit-testing fixture; telemetry browser; family, family live, history and live PHP policy tests; isolated migration, card preferences and deployed-version tests; sampling (11 checks) and retry clock.

The map gap test uses parsed synthetic GPX and a synthetic decoded FIT timer-boundary fixture. Browser tests use local mocks, not a production server. Generic group selection adds individual recipients, not dynamic group ACLs. Existing retention expiry remains unchanged. Sharing and linked private recording require explicit consent and a visible page. Background tracking, complete installer simulation, production Nextcloud, concurrent database operations and CP21 remain unverified.
