# Places & Navigation for Nextcloud 2.0.0

[Česky](README_CZ.md) · [Installation](docs/en/INSTALLATION.md) · [Changes since 1.8.17](CHANGELOG.md#200-2026-12-26)

Save places and plan trips on a map in your own Nextcloud. See your favorite places alongside recorded rides, geotagged photos, public transport stops and regional boundaries.

![Places & Navigation map](https://raw.githubusercontent.com/hacesoft/Places-and-Navigation/main/screenshot/01.png)

## Getting started

1. In Nextcloud 35, install and enable [HC Shared App Core 0.31.7 or later](https://github.com/hacesoft/core) and then Places & Navigation. See the [installation guide](docs/en/INSTALLATION.md).
2. Search for a place or address. Save it to a list or open the route planner from the result. Route calculation uses your configured Mapy.com provider and its service limits. Follow the route with GPS in the open app or hand it off to external navigation.
3. In **Settings → Public transport**, choose a country and sources, enable the layer and save. **Transport data preparation** displays all enabled file-based sources. Boundary switches are also in the **Map layer** menu.

## Explore the map

- **Places and lists** for saving favorites and sharing with Nextcloud users and groups.
- **GPS tracks** with GPX, FIT and ZIP import, a private archive of originals, charts and ride comparison. Your account remembers which rides you show.
- **Geotagged photos and videos** from selected folders, with date filtering and a gallery of the visible map area.
- **Public transport** with stop markers, colored routes, GTFS, GeoJSON and optional Overpass coverage. Coverage, route shapes and freshness depend on the source.
- **Regional boundaries** for Czechia, Slovakia, Austria, Germany, the Netherlands, Greece, Croatia and Hungary.
- **Live location and private history** with separate sharing controls. On a phone, the side panel opens with a persistent tab and the compass can turn the map to match your direction of travel.

## Documentation

| Topic | Guide |
| --- | --- |
| Installation, updates and requirements | [Installation](docs/en/INSTALLATION.md) · [Core and updates](docs/en/CORE_AND_UPDATES.md) |
| Transit sources, import, boundaries and preparation | [Public transport](docs/en/TRANSIT.md) |
| Rides and media | [GPS tracks](docs/en/TRACKS.md) · [Photos and videos](docs/en/PHOTOS.md) |
| Account privacy | [Data and sharing](docs/en/DATA.md) · [Live location](docs/en/LIVE_LOCATION_DESIGN.md) · [Location history](docs/en/LOCATION_HISTORY.md) · [Family groups](docs/en/FAMILY_GROUPS.md) |
| Narrow screens and touch controls | [Mobile layout](docs/en/MOBILE_LAYOUT.md) |

## Build and licence

The source project includes prebuilt JavaScript and CSS. The development command `sh build-release.sh` checks translations and creates local archives. HaCeSOFT Publisher handles signing and publication.

The application uses the [AGPL-3.0-or-later licence](LICENSE). Map and transport data have their own sources and terms, described in the [transport documentation](docs/en/TRANSIT.md).
