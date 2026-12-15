# Fotografie a videa na mapě

1. V Nastavení → Fotografie a videa otevřete Vybrat složky. Kliknutím na název složky vejdete dovnitř. Zaškrtněte adresáře nebo použijte Přidat aktuální složku. Výběr vlevo zůstává zachovaný při přechodu mezi různými větvemi. Hledání filtruje aktuální adresář. Potvrďte Vybrat složky a Uložit.
2. Správce ve stejné sekci zapne indexaci tlačítkem Spustit indexaci. PHP pro web i cron musí mít rozšíření EXIF. Vrstva je po instalaci vypnutá. Stávající plánovač Nextcloudu zpracuje první průchod po dávkách. Vlastní plánovač aplikace se nenastavuje.
3. V levém menu otevřete Fotografie a videa a vyberte Všechna média, Časové období nebo Vybraná jízda. Druhým přepínačem omezte výběr na fotografie nebo videa, případně ponechte obojí. Pro filtr podle jízdy otevřete detail jedné jízdy s časy. Jízda určuje jen časový filtr. Prohledává se celý zvolený zdroj včetně podsložek.
4. Přesuňte mapu nad místo pořízení. Číslo u značky označuje počet médií ve skupině. Pod úrovní 12 kliknutí na skupinu přiblíží její střed o jeden stupeň na úzké mapě a o dva od šířky 768 px. Od úrovně 12 nebo u jednotlivého média otevře galerii. Název otevře soubor v Nextcloudu. Po dokončení dávky obnovte stav vrstvy.
5. Při prvním otevření sekce Fotografie a videa se zapne režim Všechna média. Panel vpravo (na úzké ploše dole) ukazuje pouze načtené položky z viditelné části mapy, od nejnovějších podle místního času. Posun a změna měřítka výběr aktualizují. Kliknutím na dlaždici otevřete galerii výřezu. Křížek skryje pouze panel, ouško s fotoaparátem jej znovu otevře. Volba Skryté vypne i značky.

V Nastavení → Fotografie a videa vyberte Obnovit poslední zobrazení nebo Začít se skrytou vrstvou. Volba platí pro účet. Režim vrstvy, typ médií, období a otevření galerie se pamatují samostatně v každém prohlížeči.

## Časové období

Posuvníky Od a Do pokrývají dny od nejstaršího po nejnovější dostupné médium s datem ve vybraných zdrojích. Zohledňují typ média bez omezení mapovým výřezem. V režimu Jeden den posouvejte první jezdec. Pro přesnější zadání otevřete Kalendář a vyberte datum a čas. Výběr zahrne celou poslední minutu v místním čase. Změna pole kalendáře vypne režim jednoho dne.

Při opakovaném zobrazení mapa využije až 96 dlaždic v paměti (nejvýše 12 MiB, jedna minuta). Galerie načítá náhledy poblíž viditelné oblasti. První stránka obsahuje až 100 záznamů, další až 250. První vytvoření náhledů zajišťuje Nextcloud.

## Rozsah a ochrana dat

Každý účet může zvolit až 32 čitelných složek. Podřízené složky na stejném úložišti se zahrnou automaticky. Vnořené externí úložiště zvolte jako vlastní zdroj místo výběru nadřazené složky. Běžný účet může přidat sadu zdrojů jednou za hodinu, správce bez této prodlevy. Odebrat zdroj lze kdykoliv. Po uložení se odstraní jen jeho index. Původní soubory a indexy ostatních složek zůstanou zachované. Každý dotaz na mapu ověřuje práva a ETag. Sdílení jízdy nezpřístupní média.

## Jak číst průběh

Při aktualizaci z 1.8.3 se zachová původní složka, index i pozice v průchodu. U rozpracované složky se počítá zbývající část od aktualizace. Kliknutím na Spustit indexaci správce spustí krátkou dávku až 60 položek s časovým rozpočtem přibližně dvě sekundy. Další dávky zajišťuje plánovač Nextcloudu. Nastavení se při otevřené záložce obnovuje přibližně po pěti sekundách. Zavření okna indexaci nezastaví.

Prověřeno zahrnuje položky evidence souborů Nextcloudu včetně složek a jiných souborů. Celkový počet je odhad na začátku průchodu. GPS udává počet aktuálně uložených bodů. Chyby počítají výjimky při indexaci položek. Chybějící GPS není chyba. Změny ve frontě ukazují události souborů, nikoli délku prvního průchodu. Čas poslední dávky z plánovače nezahrnuje ruční spuštění.

Při dlouhém čekání zkontrolujte úlohy na pozadí Nextcloudu a běh kontejneru nextcloud-cron. Při hlášení nedostupné složky ověřte práva a připojení úložiště. Pokud má složka jiné ID, odeberte ji, uložte výběr a přidejte ji znovu.

## Formáty a aktualizace

Při přechodu z verze 1.8.0 zůstane stávající index zachovaný. Správce jednou zvolí Přeindexovat, aby se znovu prošly i starší soubory v již zpracovaných složkách. Při prvním nastavení ve verzi 1.8.1 stačí spustit indexaci.

- U obrázků se hledá GPS v EXIF/TIFF nebo nekomprimovaném XMP. Na vzorcích byly ověřeny JPEG, PNG, WebP, TIFF, AVIF a HEIC. Index přijímá i JPE, JFIF, APNG, HEIF, HIF, GIF, BMP, JXL a RAW (DNG, NEF, NRW, ARW, CR2, CR3, ORF, RW2, RAF, PEF, SRW), pokud obsahují čitelné standardní značky. Specifické bloky výrobce, komprimovaná metadata a samostatné soubory XMP se nezpracovávají.
- U videí byly ověřeny MP4, MOV, 3GP, MKV a WebM se statickou polohou. Další přípony M4V, QT, 3G2, AVI, MPG, MPEG, MTS, M2TS, WMV, FLV a OGV se prohledávají na stejné značky. Čte se ISO 6709 v desetinných stupních (QuickTime, Matroska LOCATION), 3GPP loci nebo XMP. Průběžná telemetrie kamery se nepřevádí na trasu.
- Na mapu se dostanou jen soubory se souřadnicemi. Čte se začátek a u ostatních formátů kromě JPEG také konec souboru, pokud to stream umožní, vždy nejvýše 2 MiB na blok. Značky mimo tyto bloky mohou chybět. Samotná přípona polohu nezaručuje.
- Na mapě se zobrazí malý náhled. Číslo vlevo nahoře udává počet dosud načtených položek ve skupině, ▶ označuje přítomnost videa. Při přiblížení se skupiny rozdělí, média na stejných souřadnicích zůstanou spolu. Při chybě náhledu lze galerii otevřít kliknutím na symbol. Přehrávač načítá původní video po otevření přes přihlášený WebDAV bez převodu. Dostupnost náhledu závisí na Nextcloudu a přehrání na podpoře kontejneru a kodeku v prohlížeči. Kliknutím na název přejdete do Souborů.

 Adresáře @eaDir se vynechávají. U snímku bez časového posunu se použije časové pásmo PHP. Snímek bez data má čas 0 a u běžného časového filtru se nezobrazí. Mapa uchovává až 5 000 bodů. Úplný výsledek s rezervou 25 % na každé straně lze při posunu minutu využívat v paměti. Uchovávají se až tři úplné výřezy i pro užší filtry. Obnovení a skrytí vrstvy je vymažou. Po naplnění rezervy může načítání pokračovat od posledního ID pouze pro viditelnou oblast. Při výzvě přibližte mapu nebo omezte období.

## Správa

- Pozastavit ponechá hotové body viditelné. Zastavit je skryje. Obě volby zastaví zpracování a zachovají frontu. Události ze zvolených složek se dál řadí do fronty. Spustit pokračuje ve zpracování.
- Zneplatnit index odstraní odvozená data a frontu všech účtů a vypne vrstvu. Přeindexovat vyprázdní index a zahájí nový průchod všemi zvolenými zdroji. Historie zachovává posledních 20 správcovských akcí.
- Jeden běh zpracuje nejvýše 80 událostí a 400 položek prvního průchodu. Časový rozpočet je přibližně 8 sekund. Velký archiv proto potřebuje více běhů cronu. Počet čekajících událostí nezahrnuje neprošlé soubory prvního průchodu.
- Nahrání přes Nextcloud vyvolá událost. Při kopírování přímo na NAS může Nextcloud o změně nevědět. V takovém případě nejdříve aktualizujte jeho evidenci souborů a pak přeindexujte fotografie. Stejný postup pomůže po přesunu celé podsložky nebo výpadku úložiště. Po přesunu kořenové složky opravte cestu.

## Rozhraní

Pod `/apps/hc_navigation/api/photos/` je dostupný GET `status`, POST `configure` (folders[], legacy folder), GET `period` (kind), GET `points` (south, north, west, east, from, to, after, subfolder, kind, limit 1–250) a správcovský POST `manage` (action = run, pause, off, clear, rebuild). Filtr kind přijímá all, photo nebo video. U videa vrací bod také cestu v rámci účtu pro přehrávání. Časy jsou v sekundách od epochy UTC. Odpověď points obsahuje items a volitelný kurzor next pro after. Vyžaduje se přihlášená relace a token požadavku.

GET folders (path) vrací názvy přístupných složek přihlášeného uživatele. Prázdný parametr otevře kořen Souborů. GET a PUT /apps/hc_navigation/api/settings/order čtou a ukládají pole order se čtyřmi klíči places, tracks, photos, people.
