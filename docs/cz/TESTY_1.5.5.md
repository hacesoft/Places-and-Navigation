# Navigace 1.5.5 – dílčí bezpečnostní audit (8. 12. 2026)

- Opraven chybějící posluchač odstranění účtu u živé polohy. Odstraňuje vlastní živý řádek, odchozí/příchozí běžné ACL a rodinné živé granty; nespouští žádné nové sdílení. Přesná identita příjemce a opakovaná kontrola při ukládání konfigurace.
- Nové izolované testy: 6 scénářů běžného živého sdílení a 5 kontrol rodinného živého sdílení, včetně zachování oprávnění ostatních příjemců.
- Aktualizována simulace instalátoru, cílová verze se čte z manifestu. Instalátor a migrace samotné nezměněny.
- 11/11 spuštěných PHP/Node sad úspěšně; živá poloha 39 kontrol, rodinná živá poloha 102 kontrol (včetně opakované historie), rodina 148, historie 59, deklarace migrací 28, dynamické vzorkování 11. Sady se překrývají.
- 14/14 spuštěných browser sad (Chromium, simulované služby): live_location, location_history, family, navigation_origin, ride_detail, touch_sidebar, sharing_viewport, gpx, fit, zip, telemetry, elevation, tracks_persistent, sidebar. Živý dialog prošel po opakování po prvním časovém limitu.
- HDS preflight 25/25, syntaxe a parita 11 jazyků (405 klíčů).
- Simulace instalátoru nedokončena (časový limit; test chybějícího Core prošel). Bez potvrzení instalace, rollbacku, souběhu DB, událostí odstranění účtu v reálném NC, CRON, skutečných mobilů a CP21.
- Oprávnění musí být ověřena na skutečném Nextcloudu včetně odstranění a opětovného založení účtu, souběžného zápisu/odvolání, DB kolace a selhání zámku. Vývojový RAW-SOURCE, nikoli certifikované vydání 2.0.0. Žádné změny GPS historie, rodičovské vzdálené spuštění či mobilní záznam na pozadí.
