# Handoff: NCCC wording review of etccwebsite.com

Written December 28, 2026, 9:34 PM Eastern. This repo is public: findings from members-only pages are described only in general terms here.

## 0. Session name

ETCC_NCCC_Replacement

## 1. Goal

Find every NCCC (National Council of Corvette Clubs) reference on the club website, https://etccwebsite.com (ClubExpress, club_id 313652), then fix the ones the owner approves. Each page is shown to the owner first, who can approve it, keep it, remove it, or give revised wording. This is about the club website, not the Membership Manager app; no app code is involved.

## 2. Current state

- [x] Public review: about 30 regular pages, 222 event pages (Aug 2025 to Dec 2027), 18 library documents
- [x] Signed-in member review: the same, plus members-only pages, forums and documents
- [x] Approval sheet with all 30 items, editable wording and a "Copy my decisions" button
- [ ] Owner decisions on items 1-30 (none received yet)
- [ ] Owner signs in to ClubExpress with an admin login
- [ ] Make approved edits, showing each one to the owner before saving
- [ ] Check the live pages afterwards, both signed out and signed in

Nothing on etccwebsite.com has been changed.

### Approval items

Page links are `https://etccwebsite.com/content.aspx?club_id=313652&` plus the part shown.

| # | Page | Now | Suggestion |
|---|---|---|---|
| 1 | Every page, header | Next Club Meeting - Tuesday, January 5, 2026 | Change 2026 to 2027, now |
| 2 | Club Officers, `page_id=22&module_id=744913` | Secretary, both Members-At-Large and Past President links open an email to the NCCC Governor | Point each link at the address already shown, now. Public and member versions both need it |
| 3 | Every page | NCCC logo under "Member of:", linked to corvettesnccc.org | Remove from January 1, 2027 |
| 4 | Every page | Note: Non-NCCC entrants not covered by insurance. | Remove from January 1, 2027, or replace once the club confirms its coverage wording |
| 5 | Club Officers, public version | NCCC Governor title and email (the member version no longer lists it) | Remove from January 1, 2027 |
| 6 | NCCC Annual Convention 2026 event, `page_id=4091&item_id=2897427` | Whole page is about NCCC; the event is past | Keep |
| 7 | Membership Application PDF, `/docs.ashx?id=1623376` | Affiliation line, a membership question, two NCCC number fields | Change; needs a new PDF |
| 8-26 | 19 past event pages (ids below) | "...National Council of Corvette Clubs (NCCC) insurance waivers are required for all participants..." | Keep, as history |
| 27 | Quick Meetup, `page_id=22&module_id=758283` | "...not sanctioned either by our club or by NCCC..." | Drop "or by NCCC" from January 1, 2027 |
| 28 | NCCC forum, `page_id=2154&item_id=35267` | Empty forum | Remove from January 1, 2027 |
| 29 | Drive & Dine Procedure PDF, `/docs.ashx?id=1670213` | Refers to the NCCC waiver | Change after the club settles its new waiver process; needs a new PDF |
| 30 | July 2025 by-laws, `/docs.ashx?id=1805768` | Older version with a title that looks current | Retitle to show it was replaced |

Event `item_id` for 8-26, in order (`page_id=4091`): 2853007, 2924318, 2853809, 2848226, 2964413, 2964671, 2978755, 2977634, 3016809, 3015601, 2992620, 3026524, 2915148, 3042987, 3049526, 3050531, 3012876, 3084719, 2848167.

If the owner marks any of 8-26 Change, the suggested wording is: "This is an ETCC sanctioned event, and signed insurance waivers are required for all participants. The event leader is responsible for ensuring all waivers are properly completed and collected." Some event rules contain other sentences too; leave those alone.

## 3. Pull requests

- This handoff's own pull request: documentation only, no prerequisites. No other pull request came from this session.

## 4. SQL

None.

## 5. Decisions made by the user

- 2026-12-28: "review all pages on etccwebsite.com and identify all references to NCCC"
- 2026-12-28: Show each page needing a fix and "get approval first before making the change", with the ability to provide revised wording.
- 2026-12-28: "perform the same analysis for a logged in member"; the owner signed in for it.
- 2026-12-28: Will decide the items one by one on the sheet, with their own wording.

No item has been approved. The dates and actions in the table are suggestions only. The owner asked what item 2 and "Remove from January 1" mean, and both were explained.

## 6. Waiting on the user

- Decisions on items 1-30, pasted from the sheet or typed, for example "1 change, 3 remove, 8-26 keep".
- An admin sign-in to ClubExpress in the browser pane. The review used a regular member login, which cannot edit the site.
- New PDFs for items 7 and 29, if approved.
- Correct insurance and waiver wording, from whoever handles the club's insurance, before replacing item 4 or 29.

## 7. Important issues

- January 1, 2027 matters: NCCC wording is correct until then. The reason is in the club's members-only minutes for October to December 2026. Nothing is scheduled; the edits need a session and the owner's admin login.
- Item 2 is misdirecting mail now: clicks meant for four officers go to another mailbox.
- Not checked: photo albums, videos, member profiles and the directory (skipped for privacy), and four scanned hotel contracts. Text inside most pictures was not checked either.
- Leave as history: minutes and agendas, museum ambassador reports, by-law drafts, and another club's flyers with NCCC in that club's logo.
- Uncommitted on the owner's PC, in `Z:\Backup\websites\MembershipManager`: `docs/etcc-website-approval-sheet.html` and new lines in `docs/CURRENT-PROMPTS.md`. Both mention details from members-only pages, so ask the owner before committing them to this public repo.
- `docs/colvin-and-son-website-prompt.md` and two of the new `CURRENT-PROMPTS.md` lines are other work, not from this session. Leave them alone.

## 8. Lessons learned

- etccwebsite.com answers scripts such as curl with HTTP 403. It loads in the built-in browser, and same-site `fetch` from an open page works for read-only checks.
- The Events page shows one month. To reach every event, step through `page_id=4001&club_id=313652&action=cira&vd=M/1/YYYY`.
- Public and member versions of the same page can differ, so check both.
- Some PDFs are images with no text; open those and look.
- Panels drawn inside chat replies were hard for the owner to find. A single HTML file sent in the chat worked better.
- Reloading a local file in the browser pane kept old selections; closing the tab and reopening the file cleared them.

## 9. Key files

- `docs/handoffs/HANDOFF-2026-12-28-2134-nccc-website-review.md` (this file)
- `docs/etcc-website-approval-sheet.html` (owner's PC only, uncommitted)
- `docs/CURRENT-PROMPTS.md`, `CLAUDE.md`, `PROJECT_STATUS.md`

## 10. Rules to remember

- Change nothing on etccwebsite.com without the owner's approval of that item, and show each edit before saving.
- The owner types all passwords. Never sign them out or change their account.
- Never commit member data, secrets or members-only content; this repo is public.
- Do not push app changes or deploy without the owner's explicit say-so.
- Record current prompts in `docs/CURRENT-PROMPTS.md`.
- When input is needed, use the "USER INPUT NEEDED" heading from the owner's instructions.

## 11. How to resume

1. Read this file, then ask the owner for their decisions on items 1-30. If the approval sheet is on the PC, open it for them and send it in the chat.
2. List back what was approved, with the exact wording and timing. Hold NCCC changes until January 1, 2027 unless the owner says otherwise.
3. Ask the owner to sign in to ClubExpress as an admin in the browser pane, then make the approved edits one at a time, starting with items 1 and 2 if approved. Show each before saving and check the live page after.
