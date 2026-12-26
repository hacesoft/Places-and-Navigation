# Changelog

## 2.0.0 (2026-12-26)

Changes for users upgrading from 1.8.17.

- **Navigate to any address.** Open the route planner with a destination from search or enter the address directly. Follow a calculated route with GPS in the open app or hand it off to external navigation.
- **Public transport on the map.** Enable stops and routes by country and source. The catalogue includes Czech, Slovak, Austrian, Greek, Croatian and Hungarian presets, links for other countries, nationwide Czech stops and ferry support where data is available.
- **Use your own transit data.** Import a GTFS ZIP or GeoJSON, use a Nextcloud file or configure a remote URL. Move custom regions and settings as JSON. API keys are stored separately and excluded from exports.
- **Track data preparation.** Nextcloud background jobs prepare local map tiles and check remote feeds. View the stage and measured percentages for all enabled file-based sources, including those outside the map area. The last available data can be used during outages. Overpass has a separate cache and status.
- **Read stops and routes more easily.** Hover or tap to see route labels and pin them when needed. Use individual line colors, one common color or a stops-only view. Unavailable sources show the cause and a retry option.
- **Regional boundaries in eight countries.** Toggle Czechia, Slovakia, Austria, Germany, the Netherlands, Greece, Croatia and Hungary separately. Boundary files are bundled per country. The Czech coordinates are formatted as readable multiline JSON.
- **Show the GPS tracks you choose.** Tracks start hidden on a fresh setup, and selected tracks are remembered per account. The main Save button also commits transit choices.

Requires Nextcloud 35, PHP 8.3+ and active HC Shared App Core 0.31.7+. The transport layer provides map data. Check timetables and live departures with the provider.

## 1.9.14 (2026-12-26)

- Add regional boundaries for eight countries and extend the Athens, Croatian and Budapest source catalogue. Show background preparation for enabled sources regardless of the viewed map area.

## 1.9.13 (2026-12-26)

- Show transport preparation stages and measured percentages. Explain Overpass outages separately and group Czech sources and the boundary switch in one tab.

## 1.9.12 (2026-12-25)

- The main Save button also saves public transport source changes. Load Czech region boundaries through the Nextcloud app route and save their visibility separately.

## 1.9.11 (2026-12-25)

- Prepare local tiles on first use for public, authenticated and imported GTFS and GeoJSON sources. Refresh remote data conditionally in the background and keep the last valid tiles during outages.

## 1.9.10 (2026-12-25)

- Add an optional overlay for all 14 Czech regional boundaries, using bundled ČÚZK data and an account preference.

## 1.9.9 (2026-12-25)

- Scope Overpass timeouts to the requested area. Distinguish skipped queries, previous failures and saved data displayed after a failed refresh.

## 1.9.8 (2026-12-25)

- GPS tracks are hidden by default and the selection is saved per account. Transit notices work with mouse clicks and show causes separately from attribution. Add indexed nationwide Czech bus, urban and rail stops.

## 1.9.7 (2026-12-24)

- Choose per-route colors, a single color or hidden lines in public transport settings. Spread stops across dense map views and name unavailable data sources in the status panel.

## 1.9.6 (2026-12-24)

- Lay out stop markers and names without overlap and position transit status above the map scale. Distinguish routes sharing a provider color and preserve all routes assigned to the same GTFS shape.

## 1.9.5 (2026-12-24)

- Prepare local map tiles from public and imported GTFS. The scheduler checks public archives conditionally. Draw route-specific colors and parallel lines on shared segments.

## 1.9.4 (2026-12-24)

- Click to pin a transit-route label for screenshots. Overpass failures are shown in expandable details when transit data is available, and retry targets the failed source.

## 1.9.3 (2026-12-23)

- Fix IDS JMK downloads, persist public GTFS archives and load OpenStreetMap separately. Transit stops have consistent markers and names, and routes show labels on hover or tap.

## 1.9.2 (2026-12-23)

- Prefill verified GTFS URLs, show download and registration links, import GTFS/GeoJSON directly and display actionable transport source errors.

## 1.9.1 (2026-12-23)

- Add an optional public transport overlay with regional sources, stops and routes. Account settings support custom regions, OpenStreetMap, GeoJSON and GTFS.

## 1.9.0 (2026-12-23)

- This release is based on 1.8.18 and includes route planning to an address and GPS route following within the app.

## 1.8.18 (2026-12-22)

- Plan a route to an address even when there are no saved places. Address search results can open the planner with the destination prefilled.

## 1.8.17 (2026-12-17)

- Follow route is available for planned routes and recorded rides. It displays remaining distance, a direction arrow, off-route status and arrival. GPS processing runs locally while the app is open.

## 1.8.16 (2026-12-17)

- Tap the calculated route or Start navigation to choose Mapy.com or Google Maps. The link carries the start, destination, travel mode and waypoints.

## 1.8.15 (2026-12-17)

- Calculate route in app shows the result on the Navigation map. External maps have their own expandable section. The planner distinguishes missing configuration, unavailable routing and request limits.

## 1.8.14 (2026-12-16)

- Plan route now previews a Mapy.com route with distance, estimated duration and up to 15 waypoints. The preview uses Core 0.31.7 and consumes credits under the Mapy.com plan.

## 1.8.13 (2026-12-16)

- On mobile, the compass button toggles north-up and heading-up. Panning pauses tracking and the location button resumes it. Set compass opacity in Map appearance.

## 1.8.12 (2026-12-15)

- The native photo migration declares table names explicitly so Publisher can reconcile them with the database in CP21. Table, column and index definitions remain unchanged.

## 1.8.11 (2026-12-15)

- Indexing progress shows total supported photos, photos with indexed GPS coordinates and their percentage. Videos are excluded.

## 1.8.10 (2026-12-15)

- Photos and videos restore the last view in the current browser. The photo settings also offer a hidden startup mode.

## 1.8.9 (2026-12-15)

- Settings → Map appearance now lets you disable digital zoom (on by default), limiting zoom to 19. Date range adds sliders, single-day browsing and a calendar with time input. Map tiles and complete views are reused temporarily. Gallery previews load on demand and subsequent requests fetch larger pages.

## 1.8.8 (2026-12-15)

- All layers now support zoom 22 with a scale bar at bottom right. Levels 20–22 magnify level 19 tiles by 2×, 4× and 8× without adding imagery detail. Tracks, places and photos follow the display zoom. Default zoom can be saved from 2 to 22.

## 1.8.7 (2026-12-15)

- Browse photos and videos from the visible map by date in a right-hand panel. It moves below the map when the available workspace is 720 px wide or less.

## 1.8.6 (2026-12-15)

- Click grouped thumbnails to zoom in at overview scales. Small pans reuse verified points from the surrounding area.

## 1.8.5 (2026-12-15)

- Map thumbnails show group counts. Zoom in to separate nearby locations or click to open the gallery at the pictured item. Each view loads progressively up to 5,000 records.

## 1.8.4 (2026-12-14)

- Compact settings tabs, multiple Nextcloud folders and individual indexing progress. Starting the index runs a short first batch and the scheduler continues. [Guide and status indicators](docs/en/PHOTOS.md)

## 1.8.3 (2026-12-14)

- Settings now use cards. In Photos and videos click the folder field, select a directory and save. Subfolders are included. Drag the ⠿ handle or click it to reveal arrows. The account stores the sidebar order. The Nextcloud menu uses a color icon. Add the Places & Navigation widget via Customize on the Dashboard to open any of the four sections directly.

## 1.8.2 (2026-12-14)

- The installer checks photos.js in the source, staging directory and both web and cron containers. It also verifies the media index tables.

## 1.8.1 (2026-12-14)

- The Photos and videos layer adds support for more image formats and geotagged videos, a media type filter and a video player. [Supported formats and upgrade guide](docs/en/PHOTOS.md)

## 1.8.0 (2026-12-14)

- Independent GPS photo layer for JPEG files with clustered previews and filters for subfolders, dates and ride times. Administrators control batch indexing in Settings. [Guide and API](docs/en/PHOTOS.md)

## 1.7.6 (2026-12-11)

- Sharing state belongs to the account. Each browser explicitly authorizes itself in Settings → My devices; up to 16 sources, with revocation. Login alone does not grant GPS access.
- My location uses the most accurate fresh shared account sample; a fresh fallback is used if the phone disconnects. Approximate locations up to 10 km accuracy may be displayed with uncertainty; only samples within 100 m accuracy enter private history.
- Closing one page detaches its source; disabling sharing ends the account session. Without new samples, the session expires after 90 seconds. No automatic restart after expiry, background tracking, or tracking with the phone locked.
- With history recording enabled, the server records the single selected source, retaining existing retention and rate limits. Independent private recording stays separate; multi-device mode grants no new ACLs. The migration adds a nullable devices_json column.

## 1.7.5 (2026-12-11)

- Fix invitation migration: invite_token is nullable, preserving existing memberships and allowing Nextcloud to retry the rejected migration.

## 1.7.4 (2026-12-11)

- New group invitations use native Nextcloud notifications with Accept and Decline actions. The owner receives the response. New invitations do not expire; older pending invitations can be explicitly resent. Membership alone grants no GPS access.
- An additive migration introduces a per-invitation identifier to prevent replay against a replacement invitation.

## 1.7.3 (2026-12-10)

- Recording interruptions are respected by map lines, hit testing and both charts. Disabling the preference joins the displayed line only; original samples and statistics remain unchanged.
- Group administration and recipient configuration are available in Settings → Groups only; sidebar tools retain history and voluntary sharing.
- Saving settings keeps the dialog open; child dialogs return to the original form.

## 1.7.2 (2026-12-10)

- Long ride names wrap to two lines with ellipsis if needed and retain the full name in a tooltip. A prominent horizontal slider follows the table scroll; chart axis labels stay horizontal even in narrow cards.

## 1.7.1 (2026-12-10)

- Generic groups (including friends) have a compact list and contextual tools: details, owner-only rename, deletion and selection of already authorized member histories. Adding group members in settings selects individual recipients, not automatic group permissions.
- One main location sharing switch with recipient summary; optional private recording while sharing, explicit consent and linked-session stop. Incoming marker visibility is a global preference.
- Retain newly recorded points for 1, 7, 30, 90, 180 or 365 days, or without automatic deletion. Filter the history by period and upper date. Existing point expiry is unchanged.
- Time gaps and FIT pauses split map paths and hit testing; originals and statistics remain intact. Chart section selection and map fitting use recorded points.
- Compare two to 24 selected loaded rides from a ride's contextual menu; scrollable table and shared distance axis.

## 1.7.0 (2026-12-10)

- Compare two selected rides with side-by-side totals, a shared distance chart and two map cursors. Available chart metrics include elevation, speed and heart rate.

## 1.6.1 (2026-12-09)

- Restore the last expanded or collapsed sidebar sections, subsections and place-list tree per account in the browser.

## 1.6.0 (2026-12-08)

- Three primary sections, quick controls for own location and recording, unified recipient overview with explicit live recipient changes and history snapshot actions, and consolidated settings categories. Existing server APIs and consent flows unchanged.

## 1.5.6 (2026-12-08)

- Compact header, aligned section icons and independent backoff for automatic reads after errors. Installer checks SHA256 of all source runtime files.

## 1.5.5 (2026-12-08)

- Live sharing cleanup on account deletion; exact UID validation and installer-test version synchronization.

## 1.5.4 (2026-12-08)

- Read-only family access overview, private adulthood reminders and a unified privacy settings category.

## 1.5.3 (2026-12-08)

- Explicit family-only live session with selected confirmed recipients, revocation, age cutoff and independent ordinary ACL.

## 1.5.2 (2026-12-08)

- Voluntary relationship-scoped read-only history snapshots; access expires on relationship termination or adulthood.

## 1.5.1 (2026-12-08)

- Consent-based parent-child relationships, multiple adults, age-18 cutoff and revocation. Relationships grant no GPS access.

## 1.5.0 (2026-12-08)

- Separate family groups, consent-based invitations and isolated membership. No inherited GPS permissions.
- Native migration and account deletion cleanup. Guardian roles and the transition at age 18 are not enabled yet.

## 1.4.0 (2026-12-08)

- Opt-in read-only sharing of an existing history window for 24 hours; revocation, independent ACL, and map overlay alongside GPS tracks. No automatic sharing of future points or family roles.

## 1.3.0 (2026-12-08)

- Opt-in private location history: independent session/settings, retention, paginated map layer, explicit deletion, native migration and expiry cleanup. No history sharing or family roles.

## 1.2.2 (2026-12-08)

- Fix live-location database parameter return type to public OCP IParameter; regression test using object parameters. No database schema changes.

## 1.2.1 (2026-12-07)

- Opt-in live location sharing: explicit recipients, expiring session, fixed/dynamic sampling, map layer, server-side ACL and native migration. No history or family monitoring.

## 1.2.0 (2026-12-07)

- Modular collapsible places and GPS tracks sections. Live-location consent prototype is development-only; no location collection or API is enabled.

## 1.1.20 (2026-12-06)

- Overlay sidebar on touch devices including wide tablets; fixed edge tab, full-width map and accessible closed state.

## 1.1.19 (2026-12-06)

- Pass fresh GPS origin to Mapy.com and Google Maps; explicit manual-start fallback, responsive navigation dialog and cycling coverage note.

## 1.1.18 (2026-12-06)

- Refresh target list permissions before adding or moving a place; require explicit owner/edit. Hide unknown permissions from writable destinations.

## 1.1.17 (2026-12-06)

- Responsive place/list sharing dialog, visual viewport bounds including keyboard, scrollable contextual menus.

## 1.1.16 (2026-12-06)

- Move track import to the application menu and GPS track settings; compact synchronized bulk selection checkboxes.

## 1.1.15 (2026-12-06)

- Shared per-user chart axis, layout, interruption display and histogram preferences; no automatic external elevation requests.
- Sharp charts rendered at actual size and display pixel density; independent cursor and compact selection totals.

## 1.1.14 (2026-12-06)

- Responsive ride summary tiles.

## 1.1.13 (2026-12-06)

- Responsive percentage-based ride detail size up to 100% of the available map area; safe conversion of legacy pixel preferences.

## 1.1.12 (2026-12-06)

- Chart cursor in an independent high-contrast map overlay; reveal off-screen or covered GPS positions without changing zoom, no invented positions for missing GPS. Ordinary hover does not redraw map tiles.

## 1.1.11 (2026-12-06)

- Optional Mapy.com terrain elevation correction; explicit opt-in, unchanged original data, bounded batches and safe fallback on failure.

## 1.1.10 (2026-12-06)

- Independent FIT telemetry, native statistics, combined or separate charts; optional recording interruption display.

## 1.1.9 (2026-12-06)

- Plain About tab label; double-click track names for inline rename (Enter or blur saves, Escape cancels); floating track actions choose above/below based on available space. Permissions and originals unchanged.

## 1.1.8 (2026-12-06)

- Read the deployed manifest version; compact collapsible settings categories.
- Bidirectional GPS focus, scroll to the list entry, brief route highlight and fit only when needed.
- Storage, permissions, migrations and Core API unchanged.

## 1.1.7 (2026-12-06)

- Persistent GPX/FIT originals in AppData; native track/ACL migrations, user/group sharing, server-side selected ZIP export. Card preferences in application settings and vertical contextual menus.

## 1.1.6 (2026-12-06)

- Desktop search integrated into the application header; route planning and map layers moved to the application menu. Mobile search overlay retained.

## 1.1.5 (2026-12-06)

- Ride date, select/deselect/invert, selected totals, native FIT statistics, movable detail card with adjustable size and opacity, progress graphs and sample histogram.

## 1.1.4 (2026-12-06)

- Resizable sidebar, installed version below title, settings in application menu, move actions and temporary track menus; list archival retained.

## 1.1.3 (2026-12-06)

- ZIP import with subfolders, import summary and explicit invalid label for recovered FIT tracks.

## 1.1.2 (2026-12-06)

- Bounded recovery of unfinished FIT files with valid header CRC; payload integrity unverified; original preserved.


## 1.1.1 (2026-12-06)

- Live 19-step Docker installer with failure diagnostics, preflight and final checks; existing automatic GPX/FIT import, original file export and available sensor data. Requires Core 0.31.1.

## 1.1.0 (2026-12-06)

- Add a temporary GPX workspace: local import, multiple tracks, colors, statistics, interactive elevation profile and original-file export. Persistent list integration is not implemented. Requires Core 0.31.0.


## 1.0.1 (2026-12-03)

- Grouped settings into responsive, clearly aligned sections; existing preference keys and saved values are unchanged.
- Added application-specific administrator control of About using HC Shared App Core 0.20.9 or newer. The default is full About.
- Runtime CSS and JavaScript use stable file names and Nextcloud cache invalidation. No application database schema change.


## 1.0.0 — 2026-10-20

First public source release for Nextcloud 35.

### Features
- Nested map lists, favorites and place search
- Location, geocoding and user/group sharing
- Navigation handoff to external providers

### Compatibility
- Nextcloud 35.
- Requires Hacesoft Shared App Core 0.18.8 or newer.
