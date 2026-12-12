# Family groups (1.5.4)

Membership administration is under Settings → Groups. A group owner creates a group and invites individual accounts through the Core picker. New invitations since 1.7.4 have no expiry. The invitee sees the name and owner, and the accepted roster after accepting. Membership is voluntary. A member can leave; an owner can remove members or dissolve the group. Limits: 16 memberships/invitations per account and 32 per group.

Since 1.7.4 invitations appear in the Nextcloud notification bell (Notifications app must be enabled). Authenticated POST actions require CSRF and the current invitation identifier. The owner receives a separate result notification. Completed or revoked invitations are cleared; invalid invitations after group/account removal are discarded when prepared. Dismissing a bell notification does not withdraw the pending request; it remains available in settings. Existing invitations retain their original expiry: use Resend invitation for pending invitations or invite again if already expired. Resending replaces the old identifier. On delivery failure the request remains available in the app. Parent-child relationship proposals keep their separate existing rules. The migration adds only invite_token.

Membership is not a GPS ACL. Neither a family owner nor a Nextcloud administrator gets permission to read live locations/history or modify another user's recordings through membership. Existing explicit location grants remain independent, including after leaving a family. Revoke them via the appropriate sharing settings. Authenticated API, standard CSRF and server-side exact identity checks apply. Native migration adds `hc_nav_family` and `hc_nav_family_mem` without modifying prior tables. Account deletion events remove the account's memberships and groups it owns.

## Confirmed family relationships

An adult member may propose a relationship with another accepted member of the same family. The proposing member explicitly declares adulthood. The proposal expires in seven days. The invited account must enter its own birth date and explicitly confirm. These are self-declarations, not verified age, identity or legal guardianship. A member can confirm multiple independent adult relationships. A relationship alone grants no GPS permissions or control of another account's settings.

Only the derived age-18 cutoff (`adult_at`, UTC midnight on the birthday; February 28 in a non-leap year for February 29 births) is stored. This is personal information, and only its subject receives it via the API. Subsequent confirmations must match the stored cutoff. Correcting a mistaken date is not implemented in this stage. The cutoff is retained even after relation removal so that a new invitation cannot reactivate an ended age condition; it is deleted with the account. The `ended` state is derived on every listing once the cutoff is reached, without cron. Family membership remains. Either participant may revoke the relationship. Leaving, removal and dissolution delete the corresponding relationships; rejoining cannot restore them.

Native migration adds `hc_nav_family_rel` and `hc_nav_family_age`. Existing independent grants and data are unchanged. Verification of guardianship, control of other accounts and advance notices are not implemented. Future sharing must be transparent, explicitly authorized and revocable, with no concealed or automatic recording. Real database, concurrency, account deletion events, sensitive-data safeguards and CP21 remain release prerequisites.

## Family history sharing (1.5.2)

Within a confirmed relationship, the recording account can explicitly grant each adult read-only access to a snapshot for the last 1, 7 or 30 days. The recipient can display it through the family panel using the existing history map layer, without edit/delete rights. A grant lasts at most 24 hours and cannot extend past the age-18 cutoff. The most recent 31 seconds are excluded to prevent subsequently received points from entering the snapshot. Empty snapshots are allowed. Clearing personal points also removes them from the snapshot; an empty grant may remain until expiry.

The new `hc_nav_fam_hist` ACL is scoped to the exact family and relationship. Either participant may revoke it. Relationship or membership removal, dissolution, the age cutoff or changed global sharing rules block further reads. Removal deletes the grant, not location history. No GPS data is copied into adult accounts. Existing independent grants are not modified; revoke those separately. The client clears the displayed layer on failed revalidation (roughly every 10 seconds, with a 12-second deadline from the last successful request's start). Previously read data cannot be retrieved from the recipient.

Remote tracking activation is not implemented.

## Family live location (1.5.3)

In People and location → Family groups choose Start family location sharing, select confirmed relationships and explicitly start a session. Ordinary recipients are not authorized during this session; their settings remain intact. Incoming family locations appear in the existing map layer. Either participant may revoke a relationship grant in the family panel. Membership, relationship, age and global policies are checked at publish and read time. Samples have a maximum 90-second lease; read access never extends past the age-18 cutoff. Each session requires new consent. No history is written by this session. Migration adds `hc_nav_fam_live` and a non-destructive `family_only` column with default 0 in `hc_nav_live`. Lock order is live owner → family. No remote device control or legal guardianship verification is implemented.

## Family access overview and adulthood notices (1.5.4)

Settings → Family groups provides the family management and access overview. Settings → Location and history contains the other location preferences. The read-only family access overview is also available in the family panel. It lists active incoming and outgoing relationship-scoped READ grants, their type, group, counterparty and expiry based on the last server response. Refresh obtains a new snapshot; the check time is shown. Revoke rights at the corresponding relationship. Ordinary non-family grants can also be managed from People and location → Sharing overview. Family grants remain managed in the family section.

The account receives a private in-app notice within 30 days, within 7 days, and for the first 30 days after its adulthood threshold. The notice appears in the People and location heading (also when collapsed) and overview. It is evaluated on application load or family panel/overview refresh; there is no email, push or notification to other accounts. Notices do not change permissions; server-side age enforcement remains independent. No database changes.


## Changes in 1.7.1

- Generic groups (including friends) have a compact list and contextual tools: details, owner-only rename, deletion and selection of already authorized member histories. Adding group members in settings selects individual recipients, not automatic group permissions.
- One main location sharing switch with recipient summary; optional private recording while sharing, explicit consent and linked-session stop. Incoming marker visibility is a global preference.
- Retain newly recorded points for 1, 7, 30, 90, 180 or 365 days, or without automatic deletion. Filter the history by period and upper date. Existing point expiry is unchanged.
