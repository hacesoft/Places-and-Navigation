# Local verification 1.5.4 – 8 December 2026

Base: hc_navigation-1.5.3-RAW-SOURCE.zip; Core 0.31.6. Synthetic data, OCP and HTTP test doubles and local Chromium. Not CP21.

| Check | Result |
|---|---|
| `php tests/family_policy.php` | 148 PASS including 10 new notice checks and inherited tests |
| `php tests/family_live_policy.php` | 97 PASS including inherited history tests |
| `php tests/location_history_migration.php` | 28 PASS, schema doubles |
| `node tests/live_location_sampling.cjs` | 11 PASS |
| `python tests/family_browser.py CORE` | PASS, eight scenarios |
| `python tests/family_browser.py CORE --mobile` | PASS, eight scenarios at 390 × 840 |
| `python tests/live_location_browser.py CORE` | PASS |
| `python tests/location_history_browser.py CORE` | PASS |
| `python tests/hds_smoke.py` | 25/25 PASS |
| `python scripts/check-languages.py` | 11 locales, 405 keys |
| `php tests/deployed_version.php` | PASS, 1.5.4 |
| Installer, migrations, icon | byte-identical to 1.5.3 |
| Real Nextcloud, DB concurrency, full installer, CP21 | NOT_RUN |

The overview is a timestamped snapshot, not an authorization mechanism. Notices are private in-app messages without background delivery. Existing grants are unchanged. PHP test counts overlap; do not sum them.
