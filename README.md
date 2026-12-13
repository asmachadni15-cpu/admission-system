# Feni Polytechnic Institute — Admission System

Raw PHP 8.x + MySQL (PDO) + Tailwind CSS + vanilla JS. Student panel in Bangla, admin panel in English.
See [FEATURES.md](FEATURES.md) for scope and [CLAUDE.md](CLAUDE.md) for conventions.

## Setup (local)
1. **Config:** copy `app/config/config.example.php` to `app/config/config.php` and set the DB credentials.
2. **Database + first admin:**
   ```
   php database/install.php --admin-user=admin --admin-pass=YourStrongPassword
   ```
   (omit `--admin-pass` to get a random one printed; add `--fresh` to drop all tables first — destroys data).
   Existing database from an earlier phase? Run the migrations in `database/migrations/` in order, e.g.
   `php database/migrations/001_application_documents.php` (safe to re-run).
3. **Serve `public/` as the web root.**
   - Laravel Herd: the `public/` folder is detected automatically → `http://admission-system.test`
   - or: `php -S localhost:8000 -t public`
4. **Tailwind** (standalone CLI, no Node needed). Download `tailwindcss` for your OS from the Tailwind releases page into `tools/`, then:
   ```
   tools/tailwindcss -i src/input.css -o public/assets/css/app.css --minify          # build
   tools/tailwindcss -i src/input.css -o public/assets/css/app.css --watch           # while developing
   ```
   The compiled `app.css` is committed so production needs no build step.

## Layout
- `public/` — web root (pages, assets)
- `app/` — core, lang, views, config (not web accessible)
- `database/` — `schema.sql`, `seed.sql`, `install.php`
- `storage/` — uploads and logs (not web accessible)

## Demo data and tests
```
php database/demo.php --count=25     # fake applicants (prints a few student logins); --remove deletes them again
php -S localhost:8099 -t public      # then, in another terminal:
php tests/authz.php                  # authorization / CSRF / lockout / header checks (needs 2+ demo applicants)
```
Existing database from before Phase 7: run `php database/migrations/004_register_throttle.php`.
