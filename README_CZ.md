# Místa a navigace pro Nextcloud 2.0.0

[English](README.md) · [Instalace](docs/cz/INSTALLATION.md) · [Souhrn změn od 1.8.17](CHANGELOG.cs.md#200-2026-12-26)

Ukládejte místa a plánujte výlety v mapě svého Nextcloudu. Vedle oblíbených bodů můžete zobrazit zaznamenané jízdy, fotografie s polohou, zastávky veřejné dopravy i hranice regionů.

![Mapa aplikace Místa a navigace](https://raw.githubusercontent.com/hacesoft/Places-and-Navigation/main/screenshot/01.png)

## Jak začít

1. V Nextcloudu 35 nainstalujte a zapněte [HC Shared App Core 0.31.7 nebo novější](https://github.com/hacesoft/core) a poté aplikaci Místa a navigace. Podrobnosti jsou v [instalačním návodu](docs/cz/INSTALLATION.md).
2. Vyhledejte místo nebo adresu. Místo uložte do vlastního seznamu nebo z výsledku otevřete plánovač. Výpočet trasy využívá nastaveného poskytovatele Mapy.com a jeho limity. Vypočtenou trasu můžete sledovat podle GPS v otevřené aplikaci nebo předat externí navigaci.
3. V **Nastavení → Veřejná doprava** zvolte zemi a zdroje, zapněte vrstvu a uložte změny. V části **Příprava dopravních dat** uvidíte stav všech zapnutých souborových zdrojů. Zapnutí hranic je také v nabídce **Mapový podklad**.

## Co na mapě najdete

- **Místa a seznamy** pro ukládání a sdílení s uživateli a skupinami Nextcloudu.
- **GPS trasy** s importem GPX, FIT a ZIP, soukromým archivem originálů, grafy a porovnáním jízd. Výběr zobrazených jízd se ukládá k účtu.
- **Fotografie a videa** s uloženou polohou z vybraných složek, s filtrem období a galerií aktuálního výřezu.
- **Veřejnou dopravu** se zastávkami a barevnými linkami, GTFS, GeoJSON a doplňkovým Overpassem. Pokrytí, dostupnost geometrie a aktuálnost závisí na zdrojích.
- **Hranice regionů** pro Česko, Slovensko, Rakousko, Německo, Nizozemsko, Řecko, Chorvatsko a Maďarsko.
- **Živou polohu a soukromou historii** s vlastními volbami pro sdílení. Na telefonu se levý panel otevírá bočním ouškem a růžice umí natočit mapu podle směru pohybu.

## Dokumentace

| Oblast | Návod |
| --- | --- |
| Nasazení, aktualizace a požadavky | [Instalace](docs/cz/INSTALLATION.md) · [Core a aktualizace](docs/cz/CORE_AND_UPDATES.md) |
| Dopravní data, import, hranice a příprava | [Veřejná doprava](docs/cz/TRANSIT.md) |
| Projížďky a média | [GPS trasy](docs/cz/TRACKS.md) · [Fotografie a videa](docs/cz/PHOTOS.md) |
| Soukromí uživatelů | [Data a sdílení](docs/cz/DATA.md) · [Živá poloha](docs/cz/LIVE_LOCATION.md) · [Historie polohy](docs/cz/LOCATION_HISTORY.md) · [Rodinné skupiny](docs/cz/FAMILY_GROUPS.md) |
| Ovládání v úzkém okně a na telefonu | [Mobilní rozhraní](docs/cz/MOBILNI_LAYOUT.md) |

## Sestavení a licence

Zdrojový projekt obsahuje připravené soubory JS a CSS. Vývojový příkaz `sh build-release.sh` kontroluje překlady a vytváří místní archivy. Podpis a vydání zajišťuje HaCeSOFT Publisher.

Licence [AGPL-3.0-or-later](LICENSE). Zdroje a podmínky použití mapových a dopravních dat jsou v [dokumentaci dopravy](docs/cz/TRANSIT.md).
