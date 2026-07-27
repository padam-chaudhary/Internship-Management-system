# IMS — Error Handling

Table/API names match `architecture.md` and `database.md`. Laravel 12 conventions throughout.

## 1. Custom Exception Strategy

A small set of domain exceptions, all extending a base `ImsException` (itself extending `\Exception`), so the central handler can catch domain errors distinctly from framework/validation errors:

- `JobPortalUnavailableException` — Job Portal API unreachable or returned 5xx.
- `InvalidJobPortalTokenException` — Job Portal rejected our credentials (401/403 from their side).
- `StudentSyncFailedException` — payload from Job Portal malformed or mapping failed.
- `DuplicateStudentImportException` — student already exists for a given `job_portal_student_id`.
- `InternshipNotFoundException` — referenced internship doesn't exist (used where a 404 needs domain-specific messaging).
- `UnauthorizedDocumentAccessException` — role/assignment scope check failed on document view/download.
- `InvalidDocumentUploadException` — wrong document type for the uploading role, or failed file validation.
- `MentorVerificationException` — verification action attempted in an invalid state (e.g. already verified, or no mentor assigned yet).

Each maps to a specific HTTP status + response shape in the central handler (see §9).

## 2. Validation Errors

- All input validated via Form Request classes. On failure, Laravel's default behavior applies: web requests redirect back with errors in the session (`$errors` bag, rendered inline in Blade); API/AJAX (Fetch) requests receive `422` with the standard error shape (§7), `errors` populated field-by-field from the validator.

## 3. Authentication Errors

- Unauthenticated web request → redirect to `/login` (Breeze default).
- Unauthenticated API request (`/api/*` without valid session/Sanctum token) → `401` with standard error shape, `message: "Authentication required."`.
- Invalid/expired Sanctum token on the Job Portal integration route → `401`, logged to the `auth` channel with the offending route and IP (never the token value itself).

## 4. Authorization Errors

- Any Policy denial (role mismatch, or role-correct-but-wrong-assignment, e.g. a Faculty Supervisor viewing a non-assigned student) → `403` with `message: "You are not authorized to perform this action."` and no leakage of *why* (no confirming/denying that the resource exists for a different user).
- Logged to the `auth` channel with user id, attempted action, and subject.

## 5. API Integration Errors (Job Portal)

| Scenario | Exception | Handling |
|---|---|---|
| Job Portal API unavailable (timeout/5xx) | `JobPortalUnavailableException` | Retried 3× (`Http::retry`) before throwing; sync marked `failed` in `job_portal_sync_logs`; Admin sees a clear "Job Portal is currently unavailable, try again later" banner. |
| Invalid API token | `InvalidJobPortalTokenException` | No retry (won't succeed); logged as a security-relevant event; Admin sees "Job Portal credentials rejected — check integration settings." |
| Student synchronization failure (bad/incomplete payload) | `StudentSyncFailedException` | That student's row is skipped (not the whole batch); logged in `job_portal_sync_logs` with `sync_status = failed` and the raw payload for debugging; sync continues for remaining students. |
| Duplicate student import | `DuplicateStudentImportException` | Not treated as a hard failure — logged as `sync_status = skipped_duplicate`; existing `students` row is left untouched (no overwrite of Admin-edited data). |

## 6. Other Domain Errors

| Scenario | Exception | HTTP Status |
|---|---|---|
| Internship not found | `InternshipNotFoundException` | 404 |
| Unauthorized document access | `UnauthorizedDocumentAccessException` | 403 |
| Invalid document upload (wrong type for role, failed MIME/size check) | `InvalidDocumentUploadException` | 422 |
| Company Mentor verification error (invalid state transition) | `MentorVerificationException` | 409 |
| Database errors (constraint violation, connection failure) | framework `QueryException` | 500 (or 409 if it's a caught unique-constraint violation surfaced as a domain conflict) |
| File storage errors (disk full, write failure) | framework `Illuminate\Filesystem` exceptions | 500 |

## 7. Standard HTTP Status Code Table

| Code | Meaning in IMS |
|---|---|
| 400 | Malformed request (bad JSON body, missing required structural data) |
| 401 | Not authenticated (no/invalid session or Sanctum token) |
| 403 | Authenticated but not authorized (Policy denial) |
| 404 | Resource not found (or hidden from this user — no distinction given to the client) |
| 409 | Conflict — invalid state transition (e.g. re-verifying an already-verified internship, duplicate week number) |
| 422 | Validation failure (Form Request / file validation) |
| 429 | Rate limit exceeded (`throttle` middleware) |
| 500 | Unhandled server error |
| 502 | Job Portal returned an invalid/unexpected response the IMS couldn't process |
| 503 | Job Portal unavailable, or IMS itself in maintenance mode |

## 8. Standard Success Response Shape

```json
{
    "success": true,
    "message": "Operation completed successfully.",
    "data": {}
}
```

## 9. Standard Error Response Shape

```json
{
    "success": false,
    "message": "An error occurred.",
    "errors": {}
}
```

- `errors` is populated (field → messages array) for `422` validation failures; empty object `{}` for all other error types where there's no field-level breakdown (e.g. `403`, `404`, `503`).

## 10. Web vs. API vs. Job Portal vs. File Upload Error Handling

- **Web request error handling:** Blade-rendered flows use Laravel's default redirect-back-with-errors for validation, and dedicated error views (`403.blade.php`, `404.blade.php`, `500.blade.php`) for other statuses — human-readable, no JSON.
- **REST API error handling:** every `/api/*` response (success or failure) uses the standard JSON shapes above, driven by a single `Handler::render()` override that detects `$request->expectsJson()` / `$request->is('api/*')` and returns JSON instead of a redirect/view.
- **Job Portal integration errors:** always caught inside `JobPortalService`, never allowed to bubble up as a raw `500` to the Admin UI — translated into the specific domain exceptions in §5, logged to `job_portal_sync_logs`, and surfaced as a clear, actionable Admin-facing message (not a stack trace).
- **File upload errors:** caught at the Form Request validation layer first (MIME/size/type) — these surface as standard `422`s. Storage-layer failures (disk write failure) are caught in the controller/service and converted to `500` with a generic "Could not save the uploaded file, please try again" message; the underlying exception is logged in full server-side.

## 11. Central Error-Handling Strategy (Laravel)

- All exception handling centralized in `App\Exceptions\Handler` (Laravel 12's `bootstrap/app.php` `->withExceptions()` closure):
  - Domain exceptions (`ImsException` subclasses) are mapped to their specific status + message via a lookup in the handler.
  - `ValidationException` → `422` (framework default, JSON-shaped to match §9 via a custom `invalidJson()` override).
  - `AuthenticationException` → `401`.
  - `AuthorizationException` / Policy denial → `403`.
  - `ModelNotFoundException` / `NotFoundHttpException` → `404`.
  - `ThrottleRequestsException` → `429`.
  - Anything uncaught → `500`, generic message to the client, full detail to logs (never expose stack traces when `APP_DEBUG=false`).
- A single `respondWithError(string $message, int $status, array $errors = [])` helper trait is used by the handler and by controllers needing to return the shape manually, so the JSON structure never drifts.

## 12. Logging Plan

| Event | Channel | Detail Logged |
|---|---|---|
| Authentication failures | `auth` | timestamp, attempted identifier, IP, user agent |
| Authorization failures | `auth` | user id, action attempted, subject type/id |
| Failed Job Portal API requests | `integrations` | endpoint, status code, truncated response body, retry count |
| Student synchronization errors | `integrations` | `job_portal_student_id` (if known), error detail, linked to `job_portal_sync_logs` row |
| File upload failures | `storage` | user id, internship id, attempted filename, failure reason |
| Database errors | `database` (or default `stack`) | query context (no bound parameter values containing sensitive data), exception message |
| Unexpected exceptions | `stack` (default) | full exception + trace, request id for correlation |

- All channels write to daily-rotated log files (`single`/`daily` driver, 14-day retention minimum) so historical debugging doesn't require re-running the sync.
- No secrets (passwords, tokens, `.env` values) are ever written to any log channel — the exception handler explicitly redacts known-sensitive keys before logging request context.

---

### Assumptions made in this file
- `409 Conflict` is used specifically for invalid state transitions (double-verification, duplicate week number) rather than reusing `422`, since these aren't input-validation failures but state-consistency failures — a deliberate, explicit choice since the brief lists both codes without specifying which applies where.
- `502`/`503` distinguish "Job Portal responded but with garbage" vs. "Job Portal/IMS unreachable" respectively — not explicitly specified in the brief, inferred from standard REST conventions.
- Log retention (14 days minimum) is a reasonable default, not a figure specified in the brief.
