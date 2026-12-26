[Česky](../cz/INSTALLATION.md) | **English**

# Installation

Requires Nextcloud 35, PHP 8.3 or newer and [Shared App Core 0.31.7 or newer](https://github.com/hacesoft/core). The supplied repository archive contains prebuilt browser assets; there is no npm build step on the NAS.

## Nextcloud App Store installation

Install and enable Core in Nextcloud Apps, then find **Places & Navigation** and install or update the signed release. Nextcloud runs native migrations when needed. Use **About application** to verify the installed app and Core versions.

Regular Nextcloud background jobs prepare transport files and index media. Route calculation requires a configured Mapy.com provider in Core.

## Development deployment on Synology and Docker

1. Install and enable Core.
2. Extract the application archive into a separate working directory on the NAS.
3. In that directory run `sudo sh ./install.sh`.
4. Open the application, check its displayed version, save a setting and reload the page. Check the About view for both application and Core versions.

The installer identifies Nextcloud containers, stages the application, checks PHP before replacing live code and reports the old/new version and installed size. It does not restart containers. The installer displays numbered steps live and reports CHYBA and diagnostics on failure. An outdated or disabled Core blocks installation. Navigation uses native migrations for its own tracks, live location, private history and media index tables; the installer verifies the schema without deleting existing data. Core and legacy data are not removed. Keep a normal Nextcloud database/data backup before deployment.

`uninstall.sh` removes the application through the supplied uninstall workflow. Read its prompts before confirming removal; shared Core services have their own lifecycle.

## Building

Run `sh build-release.sh` in the source directory. It verifies the 11 language catalogs and creates runtime ZIP/tar.gz and a full source ZIP. The full source ZIP includes installation and uninstall scripts, both root READMEs, documentation and runtime source. It excludes temporary files, previous archives and dependencies such as node_modules.
