# FEATURES.md — Feni Polytechnic Institute Admission System

Status legend: ☐ planned. Items marked  are assumptions awaiting confirmation (see "Open questions").

## 1. Roles
| Role | Language | Login |
|---|---|---|
| Visitor | Bangla | none |
| Student | Bangla | SSC **Passing Year** + SSC **Roll No** + **Security Key** |
| Admin | English | **Username** + **Password** (hashed) |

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
- ☐ Payment info: fee amount, payment status (Unpaid / Submitted / Verified), and form to submit payment method + transaction ID + date .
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
- ☐ **Settings / master data**: departments (name bn/en, seats, active), shifts, boards, fee amount, admission session (year, open/close dates), instructions text, institute info.
- ☐ **Admin users**: create/disable admins, reset password; roles `super_admin`, `staff` .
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
`admins`, `departments`, `shifts`, `boards`, `admission_sessions`, `applications` (personal + SSC + dept/shift + status + credentials), `application_status_history`, `payments`, `receipts`, `settings`, `login_attempts`, `activity_logs`.

## 9. Delivery phases
1. **Foundation** — folder structure, config, PDO bootstrap, schema + seed, i18n helper, session/CSRF/auth core, Tailwind setup, base layouts.
2. **Public + Admission** — home page, registration form, validation, photo upload, account creation, success page.
3. **Student panel** — login, dashboard, status view, payment submission, key change.
4. **Admin panel (core)** — login, dashboard, application list/detail, status change, payment verification.
5. **Documents** — admission form and money receipt (print/PDF) for student and admin.
6. **Admin (management)** — master data/settings, admin users, CSV export, activity log.
7. **Hardening & QA** — security review, responsive/accessibility pass, sample data, README/setup guide.

## 10. Confirmed decisions
1. **Security key is auto-generated** after registration completes (random, e.g. 8 chars, no ambiguous characters). Shown **once** on the success page with a copy button and a warning that the student is responsible for saving it. Stored hashed only; it cannot be recovered. Login = SSC passing year + SSC roll + security key. (Admin can regenerate a new key for a student on request; old key is invalidated.)
2. **Payment:** manual. Student enters transaction ID, admin verifies.
3. **Documents:** no PDF library. Separate print URLs (e.g. `/student/print-form.php`, `/student/print-receipt.php`, plus admin equivalents) styled with print CSS (A4) and a JS "Print / Save as PDF" button.
4. **Tailwind:** standalone CLI build.
5. **Departments:** Civil, Electrical, Power, Architecture, Mechanical, Computer Science & Technology (Bangla names seeded too).
6. **Shifts:** Morning, Day.
7. **Branding:** `logo.png` in project root (copied to `public/assets/img/`). Palette from the logo: green primary, red secondary/alerts, navy text/borders, white background.
8. Extra fields (photo, GPA, present/permanent address, waitlist, admin roles) are kept as listed above.
