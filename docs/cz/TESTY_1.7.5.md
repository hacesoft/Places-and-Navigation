# Kontroly 1.7.5 – 2026-12-11

Oprava neúspěšné migrace 017004Date20261211070000: Nextcloud odmítl nový NOT NULL řetězcový sloupec s prázdnou výchozí hodnotou. Sloupec invite_token je nyní nullable, výchozí hodnota NULL. Identifikátor migrace je zachován pro její opakování. Stará členství a pozvánky se nepřepisují; k nové notifikaci je nutné pozvánku znovu odeslat.

- Regresní kontrola deklarace sloupce na původní verzi: očekávaný FAIL.
- `php tests/location_history_migration.php`: 31/31 (simulované schéma, opakování migrace a zachování původních sloupců).
- `php tests/family_notification_policy.php`: 89/89 (včetně zděděné sady historie a šesti nových kontrol starých členství s NULL tokenem).
- `php tests/family_policy.php`: 160/160 (izolované testy; sady se překrývají).
- `php tests/deployed_version.php`: PASS 1.7.5.
- `python3 scripts/check-languages.py`: PASS 11 jazyků, 456 klíčů.
- `python3 tests/hds_smoke.py`: PASS 25/25.

Skutečná migrace Nextcloud/MariaDB, instalátor, zvoneček a CP21: NOT_RUN. Regresní test schématu není náhradou skutečné migrace. Při dalším pokusu uchovat zálohu a neprovádět ruční zásahy do databáze.
