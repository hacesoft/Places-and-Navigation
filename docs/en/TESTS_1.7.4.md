# Tests 1.7.4 – 2026-12-11

- PHP family_notification_policy.php: PASS, isolated OCP doubles with actual domain service/notifier; sending, POST actions, identity and stale-token checks, accept, decline, revoke, resend, delivery failure, dissolution.
- PHP family_policy.php, family_live_policy.php, live_location_policy.php: PASS; overlapping suites.
- PHP location_history_migration.php: PASS; isolated additive schema and idempotence.
- Chromium group_workflow_browser.py: PASS on desktop and 390px mobile with mocked API; includes resend from group details.
- hds_smoke.py: 25/25; check-languages.py: 11 locales, 456 keys; deployed_version.php: PASS 1.7.4.
- Native Nextcloud bell delivery/actions, actual database migration, complete installer and CP21: not run.
