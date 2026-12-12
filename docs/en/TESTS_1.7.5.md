# Tests 1.7.5 – 2026-12-11

Fix migration 017004Date20261211070000 after Nextcloud rejected a NOT NULL string with an empty default. invite_token is nullable, default NULL; the migration identifier remains unchanged for retry. Existing memberships and invitations are not rewritten; resend an older invitation to create a new notification.

- Regression check of the column declaration against the original version: expected FAIL.
- `php tests/location_history_migration.php`: 31/31 (mock schema, repeat migration and existing columns).
- `php tests/family_notification_policy.php`: 89/89 (including inherited history tests and six new legacy NULL-token checks).
- `php tests/family_policy.php`: 160/160 (isolated tests; suites overlap).
- `php tests/deployed_version.php`: PASS 1.7.5.
- `python3 scripts/check-languages.py`: PASS 11 locales, 456 keys.
- `python3 tests/hds_smoke.py`: PASS 25/25.

Actual Nextcloud/MariaDB migration, installer, notification bell and CP21: NOT_RUN. Mock schema tests do not replace a real upgrade. Keep the backup and avoid manual database changes before retrying.
