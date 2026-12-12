# Navigation 1.6.1 – local verification (2026-12-09)

- `sidebar_persistence_browser.py`: PASS, five scenario groups: restoring main and nested sections and lists; fully collapsed state and reopening; account isolation; invalid or blocked storage; mobile drawer.
- Real Core 0.31.6 and Navigation frontend in Chromium, simulated server responses and a persisted localStorage double across fresh documents. URL navigation was blocked in the environment; actual URL reload and native localStorage remain unverified.
- `touch_sidebar_browser.py`: PASS, six viewport sizes.
- `hds_smoke.py`: 25/25, 11 languages, 414 keys. `deployed_version.php`: PASS, 1.6.1.
- Preferences are local to the account and browser; no device synchronization. First launch without saved preferences uses the 1.6.0 default accordion state. Map filtering, permissions and sharing sessions are unaffected. Global settings dialog categories are outside the scope of this change.
- Actual Nextcloud, complete installer, other regression suites and CP21: NOT_RUN.
