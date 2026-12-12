# Lokální ověření 1.5.4 – 8. 12. 2026

Výchozí archiv: hc_navigation-1.5.3-RAW-SOURCE.zip; Core 0.31.6. Syntetická data, dvojníky rozhraní OCP a HTTP, lokální Chromium. Nejde o CP21.

| Kontrola | Výsledek |
|---|---|
| `php tests/family_policy.php` | 148 PASS včetně 10 nových kontrol věkových upozornění a zděděných testů |
| `php tests/family_live_policy.php` | 97 PASS včetně zděděných testů historie |
| `php tests/location_history_migration.php` | 28 PASS, izolovaný dvojník schématu |
| `node tests/live_location_sampling.cjs` | 11 PASS |
| `python tests/family_browser.py CORE` | PASS, osm scénářů |
| `python tests/family_browser.py CORE --mobile` | PASS, osm scénářů na 390 × 840 |
| `python tests/live_location_browser.py CORE` | PASS |
| `python tests/location_history_browser.py CORE` | PASS |
| `python tests/hds_smoke.py` | 25/25 PASS |
| `python scripts/check-languages.py` | 11 jazyků, 405 klíčů |
| `php tests/deployed_version.php` | PASS, 1.5.4 |
| Instalátor, migrace, ikona | bitově shodné s 1.5.3 |
| Skutečný Nextcloud, souběh reálné DB, úplný instalátor, CP21 | NOT_RUN |

Přehled je snímek s časem ověření, nikoliv autorizační mechanismus. Upozornění jsou soukromá v aplikaci, bez doručení na pozadí. Dřívější oprávnění zůstávají nezměněna. Počty PHP testů se překrývají, nesčítat.
