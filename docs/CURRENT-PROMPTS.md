# Current prompts (for restarting)

- 2026-12-05: Add an "ETCC insurance waiver" scheduled job under Admin, same pattern as the Dashboard and Membership scheduled emails (download new waivers only; no auto-redact or upload). Branch `feature/waiver-download-job`; merged to main, deployed (v2026.12.05.10.26) and pushed 2026-12-05. Later the same day it became the Insurance waivers workflow; current truth is in PROJECT_STATUS.md (2026-12-05).
- 2026-12-21: Owner asked why the dashboard says "Data updated on 12/18". Diagnosed only: daily import ran 12/19-12/21 with no changes; offered to add "last checked" to the banner. No code changed.
- 2026-12-21: Rename banner to "Club Express Data Synchronized on" and show the last successful check, even with no changes. Build and deploy.
- 2026-12-21: /ETCCMMAll checkpoint and wrap-up done (live v2026.12.21.14.27).
- 2026-12-22: Widen the Admin Email log so View is on screen, no horizontal scroll. Build and deploy.
- 2026-12-22: /ETCCMMAll checkpoint and wrap-up done (live v2026.12.22.20.09).
- 2026-12-28: Add CC and BCC email options to the Admin "Email to Reeder Chevrolet" settings (sent with the monthly/manual Reeder email). Build and deploy.
- 2026-12-28: Reeder card: explicit Save email settings button next to the email fields, Save schedule next to the schedule. Add member name, mailing address, email, phone and member number to the email to Reeder (owner chose: keep street address for Reeder members only, server-only).
- 2026-12-28: Leave "Send test to me" as it was (sample-data change reverted). Add Resend last test / Resend last email to Reeder buttons.
- 2026-12-28: Replace Send test to me / Send email to Reeder with one Send Email button (dialog with editable To, CC, BCC).
- 2026-12-28: Send Email dialog shows the full email; remove the two Resend buttons; add a Resend button to each Reeder send-history row with View email (same body, editable To/CC/BCC).
- 2026-12-28: Send Email dialog: checkbox for whether to report the members to Reeder (mark them as reported).
- 2026-12-28: Members table: Notify Reeder button always available; pressing it clears Notified Reeder and re-queues the member so the email can be sent again.
- 2026-12-28: Reeder opt-in page: admin can upload the Reeder Rewards flyer; opt-in page shows 'Program details' link to it and a note that changes are effective at the beginning of the next month.
- 2026-12-28: Opt-in page states the member approves sending name, address, email, phone and ETCC member number to Reeder.
