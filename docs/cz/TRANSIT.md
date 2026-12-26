# Veřejná doprava

V **Nastavení → Veřejná doprava** vyber zemi nebo vlastní region a povol zdroje. Zapni **Zobrazit veřejnou dopravu na mapě** a použij **Uložit** nebo **Uložit nastavení dopravy**. Viditelnost vrstvy lze později přepínat i z nabídky **⋯**. Přibliž mapu alespoň na úroveň, kdy je vidět městská část nebo okolí obce. Klepnutím na zastávku otevřeš pěší plánovač k zastávce.

- **OpenStreetMap** zobrazuje zakreslené zastávky a skutečné vedení namapovaných linek. Používá veřejný server Overpass a sdílenou cache. Pokrytí závisí na zmapování oblasti a výsledky mohou být dočasně omezené.
- **Další zdroj** přijímá GeoJSON nebo GTFS Schedule (ZIP). Zadej buď přímou adresu HTTPS, nebo cestu k souboru v Nextcloudu, například `Doprava/berlin.zip`. Zadej také označení zdroje, které uvidí uživatel na mapě. Předvyplněné odkazy mají například PID, IDS JMK, celostátní české zastávky, Bratislava, Vídeň a Budapešť. Zastávky a linie se zobrazí podle obsahu zdroje.
- **DELFI** vyžaduje registraci. V německé záložce otevři odkaz **Registrace a přístup**, založ účet a jako přihlášený stáhni GTFS. Použij **Importovat GTFS ZIP nebo GeoJSON** a ulož nastavení dopravy.
- **Transport for London** má v záložce odkazy na dokumentaci a registraci. Pro mapu je ihned k dispozici OSM po zapnutí. Případný soubor z TfL musí být GeoJSON nebo GTFS Schedule. Nativní odpovědi TfL Unified API vyžadují převod.
- **Vlastní region** přidáš tlačítkem **Přidat region**. Hranice se předvyplní podle výřezu mapy v pořadí jih, západ, sever, východ. Doplň název, poznámku, informační odkazy a URL dat nebo cestu k souboru.

Nextcloud ukládá regiony, odkazy, volby zdrojů a filtry do jednoho uživatelského záznamu JSON. Vestavěný katalog je v `appinfo/transit-regions.json`. Běžnou konfiguraci upravuj ve formuláři. Klíče pro hlavičky **Authorization: Bearer** nebo **X-API-Key** ukládá správce přihlašovacích údajů Nextcloudu zvlášť. Do URL klíč nevkládej. Pro vlastní zdroj použij přímou adresu HTTPS bez přesměrování. Přednastavené zdroje OASA podporují ověřené přesměrování oficiálního katalogu. Pokud server globálně dovoluje místní adresy pro vzdálené služby, fungují přednastavené veřejné adresy. Pro vlastní URL použij import souboru.

Rozšířený zdroj má limit 8 MiB u GeoJSON a 64 MiB u standardního ZIP. Dva přednastavené celostátní české archivy mají limit 128 MiB. Podporované geometrie GeoJSON jsou `Point`, `LineString` a `MultiLineString`. Popisky se čtou z vlastností `name`, `ref` a `mode`. Druhy dopravy mohou být `bus`, `train`, `tram`, `subway`, `trolleybus`, `light_rail` a `ferry`. GTFS bez `shapes.txt` zobrazí zastávky. Vrstva zobrazuje mapová data, pro jízdní řády a aktuální odjezdy použij odkaz na poskytovatele.

Tlačítka **Exportovat nastavení do JSON** a **Načíst nastavení z JSON** přenášejí všechny regiony v jednom souboru. Import otevře koncept. Změny se projeví po uložení. Klíče API se do JSON nevkládají.

Při ručním importu se soubor uloží do tvých Souborů Nextcloudu do složky `Places and Navigation transit`. Konfiguraci regionu změny ovlivní až po uložení. U Ostravy jsou odkazy na ODIS a schémata DPO, pro celou ČR na původní data CIS JŘ a již převedené archivy GTFS pro autobusy a železnici. PDF, JDF ani NeTEx aplikace přímo neimportuje.

Při najetí na čáru nebo klepnutí zobrazí mapa označení linek ze zdroje, i když se překrývají. Při větším přiblížení jsou u značek vidět vybrané názvy zastávek. U GTFS bez geometrie lze z jízdních řádů zobrazit čísla linek u zastávky.

Přehled přípravy v nastavení nebo první výřez s povoleným zdrojem naplánuje zpracování GTFS a GeoJSON přes Nextcloud cron. To platí pro přednastavené zdroje, vlastní HTTPS adresy včetně zdrojů s API klíčem i soubory v Nextcloudu. Po přípravě mapa čte dlaždice z disku. Webové zdroje se kontrolují jednou za šest hodin. Podporuje-li zdroj ETag nebo Last-Modified, při nezměněných datech stačí podmíněný požadavek. Při výpadku se zobrazuje poslední platná generace. Nahraný soubor se znovu připraví po změně souboru nebo oblasti. OpenStreetMap přes Overpass používá vlastní cache dotazovaných výřezů.

Klepnutím na trasu připneš popisek i při opuštění mapy ukazatelem. Zavřeš jej tlačítkem **×**, klávesou **Esc** nebo kliknutím do prázdné mapy. Při nedostupnosti doplňkového OpenStreetMap se nadále zobrazí dostupná data GTFS. Tlačítko **Zkusit znovu** obnoví jen neúspěšný zdroj. Po přetížení Overpassu se servery dotazují znovu nejdřív za minutu a podle dostupnosti použijí dříve uložený výřez.

Každá linka má na mapě barvu z dat poskytovatele nebo stálou náhradní barvu. Přesně společné úseky se kreslí souběžnými pruhy. Pro barevnou čáru linky musí zdroj dodat její skutečnou geometrii.

## Zahraniční zdroje a hranice

Sekce **Příprava dopravních dat** ukazuje stav všech zapnutých souborových zdrojů účtu i mimo aktuální výřez. Po zapnutí nebo výměně zdroje se příprava spustí přes plánovač Nextcloudu. Mapa začne číst hotovou generaci automaticky. Stav vyjadřuje procenta dané fáze tam, kde známe její velikost.

Overpass je volitelný doplněk pro výřez mapy. Vrací zastávky, stanice, nástupiště a mapové průběhy vedené v OpenStreetMap. Úspěšný výřez se používá 12 hodin bez obnovy a při potížích s obnovou může dřívější kopie sloužit do sedmi dnů od stažení, pokud je stále v cache. Připravené souborové zdroje používají vlastní místní index.

Záhřeb, chorvatská železnice, Athény a Budapešť mají přednastavené veřejné GTFS. U Puly a trajektů Jadrolinija vyžadují stažení dat účty poskytovatelů. Po stažení lze ZIP importovat v nastavení. Při chybějící geometrii poskytovatele se zobrazují zastávky. Athénské archivy mohou mít prošlou platnost jízdního řádu. Nizozemské OpenOV má informační odkaz, protože jeho celostátní archiv momentálně přesahuje limit aplikace.

Přibalená geometrie v `src/appinfo/regional-boundaries/` slouží pouze k vykreslení hranic. Česko vychází z RÚIAN (ČÚZK, CC BY 4.0). Slovensko, Rakousko, Německo, evropské Nizozemsko, Řecko a Chorvatsko používají Natural Earth v5.1.2 (public domain). Maďarské župy vycházejí z geoBoundaries (CC0), hranice Budapešti z Natural Earth. Řecká vrstva zahrnuje 13 regionů a samostatný Athos. Každý soubor uvádí původ a podmínky použití. Jde o výkresovou geometrii se dvěma úrovněmi zjednodušení.
