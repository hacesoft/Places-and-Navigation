# Kontroly 1.7.2 – 2026-12-10

Základ: archiv Navigace 1.7.1. Core 0.31.6. Vývojový RAW-SOURCE, nikoli certifikace.

| Kontrola | Výsledek |
|---|---|
| comparison_layout_browser.py | PASS: 24 jízd, dlouhé názvy bez mezer, dva řádky, plný název v title, pevný první sloupec, posuvník oběma směry, mapa 300/480/1100 px, automatické skrytí posuvníku bez přetečení, vodorovná osa bez překrytí |
| ride_detail_browser.py | PASS: porovnávání více jízd, výřez, kurzory a běžný detail |
| map_gap_zoom_browser.py | PASS: přerušení GPX/FIT, hit-test, výřez mapy |
| hds_smoke.py | 25/25 |
| check-languages.py | PASS, 11 jazyků, 450 klíčů |
| deployed_version.php | PASS, 1.7.2 |

Chromium používá syntetická data a izolovanou aplikaci, nikoliv skutečný Nextcloud. CP21 a instalační test nebyly provedeny. PHP služby, databázové migrace a instalátor se nemění.
