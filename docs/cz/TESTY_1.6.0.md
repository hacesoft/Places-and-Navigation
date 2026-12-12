# Navigace 1.6.0 – lokální ověření (2026-12-08)

- 25/25 lokálních HDS kontrol; 11 jazyků, 414 klíčů, shoda JS/JSON a zástupných parametrů.
- 11/11 izolovaných PHP a Node.js testovacích sad, včetně původních ACL, migrací a prodlužování intervalů.
- 15/15 testovacích sad Chromium, navíc mobilní opakování rodinného scénáře (390 × 840). Některé paralelní běhy překročily časový limit; při samostatném opakování prošly. Test horní polohy kontextového menu nyní používá nižší viewport, protože hlavní akordeon je kratší.
- Nový scénář: tři hlavní sekce; dvě přímé akce vlastní polohy; výběr příjemce sám neuděluje oprávnění; zrušení potvrzení nezapíše změnu; potvrzená změna běžných příjemců; samostatný snímek historie a jeho odvolání. Žádné automatické spuštění živé polohy nebo záznamu. Rodinná práva nadále samostatná.
- Porovnání s archivem 1.5.6: PHP služby a migrace, routes.php, originální ikona a instalační skript jsou bitově shodné.
- Skutečný Nextcloud, nový kompletní běh instalátoru a Publisher CP21: NOT_RUN. Jedná se o vývojový RAW-SOURCE, nikoli certifikované vydání.
