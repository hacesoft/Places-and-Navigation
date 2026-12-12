# Tests 1.7.3 – 2026-12-10

Base: Navigation 1.7.2 archive; Core 0.31.6. Development RAW-SOURCE, not certification.

- map_gap_zoom_browser.py: PASS, GPX time gap, FIT timer pause, switching both ways without manual redraw, hit geometry, section zoom and reset.
- group_workflow_browser.py (desktop and mobile): PASS, group administration in settings, history in sidebar, repeated saves without closing parent or preference dialog, preserved open categories, explicit close and pagehide, linked sharing and recording.
- comparison_layout_browser.py: PASS, 24 rides, titles, scrolling, horizontal axis.
- ride_detail_browser.py: PASS, detail, comparison, zoom, cursors and preferences.
- navigation_origin_browser.py: PASS, navigation and dialogs.
- sharing_viewport_browser.py: PASS, mobile sharing, keyboard and orientation changes.
- hds_smoke.py: 25/25; check-languages.py: PASS, 11 locales, 450 keys; deployed_version.php: PASS, 1.7.3.

Isolated Chromium with synthetic GPS and mocked APIs, not a live Nextcloud. Not all historical test suites were run; full installer simulation and CP21 were not run. PHP services, migrations, installer and original icon unchanged. Comparison line styles remain distinct and are not recording interruptions. Joining gaps is a visualization only, not measured travel.
