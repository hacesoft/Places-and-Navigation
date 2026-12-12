# Local verification 1.5.3 – 8 December 2026

- `php tests/family_live_policy.php`: 38 new passing scenarios (also executes 59 prior history checks), isolated OCP doubles, not a real database.
- `php tests/family_policy.php`: 138 passing checks; `php tests/live_location_policy.php`: 33 passing checks. Suites overlap; counts are not added together.
- `php tests/location_history_migration.php`: 28 passing simulated schema checks, preserving prior columns and tables and using a default ordinary session scope.
- `node tests/live_location_sampling.cjs`: 11 PASS; `php tests/deployed_version.php`: PASS.
- `python tests/hds_smoke.py`: 25 passed, 0 failed; 11 languages, 394 keys.
- Chromium with real Core 0.31.6 and mocked HTTP/GPS: `live_location_browser.py` (7 scenarios including family start and narrow viewport), `family_browser.py` desktop and mobile (7 scenarios each): PASS.

Actual Nextcloud migration, full installer simulation, real concurrent database requests, physical devices and CP21 were not verified in this stage. Installer checks the new column and table. RAW-SOURCE is not a certified release.
