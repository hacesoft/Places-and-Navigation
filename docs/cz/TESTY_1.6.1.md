# Navigace 1.6.1 – lokální ověření (2026-12-09)

- Nový test `sidebar_persistence_browser.py`: PASS, pět skupin scénářů: obnova hlavních a vnořených sekcí a seznamů; úplné sbalení a nové otevření aplikace; oddělení účtů; poškozené či zakázané úložiště; mobilní ouško.
- Použit skutečný frontend Core 0.31.6 a Navigace v Chromiu, simulované serverové služby a trvalé úložiště přenášené mezi novými dokumenty. Navigace na URL byla v prostředí blokována; reálný refresh URL a nativní localStorage nebyly ověřeny.
- `touch_sidebar_browser.py`: PASS, šest velikostí displeje.
- `hds_smoke.py`: 25/25, 11 jazyků, 414 klíčů. `deployed_version.php`: PASS, 1.6.1.
- Preference jsou lokální pro konkrétní účet a prohlížeč, nikoli synchronizované mezi zařízeními. Při prvním spuštění bez uloženého stavu platí výchozí akordeon verze 1.6.0. Nemění se mapový filtr, oprávnění ani relace sdílení. Stav kategorií v dialogu globálního nastavení není součástí této změny.
- Skutečný Nextcloud, kompletní instalátor, ostatní regresní sady a CP21: NOT_RUN.
