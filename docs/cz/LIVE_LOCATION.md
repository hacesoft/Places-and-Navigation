# Sdílení polohy účtu a zařízení (1.7.6)

1. V Nastavení → Poloha a historie nastav příjemce a volitelný záznam historie.
2. Zapni sdílení a potvrď příjemce. První zapnutí povolí i aktuální prohlížeč. Povol oprávnění k poloze v prohlížeči.
3. Na druhém zařízení otevři aplikaci pod stejným účtem. V Nastavení → Moje zařízení nebo přímo u přepínače stiskni Povolit toto zařízení. Tato autorizace je jednorázová pro konkrétní prohlížeč/účet; vymazání jeho dat ji zruší na klientovi, serverový záznam lze odvolat v nastavení.
4. Aktivní stav se načítá z účtu přibližně po 10 s; zařízení s povolením může poskytovat polohu bez dalšího zapínání. Stav Připojeno znamená, že zařízení dodalo čerstvý vzorek v aktivní relaci, nikoliv že je přihlášeno jinde v Nextcloudu. Zdroj je automatický: nejpřesnější čerstvá poloha, při shodě novější. Moje poloha na PC použije čerstvý vzorek účtu; po vypnutí nebo nedostupnosti použije lokální geolokaci, nikoliv starou polohu telefonu.
5. Zavření nebo skrytí jedné stránky odpojí její zdroj. Bez vzorku po 90 s sdílení vyprší. Výslovné vypnutí zastaví celý účet okamžitě na serveru. Po expiraci je nutné nové zapnutí. Zobrazení příjemce se aktualizuje periodicky. Záznam na pozadí nebo při zamknutí telefonu není implementován.

## Technické omezení a ochrana

- Autorizace nejvýše 16 prohlížečů: náhodný tajný klíč v lokálním úložišti, server ukládá pouze hash. Příjemce nevidí registr zařízení. Relace má vlastní generaci, požadavky z předchozí generace a odpojené stránky se odmítají. Nepřidává se žádný ACL; původní běžné a rodinné READ kontroly zůstávají platné.
- `hc_nav_live.devices_json` je nullable; staré řádky zůstávají beze změny. Dočasně nejvýše jeden čerstvý vzorek na zdroj, čtení vybírá pouze neexpirovaný bod (do 75 s od přijetí, do 90 s od pořízení). Přibližná poloha do 10 km se zobrazuje s uvedenou nejistotou. Staré vzorky se odstraňují při publikaci, odpojení, ukončení a periodickém úklidu.
- Je-li volba ukládat historii při sdílení zapnutá, server ukládá pouze vítězný vzorek s přesností do 100 m. Soukromá historie zůstává jedna na účet a má samostatná oprávnění; její konfigurace a retence se nemění. Pokud běží samostatný soukromý záznam, server jej nepřepisuje. Frekvence provázané historie je omezena frekvencí dostupných živých vzorků. Při výpadku není garantován záznam.
- Jde o vývojový RAW-SOURCE. Skutečné GPS, Nextcloud, MariaDB a více PHP workerů vyžadují integrační ověření.

---

> Historický popis předchozích verzí (následující omezení jedné stránky byla nahrazena výše).

# Dobrovolné sdílení aktuální polohy (1.2.2)

- Nastavení → Nastavení sdílení polohy: vyberte jednotlivé uživatele (nejvýše 32), režim a interval. Uložení končí stávající relaci.
- Nabídka aplikace → Zapnout sdílení polohy: potvrďte seznam příjemců; poté je vyžadována nová GPS poloha. Výchozí stav je vypnuto.
- Sekce Sdílené polohy zobrazuje příchozí polohy, čas vzorku, přesnost a přepínač značek. Příjemce může pouze číst.
- Pevné intervaly 10/15/30/60 s. Dynamický režim: nejméně 10 s mezi odesláními, posun větší než 25 m a součet nepřesností nebo pravidelná aktualizace nejpozději po přibližně minutě, pokud je dostupný čerstvý vzorek. Odmítnutí vzorku staršího než 30 s nebo s nejistotou větší než 100 m.
- Při skrytí stránky je odesílání ukončeno; po návratu se automaticky nezapíná. Při výpadku spojení vyprší relace nejpozději 90 s od posledního přijatého bodu. U příjemce se značky aktualizují přibližně po 10 s. Při ztrátě spojení je mapa skryje.
- Server ukládá jediný poslední bod do hc_nav_live a explicitní ACL do hc_nav_live_acl; token je hashován. ACL se vyhodnocuje při každém čtení. Po vypnutí se bod odstraní; expirované vzorky čistí úloha Nextcloudu.
- Živé sdílení samo historii neukládá. Od 1.3.0 existuje nezávislá [soukromá historie](LOCATION_HISTORY.md). Rodinné role, předání práv v 18 letech a nativní mobilní aplikace zatím nejsou implementovány. Bez tajného sledování.
- Vývojový balíček; vyžaduje integrační test DB migrace, reálných oprávnění a CRON a bezpečnostní audit před publikací.


## Změny 1.7.1

- Skupiny (i pro přátele) mají stručný seznam a vlastní nástroje: podrobnosti, přejmenování vlastníkem, odstranění a výběr již oprávněných historií členů. Výběr členů skupiny v nastavení přidává konkrétní individuální příjemce, nikoli automatická skupinová oprávnění.
- Jeden hlavní přepínač sdílení s přehledem příjemců; volitelné ukládání vlastní historie při sdílení, s výslovným souhlasem a ukončením provázané relace. Zobrazení přijatých poloh v globálním nastavení.
- Uchovávání nových bodů 1, 7, 30, 90, 180 nebo 365 dní, případně bez automatického mazání. Datum a období při prohlížení historie; starší expirace neměníme.
