# HDS 1.2.0 — local checks for hc_navigation

`python3 tests/hds_smoke.py` runs **local preflight only** (structure, PHP/JS/shell syntax, catalog keys/placeholders and narrow secret scan). It is **not** Publisher CP21 evidence of isolated Nextcloud installation, application permission enforcement, performance, data migration, or full security audit.


The preflight requires `php`, `node`, `python3`, and `sh`. Any missing binary causes the corresponding test to fail, rather than being falsely marked PASS.

Current release evidence is generated independently by the Publisher.

GPX browser test (optional): `python3 tests/gpx_browser.py /path/to/extracted/core` requires Python Playwright and `/usr/bin/chromium`. Tests isolated real browser components, not a Nextcloud instance.

FIT browser test: `python3 tests/fit_browser.py /path/to/extracted/core`. Synthetic fixtures cover both byte orders, compressed timestamps, CRC, mixed import and exact original export. `python3 tests/install_progress.py` simulates Docker install control flow. Real device files and Nextcloud are separate integration tests.

ZIP browser test: `python3 tests/zip_browser.py /path/to/extracted/core`. Synthetic fixtures cover stored and deflated members, mixed GPX/FIT, recovered FIT labels, nested folders, member CRC, unsafe paths and limits.

### Sidebar UI regression (1.1.4)

`python3 tests/sidebar_browser.py /path/to/extracted/core` uses Chromium, the actual Core frontend and simulated list/settings responses. It checks drag and keyboard resizing, per-user preference, ellipsis, desktop/mobile app menu, place/list moves (including descendant exclusion), and temporary track rename/reorder. Browser-local storage and UUID are shimmed only in the isolated test. No live Nextcloud integration or CP21 claim.

### Ride detail and selection (1.1.5)
`python3 tests/ride_detail_browser.py /path/to/extracted/core` uses Chromium and synthetic GPX, with simulated localStorage because the test sandbox blocks navigation to a local origin. `fit_browser.py` also checks an independent single-session FIT fixture.

### Persistent tracks (1.1.7)
`php tests/track_service_mock.php` exercises the PHP domain service with test doubles and real temporary files (no real Nextcloud/DB). `python3 tests/tracks_persistent_browser.py /path/to/extracted/core` uses a synthetic 28-track ZIP and simulated storage; optionally pass a private ZIP containing the 19-ride test dataset as second argument. No private data is embedded. The tests do not verify native migrations or PHP ZipArchive against a live server.

### Version, settings and map selection (1.1.8)
`php tests/deployed_version.php` checks the deployed manifest version without cached Nextcloud metadata. `sidebar_browser.py` also checks collapsed settings categories, structured map diagnostics, actual canvas-line mouse selection, highlighting the corresponding row, fitting an offscreen route, and unchanged checked totals. The HTTP/settings service is simulated; these are not live Nextcloud integration tests.

### Track row interactions (1.1.9)
`sidebar_browser.py` checks the plain About tab label, floating menu placement above/below, Escape dismissal, and double-click inline rename with cancel/save. `tracks_persistent_browser.py` checks read-only double-click protection and persisted rename; the HTTP layer is simulated.

### Chart-map cursor (1.1.12)
`telemetry_browser.py` checks actual hover coordinates, missing GPS, time/distance axes, independence from checked tracks, no full refresh on normal hover, map reprojection, closing and teardown. `sidebar_browser.py` verifies the actual app driver reveals an off-screen point outside the detail card using a simulated Nextcloud server. No external map provider is needed for either test.

### Responsive ride detail (1.1.13)
`python tests/ride_detail_browser.py /path/to/core` checks percentages, resize/restore, 100% maximum, graph scaling above the former pixel cap and legacy preference conversion. `php tests/card_preferences_mock.php` checks isolated server-side preference read/save/clamping and compatibility; it does not replace a real Nextcloud test.

### Mobile sharing viewport (1.1.17)
`python3 tests/sharing_viewport_browser.py /path/to/extracted/core` uses Chromium and mocked ACL/search responses. It checks portrait, landscape, narrow viewport, simulated keyboard visualViewport, search results, granting/revoking permissions and resizing the open dialog. This is not a real-device or live Nextcloud test.

### Oprávnění cíle míst (1.1.18)

- `node tests/list_acl_adapter.cjs`: izolovaný test klientského adaptéru, aktuální práva, READ, neznámý cíl, odebrané EDIT a platný zápis.
- `php tests/core_read_acl_mock.php /path/to/core`: izolovaný test skutečné PHP služby ListsService a MutationLock s paměťovou simulací databáze; READ přímo, přes skupinu a zděděné, přesun, editace a smazání. Nenahrazuje integrační test Nextcloudu ani CP21.

### Navigační start a dialog (1.1.19)

`python3 tests/navigation_origin_browser.py /cesta/k/core` ověřuje URL Mapy.com a Google Maps v Chromiu s testovacími souřadnicemi, zamítnutou GPS, explicitním uloženým startem a rozložením dialogu na PC i mobilních viewports. Neotevírá skutečné externí služby ani nativní mobilní aplikace.

### Dotykový výsuvný panel (1.1.20)

`python3 tests/touch_sidebar_browser.py /cesta/k/core` ověřuje dotykové ovládání v Chromiu, šest velikostí viewportu včetně širokého tabletu, stálé ouško, nezměněnou šířku mapy, zavření ouškem, tlačítkem a pozadím, a inertní zavřený panel. Server je simulovaný.

### Live location 1.2.1
`php tests/live_location_policy.php` tests the real LiveLocationService using simulated OCP services and an in-memory query double, including ACL isolation, transactions, token expiry, revoked access, stop and cleanup. `node tests/live_location_sampling.cjs` tests runtime sampling. `python3 tests/live_location_browser.py /path/to/core` tests the real UI with simulated server and GPS. Native database migration, actual HTTP/CSRF, physical mobile devices, account deletion/recreation, multi-worker concurrency, background job scheduling and CP21 require integration tests before public release.

### Regression 1.2.2
`php tests/live_location_policy.php` uses an object implementing the public OCP `IParameter` interface, including the empty incoming endpoint path. The original 1.2.1 service fails with TypeError before any rows are returned. This is an isolated contract test, not a real database integration test.

### Private history 1.3.0
`php tests/location_history_policy.php` exercises the real PHP history service using OCP object parameters and a transactional in-memory double, including isolation from a real live-location ACL service, expiry, pagination, rollback and deletion. `php tests/location_history_migration.php` checks the native schema declaration against a fake schema wrapper. `python3 tests/location_history_browser.py /path/to/core` tests the real frontend with simulated HTTP and GPS. Actual database migration, concurrency, account deletion event, background job scheduling and CP21 remain integration requirements.

### 1.4.0 — history READ sharing
`php tests/location_history_policy.php` checks the real service with isolated OCP doubles (object parameters); includes snapshot cutoff, grant expiry, revocation, account and group-policy isolation. `php tests/location_history_migration.php` checks the additive ACL declaration. `python tests/location_history_browser.py /path/to/core` checks the real UI with simulated HTTP/GPS. None of these substitutes for Nextcloud integration or CP21.

## 1.5.0 family membership

- `php tests/family_policy.php` runs history regression and 28 isolated family checks using object-typed DB parameter doubles.
- `python tests/family_browser.py /path/to/core` and `--mobile` exercise membership with real Core dialogs and mocked HTTP; they do not prove Nextcloud integration.
- `php tests/location_history_migration.php` includes the additive family schema checks.

## 1.5.1 family relationships

`php tests/family_policy.php` additionally exercises confirmed relationships, independent participants, own date declaration, multiple adults, no GPS ACL inheritance, derived age cutoff and cleanup. `python tests/family_browser.py CORE [--mobile]` exercises the real UI with simulated HTTP. `php tests/location_history_migration.php` includes the additive relationship/age schema. These do not verify legal guardianship or actual Nextcloud integration.

`php tests/family_live_policy.php` (1.5.3) verifies the real family-only live session service with OCP doubles: consent, independent ordinary ACL, multiple recipients, token binding, revocation, age cutoff, relationship removal/rejoin and lease expiry. `tests/live_location_browser.py` also checks family selection and narrow viewport; `tests/family_browser.py` checks the revoke control. No actual Nextcloud database or device GPS is used.

## 1.5.5 account deletion regression

`php tests/live_location_policy.php` and `php tests/family_live_policy.php` check cleanup and recreated accounts using isolated OCP doubles. Actual Nextcloud event dispatch and concurrent requests remain integration tests. `tests/install_progress.py` reads target version from the manifest.

`python3 tests/sidebar_persistence_browser.py /path/to/extracted/core` (1.6.1) checks a fresh UI mount with a persisted localStorage test double, main accordion, hidden subsections, nested lists, fully collapsed state, separate accounts, malformed/blocked storage and the mobile drawer. Browser navigation is restricted in the test environment; actual URL reload and native storage are not verified here.

The ride detail browser test also checks the two-ride comparison, the shared distance axis, speed derived from GPX points, missing data and return to the single-ride view.

### Comparison table layout (1.7.2)

`python3 tests/comparison_layout_browser.py /path/to/extracted/core` checks long names across 24 rides, responsive chart axis labels, sticky metric labels and synchronized table scrolling at multiple widths. Synthetic browser test only.

## 1.7.6 account location sources

- `php tests/multi_device_policy.php`: actual services, OCP doubles, account/recipient isolation, registration, expiry, handover, detach/revoke, old epoch, single linked history, family grants.
- `python tests/multi_device_browser.py`: two separate Chromium contexts with shared simulated API/GPS and localStorage test doubles. Checks account synchronization, authorization, mobile selection, close/stop.
- `python tests/account_location_browser.py CORE`: real app and live module; simulated account/mobile and local GPS samples, My location action, marker and independent source status.
- The historical `live_location_browser.py` fixture fails on both 1.7.5 and 1.7.6 (first select is now the hidden group selector); it is not counted as passed. `group_workflow_browser.py` checks the current settings/group/linked workflow. Real Nextcloud/MariaDB, physical devices, actual storage/reload, multi-worker concurrency, native notifications and CP21 remain unverified.
