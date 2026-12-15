# Photos and videos on the map

1. In Settings → Photos and videos open Select folders. Click a name to enter a folder, tick folders or use Add current folder. Selections remain visible on the left across directories. Search filters the current directory. Confirm Select folders, then Save.
2. An administrator starts indexing in the same section. PHP EXIF is required for the web and cron runtimes. Indexing starts disabled. The existing Nextcloud background scheduler handles the initial scan in batches.
3. Open Photos and videos in the sidebar. Choose All media, Date range or Selected ride. The type filter selects photos, videos or both. Open a timed ride for the last option. Only the time range is used. All subfolders in the chosen source are included.
4. Move the map to the capture location. The corner badge counts the loaded items in a group. Below zoom 12, click a group to zoom in one level on narrow maps or two at widths of 768 px or more. At zoom 12 and above, or for a single item, click to browse previews. Click the filename to open it in Nextcloud. Refresh the layer after a batch completes.
5. Opening Photos and videos for the first time activates All media. The right panel (below the map on narrow screens) lists loaded items in the visible area, newest first by local date. Pan or zoom to update the selection. Click a thumbnail to open the gallery. Close the panel to keep only map markers, then click the camera tab to reopen. Hidden also removes markers.

In Settings → Photos and videos, choose Restore last view or Start hidden. This preference applies to the account. The layer mode, media type, date range and gallery visibility are stored separately in each browser.

## Date range

From and To cover the earliest through latest dated media in the selected sources for the current media type, regardless of map bounds. Enable One day to browse using the first slider. Open Calendar for precise dates and times, inclusive of the last local minute. Editing a calendar field exits single-day mode.

Up to 96 map tiles are reused in memory (12 MiB maximum, one minute). The gallery loads previews near its visible area. The first page contains up to 100 records and later pages up to 250. Nextcloud generates the initial previews.

## Scope and privacy

Each account can select up to 32 readable folders, including descendants on the same storage. For nested mounts choose the mount directly instead of its parent. Non-admin accounts can add a batch once per hour. Administrators are exempt. Removing a folder and saving clears only its derived index. Unchanged sources and original files are preserved. Map requests recheck permissions and ETags. Sharing a ride does not grant media access.

## Reading progress

Upgrading from 1.8.3 keeps the previous source, index and scan cursor. Counters for an unfinished scan cover its remaining entries. Start indexing runs a short batch of up to 60 entries with a budget of roughly two seconds. Subsequent batches run through Nextcloud background jobs. Status refreshes every five seconds while the tab is visible. Closing it does not stop the job.

Checked includes all Nextcloud file cache entries in scope, including directories. The total is estimated at the beginning of a scan. GPS counts indexed points. Errors count exceptions while processing entries. Missing GPS does not count as an error. Queued changes count file events separately. The last scheduled batch excludes manual starts.

If processing stalls, check Nextcloud background jobs and the cron container. Check mount availability and permissions for unavailable folders. If a folder ID changed, remove the source, save and select it again.

## Formats and upgrades

The migration preserves existing 1.8.0 photo rows. An administrator should run Reindex once after upgrading from 1.8.0 to discover older media in previously scanned folders. A newly configured source is scanned automatically when indexing starts.

- Image GPS comes from EXIF/TIFF or plain XMP. JPEG, PNG, WebP, TIFF, AVIF and HEIC were tested on sample files. JPE, JFIF, APNG, HEIF, HIF, GIF, BMP, JXL and RAW (DNG, NEF, NRW, ARW, CR2, CR3, ORF, RW2, RAF, PEF, SRW) are scanned for the same standard tags. Proprietary blocks, compressed metadata and external XMP sidecars are not decoded.
- Static video locations were tested in MP4, MOV, 3GP, MKV and WebM. M4V, QT, 3G2, AVI, MPG, MPEG, MTS, M2TS, WMV, FLV and OGV are also checked for supported tags. The scanner handles decimal ISO 6709 (QuickTime and Matroska LOCATION), 3GPP loci and XMP. Camera telemetry is not converted into a track.
- Only files with readable coordinates appear on the map. The scanner examines up to 2 MiB at the beginning and, on seekable non-JPEG streams, up to 2 MiB at the end. Tags outside these blocks may be missed.
- Zoom in to split thumbnails by location. Items at identical coordinates stay together. The ▶ symbol indicates video. If a preview fails, click the fallback icon to open the gallery. The player requests the original through authenticated WebDAV on opening, without transcoding. Thumbnails depend on Nextcloud preview providers. Playback depends on browser codec and container support. Click the filename to open Files.

 The scanner skips @eaDir. Dates without an offset use the PHP timezone. Missing dates use timestamp zero and fall outside ordinary ride intervals. The map keeps up to 5,000 points. Complete results with a 25% margin on each side can be reused in memory for one minute when panning. Up to three complete views can serve narrower filters. Refreshing or hiding the layer clears them. When the buffer fills, loading may continue from the last ID for the visible area only. Zoom in or narrow the date range to see a smaller selection.

## Administration

- Pause keeps existing points visible. Stop hides them. Both suspend processing while file events continue to queue. Start resumes processing.
- Invalidate index clears derived data and queued events across accounts and stops the layer. Reindex clears the index and starts a fresh scan. History shows the last 20 administrator actions.
- Each job handles up to 80 events and 400 initial scan entries with an approximate eight second budget. Large archives require multiple cron cycles. Pending events exclude unscanned initial entries.
- Uploads through Nextcloud trigger events. For direct NAS writes, refresh the Nextcloud file cache first, then reindex. The same procedure covers moved subtrees or storage outages. Update the configured path after moving the source folder.

## API

Under `/apps/hc_navigation/api/photos/` use GET `status`, POST `configure` (folders[], legacy folder), GET `period` (kind), GET `points` (south, north, west, east, from, to, after, subfolder, kind, limit 1–250) and administrator POST `manage` (action = run, pause, off, clear, rebuild). The kind parameter accepts all, photo or video. Video points include the account-relative playback path. Times are UTC epoch seconds. The points response returns items and an optional next cursor for after. Use an authenticated session and request token.

GET folders (path) returns readable folder names in the current account. An empty path opens the Files root. GET and PUT /apps/hc_navigation/api/settings/order read and save the order array containing places, tracks, photos and people.
