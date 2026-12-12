# Tests 1.7.2 – 2026-12-10

Base: Navigation 1.7.1 archive; Core 0.31.6. Local development RAW-SOURCE, not certification.

- comparison_layout_browser.py: PASS, 24 rides with long unbroken names, two-line clamp and full title, sticky metric labels, bidirectional scroll, 300/480/1100px map, slider hidden without overflow, nonoverlapping horizontal axis labels.
- ride_detail_browser.py: PASS, multi-ride comparison, section zoom, cursors and ordinary ride detail.
- map_gap_zoom_browser.py: PASS, GPX/FIT gaps, map hit testing and section zoom.
- hds_smoke.py: 25/25; check-languages.py: PASS, 11 locales, 450 keys; deployed_version.php: PASS, 1.7.2.

Isolated Chromium with synthetic data, not a live Nextcloud. Installer and CP21 not run. PHP services, migrations and installer unchanged.
