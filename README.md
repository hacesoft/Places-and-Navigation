# Places and Navigation 1.8.17 for Nextcloud

![Application screenshot](https://raw.githubusercontent.com/hacesoft/Places-and-Navigation/main/screenshot/01.png)

## 1.8.17 (2026-12-17)

- Follow route is available for planned routes and recorded rides. It displays remaining distance, a direction arrow, off-route status and arrival. GPS processing runs locally while the app is open.

## 1.8.16 (2026-12-17)

- Tap the calculated route or Start navigation to choose Mapy.com or Google Maps. The link carries the start, destination, travel mode and waypoints.

## 1.8.15 (2026-12-17)

- Calculate route in app shows the result on the Navigation map. External maps have their own expandable section. The planner distinguishes missing configuration, unavailable routing and request limits.

## 1.8.14 (2026-12-16)

- Plan route now previews a Mapy.com route with distance, estimated duration and up to 15 waypoints. The preview uses Core 0.31.7 and consumes credits under the Mapy.com plan.

The route preview uses the official [Mapy.com logo](https://api.mapy.com/img/api/logo.svg).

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

## Changes in 1.7.6

- Sharing state belongs to the account. Each browser explicitly authorizes itself in Settings → My devices; up to 16 sources, with revocation. Login alone does not grant GPS access.
- My location uses the most accurate fresh shared account sample; a fresh fallback is used if the phone disconnects. Approximate locations up to 10 km accuracy may be displayed with uncertainty; only samples within 100 m accuracy enter private history.
- Closing one page detaches its source; disabling sharing ends the account session. Without new samples, the session expires after 90 seconds. No automatic restart after expiry, background tracking, or tracking with the phone locked.
- With history recording enabled, the server records the single selected source, retaining existing retention and rate limits. Independent private recording stays separate; multi-device mode grants no new ACLs. The migration adds a nullable devices_json column.

## Changes in 1.7.5

- Fix invitation migration: invite_token is nullable, preserving existing memberships and allowing Nextcloud to retry the rejected migration.

## Changes in 1.7.4

- New group invitations use native Nextcloud notifications with Accept and Decline actions. The owner receives the response. New invitations do not expire; older pending invitations can be explicitly resent. Membership alone grants no GPS access.
- An additive migration introduces a per-invitation identifier to prevent replay against a replacement invitation.

## Changes in 1.7.3

- Recording interruptions are respected by map lines, hit testing and both charts. Disabling the preference joins the displayed line only; original samples and statistics remain unchanged.
- Group administration and recipient configuration are available in Settings → Groups only; sidebar tools retain history and voluntary sharing.
- Saving settings keeps the dialog open; child dialogs return to the original form.

## Changes in 1.7.2

- Long ride names wrap to two lines with ellipsis if needed and retain the full name in a tooltip. A prominent horizontal slider follows the table scroll; chart axis labels stay horizontal even in narrow cards.

## Changes in 1.7.1

- Generic groups (including friends) have a compact list and contextual tools: details, owner-only rename, deletion and selection of already authorized member histories. Adding group members in settings selects individual recipients, not automatic group permissions.
- One main location sharing switch with recipient summary; optional private recording while sharing, explicit consent and linked-session stop. Incoming marker visibility is a global preference.
- Retain newly recorded points for 1, 7, 30, 90, 180 or 365 days, or without automatic deletion. Filter the history by period and upper date. Existing point expiry is unchanged.
- Time gaps and FIT pauses split map paths and hit testing; originals and statistics remain intact. Chart section selection and map fitting use recorded points.
- Compare two to 24 selected loaded rides from a ride's contextual menu; scrollable table and shared distance axis.


Select at least two GPS tracks and choose **Compare rides** in a selected ride’s contextual menu. The ride card shows their summaries and a shared distance chart for elevation, speed or heart rate when available.

1.6.0: Three primary sections (Places, GPS tracks, People and location). Sharing overview supports explicit editing of ordinary location recipients and independent history snapshot grants, distinguishing configured recipients from active sessions and expiring history. Existing consent dialogs remain authoritative.

1.5.6: Compact status indicators, aligned sidebar section icons and automatic read retry delays of 30/60/120/300 seconds after errors. Installer checks SHA256 of all source runtime files.

Fix 1.5.5: account deletion removes the account’s live session and related live grants. Recreating the account must not restore previous sharing. [Local audit results](docs/en/TESTS_1.5.5.md).

The family access overview and private adulthood notices are available under Settings → Family groups.

Family-only live sharing is explicitly started by the location owner and automatically ends for recipients on relationship termination or adulthood. Family and ordinary live sessions are mutually exclusive.

Family groups: membership, confirmed parent-child relationships and an age-18 cutoff. Relationships alone grant no location/history access. Explicit read-only family history snapshots expire no later than adulthood; legal guardianship is not verified. [Family group documentation](docs/en/FAMILY_GROUPS.md).


[Česky](README_CZ.md) · [Installation](docs/en/INSTALLATION.md) · [Core and updates](docs/en/CORE_AND_UPDATES.md)

Store and share favorite places, organize nested place lists, browse maps and hand routes off to Mapy.com, Google Maps or a custom navigation application in **Nextcloud 35**.

Import GPX, FIT and ZIP activities into a private, persistent archive. Share with Nextcloud users/groups, inspect charts and export selected originals.

The chart cursor shows the corresponding recorded GPS point on the map. Missing positions are not estimated.

On touch devices and narrow workspaces, the sidebar opens over the map using the fixed left-edge tab. Closing it restores the unobstructed map; desktop sidebar resizing remains available.

Places, GPS tracks and People and location are the three primary sections. Opening one collapses the others without changing map layers. Live locations, history and family management are grouped under People and location. Live sharing and private recording require separate explicit consent. See [private history](docs/en/LOCATION_HISTORY.md). Existing history can be shared read-only for 24 hours with selected individuals; no future points are included.

## Requirements

- Nextcloud 35 and PHP 8.3 or newer
- [Shared App Core](https://github.com/hacesoft/core) (`hc_shared_app_core`) **0.31.7 or newer**, installed and enabled first

## Installation

The ready-to-use Nextcloud application is in `src/`, not at the repository root. For a Synology NAS / Docker installation, clone the project **outside** `custom_apps` and run:

```sh
git clone https://github.com/hacesoft/Places-and-Navigation.git
cd Places-and-Navigation
sudo sh install.sh
```

The installer validates requirements, stages the new code and backs up existing code before deploying. On other environments, deploy **only the contents of `src/`** into `custom_apps/hc_navigation/`, set appropriate file permissions, and enable it with `occ app:enable hc_navigation` as the web-server user. It does not delete saved places or lists. Back up Nextcloud before updating.

## Features

- Nested lists, favorites, search and sharing with users or groups
- Device location, map gestures and geocoding
- Navigation handoff to Mapy.com, Google Maps or a configured URL
- Czech, English, German, Spanish, French, Italian, Dutch, Polish, Portuguese, Slovak and Ukrainian translations

## Building

Runtime JS and CSS are included, with no npm/Composer build needed on the server. `sh build-release.sh` verifies language catalogs and creates runtime and source archives. Generated `release/` files are not part of the Git repository.

## License

AGPL-3.0-or-later. See [LICENSE](LICENSE) and the [full license](https://www.gnu.org/licenses/agpl-3.0.txt).

Release history: [CHANGELOG.md](CHANGELOG.md). Czech: [CHANGELOG.cs.md](CHANGELOG.cs.md).

### Application settings

Preferences are arranged in related groups and retain their existing saved values. A Nextcloud administrator can restrict the full About card for this application alone; the default is available to everyone. This setting requires HC Shared App Core 0.31.7 or newer.

[GPX/FIT tracks](docs/en/TRACKS.md) — persistent track archive, sharing and original ZIP export.

GPS track import supports GPX, FIT and ZIP with subfolders. Recovered incomplete FIT files are labelled invalid; see [GPS tracks](docs/en/TRACKS.md) for limits. Open the application menu (⋯) or Settings → GPS tracks to import. Original files are stored in the private archive.

### Sidebar controls (1.1.4)
Drag the desktop separator or use arrow keys; width is stored locally per user. Settings are in the title menu. Places and lists can be moved; lists can be archived rather than permanently deleted. Temporary GPS tracks can be renamed, reordered and removed without changing originals.


Optional Mapy.com terrain elevation correction is described in the [track documentation](docs/en/TRACKS.md).

## Live location (1.2.1)
Choose individual recipients and interval under Settings → Location sharing settings. Start or stop in the application menu. Explicit consent and visible page are required. Only the latest sample is retained; no history. A lease expires at most 90 seconds after the last accepted sample. Saving settings stops the session. Expired samples are cleared by Nextcloud background jobs. Family relationships grant no live location access or control over another account’s recording.
