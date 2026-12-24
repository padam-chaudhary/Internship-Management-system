# IMS — Security

Applies to Laravel 13, MySQL 8.3, Laravel Sanctum, Blade, Bootstrap 5, and the REST API integration with the College Job Portal. Role slugs and table/API names match `architecture.md` and `database.md`.

## 1. Authentication

- **Laravel Breeze** provides session-based web authentication for all four roles (Admin, Student, Faculty Supervisor, Company Mentor) through a single shared login form — the `users` table is role-agnostic, and role is resolved post-login via Spatie.
- **Password hashing:** bcrypt (Laravel default `Hash::make`), minimum password policy enforced via `Password::min(8)->letters()->mixedCase()->numbers()` on registration/reset/admin-created-account forms.
- **Session authentication** for the IMS web application: standard Laravel session driver (`database` recommended over `file` for this scale, so sessions survive app restarts/deploys cleanly).
- **Sanctum authentication** for API communication: used exclusively for (a) the Job Portal's service token calling `/api/job-portal/*`, and (b) the in-app Blade+Fetch calls to `/api/*` via Sanctum's stateful-domain session guard — no separate bearer tokens issued to human users in v1.
- **Company Mentor login:** account created by Admin (invite flow), mentor sets their own password via a signed, expiring password-set link — mentors never self-register.
- **Student login:** account created automatically on import from the Job Portal (temporary password / password-set link sent), consistent with mentor onboarding.
- **Faculty Supervisor login:** account created by Admin, same password-set link pattern.
- **Admin login:** seeded initial Admin account for setup; subsequent Admin accounts created by an existing Admin only (no public admin registration route).

## 2. Authorization

- **Spatie Laravel Permission** drives RBAC. Four roles: `admin`, `student`, `faculty_supervisor`, `company_mentor`.
- Permissions are granular and grouped by resource, e.g.: `students.import`, `internships.create`, `internships.update`, `internships.change-status`, `companies.manage`, `supervisors.assign`, `mentors.manage`, `documents.upload.official`, `documents.upload.student`, `documents.verify`, `documents.download`, `reports.submit`, `reports.review`, `evaluations.submit`, `notifications.manage-own`.
- Role-to-permission mapping is seeded (`RolePermissionSeeder`) and is the single source of truth — permissions are never checked by role name directly in business logic, only by permission name, so role composition can change without code changes.
- **Object-level authorization** (a Faculty Supervisor may only review *their assigned* students' reports; a Company Mentor may only act on *their own* internships) is enforced via Laravel **Policies** (`InternshipPolicy`, `WeeklyReportPolicy`, `DocumentPolicy`, `EvaluationPolicy`), not just role/permission middleware — role middleware alone cannot express "this Faculty Supervisor, this student."

### Admin
- Manages the overall system (users, roles, settings).
- Imports selected students from the Job Portal.
- Manages companies.
- Assigns Faculty Supervisors and links Company Mentors.
- Manages internship records and status (including final completion).
- **Cannot** generate internship certificates — no such feature exists.

### Student
- Views own internship data, assigned supervisor, assigned mentor.
- Submits permitted weekly reports (and student-permitted document types only).
- Views feedback and documents related to their own internship.
- **Cannot** upload official company verification documents (`completion_certificate`, `company_evaluation_report`, `other_company_document`) — enforced in both `DocumentPolicy` and the upload Form Request's type whitelist per role.

### Faculty Supervisor
- Views assigned students only (`InternshipPolicy::view` checks `faculty_supervisor_id` match).
- Reviews weekly reports for assigned students.
- Provides feedback.
- Monitors progress; recommends completion.

### Company Mentor
- Logs in with their own account.
- Accesses only their assigned student's internship information (`company_mentor_id` scope on every relevant query, not just the UI).
- Verifies the student works at the company.
- Enters/confirms mentor information.
- Uploads completion certificates and company evaluation reports.
- **Cannot** access unrelated student records — any attempt to view/act on an internship outside their assignment returns `403`, checked in `InternshipPolicy` before any controller logic runs.

## 3. Input Validation

- All writes go through **Form Request** classes (`StoreInternshipRequest`, `UploadDocumentRequest`, etc.) — no raw `$request->all()` mass-fill without an explicit `$fillable` allowlist on the model.
- API request validation mirrors web validation (shared Form Request classes used by both web and API routes where the underlying data shape is identical).
- **File validation:** `mimes:` whitelist per document type (e.g. `pdf,jpg,jpeg,png` for certificates/reports), `max:` size limit (10MB default, configurable), and `mimetypes:` (server-side content sniffing, not just extension) to prevent extension spoofing.
- **Secure filename handling:** original filename stored as a DB column for display only; the actual stored file uses a generated UUID + validated extension, preventing path traversal and executable-name tricks (e.g. `cert.pdf.php`).
- **Input sanitization:** Laravel's Blade `{{ }}` auto-escaping for all output; Eloquent's parameter binding for all queries (no raw string-concatenated SQL anywhere in the codebase).

## 4. Secrets

- `.env` holds all secrets: `APP_KEY`, `DB_*` credentials, `JOB_PORTAL_URL`, `JOB_PORTAL_TOKEN`, mail credentials.
- `.env` is git-ignored; `.env.example` (with placeholder values only) is committed instead.
- Sanctum tokens (including the Job Portal integration token) are stored hashed in `personal_access_tokens` — the plaintext token is shown to Admin exactly once at creation/rotation time.
- `APP_KEY` set via `php artisan key:generate` per environment, never reused across dev/staging/production.
- No secrets are ever logged (log context is explicitly scrubbed of token/password fields in the exception handler — see `error-handling.md`).

## 5. Transport and Headers

- **HTTPS enforced in production** (`URL::forceScheme('https')` in `AppServiceProvider` when `app()->environment('production')`, plus HSTS header).
- **CSRF protection:** Laravel's default `VerifyCsrfToken` middleware active on all web routes; API routes under `/api/*` are stateless (Sanctum token or service token) and exempted, as is standard.
- **Secure cookies:** `SESSION_SECURE_COOKIE=true` in production, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`.
- **Security headers:** `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, and a baseline `Content-Security-Policy` set via a small custom middleware (`SecurityHeaders`) applied globally.

## 6. API Security

- **Sanctum authentication** required on all `/api/*` routes (`auth:sanctum` middleware) — no unauthenticated API endpoints.
- **Token abilities:** the Job Portal's token carries only the `job-portal:sync` ability; the `ability:job-portal:sync` middleware rejects any other use of that token even against valid routes.
- **Rate limiting:** `throttle:60,1` default on `/api/*`; stricter `throttle:5,1` on `/login` and password-reset routes to slow credential-stuffing/brute-force attempts.
- **API authorization:** every `/api/*` controller action still passes through the relevant Policy — Sanctum authentication proves *who*, Policies decide *what they can touch*.
- **Request validation:** identical Form Request validation as web routes (see §3).
- **Logging failed authentication attempts:** failed login attempts and failed Sanctum token checks are logged with timestamp, IP, and attempted identifier (not password) to a dedicated `auth` log channel for later review.

## 7. File Security

- **Private storage** (`documents` disk, outside `public/`) for all official internship documents — no document is ever placed on the `public` disk.
- **Authorization before download:** `GET /documents/{document}/download` runs `DocumentPolicy::download` (role + ownership/assignment check) before streaming the file; there is no direct, guessable public URL to any document.
- **Students cannot access unauthorized documents** — scoped to `internship_id` matching their own `students.id`, enforced in the Policy, not just a route parameter check.
- **Company Mentors can only access documents related to assigned students** — scoped to `company_mentor_id` matching the internship's current mentor.
- **Prevent executable file uploads:** MIME/extension whitelist excludes all executable and script types (`.php`, `.exe`, `.sh`, `.js`, etc.); uploaded files are stored outside any web-servable directory regardless, as defense in depth.

## 8. Database Security

- **Foreign keys** enforced at the MySQL level for every relationship in `database.md` (InnoDB, `ON DELETE RESTRICT`/`NO ACTION` for historical tables as documented).
- **Unique constraints** on `users.email`, `students.job_portal_student_id`, `students.student_id_number`, `companies.name`, and the `(internship_id, week_number)` composite on `weekly_reports`.
- **Validation** at both the Form Request layer (before the query runs) and the DB constraint layer (as a backstop).
- **Mass assignment protection:** every Eloquent model declares an explicit `$fillable` array — no `$guarded = []`.
- **Eloquent ORM** used for all data access; the one place raw SQL might be tempting (report aggregation for dashboards) uses the query builder with bound parameters, never string concatenation.
- **Protection against SQL injection:** consistent use of Eloquent/query builder parameter binding across the codebase; code review checklist item to reject any raw `DB::statement`/`DB::select` with interpolated variables.

## 9. Pre-Launch Security Checklist

- [ ] `APP_DEBUG=false` in production `.env`
- [ ] `APP_ENV=production`
- [ ] Unique, non-default `APP_KEY` generated for production
- [ ] HTTPS enforced + HSTS header active
- [ ] `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`
- [ ] All routes audited (`route:list`) for missing `auth`/`role`/`can` middleware
- [ ] Every controller action verified against its Policy (manual review pass)
- [ ] Document download route confirmed to reject cross-role/cross-assignment access (tested, not assumed)
- [ ] Rate limiting active on `/login` and `/api/*`
- [ ] Job Portal Sanctum token scoped to `job-portal:sync` only, confirmed via test call against a non-sync endpoint (expect `403`)
- [ ] `.env` confirmed git-ignored; no secrets in repo history
- [ ] File upload MIME/size/extension validation tested with a spoofed-extension file
- [ ] Database backups scheduled (internship data must never be lost)
- [ ] Security headers verified (`X-Frame-Options`, `X-Content-Type-Options`, CSP) via response inspection
- [ ] Failed-login and failed-auth logging confirmed writing to the `auth` log channel
- [ ] Default/seeded Admin password rotated before go-live

---

### Assumptions made in this file
- Session driver is assumed to be `database` for production-readiness (survives deploys), though the brief only specifies Breeze session auth generally.
- A custom lightweight `SecurityHeaders` middleware is assumed for CSP/security headers since Laravel 12 doesn't ship one by default and no third-party package was specified.
- Rate limit numbers (`60,1` general API, `5,1` login) are reasonable defaults, not values specified in the brief — flagged as tunable.
