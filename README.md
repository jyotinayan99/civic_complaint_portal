# Civic Complaint Portal

A server-rendered civic services portal for reporting local issues, assigning work to engineers, tracking progress and closing verified complaints. It retains the original PHP and SQLite project intent while replacing the static prototype with a maintainable application.

## Requirements

- PHP 8.3 or newer with PDO, PDO SQLite, ctype, filter, fileinfo and session enabled
- Composer 2
- A web browser
- Enable `mbstring` in the CLI PHP configuration for PHPUnit. The HTTP tests use the PHP built-in server on loopback and require `proc_open` and `allow_url_fopen`.

The application has no framework, JavaScript runtime, external database, email service or other infrastructure dependency. PHPUnit is installed as a Composer development dependency.

## Quick start

From the repository root:

```sh
composer install
php scripts/setup.php
php scripts/seed.php
php -S localhost:8000 -t public public/index.php
```

Open [http://localhost:8000](http://localhost:8000). The setup command creates or verifies the SQLite schema and can be run repeatedly. The seed command adds fictional demonstration accounts, complaints, assignments, history and notifications. It prints newly generated passwords to the local terminal once; save them locally. Re-running the seed command does not change data or reset passwords.

Run automated tests with:

```sh
composer test
```

To run without sample records, omit `php scripts/seed.php`. Configuration can be overridden with environment variables or a local, ignored `.env` file; see [.env.example](./.env.example). `DB_PATH` and `LOG_PATH` may be absolute or repository-relative paths.

## Roles

- **Citizen:** register as a citizen, submit complaints, view their own complaint timelines and attachments, and read notifications.
- **Guest:** submit without an account and track a complaint only with both its reference and its private tracking token.
- **Engineer:** view only active assignments, start assigned work, add progress notes, and resolve or reject work with a required reason.
- **Administrator:** view and filter all reports, assign or reassign engineers, manage account roles and activation, review resolved work, reopen it for more work, and close it.

Public registration only creates Citizen accounts. Privileged accounts are created and managed by administrators.

## Application structure

- `public/` is the web root and contains the single front controller and static assets.
- `src/Http/` contains routing, shared request and response helpers, and complaint access checks.
- `src/Controllers/` maps HTTP requests to services and responses.
- `src/Services/` contains authentication, account-management and complaint workflow rules.
- `src/Repositories/` contains prepared SQLite queries.
- `src/Domain/` contains typed role/status enums and typed user and complaint entities.
- `src/Validation/` validates request data.
- `src/Infrastructure/` provides PDO SQLite connections and file logging.
- `views/` contains server-rendered templates.
- `database/schema.sql` defines the schema; `scripts/` initializes and seeds it.
- `storage/` contains local database, log and upload data and is excluded from Git.
- `tests/` contains PHPUnit integration tests using isolated temporary SQLite files.

More detail is in [architecture](docs/architecture.md), [database](docs/database.md), and [workflows](docs/workflows.md).

## Security and operations

Passwords are hashed with PHP's password API. Sessions use HTTP-only, SameSite cookies and regenerate their ID after login. Mutating forms use CSRF tokens, database writes use prepared statements, output is escaped, and access checks are enforced server-side. Guest tracking tokens are stored as hashes and never appear in complaint URLs. Attachments are limited to 5 MB, checked by file signature and MIME type, assigned random names, stored outside `public/`, and served only after authorization.

The local SQLite database is `storage/database/portal.sqlite` by default. The original database is retained as an ignored local backup at `storage/database/legacy-backup.sqlite`; it is not used by the new application. Neither backup nor generated database, logs, or uploaded files are committed.

## Manual verification

1. Run setup and seeding, then sign in using a generated Citizen account.
2. Submit a complaint and inspect its reference, dashboard card and initial timeline.
3. Sign in as the generated Administrator, find the complaint, and assign an Engineer.
4. Sign in as that Engineer, accept the assignment, add a progress note and resolve it with a reason.
5. Sign back in as Administrator, review the history and close the complaint.
6. Sign in as the Citizen and verify the full timeline and notifications.
7. Submit a guest complaint, save the one-time tracking token, and confirm that the reference alone cannot open it.
8. Use the reference and token on the tracking page and verify attachment access is private.
9. Restart the development server and confirm data remains.
10. Check the landing, dashboard, list, detail and forms at narrow (375 px), tablet (768 px) and desktop (1440 px) widths.

## Limitations

This is a local academic application. It has no outbound email/SMS, password-reset flow, public deployment hardening, cloud storage, image preview or multi-tenant support. Use fictional demonstration data only and deploy behind HTTPS with production session, upload and backup policies if adapting it beyond a local project.
