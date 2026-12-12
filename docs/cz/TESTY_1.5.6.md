# Navigace 1.5.6 – dílčí ověření (2026-12-08)

- PASS: místní HDS preflight 25/25, syntaxe PHP/JS/shell a shoda 405 klíčů v 11 jazycích.
- PASS: 9 izolovaných PHP sad a 2 Node.js sady (Core ACL test s cestou ke Core 0.31.6).
- PASS: Chromium se simulovaným API a Core 0.31.6: sidebar, touch_sidebar (6 rozlišení), live_location, location_history, family (PC a mobil). Nová kontrola záhlaví: dva stavové indikátory vedle verze, absence duplicitního nadpisu, výška záhlaví PC nejvýše 64 px.
- PASS: poll_retry_browser: skutečné JS moduly, simulované hodiny a chyby API. Nezávislé časovače, 30/60/120/300 s, obnovení 10 s po úspěchu, skrytí historie ukončí čtení. Platnost souřadnic a zneplatnění přístupu se neprodlužují.
- PASS: simulace Docker instalátoru test_success (19/19 kroků), test_hash_failure (poškozený staging odmítnut v kroku 08 před vypnutím aplikace). Kontrola SHA256 zdrojových runtime souborů lokálně, ve stagingu a v nasazeném webovém i cron kontejneru. Zkouška simulace používá sdílený svazek a mock vzdálené kontroly, nejde o skutečnou migraci ani důkaz funkce Docker na NAS. Ostatní scénáře instalátoru v této etapě nebyly spuštěny.
- NOT_VERIFIED: skutečný Nextcloud, skutečné kontejnery, všechny instalační rollback větve, CP21, zařízení a výkon při souběhu. RAW-SOURCE, nikoli certifikované vydání.

Odesílání GPS a pravidla oprávnění zůstávají beze změny. Instalátor vyžaduje sha256sum na hostiteli i v kontejnerech; při chybě kontroly instalaci odmítne. SHA256 kontroluje soulad obsahu se zdrojem, nikoli skutečně načtenou PHP OPcache.
