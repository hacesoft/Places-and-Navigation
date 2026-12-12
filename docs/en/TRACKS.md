# GPS tracks – 1.1.7

GPX, FIT and ZIP imports store exact original bytes in private Nextcloud AppData (`appdata_<instanceid>/hc_navigation/tracks/`, opaque ID filenames). Native migrations create `hc_nav_tracks` and `hc_nav_track_acl`. Back up database and data together. Reimport temporary tracks from earlier releases. Identical bytes and track index for the same owner are deduplicated.

Owners manage sharing with user/group IDs. Read access includes viewing and original download; edit adds rename and logical removal for everyone. Only owners manage ACLs. Removal retains the original for administrator recovery; no trash UI yet. Sharing is internal to Navigation, not native Files links. Export selected tracks under the application menu returns a ZIP after server authorization of each original.

Card dimensions and opacity are in application Settings, saved to user configuration; position remains browser-local. Vertical contextual menus replace the grid. Colors/order are temporary. Selection and totals apply to the current page. Archive quota: 256 records and 256 MiB per owner including logically deleted records. Pages: 24 tracks, 200,000 points and 24 MiB originals; selected export: 24 tracks and 24 MiB. ZIP import: 32 MiB archive, 512 entries, 64 GPX/FIT files and 24 MiB expanded; 8 MiB and 100,000 points per file. Encrypted and ZIP64 archives are unsupported.

Recoverable incomplete FIT files retain their invalid warning; FIT CRC and recovery behavior are unchanged. FIT device summaries are preferred when available. Charts show available values and partial totals are marked.

## Map and list focus (1.1.8)
Click a track name to make it visible and highlight it. The map fits the track only when it does not fit the current viewport. Clicking a visible line highlights and scrolls to the corresponding list entry. If lines overlap, the nearest line wins, with the topmost drawn track used for ties; choose another track in the list. The brief highlight pulse respects reduced-motion preferences. Clicking the map does not change the checked tracks or their totals. Open the independent ride detail using the item's **Ride detail** menu. Card dimensions and opacity are in the collapsible settings category.

## Rename and actions (1.1.9)

Double-click the name or choose Rename to edit inline. Enter or blur saves; Escape cancels. Owners and editors may rename stored tracks, without changing the original file. The action menu opens below or above the row depending on available space and scrolls internally when necessary.


### Recording interruptions (Core 0.31.5 / Navigation 1.1.10)
FIT samples may carry `timerBreakBefore` at a recorded timer-pause boundary. The default FIT chart connects adjacent recorded samples; missing measurements remain gaps. Show recording interruptions highlights timer boundaries, GPS availability transitions, segment boundaries and estimated time gaps (greater than 15 s and five times the median positive sample interval). These do not prove a physical stop or signal loss. The original, map geometry and device summary remain unchanged.


### Elevation correction
Disabled by default. Explicitly enable the Mapy.com terrain model in ride detail (GPS coordinates are sent to the provider and API credits are consumed). Core uses its server-side key, authenticated POST `/api/v1/maps/elevation`, batches up to 128 points, 8192 distinct coordinates per track and shared Redis rate limits. Results remain in page memory only, without persistent caching, changes to original data or other metrics. GPS-less samples have no terrain elevation. Incomplete model results reject the correction. Ascent/descent sum consecutive differences within GPS segments, without extra smoothing. Ground elevation may differ at bridges and tunnels. Source: https://developer.mapy.com/rest-api-mapy-cz/function/elevation-api/ .

### Chart cursor on the map (1.1.12)
Hover, click or use the slider to select the nearest recorded sample on the time or distance axis. A high-contrast marker uses the track color. During interaction the map pans without changing zoom if the point is off-screen or covered by the detail card and there is sufficient free space. On very small screens, move or resize the card if needed. Missing GPS positions are labeled and the marker is hidden, never estimated. Closing the detail removes the marker. Track selection, totals, originals and elevation correction remain unchanged.

### Responsive card size (1.1.13)
Width 25–100% and height 20–100% refer to the current map workspace minus 8 px margins. The card and charts adapt to window/sidebar resizing. Minimum readable size 200 × 180 px applies only when space permits. Legacy pixel settings convert relative to the old maxima of 1100 × 900 px; both former maxima become 100%. Save settings to store the new percentage preferences in separate user keys.


Charts are redrawn at their actual size and display pixel density. The cursor does not redraw the curves. A pixel budget limits memory on exceptionally large surfaces. Recorded samples are unchanged.

Chart axis, layout, interruptions and default histogram metric are in Settings → Card settings and saved per user. Missing data uses an available fallback without changing the saved preference. Terrain correction remains manual per ride.

Open import from the main menu (⋯) or Settings → GPS tracks. Current-page selection uses all, none and one-shot invert checkboxes (invert resets after execution).

## Ride comparison and section zoom (1.7.1)

Select at least two tracks on the current page (up to 24 loaded rides) and choose **Compare rides** in a selected ride's ⋯ menu. The shared horizontal axis uses GPS distance from the start, which can correspond to different places on different rides. The cursor uses actual nearest samples and disappears past a shorter ride's end. In the detail or comparison, choose section start/end and **Zoom selected section**; the chart shows the selected range and the map fits available GPS points. **Reset section zoom** restores the full range. The section view does not change originals or totals.

Map rendering and hit testing always split original GPS segments, FIT pause boundaries and estimated long time gaps, using the same gap threshold as the chart. These boundaries do not prove a stop. The optional chart interruption setting is retained. Summary distances can use device totals, while comparison uses GPS distances.

### 1.7.2

Long ride names wrap to two lines with ellipsis if needed and retain the full name in a tooltip. A prominent horizontal slider follows the table scroll; chart axis labels stay horizontal even in narrow cards.
