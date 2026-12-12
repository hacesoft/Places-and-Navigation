# Lokální ověření 1.5.0 – 8. 12. 2026

Výchozí archiv: hc_navigation-1.4.0-RAW-SOURCE.zip. Core 0.31.6.

| Kontrola | Skutečný výsledek |
|---|---|
| `python tests/hds_smoke.py` | 25/25 PASS, lokální preflight |
| `php tests/family_policy.php` | 28/28 rodinné kontroly + 59/59 historie, izolované dvojníky OCP |
| `php tests/live_location_policy.php` | 33/33 PASS, izolované dvojníky OCP |
| `node tests/live_location_sampling.cjs` | 11/11 PASS |
| `php tests/location_history_migration.php` | 14/14 PASS celkem, z toho 5 nových pro rodiny, izolované schéma |
| `python tests/family_browser.py CORE` | PASS, desktop, skutečné UI Core, simulované HTTP |
| `python tests/family_browser.py CORE --mobile` | PASS, 390 × 840 px, simulované dotykové ovládání a HTTP |
| `python tests/touch_sidebar_browser.py CORE` | PASS, regresní test ouška |
| `python tests/location_history_browser.py CORE` | PASS při opakovaném běhu, předchozí běh ukončen časovým limitem |
| `python scripts/check-languages.py` | PASS, 11 jazyků, 375 klíčů každý |
| `python tests/install_progress.py` | NOT_VERIFIED, časový limit 14 s |
| Skutečná instalace, databáze, reálné mobilní zařízení, CP21 | NOT_RUN |

Bajtově nezměněny: originální ikona, JS GPS tras, živého sdílení a historie, služby živé polohy a historie, všechny předchozí migrace. Nová migrace přidává pouze dvě tabulky členství. Instalátor rozšířen o nový JS a read-only kontrolu tabulek. Rodinné členství neposkytuje žádný přístup k poloze. Opatrovnické vztahy, datum narození a automatický přechod v 18 letech zatím NEIMPLEMENTOVÁNY. Vývojový RAW-SOURCE, nikoli certifikované vydání.
