# Místa a navigace 1.8.17 pro Nextcloud

![Ukázka aplikace](https://raw.githubusercontent.com/hacesoft/Places-and-Navigation/main/screenshot/01.png)

## 1.8.17 (2026-12-17)

- Akce Sledovat trasu u plánované trasy a v detailu jízdy ukazuje zbývající vzdálenost, směr pokračování, sjetí z trasy a dosažení cíle. Vyhodnocení běží z místního GPS v otevřené aplikaci.

## 1.8.16 (2026-12-17)

- Klepnutí na vypočtenou trasu nebo tlačítko Spustit navigaci otevře výběr Mapy.com a Google Maps. Odkaz předá start, cíl, způsob dopravy a průjezdní body.

## 1.8.15 (2026-12-17)

- Hlavní tlačítko Vypočítat trasu v aplikaci zobrazí výsledek na mapě Navigace. Odkazy do externích map mají samostatnou rozbalovací sekci. Plánovač rozlišuje nedostupný výpočet, chybějící nastavení a vyčerpaný limit požadavků.

## 1.8.14 (2026-12-16)

- Dialog Naplánovat trasu nově zobrazuje náhled z Mapy.com s délkou, odhadem času a až 15 průjezdními body. Náhled používá Core 0.31.7 a spotřebovává kredity podle tarifu Mapy.com.

Logo Mapy.com u náhledu trasy pochází z oficiálního [zdroje Mapy.com](https://api.mapy.com/img/api/logo.svg).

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

## Novinky 1.7.6

- Stav sdílení patří účtu. Každý prohlížeč je výslovně povolen v Nastavení → Moje zařízení; až 16 zdrojů, s možností odvolání. Přihlášení samotné GPS přístup neuděluje.
- Moje poloha použije nejpřesnější čerstvý vzorek sdíleného účtu; po odpojení telefonu se použije dostupný náhradní zdroj, je-li čerstvý. Přibližná poloha do 10 km se smí zobrazit s přesností, do soukromé historie se ukládají jen vzorky do 100 m.
- Zavření jedné stránky odpojí její zdroj; vypnutí sdílení ukončí relaci účtu. Bez nových vzorků relace po 90 s vyprší. Žádné automatické zapnutí po vypršení, žádné sledování na pozadí nebo při zamknutí telefonu.
- Při povoleném ukládání historie zapisuje server jediný vybraný zdroj, s původní retencí a frekvenčním limitem. Samostatný soukromý záznam zůstává oddělený; režim více zařízení nezakládá nové ACL. Migrace přidává nullable sloupec devices_json.

## Novinky 1.7.5

- Oprava migrace pozvánek: sloupec invite_token je volitelný (NULL), takže starší členství zůstávají zachována a Nextcloud může zopakovat neúspěšnou migraci.

## Novinky 1.7.4

- Nové pozvánky do skupin se odesílají jako nativní oznámení Nextcloudu s akcemi Přijmout a Odmítnout. Odpověď obdrží vlastník skupiny. Nové pozvánky nemají časovou expiraci; starší platnou pozvánku lze odeslat znovu. Členství samo neuděluje GPS oprávnění.
- Nativní migrace přidává identifikátor pozvánky; staré akce nelze použít na novou pozvánku.

## Novinky 1.7.3

- Přerušení záznamu respektují mapové čáry, výběr trasy a oba grafy. Při vypnutí jde pouze o vizuální spojení; původní data a statistiky se nemění.
- Administrace skupin a jejich příjemců je pouze v Nastavení → Skupiny; v panelu zůstává historie a dobrovolné sdílení.
- Uložení nastavení nezavírá okno. Poddialogy se otevírají nad nastavením a po zavření se uživatel vrací do původního formuláře.

## Novinky 1.7.2

- Dlouhé názvy jízd se zalomí nejvýše na dva řádky s případnou výpustkou; úplný název je v nápovědě. Výrazný vodorovný posuvník je synchronizovaný s posunem tabulky; popisky osy grafu zůstávají vodorovné i v úzké kartě.

## Novinky 1.7.1

- Skupiny (i pro přátele) mají stručný seznam a vlastní nástroje: podrobnosti, přejmenování vlastníkem, odstranění a výběr již oprávněných historií členů. Výběr členů skupiny v nastavení přidává konkrétní individuální příjemce, nikoli automatická skupinová oprávnění.
- Jeden hlavní přepínač sdílení s přehledem příjemců; volitelné ukládání vlastní historie při sdílení, s výslovným souhlasem a ukončením provázané relace. Zobrazení přijatých poloh v globálním nastavení.
- Uchovávání nových bodů 1, 7, 30, 90, 180 nebo 365 dní, případně bez automatického mazání. Datum a období při prohlížení historie; starší expirace neměníme.
- Přerušení časové řady a pauzy FIT dělí mapové čáry i hit-test; originály a statistiky zůstávají nedotčené. Výřez grafu a přiblížení mapy podle skutečných bodů.
- Porovnání dvou až 24 vybraných načtených jízd z kontextové nabídky jízdy; posuvná tabulka a společná vzdálenostní osa.


Zaškrtni alespoň dvě GPS trasy a v kontextové nabídce vybrané jízdy zvol **Porovnat jízdy**. Karta zobrazí jejich souhrny a společný graf výšky, rychlosti nebo tepu podle dostupných údajů.

1.6.0: Tři hlavní sekce (Místa, GPS trasy, Lidé a poloha). Přehled sdílení odlišuje nastavené příjemce, aktivní relaci a časově omezenou historii. Původní potvrzovací dialogy zůstávají závazné.

1.5.6: Kompaktní stavové indikátory, zarovnané ikony sekcí a odklady automatického čtení 30/60/120/300 sekund po chybě. Kontrola SHA256 všech zdrojových runtime souborů při instalaci.

Oprava 1.5.5: odstranění účtu Nextcloudu ruší jeho živou relaci a související živá oprávnění. Opětovné založení účtu nemá obnovit dřívější sdílení. [Výsledky místní kontroly](docs/cz/TESTY_1.5.5.md).

Přehled rodinných oprávnění a soukromá upozornění na vlastní plnoletost najdete v Nastavení → Rodinné skupiny.

Rodinné živé sdílení spouští výhradně vlastník polohy pro vybrané potvrzené vztahy. Přístup končí při zániku vztahu nebo dosažení 18 let. Rodinná a běžná živá relace se vzájemně vylučují.

Rodinné skupiny: členství, potvrzené vztahy rodič–dítě a věková hranice 18 let. Vztahy samy neposkytují přístup k poloze ani historii. Dobrovolné rodinné READ sdílení snímku historie končí nejpozději při dosažení 18 let; právní opatrovnictví není ověřováno. [Dokumentace rodinných skupin](docs/cz/FAMILY_GROUPS.md).


[English](README.md) · [Instalace](docs/cz/INSTALLATION.md) · [Core a aktualizace](docs/cz/CORE_AND_UPDATES.md)

Aplikace pro ukládání oblíbených míst, vnořené seznamy, sdílení, mapy a předání navigace do Mapy.com, Google Maps nebo vlastní navigační aplikace v **Nextcloudu 35**.

Importujte aktivity GPX, FIT a ZIP do soukromého trvalého archivu. Sdílejte s uživateli a skupinami Nextcloudu, prohlížejte grafy a exportujte vybrané originály.

Kurzor grafu zobrazuje odpovídající zaznamenaný GPS bod na mapě. Chybějící polohy se neodhadují.

Na dotykových zařízeních a v úzkém pracovním prostoru se levý panel otevírá přes mapu pomocí stálého bočního ouška. Po zavření je mapa volná; na PC zůstává nastavitelná šířka panelu.

Tři hlavní sekce jsou Místa, GPS trasy a Lidé a poloha. Otevření jedné zavře ostatní, ale nezmění zobrazené mapové vrstvy. Živá poloha, historie a rodina jsou pod položkou Lidé a poloha. Živé sdílení a soukromý záznam vyžadují oddělený výslovný souhlas. Viz [soukromá historie](docs/cz/LOCATION_HISTORY.md). Existující historii lze jednotlivým uživatelům nasdílet pouze ke čtení na 24 hodin; budoucí body se nezahrnou.

## Požadavky

- Nextcloud 35 a PHP 8.3 nebo novější
- [Shared App Core](https://github.com/hacesoft/core) (`hc_shared_app_core`) **0.31.7 nebo novější**, předem nainstalovaný a zapnutý

## Instalace

Běhová aplikace se nachází v `src/`, nikoli v kořeni repozitáře. Pro nasazení na podporovaném Synology NAS / Dockeru projekt stáhněte **mimo** `custom_apps` a spusťte instalátor:

```sh
git clone https://github.com/hacesoft/Places-and-Navigation.git
cd Places-and-Navigation
sudo sh install.sh
```

Pro ruční instalaci na jiném serveru přeneste **pouze obsah `src/`** do `custom_apps/hc_navigation/`, nastavte příslušná oprávnění a aktivujte aplikaci prostřednictvím `occ app:enable hc_navigation`.

Pro volitelné nasazení na Synology NAS / Dockeru rozbalte repozitář **mimo** `custom_apps` a v jeho kořeni spusťte `sudo sh install.sh`. Skript kontroluje požadavky, připraví soubory a zálohuje předchozí instalaci. Uložená místa a seznamy nemaže. Před aktualizací proveďte zálohu Nextcloudu.

## Funkce

- Vnořené seznamy míst, oblíbené položky, vyhledávání a sdílení
- Poloha zařízení, ovládání mapy a geokódování
- Navigace přes Mapy.com, Google Maps nebo vlastní URL
- Překlady CS, EN, DE, ES, FR, IT, NL, PL, PT, SK a UK

## Sestavení

Aplikace již obsahuje potřebné JS a CSS; server nepotřebuje npm ani Composer. `sh build-release.sh` kontroluje překlady a vytváří runtime a zdrojové archivy. Výstupy v `release/` do Gitu nepatří.

## Licence

AGPL-3.0-or-later. Viz [LICENSE](LICENSE) a [úplné znění licence](https://www.gnu.org/licenses/agpl-3.0.txt).

Veřejná historie vydání: [CHANGELOG.md](CHANGELOG.md). Český přehled: [CHANGELOG.cs.md](CHANGELOG.cs.md).

### Nastavení aplikace

Volby jsou rozdělené do tematických skupin. Nastavení konkrétní aplikace si zachovává dosavadní hodnoty. Správce Nextcloudu může samostatně omezit plnou kartu O aplikaci; výchozí režim je přístupný všem. Toto ovládání vyžaduje HC Shared App Core 0.31.7 nebo novější.

[GPS trasy](docs/cz/TRACKS.md) — trvalý archiv tras, sdílení a ZIP export originálů.

Import GPS tras podporuje GPX, FIT a ZIP s podsložkami. Obnovené neúplné FIT jsou označeny jako nevalidní; podrobnosti a limity viz [GPS trasy](docs/cz/TRACKS.md). Import spustíte v nabídce aplikace (⋯) nebo v Nastavení → GPS trasy. Originály se ukládají do soukromého archivu.

### Ovládání panelu (1.1.4)
Šířku na desktopu měníte tažením oddělovače nebo šipkami; preference je lokální pro uživatele. Nastavení je v nabídce ⋯ vedle názvu a verze. Místa a seznamy lze přesunout, seznamy se archivují (nikoli nevratně mažou). GPS trasy se ukládají do soukromého AppData, lze je sdílet, přejmenovat a logicky odstranit; originály se nemění.


Volitelná korekce výšky podle modelu Mapy.com je popsána v [dokumentaci GPS tras](docs/cz/TRACKS.md).

## Živá poloha (1.2.1)
Příjemce nastavíte v Lidé a poloha → Komu sdílím polohu a historii. Interval upravíte v Nastavení → Poloha a historie → Nastavení sdílení polohy. Zapnutí a vypnutí je v sekci Lidé a poloha i hlavní nabídce. Odesílání probíhá pouze ve viditelné stránce po výslovném potvrzení. Uchovává se jediný poslední bod, nikoli historie. Při ztrátě spojení platnost končí nejpozději 90 sekund od posledního přijetí. Změna nastavení ukončí relaci; vypršelé vzorky čistí Nextcloud CRON. Rodinné vztahy neudělují přístup k živé poloze ani právo spravovat záznam jiného účtu.
