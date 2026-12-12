> Od 1.7.6: je-li zapnuto ukládání při sdílení, server ukládá pouze vybraný zdroj účtu. Samostatný záznam níže zůstává oddělený. Frekvence závisí na živých vzorcích; po vypnutí sdílení se provázaná relace ukončí, body zůstávají.

# Soukromá historie polohy (1.4.0)

- Globální nastavení → Nastavení soukromé historie: pevné intervaly 10/15/30/60 s nebo dynamické vzorkování jako u živého sdílení; uchovávání nových bodů 1/7/30 dní (výchozí 7). Uložení zastaví aktuální relaci. Dříve uložené body mají vlastní původní expiraci.
- V nabídce ⋯ nebo sekci Soukromá historie polohy spustíte vlastní záznam po potvrzení. Živé sdílení nemusí být zapnuté. V záhlaví je viditelný stav. Záznam funguje pouze při viditelné stránce; při skrytí se zastaví a po návratu sám neobnoví. Při výpadku vyprší relace nejpozději 90 s po posledním přijatém vzorku.
- Vyberte období 1/7/30 dní a Zobrazit moji historii. Mapa zobrazí nejvýše 1000 bodů na stránku; tlačítka umožní starší stránky a návrat k nejnovější. Mezi relacemi a mezerami přes 120 s se body nespojují. Zobrazení lze skrýt bez smazání. Smazat moji historii po potvrzení ukončí záznam a vymaže všechny vlastní body; nezmění živé sdílení.
- Nativní migrace přidá `hc_nav_hist_cfg` a `hc_nav_hist_point`. Všechny zápisové operace používají výhradně identitu z relace. Čtení cizí historie vyžaduje samostatný READ grant; žádná výjimka pro admina. Token je hashován; zápis bodu a aktualizace relace jsou atomické. Body po expiraci nejsou čitelné ani před úklidem; CRON čistí nejvýše 1000 expirovaných bodů za běh po 5 min. Událost odstranění účtu čistí jeho historii. Zálohy databáze mohou obsahovat starší kopie; nejde o zaručený výmaz záloh.
- Tato etapa nezahrnuje rodinné role ani sledování na pozadí. Před publikací je nutné ověřit skutečnou migraci, CRON, mazání účtu a souběh požadavků na Nextcloudu. Vývojový RAW-SOURCE, nikoli podepsaný release.

## Sdílení historie (1.4.0)

- Nastavení → Nastavení soukromé historie → Nastavení sdílení historie. Vyberte konkrétního uživatele a období 1/7/30 dní. Potvrďte sdílení již existujících bodů na 24 hodin. Nové body se automaticky nezahrnou.
- Příjemce v sekci historie obnoví seznam „Historie sdílená se mnou“ a vybere uživatele. Historie se vykreslí oranžově a přerušovaně na stejné mapě jako GPS trasy. Jde pouze o čtení, nikoli kopii nebo import do archivu.
- Odvolání je okamžité na serveru. Otevřený klient ověřuje přístup nejméně každých 10 sekund a při chybě nebo bez potvrzení během 12 sekund zahodí body. Již přečtené údaje nelze příjemci technicky odebrat. Vymazání vlastní historie odvolá všechna její sdílení.
- Nová nativní migrace přidá `hc_nav_hist_acl`, bez zásahu do existujících tabulek. Při čtení se kontroluje příjemce, stav účtů a politika Nextcloudu. Rodinné role, trvalé sdílení budoucích bodů a sportovní grafy historie nejsou součástí 1.4.0.


## Změny 1.7.1

- Skupiny (i pro přátele) mají stručný seznam a vlastní nástroje: podrobnosti, přejmenování vlastníkem, odstranění a výběr již oprávněných historií členů. Výběr členů skupiny v nastavení přidává konkrétní individuální příjemce, nikoli automatická skupinová oprávnění.
- Jeden hlavní přepínač sdílení s přehledem příjemců; volitelné ukládání vlastní historie při sdílení, s výslovným souhlasem a ukončením provázané relace. Zobrazení přijatých poloh v globálním nastavení.
- Uchovávání nových bodů 1, 7, 30, 90, 180 nebo 365 dní, případně bez automatického mazání. Datum a období při prohlížení historie; starší expirace neměníme.
