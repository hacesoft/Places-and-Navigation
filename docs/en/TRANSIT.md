# Public transport

Open **Settings → Public transport**, choose a country or custom region, and enable its sources. Turn on **Show public transport on the map** and select **Save** or **Save transport settings**. The **⋯** menu also switches the overlay on and off. Zoom to neighbourhood level to show nearby routes and stops. A stop can open the walking planner.

- **OpenStreetMap** uses mapped stops and route geometries through the public Overpass service and a shared cache. Coverage depends on local mapping and the service can limit heavy use.
- **Additional data source** accepts GeoJSON or a GTFS Schedule ZIP. Supply a direct HTTPS download URL or an accessible file in Nextcloud Files such as `Transport/berlin.zip`. Enter the attribution displayed on the map. Presets include Prague PID, Brno IDS JMK, nationwide Czech stops, Bratislava, Vienna and Budapest. Stop and line coverage follows the data in the selected source.
- **DELFI** requires registration. Use **Registration and access** in the Germany tab, sign in and download GTFS. Select **Import GTFS ZIP or GeoJSON**, and save the transport settings.
- **Transport for London** links to its documentation and registration. Its OpenStreetMap layer can be enabled directly. TfL Unified API responses require conversion to GeoJSON or GTFS Schedule for use as an additional source.
- **Add region** opens a form with bounds prefilled from the current view in south, west, north, east order. Enter its name, notes, information links and data URL or file path.

Nextcloud stores the configuration in one per-account JSON record. The built-in catalogue lives in `appinfo/transit-regions.json`. Configure sources using the settings form. Nextcloud's credential manager stores API keys separately and supports **Authorization: Bearer** and **X-API-Key**. Keep keys out of URLs. Use direct HTTPS downloads without redirects for custom sources. The OASA presets support the official catalogue’s approved redirect. Preset public URLs remain available if the server globally permits local addresses for remote services. Use file import for custom URLs in that configuration.

The data limit is 8 MiB for GeoJSON and 64 MiB for a standard GTFS ZIP. The two nationwide Czech presets have a 128 MiB limit. Supported GeoJSON geometries are `Point`, `LineString` and `MultiLineString`. The app uses `name`, `ref` and `mode` properties. Modes are `bus`, `train`, `tram`, `subway`, `trolleybus`, `light_rail` and `ferry`. GTFS without `shapes.txt` displays stops. Follow the provider link for journey times and live departures.

**Export transport JSON** and **Load transport JSON** transfer all regions in one file. Import loads a draft that is applied when saved. API keys are excluded.

Imported files are saved in your Nextcloud Files under `Places and Navigation transit`. The active region configuration changes when you save it. Ostrava has links to ODIS and DPO network maps, and the nationwide Czech tabs link to the original CIS JŘ data and converted bus and rail GTFS archives. PDF, JDF and NeTEx need conversion before import.

Hover or tap on a line to show available route labels, including overlapping services. Stop names appear at closer zoom levels. For GTFS without shape geometry, the app can list the advertised lines at the stop.

The preparation overview or first map view with an enabled feed schedules GTFS or GeoJSON indexing through Nextcloud cron. This includes presets, custom HTTPS URLs with or without a key, and files in Nextcloud. Once ready, map views read locally prepared tiles. Remote files are checked every six hours, conditionally when the provider supplies an ETag or Last-Modified header. The last valid tiles remain visible during outages. An imported file is indexed again when its revision or regional bounds change. OpenStreetMap through Overpass has its own area cache.

Click a route to pin its label, including when the pointer leaves the map. Close it with **×**, **Esc** or a click on an empty part of the map. Available GTFS data remains visible during an OpenStreetMap outage. **Retry** refreshes only the failed source. After Overpass returns an overload response, the app pauses requests for one minute and uses a previously cached view if available.

Routes use the provider color when defined and a stable fallback color otherwise. Geometrically identical segments are drawn side by side. Route lines require source geometry for the service.

## International sources and boundaries

**Transport data preparation** displays all enabled file-based sources for the account regardless of the viewport. The Nextcloud scheduler prepares each source. Once the prepared generation is published, the map switches to it automatically. Percentages describe the phase with a known amount of work.

Overpass is optional. It contributes OpenStreetMap stops, stations, platforms and route geometry within the viewport. A successful response is reused for 12 hours. If a refresh fails, the same saved response can be used for up to seven days while it is still in cache. File-based sources use a separate local index.

Zagreb, Croatian rail, Athens and Budapest have public GTFS presets. Pulapromet and Jadrolinija require provider access; users can import the downloaded ZIP. Sources without route geometry display stops. The published Athens schedules may have expired. The Dutch OpenOV tab links to the catalogue because the nationwide archive currently exceeds the app’s download limit.

The geometry in `src/appinfo/regional-boundaries/` is for map boundaries. Czech geometry is from ČÚZK/RÚIAN (CC BY 4.0). Slovakia, Austria, Germany, European Netherlands, Greece and Croatia use Natural Earth v5.1.2 public-domain data. Hungary uses geoBoundaries (CC0) for counties and Natural Earth for Budapest. The Greek layer includes the 13 regions and Mount Athos. Each file records source and licence.
