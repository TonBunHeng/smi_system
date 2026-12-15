# Internship Information System (IIS): refactoring plan

Status: **approved 2026-12-15** with the recommended options (keep `intern`, one `registrations` table, print-to-PDF, backup command, no dark mode). Written 2026-12-15 from an inspection of the code, the migrations and the local database.

This plan turns the existing Smart Internship System into the Internship Information System described in the IIS specification. It reuses what already works and changes the project one phase at a time, with tests after each phase.

## 1. Existing system

### 1.1 Technology

| Layer | Current | Plan |
|---|---|---|
| Backend | Laravel 12, PHP 8.3+ | Keep |
| Database | MySQL in use; the tests run on SQLite | Keep both working |
| Web UI | Blade, Bootstrap 5 and custom CSS in `public/css/app.css` and `portal.css`, no build step | Keep Blade and Bootstrap; replace the custom CSS with one design system |
| Mobile API | Sanctum tokens, `/api/*`, students only | Keep every existing endpoint and response shape |
| Spreadsheets | OpenSpout, used for imports | Reuse for Excel and CSV exports |
| QR codes | bacon-qr-code, used for attendance | Keep |
| Localisation | `lang/km.json`, Khmer and English switched per session | Keep and extend |
| Tailwind and Vite | Installed, but the Blade pages don't use them | Leave alone; possibly remove later |

### 1.2 Roles today

`users.role` is a **MySQL `enum('admin','intern','supervisor')`**. `users.status` is a string: `active`, `pending`, `inactive` or `rejected`.

- **admin**: signs in at `/login`. Every admin has the same permissions, set in one shared row of the matrix.
- **supervisor** and **intern**: sign in at `/portal/login`. Only interns can use the mobile API.
- Permissions are a role × module matrix (`role_permissions`) covering 6 modules (users, companies, registrations, programs, reports, settings) and 4 actions. Any admin can edit the matrix, including the admin row.

### 1.3 What works and will be kept

These are covered by 21 passing feature tests (335 assertions).

- Web sign-in for admins and the portal, password reset and email verification.
- Student self-registration with admin approval, and Excel/CSV import of students and companies.
- Applications. Capacity-safe approval and direct assignment use row locks, so the last place can't be given out twice.
- Placements (`registrations`) with a supervisor and a cohort. Reports, meetings, evaluations, attendance, documents and certificates all link to the placement.
- Attendance: manual punch, or a signed 5-minute QR code. One shift per day.
- Weekly and final reports: draft, then pending, then approved or rejected, with supervisor feedback.
- Evaluations with three criteria scored 0–5, plus completion checks and certificate issue (UUID serial, printable).
- Private documents stored on the local disk with scoped downloads.
- Scoped chat between a student, their supervisor and admins.
- Per-user notifications, the admin notification feed and an hourly reminder command.
- Activity log written through model events.
- Data scoping. `Registration::visibleTo()` and `authorizeAccess()` stop students seeing other students' records and supervisors seeing students they aren't assigned. This is the core of the privacy rules and will be kept.

### 1.4 Gaps compared with the specification

| Area | Missing |
|---|---|
| Roles | Super Admin; admin permissions set by the Super Admin; administrator management |
| Academic | Academic years, departments and majors exist only as free text inside `cohorts` and `users.major`; there are no student groups |
| Lifecycle | No statuses for *under review*, *assigned*, *in progress* or *cancelled*; no supervisor assignment history; no admin step to verify completion |
| Monitoring | Admins can't correct attendance; no progress tracking; only one feedback field per report, with no history |
| Assessment | The three criteria are fixed table columns, so criteria can't be configured |
| Communication | No announcements; messages are never marked as read |
| Dashboards | Only the admin dashboard exists; students and supervisors land on a list of assignments |
| Profiles | No *My Profile* page on the web (the API has a read-only profile and CV upload) |
| Reports | Only a CSV export of report submissions; no student, supervisor, company, attendance, evaluation or cohort reports; no Excel or PDF |
| System admin | No backup procedure, no soft deletes and no restore |
| UI | No breadcrumbs; the palette and typography don't match the specification; some pages use the shared `generic.show` view as a placeholder |

### 1.5 Problems to fix while refactoring

1. **Deletes destroy history.** `programs.company_id` and `registrations.program_id` cascade on delete, so deleting a company removes its programs and their pending or rejected applications. Approved and completed placements are protected only by checks in the controllers.
2. **`users.role` is an enum**, so a new role such as `super_admin` needs a column change on MySQL first.
3. **Authorization is spread out.** It's split between route middleware, `Registration::authorizeAccess()` and `abort_unless` calls inside controllers. It should move into Laravel Policies, keeping the same rules.
4. **Navigation is built inside `layouts/app.blade.php`**, with role checks in the view.
5. **The timezone `Asia/Phnom_Penh` is hard-coded 29 times.** It belongs in configuration, as the specification asks for institutional date and time settings.
6. **`NotificationController@index` writes rows** on a GET request. That work should move to the scheduled `internships:remind` command.
7. **Some messages are hard-coded** in Khmer or English instead of going through `__()`.
8. **Several files are squashed onto single lines** (e.g. `User`, `Company`, `Setting`, `RolePermission`, `ProgramController`). Laravel Pint should be run as its own commit.
9. **Stale files:** `database/smart_internship.sql` is an old schema that no longer matches the migrations, `resources/views/welcome.blade.php` is unused, and `apply-update.bat` was a one-off script.
10. **The admin notification feed** (`user_id IS NULL`) is shared by all admins, so one admin reading an item marks it read for everyone.

## 2. Proposed architecture

### 2.1 Roles

| Role value | Shown as | Signs in at | Notes |
|---|---|---|---|
| `super_admin` | Super Admin | `/login` | New. Always has full access and can't be restricted. Manages administrators, permissions, settings and backups |
| `admin` | Admin | `/login` | Permissions set by the Super Admin |
| `supervisor` | Supervisor | `/portal/login` | Unchanged |
| `intern` | **Student** | `/portal/login` and the mobile API | **The stored value stays `intern`** so that the mobile app, tokens and API middleware keep working. Only the label changes to Student |

The existing admin account becomes `super_admin` during the migration.

### 2.2 Authorization

- **Permission matrix:** extended to the modules in the new admin sidebar (users, students, supervisors, administrators, companies, programs, applications, placements, academics, attendance, reports, evaluations, documents, certificates, communication, analytics, imports, activity log, settings, backup). The matrix applies to `admin` only. `super_admin` bypasses it. Student and supervisor access stays fixed in code: they are operational roles whose access is defined by their assignments, not by settings.
- **Policies:** each model gets a Laravel Policy (`RegistrationPolicy`, `ReportPolicy`, `DocumentPolicy`, …) that keeps today's scoping rules. Controllers call `$this->authorize()`.
- **Data scoping:** `Registration::visibleTo()` remains the single source of truth for which placements a user can see.

### 2.3 Code organisation

- `app/Services/`: lifecycle operations (`InternshipLifecycle`, `AttendanceService`, `EvaluationService`, `CertificateService`, `ReportExporter`), each wrapped in a database transaction. The existing `StudentWorkflow` gets split into these.
- `app/Enums/`: `Role`, `PlacementStatus`, `ReportStatus` and similar, with translated labels and colours for status badges.
- `app/Support/Navigation.php`: builds each role's sidebar groups (§4–6 of the specification) from the role and its permissions, instead of in the layout.
- `config/iis.php`: institution name, timezone (`Asia/Phnom_Penh`), date format and default academic year.
- Form Requests for validation on the larger forms.

### 2.4 User interface

- **Layout:** a fixed vertical sidebar with grouped navigation, a simple header (page title, breadcrumbs, notifications, account), and the content area.
- **Reusable Blade components:** `x-page-header`, `x-breadcrumbs`, `x-data-table` (with a search and filter bar and pagination), `x-status-badge`, `x-form.field`, `x-confirm-dialog`, `x-stat` and `x-empty-state`.
- **Palette:** Navy `#192D40`, Teal `#2F7770`, Background `#F4F6F8`, Surface `#FFFFFF`, Text `#263238`, Border `#D9E0E5`. Border radius of at most 4px. No gradients, glassmorphism or decorative animation.
- **Fonts:** Inter (bundled under `public/lib`, as Work Sans is today), falling back to Arial. Noto Sans Khmer stays for Khmer text.
- **Accessibility:** aims for WCAG 2.2 AA: visible focus, labelled controls, text contrast of at least 4.5:1 (checked for every palette pairing), table headers and skip links.
- Existing pages move to the new layout one module at a time. Dark mode is dropped unless you want to keep it.

## 3. Database changes

Every change is a new migration. No existing migration is edited and no data is deleted.

| # | Change | Data migration |
|---|---|---|
| D1 | `users.role` enum → `string(20)`, plus an index on (`role`, `status`) | Existing values are kept; the single admin becomes `super_admin` |
| D2 | `academic_years` (name, starts_on, ends_on, is_current), `departments` (code, name), `majors` (department_id, code, name) | Filled from the distinct values in `cohorts` and `users.major` |
| D3 | `cohorts` gains `academic_year_id`, `department_id` and `major_id`; the old text columns are kept until later. A cohort serves as the **student group** | Linked through D2 |
| D4 | `users` gains `department_id`, `major_id` and `cohort_id` (students); `users.major` is kept for the API | Matched by name where the match is unambiguous |
| D5 | `registrations.status` adds `under_review`, `assigned`, `in_progress` and `cancelled`; new columns `reviewed_at`, `reviewed_by`, `started_at`, `verified_at`, `verified_by` and `cancelled_reason` | `approved` with a supervisor → `assigned`, or `in_progress` once attendance exists; other values unchanged. The API still reports `approved` for `assigned` and `in_progress`, so the mobile app is unaffected |
| D6 | `supervisor_assignments` (registration_id, supervisor_id, assigned_by, assigned_at, ended_at) for assignment history | One row for each placement that currently has a supervisor |
| D7 | `report_feedback` (report_id, author_id, decision, comment) | Each non-empty `reports.feedback` becomes one row; the column is kept |
| D8 | `evaluation_criteria` (name, description, max_score, weight, active, sort) and `evaluation_scores` (evaluation_id, criterion_id, score) | The three current criteria become seeded rows, and existing scores are copied into `evaluation_scores`. The old columns are kept for the API |
| D9 | `announcements` (title, body, audience, published_at, author_id) | — |
| D10 | `notification_reads` (notification_id, user_id) so each admin has their own read state on the shared feed | — |
| D11 | Soft deletes (`deleted_at`) on `users`, `companies`, `programs`, `registrations` and `documents` | — |
| D12 | Cascading foreign keys `programs.company_id` and `registrations.program_id` → `restrictOnDelete` (deletes become soft deletes) | — |
| D13 | Activity log gains `changes` (JSON of before and after values, with passwords and tokens removed), `ip` and an index on `subject` + `reference` | — |
| D14 | Indexes on `reports(status, type)`, `attendances(work_date)`, `meetings(starts_at)` and `app_notifications(user_id, read_at)` | — |

## 4. Implementation roadmap

Each phase ends with tests passing on SQLite, a check that the migration runs on MySQL against a copy of the current data, and a commit. The order is chosen so that earlier phases unblock later ones.

| Phase | Scope | Depends on |
|---|---|---|
| **0. Baseline** | Commit the current fixes; run Pint as its own commit; remove stale files; add `config/iis.php` and replace the hard-coded timezone | — |
| **1. Roles and RBAC** | D1; `super_admin`; extended permission modules; Policies; administrator management; Super Admin–only access to permissions, settings and backups; tests for every role against every module | 0 |
| **2. Layout and design system** | New layout, `Navigation` class, Blade components, palette, typography, breadcrumbs. Pages move over module by module from here on; the first ones are dashboards and users | 1 |
| **3. Academic management** | D2–D4; pages for academic years, departments, majors and cohorts/groups; student profile fields | 2 |
| **4. Internship lifecycle** | D5, D6, D12; `InternshipLifecycle` service (a state machine with permitted transitions); separate pages for applications, placements and supervisor assignments; cancellation; admin verifies completion | 3 |
| **5. Monitoring** | Attendance management (admin corrections, recorded in the audit log), internship schedule, progress tracking, separate weekly and final report pages, D7 feedback threads | 4 |
| **6. Assessment** | D8; criteria management; scoring by criterion; final results; the existing evaluation flow is kept | 4 |
| **7. Documents and certificates** | Document management with D11; certificate management; a public page to verify a certificate by its serial | 4 |
| **8. Communication** | D9 announcements, D10 read state, messages marked as read, the GET side effect moved into the scheduler | 2 |
| **9. Dashboards and profiles** | Admin, student and supervisor dashboards built from real data; *My Profile* for all roles | 4–6 |
| **10. Reports and exports** | Student, supervisor, company, attendance, evaluation, completion and cohort reports, exported to CSV and Excel (OpenSpout) and PDF | 4–6 |
| **11. System administration** | D13 audit details, D14 indexes, settings (institution, academic year, date format), backup command and procedure, restore for soft-deleted records | 1 |
| **12. Hardening and QA** | Security review, an accessibility pass, a full test matrix (specification §14), updated README and deployment notes | all |

### 4.1 Decisions to confirm before Phase 1

1. **Role value:** keep `intern` internally and show it as *Student* (recommended, so nothing breaks), or rename it to `student`, which needs a coordinated release of the mobile app.
2. **Applications and placements:** keep one `registrations` table with a richer status lifecycle (recommended; no duplicated data and the API stays the same), or split it into separate `applications` and `placements` tables.
3. **PDF export:** a print-optimised HTML page saved as PDF from the browser (recommended, because it renders Khmer correctly), or a server-side PDF library. Common choices such as dompdf don't shape Khmer script properly.
4. **Backups:** a scheduled `mysqldump` artisan command writing to private storage, with a list of backups that only the Super Admin can see (recommended), or leaving backups to the hosting provider.
5. **Dark mode:** drop it, or keep it in the new design.
