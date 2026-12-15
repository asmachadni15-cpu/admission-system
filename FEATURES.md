# FEATURES.md — Feni Polytechnic Institute Admission System

Status legend: ☐ planned. Items marked  are assumptions awaiting confirmation (see "Open questions").

## 1. Roles
| Role | Language | Login |
|---|---|---|
| Visitor | Bangla | none |
| Student | Bangla | SSC **Passing Year** + SSC **Roll No** + **Security Key** |
| Admin users (Admin, Admission, Accounts, Read only) | English | **Username** + **Password** (hashed) |

## 2. Public site (Bangla)
- ☐ Home page: institute name/logo, short intro, **admission instructions** (eligibility, required documents, fee, dates, steps), buttons **ভর্তি হোন (Admission)** and **লগইন (Login)**.
- ☐ Admission instructions text editable by admin (stored in DB, see Admin › Settings).
- ☐ Footer: contact info, small "Admin" link.
- ☐ Closed-admission state: if admission period is off/over, Admission button is disabled with a message.

## 3. Admission / Registration (account is created with the application)
Single multi-section form, Bangla labels, client + server validation.

**Personal**
- Student name — Bangla & English
- Father's name — Bangla & English
- Mother's name — Bangla & English
- Date of birth
- Gender (male / female / other)
- Mobile number (BD format `01XXXXXXXXX`)
- Passport-size photo upload (JPG/PNG, ≤ 300 KB)
- Documents: confirmation fee screenshot, SSC transcript/marksheet (image or PDF), payment proof screenshot (≤ 1 MB each)
- Address: present (+ permanent, "same as present" checkbox) 

**Academic (SSC / equivalent)**
- Passing year, Roll no, Board (dropdown), Registration no, GPA 

**Admission choice**
- Department (from admin-managed list)
- Shift (from admin-managed list, e.g. 1st / 2nd)

**Account creation (same submit)**
- Login identity = SSC passing year + SSC roll (**unique** together; duplicate application blocked with a clear message) 
- Student sets a **Security Key** (min 6 chars, confirm field, hashed in DB) 
- Success page shows application ID + login instructions; option to print.

## 4. Student panel (Bangla)
- ☐ Login (year + roll + key), logout, rate-limited, change security key.
- ☐ Dashboard: summary card (name, application ID, department, shift, photo), **admission status badge**.
- ☐ **Admission status**: `Pending → Under Review → Approved / Rejected` (+ `Waitlisted` ), with admin remark and status history timeline.
- ☐ Payment: only by bank receipt, uploaded on the admission form. No payment form in the dashboard; the money receipt unlocks once the office verifies it.
- ☐ **Download / print Admission Form** (A4, Bangla, institute header, photo, all submitted data, signature areas).
- ☐ **Download / print Money Receipt** (available only after payment verified; receipt no., amount, date, collected-by).
- ☐ Edit application while status is Pending (limited fields) .

## 5. Admin panel (English)
- ☐ Login (username + password), logout, session timeout, rate limiting, change own password.
- ☐ **Dashboard**: totals (applications, pending, approved, rejected, paid), counts by department/shift, recent applications.
- ☐ **Applications**: searchable/filterable/paginated list (name, roll, year, dept, shift, status, payment, date range).
- ☐ Application detail: full data, photo, status history; **change status** with remark; verify/record payment; edit data; delete (soft).
- ☐ Generate/print admission form & money receipt on behalf of a student.
- ☐ Export filtered list to **CSV**.
- ☐ **Financial report**: fee collected per day (verified and still to verify) for a date range, the payments of a day, print and CSV.
- ☐ **Settings / master data**: departments (name bn/en, seats, active), shifts, boards, fee amount, admission session (year, open/close dates), instructions text, institute info.
- ☐ **Admin users**: create/disable admins, reset password; roles `admin`, `accounts`, `admission`, `readonly` (see `ADMIN_PERMISSIONS` in `app/core/auth.php`).
- ☐ Activity log (who changed what status/payment, when).

## 6. Documents (printable)
- ☐ Admission Form and Money Receipt as print-optimised HTML pages (`@media print`, A4) with a **Print / Save as PDF** button — no PDF library, perfect Bangla rendering via embedded Noto Sans Bengali .
- ☐ Unique serials: Application ID (e.g. `FPI-2026-000123`) and Receipt No (e.g. `RCPT-2026-000045`); optional QR/verification code .

## 7. Non-functional
- Security: PDO prepared statements, CSRF, hashed secrets, session hardening, upload validation, rate limiting, output escaping, security headers (see CLAUDE.md).
- Responsive, mobile-first (most applicants use phones); minimalist professional UI.
- Bangla digits and date formatting in student panel.
- Server-side validation everywhere; friendly Bangla error messages.
- Audit trail for status/payment changes.

## 8. Database (draft tables)
`admins`, `departments`, `shifts`, `boards`, `admission_sessions`, `applications` (personal + SSC + dept/shift + status + credentials), `application_status_history`,  `settings`, `login_attempts`, `activity_logs`.

## 9. Delivery phases — progress checklist
Legend: `[x]` done · `[ ]` to do. Update this list at the end of every phase.

**Overall: Phases 1–6 of 7 complete**

### Phase 1 — Foundation ✅ (commit `980dfa4`)
- [x] Folder structure, `.gitignore`, README, CLAUDE.md
- [x] Config files (`config.php` / `config.example.php`)
- [x] PDO bootstrap, query helpers, error handling and logging
- [x] Database schema (12 tables) + seed data (departments, shifts, boards, session, settings)
- [x] CLI installer (`database/install.php`) + first admin account
- [x] i18n: Bangla (student) and English (admin) language files
- [x] Session hardening (separate student/admin sessions, idle timeout), flash messages
- [x] CSRF protection, security headers (CSP etc.)
- [x] Auth core: student login (year + roll + key), admin login, rate limiting, activity log helper
- [x] Validator, image upload helper, Bangla digit helpers, security-key generator
- [x] Tailwind v4 standalone build, brand palette from logo, self-hosted Bangla font
- [x] Base layouts: public/student header+footer, admin sidebar layout, error page
- [x] Home page (instructions, Admission + Login buttons, closed-admission state)

### Phase 2 — Public site + Admission form ✅
- [x] Admission page `/admission/` (blocked with message when admission is closed)
- [x] Personal section: name (bn/en), father (bn/en), mother (bn/en), DOB, gender, mobile, email
- [x] Address section: present + permanent ("same as present" checkbox)
- [x] SSC section: passing year, roll, board, registration no, GPA, group
- [x] Department + shift selection (from DB; seat limits are not shown or enforced — decide later with merit/seat rules)
- [x] Photo upload (JPG/PNG, max 300 KB) with preview
- [x] Document uploads (all required, max 1 MB each): **নিশ্চায়ন ফি এর স্ক্রিনশট** (confirmation fee screenshot, JPG/PNG), **এসএসসি ট্রান্সক্রিপ্ট / মার্কশিট** (JPG/PNG/PDF), **পেমেন্ট প্রমাণ** (payment proof screenshot, JPG/PNG) — instant client-side check + server MIME check, all-or-nothing storage
- [x] Server-side validation + friendly Bangla errors, old-input retention
- [x] Duplicate-application check (same session + SSC year + roll)
- [x] Save application in a DB transaction; generate Application ID (`FPI-2026-000123`)
- [x] Auto-generate security key (hashed in DB), status history row
- [x] Success page: show key once with copy button + responsibility warning
- [x] Private file-serving endpoints for photo + 3 documents (`student/file.php`, `admin/file.php?id=`; uploads live outside web root)

### Phase 3 — Student panel (Bangla) ✅
- [x] Student login page (year + roll + key), logout, lockout message
- [x] Dashboard: summary card, photo, admission status badge, own uploaded documents
- [x] Status timeline (history + admin remarks)
- [x] Payment: the bank receipt uploaded on the admission form records the fee on the application (`applications.fee_paid`, migration 005); rejection notice on the dashboard
- [x] Edit application while status is Pending: mobile, email, addresses; department + shift only while admission is open
- [x] Links to print pages with availability rules (form: any logged-in student; receipt: verified payment only). The pages are placeholders until Phase 5.
- [ ] Deferred: student "change security key" (listed in section 4, to be decided)

### Phase 4 — Admin panel core (English) ✅
- [x] Admin login/logout, session timeout, change own password
- [x] Dashboard: totals, counts by status/department/shift, recent applications
- [x] Applications list: search, filters (incl. date range), pagination
- [x] Application detail: all data + photo + the 3 uploaded documents (open in new tab) + history
- [x] Change status with remark (writes history + activity log)
- [x] Verify / reject payment (issues the receipt number on verify; rejection needs a reason)
- [x] Financial report: daily collection, date range, print, CSV (`/admin/report.php`)
- [x] Regenerate student security key (shown once to admin; ends the student's open sessions)
- [ ] Not in any phase yet (listed in section 5): edit applicant data, soft delete, record a payment on a student's behalf, undo a verification

### Phase 5 — Printable documents ✅
- [x] Admission form print page (A4, Bangla, photo, signature areas) — `/student/print-form.php`
- [x] Money receipt print page (receipt no., amount, date, payment details, collected-by) — `/student/print-receipt.php`, only after payment verified
- [x] Same documents for admin (any application) — `/admin/print-form.php?id=`, `/admin/print-receipt.php?id=`; one shared Bangla view
- [x] Print CSS (one A4 page each, also with maximum-length data) + "Print / Save as PDF" button
- [ ] Not done (optional): QR / verification code, amount in words

### Phase 6 — Admin management ✅
- [x] Departments CRUD (names bn/en, seats, active, order); delete only when unused
- [x] Shifts and boards management
- [x] Admission session + fee + open/close dates (one active session)
- [x] Instructions text and institute info editor (also shown in the public footer and on printed documents)
- [x] Admin users (create, disable, reset password, roles). Roles: Admin (everything incl. settings, master data, users, activity log), Admission (verify fees, change status, keys, export), Accounts (verify fees only), Read only (view applications and the report)
- [x] CSV export of filtered applications (UTF-8 for Excel, formula-injection safe, logged)
- [x] Activity log viewer

### Phase 7 — Hardening & QA
- [x] Security review (SQLi/XSS/CSRF/upload/session/authorization checks)
- [x] Authorization tests: student can only see own data
- [x] Mobile responsive + accessibility pass
- [x] Sample/demo data script

## 10. Confirmed decisions
1. **Security key is auto-generated** after registration completes (random, e.g. 8 chars, no ambiguous characters). Shown **once** on the success page with a copy button and a warning that the student is responsible for saving it. Stored hashed only; it cannot be recovered. Login = SSC passing year + SSC roll + security key. (Admin can regenerate a new key for a student on request; old key is invalidated.)
2. **Payment:** bank deposit only. Applicant uploads the bank receipt with the admission form, admin verifies. No online or mobile-banking payment.
3. **Documents:** no PDF library. Separate print URLs (e.g. `/student/print-form.php`, `/student/print-receipt.php`, plus admin equivalents) styled with print CSS (A4) and a JS "Print / Save as PDF" button.
4. **Tailwind:** standalone CLI build.
5. **Departments:** Civil, Electrical, Power, Architecture, Mechanical, Computer Science & Technology (Bangla names seeded too).
6. **Shifts:** Morning, Day.
7. **Branding:** `logo.png` in project root (copied to `assets/img/`). Palette from the logo: green primary, red secondary/alerts, navy text/borders, white background.
8. Extra fields (photo, GPA, present/permanent address, waitlist, admin roles) are kept as listed above.
