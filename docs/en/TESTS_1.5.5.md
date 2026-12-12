# Navigation 1.5.5 – partial security audit (2026-12-08)

Adds native account-deletion cleanup for live locations and incoming/outgoing live ACLs, exact account identity validation, and recipient revalidation when storing configuration. No new location collection. Installer test obtains the target version from the manifest; installer and migrations themselves unchanged.

11 PHP/Node suites passed: ordinary live 39 checks, family live 102 (includes history regression), family 148, history 59, schema declaration 28, sampling 11; suites overlap. 14 Chromium suites passed using mocked services, including live location on retry, history, family, origin, ride detail, touch sidebar, sharing, GPX, FIT, ZIP, telemetry, elevation, persistent tracks and sidebar. Local HDS 25/25; 11 language catalogs, 405 keys.

Full installer simulation timed out (missing-Core case passed). Actual Nextcloud event dispatch, concurrency, database collation and locks, migrations, background jobs, rollback, physical devices and CP21 remain unverified. This is a development RAW-SOURCE, not a certified 2.0.0 release. No background mobile recording or remote GPS activation added.
