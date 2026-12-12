# Navigation 1.5.6 – partial verification (2026-12-08)

- PASS: local HDS preflight 25/25, PHP/JS/shell syntax and 405 keys in 11 locales.
- PASS: 9 isolated PHP and 2 Node.js suites (Core ACL test with Core 0.31.6 source path).
- PASS: Chromium with mocked HTTP and Core 0.31.6: sidebar, touch_sidebar (6 sizes), live_location, location_history, family (desktop and mobile). Header regression: two indicators on version row, no duplicate sidebar heading, desktop header at most 64 px.
- PASS: poll_retry_browser uses actual JS modules with simulated clock and HTTP errors. Independent 30/60/120/300 second retries, success resets to 10 seconds, hiding history stops reads. Position expiry and permission expiry are not extended.
- PASS: simulated Docker installer test_success (19/19 steps) and test_hash_failure (staging mismatch rejected at step 08 before disabling the app). Checks cover source runtime files locally, remote staging and deployed web/cron paths. The simulation mocks remote checks and uses the shared-volume branch, not actual NAS or database verification. Other installer scenarios were not run in this stage.
- NOT_VERIFIED: real Nextcloud, actual containers, all rollback branches, CP21, physical devices, concurrent workload. RAW-SOURCE, not a certified release.

GPS publishing and authorization rules are unchanged. Installer requires sha256sum on host and in containers, fails closed if checksum verification fails. Hashes verify file contents, not code currently held in PHP OPcache.
