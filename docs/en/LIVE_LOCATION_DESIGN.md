# Account location sharing and devices (1.7.6)

Configure recipients in Settings → Location and history. Start sharing and confirm the recipients; the first start authorizes this browser. On another device logged into the same account, open the app and choose Allow this device, either by the switch or in Settings → My devices. This is explicit per-browser consent, not device fingerprinting or remote activation. A browser without permission does not publish. Each device also needs browser geolocation permission.

The account state is polled approximately every 10 seconds. Online means that the authorized source has provided a fresh sample in the active session, not that it is logged in elsewhere in Nextcloud. The most accurate fresh sample wins (newer on ties). My location uses that account sample; when sharing is off or no fresh source exists, it uses local geolocation. Closing or hiding a page detaches its source; other authorized visible sources continue. Explicit stop ends the account session. No samples for 90 seconds ends the session; a new explicit start is required. No locked-phone/background tracking is implemented.

A maximum of 16 browser authorizations are stored as hashes of random secrets, with only one temporary point per source. The nullable `hc_nav_live.devices_json` migration retains previous data. A fresh sample must be within 75 seconds of receipt and 90 seconds of capture. Approximate accuracy up to 10 km is shown with uncertainty; only samples accurate to 100 m enter the optional private history. A session epoch and per-page detach prevent stale writes. Original recipient and family ACL checks are preserved; the device list is owner-only. When enabled, linked history records only the winning source, respecting its retention and rate/movement limits; it does not replace an independent recording. Its actual frequency is limited by available live samples. Raw development package, real Nextcloud/MariaDB and physical-device integration still required.

---

> Historical notes below; the single-page sharing behavior is superseded by the account session above.

> Historical design from 1.2.0; superseded for voluntary live sharing by the implementation in 1.2.1. History and family roles remain proposals.

> Historical design notes (1.2.0). For current private history see [LOCATION_HISTORY.md](LOCATION_HISTORY.md). The prototype table names below are not deployed schema.


# Live location / živá poloha – vývojový prototyp 1.2.0

Nejde o nasaditelné API. `LocationPolicy.php` a `sampling.cjs` jsou samostatně testovatelné modely pravidel, **nejsou načítány aplikací**. Nepoužívají skutečné polohy, účty, soubory historie ani síť. V běhové aplikaci je v této etapě pouze nové členění panelu.

## Budoucí integrace (návrh, nikoli hotová funkce)

- Vlastní aktuální poloha: výchozí vypnuto, výslovný souhlas a konkrétní účty příjemců; viditelný stav a rychlé zastavení. Žádné automatické zapnutí po načtení stránky. Neaktivní dokument nic neodesílá. Platnost krátké relace ověřuje server; expirovaná poloha se nesmí vracet. Uchování nejvýše posledního vzorku, nikoli historie. Produkční implementace musí atomicky zamykat aktualizace, ukončení a odvolání práv, včetně paralelních požadavků z více zařízení; expirovaný stav fyzicky odstranit. Ověřit existenci a stav příjemce, limit požadavků, CSRF, autentizaci, no-store, zákaz logování GPS a úklid při odstranění účtu. Token pouze interně pro relaci odesílatele. Identita ze serverové relace, nikoliv z klienta. Žádná výjimka pro admina.
- Nastavení: příjemci, pevný interval (návrh 10–60 s), dynamický pohyb a pravidelný heartbeat (max. 60 s v prototypu; při nedostupném čerstvém GPS vzorku relace expiruje). Časování je návrh pro první iteraci, nikoliv garantované pozadí. Přesnost a stáří zobrazené polohy mají být viditelné.
- Historie: samostatné explicitní zapnutí, retenční pravidla, oddělené read ACL. Pozdější etapa, žádné ukládání historie v prototypu. Jedna kopie na subjekt, oprávnění oddělená od vlastnictví. Export/čtení jen při platném oprávnění.
- Rodinné vztahy: samostatná pozdější etapa. Potvrzené vztahy a oprávnění po jednotlivých osobách, izolace rodin, žádná tajná aktivace GPS. Dítě musí vidět, kdo má přístup. Více potvrzených opatrovníků, samostatné právo číst živou polohu a historii. Role sama nedává přístup ani nemůže zapnout vzdálené snímání. Nutné vyřešit souhlas, věk a změny opatrovnictví před implementací.
- Mapa: samostatná vrstva poloh, seznam oprávněných sdílení, nezávislá na místech a FIT/GPX. Historie může využít existující zobrazení tras, ale nepřebírá jeho ACL.
- Produkční databáze: nativní migrace Nextcloud; návrh tabulek `hc_nav_live_grant` (owner, recipient, právo číst), dočasná relace/poslední poloha s TTL a později zvláštní tabulky historie a potvrzených rodinných vazeb. Žádné přímé sdílení fyzických souborů. Před nasazením ověřit správu zámků, úklid a migrace na podporovaných DB.
- Testy READ existujících seznamů na skutečném Nextcloudu jsou stále BLOCKING před veřejným vydáním.

`php tests/live_location_policy.php` a `node tests/live_location_sampling.cjs` spouštějí pouze izolované modelové testy; neověřují serverové ACL, autentizaci ani síť.


## Changes in 1.7.1

The main switch shows explicitly configured recipients and the active family scope. Group member selection expands to individual recipients, not a dynamic group ACL. Optional private history recording starts with explicit confirmation and stops with its linked sharing session. Marker visibility and recording preference are global user settings.
