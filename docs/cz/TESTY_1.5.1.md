# Lokální ověření 1.5.1 – 8. 12. 2026

Vývojový RAW-SOURCE, nikoli výsledek CP21 nebo podpis Publisheru.

| Test | Výsledek |
|---|---|
| `php tests/family_policy.php` | 32/32 vztahy, 28/28 členství, 59/59 historie; izolované dvojníky OCP |
| `php tests/live_location_policy.php` | 33/33 izolované kontroly |
| `node tests/live_location_sampling.cjs` | 11/11 |
| `php tests/location_history_migration.php` | 19/19 deklarace schématu, izolovaný dvojník |
| `python tests/family_browser.py CORE` | PASS, skutečné UI a Core, simulované HTTP |
| `python tests/family_browser.py CORE --mobile` | PASS, 390 × 840 px, simulované HTTP a dotyk |
| `python tests/live_location_browser.py CORE` | PASS, simulované HTTP/GPS |
| `python tests/location_history_browser.py CORE` | PASS, simulované HTTP/GPS |
| `python scripts/check-languages.py` | PASS, 11 jazyků, 387 klíčů |
| `python tests/hds_smoke.py` | 25/25 lokální kontroly |
| `python tests/install_progress.py` | Časový limit; test chybějícího Core prošel, úplný běh nedokončen |

Skutečný Nextcloud, migrace skutečné DB, souběh procesů, nativní událost smazání účtu a CP21: NOT_VERIFIED. Vztahy a věková hranice nejsou GPS ACL. Datum je deklarované subjektem; ověření právního vztahu ani oprava omylem zadaného data zatím neexistují. Hranice se vyhodnocuje v UTC při každém čtení vztahu.
