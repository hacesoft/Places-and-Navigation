# Kontroly 1.7.1 – 2026-12-10

Základ: skutečný archiv 1.7.0 z knihovny. Core 0.31.6. Lokální vývojový RAW-SOURCE, nikoliv certifikace.

| Kontrola | Výsledek |
|---|---|
| HDS smoke | 25/25, 11 jazyků, 449 klíčů |
| group_workflow_browser.py | PASS desktop a mobil 390 px, skupina, pozvánka, návrh příjemců, společný start a stop |
| ride_detail_browser.py | PASS, porovnání 2 a 3 jízd, zákaz při 1, výřezy obou grafů, běžný detail |
| map_gap_zoom_browser.py | PASS, skutečné mapové úsečky a hit test časové mezery GPX; syntetický dekódovaný FIT s pauzou; fit skutečných bodů |
| telemetry_browser.py | PASS, skutečný syntetický FIT a chování grafu |
| family_policy.php, family_live_policy.php, location_history_policy.php, live_location_policy.php | PASS, izolované PHP testy |
| location_history_migration.php, card_preferences_mock.php, deployed_version.php | PASS, izolované kontroly |
| live_location_sampling.cjs | PASS, 11 kontrol a backoff |

Přístup ke skupinovým historiím vyžaduje již platný individuální či rodinný grant. Běžný výběr skupiny přidává její současné potvrzené členy jako jednotlivé příjemce; nejde o dynamické skupinové ACL. Retenční volba bez mazání platí jen pro nové body. Živé sdílení a provázaný soukromý záznam vyžadují výslovný souhlas a viditelnou stránku. Záznam na pozadí, úplná instalační simulace, produkční Nextcloud, souběžné DB operace a CP21 nebyly v této etapě ověřeny.
