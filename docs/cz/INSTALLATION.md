**Česky** | [English](../en/INSTALLATION.md)

# Instalace

Vyžaduje Nextcloud 35, PHP 8.3 nebo novější a [Shared App Core 0.31.7 nebo novější](https://github.com/hacesoft/core). Zdrojový archiv obsahuje hotové soubory pro prohlížeč; na NASu se nespouští npm sestavení.

1. Nainstalujte a zapněte Core.
2. Rozbalte archiv aplikace do samostatného pracovního adresáře na NASu.
3. V tomto adresáři spusťte `sudo sh ./install.sh`.
4. Otevřete aplikaci, ověřte zobrazenou verzi, uložte nastavení a znovu načtěte stránku. V části O aplikaci zkontrolujte verzi aplikace i Core.

Instalátor vyhledá kontejnery Nextcloudu, připraví aplikaci, před nahrazením živého kódu zkontroluje PHP a vypíše původní/novou verzi a velikost instalace. Nerestartuje kontejnery. Instalace zobrazuje 19 číslovaných kroků v reálném čase; při chybě zobrazí CHYBA a diagnostiku. Příliš staré či vypnuté Core instalaci zastaví. Navigace používá nativní migrace vlastních tabulek GPS tras, živých poloh a soukromé historie; instalátor ověřuje schéma bez mazání existujících dat. Data Core ani staré navigace se nemažou. Před instalací mějte běžnou zálohu databáze a dat Nextcloudu.

`uninstall.sh` odstraňuje aplikaci podle dodaného odinstalačního postupu. Před potvrzením odstranění si přečtěte jeho výzvy; sdílené služby Core mají vlastní správu.

## Sestavení

Ve zdrojovém adresáři spusťte `sh build-release.sh`. Zkontroluje katalogy 11 jazyků a vytvoří runtime ZIP/tar.gz i úplný zdrojový ZIP. Zdrojový ZIP obsahuje instalaci, odinstalaci, oba kořenové README, dokumentaci a zdroj aplikace. Neobsahuje dočasné soubory, předchozí archivy ani závislosti typu node_modules.
