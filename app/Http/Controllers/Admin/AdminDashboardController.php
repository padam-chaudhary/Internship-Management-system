<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\CompanyMentor;
use App\Models\Document;
use App\Models\Evaluation;
use App\Models\FacultySupervisor;
use App\Models\Internship;
use App\Models\JobPortalSyncLog;
use App\Models\User;
use App\Models\WeeklyReport;
use App\Services\JobPortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    /**
     * GET /admin
     * Renders the single SPA shell. Only the "Dashboard" (overview) numbers
     * are computed here so the first paint isn't empty — every other section
     * is populated client-side the first time its sidebar tab is opened.
     */
    public function index()
    {
        $stats = [
            'total_students'    => User::role('student')->count(),
            'active_placements' => Internship::whereIn('status', ['ACTIVE', 'PENDING'])->count(),
            'pending_review'    => Internship::where('status', 'PENDING')->count(),
        ];

        return view('admin.dashboard', compact('stats'));
    }

    /** GET /admin/api/overview */
    public function overview(): JsonResponse
    {
        $awaiting = Internship::with(['studentProfile', 'company'])
            ->where('status', 'PENDING')
            ->latest('updated_at')
            ->limit(10)
            ->get()
            ->map(fn (Internship $i) => [
                'id' => $i->id,
                'internship_id' => $i->id,
                'student_name' => $i->student?->name,
                'program' => $i->studentProfile?->program,
                'company_name' => $i->company?->name ?? $i->company_name,
                'submitted_human' => optional($i->updated_at)->diffForHumans(),
            ]);

        $activity = ActivityLog::latest('created_at')->limit(8)->get()->map(fn (ActivityLog $log) => [
            'id' => $log->id,
            'description' => $log->description,
            'time_human' => optional($log->created_at)->diffForHumans(),
            'type' => str_contains($log->action, 'alert') ? 'alert'
                : (str_contains($log->action, 'completed') || str_contains($log->action, 'uploaded') ? 'success' : 'info'),
        ]);

        return $this->ok([
            'awaiting_verification' => $awaiting,
            'recent_activity' => $activity,
        ]);
    }

    /** GET /admin/api/students */
    public function students(Request $request): JsonResponse
    {
        // No separate Student model — students are Users with the Spatie 'student' role.
        // TODO: 'internships' relation on User must exist (hasMany Internship, 'student_id').
        // TODO: student_id_number / program — confirm actual source columns.
        $query = User::role('student')
            ->with(['student', 'internships' => fn ($q) => $q->latest('start_date')->limit(1)]);

        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('student', fn ($q) => $q->where('student_id_number', 'like', "%{$search}%"))
                    ->orWhereHas('student', fn ($q) => $q->where('program', 'like', "%{$search}%"));
            });
        }

        $paginated = $query->orderByDesc('id')->paginate(15);

        $items = collect($paginated->items())->map(function (User $s) {
            $current = $s->internships->first();

            return [
                'id' => $s->id,
                'name' => $s->name,
                'student_id_number' => $s->student?->student_id_number,
                'program' => $s->student?->program,
                'internship_position' => $current?->position,
                'internship_status' => $current?->status,
            ];
        });

        return $this->paginated($items, $paginated);
    }

    /** GET /admin/api/internships */
    public function internships(Request $request): JsonResponse
    {
        $query = Internship::with(['student', 'company', 'companySupervisor', 'academicMentor']);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('student', fn ($u) => $u->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('company', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            });
        }

        $paginated = $query->latest('updated_at')->paginate(15);

        $items = collect($paginated->items())->map(fn (Internship $i) => [
            'id' => $i->id,
            'student_name' => $i->student?->name,
            'student_id_number' => $i->studentProfile?->student_id_number ?? null,
            'company_name' => $i->company?->name ?? $i->company_name,
            'position_title' => $i->position,
            'mentor_name' => $i->companySupervisor?->name,
            'faculty_name' => $i->academicMentor?->name,
            'status' => $i->status,
        ]);

        $counts = Internship::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')->pluck('total', 'status');

        $response = $this->paginated($items, $paginated);
        $data = $response->getData(true)['data'];
        // TODO: 'disputed' had no equivalent in the real enum (PENDING/ACTIVE/COMPLETED/TERMINATED).
        // If you need a disputed state, it'll need to be added to the enum via migration —
        // for now this reports the 4 statuses that actually exist.
        $data['meta']['counts'] = [
            'active' => $counts['ACTIVE'] ?? 0,
            'pending' => $counts['PENDING'] ?? 0,
            'completed' => $counts['COMPLETED'] ?? 0,
            'terminated' => $counts['TERMINATED'] ?? 0,
        ];

        return $this->ok($data);
    }

    /** POST /admin/internships/{internship}/verify — Admin-assisted mentor verification override */
    public function verifyInternship(Internship $internship): JsonResponse
    {
        // mentor_verified_at is not in the real internships migration — this needs
        // a small add-column migration (provided separately) before this will work.
        $internship->update(['status' => 'ACTIVE', 'mentor_verified_at' => now()]);

        $companyLabel = $internship->company?->name ?? $internship->company_name;
        ActivityLog::record(Auth::id(), 'internship.verified', Internship::class, $internship->id,
            "Verification confirmed for {$internship->student?->name} at {$companyLabel}");

        return $this->ok(['id' => $internship->id, 'status' => $internship->status]);
    }

    /** POST /admin/internships/verify-all */
    public function verifyAllInternships(): JsonResponse
    {
        $count = Internship::where('status', 'PENDING')
            ->update(['status' => 'ACTIVE', 'mentor_verified_at' => now()]);

        ActivityLog::record(Auth::id(), 'internship.bulk_verified', Internship::class, 0,
            "Bulk-verified {$count} internship(s) awaiting confirmation");

        return $this->ok(['verified' => $count]);
    }

    /** GET /admin/api/companies */
    public function companies(Request $request): JsonResponse
    {
        $query = Company::withCount(['internships as active_interns_count' => fn ($q) => $q->whereIn('status', ['ACTIVE', 'PENDING'])]);

        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('industry', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $paginated = $query->orderBy('name')->paginate(10);

        $items = collect($paginated->items())->map(fn (Company $c) => [
            'id' => $c->id,
            'name' => $c->name,
            'industry' => $c->industry,
            'address' => $c->address,
            'active_interns_count' => $c->active_interns_count,
            // TODO: is_active isn't in the Company fillable you shared — confirm the column exists.
            'is_active' => $c->is_active ?? null,
        ]);

        $totalPartners = Company::count();
        $activeInterns = Internship::whereIn('status', ['ACTIVE', 'PENDING'])->count();
        // TODO: CompanyMentor.php not yet reviewed — confirm 'is_active' column exists on it.
        $totalMentors = CompanyMentor::where('is_active', true)->count();
        $mentorRatio = $totalMentors > 0 ? '1:' . round($activeInterns / max($totalMentors, 1), 1) : '—';

        $response = $this->paginated($items, $paginated);
        $data = $response->getData(true)['data'];
        $data['meta']['total_partners'] = $totalPartners;
        $data['meta']['active_interns'] = $activeInterns;
        $data['meta']['mentor_ratio'] = $mentorRatio;

        return $this->ok($data);
    }

    /**
     * GET /admin/api/faculty-supervisors
     * TODO: FacultySupervisor.php not yet reviewed. This assumes it's a separate
     * profile model with its own 'internships' relation and 'department' column,
     * distinct from Internship::academicMentor() which points straight at User.
     * Confirm this still matches your real file before relying on it.
     */
    public function facultySupervisors(): JsonResponse
    {
        $items = FacultySupervisor::with('user')
            ->withCount([
                'internships as assigned_students_count' => fn ($q) => $q->whereIn('status', ['ACTIVE', 'PENDING']),
            ])
            ->get()
            ->map(fn (FacultySupervisor $f) => [
                'id' => $f->id,
                'name' => $f->user?->name,
                'department' => $f->department,
                'assigned_students_count' => $f->assigned_students_count,
                'pending_reports_count' => WeeklyReport::whereHas('internship', fn ($q) => $q->where('academic_mentor_id', $f->user_id))
                    ->where('status', 'submitted')->count(),
            ]);

        return $this->ok(['items' => $items]);
    }

    /**
     * GET /admin/api/company-mentors
     * TODO: CompanyMentor.php not yet reviewed — same caveat as facultySupervisors().
     */
    public function companyMentors(): JsonResponse
    {
        $items = CompanyMentor::with(['user', 'company'])
            ->withCount(['internships as assigned_interns_count' => fn ($q) => $q->whereIn('status', ['ACTIVE', 'PENDING'])])
            ->get()
            ->map(fn (CompanyMentor $m) => [
                'id' => $m->id,
                'name' => $m->user?->name,
                'company_name' => $m->company?->name,
                'designation' => $m->designation,
                'assigned_interns_count' => $m->assigned_interns_count,
                'is_active' => $m->is_active,
            ]);

        return $this->ok(['items' => $items]);
    }

    /** GET /admin/api/weekly-reports */
    public function weeklyReports(Request $request): JsonResponse
    {
        // Your WeeklyReport.php uses user_id (not student_id) — corrected relation name below.
        $query = WeeklyReport::with('user');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $items = $query->latest('submitted_at')->limit(50)->get()->map(fn (WeeklyReport $r) => [
            'id' => $r->id,
            'student_name' => $r->user?->name,
            'week_number' => $r->week_number,
            'submitted_human' => optional($r->submitted_at)->diffForHumans(),
            // TODO: your WeeklyReport fillable has no 'hours_worked' — confirm this field exists.
            'hours_worked' => $r->hours_worked ?? null,
            'status' => $r->status,
        ]);

        return $this->ok(['items' => $items]);
    }

    /** GET /admin/api/documents */
    public function documents(): JsonResponse
    {
        // Uses your real Document model: fillable is user_id, internship_id, name, file_path,
        // file_type, extension, file_size, category — column names below adjusted to match.
        $items = Document::with(['user', 'internship.student', 'internship.company'])
            ->latest('created_at')->limit(50)->get()
            ->map(fn (Document $d) => [
                'id' => $d->id,
                'file_name' => $d->name,
                'document_type' => $d->category,
                'uploaded_by_name' => $d->user?->name,
                'internship_label' => trim(($d->internship?->student?->name ?? '') . ' @ ' . ($d->internship?->company?->name ?? '')),
                // TODO: your Document fillable has no is_verified/verified_by/verified_at —
                // add those columns/migration if you want document verification to work,
                // otherwise this always reports false.
                'is_verified' => $d->is_verified ?? false,
            ]);

        return $this->ok(['items' => $items]);
    }

    /** POST /api/documents/{document}/verify */
    public function verifyDocument(Document $document): JsonResponse
    {
        // TODO: requires is_verified/verified_by/verified_at columns on documents table.
        $document->update(['is_verified' => true, 'verified_by' => Auth::id(), 'verified_at' => now()]);

        ActivityLog::record(Auth::id(), 'document.verified', Document::class, $document->id,
            "Verified document \"{$document->name}\"");

        return $this->ok(['id' => $document->id, 'is_verified' => true]);
    }

    /**
     * GET /admin/api/evaluations
     * TODO: Evaluation.php not yet reviewed — assumed shape kept from original draft.
     */
    public function evaluations(): JsonResponse
    {
        $items = Evaluation::with(['internship.student', 'internship.company', 'companyMentor.user'])
            ->latest('submitted_at')->limit(50)->get()
            ->map(fn (Evaluation $e) => [
                'id' => $e->id,
                'student_name' => $e->internship?->student?->name,
                'company_name' => $e->internship?->company?->name,
                'mentor_name' => $e->companyMentor?->user?->name,
                'overall_score' => $e->overall_score,
                'submitted_human' => optional($e->submitted_at)->diffForHumans(),
            ]);

        return $this->ok(['items' => $items]);
    }

    /** GET /admin/api/notifications */
    public function notifications(Request $request): JsonResponse
    {
        $user = Auth::user();
        $notifications = $request->boolean('unread_only')
            ? $user->unreadNotifications()->limit(20)->get()
            : $user->notifications()->limit(20)->get();

        $items = $notifications->map(fn ($n) => [
            'id' => $n->id,
            'message' => $n->data['message'] ?? ($n->data['description'] ?? 'Notification'),
            'time_human' => optional($n->created_at)->diffForHumans(),
            'read_at' => $n->read_at,
        ]);

        return $this->ok([
            'items' => $items,
            'meta' => ['unread_count' => $user->unreadNotifications()->count()],
        ]);
    }

    /** PATCH /admin/notifications/read-all */
    public function markAllNotificationsRead(): JsonResponse
    {
        Auth::user()->unreadNotifications->markAsRead();

        return $this->ok(['marked' => true]);
    }

    /** PATCH /api/notifications/{id}/read */
    public function markNotificationRead(string $id): JsonResponse
    {
        $notification = Auth::user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return $this->ok(['id' => $id, 'read' => true]);
    }

    /** GET /admin/api/analytics */
    public function analytics(): JsonResponse
    {
        $statusBreakdown = Internship::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')->pluck('total', 'status');

        // Last 6 weeks: reports submitted vs. reports due (active internships * 1 expected report/week)
        $weeks = collect(range(5, 0))->map(fn ($i) => now()->subWeeks($i)->format('M d'));
        $activeInternshipCount = Internship::whereIn('status', ['ACTIVE', 'PENDING'])->count();
        $submittedPerWeek = collect(range(5, 0))->map(function ($i) {
            return WeeklyReport::whereBetween('submitted_at', [now()->subWeeks($i)->startOfWeek(), now()->subWeeks($i)->endOfWeek()])->count();
        });

        $auditLog = ActivityLog::latest('created_at')->limit(20)->get()->map(fn (ActivityLog $log) => [
            'id' => $log->id,
            'description' => $log->description,
            'time_human' => optional($log->created_at)->diffForHumans(),
        ]);

        return $this->ok([
            'status_breakdown' => $statusBreakdown,
            'reports_weekly' => [
                'labels' => $weeks,
                'submitted' => $submittedPerWeek,
                'due' => array_fill(0, 6, $activeInternshipCount),
            ],
            'audit_log' => $auditLog,
        ]);
    }

    /**
     * GET /admin/api/sync-logs
     * TODO: JobPortalSyncLog.php not yet reviewed — assumed shape kept from original draft.
     */
    public function syncLogs(): JsonResponse
    {
        $items = JobPortalSyncLog::with('syncedBy')->latest('synced_at')->limit(30)->get()
            ->map(fn (JobPortalSyncLog $log) => [
                'id' => $log->id,
                'job_portal_student_id' => $log->job_portal_student_id,
                'sync_status' => $log->sync_status,
                'synced_by_name' => $log->syncedBy?->name,
                'synced_human' => optional($log->synced_at)->diffForHumans(),
            ]);

        $last = JobPortalSyncLog::latest('synced_at')->first();

        return $this->ok([
            'items' => $items,
            'meta' => [
                'last_synced_human' => optional($last?->synced_at)->diffForHumans(),
                'token_ok' => (bool) config('services.job_portal.token'),
                'last_import_count' => JobPortalSyncLog::where('sync_status', 'success')
                    ->where('synced_at', '>=', now()->subDay())->count(),
            ],
        ]);
    }

    /** POST /admin/job-portal/sync */
    public function triggerSync(JobPortalService $jobPortal): JsonResponse
    {
        $result = $jobPortal->pullSelectedStudents(Auth::id());

        ActivityLog::record(Auth::id(), 'jobportal.sync_triggered', JobPortalSyncLog::class, 0,
            "Job Portal sync triggered — {$result['imported']} imported, {$result['skipped']} skipped, {$result['failed']} failed");

        return $this->ok($result);
    }

    /** GET /admin/api/settings */
    public function settings(): JsonResponse
    {
        return $this->ok([
            'app_env' => app()->environment(),
            'laravel_version' => app()->version(),
            'documents_disk' => config('filesystems.default_documents_disk', 'documents'),
        ]);
    }

    /** POST /admin/settings/rotate-token */
    public function rotateToken(): JsonResponse
    {
        $serviceUser = User::firstOrCreate(
            ['email' => 'job-portal-integration@system.local'],
            ['name' => 'Job Portal Integration', 'password' => bcrypt(str()->random(32)), 'is_active' => true]
        );

        $serviceUser->tokens()->delete();
        $token = $serviceUser->createToken('job-portal-integration', ['job-portal:sync'])->plainTextToken;

        ActivityLog::record(Auth::id(), 'settings.token_rotated', User::class, $serviceUser->id,
            'Job Portal integration token rotated');

        return $this->ok(['token' => $token]);
    }

    // ---------------------------------------------------------------------
    // Response helpers — keep every JSON section in the exact shape the
    // frontend `sectionData()` Alpine factory expects, per error-handling.md §8.
    // ---------------------------------------------------------------------

    private function ok(array $data): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Operation completed successfully.',
            'data' => $data,
        ]);
    }

    private function paginated($items, $paginator): JsonResponse
    {
        return $this->ok([
            'items' => $items,
            'meta' => [
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }
}