# Kontroly 1.7.6 – 2026-12-11

Vývojový RAW-SOURCE, nikoliv certifikovaný release.

- `php tests/multi_device_policy.php`: PASS, 100 kontrol včetně 67 zděděných kontrol historie a 33 nových kontrol více zdrojů. Simulované OCP/DB. Souběžné zdroje, souhlas, oprávnění, přesnost, izolace účtů, odpojení, odvolání, generační ochrana, soukromá historie a rodinný rozsah.
- `php tests/location_history_migration.php`: PASS 34 kontrol, včetně nullable sloupce a idempotence; skutečná DB nebyla použita.
- `php tests/live_location_policy.php`, `php tests/family_live_policy.php`, `php tests/family_notification_policy.php`, `php tests/deployed_version.php`: PASS izolované regrese (sady se překrývají).
- `node tests/live_location_sampling.cjs`: PASS.
- `python tests/multi_device_browser.py`: PASS, dva kontexty Chromia, simulované API/GPS a úložiště.
- `python tests/account_location_browser.py CORE`: PASS, skutečné tlačítko Moje poloha, mobilní zdroj, lokální měření nepřepíše mobilní zdroj, návrat na místní měření.
- `python tests/group_workflow_browser.py CORE`, `python tests/navigation_origin_browser.py CORE`: PASS.
- `python tests/install_progress.py ProgressTests.test_success`: PASS (simulovaný Docker, 19 kroků, nikoliv skutečná instalace).
- `python tests/hds_smoke.py`: PASS 25/25, 11 jazyků/470 klíčů.
- FAIL historická sada `live_location_browser.py`: čeká na první select (skrytý výběr skupiny). Stejné selhání reprodukováno v nezměněném 1.7.5; není vydáváno za PASS. Aktuální skupinová a vícezařízení sada prošla.

**NOT_RUN / NOT_VERIFIED**: skutečný Nextcloud/MariaDB a upgrade, skutečné GPS a oprávnění prohlížečů na PC/mobilu, reálné souběžné PHP požadavky, fyzická zařízení, CP21, nativní zvoneček. Veřejné vydání vyžaduje integrační kontrolu. Nové sdílení funguje pouze při otevřené viditelné aplikaci a jednorázovém povolení každého zdroje. Bez vzorků 90 s expirace; žádná aktivace na dálku, žádné sledování na pozadí.
