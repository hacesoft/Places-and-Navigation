# Navigation 1.6.0 – local verification (2026-12-08)

- 25/25 local HDS preflight checks; 11 languages, 414 keys, matching JS/JSON and placeholders.
- 11/11 isolated PHP and Node.js suites, including existing ACL, migrations and retry backoff.
- 15/15 Chromium test suites, plus the family scenario at 390 × 840. Some parallel runs timed out; individual retries passed. The upper-placement context-menu test uses a shorter viewport because the main accordion is more compact.
- New scenario: three primary sections; two direct controls for own location; adding a recipient row alone does not grant access; cancelling confirmation does not write; explicit ordinary recipient update; independent history snapshot grant and revocation. No implicit live sharing or recording. Family grants remain independent.
- Comparison against 1.5.6: PHP services and migrations, routes.php, original icon and installer are byte-identical.
- Real Nextcloud, a fresh complete installer simulation, and Publisher CP21: NOT_RUN. Development RAW-SOURCE only, not a certified release.
