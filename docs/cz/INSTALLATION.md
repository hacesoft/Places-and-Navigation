**Česky** | [English](../en/INSTALLATION.md)

# Instalace

Vyžaduje Nextcloud 35, PHP 8.3 nebo novější a [Shared App Core 0.31.7 nebo novější](https://github.com/hacesoft/core). Zdrojový archiv obsahuje hotové soubory pro prohlížeč; na NASu se nespouští npm sestavení.

## Instalace z Nextcloud App Store

Ve správě aplikací nainstalujte a zapněte Core. Potom vyhledejte **Místa a navigace** a nainstalujte nebo aktualizujte podepsané vydání. Nextcloud spustí nativní migrace při instalaci či aktualizaci. V části **O aplikaci** lze ověřit verzi aplikace i Core.

Pro přípravu dopravy a indexaci médií musí pravidelně běžet úlohy Nextcloudu na pozadí. Pro výpočet trasy nastavte poskytovatele Mapy.com v Core.

## Vývojové nasazení na Synology a Dockeru

1. Nainstalujte a zapněte Core.
2. Rozbalte archiv aplikace do samostatného pracovního adresáře na NASu.
3. V tomto adresáři spusťte `sudo sh ./install.sh`.
4. Otevřete aplikaci, ověřte zobrazenou verzi, uložte nastavení a znovu načtěte stránku. V části O aplikaci zkontrolujte verzi aplikace i Core.

Instalátor vyhledá kontejnery Nextcloudu, připraví aplikaci, před nahrazením živého kódu zkontroluje PHP a vypíše původní/novou verzi a velikost instalace. Nerestartuje kontejnery. Instalace zobrazuje číslované kroky v reálném čase; při chybě zobrazí CHYBA a diagnostiku. Příliš staré či vypnuté Core instalaci zastaví. Navigace používá nativní migrace vlastních tabulek GPS tras, živých poloh, soukromé historie a indexu médií; instalátor ověřuje schéma bez mazání existujících dat. Data Core ani staré navigace se nemažou. Před instalací mějte běžnou zálohu databáze a dat Nextcloudu.

`uninstall.sh` odstraňuje aplikaci podle dodaného odinstalačního postupu. Před potvrzením odstranění si přečtěte jeho výzvy; sdílené služby Core mají vlastní správu.

## Sestavení

Ve zdrojovém adresáři spusťte `sh build-release.sh`. Zkontroluje katalogy 11 jazyků a vytvoří runtime ZIP/tar.gz i úplný zdrojový ZIP. Místní výstupy slouží k vývojovému ověření. Podepsaný archiv pro App Store připravuje HaCeSOFT Publisher. Zdrojový ZIP obsahuje instalaci, odinstalaci, oba kořenové README, dokumentaci a zdroj aplikace. Neobsahuje dočasné soubory, předchozí archivy ani závislosti typu node_modules.
