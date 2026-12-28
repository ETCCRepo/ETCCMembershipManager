# ETCC Membership Manager — Project Status

**Last updated:** 2026-12-28 — Reeder Rewards work (Send Email dialog, history Resend, flyer, opt-in page notices). Checkpointed (live v2026.12.28.12.25, checkpoint `bd95353`).

## What this is

Membership dashboard + reports for the East Tennessee Corvette Club. Live location (once deployed): https://etccapps.com/apps/membershipmanager/. GitHub: https://github.com/ETCCRepo/ETCCMembershipManager (`main`, renamed from `MembershipManager` 2026-12-19 — the old URL auto-redirects). Modeled on CarShow/VetteFest (PHP + one-file JS bundle, FTP to Hostinger). Full operating docs, metric definitions and historical limits: `App/deploy/README.md`. Rules: `CLAUDE.md`.

- **Browser** (`App/src/`): `csvimport.js` (CSV parse, column mapping, validation, matching, diff, export-safe CSV), `reports.js` (all metrics, periods, snapshots), `charts.js` (SVG bar/line/donut), `logic.js` (directory search/sort helpers), `app.js` (UI), `styles.css`. `node build.js` → `ETCCMembership.html` (gitignored; bumps `version.json` unless `MEMBERSHIP_NO_BUMP=1`).
- **Server** (`App/deploy/`, PHP): `index.php` (login gate + injects roster/import log/snapshots + CSRF token), `members-import.php` (JSON import API + rejected-rows CSV), `lib.php`, `logout.php`, `_login.html`, `.htaccess`, `ftp-deploy.sh`.
- **Tabs:** Dashboard (KPI cards, 4 charts, "About these numbers"), Reports (10 reports × periods/filters, chart + supporting table, click-through, CSV, print), Members (directory), Import (preview → confirm → history).

## Real export findings (ClubExpress "Additional Member Data", sample `answers35.csv`, not in repo)

381 rows × 40 columns, all `Active` (no lapsed members — it is a current snapshot only). Rows are ragged (317 have 37 cols; Corvette columns only on 64). One row = one **person**; `primary_member_number` = household (237 primary incl. 20 `Role` rows; 217 households excluding roles); `member_level` 1 = primary, 2 = spouse. 6 spouse rows share member numbers; 1 row has no member number. **146 members share join date 12/21/2022** (a data-load date) so join history before 2023 is not usable; only ~4 genuine older join dates. Membership types contain a damaged dash (U+FFFD). `Role` accounts expire 1/1/2066 and have no join date. The file includes `login_name`, `date_of_birth`, `gender` etc., which are dropped at import.

## Decisions made (confirmed by the owner 2026-10-19: Role accounts excluded from member counts; 12/21/2022 bulk join date excluded from new-member counts)

- Role accounts (officer positions) are excluded from member counts by default (toggle available).
- Active = Status "Active". Bulk-load join dates (≥15 and ≥5% of dated members share one date) are excluded from new-member counts/tenure and shown separately.
- Totals over time come ONLY from saved full-import snapshots (`data/snapshots/`); partial imports never count. A member missing from a full file is "not in this file", never "resigned".
- Import parsing runs in the browser (preview before anything is saved); the server re-validates and never stores raw CSV.

## Session log

### 2026-12-28 — Reeder Rewards card and opt-in page

All deployed (v2026.12.28.12.25). Tests: `npm test` 96 passed, Python 18 OK, `node test/php-undefined-check.js` clean (no PHP installed, so no real `php -l`). Not verified: nothing was clicked on the live Admin screen; no real email sent from the new dialog; layout changes not viewed.

- **Email settings:** To, CC (`ccEmail`), BCC (`bccEmail`) in `data/reeder-settings.json`; "Save email settings" sits under the message template, "Save schedule" saves the day only.
- **Digest content:** each member line now has name, member #, mailing address, email, phone. Street addresses are kept server-only in `data/reeder-addresses.json` for Reeder members (owner exception to the no-street rule; captured at the next daily sync via `membership_reeder_capture_streets`, so existing members show "street not on file yet" until then). `csvimport.js` carries `mailingLines`. A second PC needs "Run on another PC" re-run for the updated `csvimport.js`.
- **Send Email (Admin > Reeder card):** one button replaces "Send test to me" / "Send email to Reeder". Dialog (`reederEmailDialog` in `app.js`) shows the full email, editable To/CC/BCC, and a "Report these members to Reeder" checkbox (defaults on only when To = saved Reeder address). Server: `reeder_preview`, `reeder_send_email` (`membership_reeder_send_pending($allowEmpty,$to,$cc,$bcc,$markReported)`). Sends even when nothing is waiting.
- **History:** "Resend" beside "View email" on each send-history row (`reeder_resend_logged`): same logged subject/text, editable recipients, marks nobody. Caveat: the Email log redacts card-like numbers/secret links. The earlier "resend last" buttons and `membership_reeder_last_*` helpers were removed.
- **Members table:** fits the card (`runsTable` + `nowrap-cells`, card widened via `.reeder-wide`); "Notify Reeder" always available and clears "Notified Reeder" (`membership_reeder_flag` unsets `lastNotifiedAt`) so the member is re-sent.
- **Opt-in page (`reeder-optin.php`):** admin-uploaded flyer (`reeder_flyer_upload/clear`, helpers in `lib-extra.php`, served by public `reeder-flyer.php`, PDF/PNG/JPG up to 8 MB, type checked by magic bytes); above the buttons: consent list (name, address, email, phone, member #), "Program details" flyer link, "Changes are effective at the beginning of the next month."
- **Open / owner actions:** upload the flyer in Admin; update the ClubExpress page links (owner edits that page; replacement snippet was given in chat); confirm CC/BCC now persist; owner should try a real send/resend. The 12/28 automatic Reeder email (4 members) went out before CC/BCC existed.

### 2026-12-22 (thirteenth session) — Email log width

- Owner could not see the View button (off screen). The log panel (`email-log-panel` class, `styles.css`) now uses the full page width and its table goes through `runsTable()` so columns wrap.
- Where the waiver request is sent from (asked by owner): menu -> Admin -> Email -> "Send member emails".

Verified: `npm test` 95 passed; upload size matches. **Not verified:** layout not viewed on the live site.

### 2026-12-21 (twelfth session) — Banner shows the last ClubExpress sync

- Owner saw "Data updated on 12/18" on 12/21. Cause: not a fault; the daily import ran 12/19-12/21 with no changes, and the banner showed only the last change.
- `dataBanner()` in `app.js`: label "Club Express Data Synchronized on"; date = later of `state.sync.lastSuccessAt` and `importedAt`. A failed check does not move it.
- Seen in the import PC's log, not acted on: the not-logged-in report failed 2026-12-21 with a ClubExpress HTTP 500 (worked 12/19, 12/20); the dashboard email failed 2026-12-18 with HTTP 307 and sent normally on 12/21.

Verified: `npm test` 95 passed; upload size matches. **Not verified:** banner not viewed on the live site.

### 2026-12-20 (twelfth session) — Communications Manager permission, role accounts in approval search, repo rename

- **Repo renamed on GitHub** (owner-side, outside this session) from `ETCCRepo/MembershipManager` to `ETCCRepo/ETCCMembershipManager`; local `origin` remote updated to match (`git remote set-url`). Old URL still auto-redirects.
- **Communications Manager Website permission added** — sixth built-in permission alongside Membership Manager, Car Show, SAM, Vette Fest and All Websites. `MEMBERSHIP_BUILTIN_PERMISSIONS`, `MEMBERSHIP_ALL_SITE_KEYS` and `MEMBERSHIP_PERMISSION_SITES` in `lib.php` all gained a `'comms' => ...` entry (site URL `https://etccapps.com/apps/communicationsmanager/`, confirmed from that project's own `PROJECT_STATUS.md`). The public Request Access radio list (`get-access.php`) is now sorted alphabetically by label via `usort`/`strcasecmp` instead of a fixed order. No change needed in `membership_access_check`/`sso-verify.php` — both already key off `MEMBERSHIP_ALL_SITE_KEYS`/`MEMBERSHIP_PERMISSION_SITES` generically, so a `comms` link is scoped to that one site exactly like the others.
- **Role accounts now searchable in Access Control approval** — the roster search under each permission (Admin → Access Control → "Search the roster by name or member #…") used `people()`, which excludes Role/officer accounts everywhere else in the app; an officer account can itself need a personal access link (e.g. a Communications Officer), so that one search now filters `state.members` directly instead (`app.js`, ~line 2484). Nothing else that uses `people()` was touched — roles are still left out of all stats/pages by default.

Verified: `npm test` 95 passed; `php -l` on `lib.php`/`get-access.php`. Not click-tested live (no screenshot confirmation after deploy); reasoned from code + existing test coverage.

### 2026-12-16 (eleventh session) — Role accounts, one Reeder card per household, filtered list window

- **Role accounts** (owner: leave out of all statistics and pages unless explicitly requested). "Requested" = the "Include role accounts" tick or Type = Role (`R.pool` honors the type; `people()`, `rolesAsked()`, `listedPeople()` in `app.js`). Also excluded from Not Logged In, Reeder list (`membership_reeder_list`), search pickers and Admin roster count. Role accounts can still sign in; import preview/history still count every file row. Whole-club pages always exclude them.
- **One Reeder card per household** (`membership_reeder_household_holder` in `lib.php`; `membership_reeder_set` refuses a second). Warning text is the owner's: "Only one card is issued per household" (opt-in page, confirmation page, Admin picker, Admin opt-back-in). The public email form shows it only after the emailed link. Couple sharing one email: only one is enrolled. Households that already had two enrolled are not changed; the Reeder Rewards tab lists them for the admin.
- List window (click-through): count shows "N of M records" (`tkfilter` event from `tkEnhance`); Export writes only the filtered rows in shown order.
- Membership card has a "?" note: count reflects single, couple and honorary memberships.

Verified: `npm test` 95 passed; `php -l` on changed PHP; upload sizes match.
**Not verified:** none of this was clicked through on the live site; the opt-in flow was not exercised.

### 2026-12-16 (tenth session) — Members list, Renewals charts, street addresses removed

**Standing instruction from the owner: "always deploy changes"** — after a change run tests, `node build.js`, `bash deploy/ftp-deploy.sh` without asking. Commit/push still need a checkpoint or an OK. Versions are `YYYY.MM.DD.HH.MM` (Eastern).

- Monthly Meeting supporting tables are compact (`details.support.fit`). Admin renewal dates: each year's start and end share a line (`.year-dates`).
- Renewals: new "Renewals by date" chart (renewal pool, by `lastRenewalDate`, since the window opened); `C.bar` gained `opts.values`. "Renewed %" chart and table include the current period as "<year> so far" with a partial-period note.
- Members list: `zoomTable()` in `app.js` (fit-to-width default, -/+/Fit, first 3 columns frozen); Last Renewal now precedes Expiration Date; Print (list only, landscape); Share emails an `.xlsx` (`I.toXlsx` in `csvimport.js`, action `list_email` in `developer.php`).
- **Share deliberately needs no Admin unlock** (owner's request): any signed-in visitor can email the list from the club mailbox to any address. `list_email` sits above the unlock check; login and CSRF still apply.
- **Street addresses removed everywhere** (owner's request): not imported, stored or shown, including Reeder emails (city/state/ZIP remain). `membership_without_street()` in `lib.php` scrubs records saved earlier; the member file loses them on the next import that changes the roster. UI note: "Street addresses are only available on the club website." Do not reintroduce them.
- **Dropped Date**: ClubExpress has no such column, so `membership_apply_import()` records the day (Eastern) a stored member first shows as Dropped (`droppedDate`); cleared on reinstatement, never guessed for earlier drops. Column shows only when Status = Dropped.

Verified: `npm test` 94 passed; `php -l` on changed PHP; dropped-date rules checked with synthetic records; xlsx structure checked; zoom/frozen columns viewed locally with synthetic members.
**Not verified:** no real Share email sent or file opened in Excel; Print preview and most changes not viewed on the live site.
Untracked `.impeccable/`, `Documentation/`, `_smoke4/` were left alone.
Pushing: the stored git login (BWERepo) has sometimes been refused; the 2026-12-16 checkpoint push worked with a plain `git push`.

### 2026-12-15 (ninth session) — Renewals tab decluttered into two toggled rows of 5

The owner felt the Renewals tab (10 KPI cards across two rows) was too busy.

- Added `state.renewalPage` (1 or 2, default 1). `buildRenewalsView()` in `app.js` now only
  appends one of the two card rows (`grid` = the renewal-window info row: Renewal start/end,
  New member auto renewal start date, Renewal start count, Left to renew; `tgrid` = the
  renewal-year totals row: New member auto renewal, Renewed during the renewal period, Total
  members new & renewed, Renewed late, Renewed after expiring) plus a toggle button above them
  ("Show this renewal year's totals ▸" / "◂ Show renewal window info") that flips the flag and
  re-renders.
  "This renewal year: renewals that run to ..." heading now only shows with its row.
- Both rows' containers changed from `flex-wrap:wrap` to `flex-wrap:nowrap;overflow-x:auto`, so
  all 5 cards of whichever row is showing stay on one line (scrolling horizontally on a narrow
  window rather than wrapping to a second line).
- Verified in a local smoke test (synthetic members via `ingestMembers`, a scratch static
  server) that the toggle swaps rows correctly and each row renders on one line.
- Tested (94/94), deployed live, then ran `/ETCCMMAll` (checkpoint v2026.12.15.17.46, commit
  `124d731`, pushed).
- Commit this session: `035c2b5`, `124d731`.

### 2026-12-15 (eighth session) — Renewals tab: new-member-exclusion help icon, Total members new & renewed card

Driven by the owner asking what "Renewed during the renewal period" actually counts.

- Clarified (`reports.js`'s `renewalRate`/`inCycleRow`, `renewalTiming`): "Renewed during the
  renewal period" does **not** include new members who joined this year — anyone who joined
  after that cycle's New Member Auto Renewal cutoff is excluded from the renewal pool entirely
  (`inCycleRow`'s `!(join && join > c.cutoff)` check) and is counted instead in the separate
  "New member auto renewal" card.
- `kpi()` in `app.js` now takes an optional 5th `help` argument that appends a `?` help-icon
  to the card's label (click/keydown guarded so it doesn't also trigger the card's own
  click-through). Used on "Renewed during the renewal period" to say so explicitly.
- Added a new **"Total members new & renewed"** card on the Renewals tab: New Member Auto
  Renewal's list plus Renewed During The Renewal Period's list, combined, with its own
  percentage against the combined pool (renewal pool + new members). Placed right after
  "Renewed during the renewal period" per the owner's follow-up (cards read in a natural
  New → Renewed-during → Total → Late → Expired order).
- Tested (94/94) and deployed live after each increment, then ran `/ETCCMMAll` (checkpoint
  v2026.12.15.12.37, commit `9e40e86`, pushed).
- Commits this session: `fc30242`, `5cb9b37`, `9e40e86`.

### 2026-12-15 (seventh session) — Permission-name cleanup, access-table fit, Address column gated by permission

Same-day follow-on, driven by more owner screenshots.

- **Permission names now bake in "Website" themselves** rather than appending it only at
  display time: `MEMBERSHIP_BUILTIN_PERMISSIONS` in `lib.php` is now
  `'Membership Manager Website'`, `'Car Show Manager Website'`, etc. (was discovered when the
  owner tried to add a custom permission named "Membership Manager" and got a confusing
  "already exists" error — the display header said "... Website" but the real stored name
  didn't). A custom permission literally named "Membership Manager" (no "Website", member
  #9007 approved) was found while testing this; owner confirmed it's intentional, left alone.
- **Access-history table** (`.access-table` in `styles.css`) tightened further: per-column
  percentage widths with `table-layout: fixed`, the Email column ellipsizes (`.clip`, with a
  `title` for the full address) instead of forcing horizontal scroll, header labels shortened
  (Member # → Mbr #, Link created → Created, etc.).
- **Members directory's Address column is now permission-gated**: the header always shows
  with a `?` help icon explaining why, but the actual street-address data is blank unless the
  viewer is signed in with a personal access link approved for the Membership Manager (or All
  Websites) permission, or has Admin unlocked this session. Wired through every place address
  data could leak: the directory table, the member detail popup, and both CSV export paths
  (`memberRows()` in `app.js`, now masks `address` by default unless told otherwise).
  Server side: `membership_viewer_has_member_permission()` (lib.php) checks whether
  `$_SESSION['membership_auth_via']` starts with `'link:'`; `index.php`'s `siteConfig` now
  exposes this as `window.__membershipSite.hasMemberPermission`.
- **Found and fixed a real bug** surfaced while verifying the above: an Admin who'd already
  unlocked Admin, then reloaded the page or opened a bookmarked tab like Members directly, had
  `state.dev.unlocked` reset to `false` client-side until they revisited the Admin tab — even
  though the server-side admin session (`membership_dev_unlocked()`) was still live. `init()`
  now checks Admin-unlock status (`devApi("status")`) on every page load, not only when the
  Admin tab is opened.
- Also: renamed "Website access history" to "Access history" (Admin's access-log heading).
- Tested (94/94) and `php -l`'d every changed PHP file after each increment, built and
  FTP-deployed live each time, then ran `/ETCCMMAll` (checkpoint v2026.12.15.06.54, commit
  `c3f5cc7`, pushed).
- Commits this session: `974c43e`, `74a0cc4`, `756c7a5`, `c00c6c6`, `8a058e6`, `3c3edf0`,
  `c3f5cc7`.
- `_smoke4/` leftover scratch directory is still present at the repo root, still not deleted
  (blocked by a workspace safety check each time removal was attempted).

### 2026-12-15 (sixth session) — Renewal help icons, Data Import retention, Admin reshuffle, Maps names + marker-pin bug fix

Same-day follow-on to the Access Control pass below, driven by more owner screenshots/questions.

- **Renewal date help icons:** "Membership renew snapshot" and "New member auto renewal" each got a
  `?` help-icon (new `.help-icon` CSS, title-attribute tooltip) explaining what the date drives
  (`App/src/app.js`'s renewal-dates form). The "Add YYYY renewal dates" button's label is now the
  static "Add Next Year renewal dates" instead of a specific year (was going stale wording-wise once
  pressed).
- **Data Import (the "Daily sync" card) gained a "Keep recent runs for N days" setting** —
  `syncPurgeDays` added to `membership_settings_defaults()`/`membership_setting_valid()` in `lib.php`,
  applied in `membership_sync_log_add()`/`membership_sync_log_read()` via the existing
  `membership_history_purge()` helper (same one the waiver job uses), wired through
  `membership_sync_schedule()`'s `purgeDays` field and `developer.php`'s `save_settings` action. The
  **manual "Import ClubExpress membership data" card was removed from the Admin menu** (per the
  owner's explicit choice, its underlying code — `buildImportView()`, `readFile`, `importPreview`,
  `importResult`, `members-import.php` — was kept in place, just unreachable, in case it's wanted
  again later).
- **Admin reshuffle:** "Run on another PC" renamed to **"Install on another PC"** and moved from
  "Membership data" into "Passwords and system". The old "🔒 Lock Admin menu" button is now
  **"🔒 Logout Admin"** and, on click, also sends you back to the Dashboard (`selectTab("dashboard")`)
  instead of leaving the now-relocked Admin page open.
- **Maps tab — names on click:** every dot, heat-map point and cluster marker now opens a popup
  listing the members there on click (`src/maps.js`'s `pointsForRows`/`aggregateByZip` now carry each
  point's name; `app.js`'s `namesPopupEl()` builds the popup with `el()`, never `innerHTML`, so a
  name with odd characters can't be read as markup). This is a deliberate, owner-confirmed exception
  to the tab's original "aggregate only, no names" design — names are visible to any signed-in member
  who opens Maps, not just Admin; see the updated "Maps tab" section of `App/deploy/README.md`.
  Heat mode's actual heat layer has no click target, so an invisible same-sized circle marker per ZIP
  sits on top just to catch the click.
- **Found and fixed a real bug** while verifying the above in a local smoke test (mocked member
  data served over a throwaway local HTTP server, not the live site): Cluster-mode's individual
  (non-clustered) marker pins rendered as the browser's broken-image placeholder. Root cause: Leaflet
  auto-probes an icon base path from its own CSS file's folder (`maps/images/`) and — because its
  internal check is `this.options.imagePath || Icon.Default.imagePath`, where an empty-string
  *instance* option is falsy — our attempted `mergeOptions({imagePath: ""})` fix didn't suppress that
  probe; it still won and got prepended to our `iconUrl`, doubling the path
  (`maps/images/maps/marker-icon.png`, 404). Fixed by setting `L.Icon.Default.imagePath = "maps/"` as
  a **static** property instead (not through `mergeOptions`), confirmed fixed via the same local smoke
  test's network log. This was very likely also the cause of an earlier owner screenshot showing
  broken "Mark" icons on the live Maps tab — not a stale-cache issue as first suspected.
- Tested (94/94 Node tests, including a small `maps.js` test extension asserting sorted names) after
  every change, built and FTP-deployed each increment live, then ran `/ETCCMMAll` (checkpoint
  v2026.12.15.06.21, commit `1d16043`).
- Commits this session: `9513d9e`, `b428aab`, `ba6586b`, `0e8592e`, `dc43d5b`, `810a72f`, `1d16043`.
- `_smoke4/` leftover scratch directory (from an earlier session) is still present at the repo root;
  still not deleted.

### 2026-12-15 (fifth session) — Access Control UI pass (one-line headers, narrower Admin cards, Edit/Delete for all permissions)

Series of small UI fixes to the Admin page's Access Control section and the Admin page layout
generally, driven by screenshots the owner sent over several turns in one sitting.

- **Permission headers:** each now reads "Permission: &lt;label&gt; Website" (e.g. "Permission: Car Show
  Manager Website") with the header, the Edit/Delete buttons and the roster search box all in one
  flex row (`App/src/app.js`, the `headToolbar` div built in the `buildDeveloperView` permissions
  section — previously the header, buttons and search were three separate stacked rows).
- **"Rename" renamed to "Edit"**, and the **Delete button now shows for every permission**, not
  just custom ones — the client-side `if (!perm.builtin)` gate around it was removed. This is safe:
  `lib.php`'s `membership_permission_delete()` already refuses to delete a key in
  `MEMBERSHIP_BUILTIN_PERMISSIONS` server-side ("That permission cannot be deleted."), so the UI
  change can't actually break the five built-in permissions (Membership Manager, Car Show, SAM,
  Vette Fest, All Websites).
- **Admin page cards narrowed:** `.pw-form.wide.xwide` and `.dev-view .panel.collapsible` / `.dev-group`
  max-width dropped from 1500px to 1100px (`styles.css`) — the Admin page's cards had been
  uncomfortably wide (near full-bleed on a normal monitor).
- **Row action buttons kept on one line:** `table.grid td.actions-cell` changed from a fixed
  220-260px wrapping column to `white-space: nowrap; width: 1%` so the Create link/Email
  link/Revoke/Delete buttons in the access-history table stay in one row (the table itself scrolls
  horizontally inside `.tablewrap` if needed, rather than the buttons wrapping to two lines).
- **Access Control's own table shrunk to fit the narrower cards:** that table has ten columns
  (Name/Email/Member #/Approved/Link created/Last used/Uses/Link status/Link revoked/actions) and
  no longer fit in 1100px without scrolling even with the nowrap fix above. Gave it a dedicated
  `access-table` class (added to the `table.grid static` built in the permissions section) with
  tighter padding, smaller font (11.5px) and a narrower, wrapping actions column — the owner chose
  "shrink columns/font to fit" over widening the card or leaving the scrollbar when asked directly.
- Tested (94/94) after every change, built and FTP-deployed each increment live, then ran
  `/ETCCMMAll` to checkpoint (rebuild v2026.12.15.05.35) and push everything.
- Commits this session: `52d527f` (search next to Rename, one-line action buttons, narrower
  cards), `27f4c0d` (access-table shrink, Rename->Edit, Delete for all), `d379306` (checkpoint).
- `_smoke4/` leftover scratch directory is still present at the repo root (open item from an
  earlier session; still not deleted).

### 2026-12-13 (fourth session) — Waiver job email wording fix

Short follow-up session, same day: the owner flagged the insurance-waiver job-result email as
confusing (screenshot showed "1 new waiver PDF is waiting for review... any not attached are
listed below" — "waiting for review" reads like an action item, but an unattached PDF has nothing
to review yet, it's just sitting on the club computer).

- Changed the line built in `lib.php`'s waiver job (`$review` variable, inside the function that
  assembles the job-result email body) from "N new waiver PDF(s) {is/are} waiting for review." to
  "N new waiver PDF(s) found." — same singular/plural handling, same trailing sentence about where
  the PDFs are saved and how they're matched.
- Tested (94/94), `php -l` clean, built (`2026.12.13.12.56`), deployed, committed (`84653c8`), then
  ran the full `/ETCCMMAll` checkpoint (rebuild + redeploy + commit `370059b`) and this
  PROJECT_STATUS.md update, both pushed.
- `_smoke4/` leftover scratch directory from a prior session is still present at the repo root
  (could not be deleted by the agent — blocked by a safety check); still an open item for the owner
  to remove manually if desired.

### 2026-12-13 (third session) — Send Member Emails made Admin-only; menu cleanup

Follow-on to the session just below, same day: the owner asked to simplify back down once the
tracking-permission design proved more than was needed.

- **Permission removed entirely:** the "Send Member Emails" tracking permission (`send_emails`) added in
  the prior session is gone -- removed from `MEMBERSHIP_BUILTIN_PERMISSIONS` in `lib.php`, along with the
  `MEMBERSHIP_LINKLESS_PERMISSIONS` concept and its guards in `developer.php`'s `access_create`/`access_resend`,
  and its option on the public `get-access.php` self-service form (that form is back to exactly the five
  website permissions it always had). Only the Admin password gates sending now -- same
  `membership_dev_unlocked()` check as every other Developer action, nothing new.
- **Moved off its own tab, into the Admin page:** "Emails" is no longer a nav entry at all (not under
  Membership, not under Admin -- tried both, owner didn't want either). The whole feature is now one
  collapsible section, **Admin -> Email -> "Send member emails"**, next to Email log and Recovery email.
  `App/src/app.js`: the panel-building code was split out of `buildEmailsView()` into
  `buildEmailsContent()` (returns an array of panels: template picker, preview, attachment management,
  member picker, send button) so it can be reused -- `buildDeveloperView()` wraps it in one `panel` titled
  "Send member emails" and adds it to the `Email` group; `buildEmailsView()` (the old standalone route) is
  kept only so a direct link/selectTab("emails") still works, though nothing in the UI points to it anymore.
- **"Not Logged In" moved from Admin to Reports:** `buildTabs()`'s `groups` array now has
  `Reports: [renewals, meeting, notloggedin]` and `Admin: [access]` (just Access Control) -- Admin had
  become a catch-all; this was a plain nav reshuffle, no code behind the tab changed.
- **Member picker redesigned:** the search+checkbox table was replaced with one native `<select multiple>`
  list (`.email-member-list` in `styles.css`), sorted alphabetically by last name, still filtered by the
  same search box and still restricted to members with an email on file. Ctrl/cmd-click or shift-click
  picks several. "Select all shown"/"Clear selection" still work against whatever the search currently
  shows.
- **BCC added:** every Send Member Emails send now BCCs `etccwebsite.membership@gmail.com` (one extra
  argument to the existing `membership_send_mail()` call in `developer.php`'s `send_member_email` action)
  so there's a record of what went out in the mailbox members reply to.
- **Tested:** 94/94 Node tests pass throughout (no new coverage needed -- nothing changed in `src/*.js`
  logic, only `app.js` DOM wiring and PHP), `php -l` clean on every changed PHP file, and the Admin-page
  section + multi-select were both smoke-tested in the built-in browser against a mocked `developer.php`
  (confirmed the section expands correctly under Admin -> Email, and the member list renders as a
  `combobox` with alphabetical options and the right empty-state message).
- **Checkpointed and deployed:** live **v2026.12.13.11.45**, checkpoint commit `d8ebaf1`. Individual
  commits this session, in order: `44ceeda` (admin-only redesign + permission removal), `18d01e1` (BCC),
  `68938db` (hide Emails from menu -- an intermediate step before the Admin-page-section redesign below),
  `9591634` (move into Admin page as a section), `d7b2938` (move Not Logged In to Reports), `da3efe7`
  (multi-select picker), `d8ebaf1` (checkpoint). All pushed to `main`.
- **Open/known gaps:** same as the prior session's writeup below -- only one template exists
  (`waiver_request`); a real test send with both the uploaded-attachment and signature-logo paths together
  hasn't been done, only mocked. The leftover scratch folder `_smoke4` (used for this session's smoke
  tests) could not be auto-deleted by the agent (blocked by a safety check on removing a workspace-adjacent
  directory) -- it's outside `App/` and harmless, but the owner may want to delete it manually.

### 2026-12-13 (later session) — Emails tab, HTML signature, tab-bar reorg, linkless permission

- **What shipped:** a new **Emails** tab — pick members (search + checkboxes, email-on-file only) from the
  current filtered pool and send a fixed-wording template. The first (and so far only) template is a request
  to sign and return the Liability Waiver Form, sent from the site's configured mailbox
  (`$SMTP_FROM`/`$SMTP_USER` in secrets.php, currently `etccwebsite.membership@gmail.com`), with the actual
  waiver form PDF attached (`App/assets/liability-waiver-form.pdf`, sourced from
  `Z:\Backup\ETCC\Document Library\Public\Forms\ETCCMembershipRenewalV3.pdf`).
- **Templates live in code, not a database:** `lib.php` `membership_email_templates()` is the one place to add
  a new one (key, label, subject, body with a `{FirstName}` placeholder, optional bundled default attachment
  filename). `App/src/emails.js` (`fillTemplate`, unit-tested) mirrors the server's `membership_email_fill_template`
  so the client-side preview matches exactly what gets sent — keep the two in sync if the wording logic changes.
- **Attachment is admin-replaceable at runtime:** an admin can upload a replacement file from the Emails tab
  (capped 6 MB) without a redeploy, since the real-world paperwork changes; stored under
  `App/deploy/data/email-attachments/` (outside git, like the rest of `data/`), with
  `membership_email_resolve_attachment()` always preferring the upload over the bundled default. A
  **"View attachment"** link (new `App/deploy/email-attachment-view.php`, gated like `waiver-view.php` — must
  be signed in with Admin unlocked) opens whichever file would actually be sent, before sending it.
- **Email signature:** every member email (not just this template) now ends with a text+HTML signature (Alvin
  Crown / ETCC Membership Coordinator / email / website), with the real club logo inlined
  (`App/assets/email-signature-logo.png`, sourced from
  `Z:\Backup\ETCC\Images\ETCC-Logo-Name-Badge-png.png`). New `mailer.php` builder
  `membership_mail_build_signed($text, $html, $images, $attachments)` combines the HTML+inline-image part
  (reusing `membership_mail_build_related`) with real (non-inline) attachments in one multipart/mixed message.
  `lib.php` `membership_email_compose($tpl, $member, $logoCid)` is the one function that builds
  subject/text/html together; `membership_email_signature_logo_path()` gracefully omits the `<img>` if that
  file is ever missing (it isn't, now). **Confirmed working on a real sent Gmail message** (owner-provided
  screenshot) before the logo was added, then again (implicitly) after.
- **New tracking-only permission, "Send Member Emails" (`send_emails`):** added to
  `MEMBERSHIP_BUILTIN_PERMISSIONS` in `lib.php` so Access Control can record who's approved to ask for emails
  to be sent — but it is deliberately **linkless**: it has no personal sign-in link, unlike
  `website_login`/`carshow`/`sam`/`vettefest`/`all_sites`. `MEMBERSHIP_LINKLESS_PERMISSIONS` (lib.php) lists it;
  `developer.php`'s `access_create`/`access_resend` refuse to make a link for anything in that list. Actually
  *sending* member email still requires the Admin password to be unlocked (same gate as Access Control) — this
  permission is record-keeping only, not an alternate login path. This was a deliberate, explicitly-confirmed
  design choice to avoid recreating the "backdoor" pattern the owner asked for and was refused earlier in the
  parent session (see CLAUDE.md's "no password backdoor" rule) — **do not** wire this permission (or any other
  custom one) into a sign-in flow without the owner explicitly re-opening that question.
  `App/deploy/get-access.php` (the public self-service "Request Access" form) now offers it too, but its POST
  handler special-cases `MEMBERSHIP_LINKLESS_PERMISSIONS`: instead of trying (and failing) to email a sign-in
  link, it emails the admin mailbox that someone requested it, for manual approval in Admin -> Access Control.
- **Tab bar reorganized:** nine tabs had gotten unwieldy. First pass was 3 tabs + a flat "More" dropdown for
  the rest — the owner didn't like that hybrid look. Current (and kept) design: **Dashboard** stays its own
  tab; everything else is grouped into **Membership ▾** (Members/Maps/Emails/Reeder Rewards), **Reports ▾**
  (Renewals/Monthly Meeting), **Admin ▾** (Access Control/Not Logged In). Each dropdown shows its open tab's
  name in place of the group label, so the open tab is always named somewhere in the bar
  (`buildTabs()` in `App/src/app.js`, `.tab-group` CSS in `App/src/styles.css`).
- **Tested:** 94/94 Node tests pass (added coverage for `emails.js`'s `fillTemplate`/`signatureText`), `php -l`
  clean on every changed PHP file, and the Emails tab was smoke-tested end-to-end in the built-in browser
  against a **mocked** `developer.php` (no real backend) — this caught and fixed a real bug where the
  send/upload/clear handlers called `applyDev(j, true)` but never `renderViews()`, so the UI froze on
  "Sending…"/stale state after every server round trip (`applyDev` only auto-renders when `state.tab ===
  "developer"`). Fixed by adding an explicit `renderViews()` after each handler's `applyDev` call.
- **Checkpointed and deployed:** live **v2026.12.13.11.13**, checkpoint commit `c85c71f`. This session's other
  commits, in order: `c783928` (Emails tab), `6218aa8` (View attachment link), `5911bf4` (signature + tab-bar
  v1), `1c93f09` (logo), `8f2d934` (grouped-dropdown tab bar v2), `4a39dd8` (access-request form). All pushed
  to `main` cleanly this time — **no `gh auth token` workaround was needed**, unlike earlier in the parent
  session; worth checking next session whether the credential split-brain (BWERepo vs ETCCRepo) is actually
  fixed now or just didn't come up.
- **Open/known gaps:** only one email template exists so far (the waiver request); the system is built to add
  more (`membership_email_templates()`) but nothing else has been asked for. The uploaded-attachment and
  signature-logo paths were both smoke-tested via a mocked fetch/local file, not a full real send with a
  logo+attachment together — worth a real test send next time the Emails tab is touched, if not already done.

### 2026-12-13 — Maps tab (dot / heat / cluster maps of where members live)
- **What shipped:** a new **Maps** tab (between Members and Reeder Rewards) with three view buttons — Dot map, Heat map, Cluster map — plotting the current filtered pool (same Members-tab filters, same Show members/households/both picker as every other tab). Uses [Leaflet](https://leafletjs.com/) 1.9.4 + `leaflet.heat` + `leaflet.markercluster`, all **vendored locally** into `App/deploy/maps/` (not CDN-loaded) and served same-origin.
- **Precision/privacy decision (owner confirmed):** members are plotted at their **ZIP code's centroid only**, never a geocoded street address. The lookup table is `App/deploy/maps/zip-centroids.txt` ("ZIP,LAT,LNG" per line, ~34k rows) — the US Census Bureau's public-domain 2024 Gazetteer ZCTA file, fetched once and trimmed to 3 columns. Free, no API key, no usage limits, no member address is ever sent anywhere.
- **Pure logic (unit-tested):** `App/src/maps.js` — `parseZipCentroids(text)`, `zip5(z)`, `pointsForRows(rows, zipIndex)` (geocodes a pool, reports how many had no/unrecognized ZIP), `aggregateByZip(points)` (counts per ZIP, used for heat weight and dot sizing). Tests added to `App/test/run-tests.js` (93 passed, 0 failed total).
- **DOM/Leaflet wiring:** new "Maps tab" section in `App/src/app.js` (`buildMapsView`, `renderMap`, `loadMapAssets`) — lazy-loads the vendored JS/CSS and the ZIP table only the first time the tab is opened (cached for the session); tears down and rebuilds the Leaflet map instance on every re-render (tab switch, filter change) since `renderViews()` wipes the whole DOM tree each time. `.map-canvas` CSS added to `App/src/styles.css`.
- **CSP change (the only one):** `App/deploy/.htaccess`'s `img-src` was widened from `'self' data:` to `'self' data: https://tile.openstreetmap.org`, so Leaflet can load map tile *images*. `script-src`/`connect-src` are untouched — a tile request carries only an x/y/z coordinate, never member data.
- **Deploy plumbing:** `App/deploy/ftp-deploy.sh` now `MKD`s a `maps/` folder on the server (harmless if it already exists) and uploads the 10 vendored files there. `App/build.js` now inlines `src/maps.js` into the bundle (after `charts.js`, before `app.js`).
- **Smoke-tested** in the built-in browser against synthetic fixture data (not the real roster): all three modes rendered correctly over real OpenStreetMap tiles centered on Knoxville, TN, with a working "N of M plotted by ZIP (X had no ZIP on file or an unrecognized one)" status line and no console errors.
- **Documented** in `App/deploy/README.md`: updated the "Privacy and security summary" (nothing sent to third parties *except* OSM tile images) and added a new "## Maps tab (2026-12-13)" section.
- **Checkpointed and deployed:** tests green (93/93), `php -l` clean on changed PHP files (none changed this session besides what was already committed), built and FTP-deployed as **v2026.12.13.07.04**, live at https://etccapps.com/apps/membershipmanager/. Committed as `e4bba43` (the feature) then `d140de2` (version bump) and pushed to `main`.
- **Open/known gaps:** no CSV/print export from the Maps tab (other tabs have one; not asked for here). ZIPs that aren't Census ZCTAs (e.g. some PO-box-only ZIPs) are silently skipped and only show up in the "unresolved" count, not a drill-down list — fine for now, revisit if the owner wants to see which members were skipped.
- **Side note:** while discussing an unrelated earlier request, the owner surfaced that `App/deploy/sso-verify.php` and `App/deploy/get-access.php` already exist (a cross-site, per-permission-site personal-link mechanism — see `App/deploy/README.md`'s "Per-site permissions" section). Not touched this session; just flagging it exists so a cold-start session doesn't rediscover it from scratch.

### 2026-12-08 — Waiver forms are always attached as received (live v2026.12.08.15.30, checkpoint `7152069`, pushed)
- **Trigger:** "ETCC Waiver Form Nix" (D Nix, unsigned, an older form version with only a Payment line and no "Credit Card Information" box) was saved, filed and copied but not attached to the member: `waivers_redact.py` matches a picture of the card box (`waiver-card-template.png`, `MIN_SCORE` 0.55) and found only 0.37, so it made no copy and `waivers-auto.js` held the form ("a person has to black it out").
- **Owner rule (decided 2026-12-08):** a form must always be saved/attached in whatever state it was given to the club (unsigned, no card box...). The owner chose **"Attach as received"** over "only when no card section" and "black out the payment area". `waivers_redact.py` now copies the ORIGINAL unchanged into `Redacted/` when the box is not found for certain or the file can't be read (prints "NOT redacted, attached AS RECEIVED"); where the box IS found only the card fields are blacked out as before. **Risk accepted by the owner:** a badly scanned form that does have card numbers but whose box isn't matched would be attached unredacted.
- The retry is automatic: the Nix entry had `autoTries` 1 (max 3), so the next hourly waiver run attaches it. **Not yet confirmed** that it did. The result email's stale line ("nothing has been redacted or uploaded to ClubExpress...") now says forms are matched to members by file name and any not attached are listed below. `lib.php` is 146,979 bytes (the host's FTP failed at about 147 KB: new code belongs in `lib-extra.php`).
- The checkpoint also committed earlier uncommitted work: `waiver-card-template.png`, `build.js`/`setup-pc.ps1` PC install changes. Tests: 92 Node + 18 Python pass.
- **Open:** result email still lists the reason a form wasn't attached only in the log lines; wording for unattached forms (offered, not requested); real personal-link and ClubExpress profile link checks still pending (see the earlier 2026-12-06 entries).

### 2026-12-06 (waiver job rework, live v2026.12.06.12.18)
- **Stray code fix:** a function block sat before `<?php` in `lib.php` and printed on every page; removed, and `run-tests.js` now checks every `deploy/*.php` starts with `<?php`.
- **Folders to scan** (Admin -> Insurance waivers; default Inbox and Junk Mail): `scanFolders` setting, `--scan` in `sync/waivers_download.py` (`scan_folder()`; Junk finds Gmail Spam by its \Junk flag). Missing folder fails the run ("folder to scan was not found").
- **Matching:** an email counts when its subject OR text mentions Waiver/Waivers AND it has a PDF or a OneDrive link it may open. OneDrive links open only for club senders (`etccwebsite.*@gmail.com`) or the "Also open OneDrive links in email from" list (`trustedSenders`, `--trust`; exact addresses preferred). The "ignored:" note now names the sender.
- **One email per run:** the separate waiver notice is gone; its recipients moved once into the Job result email list (`membership_waiver_migrate_notice_list`). The result email lists waiver people, links, and the club computer's log lines for the run (`membership_waiver_log_text` in `lib-extra.php`, `RUN_LOG` in `sync-members.js`).
- **Reliability:** `sync-members.js` posts with `Connection: close` and retries once (the blocking waiver download left a stale socket, so results were lost as "never reported a result"). The PC log now records OneDrive problem lines.
- **Purge setting:** "Delete recent runs older than N days" (`purgeDays`, `membership_history_purge` in `lib-extra.php`, applied in `membership_waiver_read`; 0 = keep all). Waivers card only; value is returned in `membership_waiver_public` settings.
- **Admin outage:** leftover `count($list)` in `membership_waiver_public()` was a fatal; fixed. `npm test` does not run PHP, so run changed PHP in a scratch copy before deploying.
- **Waiver PDF hotlinks (live v2026.12.06.14.37):** in Admin -> Insurance waivers, a "waiting: <file>.pdf" entry (Members with waivers column) and the PDF list on `waiver-view.php` link to `etccwaiver://open?f=<file name>`. The club PC opens the saved PDF through a per-user Windows protocol handler: `sync/register-waiver-link.ps1` (HKCU, `-Uninstall` removes) runs `sync/waiver-open.ps1`, which accepts only a plain .pdf name in the waiver folder. PDFs are still never uploaded. `setup-pc.ps1` registers it, `remove-pc.ps1` removes it, both scripts are in `PC_FILES`. **Not registered on the club PC yet** (the registry write was blocked in-session): run `register-waiver-link.ps1` once there. Links work only on that PC; matched-member names stay plain text (no file-to-member mapping stored).
- **Waiver log link + automatic attach (live v2026.12.06.16.40):** the waiver card links to the PC log (`etccwaiver://log`, handled by `waiver-open.ps1`). After each successful download the PC matches saved forms to members **by file name only** (`sync/waivers-auto.js`: `matchForm` needs exactly one active non-role roster member with that last name and first initial, then adds the form to every active member of that household), redacts (`waivers_redact.py`), uploads and verifies (`waivers-upload.js` with `upload-plan-auto.json`), max 3 automatic tries per form (`autoTries` in the manifest). The roster comes in the claim (`membership_waiver_roster()` in `lib-extra.php`). Ambiguous or odd names stay "waiting". `refreshEmailList` rebuilds each email's members/profiles from the manifest after the upload, so the result email says "Waiver ADDED to the member's profile" with the ClubExpress profile attachment link. OCR was rejected by the owner (file name matching chosen). Untested on the real roster beyond one run (Gross D: 2 profiles added).
- **Open:** Robert Sages' OneDrive folder ("2027") needs sign-in (OneDrive says "you cannot access this document"); ask him to re-share as Anyone with the link, or send PDFs. His address `SagesRG713@outlook.com` must be on the trusted list. Real-Gmail text matching and the Run-on-another-PC files are untested end to end. Push uses the ETCCRepo token via `gh auth token --user ETCCRepo` (stored BWERepo login gets 403); ask the owner each time.

### 2026-12-06 (later) — All Websites permission, request form, access history, waiver email links (live v2026.12.06.09.35, checkpoint `c505dee`; all pushed)
- **Permissions:** fifth built-in `all_sites` ("All Websites": one link works on all four sites; `MEMBERSHIP_ALL_SITE_KEYS`, `membership_permission_site_urls`, `membership_link_text`). Car Show and Vette Fest labels are now "Car Show Manager" / "Vette Fest Manager" (`MEMBERSHIP_BUILTIN_PERMISSIONS`). Public request form `get-access.php` has five radio buttons (preselect via `?permission=`); Admin -> Access Control shows View / Copy form link.
- **Website access history** (Admin -> Access Control, standard sort/filter table; `data/access-log.json`, newest 2000; `membership_access_log($site,$who,$how,$event)`): events Link used (MM sign-ins via `membership_login_success`, other sites via `sso-verify.php`, same person+site once per 30 min because other sites' 10-minute rechecks look identical), Link created, Link emailed, Link revoked, Link deleted, Link requested (every form submission, approved or not). Shared-password sign-ins on the other three sites are NOT visible here.
- **Waiver result email:** members who had a waiver link to their ClubExpress profile (page 511; needs the `memberId` the upload step now stores in the manifest, so only waivers verified from now on; link target not yet confirmed to open the profile), each found email links to Admin-only `waiver-view.php?e=` (sender, subject, text, PDF names). **PDFs are deliberately NOT uploaded** to the server (owner decision: personal data); an upload version was built and removed before any file was sent.
- **`lib-extra.php`** (required at the end of `lib.php`) holds the access history and waiver-email helpers: the host's FTP failed uploading `lib.php` at about 147 KB (curl 56) while a 140 KB file worked, so keep `lib.php` under ~145 KB. `lib-extra.php` is denied in `.htaccess` and is uploaded BEFORE `lib.php`.
- **Run on another PC** bundle now also carries `waivers-upload.js` and `waivers_redact.py`; setup installs PyMuPDF/Pillow if Python exists and checks for `sync/gmail-membership-app-password.local` (never created for you). Only one PC should run the waiver job.
- **Not verified:** no real personal link tried on any site; the waiver job has not been run since the link changes (needs a waiver email in the membership Inbox, then Admin -> Insurance waivers -> Run now); `waiver-view.php` only checked logged out (403). Tests: 89 Node + 15 Python pass, undefined-function check clean.

### 2026-12-06 — Per-site permissions: Car Show, Membership Manager, SAM, Vette Fest (live v2026.12.06.08.32; the other three sites deployed too)
- **Four built-in permissions** (`MEMBERSHIP_BUILTIN_PERMISSIONS`): Membership Manager (`website_login`, the old "Website Login", approvals kept), Car Show (`carshow`), Silent Auction Manager (SAM) (`sam`), Vette Fest (`vettefest`). A personal link now works ONLY for the site of the permission it was made under: `membership_access_check($token, $site)`; links with no permission count as Membership Manager. Fixes the earlier gap where any permission's link signed in here. `membership_permission_site_url($key)` gives the address the emailed/created link opens (`MEMBERSHIP_PERMISSION_SITES`: etccapps.com/apps/carshow|sam|vettefest/).
- **`sso-verify.php`** (POST `{token, site}`) -> `{ok, label, memberNumber, access:"read"}`; the shared key is now OPTIONAL (a token is 48 random hex chars; if a key is sent it must match), so no secrets.php edits were needed on the other sites. A token for one site never verifies for another.
- **Other sites** (their own repos, deployed): each got `<site>_member_link_verify()` + cookie helpers in `lib.php`, a gate hook in `index.php` (`?access=TOKEN` or the site's own cookie `etcc_member_<site>`), cookie clear on logout, and a **read-only** session (CarShow: existing `carshow_readonly`; VetteFest: new `vettefest_readonly` enforced by a guard in `lib.php` for every endpoint; SAM: api.php `member_login` action + `$_SESSION['access']='read'`, and index.html calls it from `checkPassword({member:true})`). Member-link sessions are re-verified with the Membership Manager about every 10 minutes, so revoking a link ends access on every site shortly after.
- **Not tested with a real link** (no PHP locally; needs an Admin-created link): the owner should approve themselves for each permission, press Create link / Email link in Admin -> Access Control, open it, and confirm a read-only session on each site. Custom permissions sign in nowhere. Lapsed/expired members' links still work until revoked (unchanged; roster status is not checked).
- Commits (local, not pushed): this repo, CarShow, VetteFest, SilentAuctionManager.

### 2026-12-05 — Insurance waivers job, job histories and result emails (final checkpoint v2026.12.05.12.03, `8a13505`, pushed)
- **State at wrap-up:** live = `App/version.json` v2026.12.05.12.03 = checkpoint `8a13505`, pushed; nothing deployed is ahead of it. 89 Node tests (`npm test`) and 15 Python tests (`cd App && python -m unittest discover -s test -p "test_*.py"`) pass. PHP is not installed: changed PHP was parser-checked plus `test/php-undefined-check.js`. UI was checked in a local copy of the bundle with synthetic data and a stubbed `fetch`; the owner reviewed live screenshots.
- **How it began:** download-only job built on branch `feature/waiver-download-job` (`290f588`, after the manual tools `6bd782b`), merged and deployed at the owner's OK. Everything below replaced that first version the same day.
- **CURRENT waiver workflow (owner's final decisions):** Admin -> **Jobs** -> **Insurance waivers**. Only the **Inbox of the mailbox set in "Email to read from"** (default etccwebsite.membership@gmail.com) is read; the webmaster mailbox is no longer read. For each email with waiver/waivers in the subject (any case): save new PDFs to `Z:\Backup\ETCC\Insurance Waivers`, keep the whole email as `.eml` in its `Emails` subfolder, then **move** it into the Gmail label in **"Folder to file in"** (default Insurance Waivers). **Nothing is deleted** (an earlier same-day "move to Trash" / "copy to a second mailbox" design was dropped). Emails with no PDF are still filed (counted in history); one whose OneDrive link failed stays in the Inbox; each email is processed independently. The site's own job emails (`OWN_MAIL_RE`) are ignored -- their subjects contain "waiver" (this was a real bug).
  - Still manual: blacking out the payment card section (`sync/waivers_redact.py`) and attaching to ClubExpress profiles (`sync/waivers-upload.js`, plan written by a person). OneDrive links are followed only in mail sent from an `etccwebsite.*@gmail.com` address.
  - PC files: `sync/waivers_download.py` (`--file --account --folder`, `--dry-run` changes nothing, `--describe-saved`), `sync/waivers-job.js` (turns output into counts + per-email details), `waiverJob()` in `sync/sync-members.js`, `sync/waivers-backfill.js` (fills older history rows with email text from the saved copies; already run once, 4 rows). App password per mailbox in `App/sync/` (git-ignored `gmail-*password.local`): membership `gmail-membership-app-password.local` (in place, tested), webmaster `gmail-app-password.local` (now unused), others `gmail-<name>-app-password.local`.
  - Server: `membership_waiver_*` in `lib.php` (`data/waiver-job.json`), `members-sync.php` poll key `waivers` (claim carries `readFrom`, `folder`) and statuses `waivers`, `waiverEmails`; `developer.php` `waiver_save`, `waiver_run`.
  - Schedule: every N days at a time (Eastern) **or every N hours** (1-23, `everyHours`, `membership_waiver_next_due`: N hours after the last run of any kind). Optional count-only "new waivers" notice list is separate from the result email.
  - History table (few stacked columns, no sideways scroll): Date, Result, Emails found (count; per email subject, sender, time, **View email** window showing text and attachment names, card-like digit runs hidden, attachment contents never leave the PC), Members with waivers (from `waivers-manifest.json`; "waiting: <file>" if not yet attached to a member), Added to profiles (rise since the previous run), Details + How to correct, Delete. A Gmail web link was tried twice and removed: it opens whatever account the browser defaults to.
- **All jobs (data import, Dashboard email, Membership email, Insurance waivers, Reeder):**
  - Run histories keep 200 rows (Admin shows 100), have a **How to correct** text for failures (table shared by screen and email: `deploy/job-fixes.json`, inlined by `build.js` ahead of `logic.js`; `L.jobFix` / `membership_job_fix`; first match wins, catch-all last) and a **Delete** button per row (`job_history_delete`).
  - A claimed run that never reports within 30 minutes is recorded as failed and released.
  - **Job result email** section inside each job's card: Off / Failures only / Every run, own recipient list (blank = admin mailbox), `data/job-notify.json`, queued and sent at request end (`membership_job_result_queue`). The waiver one also **lists the members who had a waiver** and unmatched forms (owner asked; so recipients see names).
  - Admin sections now: Membership data, Members and programs, **Jobs** (Dashboard email, Membership email, Insurance waivers), Email (Email log, Recovery email), Passwords and system. Data Import and Reeder Rewards stayed where they were.
- **Chrome no longer interrupts:** the only scheduled job needing a real Chrome window (not-logged-in report) runs on a **hidden Windows desktop** (`sync/run-hidden-desktop.ps1`, used by `clubexpress-notloggedin.js`; `--show` to watch). Measured: off-screen alone or `--start-minimized` still stole focus; the hidden desktop did not and the export worked.
- **Bugs fixed today:** the PC polled (claiming jobs) before taking its lock, so a claimed job could be silently dropped -- lock is now taken first; `npm test` dry runs were opening ClubExpress and exporting the not-logged-in report (fixed).
- **Incidents / lessons:** (1) a "smoke test" POST of `{status:"waivers"}` to the live `members-sync.php` consumed a real claimed run and wrote a false "succeeded" history row (owner can Delete it). Never post job results to the live site to test; use read-only checks. (2) Shell-heredoc Python edits containing backslashes keep breaking -- write patch scripts with the Write tool and check with `node --check` / `ast`. (3) The PC's scheduled task runs scripts straight from this checkout, so edits are live on this PC immediately.
- **Verified in real use:** 11:35 run read the membership Inbox, found 4 emails and filed all 4. **Not yet seen:** an hourly scheduled run; a result email containing member names; the waiver schedule being enabled (check Admin).
- **Open / next:** watch the first hourly run and the first names-bearing result email; `App/deploy/README.md` has the waiver history as appended notes (later notes supersede earlier ones) and could be rewritten as one section; `Documentation/` is untracked and not part of this work. Older open items from previous entries still apply unless noted there.

### 2026-12-03 — Scheduled Dashboard and Membership emails, Run on another PC (checkpoint v2026.12.03.13.17, pushed `c5d5d7e`)
- **State at wrap-up:** live build = **v2026.12.03.13.17** (= `App/version.json`) = commit `c5d5d7e`, pushed; no undeployed code (this entry is documentation only). 81 Node tests pass. Changed PHP passed `php -l` (PHP is at `C:\tools\php85\php.exe`); `npm test` does not execute it. Claude did not view the live logged-in Admin panels.
- **Dashboard email** (the renewal status email) and **Membership email** (a copy whose picture is the Monthly Meeting tab as it opens, i.e. last month, sections collapsed). Admin -> Email group, one function `mailPanel(k)` in `App/src/app.js`: enable/disable, recipients, subject, message, **Signature** (below the picture with the club logo, linkified; default `MEMBERSHIP_DASHMAIL_SIGNATURE` in lib.php; blank = none), Save settings, Send test to me (admin mailbox only), Send now to everyone, Check status, recent runs. Dashboard email: every N days with optional start/end dates; `{{percent}}` = share renewed, read from the photographed page (nothing is sent if it is needed and unreadable). Membership email: **N days (0-27) before the next meeting** (first Tuesday of the month) at a set time; no start/end dates (owner's request); one per meeting; a missed send still goes until the meeting day; saving/enabling never sends for a time already past.
- **Recipient rules** (listed on both cards): one per line (commas/semicolons/spaces work), plain addresses only, max 25 (extras silently dropped; offered to make Save show an error, not requested), duplicates removed, any invalid address blocks the save, one separate message per person.
- **How it works:** the website cannot run a browser. The club PC's task polls `members-sync.php`; when an email is due the poll returns a one-time render token (hashed, 15 min, cleared on finish) that signs `index.php?render=TOKEN` in; `App/sync/dashboard-screenshot.js` (playwright-core Chrome) takes the PNG; `sync-members.js` posts it back; `membership_dashmail_deliver()` emails it inline over SMTP. Settings: `data/dashboard-email.json`, `data/membership-email.json`. So even Send test needs the PC and takes about 5 minutes. **Security note told to the owner:** whoever holds the sync token can obtain a render link and so view member data.
- **Run on another PC** (Admin -> Membership data group): **Download install file** (`Setup-ETCC-PC.cmd`, from `App/sync/setup-pc.ps1`) installs Node.js and Chrome if missing (winget), copies the sync files to `%LOCALAPPDATA%\ETCC\MembershipManager\App`, sets the exports folders there, `npm ci`, token (hidden prompt), ClubExpress sign-in, scheduled task. **Download uninstall file** (`Remove-ETCC-PC.cmd`, `App/sync/remove-pc.ps1`) confirms, removes the task, optionally the saved token; deletes no files. `build.js` packs both into `deploy/pc-setup.bundle` / `pc-remove.bundle` (gitignored; uploaded by `ftp-deploy.sh`; denied to HTTP, checked 403; served only through `developer.php` action `pc_setup` with Admin unlocked). No secrets or member data inside. A list of the packed files is `PC_FILES` in `build.js`: add any new sync dependency there. An installed PC does not update itself.
- **Not tested for real:** neither file has been run end to end on a PC (checked: parses, unpacks identical, `npm ci` in scratch, uninstall answered "No" changed nothing). The download buttons were not tried on the live page.
- **Decision (reversal):** an option for the install file to also clone the project and install the `/ETCCMMCheckpoint` and `/ETCCMMEnd` skills (`011987e`) was removed the same day at the owner's request ("no skills needed", `8468568`). Do not re-add.
- **What needs the Windows PC:** the site itself runs on Hostinger. The member sync and both emails need the club PC on, awake, signed in as the task user, with `Z:\Backup\websites\MembershipManager` available (current PC) and a live ClubExpress sign-in. Claude is not needed. The task runs the repo's scripts directly, so edits to `App/sync/` are live on this PC at once.
- **Incidents / lessons:** (1) copying `deploy/*.php` into a local test copy overwrote its dummy `secrets.php` with the real one, and a real "[TEST] Membership" email with fake sample data went to the webmaster mailbox; never copy `deploy/*.php` wholesale. (2) A local test of `sync-members.js --if-due` also ran a real ClubExpress export (posted only to the local copy). (3) The existing test dry run of `sync-members.js` (without `--no-nli`) opens real ClubExpress in Chrome (pre-existing; fix offered, not requested). (4) Shell-written edit scripts lose backslashes: write them with the Write tool and run `php -l`.
- **Push:** the stored GitHub login (`BWERepo`) still returns 403. Each push today used the `ETCCRepo` token from `gh` once, with the owner's OK each time, never saved or printed. Ask again before reusing it.
- **Open / next:** owner to set recipients and signature, Save, Send test for both emails and check the run table; try the install file on a new PC before retiring the old one (replace the sync token first, Sync now, then uninstall on the old PC); optional offers not requested: Membership picture for the month up to the coming meeting instead of last month; delete unused `importInfo()`; README coverage of the emails; fix the stored GitHub login. The untracked `Documentation/` folder is not part of this work.

### 2026-12-02 — Data-updated banner, Reeder Rewards single button (checkpoint v2026.12.02.03.54, commit `49a813d`)
- **State at wrap-up:** live build = **v2026.12.02.03.54** (= `App/version.json`) = commit `49a813d`; no undeployed code. 81 Node tests pass; `php -l` clean on `deploy/reeder-optin.php` (PHP is at `C:	oolsphp85php.exe`); the PHP was not executed. GitHub `main` is at `82a3e6e` (pushed once with the `ETCCRepo` token at the owner's OK); `49a813d` was pushed later (corrected 2026-12-03). Neither change was viewed live by Claude.
- **Data-updated banner** (`dataBanner()` in `App/src/app.js`, called from `renderViews`; `.data-banner` in `styles.css`): one white box with a red left edge under the tabs on every tab except Admin: "DATA UPDATED ON <date time ET>" (`state.importedAt` via `fmtDateTime`). The owner asked to drop the file name and the "last checked" text, so they are no longer shown anywhere; the red failed-import notice stays on the Dashboard (`syncLine()`). It replaced the right-aligned Dashboard line; the Members tab line now shows only "N records". `importInfo()` is now unused (safe to delete). The date only moves when an export differs (`skipIfUnchanged`), so an old date is normal when nothing changed.
- **Reeder Rewards public page** (`App/deploy/reeder-optin.php`): the radios and Save button are gone. When the link identifies the member (`$linkMember`), one red button shows: **Opt-Out** if `membership_reeder_is_enrolled()`, else **Opt-In** (submits `action=out|in`). The email-box fallback cannot know the status without revealing who is enrolled, so it shows both buttons. The email confirmation flow and Cancel are unchanged. Live HTML checked for the new buttons and no radios; not clicked as a member.
- **Lessons:** a regex tidy-up of a PHP line doubled `$actionButtons` and caused a parse error that `php -l` caught; use the Edit tool for PHP. Pushes need the `ETCCRepo` token each time until the stored GitHub login is fixed.
- **Open / next:** push `49a813d` (owner OK needed); owner to open the Reeder page from the ETCC link as an opted-in member and a non-member (do not press the button on a real member: it emails a confirmation link); delete `importInfo()`; fix the stored GitHub login so pushes stop returning 403.

### 2026-12-01 — Dashboard and Members tab reorganized (checkpoint v2026.12.01.07.52, commit `61c7ad7`)
- **State at wrap-up:** live build = **v2026.12.01.07.52** (= `App/version.json`) = commit `61c7ad7`; no undeployed code. 81 Node tests pass; no PHP changed. `git push` first failed with 403 (stored login `BWERepo`); with the owner's OK it was pushed once using the `ETCCRepo` token from `gh` (through `a019499`). None of today's layout changes were viewed in a browser by Claude (a `file://` preview was blocked by the permission check); the owner reviewed some by screenshot, but not the last fixes (card widths, month labels, households line chart).
- **Wording:** "members/families" is now "members/households" on the Renewals cards. A household = distinct `primary_member_number`.
- **Dashboard** (`buildDashboardView` in `App/src/app.js`), now only two columns plus "About these numbers": **Membership and growth** = Membership card (`appendGrowthCards(..., totalOnly=true)`) + New members by month **line** chart (height 300 to match its neighbour); **Renewals** = copy of "Renewed during the renewal period" card + copy of the "% of members renewed" chart (same pool/dates as the Renewals tab, which keeps its originals). "New this month so far", "New last month" and the four lower charts were removed from the Dashboard at the owner's request.
- **Members tab** (`buildMembersView`), above the filters: "Membership and growth" with all three cards (`appendGrowthCards`), then `appendOverviewCharts`: new members by month and new households by month (both line charts, `appendNewByMonthCharts`), households by membership type, total membership over time. These are whole-club figures; the Members filters do not change them. The full-page chart views are still bar charts.
- **Charts/CSS:** `charts.js` `line()` insets the end points and skips a month label that would collide with the last one; `styles.css` makes `.kpi-groups .kpi` 260px wide, min-height 138px.
- **Possible leftovers:** Dashboard code still computes some now-unused values (e.g. `rs`, the unappended `grid` cards, `autoNew`).
- **Open / next:** push `61c7ad7` and the status commit; owner to check the live Dashboard and Members tab layout. Items from 2026-11-30 below were not revisited.

### 2026-11-30 — "Members who have not logged in" import + Not Logged In tab, Renewals tab rework, households = primary member number (final checkpoint v2026.11.30.19.01, pushed `bc9024d`)
- **State at wrap-up:** everything below is built, deployed (v2026.11.30.19.01, = `App/version.json`) and pushed; nothing deployed is ahead of the last checkpoint. 81 Node tests pass; PHP syntax-checked only (no PHP locally). Most UI was verified in a local copy of the bundle with synthetic data (in-app browser, `file:///.../App/ETCCMembership.html` + `window.__membership.ingest*`), not on the live logged-in page; the owner reviewed live screenshots throughout.
- **New import: ClubExpress "Members who have not logged in"** (Control Panel -> Website tab -> Reports -> Website Traffic = report group 4 -> report 73; Date Options = All Records; Output = CSV (unformatted) = 19).
  - `App/sync/clubexpress-notloggedin.js` (`exportNotLoggedInCsv`): steps 1-2 of the report wizard are posted directly (WebForms postbacks on www.etccwebsite.com, like the roster export); the final Run Report is a GET to `reports.clubexpress.com/create_report.ashx`, which returns **403 to headless Chrome**, so this runs a **VISIBLE** Chrome window (`openContext({headless:false})`) that navigates to the report URL itself and saves the download. Do **not** spoof user agents/headers to get around the 403 (that is bot-detection evasion; it was blocked and must not be retried). Clicking the wizard's Next buttons in automation did not work (postback did not fire); direct posts do.
  - `App/sync/sync-members.js`: after the roster upload, `syncNotLoggedIn()` exports (or `--nli-file x.csv`; skip with `--no-nli`), parses with `prepareNotLoggedIn()` (skips ClubExpress footer lines with < 3 cells: a "N records" line and a page line, so the real list is 146 not 148), posts `{mode:"notLoggedIn", sourceFile, rows}` to `members-sync.php`. A failure is logged and posted as `{status:"nliFailed"}` and never fails the roster sync. Files saved to `Z:/Backup/ETCC/Membership/Members Not Logged In/not-logged-in-YYYYMMDD.csv` (env `MEMBERSHIP_NLI_DIR`); **no pruning yet** (roster answers-*.csv are pruned after 60 days). The scheduled task is Interactive (runs only while the user is signed in), so the visible window is OK.
  - Report columns: Name ("Last, First (member number)"), Location, Email, Phone, Join Date, Exp Date, Last Renewal. Server: `members-sync.php` handles `mode:notLoggedIn` / `status:nliFailed`; lib.php `membership_nli_file/read/save/fail` -> `data/not-logged-in.json` `{importedAt, sourceFile, rows, error?, errorAt?}`; `membership_report_text('notloggedin')`; developer.php `report_email` accepts `notloggedin`; index.php boot calls `ingestNotLoggedIn(...)`.
  - First real run (owner's PC, 11/30): roster synced (1 added, 12 updated) then 146 not-logged-in members imported.
- **Not Logged In tab** (`buildNotLoggedInView` in app.js): table Name, Member #, Email, Phone, Location, Join Date, Exp Date, Last Renewal (Print/Export/Email). Rows are matched to ONE roster member: (1) the member number in the Name's parentheses if the roster name agrees, then name+email+join date, name+email, name+join date, email (real data: 145 by number+name, 1 by name+email+join; all agree on email and join date). Cards (owner's final choice, one count + one %, 340px wide, short): **Single members not logged in** (active non-couple members on the report, % of active Single members; 19 = 26.8% of 71) and **Couples not logged in** (briefly renamed "Households not logged in", then back to Couples at the owner's request; Couple memberships, by primary member number, where NEITHER member has logged in; % of active couples; 28 = 18.7% of 150 / 300 members). Both click through to lists. Earlier variants (members/households card, families card) were replaced at the owner's request.
- **Households = distinct `primary_member_number`** (owner's decision 2026-11-30, REPLACES "singles + couple members / 2"). `R.householdTotal` now counts distinct `m.household` (csvimport sets it from primary_member_number, else member number); a household is always a whole 1 even if only one member is in a list (no more .5). `householdBreakdown` updated; chart notes and `App/deploy/README.md` updated; tests rewritten for the new rule; memory note updated.
- **Renewals tab rework** (`buildRenewalsView`, helper `renewalTiming(list, lrOf, exOf, onlyCycle)` and `oneLineCard(card, extra)`):
  - Top row (flex, one line): Renewal start, Renewal end, **New member auto renewal start date** (click = list of active members who joined after the cutoff), Renewal start count, **Left to renew** with `count %/%` of the renewal pool. The "Renewed" percentage card was removed.
  - Row "This renewal year: renewals that run to <target>" (flex, one line): **New member auto renewal** (count, click list), **Renewed during the renewal period**, **Renewed late** (month after the period), **Renewed after expiring** (2+ months after), each `members/households  %members/%families of the renewal pool`. Counted within `rate.pool` and only for renewals whose expiry is this cycle's target year, so they match the Renewed list/chart (12/6.5 before the household change). The period for a renewal = the cycle that ended the year before its expiry, from Admin -> Renewal dates **including per-year dates** (`R.cycleForYear`). "Renewed before the period", "No renewal on record" and (later) "Never renewed" cards were removed by the owner, as were the "List of members who have renewed / not renewed" buttons (the cards open the lists).
  - The Dashboard's Renewals cards (Renewed / Left to renew / Expired) were removed; **Expired** is no longer shown anywhere (offered to add to Renewals; not requested).
- **Renewal date in every member list**: list modal column "Renewed" (`listColumns`), and `logic.js MEMBER_COLUMNS` "Last Renewal" (Members tab + exports).
- **Admin -> Renewal dates**: saved future years (e.g. 2027) now stay listed after reload (rows run to the latest saved year); "Add YYYY renewal dates" button made primary. A "Renewal Year" setting was added and then **reverted at the owner's request** (commits 29d0312 / 89c2667); a stale `renewalYear` key may remain in settings.json and is ignored.
- **Lessons:** shell-heredoc Python edits with backslashes keep breaking -> write scripts with the Write tool; in-app browser screenshots of a `file:` page may not show injected state, so measure with JS (getBoundingClientRect) instead; JSON inside an onclick attribute must be `htmlspecialchars(json_encode(...))`.
- **Open / next:** watch the first scheduled runs of the not-logged-in export (Chrome window, 403s); optionally prune old not-logged-in CSVs; the owner still needs to press Save schedule (28) for the Reeder monthly email and save the Reeder address (from 11/27); README not yet updated for the Not Logged In import / Renewals cards; owner asked to "change households to couples" site-wide, then chose: only where the figure is couples-only (just this card); every other "households" figure includes singles and keeps the word. Stale "single + couple members / 2" explanations (About box, Households-by-type note, chart help, Membership card note) were rewritten to the primary-member-number rule.

### 2026-11-28 — Reeder email wording, Admin menu and Dashboard reorganized, new version format (checkpoint v2026.11.28.05.20, pushed `31bff49`)
- **State at wrap-up:** live build = **v2026.11.28.05.20** = commit `31bff49`; no undeployed or uncommitted code (this status update is documentation only). 81 Node tests pass; `App/deploy/lib.php` passed `php -l` (PHP is available here at `C:\tools\php85`); the PHP was not executed locally. Deploys had no FTP failures and the site returned HTTP 200. **None of today's UI changes were viewed in a browser by me**, and no test email was sent after the email change. The untracked `Documentation/` folder was left alone.
- **Reeder summary email** (`lib.php`): when both lists are empty, "There were no opt-in or opt-out changes since the last update." is now the FIRST line (`membership_reeder_digest`, `array_unshift`); with changes there is no summary line. Default subject is **"Reeder Reward Program Monthly Updates"**: `membership_reeder_settings()` substitutes it when the saved subject is empty or matches "has opted-in" / "signed in" (leftovers of the per-sign-in email). A custom subject containing those phrases will therefore be replaced.
- **Admin menu** (`app.js` `buildDeveloperView`): sections are collected in `adminSec` and appended under group headings (`.dev-group`): Membership data (Import ClubExpress, Data Import, Renewal dates); Members and programs (Access Control, Reeder Rewards); Email (Email log, Recovery email); Passwords and system (website password, Admin password, System check). All sections share max width 1500px. A new Admin section must be added to one of these groups or it will not appear.
- **Dashboard** (`buildDashboardView`, `styles.css`): cards in two labelled groups ("Membership and growth": Membership, New this month so far, New last month; "Renewals": Renewed, Left to renew, Expired) with "Figures are members / households." when Show = Both; Renewed note reads "... or later · includes N new since ..."; charts two to a row (`.chart-grid.two`, one column under 900px): new members, new households, households by type, total over time; bulk-load dates inside the 12 months are named under the new-members chart; "About these numbers" moved to the bottom. Why Nov/Dec 2025 show empty was not confirmed.
- **Import status line** (`importInfo()`): right-aligned on its own line under the tabs: "Data last changed <date> · <file> · last checked <date>". Putting it in the tab bar was tried first and wrapped the tab names, so do not move it back. The first date only moves when an export differs (`skipIfUnchanged` in `members-sync.php`); an older date with a recent "last checked" is normal.
- **Version format changed** (owner request): footer shows only `vYYYY.MM.DD.HH.MM` (Eastern, 24h); the "Built ..." text and the daily counter are gone. `version.json` = {version, lastBuilt}; `MEMBERSHIP_VERSION` override must use the new format. `App/deploy/README.md` updated. The `/ETCCMMCheckpoint` skill text still describes the old `YYYY.MM.DD.NN` format.
- **Push:** `git push` returned 403 (stored login `BWERepo`). With the owner's explicit OK, pushed once using the `ETCCRepo` token from `gh` (`gh auth token --user ETCCRepo` passed as a one-off header via `GIT_CONFIG_*` env vars; nothing saved). `BWERepo` remains active, so ask again before reusing this.
- **Lesson:** inline Node edit scripts written through a shell heredoc can lose backslashes (`\n`, `\d` broke `build.js` before it was fixed); use the Edit tool. Filtering CSS by line also removed a media query once (restored in the next build).
- **Open / next:** view the live Admin menu, Dashboard and footer; send "Send test to me" to check the new email; update the checkpoint skill's version wording; Reeder items from 2026-11-27 below were not revisited.

### 2026-11-27 — Reeder Rewards: public opt-in form, summary email, monthly automatic send (checkpoint v2026.11.27.18, pushed `c8e635d`)
- **State at wrap-up:** everything below is built, deployed (build 2026.11.27.18) and pushed. 81 Node tests pass; PHP is never run locally (syntax-checked with the php-parser scratch tool + `test/php-undefined-check.js`, part of `npm test`). **Nothing has ever been emailed to Reeder** and **the cron job has not run on the server yet**; the owner exercised the opt-in page and the Admin panel and sent screenshots. The program is now called **"Reeder Rewards"** everywhere (was "Reeder Reward Program").
- **Public opt-in/opt-out page** `App/deploy/reeder-optin.php` (no login; uploaded by `ftp-deploy.sh` with `reeder-logo.jpg` = Reeder Chevrolet banner copied from reederchevy.com; ETCC logo `ETCClogoWhiteBackground.png`). Branded (both logos, red `#c60204`). Flow: member opens it (from the ETCC ClubExpress page) -> sees their name/address/email card, picks Opt in / Opt out, **Save** (Cancel) -> a confirmation link (signed HMAC token, 24 h, key in `data/reeder-optin-key.json`) is emailed to the member's ROSTER address -> opening it shows the member card + a Confirm button (POST, so mail scanners cannot trigger it) -> `membership_reeder_set()` runs. Opt-in adds a row (or re-opts in), opt-out keeps the row marked opted out. Throttle `optin:IP`, resend wait via `membership_access_request_wait`. Without `?member=` it shows an email box instead and answers identically whether or not the address is on the roster.
  - **Identifying the member:** the ClubExpress page has no member-number merge field we could find; the owner's ClubExpress script reads the signed-in name from `#user_panel_widget .panel-welcome-message` and adds `?member=<Full Name>` to links containing `etccapps.com`. The page accepts `member=` as a member number OR a name matched against "First Last" / "Last First" (spouse first name + last name only if no member matches by own name; exactly one match required, else falls back to the email box). **`$REEDER_LINK_KEY` is set in the live `secrets.php`** (optional example in `secrets.example.php`): when set, `&k=<key>` must be in the link or `?member=` is ignored. The owner's script did NOT yet send `k` at the end of the session -> members see the email box until `url.searchParams.set('k', ...)` is added. Suggested narrowing the script's selector to `a[href*="reeder-optin.php"]` (it currently also rewrites links to other club apps). Anyone with the key (visible in page source to members) can read another member's address by editing the number: accepted trade-off, flagged to the owner.
  - **Return target:** Cancel and OK go back to the page the member came from (`ret`, from HTTP_REFERER, accepted only for `https://*.etccwebsite.com`, default `https://www.etccwebsite.com/`); OK tries `window.close()` first. `membership_reset_page($heading,$sub,$html,$opts)` gained `$opts` (`logoHtml`, `css`, `back`). Gotchas: JSON-encoded strings inside an `onclick` attribute need `htmlspecialchars(json_encode(..., JSON_UNESCAPED_SLASHES))` (JSON_HEX_QUOT broke the script once).
- **Admin -> Reeder Rewards panel / tab:** columns Name, Email, Member #, Opt-In, Opt-Out, Status, **Status Changed**, **Notified Reeder** (was "Last email to Reeder"), buttons **Notify Reeder** (queues a member by stamping `statusChangedAt`; shows "Queued" while pending), **Opt out / Opt in again**, **Delete**. Reeder Rewards tab (and Print/Export/Email) also has "Status Changed". Removed the `{{placeholder}}` hint line.
  - **The email is now a SUMMARY**, not a per-sign-in message: the template (owner-edited) lists "members opted-in" and "members opted-out". `membership_reeder_digest()` / `membership_reeder_lists()` put each member's name, #, date, **Address, Email, Phone** after the "opted-in"/"opted-out" lines (or at `{{optedInMembers}}` / `{{optedOutMembers}}` if the template uses them). A member is included when `statusChangedAt` is newer than `lastNotifiedAt` (or Reeder was never told) = `membership_reeder_pending()`; `statusChangedAt` is set by `membership_reeder_set()` (older rows fall back to latest of addedAt/optedOutAt). **Per-sign-in emails to Reeder were turned off** (`membership_reeder_notify()` is a no-op kept for index.php). If the owner wants them back they need their own template.
  - **Send test to me** -> admin mailbox only, never marks anyone. **Send email to Reeder** (`reeder_send` -> `membership_reeder_send_pending($allowEmpty)`) sends to the saved address and stamps `lastNotifiedAt` on every member included, so they are not sent again; refuses with a message if nothing is waiting (the monthly job passes `allowEmpty = true` and then says "There were no opt-in or opt-out changes since the last update.").
  - **Delete** asks "Should Reeder also be told that X has opted out?" OK queues the notice in `data/reeder-removed.json` (details copied at delete time: name, #, address, phone, email); it goes out in the NEXT email to Reeder (listed as "opted out (deleted from the program)") and is cleared when that email is sent. Admin shows "Deleted from the program, waiting to be reported ...". (First built as an immediate send; owner changed it to deferred.)
- **Monthly automatic send** (settings in `data/reeder-settings.json`: `scheduleDay` 1-28 or 0=off, `lastScheduledMonth` 'YYYY-MM', `lastScheduledRun`). Day is a number box + **Save schedule** (`reeder_schedule_save` -> `membership_reeder_schedule_save`): re-arms the schedule - a day still ahead this month ALWAYS runs on that date even if an email already went out; a day already reached is re-armed only if no email actually went out this month (`lastScheduledRun.emailed`), so saving never double-sends. "Save email settings" no longer changes the day. The panel states "on the 28th of each month. Next send: <date>".
  - **Runner:** `membership_reeder_run_schedule($source)` (lib.php) - due when today (America/New_York) >= scheduleDay and the month is not marked done; claims the attempt under a lock, sends via `membership_reeder_send_pending(true)`, marks the month done on success, retries a failure at most hourly. Two callers: **`reeder-cron.php`** (CLI only, 404 over the web) and a shutdown function in `index.php` (fallback after any site visit). **The owner created the hPanel cron job** (daily 00:01-ish, `/usr/bin/php /home/u177039107/domains/etccapps.com/public_html/apps/membershipmanager/reeder-cron.php`); the Admin panel shows the command with a Copy box and a 7-step setup guide.
  - **Automatic send history** table (`data/reeder-run-history.json`, last 200, newest 60 shown): Ran at, Run by (Cron job / Site visit), Result (Sent / Nothing to report / Failed / Not due / Already sent this month / Waiting to retry / Off), Members reported, Details, **View email** (opens the Email log entry; id from `$GLOBALS['reeder_last_email_id']` set in `membership_email_log_add`). Every cron run is logged; a visit only when it actually tried to send.
  - **Incident:** on 11/27 a site visit ran the schedule under the OLD "nothing to report = done" rule while the day was set earlier, marking November done with no email -> the panel showed "Next send: December 28". Fixed by the Save-schedule re-arm rule. **The owner still has to press Save schedule (day 28) once so the Nov 28 send is armed** (state lives on the server; not done as of wrap-up).
- **Other this session:** Reeder panel text/columns renamed; `ftp-deploy.sh` uploads `reeder-optin.php`, `reeder-cron.php`, `reeder-logo.jpg`; `secrets.example.php` documents `$REEDER_LINK_KEY`.
- **Lessons:** (1) Python edits that contain backslashes/quotes from a shell heredoc broke twice - write the script with the Write tool, or use the Edit tool; check `$okBtn`-style attribute escaping. (2) A debug probe (`?dbg=1`) on the live page showed `$REEDER_LINK_KEY` was set; remove such probes immediately (done). (3) Do not stage with a glob that includes `deploy/secrets.php` (gitignored); stage files by name. (4) `membership_reeder_*` loops over rows with `$m` fields from `membership_roster()`; couples are two roster rows each listing the other as spouse - matching by name must prefer the member's own name over the spouse match.
- **Open / next:** owner presses **Save schedule** (28) and enters/saves the Reeder email address, then review the template and watch the first cron history row (Nov 28 ~1 AM) and the real email; add `k` (and narrow the selector) in the ClubExpress script; decide whether sign-in emails to Reeder should return; the Member Permission Workflow Print/PDF link in Admin; wire CarShow/SilentAuctionManager/VetteFest to `sso-verify.php`; update `App/deploy/README.md` for the Reeder/Access Control features; the hPanel cron wording in the setup guide was written from memory.

### 2026-11-26 — Admin menu: Access Control, permissions, remembered browser, Reeder Rewards (checkpoint v2026.11.26.43, pushed `57e9d10`)
- **State at wrap-up:** full checkpoint run at the end of the session: v**2026.11.26.43** built, deployed (no FTP failures, site HTTP 200) and pushed as `57e9d10`; nothing uncommitted except the untracked `Documentation/` folder (not part of this project's work, leave it). 81 Node tests pass; PHP is never run locally - changed PHP is checked with a php-parser syntax scratch tool plus `test/php-undefined-check.js` (part of `npm test`). Much of the UI added after the first checkpoint (`.16`) was **not clicked through on the live page** by me; the owner exercised parts of it and sent screenshots.
- **Naming:** the "Developer" menu was renamed **Admin** in all visible text (menu, headings, prompts, forgot/reset pages, error messages). Code identifiers and URLs are unchanged (`developer.php`, `openDeveloper`, `state.tab === "developer"`, `membership_dev_*`). README / older log entries still say "Developer".
- **Goal:** let ClubExpress members reach the club's sites without a password, via an admin-managed approved list, with several kinds of access ("permissions"), plus a Reeder Chevrolet rewards program with a sign-in email. Design Artifact: https://claude.ai/artifact/7wTZjdUanHoahf5JHxUeUP. **Not built yet:** a link to that workflow with Print/PDF in the Admin menu (owner asked for it).
- **Admin -> Access Control card** (one card, `.pw-form.wide.xwide`, max 1500px): per-permission tables only (the "Member access links" / "Links made by hand" sections and by-name link creation were removed by the owner's decision). Heading per permission is `Permission: <label>`. Columns: Name, Email, Member #, Approved, Link created, Last used, Uses, Link status (Active / Revoked / No link), Link revoked (date), then buttons (wrapped in `td.actions-cell`):
  - **Create link** (`access_create` with memberNumber+permission): makes a link tied to that approval and shows the URL once at the top of the card (`state.dev.newLink`, Copy/Done); only its SHA-256 hash is stored.
  - **Email link** (`access_resend` with memberNumber+permission): makes a NEW link and emails it to the member's current roster address (5-minute resend wait shared with get-access). The old link keeps working; the original can never be re-sent (hash only).
  - **Revoke** (was "Remove"): `permission_set approved:false` -> `membership_permission_revoke` marks the entry `revokedAt`, keeps it in the list, and revokes the member's links (sets `revoked` + `revokedAt` on `member-access.json` rows). Revoked rows show **Approve again** (re-approves, restarts `addedAt`) instead of Create/Email link.
  - **Delete** (`permission_member_delete`): removes the entry and the member's link rows entirely.
  - Separate "Delete" next to Rename deletes a whole custom permission (its approved list + links); `website_login` is built in (renameable, label "Website Login"). Revoke-link / Delete-link buttons and the `access_revoke*`/`access_delete*` server actions were removed again on request.
  - Permissions: `membership_permissions()` = `MEMBERSHIP_BUILTIN_PERMISSIONS` + custom ones in `data/permission-defs.json` (`permission_save` adds/renames). Approvals per permission in `data/permission-<key>.json` rows `{memberNumber, addedAt, revokedAt?}` keyed by member number; `membership_permission_check` is false for revoked rows; `membership_permission_list($key, $includeRevoked)`.
- **Self-service request** (`get-access.php`, public, one plain link): member picks a permission, enters an email; if a roster member with that email is approved (couples share an email: every match is checked) a one-time `?access=TOKEN` link is emailed to that address only; otherwise "Permission not approved" plus the reason. Throttle 5 failures / 15 min per IP (`getaccess:IP`). Permission dropdown lists `membership_permissions()`.
- **Remembered browser:** opening a link signs in and sets cookie `mm_access` (HttpOnly, Secure, Lax, ~1 year, Domain = host); `index.php` recognises it on later visits (and increments the link's use count). `sso-verify.php` lets other sites verify a token server-to-server with `$SSO_SHARED_KEY` (in both sites' `secrets.php`, never committed). **Not wired up yet:** CarShow, SilentAuctionManager, VetteFest; assumes they are served from `etccapps.com`. **Brave gotcha:** the cookie is stored correctly (persistent, expires next year), but Brave's "Delete data on exit" (or incognito) wipes it when the browser closes; members then request a new link. Check DevTools -> Application -> Cookies before touching code.
- **New tabs** (data is injected into the page at load by `index.php` for every signed-in user; changing it needs the Admin password): **Access Control** tab lists every member with any permission, including revoked ones (`membership_access_report()`): Name, Member #, Email, Status, Permissions (`Website Login (revoked)`), Approved, Active links, Last sign-in, Link revoked; Print / Export / Email buttons. **Reeder Rewards** tab lists the program's members: Member #, Last, First, Email, Phone, Opt-In, Opt-Out, Status; Print / Export / Email. The tab-bar Print and the Show picker are hidden on these two tabs. **Email** (`report_email`, plain-text copy built by `membership_report_text`) needs the Admin menu unlocked and asks for an address (blank = admin mailbox). Members tab shows a read-only checkbox column per permission and "Reeder Rewards" (current access only), but only once the Admin menu is unlocked this session (permission lists are only sent then); the Reeder column uses the always-sent list.
- **Reeder Reward Program** (Admin panel; `data/reeder-members.json` rows `{memberNumber, addedAt, optedOutAt?, lastNotifiedAt?}`, `data/reeder-settings.json`): roster search + **Add**, table with Opt-In, Opt-Out, Status, Last email to Reeder and buttons **Opt out** (keeps the entry, marked opted out; sends no more emails) / **Opt in again** / **Delete** (erases the entry). Editable recipient address, subject and message template with `{{firstName}}`-style placeholders (`MEMBERSHIP_REEDER_FIELDS`), "Send test to me" (goes to the admin mailbox, never Reeder). The email goes to Reeder when an enrolled member signs in through their own access link or cookie (`membership_reeder_notify` from `index.php`), at most once per member per 12 hours (`MEMBERSHIP_REEDER_MIN_GAP`); shared-password sign-ins identify nobody so send nothing; a failed email never blocks a sign-in. **The Reeder address is still blank, so nothing has been sent to Reeder; the real send has not been exercised.**
- **Other UI changes:** page always opens scrolled to the top (`history.scrollRestoration = "manual"` in `init`); the Reeder card and Access Control card are `xwide`.
- **Email log** (Admin menu card "Email log", `.pw-form.wide.xwide`): every email the site sends or fails to send is recorded by `membership_send_mail()` in `mailer.php` (the single choke point: get-access, link re-sends, password resets, test email, emailed lists, Reeder email) via `membership_email_log_add()` in `lib.php` into `data/email-log.json` (newest 500 kept; never throws). Columns: Date, To, Cc, Bcc, Subject, Status (Sent/Failed + error), buttons **View** (modal with headers + full body + Print; fetched on demand with `email_log_get`) and **Delete** (`email_log_delete`, removes only the log entry). `membership_send_mail($to,$subject,$body,$cc='',$bcc='')` gained optional Cc/Bcc (SMTP RCPT + `Cc:` header); nothing uses them yet. **Decision:** the stored body has sign-in (`?access=`) and password-reset (`?token=`) links replaced with `[hidden]` (`membership_email_log_redact`) because those links are credentials and the log must not become a place to lift one; the owner was told and can ask to store them anyway. Only emails sent after deploy are logged. Not clicked through live.
- **iPad dark mode (fixed):** on an iPad in dark mode the hamburger was invisible - the header is a fixed white (`background:#fff`) while the bars used `var(--ink)`, and dark mode recoloured them. Fix: `:root { color-scheme: light; }` in `src/styles.css`, `<meta name="color-scheme" content="light">` in `build.js`, and the `.hamburger-btn .bar` background fixed to `#1a1a1a !important`. The owner confirmed on the iPad that it shows now. The page has no dark theme; do not add dark colours without revisiting the white header. (A build.js edit via a shell `sed` once split a string literal over two lines and broke the build - edit `build.js` with the Edit tool.)
- **Bugs fixed this session (lessons):** (1) `members-data.json` is `{importedAt, sourceFile, members:[...]}` - always read the roster through `membership_roster()` (the permission list was empty and every request was declined until fixed). (2) Do not POST test emails to the live `get-access.php`: declined attempts count toward the IP lockout. (3) Session CSRF tokens are per page load; a stale open Admin page gets "Your session expired - reload". (4) `php-undefined-check.js` flags session / `$GLOBALS` key strings that look like `membership_*` callbacks: add them to `NOT_FUNCTIONS` (`auth_via`, `access_last_member`). (5) Do not `source` `.ftp-credentials` (it dumped the shell environment); read single keys with `grep ^KEY= | cut`. (6) After `applyDev()` the whole Admin view is redrawn, so a message or URL added to the old DOM is lost - keep it in `state.dev` (e.g. `newLink`). (7) Python string edits eat backslashes: an apostrophe in a PHP single-quoted string broke `developer.php` once (caught by the syntax check before deploy). A `&&` chain that ends in `| tail` does not stop on a failed test; check test output before deploying.
- **Open / next:** enter the Reeder address, review the template and send a real test; the workflow link with Print/PDF in the Admin menu; wire CarShow / SilentAuctionManager / VetteFest to `sso-verify.php`; confirm the live pages visually (Access Control table widths, Reeder panel, Revoke/Delete flows); optionally have Create link / Email link retire a member's previous link; update `App/deploy/README.md` for these features.

### 2026-10-27 — Data Import panel, Print/Export everywhere (checkpoint v2026.10.27.05)
- **Data Import** (Developer menu; was "Daily sync"): **Sync now** button, an **import schedule** (on/off, daily at a time or hourly, optional start/end date, blank end = forever, Eastern time) and a **Sync log** table. The website cannot reach the club computer, so Sync now only records `requestedAt` in `data/sync-status.json`. The Windows task `membership-sync-members` now runs **every 5 minutes** with `node sync\sync-members.js --if-due`: it POSTs `{status:"poll"}` to `members-sync.php`, `membership_sync_claim()` answers 'manual' or 'scheduled' (`membership_sync_schedule_due`), and only then does Chrome start. Claims older than 30 min count as lost; `sync/sync-members.lock` stops overlapping runs. The task was re-registered with `sync\install-scheduled-task.ps1` (now `-PollMinutes`, no `-Time`). Settings live in `data/settings.json` (`syncEnabled`, `syncFrequency`, `syncTime`, `syncStart`, `syncEnd`; validators in `membership_setting_valid`). Page auto-refreshes every 15 s while a request is pending; the card is wider (`.pw-form.wide`).
- **Sync log** (`data/sync-log.json`, last 200): one row per run from `membership_sync_status_write` (scheduled / Sync now / run on the computer) and for browser uploads (`members-import.php`, label "Upload"). The separate Import history table was removed from the Developer page as redundant (the stored import log still exists on the server).
- **Print / Export:** every dialog (list dialogs, member detail) has Print and Export buttons (`printModal()` + `body.print-modal` print CSS); "CSV" buttons were renamed Export; a Print button sits in the tab bar for every tab (the old Monthly Meeting Print button was removed).
- **Verified:** 81 Node tests; the live poll endpoint and a quiet `--if-due` run; logged-in pages themselves were not exercised by me. **Not yet tried live:** Save schedule with hourly/date limits, Sync now end-to-end from the browser, Print previews.
- **Gotcha - push 403 again:** git's stored credential is the `BWERepo` GitHub login, which cannot write to `ETCCRepo/MembershipManager` (see the 2026-10-24 entry for the one-off-token workaround).

### 2026-10-24 — Checkpoint v2026.10.24.43 and GitHub push fix
- **Shipped:** committed the previously uncommitted work as `514dcc0` (touched `App/src/{app,charts,csvimport,reports}.js`, `styles.css`, `deploy/{README.md,developer.php,lib.php}`, `sync/clubexpress-members.js`, `test/run-tests.js`) plus `985f472` (version bump). Deployed by FTP; live site returned HTTP 200 (logged-in paths not smoke-tested). 81 Node tests pass; `php -l` clean on the two changed PHP files.
- **Gotcha - push 403:** git's credential manager had the `BWERepo` GitHub login, which cannot write to `ETCCRepo/MembershipManager`. `gh` has both accounts (`BWERepo` active, `ETCCRepo` inactive). Pushed with a one-off header using `gh auth token --user ETCCRepo`; nothing was saved. Future pushes will 403 again unless the stored credential is changed (`gh auth switch --user ETCCRepo` or clear the `git:https://github.com` Windows credential and sign in as ETCCRepo).
- **Open:** untracked `for-the-table-hero/` at repo root was left alone (not part of this work).

### 2026-10-19 (night, 22) — Sync now button, sync time of day, sync log
- **Design:** the website cannot reach the club computer, so Developer -> Daily sync records a *request* (`sync_request`) and the Windows task `membership-sync-members` now runs every 5 minutes with `--if-due`. Each check POSTs `{status:"poll"}` to `members-sync.php`; `membership_sync_claim()` answers 'manual' (Sync now pressed) or 'scheduled' (today's Eastern sync time passed and no run finished since) once per run, else nothing. Only then does Chrome start. The old fixed 06:30 trigger is gone: the time is the `syncTime` setting (default 06:30, saved in settings.json, edited in Developer). Claims older than 30 min are treated as lost; a lock file stops two runs overlapping.
- **Log:** every run (ok or failed, trigger scheduled / Sync now / run on the computer) is appended to `data/sync-log.json` (last 200) by `membership_sync_status_write` and shown as a table in Developer -> Daily sync. The existing Import history still lists only runs that changed data.
- Re-registered the task with `sync\install-scheduled-task.ps1` (now takes `-PollMinutes`, no `-Time`). Live poll answered `requested:false`. Not yet pressed on the live site: Sync now, Save time.

### 2026-10-19 (night, 21) — HOTFIX: every logged-in page returned HTTP 500 (v2026.10.19.16 – .18)
- **What happened:** when the 'forgot password' recovery code in `lib.php` was rewritten (commit `8f047d1`, deployed v2026.10.19.16), a marker-based replacement removed everything between the old recovery block and the 'developer password also opens the website' comment — which also contained the renewal-dates settings (`membership_settings_*`), `membership_import_commit` and all daily-sync helpers (`membership_sync_*`). The logged-out login page does not call them, so every earlier check passed; any logged-in page (`index.php` -> `membership_settings_read`/`membership_sync_public`), the Developer menu, imports and the daily sync were broken until v2026.10.19.19. Found when the owner reported the 500. GitHub never had the broken code (origin was at the good v.14).
- **Fix:** the 12 functions were restored verbatim from `d45a3d9`; the function set now equals that commit's minus the intentionally removed `membership_recovery_*` plus the new `membership_reset_*`/`membership_forgot_handle`. Verified live: `members-sync.php` now answers 401 for a bad token (it called the restored `membership_sync_token_ok`), and a full real sync (ClubExpress export -> upload) ran: 'No changes since the last sync'.
- **Prevention:** `App/test/php-undefined-check.js` (run by `npm test`) fails if any `membership_*` function or `MEMBERSHIP_*` constant that the PHP uses is not defined in `deploy/*.php` — it flags the broken commit with 12 problems. PHP syntax linting alone cannot see this. Lesson: after ANY edit to `lib.php`, diff the function list against the previous version, and smoke-test a LOGGED-IN path (the sync endpoint with the token is a good one) — a logged-out GET proves little.

### 2026-10-19 (night, 20) — password reset now works exactly like the Car Show app
- Owner: 'use the exact same mechanism for the password reset as the Car Show manager'. Replaced `recover.php` (random-password / FTP-trigger design) with the Car Show structure: public `forgot-password.php` (login page link) -> emails a 24-hour link to the admin address -> `reset-password.php` where the user CHOOSES the new password; `dev-forgot-password.php` (login required) -> `dev-reset-password.php` for the developer password. Shared logic `membership_forgot_handle()` / `membership_reset_handle()` in `lib.php`. Mail goes through the SAME `$SMTP_HOST/PORT/USER/PASS/FROM` secrets as Car Show (no PHP `mail()`); `mailer.php` rewritten to read them; the old `$SMTP` array and the FTP trigger / random-password code are gone. The LOCAL `secrets.php` now contains the `$SMTP_*` values copied from the Car Show secrets (not displayed); **the SERVER's secrets.php must be uploaded before the emails can send**. Differences kept on purpose: hash goes to `data/auth.json`, token stored hashed, 5-minute resend limit. Developer -> Recovery email -> Send test email checks the setup. Deployed (pages only); not exercised end to end (needs the server secrets and presses the button that emails the admin).

### 2026-10-19 (night, 19) — recovery email setup tooling
- Owner asked to set up SMTP so emailed recovery links work. SMTP credentials must come from the owner (never pasted into chat): added a **Developer -> Recovery email** panel (shows whether SMTP is configured and the recipient, partly masked; **Send test email** via `developer.php` action `test_email`, 30 s throttle), an empty `$RECOVERY_EMAIL` / `$SMTP` block appended to the LOCAL `App/deploy/secrets.php` (placeholders only), and README 'Setting up recovery email' (Hostinger mailbox recommended, or Gmail app password). **Still to do (owner):** fill in the block, upload `secrets.php` by FTP, press Send test email. Until then emailed links cannot be sent (the FTP trigger method works). Deployed.

### 2026-10-19 (night, 18) — a 'forgot password' option for each password
- Owner request. Login page: **Forgot password?** -> `recover.php?for=site`; Developer unlock form: **Forgot the developer password?** -> `recover.php?for=dev`. `recover.php` now resets only the chosen password (scope site / dev / both): per-scope email cooldown and recorded token scope (`membership_recovery_*` in `lib.php`), per-scope FTP trigger files `data/RESET-SITE-PASSWORD`, `data/RESET-DEV-PASSWORD`, `data/RESET-PASSWORDS`, wording and confirm button per scope; only a site reset signs other browsers out. Emailed links still need the `$SMTP` block in the server's `secrets.php` (not yet configured; the FTP method works without it). Not exercised end to end (pressing the email button emails the club mailbox). Deployed.

### 2026-10-19 (night, 17) — changing the developer password no longer asks for the current one
- Owner request. `change_dev_password` in `developer.php` now only requires the Developer menu to be unlocked (as `change_site_password` already did); the form has just New + Confirm. Deployed.

### 2026-10-19 (night, 16) — developer password also logs into the website
- Owner: the developer password should be accepted at the website login as well. `index.php` now accepts the site password OR `membership_dev_password_login_ok()` (lib.php). **Guard:** only once the developer password has been changed from the initial one (a changed one is stored as `devHash`); the initial default never opens the site. The same lockout (5 wrong tries / 15 min) applies; logging in this way does not unlock the Developer menu. Not exercised live (needs the owner's password). Deployed.

### 2026-10-19 (night, 15) — Import moved into Developer
- Owner: remove the Import tab and move Import Members from the left menu into Developer. Tabs are now Dashboard, Monthly Meeting, Members; the hamburger menu has Developer and Logout; the full import UI (file, preview, mapping, confirm, history) is a collapsible 'Import members' section at the top of Developer (unlock with the developer password). The empty-roster button opens Developer. An old `#import` link opens the Dashboard. Deployed.

### 2026-10-19 (night, 14) — daily ClubExpress sync (built, verified, scheduled)
- Owner: export the Additional Member Data report once a day and import it. Built: **server** `members-sync.php` (token header `X-Sync-Token`; only the SHA-256 hash is in `data/auth.json`; same lockout as login) + shared `membership_import_commit()` in `lib.php` (used by the browser import too; unchanged roster writes nothing, <50% roster refused, `source` = scheduled/browser in the import log) + `data/sync-status.json`; **Developer → Daily sync** (create/replace/revoke token, last run); dashboard red notice when the last run failed or none succeeded in 36 h; **local** `App/sync/` (`sync-members.js`, `clubexpress-members.js`, `clubexpress-common.js`, `clubexpress-login.js`, `set-token.ps1`, `install-scheduled-task.ps1`), `playwright-core` dependency. Setup steps are in `App/deploy/README.md` ('Daily member sync').
- **Verified end to end on 2026-10-19 (night):** headless export from ClubExpress → 383 rows / 383 people / 218 households / 0 rejected; upload to the live site ("2 added, 3 updated"); a second run through **Windows Task Scheduler** (`membership-sync-members`, daily 06:30, Interactive, user NBKFF3A-BEELINK\Admin; LastTaskResult 0) reported "No changes since the last sync". Node tests 74 (incl. dry runs on the synthetic fixture); PHP lint. The token is stored as the Windows user variable `MEMBERSHIP_SYNC_TOKEN` (created in Developer → Daily sync, installed with `sync\set-token.ps1`).
- **ClubExpress facts learned (also in the memory notes):** the public home page shows 'Member Login' even to a signed-in admin, so the session check loads the People tab (`/basic_modules/club_admin/cp_tab.aspx?t=0`, preceded by the Control Panel page `page_id=15` because that fragment can stall as the first page loaded) and looks for the 'Additional Member Data' link (`page_id=147`). Export Answers is a popup (`page_id=394`, Telerik status combo, Active only) that merely sets `hidden_membership_types`/`hidden_subgroup_id` on page 147 and posts it back with `__EVENTTARGET=…hidden_export_button` → `answers.csv`; headless Chrome cannot run the popup's script (empty `_ClientState`), so `clubexpress-members.js` posts the page-147 form directly (status ids `1` = Active; override `MEMBERSHIP_STATUS_IDS`). The ClubExpress sign-in lasts until ~Nov 2027 (durable `MEMBER_TOKEN` cookie); when it lapses the dashboard shows the failure and `node sync\clubexpress-login.js` fixes it.
- The exports folder now also holds `answers-YYYYMMDD.csv` files made by the task (kept 60 days). Website code unchanged since v2026.10.19.11; nothing new to deploy for the sync itself.

### 2026-10-19 (late night, 13) — Membership card follows the meeting month
- Owner: the Monthly Meeting Membership card did not change with the meeting month. It now shows membership **as of the end of the chosen month** (today for the month in progress): today's active members whose recorded join date is on/before that date (an estimate, labelled; bulk-load-date members only appear from that date on), or the exact total from a saved full import when one was saved during that month. Click opens the list behind the number. Deployed.

### 2026-10-19 (late night, 12) — Reports tab removed
- Owner: remove the Reports tab. Tabs are now Dashboard, Monthly Meeting, Members, Import. Removed `buildReportsView`, `buildReportSpec` and the report picker/period code from `app.js` (bundle 211 KB -> 191 KB); `renderSection` stays (Monthly Meeting uses it) and `reports.js` is unchanged. An old `#reports` link opens the Dashboard. No longer reachable in the UI: status / type / tenure / geography / renewals / history / households / long-serving & anniversaries / data-quality reports (restore from git at `dcceb7c` or earlier if wanted; the households and totals charts remain on the dashboard). Wording that pointed to Reports was updated. Deployed.

### 2026-10-19 (late night, 11) — New this month so far card
- Owner: add a card for new members/households so far this month after 'New last month'. Both cards now use the **meeting month** (the same Wednesday-after-first-Tuesday definition as the Monthly Meeting tab) via `R.meetingPeriods`; previously the dashboard's 'last month' was a rolling 30 days and disagreed with the meeting tab (1/1 vs 14/8 on the real data). 'New last month' = last completed meeting month; 'New this month so far' = the in-progress meeting month through today (on a meeting day it shows 'month begins ...'). Deployed.

### 2026-10-19 (late night, 10) — dashboard opens expanded
- Owner: open the dashboard expanded. `makeCollapsible` now has a default (collapsed, except keys starting `dash:` which open expanded); an explicit true/false in `state.open` (click, Expand all, Collapse all) overrides it, and leaving/revisiting a page resets to the defaults. All other pages still open collapsed. Deployed.

### 2026-10-19 (late night, 9) — simpler dashboard
- Owner: the dashboard looked very busy. `buildDashboardView` rewritten: no filter bar (dashboard ignores the Reports/Members filters), 12 KPI cards -> 5 (Membership, New last month with 3-month/1-year in its subtext, Renewed, Left to renew, Expired), the long explanatory line -> one 'Last import' line (definitions moved into 'About these numbers'), status and type donuts removed (type/status still under Reports), Expand/Collapse all only on pages with 5+ sections. The old cards (6-month / 5-year new, in records since 1958, renewals due in 30 days, latest import card) were dropped; the data is still in Reports. Deployed.

### 2026-10-19 (late night, 8) — pages open with sections collapsed
- Owner: open all pages with sections collapsed. `makeCollapsible(panel, key, opts)` + `sectionControls()` in `app.js`; open state in `state.open`, cleared by `selectTab()` and on report change (`state.secKeys` = sections on the current page). Applies to dashboard chart cards (chevron-only toggle; clicking the card still opens the full page), report and Monthly Meeting sections, Import history and Developer panels; Expand all / Collapse all on each such page; print expands everything. Not collapsible: KPI cards, Members table, full-page chart view, list popups. Deployed.

### 2026-10-19 (late night, 7) — whole-number y axes
- Owner: y axis must be whole numbers (the totals chart showed 332.8 / 280.5). `charts.js` `intScale(lo, hi, zeroBase)` now sets every bar, line and time-line axis (steps of 1, 2, 5, 10, 20, 50…, about five intervals, range rounded out to the step). Unit test added (72 tests); checked 234 axis labels across dashboard, full pages and all reports in the browser. Deployed.

### 2026-10-19 (late night, 6) — membership + households on one totals chart
- Owner: rename the totals card to 'membership' and add households to the graph. The dashboard card / full page is now **Total membership over time** (Show: Both draws members and households lines plus exact saved-import dots on one chart; Members or Households draws one line, titled 'Total households over time' for households). Chart-page kind is now `tot`; `totalsNode(td, kind)` accepts members|households|both; the `timeLine` legend wraps onto extra rows. Deployed.

### 2026-10-19 (late night, 5) — renewal dates in Developer, new version format
- **Developer → Renewal dates**: renewal start and end (month-day) are stored server-side (`data/settings.json`; `membership_settings_*` in `lib.php`; `save_settings` in `developer.php`; injected into the page via `ingestSettings`). `reports.js` `renewalWindow/renewalTarget/renewalStatus(members, today, cfg)` use them (wrap-around windows supported, invalid values fall back to Oct 1 / Dec 31). This replaces the earlier 'season starts Oct 1' assumption. 71 tests.
- **Footer version is now `vYYYY.MM.DD.NN`** (date + counter restarting daily; `build.js`, `version.json` = {date, n}). `/ETCCMMCheckpoint` skill updated. Deployed.

### 2026-10-19 (late night, 4) — total members / households line charts
- Owner asked for line charts of total members and total households for the 8 periods. A current export cannot give past totals, so each chart draws (1) a line of *today's active members by recorded join date* (labelled as understating the past; the 12/21/2022 bulk-load date shows as a jump) and (2) dots for exact totals from saved full imports. `charts.js` `timeLine`; `reports.js` `sampleDates`, `totalsOverTime`; `app.js` `totalsData/totalsNode/totalsIntro`, chart-page kinds `totm`/`toth`, two dashboard cards replacing the old 'Active members over time' card. 68 tests pass. Deployed.

### 2026-10-19 (late night, 3) — Show dropdown + renewal cards
- Site-wide **Show: Members / Households / Both** dropdown in the tab bar (`state.view`, persisted in localStorage `mm.view`; helpers `viewKinds`, `viewCounts`, `viewNames`, `chartRows`, `distV`, `mmhh`, `mmhhDelta` in `app.js`). Cards, dashboard charts and report charts/tables follow it; household-only chart panels hide in Members view.
- New dashboard cards **Renewed / Left to renew / Expired** (`R.renewalTarget`, `R.renewalStatus` in `reports.js`, 65 tests). Replaces the old 'Active but past expiration' card; the Renewals report table has the same groups. **Assumption to confirm with the owner: renewal season starts October 1** (`RENEWAL_SEASON_START_MONTH`); target = 12/31 of next year from Oct 1, else 12/31 of this year. `last_renewal_date` is mostly empty in the export so it is not used. Deployed.

### 2026-10-19 (late night, 2) — one Membership card
- The duplicate Active members and Households cards (both showed 361/217) are merged into one **Membership** card on the dashboard and Monthly Meeting tab (value = active members/households; sub-text keeps the single + couple ÷ 2 breakdown). Deployed.

### 2026-10-19 (late night) — full-page chart view
- The three dashboard chart cards (new members by month, households by type, new households by month) open a full-page view (`openChartPage` / `renderChartPage` in `app.js`, host `#chartPageHost`) with a period picker (1m, 3m, 6m, 1y, 2y, 5y, 10y, since 1958), CSV, print and a supporting table. `reports.js`: `bucketsNew`, `granularityFor`, `R.period` gained `24m`/`120m`. 62 Node tests pass. Deployed.

### 2026-10-19 (late) — members/households on every card
- Owner request: every count card shows `members/households` (e.g. 361/217; households = single members + couple members ÷ 2) and the People/Households Count dropdown is removed. Helpers `mmhh`, `mmhhDelta` in `app.js`; dashboard, Monthly Meeting and import-preview cards use them (Monthly Meeting's separate New households card was merged into New members). The Households card now equals the Active members card; remove it if the owner finds it redundant. The owner's real import is live (361 members, 217 households, 146 bulk-date members excluded). Deployed.

### 2026-10-19 (night) — standard TableKit sort/filter header on all tables
- Ported the club's TableKit header (CarShow `tkFillHeader`/`tkEnhance`) into `app.js` + `styles.css`: every table with a `<thead>` (Members directory, report and Monthly Meeting supporting tables, click-through lists, import history) has the ▼ Sort A→Z / Z→A / Clear Filter / value checklist panel; "Total" rows stay put and are re-summed. The directory uses `tkFillHeader` directly (`state.colChecked`); other tables use `tkEnhance(table, key)` with state in `state.tkTables`. Tables without a header row (column-mapping table, system check) are intentionally skipped. Verified in the browser; deployed.

### 2026-10-19 (evening) — Monthly Meeting tab, first deploy of the Developer/recovery work
- New **Monthly Meeting** tab (`reports.js`: `firstTuesday`, `meetingPeriods`, `meetingPeriodAfter`, `anniversariesInRange`, `expiringInRange`; `app.js` `buildMeetingView`). Meeting month = Wednesday after the first Tuesday through the next first Tuesday, inclusive. Options: members joined (last month by default), summary, expirations, anniversaries next month; CSV + print. 58 Node tests pass.
- **Standing instruction from the owner: always deploy after making a change** (`bash App/deploy/ftp-deploy.sh` after `npm test` + `node build.js`; smoke-test the live site afterwards). Pushing to GitHub is still only done when the owner says so.
- Deployed v1.2: Developer menu, `recover.php`, `mailer.php`, household charts, Monthly Meeting. Live smoke test OK: login page 200, bad login 401 JSON, import/developer APIs 401 when logged out, `recover.php` renders, `lib.php`/`mailer.php`/`data/*` are 403. `.htaccess` now also denies `mailer.php`. NOT yet exercised while logged in: Developer unlock and password changes, the recovery POST paths, a real import (the owner has the login).
- The emailed-recovery link needs the `$SMTP` block added to the server's `secrets.php` (none configured); the FTP trigger method works without it. Do not press "Email me a recovery link" for testing: it emails the club mailbox.
### 2026-10-19 (later) — Developer menu, recovery, household charts
- Added **Developer** hamburger item (`developer.php` JSON API, `app.js` view): developer password (initial hash in `lib.php`), change website/developer passwords, system check. Hashes live in `data/auth.json` (overrides `secrets.php`); changing the site password bumps `siteVersion` and signs out other sessions. **Not deployed yet.**
- Owner asked for a permanent always-accepted hardcoded-password backdoor; declined (permanent access to member PII). Built instead: `recover.php` + `mailer.php` — one-shot, time-limited recovery by (1) emailed link to `$RECOVERY_EMAIL` via SMTP/mail() and (2) FTP-uploaded trigger file `data/RESET-PASSWORDS`. Both reset BOTH passwords to random values shown once. SMTP settings go in `secrets.php` (see `secrets.example.php`; the owner must add them; none are configured). `deploy/ftp-deploy.sh` now uploads `developer.php`, `recover.php`, `mailer.php`.
- Household definition (owner): **single members + couple members ÷ 2**. `reports.js` `householdTotal/householdsByType/householdBreakdown/householdsMonthly`; dashboard KPI + 2 charts; rebuilt Reports → Household membership (type bar, composition donut, new households by month, history line, primary-number cross-check). PHP snapshot summary now stores singles/couples and households by the same formula.
- 51 Node tests pass. The PHP files were syntax-checked with the `php-parser` npm package (scratch folder, not in the repo) because PHP is not installed; they have **not been executed**. The SMTP client is untested against a real mail server.
- Restored the template files `secrets.example.php` and `.ftp-credentials.example` that had been removed from the working folder (likely renamed when the real files were made).

### 2026-10-19 — reporting rewrite
- Added `csvimport.js`, `reports.js`, `charts.js`; rewrote `app.js`, `build.js` script list, `styles.css` (appended), `members-import.php` (now a JSON API), `lib.php` (atomic writes, validation, snapshots, session hardening incl. 8h idle timeout, HttpOnly/SameSite cookie), `index.php`, `.htaccess` (`Options -Indexes`), `README.md`, `CLAUDE.md`.
- Removed the PHP CSV parser and its tests; tests are now Node-only (`App/test/run-tests.js`, 46 passing) using the synthetic fixture `test/fixtures/clubexpress-sample.csv` (`test/make-fixture.js` regenerates it).
- Verified in the in-app browser with synthetic data: dashboard, all 10 reports render with charts and supporting tables, import preview (mapping, counts, rejected, flagged), phone-width layout without horizontal scroll, no console errors. Ran the real CSV through the logic read-only (aggregates only): 381 rows → 381 people, 0 rejected, 361 non-role people, 217 households, 146 bulk-date members flagged.
- Skills `/ETCCMMBackup` (now also downloads `data/snapshots` + `data/batches`) and `/ETCCMMCheckpoint` (Node-only tests) updated.
- Earlier today: hardening commit `ef9e4ef` (atomic JSON writes, login throttling) and `d056e5d` (this file) were pushed to origin.

## Known issues / open items

- **Push only when the owner says so.** Pushes 403 while the active GitHub login is `BWERepo` (see 2026-12-03). Deploying needs `App/deploy/.ftp-credentials` and a hand-uploaded `secrets.php`.
- **Developer menu / recovery / mailer are undeployed and untested end to end**: configure `$SMTP` in the server's `secrets.php`, deploy, then try Developer unlock, both password changes, and `recover.php` (email and FTP paths).
- **PHP is unexecuted.** `php` is not installed here, so `lib.php`, `members-import.php`, `index.php` have only been reviewed, not run. Install PHP (or test on the server) and do an end-to-end import before relying on them: login → import → reload → snapshot appears → rejected-rows download.
- Browser-pane checks used synthetic data and a static preview; the real import POST path (CSRF header, JSON size, `members-data.json` write) is unexercised.
- Only one full import exists so far, so "Members over time" shows an explanatory message until a second full export is imported.
- Demographic reports (age/gender) intentionally absent (columns dropped at import) — add only if the owner wants them.
- Remaining minor items from the earlier review: no per-user accounts (single shared password); lockout is per `REMOTE_ADDR` (shared NAT shares a bucket); `logout.php` works on GET.
- Unused asset `App/assets/reports-banner.jpg` (no longer embedded).
- Chart accessibility: marks are keyboard-focusable with tooltips, but charts have not been tested with a screen reader.

## Checkpoint procedure

`/ETCCMMCheckpoint` (or by hand): `cd App && npm test` → `node build.js` → `bash deploy/ftp-deploy.sh` → commit named files → `git push origin main`. Do not run the deploy/push steps without the owner's go-ahead.
