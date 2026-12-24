# IMS — Database Schema

Naming matches `architecture.md` exactly. All tables use Laravel conventions: `id` bigint unsigned auto-increment PK, `created_at`/`updated_at` timestamps (and `deleted_at` only where explicitly noted — most tables here intentionally have **no** soft-delete, since records must be preserved, not hidden).

## Design Decision: Company Mentor Modeling

**Chosen: A — a separate `company_mentors` table linked to `users` (one-to-one profile table), not extra nullable columns bolted onto `users`.**

Reasoning:
- Mentor-specific data (company link, designation, verification-related fields) has no meaning for the other three roles — keeping it on `users` would mean permanently-null columns for 75% of accounts.
- Mirrors the same pattern already needed for `students` (student_id_number, program, batch_year) and `faculty_supervisors` (department, designation) — consistent design across all three "extended" roles rather than a special case for mentors.
- Keeps `users` role-agnostic (auth/profile only), which simplifies Spatie role assignment and keeps the authentication layer decoupled from role-specific business data.
- A mentor's `company_id` link belongs naturally on a profile table, not on `users`, since "which company" is domain data, not identity data.

---

## Core Auth & RBAC

### `users`
Purpose: single login table for all four roles (auth identity only).

| Column | Type | Nullable | Key | Notes |
|---|---|---|---|---|
| id | bigint unsigned | no | PK | |
| name | varchar(255) | no | | |
| email | varchar(255) | no | unique | |
| email_verified_at | timestamp | yes | | |
| password | varchar(255) | no | | hashed (bcrypt) |
| phone | varchar(30) | yes | | |
| profile_image | varchar(255) | yes | | public disk path |
| is_active | boolean | no (default true) | | Admin can deactivate |
| remember_token | varchar(100) | yes | | Breeze |
| created_at / updated_at | timestamp | no | | |

### `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`
Standard Spatie Laravel Permission tables (default package migration, unmodified). Seeded roles: `admin`, `student`, `faculty_supervisor`, `company_mentor`.

### `personal_access_tokens`
Standard Sanctum table (default package migration, unmodified). Stores the Job Portal integration token (`tokenable_type` = the dedicated service `User` row) and any future tokens.

---

## Role Profile Tables

### `students`
Purpose: student-specific profile + Job Portal link.

| Column | Type | Nullable | Key | Notes |
|---|---|---|---|---|
| id | bigint unsigned | no | PK | |
| user_id | bigint unsigned | no | FK → users.id, unique | 1:1 |
| job_portal_student_id | varchar(100) | no | unique | idempotency key for sync |
| student_id_number | varchar(50) | no | unique | college roll/ID |
| program | varchar(150) | yes | | e.g. "BCA" |
| batch_year | year | yes | | |
| address | varchar(255) | yes | | |
| created_at / updated_at | timestamp | no | | |

Indexes: `job_portal_student_id`, `student_id_number`.

### `faculty_supervisors`
Purpose: faculty-specific profile.

| Column | Type | Nullable | Key | Notes |
|---|---|---|---|---|
| id | bigint unsigned | no | PK | |
| user_id | bigint unsigned | no | FK → users.id, unique | 1:1 |
| department | varchar(150) | yes | | |
| designation | varchar(150) | yes | | |
| created_at / updated_at | timestamp | no | | |

### `company_mentors`
Purpose: mentor-specific profile, linked to both a user and a company.

| Column | Type | Nullable | Key | Notes |
|---|---|---|---|---|
| id | bigint unsigned | no | PK | |
| user_id | bigint unsigned | no | FK → users.id, unique | 1:1 |
| company_id | bigint unsigned | no | FK → companies.id | |
| designation | varchar(150) | yes | | job title at company |
| work_phone | varchar(30) | yes | | |
| is_active | boolean | no (default true) | | Admin can deactivate a mentor |
| created_at / updated_at | timestamp | no | | |

Indexes: `company_id`.

---

## Companies

### `companies`

| Column | Type | Nullable | Key | Notes |
|---|---|---|---|---|
| id | bigint unsigned | no | PK | |
| name | varchar(255) | no | unique | |
| industry | varchar(150) | yes | | |
| address | varchar(255) | yes | | |
| website | varchar(255) | yes | | |
| contact_email | varchar(255) | yes | | |
| contact_phone | varchar(30) | yes | | |
| is_active | boolean | no (default true) | | soft-deactivate instead of delete |
| created_at / updated_at | timestamp | no | | |

---

## Internship Core

### `internships`
Purpose: the central internship record — one row per student's internship placement.

| Column | Type | Nullable | Key | Notes |
|---|---|---|---|---|
| id | bigint unsigned | no | PK | |
| student_id | bigint unsigned | no | FK → students.id | |
| company_id | bigint unsigned | no | FK → companies.id | |
| company_mentor_id | bigint unsigned | yes | FK → company_mentors.id | null until assigned |
| faculty_supervisor_id | bigint unsigned | yes | FK → faculty_supervisors.id | null until assigned (see also `faculty_supervisor_assignments` for history) |
| job_portal_internship_id | varchar(100) | yes | unique | link back to Job Portal's posting/application, if provided |
| position_title | varchar(150) | no | | |
| start_date | date | no | | |
| end_date | date | yes | | may be open-ended initially |
| status | enum | no (default `pending_assignment`) | | `pending_assignment`, `in_progress`, `pending_verification`, `disputed`, `completed`, `terminated` |
| mentor_verified_at | timestamp | yes | | set when mentor confirms |
| mentor_verified_by | bigint unsigned | yes | FK → company_mentors.id | |
| completed_at | timestamp | yes | | |
| created_by | bigint unsigned | no | FK → users.id | Admin who created the record |
| created_at / updated_at | timestamp | no | | |

Indexes: `student_id`, `company_id`, `company_mentor_id`, `faculty_supervisor_id`, `status`, `job_portal_internship_id`.
No soft deletes — records are retained permanently per requirement; a `terminated` status handles early-exit cases instead of deletion.

### `faculty_supervisor_assignments`
Purpose: history of supervisor assignments per internship (supports reassignment without losing history; `internships.faculty_supervisor_id` always reflects the *current* one for fast lookups).

| Column | Type | Nullable | Key | Notes |
|---|---|---|---|---|
| id | bigint unsigned | no | PK | |
| internship_id | bigint unsigned | no | FK → internships.id | |
| faculty_supervisor_id | bigint unsigned | no | FK → faculty_supervisors.id | |
| assigned_by | bigint unsigned | no | FK → users.id | Admin |
| assigned_at | timestamp | no | | |
| unassigned_at | timestamp | yes | | set on reassignment |
| created_at / updated_at | timestamp | no | | |

Indexes: `internship_id`, `faculty_supervisor_id`.

---

## Monitoring

### `reports`

| Column | Type | Nullable | Key | Notes |
|---|---|---|---|---|
| id | bigint unsigned | no | PK | |
| internship_id | bigint unsigned | no | FK → internships.id | |
| student_id | bigint unsigned | no | FK → students.id | denormalized for query convenience |
| week_number | smallint unsigned | no | | |
| report_date | date | no | | |
| summary | text | no | | student's written report |
| hours_worked | decimal(5,2) | yes | | |
| status | string(30) | no (default `submitted`) | | `submitted`, `APPROVED`, `NEEDS_REVISION`, `REJECTED`. A report is "reviewed" once it leaves `submitted`; see `App\Support\ReportStatus`. Widened from enum to string by `2026_12_14_000000_widen_reports_status_to_string`. |
| submitted_at | timestamp | no | | |
| created_at / updated_at | timestamp | no | | |

Unique constraint: (`internship_id`, `week_number`) — one report per week per internship.
Indexes: `internship_id`, `status`.

### `feedback`

| Column | Type | Nullable | Key | Notes |
|---|---|---|---|---|
| id | bigint unsigned | no | PK | |
| weekly_report_id | bigint unsigned | yes | FK → reports.id | null if feedback is general, not tied to one report |
| internship_id | bigint unsigned | no | FK → internships.id | |
| faculty_supervisor_id | bigint unsigned | no | FK → faculty_supervisors.id | |
| comments | text | no | | |
| rating | tinyint unsigned | yes | | optional 1–5 |
| created_at / updated_at | timestamp | no | | |

Indexes: `weekly_report_id`, `internship_id`.

---

## Documents & Evaluation

### `documents`

| Column | Type | Nullable | Key | Notes |
|---|---|---|---|---|
| id | bigint unsigned | no | PK | |
| internship_id | bigint unsigned | no | FK → internships.id | |
| uploaded_by_user_id | bigint unsigned | no | FK → users.id | |
| uploaded_by_role | varchar(30) | no | | `company_mentor` or `student`, denormalized for fast auth checks |
| document_type | enum | no | | `completion_certificate`, `company_evaluation_report`, `other_company_document`, `weekly_report_attachment`, `other_student_document` |
| file_name | varchar(255) | no | | original filename, display only |
| storage_path | varchar(255) | no | | UUID-based path on private disk |
| mime_type | varchar(100) | no | | |
| file_size | bigint unsigned | no | | bytes |
| is_verified | boolean | no (default false) | | Admin/Faculty can mark reviewed |
| verified_by | bigint unsigned | yes | FK → users.id | |
| verified_at | timestamp | yes | | |
| created_at / updated_at | timestamp | no | | |

Indexes: `internship_id`, `document_type`, `uploaded_by_user_id`.
Application-layer constraint (enforced in `DocumentUploadPolicy`, not just DB): `uploaded_by_role = 'student'` rows may never have `document_type` in (`completion_certificate`, `company_evaluation_report`, `other_company_document`).

### `evaluations`

| Column | Type | Nullable | Key | Notes |
|---|---|---|---|---|
| id | bigint unsigned | no | PK | |
| internship_id | bigint unsigned | no | FK → internships.id | |
| company_mentor_id | bigint unsigned | no | FK → company_mentors.id | |
| criteria | json | yes | | structured scoring (e.g. {"technical_skills":4,"communication":5}) |
| overall_score | decimal(4,2) | yes | | |
| comments | text | yes | | |
| submitted_at | timestamp | no | | |
| created_at / updated_at | timestamp | no | | |

Indexes: `internship_id`, `company_mentor_id`.

---

## System Support

### `notifications`
Standard Laravel Database Notifications table (default migration: `id` UUID PK, `type`, `notifiable_type`, `notifiable_id`, `data` JSON, `read_at`, timestamps) — unmodified.

### `job_portal_sync_logs`

| Column | Type | Nullable | Key | Notes |
|---|---|---|---|---|
| id | bigint unsigned | no | PK | |
| job_portal_student_id | varchar(100) | yes | | null on batch-level failure |
| sync_status | enum | no | | `success`, `skipped_duplicate`, `failed` |
| response_payload | json | yes | | raw response for debugging |
| error_message | text | yes | | |
| synced_by | bigint unsigned | yes | FK → users.id | Admin who triggered it |
| synced_at | timestamp | no | | |
| created_at / updated_at | timestamp | no | | |

Indexes: `job_portal_student_id`, `sync_status`.

### `activity_logs`
Purpose: lightweight audit trail for sensitive actions (status changes, document verification, role changes).

| Column | Type | Nullable | Key | Notes |
|---|---|---|---|---|
| id | bigint unsigned | no | PK | |
| user_id | bigint unsigned | yes | FK → users.id | null for system actions |
| action | varchar(100) | no | | e.g. `internship.status_changed` |
| subject_type | varchar(150) | no | | model class |
| subject_id | bigint unsigned | no | | |
| description | text | yes | | |
| ip_address | varchar(45) | yes | | |
| created_at | timestamp | no | | |

Indexes: `subject_type` + `subject_id` (composite), `user_id`.

---

## Relationships Summary

- `users` 1:1 `students` / `faculty_supervisors` / `company_mentors` (only one of these exists per user, matching their role)
- `companies` 1:N `company_mentors`
- `companies` 1:N `internships`
- `students` 1:N `internships` (a student may have more than one internship record over time — kept, not overwritten)
- `internships` N:1 `company_mentors`, N:1 `faculty_supervisors` (current), 1:N `faculty_supervisor_assignments` (history)
- `internships` 1:N `reports`, 1:N `documents`, 1:N `evaluations`
- `reports` 1:N `feedback` (via `weekly_report_id`, nullable so general feedback is also possible)
- `students` 1:N `student_documents` (standalone student uploads, separate from internship-level `documents`)
- Nothing in this schema cascades on delete by default for `internships`, `reports`, `documents`, or `evaluations` — foreign keys use `restrict`/`no action` deliberately, since these are historical records that must never disappear as a side effect of deleting a parent row (e.g. deactivating a company must not delete its past internships).

---

## Additional Tables

### `student_documents`
Purpose: standalone student-uploaded documents (certificates, logs, other), separate from internship-level documents.

| Column | Type | Nullable | Key | Notes |
|---|---|---|---|---|
| id | bigint unsigned | no | PK | |
| student_id | bigint unsigned | no | FK → students.id | |
| type | enum | no | | `certificate`, `logs`, `other` |
| file_name | varchar(255) | no | | original filename |
| file_path | varchar(255) | no | | UUID-based path on private disk |
| file_size_kb | int unsigned | yes | | |
| type | enum | no | | `report`, `certificate`, `logs`, `other` |
| status | enum | no | | `needs_review`, `approved`, `rejected` |
| uploaded_at | timestamp | no | | |
| created_at / updated_at | timestamp | no | | |

Indexes: `student_id`, `type`, `status`.

### `cohorts`
Purpose: groups students by cohort/batch for filtering and reporting.

| Column | Type | Nullable | Key | Notes |
|---|---|---|---|---|
| id | bigint unsigned | no | PK | |
| name | varchar(100) | no | unique | e.g. "Fall 2024" |
| year | year | no | | e.g. 2024 |
| created_at / updated_at | timestamp | no | | |

Indexes: `name`, `year`.

### `messages`
Purpose: direct messages or notifications between users regarding internships.

| Column | Type | Nullable | Key | Notes |
|---|---|---|---|---|
| id | bigint unsigned | no | PK | |
| sender_id | bigint unsigned | no | FK → users.id | |
| receiver_id | bigint unsigned | no | FK → users.id | |
| subject | varchar(255) | yes | | |
| content | text | yes | | |
| read_by_receiver | boolean | no (default false) | | |
| related_internship_id | bigint unsigned | yes | FK → internships.id | nullable |
| created_at / updated_at | timestamp | no | | |

Indexes: `sender_id`, `receiver_id`, `related_internship_id`, `read_by_receiver`.

### `feedback_requests`
Purpose: tracks faculty/mentor feedback requests for internships.

| Column | Type | Nullable | Key | Notes |
|---|---|---|---|---|
| id | bigint unsigned | no | PK | |
| internship_id | bigint unsigned | no | FK → internships.id | |
| reviewer_id | bigint unsigned | no | FK → users.id | the faculty or mentor reviewer |
| reviewee_type | varchar(20) | no | | `student` or `company_mentor` |
| reviewee_id | bigint unsigned | no | FK → users.id | the student or mentor being reviewed |
| status | enum | no | | `pending`, `fulfilled` |
| fulfilled_at | timestamp | yes | | |
| created_at / updated_at | timestamp | no | | |

Indexes: `internship_id`, `reviewer_id`, `status`.

### Assumptions made in this file
- `students.job_portal_student_id` and `internships.job_portal_internship_id` are both treated as unique external keys, assuming the Job Portal exposes stable IDs for both the student and the specific selection/application.
- A student can have multiple `internships` rows over their college lifetime (e.g. two different internships in different years) rather than one row per student — this matches "internship records for future reference" being plural/historical.
- `reports` are strictly one-per-week-per-internship (unique constraint); if a student needs to revise a report, it's an update to the same row while `status = submitted`, not a new row.
- Soft deletes (`deleted_at`) are deliberately omitted from internship-related tables since "retain, don't delete" is a hard requirement — `is_active`/`status` flags are used instead of any delete mechanism.
