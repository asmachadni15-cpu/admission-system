# CLAUDE.md — Feni Polytechnic Institute Admission System

Guidance for Claude Code when working in this repository. Feature scope lives in [FEATURES.md](FEATURES.md).

## Project summary
Online admission system for **Feni Polytechnic Institute**. Applicants register (which also creates their account), pay/submit admission fee details, track admission status, and download their admission form and money receipt. Staff manage applications through an admin panel.

| Panel | Users | Language |
|---|---|---|
| Public + Student | Applicants / students | **Bangla** (all UI text, errors, PDFs) |
| Admin | Institute staff | **English** |

## Tech stack (fixed)
- **Frontend:** HTML, Tailwind CSS, vanilla JavaScript (no jQuery, no frameworks)
- **Backend:** raw PHP (no framework, no Composer packages unless explicitly approved), PHP 8.1+
- **Database:** MySQL 8 / MariaDB via **PDO only** (`ERRMODE_EXCEPTION`, `EMULATE_PREPARES=false`, utf8mb4)
- **Design:** minimalistic, professional. Palette from `logo.png`: green primary (buttons, accents), red secondary (alerts, highlights), navy text, white/gray surfaces; generous whitespace, no gradients/animations beyond subtle transitions.

## Directory layout
```
admission-system/           # web document root (only the paths marked "web" are reachable)
├── CLAUDE.md / FEATURES.md
├── .htaccess, router.php, LocalValetDriver.php   # block everything not marked "web"
├── index.php               # web: home
├── admission/              # web: register, success
├── student/                # web: login, dashboard, status, print form, print receipt, logout
├── admin/                  # web: login, dashboard, applications, settings, ...
├── assets/                 # web: css (compiled tailwind), js, img, fonts; uploads are NOT here
├── api/                    # web: small JSON endpoints used by vanilla JS (if needed)
├── database/
│   ├── schema.sql          # tables + indexes
│   └── seed.sql            # departments, shifts, boards, default admin
├── app/                    # NOT web-accessible
│   ├── config/             # config.php (gitignored), config.example.php
│   ├── core/               # db.php, session.php, csrf.php, auth.php, validator.php, helpers.php, upload.php, webroot.php
│   ├── lang/               # bn.php (student strings), en.php (admin strings)
│   ├── models/             # one file per table group, PDO queries only
│   └── views/              # partials: layout header/footer per panel
└── storage/uploads/        # NOT web-accessible: photos/documents, served via PHP gate
```

## Conventions
**PHP**
- `declare(strict_types=1);` in every file. One front-controller-less, page-per-file approach; shared code via `require_once` from `app/core`.
- All SQL through PDO **prepared statements**. Never interpolate user input into SQL.
- Escape all output with `e()` helper (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`).
- Every state-changing request is POST + **CSRF token** verified. 
- Validation lives server-side (`validator.php`); JS validation is UX only.
- Return/redirect with flash messages; never echo raw exception messages to users. Log to `storage/logs/`.
- Dates stored as `DATE`/`DATETIME` in UTC-agnostic server TZ `Asia/Dhaka`; displayed `d/m/Y` (Bangla digits in student panel via `bn_digits()` helper).

**Security (non-negotiable)**
- Admin passwords: `password_hash(PASSWORD_ARGON2ID|BCRYPT)` / `password_verify`. Student security key is **auto-generated** (random via `random_int`) after registration, shown once with a copy button, stored hashed the same way, never recoverable (admin can regenerate).
- `session_regenerate_id(true)` on login; cookies `HttpOnly`, `SameSite=Lax`, `Secure` when HTTPS; separate session names for student and admin (`FPI_STU`, `FPI_ADM`).
- Login rate limiting (table `login_attempts`, lockout after 5 fails / 15 min per IP + identifier).
- Uploads: validate MIME with `finfo`, size limit, extension whitelist, random filenames, stored in `storage/` (blocked from web access).
- Authorisation check at top of every protected page (`require_student()` / `require_admin()`); students may only access their own record (derive ID from session, never from request).
- Security headers (CSP, X-Frame-Options, X-Content-Type-Options, Referrer-Policy) set in a shared bootstrap.
- Secrets only in `app/config/config.php` (gitignored).

**Language / i18n**
- Student-facing strings come from `app/lang/bn.php` via `t('key')`; admin strings from `app/lang/en.php`. No hard-coded user-facing text in templates.
- Pages use `<html lang="bn">` (student) / `lang="en"` (admin).
- Bangla font: **Noto Sans Bengali** (self-hosted woff2, no external CDN at runtime). Admin: Inter or system UI font.
- Data fields that need both languages (names) are stored in separate `_bn` / `_en` columns.

**Frontend**
- Tailwind compiled with the **Tailwind standalone CLI** into `assets/css/app.css` (committed build output; source `src/input.css`, config `tailwind.config.js`). No Node toolchain required.
- Vanilla JS in `assets/js/`, ES modules, no inline `<script>` bodies (CSP). Progressive enhancement: forms must work without JS.
- Icons: **IcoFont**, self-hosted (`assets/css/icofont.min.css`), via the `icon('name')` PHP helper. Icons are decorative: always pair them with text or an `aria-label`.
- Accessible: labels on all inputs, visible focus, sufficient contrast, mobile-first responsive.

**Database**
- Tables `snake_case`, plural; PKs `id BIGINT UNSIGNED AUTO_INCREMENT`; `created_at`, `updated_at` on main tables; FK constraints with `ON DELETE RESTRICT` by default; engine InnoDB, charset `utf8mb4_unicode_ci`.
- Schema changes go in `database/schema.sql` (and numbered migration files after first release).

## Working agreements for Claude
1. **Plan first, build after approval.** Do not implement phases not yet approved.
2. Build in the phases listed in FEATURES.md; finish and verify one phase before starting the next.
3. Keep code simple and readable; avoid speculative abstractions. No new dependencies without asking.
4. After each phase: summarise what was built, how to run/test it, and anything deferred.
5. Do not commit unless asked. Never commit `config.php`, uploads, or real data.
6. Local run: `php -S localhost:8000 router.php` (PHP built-in server, from the project root) with a local MySQL database. See [README.md](README.md).
7. Dev environment: Laravel Herd (PHP 8.4 at `%USERPROFILE%\.config\herd\bin\php84\php.exe`, not on PATH) + MySQL on 3306. There is no `mysql` CLI; use `php database/install.php` or PDO scripts. Rebuild CSS after changing views/classes: `tools/tailwindcss.exe -i src/input.css -o assets/css/app.css --minify`.
8. Pages declare `const PANEL = 'public'|'student'|'admin';` then `require __DIR__ . '/../app/bootstrap.php';` (`'/app/bootstrap.php'` in the root `index.php`). Use `render('layout/site_header', ['title' => ...])` / `render('layout/admin_header', [...])` and the matching footer.
