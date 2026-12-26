**Česky** | [English](../en/DATA.md)

# Data a sdílení

Seznamy, vnořené seznamy, místa, oblíbené položky, pořadí a oprávnění ukládá Shared App Core v prostoru aplikace `hc_navigation`. Na tabulky Core se používá nastavený prefix databáze Nextcloudu. Navigace má také vlastní nativně migrované tabulky GPS tras, živých poloh a soukromé historie. Viz [soukromá historie](LOCATION_HISTORY.md).

Seznam patří vlastníkovi. Sdílení může cílit na uživatele nebo skupiny a povolit čtení nebo úpravy. Místo může zdědit přístup ze seznamu nebo mít vlastní sdílení. Vlastník spravuje přístup. Příjemce s právem čtení nemůže ukládat změny.

Uložená místa a pořadí seznamů zůstávají dostupná po načtení stránky. Polohu zařízení a mapové předvolby spravuje Core a nastavení aplikace. Vyhledávání adres používá Photon s daty OpenStreetMap; předání trasy otevře nastaveného externího poskytovatele map nebo navigace, kterému se předají příslušné souřadnice.

Nastavení dopravy a viditelnost regionálních hranic jsou předvolby účtu. Importované dopravní soubory patří do Souborů uživatele a připravené mapové výřezy do úložiště aplikace. Přibalený soubor `appinfo/regional-boundaries/cz.json` obsahuje veřejnou geometrii hranic. Podrobnosti jsou v [dokumentaci dopravy](TRANSIT.md).
