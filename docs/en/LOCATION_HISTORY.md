> Since 1.7.6: optional linked recording uses only the winning account source, with frequency limited by live samples. Independent private recording below is unchanged; stopping sharing ends the linked session, not stored points.

# Private location history (1.4.0)

- Settings → Private history settings: fixed intervals of 10/15/30/60 seconds or dynamic sampling; retention of new points for 1/7/30 days (default 7). Saving stops recording. Existing points keep their original expiry.
- Start private recording in the app menu or history section and explicitly confirm. Live sharing is not required. Recording status is visible in the header. Recording stops when the page is hidden and does not restart automatically. The server lease expires within 90 seconds of the last accepted sample if connectivity fails.
- Choose 1/7/30 days and Show my history. The map shows up to 1000 points per page; older/latest controls page through results. Separate sessions and gaps over 120 seconds are not joined. Hide without deletion, or explicitly delete all your points and stop the recording. Live sharing is unaffected.
- Native migration adds `hc_nav_hist_cfg` and `hc_nav_hist_point`. All writes are scoped to the authenticated user. Reading another owner requires an explicit history grant; no admin exception. Tokens are hashed; sample and session update are atomic. Expired points are excluded from reads and a background job removes up to 1000 expired points every 5 minutes. The account deletion event removes its history. Database backups may retain older copies.
- No family roles or background tracking in this stage. Real migration, background jobs, account deletion and concurrent requests require Nextcloud integration tests before publication. RAW-SOURCE development package, not a signed release.

## History sharing (1.4.0)

- Settings → Private history settings → History sharing settings. Choose a specific user and a 1/7/30-day window, then explicitly confirm read-only access to existing points for 24 hours. Future points are excluded.
- In the history panel, refresh History shared with me and select an owner. Shared history appears as an orange dashed overlay on the same map as GPS tracks. No copy or archive import.
- Revocation takes effect immediately on the server. The visible client checks every 10 seconds and drops points after failure or 12 seconds without confirmation. Previously viewed data cannot be retrieved from the recipient. Clearing own history revokes all its grants.
- Native migration adds `hc_nav_hist_acl` without modifying prior tables. Recipient, account status and Nextcloud sharing policy are checked on each read. Family roles, continuous sharing of future points and history charts are not included.


## Changes in 1.7.1

- Generic groups (including friends) have a compact list and contextual tools: details, owner-only rename, deletion and selection of already authorized member histories. Adding group members in settings selects individual recipients, not automatic group permissions.
- One main location sharing switch with recipient summary; optional private recording while sharing, explicit consent and linked-session stop. Incoming marker visibility is a global preference.
- Retain newly recorded points for 1, 7, 30, 90, 180 or 365 days, or without automatic deletion. Filter the history by period and upper date. Existing point expiry is unchanged.
