# Database

`database/schema.sql` is the canonical, idempotent SQLite schema. `php scripts/setup.php` creates parent storage directories, opens the configured SQLite file, enables foreign keys on the connection and applies the schema without dropping existing tables or rows. Each application and script connection enables SQLite foreign-key enforcement.

## Tables

- `users`: unique case-insensitive email, password hash, role, activation state and timestamps.
- `complaints`: unique public reference, optional guest-token hash and citizen account link, contact details, title, description, category, location, status and timestamps.
- `complaint_assignments`: engineer assignment history with assigning actor, timestamps, end time and active marker. A partial unique index allows at most one current assignment per complaint.
- `complaint_updates`: chronological actor, previous/new status, comment and timestamp. Comment-only progress activity retains the same status on both sides.
- `complaint_attachments`: original display name, generated stored name, MIME type, size and timestamp; the actual file remains outside the web root.
- `notifications`: account recipient, optional complaint, message, read state and timestamp.

Foreign keys, status/role/category checks, unique constraints and indexes are defined in the schema. Complaint deletion cascades dependent records, while user references use restrictive or set-null behavior to preserve history.

## Local data and seed records

The default database is `storage/database/portal.sqlite`; override it with `DB_PATH`. The original `Main/db/database.sqlite` is preserved locally at `storage/database/legacy-backup.sqlite` and ignored by Git. Setup never imports, deletes or overwrites that backup.

`php scripts/seed.php` creates one Administrator, three Engineers, five Citizens and fifteen fictional complaints with associated assignments, updates and notifications. Passwords are generated randomly and printed only to the local console. Existing demonstration accounts make the command a no-op, so it will not silently reset passwords.

Tests create separate temporary SQLite files and clean them up after each test. No production or demo database is used by the automated test suite.
