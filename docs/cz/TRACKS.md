# GPS trasy – 1.1.7

Import GPX, FIT a ZIP uloží originální bajty do soukromého úložiště Nextcloudu `appdata_<instanceid>/hc_navigation/tracks/` (název je neprůhledné ID). Nativní migrace vytvoří tabulky `hc_nav_tracks` a `hc_nav_track_acl`; evidence, názvy a ACL přežijí obnovu stránky i aktualizaci kódu. Zálohujte datový prostor i databázi společně. Starší dočasné trasy je nutné znovu importovat; přejmenování nemění soubor. Duplicitní import shodných bajtů a stejného indexu trasy vlastníka se přeskočí.

Vlastník spravuje sdílení s konkrétním uživatelem nebo skupinou podle ID; čtení dovoluje prohlížení a stažení originálu (stejné bajty jsou nutné k vykreslení). Editace navíc umožňuje přejmenování a odstranění pro všechny. Jen vlastník mění ACL. Odstranění je logické; originál je zachován pro administrátorskou obnovu, koš v UI zatím není. Sdílení je interní Navigaci, nikoli odkaz ve Souborech. Server kontroluje ACL i při každém exportu. Export vybraných tras v aplikační nabídce ⋯ vytvoří ZIP originálů.

Šířka, výška a průhlednost karty jsou v Nastavení aplikace → Nastavení karty. Ukládají se tlačítkem Uložit do konfigurace uživatele; poloha karty zůstává lokální. Nabídky tras jsou svislé. Barva a ruční pořadí jsou zatím dočasné, výběr a součty se týkají aktuální stránky. Archiv dovoluje 256 záznamů a 256 MiB včetně logicky odstraněných záznamů na vlastníka. Zobrazení po stránkách má limit 24 tras, 200 000 GPS bodů a 24 MiB originálů; exportuje nejvýše aktuální výběr 24 tras/24 MiB. Import ZIP: nejvýše 32 MiB, 512 členů, 64 GPX/FIT souborů a 24 MiB rozbalených dat; 8 MiB a 100 000 bodů na soubor. Šifrovaný ZIP a ZIP64 nejsou podporovány.

Neúplné čitelné FIT jsou označené „Nevalidní soubor“; kontrola obnovy a CRC se nemění. Statistiky FIT preferují nativní souhrn přístroje. Grafy a histogramy zobrazují dostupná data, souhrny neúplných tras jsou dílčí.

## Výběr trasy na mapě (1.1.8)
Kliknutí na název trasy v levém panelu ji zviditelní a zvýrazní. Pokud celá trasa není v aktuálním výřezu, mapa automaticky přizpůsobí střed a přiblížení. Kliknutí přímo na viditelnou čáru označí odpovídající položku a posune k ní seznam. Při překryvu se vybere nejbližší čára, při shodě horní vykreslená trasa; jinou trasu lze vždy zvolit v seznamu. Krátké pulzování zvýraznění respektuje systémové omezení animací. Ostatní zaškrtnuté trasy a součty se při kliknutí do mapy nemění. Detail se otevírá samostatně přes nabídku položky **Detail jízdy**. Rozměry a průhlednost karty jsou v rozbalovací kategorii nastavení aplikace.

## Přejmenování a nabídky (1.1.9)

Dvojklik na název nebo Přejmenovat v nabídce otevře editor přímo v řádku. Enter nebo opuštění pole uloží, Escape zruší. Pouze vlastník a uživatel s právem editace mohou měnit uložený název. Originál se nemění. Nabídka pod třemi tečkami se otevře pod nebo nad řádkem podle volného prostoru; při malé výšce má vlastní posuvník.


### Přerušení záznamu (Core 0.31.5 / Navigation 1.1.10)
FIT vzorky mají volitelnou příznakovou hodnotu `timerBreakBefore` na hranicích zaznamenané pauzy časovače. Výchozí graf FIT spojuje skutečné sousední vzorky; chybějící měření zůstávají mezerou. Volba Zobrazit přerušení záznamu zvýrazní hranice pauzy, změny dostupnosti GPS polohy, segmentů a odhadnuté časové mezery (více než 15 s a více než pětinásobek mediánu kladných rozestupů vzorků). Nejde o důkaz zastavení či ztráty signálu. Grafy ani výpočty nemění originál, trasu nebo souhrn přístroje.


### Korekce výšky
Výchozí stav je vypnuto. V detailu trasy lze aktivovat výškový model Mapy.com (přenos GPS souřadnic a spotřeba kreditů). Core používá serverový klíč, autentizovaný POST `/api/v1/maps/elevation`, dávky do 128 bodů, limit 8192 různých souřadnic na trasu a sdílený Redis limiter. Korekce je pouze v paměti stránky, bez trvalé cache, změny originálu a dalších metrik. Výška bez GPS je neznámá; při neúplném modelu korekce selže celá. Převýšení je součet rozdílů uvnitř GPS segmentů, bez dodatečného vyhlazení. Výška terénu nemusí odpovídat mostům a tunelům. Zdroj: https://developer.mapy.com/rest-api-mapy-cz/function/elevation-api/ .

### Poloha kurzoru v mapě (1.1.12)
Pohyb myší po grafu, kliknutí nebo posuvník vybere nejbližší skutečný vzorek podle času či vzdálenosti. Značka má barvu trasy, bílý okraj a nezávislou mapovou vrstvu. Při zakrytí kartou nebo mimo mapu se při interakci posune střed bez změny zoomu, pokud je dostatek volného prostoru. Při téměř celoobrazovkové kartě ji lze přemístit či zmenšit. Chybějící GPS polohu aplikace označí a značku skryje. Zavřením detailu značka zmizí. Výběr tras, součty, originální data i korekce výšky se nemění.

### Responzivní rozměry karty (1.1.13)
Šířka 25–100 % a výška 20–100 % se počítají z aktuální plochy mapy po odečtení okrajů 8 px. Karta i grafy reagují na změnu rozměrů mapy včetně posunu levého panelu. Pro čitelnost platí minimum 200 × 180 px, pouze pokud je dostupné. Staré nastavení se převede jako podíl původního maxima (1100 × 900 px); například obě původní maximální hodnoty znamenají 100 %. Nové procentuální hodnoty se ukládají do samostatných uživatelských klíčů po kliknutí na Uložit.


Grafy se překreslují podle skutečné velikosti a hustoty pixelů displeje; kurzor nepřekresluje křivky. Při mimořádně velkých plochách je rozlišení omezeno kvůli paměti. Hodnoty vzorků se nemění.

Osa grafu, rozložení, přerušení a výchozí veličina histogramu jsou v Nastavení → Nastavení karty. Ukládají se pro uživatele; pokud požadovaná veličina nebo čas chybí, detail použije dostupnou variantu. Korekce výšky zůstává ruční pro jednotlivou jízdu.

Import otevřete z hlavní nabídky (⋯) nebo Nastavení → GPS trasy. Hromadný výběr aktuální stránky používá checkboxy: všechny, žádná a jednorázová inverze (po provedení se odškrtne).

## Porovnání jízd a výřez (1.7.1)

Zaškrtni alespoň dvě trasy na aktuální stránce (nejvýše 24 načtených) a v nabídce ⋯ jedné z vybraných jízd zvol **Porovnat jízdy**. Karta používá společnou osu vzdálenosti od startu; stejná vzdálenost může znamenat různá místa. U každé jízdy se zobrazí skutečný nejbližší vzorek, za koncem kratší trasy značka zmizí. V detailu i porovnání nastav začátek a konec úseku a zvol **Přiblížit vybraný úsek**; graf zobrazí zvolený rozsah a mapa se přizpůsobí dostupným GPS bodům. **Zobrazit celou jízdu** obnoví rozsah. Výřez nemění původní data ani celkové statistiky.

Mapa vždy odděluje původní GPS segmenty, pauzy FIT a odhadnuté dlouhé časové mezery (stejný práh jako graf). Přerušení nejsou důkazem zastavení. Graf má nadále volitelné zobrazení přerušení. Tabulkové vzdálenosti mohou vycházet z přístroje, porovnávací osa z GPS.

### 1.7.2

Dlouhé názvy jízd se zalomí nejvýše na dva řádky s případnou výpustkou; úplný název je v nápovědě. Výrazný vodorovný posuvník je synchronizovaný s posunem tabulky; popisky osy grafu zůstávají vodorovné i v úzké kartě.
