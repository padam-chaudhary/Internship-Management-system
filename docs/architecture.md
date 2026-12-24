# IMS — Architecture

## 1. System Overview

The Internship Management System (IMS) is a Laravel 13 web application that manages the **post-selection** internship lifecycle for a single college. It does not run job postings, applications, or shortlisting — that remains the responsibility of the existing **College Job Portal**. Once a student is selected for an internship on the Job Portal, the IMS takes over: importing the student, assigning a Faculty Supervisor, onboarding a Company Mentor, tracking weekly progress, collecting company-side verification and documents, and preserving a permanent, auditable internship record.

## 2. Project Purpose

- Give the college one trustworthy system of record for "what happened during the internship," separate from "how the student got the internship."
- Give Company Mentors a first-class, authenticated role so that company-side verification and documents come from the company itself, not from the student.
- Give Faculty Supervisors a monitoring and feedback workflow with visibility into weekly reports and mentor verification.
- Keep the system scoped to one college, integrating with exactly one existing Job Portal via REST API — no multi-tenant or marketplace ambitions in v1.

## 3. User Roles and Responsibilities

| Role | Summary | Key Responsibilities |
|---|---|---|
| **Admin** | College staff operating the IMS | Import selected students, manage companies, assign Faculty Supervisors, manage Company Mentor accounts, manage internship records/status, manage system settings. Cannot generate certificates. |
| **Student** | Selected intern | View internship details, supervisor, mentor, submit weekly reports, view feedback and documents. Cannot upload official company verification documents. |
| **Faculty Supervisor** | College academic staff | View assigned students, review weekly reports, give feedback, monitor progress, recommend completion. |
| **Company Mentor** | Company-side supervisor, has own login | Verify student is working at the company, confirm mentor info, upload completion certificate and company evaluation report, submit company-side evaluation. |

Role storage: Spatie `roles` — `admin`, `student`, `faculty_supervisor`, `company_mentor` (slugs used consistently across all six documents).

## 4. Technology Stack

| Layer | Technology | Reason |
|---|---|---|
| Backend framework | Laravel 13 (PHP 8.3+) | Mature MVC, Eloquent ORM, first-party auth/API tooling, matches the Job Portal's stack for easier integration conventions. |
| Database | MySQL 8 | Reliable relational engine, strong FK/constraint support needed for auditable records, widely supported on Laragon/production hosts. |
| Frontend templating | Blade | Native to Laravel, server-rendered, low overhead for an internal college tool. |
| CSS/UI | Tailwind CSS + Bootstrap 5 (hybrid) | Tailwind utilities for custom components; Bootstrap 5 + Bootstrap Icons available via Vite for shared UI. |
| Interactivity | JavaScript ES6 + Fetch API + Alpine.js | Native browser APIs plus Alpine.js for lightweight client-side interactivity. |
| Tables | Tailwind / Alpine.js (native tables) | Sorting/searching handled client-side with Alpine; DataTables not yet installed. |
| Charts | Chart.js (planned, not yet installed) | Lightweight dashboard visualizations; not yet wired into package.json/views. |
| Icons | Bootstrap Icons | Consistent icon set, no extra dependency weight. |
| Alerts/confirmations | SweetAlert2 (planned, not yet installed) | Clear confirmation flows; not yet wired into package.json/views. |
| Web auth | Laravel Breeze | Session-based login scaffolding for the four roles, minimal and auditable. |
| API auth | Laravel Sanctum | Token-based auth for the Job Portal↔IMS REST integration and any first-party SPA/mobile use later. |
| Authorization | Spatie Laravel Permission | Battle-tested RBAC, maps cleanly to the four roles and their distinct permission sets. |
| HTTP client (outbound) | Laravel HTTP Client | Used by IMS to call the Job Portal's REST API (pull/verify selected students). |
| File storage | Laravel Storage | Private disk for official internship documents; public disk for profile images. |
| PDF | barryvdh/laravel-dompdf | Generates internship summary/report PDFs where needed (not certificates — those are uploaded by mentors, not generated). |
| Notifications | Laravel Database Notifications | In-app notification center per role, no external dependency for v1. |
| Build tooling | Vite, npm, Node.js | Laravel 13 default asset pipeline. |
| Testing | PHPUnit / Laravel testing tools, Postman | Feature/unit tests for app logic; Postman for exercising the Job Portal↔IMS API contract. |
| VCS / local dev | Git, GitHub, Laragon, VS Code | Standard Laravel local dev loop. |

## 5. System Architecture

The IMS is a standalone Laravel monolith (MVC + Blade), **not** a package or module inside the Job Portal. It has its own database, its own `users` table, its own auth sessions, and its own Sanctum tokens. The only coupling to the Job Portal is a REST API contract.

```
┌─────────────────────────┐        REST API (Sanctum token)        ┌──────────────────────────┐
│   College Job Portal     │ ─────────────────────────────────────▶ │   Internship Mgmt System  │
│ (jobs, applications,     │ ◀───────────────────────────────────── │  (post-selection lifecycle)│
│  selection/shortlisting) │        Selected-student payloads        │  Laravel 12 monolith       │
└─────────────────────────┘                                          └──────────────────────────┘
        Owns:                                                              Owns:
   - job postings                                                    - internship records
   - applications                                                    - faculty/mentor assignment
   - selection/shortlist                                             - weekly reports & feedback
                                                                       - mentor verification
                                                                       - documents & evaluations
```

## 6. Relationship Between the Job Portal and the IMS

- The Job Portal is the **source of truth** for "who applied and who was selected."
- The IMS is the **source of truth** for "what happened after selection."
- The IMS never writes back into the Job Portal — it is a one-directional pull (Job Portal → IMS) for selected-student data, plus an optional sync-status callback for import confirmation.
- A student's Job Portal identity is linked in the IMS via a stored `job_portal_student_id`, so re-syncs are idempotent (no duplicate imports).
- The IMS does not duplicate job/application data — only the minimal profile and selection data needed to create an internship record.

## 7. Data-Flow Diagram

```
College Job Portal (selection confirmed)
        │
        │  GET /api/job-portal/selected-students  (Sanctum bearer token, IMS as client)
        ▼
IMS: JobPortalSyncController → JobPortalService
        │
        │  maps payload → students + internships (draft) tables
        ▼
IMS Database (students, internships[status=pending_assignment])
        │
        │  Admin assigns Faculty Supervisor + creates internship record fields
        ▼
internships[status=in_progress], faculty_supervisor_assignments
        │
        │  Admin adds/links Company Mentor (existing or invites new mentor user)
        ▼
company_mentors ↔ internships
        │
         │  Company Mentor logs in, verifies student, uploads documents
         ▼
documents, internships.mentor_verified_at
         │
         │  Student submits weekly_reports; Faculty Supervisor reviews → feedback
         ▼
weekly_reports, feedback
        │
        │  Mentor submits evaluations; Admin/Faculty confirm completion criteria met
        ▼
internships[status=completed], evaluations
        │
        │  Record retained permanently (no auto-deletion)
        ▼
Historical internship record
```

## 8. Complete Internship Workflow

1. Student applies and is selected via the **Job Portal** (outside IMS scope).
2. IMS pulls selected-student data via REST API (`JobPortalService`).
3. Admin reviews and imports/syncs the student into IMS (`students` + draft `internships` row, status `pending_assignment`).
4. Admin creates/edits the internship record (company, position, dates).
5. Admin assigns a Faculty Supervisor (`faculty_supervisor_assignments`), status → `in_progress`.
6. Student logs in, reviews/completes their internship info (position, dates, company details already largely set by Admin).
7. Admin links a Company Mentor to the internship (creates the mentor's user account + `company_mentors` profile if new).
8. Company Mentor logs in, confirms/edits mentor info, verifies the student is actually working there (`internships.mentor_verified_at`), status → `pending_verification` until confirmed.
9. Company Mentor uploads the Completion Certificate and Company Evaluation Report as the internship progresses/concludes.
10. Faculty Supervisor monitors progress; Student submits `weekly_reports` (stored in `reports`); Faculty Supervisor leaves `feedback` on each.
11. Company Mentor submits a formal `evaluations` entry.
12. Admin/Faculty Supervisor confirm all completion criteria (mentor verification done, required documents present, evaluation submitted) and mark internship `completed`.
13. Record is retained indefinitely for historical reference — no destructive cleanup job exists in v1.

## 9. Authentication Flow

- **Web (Admin, Student, Faculty Supervisor, Company Mentor):** Laravel Breeze session auth. Single login page, single `users` table; post-login redirect is role-based (`RoleRedirectMiddleware` sends each role to its own dashboard route).
- **API (Job Portal → IMS):** The Job Portal is issued a **Sanctum personal access token** scoped to a dedicated service account (`job_portal_integration`) with token ability `job-portal:sync`. Every IMS API endpoint under `/api/job-portal/*` requires `auth:sanctum` + ability check.
- Company Mentor accounts are created by Admin (invite flow: system generates a temporary password / password-set link) — mentors do not self-register, preserving traceability of who granted access.

## 10. Role-Based Authorization Flow

```
Request → auth (session or sanctum) → Spatie role/permission middleware → Policy (object-level) → Controller
```

- Middleware `role:admin`, `role:student`, `role:faculty_supervisor`, `role:company_mentor` guard route groups.
- Fine-grained permissions (e.g. `internships.assign-supervisor`, `documents.verify`, `reports.review`) are checked via Spatie `can:` middleware/Policies for actions within a role (e.g. Faculty Supervisor can only review reports for *their assigned* students — enforced in `WeeklyReportPolicy`, not just role middleware).
- Company Mentors are additionally scoped to `company_mentor_id` on every query — they can never list or view internships/documents outside their own assignments, enforced at the Policy + query-scope level, not just the UI.

## 11. Company Mentor Verification Flow

```
Admin links Company Mentor to internship
        ↓
Mentor logs in → sees pending verification task on dashboard
        ↓
Mentor confirms: "Student is currently working at [Company]" (with start date confirmation)
        ↓
internships.mentor_verified_at = now(), internships.mentor_verified_by = mentor user id
        ↓
Notification sent to Admin + Faculty Supervisor: "Mentor verification complete"
        ↓
Internship status moves from pending_verification → in_progress (monitoring phase)
```

If a mentor disputes/rejects (student not actually present), `internships.status` is set to `disputed` and Admin is notified for manual resolution — this prevents an internship from silently proceeding without genuine company confirmation.

## 12. Document Upload and Verification Flow

- Two upload paths, strictly separated by role:
  - **Company Mentor** → `documents` with `document_type` in {`completion_certificate`, `company_evaluation_report`, `other_company_document`}. Enforced server-side in `DocumentPolicy` — the API rejects a student attempting to upload these types with `403`.
  - **Student** → `documents` with `document_type` in {`weekly_report_attachment`, `other_student_document`} only. Weekly reports themselves are a separate `reports` table; attachments reference the report.
- All files are stored on Laravel's **private** disk (`local`/`documents` disk), never `public`. Download requires a signed, authorization-checked route (`GET /documents/{document}/download`) — no direct storage URLs are ever exposed.
- MIME type and size are validated at upload (Form Request), and the original filename is stored separately from the generated storage filename (UUID-based) to prevent path traversal / executable-extension tricks.
- Admin can view all documents; Faculty Supervisor can view documents for assigned students; Company Mentor can view/upload documents only for their own assigned internships; Student can view (not upload) mentor-provided documents plus their own attachments.

## 13. Internship Completion Flow

```
Preconditions checked (system + Admin/Faculty review):
  - mentor_verified_at IS NOT NULL
  - completion_certificate document present
  - company_evaluation_report document present
  - at least one evaluations record submitted
  - all required weekly_reports submitted (per internship duration) OR Admin override with reason
        ↓
Faculty Supervisor marks "ready for completion" (recommendation)
        ↓
Admin performs final status change: internships.status = 'completed', completed_at = now()
        ↓
Record becomes read-only for edits (documents/reports remain viewable), retained permanently
```

No certificate is generated by the system — completion only *checks for the presence* of the mentor-uploaded certificate; it never creates one.

## 14. REST API Integration Architecture

```
College Job Portal
    ↓ (Job Portal calls out, or IMS polls — see below)
Secure API Authentication (Sanctum bearer token, IMS-issued to Job Portal service account)
    ↓
IMS API (/api/job-portal/*)
    ↓
Selected Student Data (validated, mapped payload)
    ↓
IMS User/Internship Record (students + internships rows, idempotent on job_portal_student_id)
```

Chosen integration direction for v1: **IMS pulls from the Job Portal** (`JobPortalService` calls the Job Portal's `GET /api/selected-students` on an Admin-triggered "Sync Now" action, plus an optional scheduled job). This keeps the IMS in control of when imports happen, which matches the workflow where Admin reviews before importing. A push-based webhook from the Job Portal is noted as a future option (see Open Questions).

### 15. Full API List

**A. APIs belonging to the existing College Job Portal** (external system, IMS is a *client* of these — documented here only for integration clarity, not implemented in this repo):

| Method | Route | Purpose | Auth | Role |
|---|---|---|---|---|
| GET | `/api/selected-students` | List students selected/shortlisted since a given timestamp | Sanctum (token issued to IMS) | Job Portal service |
| GET | `/api/selected-students/{id}` | Get single selected student detail | Sanctum | Job Portal service |
| POST | `/api/selected-students/{id}/ack` | (optional) IMS acknowledges import so Job Portal can flag as synced | Sanctum | Job Portal service |

**B. APIs belonging to the IMS**

*Auth*

| Method | Route | Purpose | Auth | Role |
|---|---|---|---|---|
| POST | `/login` | Web session login (Breeze) | Guest | All |
| POST | `/logout` | Web session logout | Session | All |
| POST | `/forgot-password` | Password reset request | Guest | All |

*User & role management*

| Method | Route | Purpose | Auth | Role |
|---|---|---|---|---|
| GET | `/api/users` | List users (filter by role) | Sanctum/session | Admin |
| POST | `/api/users` | Create user (e.g. Faculty Supervisor, Company Mentor invite) | Sanctum/session | Admin |
| PUT | `/api/users/{user}` | Update user | Sanctum/session | Admin |
| PATCH | `/api/users/{user}/deactivate` | Deactivate user account | Sanctum/session | Admin |
| PUT | `/api/users/{user}/roles` | Assign/change role | Sanctum/session | Admin |

*Job Portal ↔ IMS sync*

| Method | Route | Purpose | Auth | Role |
|---|---|---|---|---|
| POST | `/api/job-portal/sync` | Trigger pull of newly selected students from Job Portal | Sanctum/session | Admin |
| GET | `/api/job-portal/sync-logs` | View sync history/results | Sanctum/session | Admin |
| POST | `/api/job-portal/students/{jobPortalStudentId}/import` | Import one selected student into IMS | Sanctum/session | Admin |

**C. APIs used for communication between the Job Portal and IMS** (client calls made *by* the IMS *to* the Job Portal, using Laravel HTTP Client + the Job Portal's token):

| Method | Target Route (on Job Portal) | Purpose | Auth |
|---|---|---|---|
| GET | `{JOB_PORTAL_URL}/api/selected-students` | Pull selected students | Sanctum bearer (Job Portal-issued token to IMS) |
| POST | `{JOB_PORTAL_URL}/api/selected-students/{id}/ack` | Confirm import | Sanctum bearer |

*Internship management*

| Method | Route | Purpose | Auth | Role |
|---|---|---|---|---|
| GET | `/api/internships` | List internships (scoped by role) | Sanctum/session | Admin, Faculty Supervisor (own), Student (own), Company Mentor (own) |
| POST | `/api/internships` | Create internship record | Sanctum/session | Admin |
| GET | `/api/internships/{internship}` | View internship detail | Sanctum/session | Admin, assigned Faculty Supervisor, owning Student, assigned Company Mentor |
| PUT | `/api/internships/{internship}` | Update internship record | Sanctum/session | Admin |
| PATCH | `/api/internships/{internship}/status` | Change internship status | Sanctum/session | Admin |

*Company management*

| Method | Route | Purpose | Auth | Role |
|---|---|---|---|---|
| GET | `/api/companies` | List companies | Sanctum/session | Admin |
| POST | `/api/companies` | Create company | Sanctum/session | Admin |
| PUT | `/api/companies/{company}` | Update company | Sanctum/session | Admin |
| DELETE | `/api/companies/{company}` | Deactivate company | Sanctum/session | Admin |

*Company Mentor management*

| Method | Route | Purpose | Auth | Role |
|---|---|---|---|---|
| POST | `/api/company-mentors` | Create/invite Company Mentor (creates user + profile) | Sanctum/session | Admin |
| PUT | `/api/company-mentors/{mentor}` | Update mentor profile | Sanctum/session | Admin, self (mentor) |
| POST | `/api/internships/{internship}/assign-mentor` | Link mentor to internship | Sanctum/session | Admin |
| POST | `/api/internships/{internship}/verify-student` | Mentor verifies student is working there | Sanctum/session | Company Mentor (own) |

*Faculty Supervisor assignment*

| Method | Route | Purpose | Auth | Role |
|---|---|---|---|---|
| POST | `/api/internships/{internship}/assign-supervisor` | Assign Faculty Supervisor | Sanctum/session | Admin |
| GET | `/api/faculty-supervisors/{supervisor}/students` | List assigned students | Sanctum/session | Admin, self (supervisor) |

*Weekly reports & feedback*

| Method | Route | Purpose | Auth | Role |
|---|---|---|---|---|
| GET | `/api/internships/{internship}/weekly-reports` | List weekly reports | Sanctum/session | Admin, assigned Faculty Supervisor, owning Student, assigned Company Mentor |
| POST | `/api/internships/{internship}/weekly-reports` | Submit weekly report | Sanctum/session | Student (own) |
| PUT | `/api/weekly-reports/{report}` | Edit own report (before review) | Sanctum/session | Student (own) |
| POST | `/api/weekly-reports/{report}/feedback` | Add feedback | Sanctum/session | Faculty Supervisor (assigned) |

*Documents*

| Method | Route | Purpose | Auth | Role |
|---|---|---|---|---|
| POST | `/api/internships/{internship}/documents` | Upload document | Sanctum/session | Company Mentor (own, official types), Student (own, permitted types only) |
| GET | `/api/internships/{internship}/documents` | List documents | Sanctum/session | Admin, assigned Faculty Supervisor, owning Student, assigned Company Mentor |
| GET | `/documents/{document}/download` | Download document (signed, authorized) | Session/Sanctum | Admin, assigned Faculty Supervisor, owning Student, assigned Company Mentor |
| DELETE | `/api/documents/{document}` | Remove a mistakenly uploaded document | Sanctum/session | Admin, uploader (own, before verification) |

*Evaluations*

| Method | Route | Purpose | Auth | Role |
|---|---|---|---|---|
| POST | `/api/internships/{internship}/evaluations` | Submit company evaluation | Sanctum/session | Company Mentor (own) |
| GET | `/api/internships/{internship}/evaluations` | View evaluation(s) | Sanctum/session | Admin, assigned Faculty Supervisor, owning Student, assigned Company Mentor |

*Notifications*

| Method | Route | Purpose | Auth | Role |
|---|---|---|---|---|
| GET | `/api/notifications` | List own notifications | Sanctum/session | All (own) |
| PATCH | `/api/notifications/{id}/read` | Mark as read | Sanctum/session | All (own) |

## 16. Integrations

- **Job Portal (REST API):** the only external system integration in v1.
- No payment gateways, no email/SMS provider beyond Laravel's default mailer for notifications-to-email (optional), no third-party AI services.

## 17. API Authentication Strategy

- Two separate trust boundaries under one Sanctum implementation:
  1. **Service-to-service** (Job Portal → IMS): a single long-lived Sanctum personal access token issued to a non-human "Job Portal integration" user, scoped with the `job-portal:sync` ability, rotated manually by Admin via a settings screen.
  2. **User-facing API calls** (Blade views making Fetch calls to `/api/*`): authenticated via the existing Breeze session (Sanctum's SPA/session guard), not separate tokens — since the frontend is server-rendered Blade, not a decoupled SPA.

## 18. Laravel Sanctum Usage

- `personal_access_tokens` table stores the Job Portal's token (and any future integration tokens).
- Token abilities (`can()`/`tokenCan()`) restrict the Job Portal token strictly to `job-portal:sync` — it cannot call any other `/api/*` endpoint even if presented on another route, enforced via an `ability:job-portal:sync` middleware alias on that route group.
- Session-authenticated in-app API calls (Blade + Fetch) rely on Sanctum's stateful-domain CSRF-cookie flow, not bearer tokens.

## 19. Laravel HTTP Client Usage

- `JobPortalService` wraps all outbound calls using Laravel's `Http` facade, with:
  - Base URL from `config('services.job_portal.url')`, token from `config('services.job_portal.token')` (both from `.env`).
  - `Http::retry(3, 200)` for transient network failures.
  - Timeout of 10s, explicit `Http::acceptJson()`.
  - All responses logged (status + truncated body) to `job_portal_sync_logs` for traceability.

## 20. File Storage Strategy

- **Private disk** (`documents`, driver `local`, path outside `public/`): all `internship_documents` — completion certificates, evaluation reports, weekly report attachments. Served only via authorized, signed download routes.
- **Public disk** (`public`, symlinked): profile images only (`users.profile_image`), since these are low-sensitivity and commonly displayed in dashboards.
- Filenames stored on disk are UUIDs; original filenames are kept as a DB column for display/download purposes only.

## 21. Constraints

- Single college, single Job Portal integration — no multi-tenancy in v1.
- No AI/LLM features in v1 (see `prompts.md`).
- No certificate-generation feature for Admin — certificates are always mentor-uploaded artifacts.
- Students cannot upload official company verification documents under any role/permission configuration.
- Completed internship records are never auto-deleted.

## 22. Open Questions

1. Should the Job Portal→IMS sync eventually move from Admin-triggered pull to a Job Portal-initiated webhook push? (v1 assumes pull; noted as a future enhancement.)
2. Does the Job Portal expose a stable, unique `student_id` we can rely on as the idempotency key for `job_portal_student_id`, or do we need to match on email as a fallback?
3. Should Faculty Supervisors be capped to a maximum number of assigned students, or is that left to Admin judgement (no system-enforced cap assumed for v1)?
4. Is there a fixed expected number of weekly reports per internship (e.g. tied to a fixed internship duration), or is it variable per internship record? (v1 assumes it's derived from `internships.start_date`/`end_date`, computed rather than hardcoded.)

---

### Assumptions made in this file
- Integration direction is IMS-initiated pull rather than Job Portal-initiated push (reasonable default given "Admin imports/synchronizes" language in the brief).
- A single shared login page/route handles all four roles, with role-based redirect after authentication, rather than four separate login routes.
- Mentor "verification" is treated as a distinct, trackable event (`mentor_verified_at`) separate from document upload, since the brief lists them as separate responsibilities.
- An internship can enter a `disputed` state if a mentor declines to verify a student — this state is not explicitly requested but is a natural consequence of "Company Mentor verifies the student is working at the company" being a real gate, not a formality.
