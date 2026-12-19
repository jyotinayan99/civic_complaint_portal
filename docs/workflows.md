# Workflows and manual checks

## Complaint states

- `New -> Assigned`: an Administrator assigns an active Engineer.
- `Assigned -> In Progress`: the assigned Engineer accepts and adds a starting note.
- `In Progress -> Resolved` or `Rejected`: the assigned Engineer provides a required reason.
- `Resolved -> Closed`: an Administrator verifies and closes the report.
- `Resolved -> In Progress`: an Administrator requests further work and records a reason.

Closed and Rejected are terminal. Administrators can transfer Assigned and In Progress reports without changing their status. Transfer or finish all active assignments before deactivating an engineer or changing their role. Resolved reports stay assigned until closed (optional note) or returned for further work (required reason).

After rejection the engineer returns to the assigned complaints list. Notifications remain readable after access ends and only link to accessible reports. Every status change and assignment is written to the activity timeline; user-facing changes produce in-app notifications.

## Acceptance walkthrough

1. Install dependencies, run `php scripts/setup.php`, and seed fictional users.
2. Sign in as a Citizen and submit a report in a valid category, with an optional supported attachment.
3. Sign in as the Administrator. Search for the reference, review the report, and assign one of the active Engineers.
4. Sign in as the assigned Engineer. Start work, post a progress note, and resolve or reject with a reason.
5. Return as Administrator and close the resolved case or request further work.
6. Return as Citizen and check status, chronological updates, private attachment access and notifications.
7. As a guest, submit a report. Save its reference and private token. Tracking with only the reference must fail; tracking with both values must succeed.
8. Restart the local server and confirm that the same SQLite file retains the records.

The PHP built-in server is for local development only. No email or SMS is sent; all notifications are in-app.
