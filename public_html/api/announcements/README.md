# Announcement Bar deployment

The site already uses `homepage_announcements`; do not create a second announcements table.

## Fresh cPanel installation

1. Back up the database and import `database/initial_schema.sql` using cPanel's phpMyAdmin. This creates the announcements table, lifecycle fields, permission, and Administrator role grants.
2. Deploy the PHP files from `public_html/api/announcements/` and the built frontend. Keep credentials and database configuration in the existing protected server configuration.
3. Sign in as the Administrator (`admin` user role or `system_admin` central admin account) and verify that **Announcement Bar** appears. Super Admin and Content Admin accounts are intentionally excluded.
4. Create a draft, preview it, publish it, and verify it on the public homepage. Test a future start time and an expiry time before announcing production readiness.

## Existing cPanel installation

1. Take a database backup.
2. In phpMyAdmin, select the application's database and import `002_announcement_lifecycle.sql` once. It adds the lifecycle columns and index in place, retains announcement rows, backfills existing published items, and updates the central permission grants.
3. Deploy the updated PHP API and frontend files.
4. Alternatively, an authenticated Administrator can run the existing `POST /api/announcements/migrate.php` endpoint with the application's CSRF token. The endpoint is not public and is idempotent.
5. Verify the public feed and the Administrator-only management page. Requests from Super Admin, Content Admin, and non-administrator roles to management endpoints must return HTTP 403.

Scheduling is evaluated by the API using `start_at` and `expires_at`; no cron job is required. Public browsers store dismissal preferences only—the API remains the source of announcement content.
