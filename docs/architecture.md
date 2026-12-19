# Architecture

The portal is a small PHP 8.3+ application using PSR-4 autoloading, strict typing in application code, PDO SQLite and server-rendered PHP views. `public/index.php` is the only web entry point. The built-in PHP server's router returns existing public assets directly and routes all other requests through the application.

## Request flow

1. The front controller loads centralized configuration, starts a hardened session, and constructs the PDO connection and dependencies.
2. `Http\Router` matches the HTTP method and path, then dispatches to the auth, dashboard, complaint, admin user, notification or attachment controller. `WebRequest` loads the active account and shares input, rendering and redirect helpers. `ComplaintAccess` checks detail and download permissions.
3. Services (`AuthService`, `UserManagementService`, `ComplaintService`) implement registration, privileged account management, status transitions, assignment, notifications and transactions.
4. Repositories (`UserRepository`, `ComplaintRepository`) own parameterized SQL.
5. `View` renders a page template inside the public or authenticated layout. Templates present data and escape dynamic values; they do not issue queries.

The repository maps lifecycle rows to a readonly `Complaint` with a typed status. Detail, list and dashboard projections remain arrays. Enums provide the allowed roles and complaint statuses. `InputValidator` owns request-field rules. `AttachmentStorage` checks upload signatures and fileinfo MIME types, generates opaque filenames and stores files under `storage/uploads`, outside the web root. Tests override `UPLOAD_PATH` alongside `DB_PATH` and `LOG_PATH` to isolate temporary files.

## Access boundaries

- Registration assigns Citizen in the service; the submitted request cannot choose a privileged role.
- Administrators can manage accounts and complaint assignment/review.
- Engineers can operate only on complaints with their active assignment.
- Citizens can access only complaints linked to their account.
- A guest complaint is accessible only when the server verifies the private tracking token against its stored hash.
- Attachment routes repeat the complaint access check before reading a file.

All mutation forms require a session CSRF token. Password verification uses `password_verify`; successful login regenerates the session identifier. Errors are handled centrally and unexpected exceptions are logged without exposing database details.

## Lifecycle invariants

`ComplaintService` owns legal status transitions. Assignment, status update, activity-history and notification writes that belong together run in one SQLite transaction. Reassignment closes the prior assignment record before creating one active record; a partial unique index independently enforces at most one active engineer per complaint.

There are no external service integrations. This deliberate boundary keeps the historical project runnable with PHP and SQLite alone.
