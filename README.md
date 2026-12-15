# Feni Polytechnic Institute — Admission System

Raw PHP 8.x + MySQL (PDO) + Tailwind CSS + vanilla JS. Student panel in Bangla, admin panel in English.
See [FEATURES.md](FEATURES.md) for scope and [CLAUDE.md](CLAUDE.md) for conventions.

## First-time setup
Do this once on a new machine or server. A fresh clone has no `config.php`, because it is gitignored.

**Requirements:** PHP 8.1+ with the `pdo_mysql`, `fileinfo` and `mbstring` extensions, and MySQL 8 or MariaDB running.

1. **Config:** copy `app/config/config.example.php` to `app/config/config.php` and set the `db` section (`host`, `port`, `name`, `user`, `pass`). Keep `debug` set to `false` anywhere except your own machine.
2. **Database + first admin:** creates the database, all 12 tables, the seed data (departments, shifts, boards, admission session, settings) and the admin account.
   ```
   php database/install.php --admin-user=admin --admin-pass=YourStrongPassword
   ```
   - Without `--admin-pass` a random password is generated and printed once, so copy it.
   - `--fresh` drops all tables first and destroys data. Never use it on a live database.
   - A fresh install needs no migrations: `schema.sql` already includes them. Run the files in `database/migrations/` in order only on a database created before Phase 7 (each is safe to re-run).
   - Laravel Herd: PHP is not on PATH, so use the full path, e.g. `%USERPROFILE%\.config\herd\bin\php84\php.exe database/install.php ...`
3. **Serve the project folder itself as the web root.** Only `index.php`, `admin/`, `admission/`, `student/`, `api/` and `assets/` are reachable; everything else returns 404.
   - Laravel Herd: `http://admission-system.test` (uses `LocalValetDriver.php`)
   - PHP built-in server, from the project folder: `php -S localhost:8000 router.php`. **Never run it without `router.php`**, or `.git`, logs and uploads can be downloaded.
   - Apache / cPanel: the included `.htaccess` applies the rule (needs `mod_rewrite` and `AllowOverride All`). A sub-folder such as `htdocs/admission-system` is detected automatically; set `app.base_path` in `config.php` only if links come out wrong.
   - Nginx ignores `.htaccess`: allow only the paths above in the server block (see `app/core/webroot.php`).
4. **Storage:** `storage/uploads` and `storage/logs` must be writable by the web server. They are created automatically if the parent folder is writable, and they are blocked from web access on purpose.
5. **Check it works:** open the home page, then sign in at `/admin/login.php`. Under **Sessions & fee**, make sure the active session's open/close dates cover today and the fee is right. The seed dates are fixed, and outside them the home page shows admission as closed. Review **Settings** (institute name, address, admission instructions).

**Before going live:** change the admin password, remove any demo applicants, serve over HTTPS (cookies get the `Secure` flag automatically), and set PHP `upload_max_filesize` and `post_max_size` above 1 MB, since a photo and three documents are uploaded in one request.

### Tailwind (only when you change views or classes)
The compiled `assets/css/app.css` is committed, so production needs no build step. To rebuild, use the standalone CLI in `tools/` (download `tailwindcss` for your OS from the Tailwind releases page if it is missing; no Node needed):
```
tools/tailwindcss -i src/input.css -o assets/css/app.css --minify          # build
tools/tailwindcss -i src/input.css -o assets/css/app.css --watch           # while developing
```

## Layout
- `index.php`, `admin/`, `admission/`, `student/`, `api/`, `assets/` — pages and assets (the only web-accessible paths)
- `app/` — core, lang, views, config (not web accessible)
- `database/` — `schema.sql`, `seed.sql`, `install.php`
- `storage/` — uploads and logs (not web accessible)

## Demo data and tests
```
php database/demo.php --count=25     # fake applicants (prints a few student logins); --remove deletes them again
php -S localhost:8099 router.php     # then, in another terminal:
php tests/authz.php                  # authorization / CSRF / lockout / header checks (needs 2+ demo applicants)
```
Database created before Phase 7: run `php database/migrations/004_register_throttle.php`.

Database that still has a `payments` table: back it up, then run `php database/migrations/005_fee_on_application.php`.

Database created before the admin roles (Admin, Accounts, Admission, Read only): run `php database/migrations/006_admin_roles.php`. Existing staff accounts become Admission; review them under Admin Users.
