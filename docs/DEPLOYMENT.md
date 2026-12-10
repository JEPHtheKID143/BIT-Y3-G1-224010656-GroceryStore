# Deployment notes

0. Local XAMPP: copy the folder to `htdocs/`, start Apache + MySQL, open `/<folder>/install.php`. The root `.htaccess` sends everything to `public/`, and `Support/Url.php` makes all links work in a sub-folder.
1. Document root = `public/` only (`src/`, `database/`, `logs/`, `.env` must not be web-accessible).
2. Create the database with `database/schema.sql`; load demo data with `database/seed.sql` (skip it in production, then create your own admin from the seed's example).
3. Set `DB_HOST / DB_PORT / DB_NAME / DB_USER / DB_PASS` in `.env` or real environment variables; use a dedicated MySQL user, not `root`.
4. Make `logs/` writable by the web server user (`chmod 775 logs`).
5. Keep `display_errors` off (the app already sets it off); serve over HTTPS so the session cookie is flagged `Secure`.
6. **Change the demo passwords** (`admin` / `Admin@123`) before any real use.
