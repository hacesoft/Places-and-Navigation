# Changelog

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
