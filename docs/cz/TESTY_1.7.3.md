# Kontroly 1.7.3 – 2026-12-10

Základ: archiv Navigace 1.7.2. Core 0.31.6. Vývojový RAW-SOURCE, nikoli certifikace.

| Kontrola | Výsledek |
|---|---|
| map_gap_zoom_browser.py | PASS: GPX časová mezera, FIT pauza, obousměrné přepnutí bez ručního překreslení, klikatelnost geometrie, výřez a návrat |
| group_workflow_browser.py (PC + mobil) | PASS: správa skupin v nastavení, historie z panelu, opakované uložení hlavního nastavení i poddialogů, zachování otevřených kategorií, ruční zavření, zavření při pagehide, provázané sdílení a historie |
| comparison_layout_browser.py | PASS: 24 jízd, názvy, posuvník a vodorovná osa |
| ride_detail_browser.py | PASS: porovnávání, detail, výřez, kurzory, preference |
| navigation_origin_browser.py | PASS: navigace a dialogy |
| sharing_viewport_browser.py | PASS: sdílení míst na mobilu, klávesnice, otočení |
| hds_smoke.py | 25/25 |
| check-languages.py | PASS, 11 jazyků, 450 klíčů |
| deployed_version.php | PASS, 1.7.3 |

Chromium používá syntetické GPS body a simulované API. Nebyly spuštěny všechny historické testovací sady, úplná simulace instalátoru ani CP21. Na skutečném Nextcloudu není verze ověřena. PHP služby, databázové migrace, ikona a instalátor se nemění. V režimu porovnání nadále existují různé styly čar pro rozlišení jízd; nejde o přerušení záznamu. Spojení přes mezery je pouze vizualizace, ne skutečně naměřená trasa.
