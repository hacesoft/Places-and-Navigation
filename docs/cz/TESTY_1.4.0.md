# Lokální ověření 1.4.0 – 8. 12. 2026

Vývojový RAW-SOURCE, nikoli výsledek CP21 nebo podpis Publisheru.

| Kontrola | Výsledek |
|---|---|
| `python tests/hds_smoke.py` | 25/25 PASS |
| `php tests/location_history_policy.php` | 59/59 PASS, izolované dvojníky OCP |
| `php tests/live_location_policy.php` | 33/33 PASS, izolované dvojníky OCP |
| `node tests/live_location_sampling.cjs` | 11/11 PASS |
| `php tests/location_history_migration.php` | 9/9 PASS, izolované schéma |
| `php tests/deployed_version.php` | PASS |
| `python scripts/check-languages.py` | 11 katalogů, 356 klíčů, shoda JS/JSON a placeholderů |
| `location_history_browser.py` | PASS, skutečné UI Core, simulované API/GPS; explicitní grant, odvolání, GPX souběžně s historií, automatické přezkoušení přístupu |
| `live_location_browser.py` | PASS |
| `touch_sidebar_browser.py` | PASS, 6 viewportů |
| `sharing_viewport_browser.py` | PASS |
| `ride_detail_browser.py` | PASS |
| `install_progress.py` | NOT_VERIFIED, timeout 18 s, první scénář Core failure PASS |
| Skutečný Nextcloud/MariaDB, migrace při instalaci i aktualizaci, skutečný CRON, mazání účtu a souběh požadavků | NOT_RUN |
| CP21 a úplné HDS vydávací brány | NOT_RUN |

Ikona, existující modul živé polohy, modul GPS tras a migrace 1.3.0 byly porovnány bajtově s 1.3.0 a zůstávají nezměněné. Nová migrace přidává pouze tabulku hc_nav_hist_acl. Oprávnění platí pouze pro existující vybrané období a nejvýše 24 h; budoucí body nejsou zahrnuty. Rodinné role, trvalé sdílení historie a převod historie na samostatný GPX soubor nejsou implementovány.
