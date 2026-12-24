<?php

namespace App\Services;

use App\Exceptions\DuplicateStudentImportException;
use App\Exceptions\InvalidJobPortalTokenException;
use App\Exceptions\JobPortalUnavailableException;
use App\Exceptions\StudentSyncFailedException;
use App\Models\Company;
use App\Models\Internship;
use App\Models\JobPortalSyncLog;
use App\Models\Student;
use App\Models\User;
use App\Support\InternshipStatus;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

/**
 * Pull-based integration with the College Job Portal (docs/architecture.md §6, §14, §19).
 * The IMS is the HTTP *client* here; the Job Portal is the source of truth for "who was
 * selected". Imports are idempotent on students.job_portal_student_id and never overwrite
 * data an Admin has since edited.
 */
class JobPortalService
{
    /**
     * Pull every newly selected student and import them.
     *
     * @return array{imported:int, skipped:int, failed:int, total:int}
     */
    public function pullSelectedStudents(?int $syncedBy = null, ?Carbon $since = null): array
    {
        $rows = $this->fetchSelectedStudents($since);

        $result = ['imported' => 0, 'skipped' => 0, 'failed' => 0, 'total' => count($rows)];

        foreach ($rows as $row) {
            $outcome = $this->importOne(is_array($row) ? $row : [], $syncedBy);
            $result[$outcome]++;
        }

        return $result;
    }

    /**
     * Pull a single selected student by their Job Portal id and import them.
     *
     * @return 'imported'|'skipped'|'failed'
     */
    public function pullAndImportStudent(string $jobPortalStudentId, ?int $syncedBy = null): string
    {
        $response = $this->request('get', '/api/selected-students/'.urlencode($jobPortalStudentId));
        $payload = $response->json('data') ?? $response->json();

        if (! is_array($payload)) {
            throw new StudentSyncFailedException('Job Portal returned an unexpected payload for this student.');
        }

        return $this->importOne($payload, $syncedBy);
    }

    /**
     * Import one student payload. Never throws for a single bad row — the row is logged
     * as failed/skipped so the rest of the batch continues (docs/error-handling.md §5).
     *
     * @return 'imported'|'skipped'|'failed'
     */
    public function importOne(array $payload, ?int $syncedBy = null): string
    {
        $externalId = isset($payload['id']) ? (string) $payload['id'] : null;

        try {
            $student = $this->mapAndStore($payload, $syncedBy);

            $this->log($externalId, 'success', $payload, null, $syncedBy);
            $this->acknowledge($externalId);

            return 'imported';
        } catch (DuplicateStudentImportException $e) {
            $this->log($externalId, 'skipped_duplicate', $payload, $e->getMessage(), $syncedBy);

            return 'skipped';
        } catch (StudentSyncFailedException $e) {
            $this->log($externalId, 'failed', $payload, $e->getMessage(), $syncedBy);
            Log::channel('integrations')->warning('Student sync failed', ['job_portal_student_id' => $externalId, 'error' => $e->getMessage()]);

            return 'failed';
        } catch (Throwable $e) {
            $this->log($externalId, 'failed', $payload, $e->getMessage(), $syncedBy);
            Log::channel('integrations')->error('Unexpected student sync error', ['job_portal_student_id' => $externalId, 'error' => $e->getMessage()]);

            return 'failed';
        }
    }

    // ------------------------------------------------------------------
    // Mapping
    // ------------------------------------------------------------------

    private function mapAndStore(array $payload, ?int $syncedBy): Student
    {
        $v = Validator::make($payload, [
            'id'                  => ['required'],
            'name'                => ['required', 'string', 'max:255'],
            'email'               => ['required', 'email', 'max:255'],
            'student_id_number'   => ['required', 'string', 'max:50'],
            'program'             => ['nullable', 'string', 'max:150'],
            'batch_year'          => ['nullable', 'integer'],
            'company_name'        => ['required', 'string', 'max:255'],
            'position'            => ['required', 'string', 'max:255'],
            'start_date'          => ['required', 'date'],
            'end_date'            => ['required', 'date', 'after:start_date'],
            'internship_id'       => ['nullable'],
        ]);

        if ($v->fails()) {
            throw new StudentSyncFailedException(
                'Invalid payload: '.implode(' ', $v->errors()->all()),
                $v->errors()->toArray()
            );
        }

        $externalId = (string) $payload['id'];

        if (Student::where('job_portal_student_id', $externalId)->exists()) {
            throw new DuplicateStudentImportException("Student {$externalId} already exists; left untouched.");
        }

        if (User::where('email', $payload['email'])->exists()) {
            throw new StudentSyncFailedException("A user with e-mail {$payload['email']} already exists.");
        }

        if (Student::where('student_code', $payload['student_id_number'])->exists()) {
            throw new StudentSyncFailedException("Student number {$payload['student_id_number']} is already in use.");
        }

        $start = Carbon::parse($payload['start_date']);
        $end = Carbon::parse($payload['end_date']);

        [$student, $user] = DB::transaction(function () use ($payload, $externalId, $start, $end, $syncedBy) {
            $user = User::create([
                'name'     => $payload['name'],
                'email'    => $payload['email'],
                'password' => Hash::make(Str::random(40)), // never used: student sets own via link
            ]);
            $user->assignRole('student');

            $student = Student::create([
                'user_id'               => $user->id,
                'source'                => 'job_portal',
                'job_portal_student_id' => $externalId,
                'student_code'          => $payload['student_id_number'],
                'name'                  => $payload['name'],
                'email'                 => $payload['email'],
                'program'               => $payload['program'] ?? null,
                'batch_year'            => $payload['batch_year'] ?? null,
            ]);

            $company = Company::firstOrCreate(['name' => $payload['company_name']]);

            $jpInternshipId = isset($payload['internship_id']) ? (string) $payload['internship_id'] : null;
            if ($jpInternshipId !== null && Internship::where('job_portal_internship_id', $jpInternshipId)->exists()) {
                $jpInternshipId = null; // keep the unique key valid; student is still imported
            }

            Internship::create([
                'student_id'               => $student->id,
                'company_id'               => $company->id,
                'company_name'             => $company->name,
                'position'                 => $payload['position'],
                'start_date'               => $start->toDateString(),
                'end_date'                 => $end->toDateString(),
                'total_weeks'              => max(1, (int) ceil($start->diffInDays($end) / 7)),
                'status'                   => InternshipStatus::PENDING_ASSIGNMENT,
                'job_portal_internship_id' => $jpInternshipId,
                'created_by'               => $syncedBy,
            ]);

            return [$student, $user];
        });

        $this->sendPasswordSetLink($user);

        return $student;
    }

    /** Password-set link (docs/security.md §1). Failure to e-mail must not undo the import. */
    private function sendPasswordSetLink(User $user): void
    {
        app(AccountInvitationService::class)->send($user);
    }

    // ------------------------------------------------------------------
    // HTTP
    // ------------------------------------------------------------------

    /** @return array<int, mixed> */
    private function fetchSelectedStudents(?Carbon $since): array
    {
        $response = $this->request('get', '/api/selected-students', array_filter([
            'since' => $since?->toIso8601String(),
        ]));

        $body = $response->json();
        $rows = is_array($body) && array_key_exists('data', $body) ? $body['data'] : $body;

        if (! is_array($rows)) {
            throw new StudentSyncFailedException('Job Portal returned an unexpected response.');
        }

        return array_values($rows);
    }

    /** Best-effort import confirmation; never blocks or fails the import. */
    private function acknowledge(?string $externalId): void
    {
        if ($externalId === null || ! config('services.job_portal.url')) {
            return;
        }

        try {
            $this->client()->post('/api/selected-students/'.urlencode($externalId).'/ack');
        } catch (Throwable $e) {
            Log::channel('integrations')->info('Ack failed (ignored)', ['job_portal_student_id' => $externalId]);
        }
    }

    private function client(): PendingRequest
    {
        $url = config('services.job_portal.url');
        $token = config('services.job_portal.token');

        if (! $url || ! $token) {
            throw new InvalidJobPortalTokenException('Job Portal URL/token are not configured. Set JOB_PORTAL_URL and JOB_PORTAL_TOKEN.');
        }

        return Http::baseUrl(rtrim($url, '/'))
            ->withToken($token)
            ->acceptJson()
            ->timeout(10);
    }

    private function request(string $method, string $path, array $query = []): Response
    {
        try {
            $response = $this->client()
                ->retry(3, 200, function ($exception) {
                    // Retry only transient failures — a 401 will never succeed.
                    return $exception instanceof ConnectionException
                        || ($exception instanceof RequestException && $exception->response->serverError());
                }, throw: false)
                ->{$method}($path, $query);
        } catch (ConnectionException $e) {
            Log::channel('integrations')->error('Job Portal unreachable', ['path' => $path, 'error' => $e->getMessage()]);
            $this->log(null, 'failed', [], 'Job Portal unreachable: '.$e->getMessage(), auth()->id());
            throw new JobPortalUnavailableException(previous: $e);
        }

        Log::channel('integrations')->info('Job Portal response', [
            'path' => $path,
            'status' => $response->status(),
            'body' => Str::limit($response->body(), 500),
        ]);

        if (in_array($response->status(), [401, 403], true)) {
            $this->log(null, 'failed', [], 'Job Portal rejected our credentials ('.$response->status().')', auth()->id());
            throw new InvalidJobPortalTokenException();
        }

        if ($response->serverError()) {
            $this->log(null, 'failed', [], 'Job Portal returned '.$response->status(), auth()->id());
            throw new JobPortalUnavailableException();
        }

        if ($response->failed()) {
            $this->log(null, 'failed', [], 'Job Portal returned '.$response->status(), auth()->id());
            throw new StudentSyncFailedException('Job Portal returned an unexpected response ('.$response->status().').');
        }

        return $response;
    }

    private function log(?string $externalId, string $status, array $payload, ?string $error, ?int $syncedBy): void
    {
        JobPortalSyncLog::create([
            'job_portal_student_id' => $externalId,
            'sync_status'           => $status,
            'response_payload'      => $payload ?: null,
            'error_message'         => $error,
            'synced_by'             => $syncedBy,
            'synced_at'             => now(),
        ]);
    }
}
