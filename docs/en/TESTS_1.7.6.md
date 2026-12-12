# Tests 1.7.6 – 2026-12-11

Raw development package, not a certified release.

- PASS `php tests/multi_device_policy.php` (100 checks including inherited history checks; isolated OCP/DB doubles), `php tests/location_history_migration.php` (34 isolated schema checks, nullable column/idempotence), `php tests/live_location_policy.php`, `php tests/family_live_policy.php`, `php tests/family_notification_policy.php`, `php tests/deployed_version.php` (overlapping suites).
- PASS `node tests/live_location_sampling.cjs`.
- PASS `python tests/multi_device_browser.py` (two Chromium contexts, simulated API/GPS/storage), `python tests/account_location_browser.py CORE` (actual My location action, mobile source, local watch does not overwrite; local fallback), `python tests/group_workflow_browser.py CORE`, `python tests/navigation_origin_browser.py CORE`.
- PASS `python tests/install_progress.py ProgressTests.test_success` (mock Docker, 19 steps, not an actual installation).
- PASS `python tests/hds_smoke.py` (25/25, 11 locales / 470 keys).
- FAIL historical `live_location_browser.py`: first select is now the hidden group selector; same failure reproduced on unchanged 1.7.5. Not counted as a pass. Current workflow and device-specific tests passed.

NOT_RUN / NOT_VERIFIED: actual Nextcloud/MariaDB upgrade, physical GPS and browser permissions, real concurrent PHP workers, real mobile/desktop devices, native notifications and CP21. Integration verification is required before public release. The account session still requires visible authorized devices, expires after 90 s without new samples, and does not provide background tracking or remote activation.
