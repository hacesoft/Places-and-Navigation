# Lokální ověření 1.5.3 – 8. 12. 2026

- `php tests/family_live_policy.php`: 38 nových scénářů PASS (navíc spouští 59 existujících kontrol historie); izolované dvojníky OCP, nikoli integrační DB.
- `php tests/family_policy.php`: 138 kontrol PASS; `php tests/live_location_policy.php`: 33 kontrol PASS. Sady se částečně překrývají, proto se nesčítají.
- `php tests/location_history_migration.php`: 28 kontrol PASS. Simulovaná migrace zachovává dosavadní sloupce a tabulky, nový příznak má výchozí hodnotu 0; opakovaná migrace nic nepřidává.
- `node tests/live_location_sampling.cjs`: 11 PASS; `php tests/deployed_version.php`: PASS.
- `python tests/hds_smoke.py`: 25 PASS, 0 FAIL; 11 jazyků, 394 klíčů.
- Chromium s reálným Core 0.31.6, simulovaným HTTP a GPS: `live_location_browser.py` (7 scénářů včetně rodinného startu a úzkého okna), `family_browser.py` PC a mobil (7 scénářů v každém režimu): PASS.

Skutečná migrace Nextcloudu, kompletní simulace instalátoru, reálné souběžné DB požadavky, fyzická zařízení a CP21 v této etapě neověřeny. Nativní instalátor kontroluje i nový sloupec a tabulku. RAW-SOURCE není certifikované vydání.
