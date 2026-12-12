**Česky** | [English](../en/MOBILE_LAYOUT.md)

# Navigace: mobilní rozložení

Verze: 1.0.0. Aplikace používá Layout API Shared App Core na Nextcloudu 35.

Core určuje dostupnou výšku a režim postranního panelu podle šířky aplikace. Na úzké obrazovce se seznam otevírá nad mapou a má vlastní posuv. Mapa zpracovává dotykové posouvání a zoom; seznam, vyhledávání a nastavení používají běžný posuv prohlížeče.

## Kontrola na telefonu

Vyzkoušejte mapu, postranní seznam, hledání, sdílení a nastavení. V úzkém okně na desktopu ověřte, že panel a tlačítko menu přepínají do stejného režimu.

Od 1.1.6 je na PC vyhledávání v jednom řádku s názvem aplikace. Na mobilu zůstává nad mapou; plánování a vrstvy jsou v nabídce tří teček na obou rozloženích.

## Sdílení a dialogy (1.1.17)
Sdílení místa nebo seznamu se otevírá ve společném dialogu Core. Dialog respektuje viditelnou plochu prohlížeče včetně klávesnice; delší obsah je posuvný. Otočení zařízení neukončuje otevřený dialog. Výsledky hledání příjemců jsou součástí posuvného obsahu. Kontextové nabídky jsou omezeny na viditelný výřez.
