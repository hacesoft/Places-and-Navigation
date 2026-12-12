# Local verification 1.5.2 – 8 December 2026

- `php tests/family_policy.php`: 138 passing checks, including 19 new family read-only history scenarios, using isolated OCP doubles (not a real database). Includes existing live, history, membership and relationship tests.
- `php tests/location_history_migration.php`: 23 passing checks (simulated schema).
- `node tests/live_location_sampling.cjs`: PASS.
- `php tests/deployed_version.php`: PASS.
- `python tests/hds_smoke.py`: 25 passed, 0 failed; 11 languages, 389 keys.
- Chromium with real Core 0.31.6 and mocked HTTP/GPS: family_browser.py (desktop and mobile), location_history_browser.py, live_location_browser.py: PASS. Family history layer disappears after revocation and offers no mutation of another account's data.

Actual Nextcloud migration, full installer simulation and CP21 were not run in this stage. Real database concurrency, account deletion events and physical devices still require verification before release.
