# IMS — Build Phases

Table/API/role names match `architecture.md` and `database.md` exactly. Each phase produces a usable, demoable slice of the system.

---

## Phase 1 — Foundation and MVP

### Objectives
Stand up the Laravel 13 project with working auth and RBAC for all four roles, so every later phase has a role-aware foundation to build on.

### Features
- Laravel 13 project scaffolded, MySQL 8 connected, Vite build working.
- Laravel Breeze installed (Blade stack) for session auth.
- Spatie Laravel Permission installed; roles seeded: `admin`, `student`, `faculty_supervisor`, `company_mentor`.
- `users` table extended (phone, profile_image, is_active).
- Role-specific profile tables created (empty/stub): `students`, `faculty_supervisors`, `company_mentors` (linked 1:1 to `users`).
- Role-based post-login redirect + role-guarded route groups (`role:admin`, etc.).
- Base layout (Tailwind CSS + Bootstrap 5 + Bootstrap Icons via Vite, Alpine.js interactivity) with per-role dashboard shell (empty widgets).
- Admin can create users of any role manually (no Job Portal integration yet).

### Development Checklist
- [ ] `laravel new ims`, configure `.env`, MySQL connection
- [ ] Install & run `laravel/breeze` (Blade)
- [ ] Install `spatie/laravel-permission`, publish + run migrations
- [ ] Seed roles and a default Admin user (`RoleSeeder`, `AdminUserSeeder`)
- [ ] Migrations: extend `users`, create `students`, `faculty_supervisors`, `company_mentors` (profile-only, no FKs to internships yet)
- [ ] `RoleRedirectMiddleware` + route groups per role
- [ ] Base Blade layout + per-role dashboard views (static shells)
- [ ] Install Vite deps: Bootstrap 5, Bootstrap Icons, Tailwind CSS, Alpine.js (DataTables, Chart.js, SweetAlert2 not yet installed)
- [ ] Admin "Create User" flow (assign role at creation)
- [ ] PHPUnit installed, one smoke test per role login

### Database Tables Touched
`users`, `roles`, `permissions`, `model_has_roles`, `role_has_permissions`, `students`, `faculty_supervisors`, `company_mentors`

### APIs Touched
`POST /login`, `POST /logout`, `POST /forgot-password`, `GET /api/users`, `POST /api/users`, `PUT /api/users/{user}/roles`

### User Roles Involved
Admin (creates users), Student/Faculty Supervisor/Company Mentor (login only)

### Expected Output
A running IMS instance where all four roles can log in and land on their own (mostly empty) dashboard, with Admin able to provision accounts for any role.

---

## Phase 2 — Core Internship Management

### Objectives
Bring internship records to life: pull selected students from the Job Portal, let Admin build real internship records, and assign Faculty Supervisors and Company Mentors.

### Features
- `JobPortalService` (Laravel HTTP Client) + Sanctum token config for calling the Job Portal.
- `job_portal_sync_logs` table + sync UI ("Sync Now" button, sync history table).
- Import flow: pulled students → `students` rows (idempotent via `job_portal_student_id`) → draft `internships` rows (`status = pending_assignment`).
- `companies` CRUD (Admin).
- `internships` CRUD (Admin): link student, company, position, dates.
- Faculty Supervisor assignment (`faculty_supervisor_assignments`) with notification to the supervisor.
- Company Mentor management: Admin invites/creates mentor (`company_mentors` + `users`), links mentor to a company, then to an internship.
- Student dashboard now shows real internship data (read-only at this stage).

### Development Checklist
- [ ] `.env` config for `JOB_PORTAL_URL`, `JOB_PORTAL_TOKEN`
- [ ] `JobPortalService::pullSelectedStudents()` with retry/timeout/logging
- [ ] `job_portal_sync_logs` migration + `JobPortalSyncController`
- [ ] Admin "Sync Now" UI + sync history DataTable
- [ ] `companies` migration + CRUD (controller, Form Requests, Blade views)
- [ ] `internships` migration + CRUD, status enum (`pending_assignment`, `in_progress`, `pending_verification`, `disputed`, `completed`)
- [ ] `faculty_supervisor_assignments` migration + assignment UI + notification
- [ ] Company Mentor invite flow (creates `users` row with `company_mentor` role + `company_mentors` profile row + company link)
- [ ] `POST /api/internships/{internship}/assign-mentor`
- [ ] Student dashboard: internship summary, assigned supervisor, assigned mentor (read-only)
- [ ] Postman collection for Job Portal sync + internship CRUD endpoints

### Database Tables Touched
`companies`, `internships`, `faculty_supervisor_assignments`, `company_mentors`, `job_portal_sync_logs`

### APIs Touched
`POST /api/job-portal/sync`, `GET /api/job-portal/sync-logs`, `POST /api/job-portal/students/{jobPortalStudentId}/import`, `GET/POST/PUT/PATCH /api/internships*`, `GET/POST/PUT/DELETE /api/companies*`, `POST /api/company-mentors`, `PUT /api/company-mentors/{mentor}`, `POST /api/internships/{internship}/assign-mentor`, `POST /api/internships/{internship}/assign-supervisor`, `GET /api/faculty-supervisors/{supervisor}/students`

### User Roles Involved
Admin (drives everything), Student/Faculty Supervisor/Company Mentor (read-only visibility of their new assignments)

### Expected Output
A student selected on the Job Portal can be pulled into the IMS, turned into a full internship record, and have both a Faculty Supervisor and a Company Mentor attached — all traceable in the sync logs and assignment history.

---

## Phase 3 — Monitoring, Verification, and Documents

### Objectives
Activate the day-to-day monitoring loop: mentor verification, weekly reports, feedback, document upload/access control, and internship status/notifications.

### Features
- Company Mentor verification action (`internships.mentor_verified_at`), with `disputed` path if mentor rejects.
- Weekly report submission (Student) with configurable expected count derived from internship duration.
- Faculty Supervisor feedback on each weekly report.
- Faculty Supervisor progress-tracking view (per-student timeline).
- Document upload with strict role/type enforcement (`DocumentUploadPolicy`): Company Mentor → completion certificate, company evaluation report, other company docs; Student → weekly report attachments, other student docs only.
- Private-disk storage + signed, authorized download route.
- `evaluations` submission by Company Mentor.
- Database notifications wired for: assignment made, mentor verification completed/disputed, report submitted, feedback given, document uploaded, status changed.
- Internship completion flow: precondition checks surfaced in UI, Faculty "recommend completion," Admin final status change to `completed`.

### Development Checklist
- [ ] `POST /api/internships/{internship}/verify-student` + disputed-state handling + notification
- [ ] `weekly_reports` migration + Student submission form + validation (Form Request)
- [ ] `feedback` migration + Faculty Supervisor review UI
- [ ] `internship_documents` migration, `DocumentUploadPolicy`, MIME/size validation, UUID storage filenames
- [ ] Private `documents` disk config; signed `GET /documents/{document}/download` route + authorization check
- [ ] `evaluations` migration + Company Mentor evaluation form
- [ ] Notification classes (Laravel Database Notifications) for each event above + notification bell UI
- [ ] Completion precondition checklist component (mentor verified? cert present? eval report present? evaluation submitted? reports complete?)
- [ ] `PATCH /api/internships/{internship}/status` completion transition (Admin-only, logged)
- [ ] Faculty Supervisor "assigned students" progress dashboard (DataTable + Chart.js status breakdown)

### Database Tables Touched
`weekly_reports`, `feedback`, `internship_documents`, `evaluations`, `notifications`, `internships` (status/verification columns)

### APIs Touched
`POST /api/internships/{internship}/verify-student`, `GET/POST /api/internships/{internship}/weekly-reports`, `PUT /api/weekly-reports/{report}`, `POST /api/weekly-reports/{report}/feedback`, `POST/GET /api/internships/{internship}/documents`, `GET /documents/{document}/download`, `DELETE /api/documents/{document}`, `POST/GET /api/internships/{internship}/evaluations`, `PATCH /api/internships/{internship}/status`, `GET /api/notifications`, `PATCH /api/notifications/{id}/read`

### User Roles Involved
All four roles actively (this is the phase where Student, Faculty Supervisor, and Company Mentor move from "viewers" to full participants)

### Expected Output
A fully monitorable internship: mentor-verified, weekly-reported, faculty-reviewed, document-backed, and formally completable with a permanent record — matching the core feature requirement end-to-end.

---

## Phase 4 — Testing, Polish, and Scale

### Objectives
Harden the system for real use: security review, performance, UI polish, documentation, and deployment readiness.

### Features
- Full PHPUnit feature test suite covering auth, RBAC boundaries, document access control, and the Job Portal sync flow (mocked HTTP).
- Security review pass against `security.md` checklist.
- Query/index optimization for DataTables-backed listing endpoints (internships, students, documents).
- Chart.js dashboard refinements (Admin: internship status breakdown, sync health; Faculty Supervisor: reports due vs. submitted).
- API reliability: rate limiting on `/api/*`, structured logging per `error-handling.md`.
- Documentation: README, `.env.example`, deployment notes.
- Deployment prep: production `.env` checklist, storage symlink, queue worker (for notifications) configuration.

### Development Checklist
- [ ] Feature tests: role-based route access (403s for wrong role), document access control, mentor-only upload types, student-blocked upload types
- [ ] Feature tests: Job Portal sync (`Http::fake()`), idempotent re-import
- [ ] Run through `security.md` pre-launch checklist item by item
- [ ] Add DB indexes flagged in `database.md` (FKs, status columns, `job_portal_student_id`)
- [ ] `php artisan route:list` audit for missing middleware
- [ ] Rate limiting (`throttle:api`) on `/api/*`, stricter throttle on `/login`
- [ ] Centralized exception handling per `error-handling.md` (JSON vs. web responses)
- [ ] Chart.js dashboard widgets finalized for Admin and Faculty Supervisor
- [ ] README + `.env.example` + deployment doc written
- [ ] Queue worker configured for notification dispatch (`database` queue driver acceptable at this scale)

### Database Tables Touched
None new — indexes/constraints added to existing tables (`internships`, `internship_documents`, `weekly_reports`, `job_portal_sync_logs`)

### APIs Touched
All existing endpoints (test coverage + rate limiting applied), no new endpoints

### User Roles Involved
Admin (security/ops focus); all roles exercised through automated tests

### Expected Output
A tested, indexed, rate-limited, documented IMS ready for production deployment for one college, with a repeatable pre-launch checklist.

---

### Assumptions made in this file
- Phases are sequential but each is independently demoable, per the brief's requirement.
- Notification delivery uses Laravel's `database` channel only (no email/SMS channel build-out) since the brief specifies "Laravel Database Notifications" explicitly.
- Rate limiting and indexing are deferred to Phase 4 rather than done incrementally, to keep earlier phases focused on functional completeness first.
