# Kontroly 1.7.4 – 2026-12-11

- PHP `family_notification_policy.php`: PASS (izolované dvojníky OCP, skutečná doménová služba a notifier; ověřené odeslání, akce POST, odmítnutí cizího a starého identifikátoru, přijetí, odmítnutí, odvolání, opětovné odeslání, chyba doručení, zrušení skupiny).
- PHP `family_policy.php`, `family_live_policy.php`, `live_location_policy.php`: PASS, včetně původních regresí; sady se překrývají.
- PHP `location_history_migration.php`: PASS, izolované schéma, přidání sloupce invite_token a opakovaná migrace.
- Chromium `group_workflow_browser.py`: PASS desktop a mobil 390 px, mock API; včetně opětovného odeslání z podrobností skupiny.
- `hds_smoke.py`: 25/25, `check-languages.py`: 11 jazyků, 456 klíčů, `deployed_version.php`: 1.7.4 PASS.
- Skutečné doručení Nextcloud Notifications, skutečné akce zvonečku, migrace na MariaDB/Nextcloudu, kompletní instalační test a CP21: neprovedeno.
