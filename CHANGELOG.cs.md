# Přehled změn

## 2.0.0 (2026-12-26)

Souhrn změn pro uživatele aktualizující z verze 1.8.17.

- **Navigace na libovolnou adresu.** Z výsledku hledání otevřete plánovač s předvyplněným cílem. Adresu můžete zadat i přímo v plánovači. Po výpočtu lze trasu sledovat podle GPS v otevřené aplikaci nebo předat externí navigaci.
- **Veřejná doprava na mapě.** Zapněte zastávky a linky podle země a zdroje. Přibyly přednastavené zdroje v Česku, na Slovensku, v Rakousku, v Řecku, Chorvatsku a Maďarsku, odkazy pro další země, celostátní české zastávky a podpora trajektů podle dostupných dat.
- **Vlastní dopravní zdroje.** Importujte GTFS ZIP či GeoJSON, připojte soubor ze svého Nextcloudu nebo nastavte vzdálenou adresu. Vlastní oblasti i nastavení přenesete v JSONu. Klíče API se ukládají zvlášť a do přenosu se nezahrnují.
- **Přehled přípravy dat.** Plánovač Nextcloudu připravuje místní mapové výřezy a webové zdroje kontroluje na pozadí. V nastavení vidíte stav všech zapnutých souborových zdrojů a měřená procenta. Při výpadku zůstávají poslední dostupná data. Overpass má samostatnou mezipaměť a vlastní stav.
- **Čitelnější zastávky a linky.** Při najetí nebo klepnutí uvidíte označení linek. Popisky lze připnout. Podle preference vykreslíte linky jednotlivými barvami, jednou společnou barvou nebo zobrazíte jen zastávky. U nedostupných zdrojů lze zobrazit příčinu a zopakovat načtení.
- **Regionální hranice osmi zemí.** Samostatné přepínače pro Česko, Slovensko, Rakousko, Německo, Nizozemsko, Řecko, Chorvatsko a Maďarsko. Aplikace načítá přibalenou geometrii po zemích. České souřadnice jsou v čitelném víceřádkovém JSONu.
- **GPS trasy podle výběru.** Trasy jsou při prvním použití skryté a účet si pamatuje, které jste zapnuli. Ukládání dopravních voleb se sjednotilo s hlavním tlačítkem Uložit.

Pro Nextcloud 35 s PHP 8.3+ a zapnutým HC Shared App Core 0.31.7+. Dopravní data jsou mapová vrstva. Jízdní řády a aktuální odjezdy ověřujte u poskytovatele.

## 1.9.14 (2026-12-26)

- Přidány hranice pro osm zemí a zdroje pro Athény, Chorvatsko a Budapešť. Průběh přípravy všech zapnutých zdrojů se zobrazuje i mimo oblast mapy.

## 1.9.13 (2026-12-26)

- Veřejná doprava zobrazuje fázi přípravy a měřená procenta. Výpadek Overpassu je ve vlastních podrobnostech. České zdroje a přepínač hranic krajů mají společnou záložku.

## 1.9.12 (2026-12-25)

- Hlavní tlačítko Uložit ukládá i upravené zdroje veřejné dopravy. Hranice krajů se načítají přes rozhraní Nextcloudu a jejich viditelnost se ukládá samostatně.

## 1.9.11 (2026-12-25)

- Po prvním použití připraví Nextcloud cron dlaždice pro všechny povolené souborové zdroje GTFS a GeoJSON. Mapa je dál čte z disku. Webové zdroje včetně těch s klíčem se obnovují podmíněně a při výpadku zůstávají poslední platné výřezy.

## 1.9.10 (2026-12-25)

- Volitelná vrstva hranic všech 14 krajů ČR. Data ČÚZK jsou přibalena k aplikaci a volba zobrazení se ukládá k účtu.

## 1.9.9 (2026-12-25)

- Časové limity Overpassu platí pouze pro dotazovaný výřez. Mapa rozliší nevyžádaný výřez, předchozí chybu a zobrazení dříve uložených dat po neúspěšné obnově.

## 1.9.8 (2026-12-25)

- GPS trasy začínají skryté a zapnuté trasy se ukládají k účtu. Hlášení dopravy jde rozbalit myší a zobrazuje příčinu výpadku odděleně od atribuce. Přidány celostátní zastávky autobusů, MHD a železnice s místním indexem.

## 1.9.7 (2026-12-24)

- V nastavení veřejné dopravy lze linky barevně rozlišit, kreslit jednou barvou nebo skrýt. Zastávky se při velkém počtu vybírají z celého výřezu. Stavový panel uvádí názvy nedostupných zdrojů.

## 1.9.6 (2026-12-24)

- Značky a popisky zastávek se rozmisťují bez překryvu. Stav dopravy je nad měřítkem. Linky se stejnou barvou zdroje se rozlišují a GTFS zachová všechny linky vedené stejnou trasou.

## 1.9.5 (2026-12-24)

- Veřejné i importované GTFS se převádějí do místních mapových výřezů. Plánovač kontroluje veřejné archivy podmíněným HTTP požadavkem. Linky používají vlastní barvu a společné úseky se vykreslují souběžnými pruhy.

## 1.9.4 (2026-12-24)

- Kliknutí připne popisek dopravní linky pro snímek obrazovky. Při výpadku Overpassu zůstává dostupná vrstva jízdních řádů, chyba je v rozbalitelných podrobnostech a opakování se týká jen neúspěšného zdroje.

## 1.9.3 (2026-12-23)

- Opraveno stahování IDS JMK, přidána disková cache veřejných GTFS a oddělené načítání OpenStreetMap. Dopravní mapa má jednotné zastávky s názvy a popisky linek při najetí nebo klepnutí.

## 1.9.2 (2026-12-23)

- Předvyplněné adresy ověřených GTFS zdrojů, viditelné odkazy ke stažení a registraci, přímý import GTFS/GeoJSON a konkrétní chyby zdrojů veřejné dopravy.

## 1.9.1 (2026-12-23)

- Přepínatelná vrstva veřejné dopravy s regionálními zdroji, zastávkami a trasami. Uživatelská konfigurace podporuje vlastní regiony, OpenStreetMap, GeoJSON a GTFS.

## 1.9.0 (2026-12-23)

- Vydání navazuje na verzi 1.8.18. Zahrnuje plánování trasy na zadanou adresu a sledování trasy podle GPS přímo v aplikaci.

## 1.8.18 (2026-12-22)

- Do cíle trasy lze zadat adresu i bez uložených míst. Z výsledku hledání lze otevřít plánovač s předvyplněným cílem.

## 1.8.17 (2026-12-17)

- Akce Sledovat trasu u plánované trasy a v detailu jízdy ukazuje zbývající vzdálenost, směr pokračování, sjetí z trasy a dosažení cíle. Vyhodnocení běží z místního GPS v otevřené aplikaci.

## 1.8.16 (2026-12-17)

- Klepnutí na vypočtenou trasu nebo tlačítko Spustit navigaci otevře výběr Mapy.com a Google Maps. Odkaz předá start, cíl, způsob dopravy a průjezdní body.

## 1.8.15 (2026-12-17)

- Hlavní tlačítko Vypočítat trasu v aplikaci zobrazí výsledek na mapě Navigace. Odkazy do externích map mají samostatnou rozbalovací sekci. Plánovač rozlišuje nedostupný výpočet, chybějící nastavení a vyčerpaný limit požadavků.

## 1.8.14 (2026-12-16)

- Dialog Naplánovat trasu nově zobrazuje náhled z Mapy.com s délkou, odhadem času a až 15 průjezdními body. Náhled používá Core 0.31.7 a spotřebovává kredity podle tarifu Mapy.com.

## 1.8.13 (2026-12-16)

- Na mobilu tlačítko růžice přepíná sever nahoře a směr pohybu nahoře. Ruční posun pozastaví sledování a Moje poloha ho obnoví. Průhlednost růžice nastavíte ve Vzhledu mapy.

## 1.8.12 (2026-12-15)

- Nativní migrace fotografií uvádí názvy tabulek přímo, aby je Publisher mohl při kontrole CP21 porovnat s databází. Tabulky, sloupce a indexy mají stejnou definici.

## 1.8.11 (2026-12-15)

- Pod průběhem indexace je součet podporovaných fotografií, počet s GPS v indexu a jejich procentní podíl. Videa se nezapočítávají.

## 1.8.10 (2026-12-15)

- Fotografie a videa po otevření obnoví poslední zobrazení v aktuálním prohlížeči. V nastavení fotografie lze zvolit start se skrytou vrstvou.

## 1.8.9 (2026-12-15)

- Nastavení → Vzhled mapy umožňuje vypnout digitální přiblížení (výchozí zapnuto). Vypnutí omezí mapu na úroveň 19. Časové období nabízí posuvníky, režim jednoho dne a kalendář s časem. Dočasná paměť dlaždic a úplných výřezů, postupné načítání náhledů a větší navazující stránky médií.

## 1.8.8 (2026-12-15)

- Přiblížení všech vrstev až na úroveň 22 a měřítko v pravém dolním rohu. Úrovně 20–22 zvětší podklad úrovně 19 dvakrát, čtyřikrát nebo osmkrát bez nových mapových detailů. Trasy, místa a fotografie používají aktuální měřítko. Výchozí přiblížení lze uložit v rozsahu 2–22.

## 1.8.7 (2026-12-15)

- Fotografie a videa z viditelné části mapy se zobrazují podle data vpravo vedle mapy. Při šířce mapového prostoru do 720 px se panel zobrazí dole.

## 1.8.6 (2026-12-15)

- Kliknutí na skupinu při oddálení přiblíží mapu. Při drobném posunu se znovu využijí ověřené body z okolí výřezu.

## 1.8.5 (2026-12-15)

- Náhledy přímo na mapě s počtem v rohu. Přiblížení rozdělí blízká místa, kliknutí otevře galerii na zobrazeném snímku. Výřez se načítá postupně až do 5 000 záznamů.

## 1.8.4 (2026-12-14)

- Kompaktní záložky nastavení, výběr více složek v Nextcloudu a samostatný průběh indexace každého zdroje. Spustit indexaci zahájí krátkou dávku, další práci přebírá plánovač. [Návod a vysvětlení ukazatelů](docs/cz/PHOTOS.md)

## 1.8.3 (2026-12-14)

- Nastavení je rozdělené do karet. V části Fotografie a videa klikněte na pole složky, vyberte adresář a uložte nastavení. Zdroj zahrnuje i podsložky. Pořadí čtyř karet vlevo změníte přetažením úchytu ⠿ nebo kliknutím na něj a výběrem šipky. Pořadí se ukládá k účtu. V nabídce Nextcloudu je barevná ikona. Na Dashboardu lze přes Přizpůsobit přidat widget Místa & navigace se zkratkami na všechny čtyři karty.

## 1.8.2 (2026-12-14)

- Instalátor kontroluje photos.js ve zdrojích, pracovní kopii i v kontejnerech web a cron. Ověřuje také tabulky indexu médií.

## 1.8.1 (2026-12-14)

- Vrstva Fotografie a videa podporuje více obrazových formátů i videa s uloženou polohou. Přibyl filtr typu média a přehrávač. [Podporované formáty a postup aktualizace](docs/cz/PHOTOS.md)

## 1.8.0 (2026-12-14)

- Samostatná vrstva fotografií JPEG s GPS, skupinami náhledů a filtrem podle podsložky, období nebo času jízdy. Správce ovládá dávkovou indexaci v nastavení. [Návod a API](docs/cz/PHOTOS.md)

## 1.7.6 (2026-12-11)

- Stav sdílení patří účtu. Každý prohlížeč je výslovně povolen v Nastavení → Moje zařízení; až 16 zdrojů, s možností odvolání. Přihlášení samotné GPS přístup neuděluje.
- Moje poloha použije nejpřesnější čerstvý vzorek sdíleného účtu; po odpojení telefonu se použije dostupný náhradní zdroj, je-li čerstvý. Přibližná poloha do 10 km se smí zobrazit s přesností, do soukromé historie se ukládají jen vzorky do 100 m.
- Zavření jedné stránky odpojí její zdroj; vypnutí sdílení ukončí relaci účtu. Bez nových vzorků relace po 90 s vyprší. Žádné automatické zapnutí po vypršení, žádné sledování na pozadí nebo při zamknutí telefonu.
- Při povoleném ukládání historie zapisuje server jediný vybraný zdroj, s původní retencí a frekvenčním limitem. Samostatný soukromý záznam zůstává oddělený; režim více zařízení nezakládá nové ACL. Migrace přidává nullable sloupec devices_json.

## 1.7.5 (2026-12-11)

- Oprava migrace pozvánek: sloupec invite_token je volitelný (NULL), takže starší členství zůstávají zachována a Nextcloud může zopakovat neúspěšnou migraci.

## 1.7.4 (2026-12-11)

- Nové pozvánky do skupin se odesílají jako nativní oznámení Nextcloudu s akcemi Přijmout a Odmítnout. Odpověď obdrží vlastník skupiny. Nové pozvánky nemají časovou expiraci; starší platnou pozvánku lze odeslat znovu. Členství samo neuděluje GPS oprávnění.
- Nativní migrace přidává identifikátor pozvánky; staré akce nelze použít na novou pozvánku.

## 1.7.3 (2026-12-10)

- Přerušení záznamu respektují mapové čáry, výběr trasy a oba grafy. Při vypnutí jde pouze o vizuální spojení; původní data a statistiky se nemění.
- Administrace skupin a jejich příjemců je pouze v Nastavení → Skupiny; v panelu zůstává historie a dobrovolné sdílení.
- Uložení nastavení nezavírá okno. Poddialogy se otevírají nad nastavením a po zavření se uživatel vrací do původního formuláře.

## 1.7.2 (2026-12-10)

- Dlouhé názvy jízd se zalomí nejvýše na dva řádky s případnou výpustkou; úplný název je v nápovědě. Výrazný vodorovný posuvník je synchronizovaný s posunem tabulky; popisky osy grafu zůstávají vodorovné i v úzké kartě.

## 1.7.1 (2026-12-10)

- Skupiny (i pro přátele) mají stručný seznam a vlastní nástroje: podrobnosti, přejmenování vlastníkem, odstranění a výběr již oprávněných historií členů. Výběr členů skupiny v nastavení přidává konkrétní individuální příjemce, nikoli automatická skupinová oprávnění.
- Jeden hlavní přepínač sdílení s přehledem příjemců; volitelné ukládání vlastní historie při sdílení, s výslovným souhlasem a ukončením provázané relace. Zobrazení přijatých poloh v globálním nastavení.
- Uchovávání nových bodů 1, 7, 30, 90, 180 nebo 365 dní, případně bez automatického mazání. Datum a období při prohlížení historie; starší expirace neměníme.
- Přerušení časové řady a pauzy FIT dělí mapové čáry i hit-test; originály a statistiky zůstávají nedotčené. Výřez grafu a přiblížení mapy podle skutečných bodů.
- Porovnání dvou až 24 vybraných načtených jízd z kontextové nabídky jízdy; posuvná tabulka a společná vzdálenostní osa.

## 1.7.0 (2026-12-10)

- Dvě vybrané jízdy lze porovnat v kartě se souhrny, společným grafem podle vzdálenosti a dvěma mapovými kurzory. Graf nabízí výšku, rychlost a tep podle dostupných záznamů.

## 1.6.1 (2026-12-09)

- Uložení a obnovení stavu hlavních sekcí, podsekcí a stromu seznamů pro konkrétní účet v prohlížeči.

## 1.6.0 (2026-12-08)

- Tři hlavní sekce, rychlé ovládání vlastní polohy a záznamu, společný přehled příjemců s potvrzovanými změnami, sjednocení kategorií nastavení. Původní serverové API a souhlasy beze změny.

## 1.5.6 (2026-12-08)

- Kompaktní záhlaví, jednotné ikony sekcí a prodlužování intervalů automatického čtení při chybě. Kontrola SHA256 všech zdrojových runtime souborů při instalaci.

## 1.5.5 (2026-12-08)

- Úklid živého sdílení při odstranění účtu; přesná kontrola UID a synchronizace verze v testu instalátoru.

## 1.5.4 (2026-12-08)

- Přehled rodinných oprávnění, upozornění na vlastní plnoletost a společná kategorie soukromí.

## 1.5.3 (2026-12-08)

- Samostatná dobrovolná rodinná živá relace s výběrem potvrzených příjemců; odvolání, věkový limit a oddělení běžných ACL.

## 1.5.2 (2026-12-08)

- Dobrovolné rodinné READ sdílení historie; konec přístupu při zániku vztahu nebo dosažení 18 let.

## 1.5.1 (2026-12-08)

- Potvrzované vztahy rodič–dítě, více dospělých, věková hranice 18 let a odvolání. Vztahy samy neposkytují přístup k GPS.

## 1.5.0 (2026-12-08)

- Samostatné rodinné skupiny, potvrzované pozvánky a izolované členství. Bez dědění GPS práv.
- Nativní migrace a úklid při odstranění účtu. Rodičovské role a přechod v 18 letech zatím nejsou aktivní.

## 1.4.0 (2026-12-08)

- Explicitní READ sdílení existujících bodů historie na 24 hodin; okamžité odvolání, samostatné ACL a společná mapa s GPS trasami. Bez automatického sdílení nových bodů a rodinných rolí.

## 1.3.0 (2026-12-08)

- Soukromá historie vlastní polohy: explicitní relace, samostatné předvolby, retenční lhůty, stránkovaná mapová vrstva, ruční smazání, nativní migrace a pravidelný úklid. Bez sdílení historie a rodinných rolí.

## 1.2.2 (2026-12-08)

- Oprava návratového typu databázového parametru živé polohy na veřejné OCP IParameter; regresní test s objektovým parametrem. Bez změny databázového schématu.

## 1.2.1 (2026-12-07)

- Dobrovolné živé sdílení vlastní polohy: explicitní příjemci, krátká relace, pevný/dynamický interval, samostatná mapová vrstva, serverová ACL a nativní migrace. Bez historie a rodinného sledování.

## 1.2.0 (2026-12-07)

- Samostatné rozbalovací sekce míst a GPS tras. Vývojový prototyp pravidel živého sdílení není zapojen do běhové aplikace; žádný nový přenos polohy.

## 1.1.20 (2026-12-06)

- Výsuvný panel na dotykových zařízeních i širokých tabletech, stálé boční ouško, mapa bez trvale zabraného prostoru.

## 1.1.19 (2026-12-06)

- Aktuální GPS start pro Mapy.com a Google Maps, bezpečné ruční zadání při nedostupnosti, opravené rozložení dialogu a upozornění na pokrytí cyklistických tras.

## 1.1.18 (2026-12-06)

- Před přidáním nebo přesunem místa ověřit aktuální oprávnění cílového seznamu; povolit jen owner/edit. Neznámá oprávnění se nenabízejí.

## 1.1.17 (2026-12-06)

- Sdílení míst a seznamů v adaptivním dialogu, skutečný viditelný výřez včetně klávesnice, posuvné nabídky.

## 1.1.16 (2026-12-06)

- Import tras v hlavní nabídce a v nastavení GPS tras; kompaktní checkboxy hromadného výběru se synchronizací součtů.

## 1.1.15 (2026-12-06)

- Společné uživatelské nastavení osy, rozložení grafu, přerušení a histogramu; korekce výšky pouze na výslovný pokyn.
- Ostré grafy podle rozměrů a DPI displeje, samostatný kurzor bez překreslení křivek; souhrn výběru zůstává kompaktní.

## 1.1.14 (2026-12-06)

- Responzivní dlaždice souhrnu detailu jízdy.

## 1.1.13 (2026-12-06)

- Procentuální rozměry detailu jízdy (až 100 % dostupné mapy), automatické přizpůsobení při změně okna a šířky panelu; převod starých pixelových preferencí.

## 1.1.12 (2026-12-06)

- Samostatná kontrastní značka GPS bodu grafu; zviditelnění mimo obraz nebo kartu bez změny měřítka, bez domýšlení chybějící polohy. Běžný pohyb po grafu nepřekresluje mapové dlaždice.

## 1.1.11 (2026-12-06)

- Volitelná korekce výšky modelem Mapy.com; výslovný souhlas, původní data zachována, omezené dávky a bezpečný návrat při chybě.

## 1.1.10 (2026-12-06)

- Samostatná časová řada FIT, nativní statistiky, společný či samostatný graf; volitelné zvýraznění přerušení záznamu.

## 1.1.9 (2026-12-06)

- Záložka O aplikaci bez předpony i, přejmenování trasy dvojklikem přímo v řádku (Enter nebo opuštění pole uloží, Escape zruší), plovoucí nabídka nad/pod položkou podle dostupného prostoru. Práva a originály beze změny.

## 1.1.8 (2026-12-06)

- Verze v záhlaví přímo z nasazeného info.xml; kompaktní sbalitelné kategorie nastavení.
- Obousměrný fokus GPS trasy, posun seznamu, pulz zvýraznění a přizpůsobení mapy pouze při potřebě.
- Beze změny úložiště, ACL, migrací a Core API.

## 1.1.7 (2026-12-06)

- Trvalé uložení originálů GPX/FIT do AppData; nativní migrace evidence a ACL, sdílení uživatelům/skupinám, serverový ZIP export výběru. Nastavení karty přesunuto do nastavení aplikace; svislé kontextové nabídky.

## 1.1.6 (2026-12-06)

- Vyhledávání v řádku názvu aplikace na PC; plánování trasy a mapové vrstvy v nabídce tří teček. Mobilní překryvné vyhledávání zachováno.

## 1.1.5 (2026-12-06)

- Datum jízdy, hromadný výběr a inverze, součty vybraných tras, nativní FIT statistiky, přemístitelný detail s nastavením průhlednosti a rozměrů, průběhové grafy a histogram vzorků.

## 1.1.4 (2026-12-06)

- Nastavitelná šířka panelu, verze pod názvem, nastavení v nabídce, přesun a nabídka GPS tras; seznamy se bezpečně archivují.

## 1.1.3 (2026-12-06)

- Import ZIP s podsložkami, souhrn načtených/přeskočených tras a viditelné označení nevalidních obnovených FIT.

## 1.1.2 (2026-12-06)

- Omezená obnova nedokončeného FIT s platným CRC hlavičky, bez ověření datového CRC; originál zachován.


## 1.1.1 (2026-12-06)

- Průběžný 19krokový Docker instalátor s diagnostikou chyb a kontrolou instalace; automatický import GPX/FIT, zachování originálu a dostupné sportovní údaje. Vyžaduje Core 0.31.1.

## 1.1.0 (2026-12-06)

- Přidán dočasný pracovní prostor GPX: lokální import, více tras, barvy, statistiky, interaktivní výškový profil a export originálu. Trvalé uložení do seznamů zatím není implementováno. Vyžaduje Core 0.31.0.


## 1.0.1 (2026-12-03)

- Nastavení je rozdělené do přehledných responzivních skupin; stávající klíče a uložené hodnoty zůstávají.
- Vlastní administrátorská volba viditelnosti About této aplikace přes HC Shared App Core 0.20.9 nebo novější. Výchozí režim je plný.
- Stálé názvy runtime CSS/JS, invalidace cache prostředky Nextcloudu. Beze změny aplikačního databázového schématu.


## 1.0.0 — 2026-10-20

První veřejné vydání zdrojových kódů pro Nextcloud 35.

### Funkce
- Vnořené seznamy mapových míst, oblíbené a vyhledávání
- Poloha, geokódování a sdílení s uživateli/skupinami
- Předání navigace externím aplikacím

### Kompatibilita
- Nextcloud 35.
- Vyžaduje Hacesoft Shared App Core 0.18.8 nebo novější.
