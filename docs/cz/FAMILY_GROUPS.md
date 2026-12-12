# Rodinné skupiny (1.5.4)

Správa členství je v Nastavení → Skupiny. Vlastník založí skupinu a pomocí Core pickeru pozve konkrétní účty. Nové pozvánky od 1.7.4 nemají časovou expiraci; pozvaný vidí název a vlastníka, seznam členů až po přijetí. Přijetí je dobrovolné. Člen může odejít; vlastník může odebrat člena nebo zrušit skupinu. Limit je 16 členství/pozvánek na účet a 32 členů/pozvánek na skupinu.

Od 1.7.4 se nové pozvánky zobrazují ve zvonečku Nextcloudu (vyžaduje aktivní aplikaci Notifications). Akce Přijmout/Odmítnout jsou autentizované POST požadavky s CSRF a identifikátorem konkrétní pozvánky. Vlastník dostává samostatné oznámení výsledku. Po vyřešení či odvolání se pozvánka odstraní ze zvonečku; při zrušení skupiny či odstranění účtu se neplatná pozvánka odstraní při zpracování oznámení. Pokud příjemce oznámení ručně skryje, žádost zůstává dostupná v nastavení. Starší pozvánky mají původní expiraci: vlastník může v podrobnostech skupiny použít Znovu odeslat pozvánku (platná čekající pozvánka) nebo pozvat uživatele znovu (již expirovaná pozvánka). Nové odeslání nahrazuje starý identifikátor. Při chybě doručení zůstává žádost v aplikaci, vlastník ji může znovu odeslat. Samostatné návrhy vztahů rodič–dítě si ponechávají původní pravidla. Migrace přidává pouze sloupec invite_token.

Členství není GPS ACL. Ani vlastník rodiny, ani správce Nextcloudu nemá z této role právo číst živou polohu či historii nebo měnit záznam jiného uživatele. Dosavadní samostatná explicitní sdílení zůstávají nezávislá na rodinách, včetně při odchodu z rodiny. Pro odvolání existujícího GPS sdílení použijte příslušnou sekci sdílení. API používá autentizaci, standardní CSRF a serverové kontroly přesné identity. Nová migrace přidává `hc_nav_family` a `hc_nav_family_mem`. Žádná změna dosavadních tabulek. Událost odstranění účtu uklízí jeho členství, případně jím vlastněné rodinné skupiny.

## Potvrzené rodinné vztahy

Dospělý člen může navrhnout vztah s jiným potvrzeným členem téže rodiny. Pro návrh výslovně deklaruje plnoletost. Pozvánka na vztah platí sedm dní. Oslovený účet musí sám zadat vlastní datum narození a potvrdit vztah. Jde o deklaraci uživatelů, nikoli ověření věku, právního opatrovnictví nebo totožnosti. Jeden člen může potvrdit více nezávislých vztahů. Samotný vztah neposkytuje GPS oprávnění ani správu nastavení jiného účtu.

Ukládá se pouze odvozený okamžik dosažení 18 let (`adult_at`, UTC půlnoc narozenin; pro 29. únor v nepřestupném roce 28. února). Tato hodnota je osobní údaj; API ji vydává pouze jejímu subjektu. Další potvrzení musí odpovídat dříve uložené hranici. V této etapě není k dispozici oprava chybně zadaného data. Hodnota zůstává u účtu i po odstranění vztahu, aby novou pozvánkou nešlo znovu aktivovat ukončený věkový režim; odstraní se při smazání účtu. Stav `ended` se vypočítává při každém výpisu od hranice 18 let, bez závislosti na CRONu. Členství v rodině přitom zůstává. Odvolat vztah může kterákoli strana. Odchod, odebrání člena nebo zrušení rodiny odstraní příslušné vztahy; nové členství je neobnoví.

Nativní migrace přidává `hc_nav_family_rel` a `hc_nav_family_age`. Dosavadní samostatná sdílení a data jsou nedotčena. Ověření opatrovnické role a správa nastavení jiného účtu nejsou implementovány. Budoucí sdílení musí být transparentní, výslovně povolené, odvolatelné a bez skrytého či automatického zahájení záznamu. Před vydáním je nutné ověřit skutečnou databázi, souběh požadavků, nativní odstranění účtu, ochranu citlivých údajů a CP21.

## Rodinné sdílení historie (1.5.2)

V potvrzeném vztahu může účet, jemuž historie patří, samostatně povolit každému dospělému čtení snímku za poslední 1, 7 nebo 30 dní. Příjemce nesmí měnit ani mazat záznamy. V rodinném panelu zvolí „Zobrazit sdílenou historii“; prohlíží ji ve stávající mapové vrstvě historie. Souhlas je platný nejvýše 24 hodin a nikdy za věkovou hranici 18 let. Posledních 31 sekund se nezahrnuje, aby nebylo možné přidat později přijatý GPS bod do již uděleného snímku. Prázdný snímek je povolen. Smazání vlastních bodů je odstraní i ze snímku, grant může zůstat prázdný do expirace.

Oprávnění `hc_nav_fam_hist` je vázané na rodinu a přesný vztah; odvolat jej může kterákoli strana. Zánik vztahu, členství, rodiny, věková hranice nebo změna globální politiky sdílení zablokují další čtení. Odvolání vztahu fyzicky odstraňuje grant, nikoliv historii. Data se nekopírují do složek dospělých. Běžné nezávislé granty historie z předchozích verzí nejsou tímto mechanismem měněny; jejich odvolání je samostatné. Zobrazené body se v klientovi přestanou zobrazovat po neúspěšné pravidelné kontrole (interval cca 10 s, nejvýše 12 s od zahájení posledního úspěšného požadavku). Již přečtená data nelze od příjemce zpětně získat.

Vzdálené spouštění sledování není implementováno.

## Rodinná živá poloha (1.5.3)

V sekci Lidé a poloha → Rodinné skupiny zvolte Spustit rodinné sdílení polohy, vyberte jednotlivé potvrzené vztahy a výslovně spusťte relaci. Výběr se neopakuje automaticky. Běžní příjemci nejsou v této relaci oprávněni; jejich nastavení zůstává uloženo. Příjemce vidí aktuální polohu v běžné mapové vrstvě sdílených poloh. V rodinném panelu může kterákoli strana odvolat konkrétní grant. Server kontroluje členství, potvrzený vztah, věk a globální pravidla při čtení i odesílání. Platnost vzorku je maximálně 90 sekund, pro příjemce nejdéle do dosažení 18 let. Zrušení vztahu odstraní jeho grant. Po skončení relace je nezbytný nový výslovný souhlas. Historie se touto relací neukládá.

Migrace přidává tabulku `hc_nav_fam_live` a nedestruktivní sloupec `family_only` s výchozí hodnotou 0 do `hc_nav_live`. Pořadí zámků: vlastník živé polohy → rodina. Není zavedeno dálkové řízení zařízení ani ověřování právního opatrovnictví.

## Přehled rodinných oprávnění a věková upozornění (1.5.4)

Nastavení → Rodinné skupiny obsahuje správu rodin a přehled jejich oprávnění. Nastavení → Poloha a historie obsahuje ostatní předvolby polohy. Přehled rodinných oprávnění je dostupný i v rodinném panelu. Zobrazuje přijaté a udělené aktivní rodinné READ granty podle poslední odpovědi serveru, jejich druh, rodinu, protistranu a expiraci. Čas ověření je uveden; tlačítko Obnovit získá nový snímek. Správa/odvolání zůstává u příslušného vztahu. Běžné nerodinné granty lze spravovat také v Lidé a poloha → Komu sdílím polohu a historii. Rodinná oprávnění zůstávají spravována v rodinné sekci.

Vlastní účet obdrží informační upozornění při zbývajících nejvýše 30 dnech, nejvýše 7 dnech a během prvních 30 dní od plnoletosti. Upozornění je zobrazeno v záhlaví Lidé a poloha (i sbaleném) a v přehledu. Vyhodnocuje se serverem při načtení aplikace nebo obnovení rodinného panelu/přehledu; neposílají se e-maily, push ani upozornění jiným účtům. Nejde o spouštěč změny práv: věková hranice se nadále vynucuje při každém autorizovaném čtení. Žádné nové tabulky ani migrace.


## Změny 1.7.1

- Skupiny (i pro přátele) mají stručný seznam a vlastní nástroje: podrobnosti, přejmenování vlastníkem, odstranění a výběr již oprávněných historií členů. Výběr členů skupiny v nastavení přidává konkrétní individuální příjemce, nikoli automatická skupinová oprávnění.
- Jeden hlavní přepínač sdílení s přehledem příjemců; volitelné ukládání vlastní historie při sdílení, s výslovným souhlasem a ukončením provázané relace. Zobrazení přijatých poloh v globálním nastavení.
- Uchovávání nových bodů 1, 7, 30, 90, 180 nebo 365 dní, případně bez automatického mazání. Datum a období při prohlížení historie; starší expirace neměníme.
