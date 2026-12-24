<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCompanyRequest;
use App\Http\Requests\Admin\StoreInternshipRequest;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\CompanyMentor;
use App\Models\Document;
use App\Models\Evaluation;
use App\Models\FacultySupervisor;
use App\Models\Internship;
use App\Models\JobPortalSyncLog;
use App\Models\Student;
use App\Models\User;
use App\Models\Report;
use App\Support\ReportStatus;
use App\Services\JobPortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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
        return view('admin.dashboard', ['stats' => $this->dashboardStats()]);
    }

    /** GET /admin/api/section/{section} — lazy-loaded SPA section markup */
    public function section(string $section): \Illuminate\Http\Response
    {
        $partials = [
            'dashboard' => 'admin.partials.overview',
            'users' => 'admin.partials.users',
            'students' => 'admin.partials.students',
            'internships' => 'admin.partials.internships',
            'companies' => 'admin.partials.companies',
            'faculty' => 'admin.partials.faculty-supervisors',
            'mentors' => 'admin.partials.company-mentors',
            'reports' => 'admin.partials.weekly-reports',
            'documents' => 'admin.partials.documents',
            'evaluations' => 'admin.partials.evaluations',
            'notifications' => 'admin.partials.notifications',
            'analytics' => 'admin.partials.reports-analytics',
            'sync' => 'admin.partials.rest-api-integration',
            'settings' => 'admin.partials.settings',
        ];

        abort_unless(isset($partials[$section]), 404);

        $data = $section === 'dashboard' ? ['stats' => $this->dashboardStats()] : [];

        return response()->view($partials[$section], $data);
    }

    private function dashboardStats(): array
    {
        return [
            'total_students' => User::role('student')->count(),
            'active_placements' => Internship::whereIn('status', \App\Support\InternshipStatus::OPEN)->count(),
            'pending_review' => Internship::where('status', \App\Support\InternshipStatus::PENDING_VERIFICATION)->count(),
        ];
    }

    /** GET /admin/api/overview */
    public function overview(): JsonResponse
    {
        $this->authorize('viewAny', Internship::class);
        $awaiting = Internship::with(['student', 'company'])
            ->where('status', \App\Support\InternshipStatus::PENDING_VERIFICATION)
            ->latest('updated_at')
            ->limit(10)
            ->get()
            ->map(fn(Internship $i) => [
                'id' => $i->id,
                'internship_id' => $i->id,
                'student_name' => $i->student?->name,
                'program' => $i->student?->program,
                'company_name' => $i->company?->name ?? $i->company_name,
                'submitted_human' => optional($i->updated_at)->diffForHumans(),
            ]);

        $disputed = Internship::with(['student', 'company', 'companySupervisor.user'])
            ->where('status', \App\Support\InternshipStatus::DISPUTED)
            ->latest('disputed_at')
            ->limit(10)
            ->get()
            ->map(fn(Internship $i) => [
                'id' => $i->id,
                'student_name' => $i->student?->name,
                'company_name' => $i->company?->name ?? $i->company_name,
                'mentor_name' => $i->companySupervisor?->user?->name,
                'reason' => $i->dispute_reason,
                'disputed_human' => optional($i->disputed_at)->diffForHumans(),
            ]);

        $activity = ActivityLog::latest('created_at')->limit(8)->get()->map(fn(ActivityLog $log) => [
            'id' => $log->id,
            'description' => $log->description,
            'time_human' => optional($log->created_at)->diffForHumans(),
            'type' => str_contains($log->action, 'alert') ? 'alert'
                : (str_contains($log->action, 'completed') || str_contains($log->action, 'uploaded') ? 'success' : 'info'),
        ]);

        return $this->ok([
            'awaiting_verification' => $awaiting,
            'disputed' => $disputed,
            'recent_activity' => $activity,
        ]);
    }

    /** GET /admin/api/students */
    public function students(Request $request): JsonResponse
    {
        $query = User::role('student')
            ->with(['student', 'internships' => fn($q) => $q->latest('start_date')->limit(1)]);

        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('student', fn($q) => $q->where('student_code', 'like', "%{$search}%"))
                    ->orWhereHas('student', fn($q) => $q->where('program', 'like', "%{$search}%"));
            });
        }

        $perPage = (int) $request->query('per_page', 15);
        $paginated = $query->orderByDesc('id')->paginate($perPage);

        $items = collect($paginated->items())->map(function (User $s) {
            $current = $s->internships->first();
            // Read-only: a GET must never create rows. Users without a students row
            // simply show empty profile fields until one is created (user create / job-portal import).
            $studentModel = $s->student;

            return [
                'id' => $s->id,
                'student_id' => $studentModel?->id,
                'name' => $s->name,
                'student_id_number' => $studentModel?->student_code,
                'program' => $studentModel?->program,
                'internship_position' => $current?->position,
                'internship_status' => $current?->status,
            ];
        });

        return $this->paginated($items, $paginated);
    }

    /** GET /admin/api/internships */
    public function internships(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Internship::class);
        $query = Internship::with(['student.user', 'company', 'companySupervisor.user', 'academicMentor.user']);

        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('student', function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%")
                        ->orWhere('student_code', 'like', "%{$search}%");
                })->orWhereHas('company', function ($cq) use ($search) {
                    $cq->where('name', 'like', "%{$search}%");
                })->orWhere('position', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $paginated = $query->latest('created_at')->paginate(15);

        $items = collect($paginated->items())->map(fn(Internship $i) => [
            'id' => $i->id,
            'student_name' => $i->student?->name ?? $i->student?->user?->name ?? 'Unknown Student',
            'student_id_number' => $i->student?->student_code,
            'company_id' => $i->company_id,
            'company_name' => $i->company?->name ?? $i->company_name ?? 'N/A',
            'position_title' => $i->position,
            'department' => $i->department,
            'company_supervisor_id' => $i->company_supervisor_id,
            'academic_mentor_id' => $i->academic_mentor_id,
            'mentor_name' => $i->companySupervisor?->user?->name ?? $i->companySupervisor?->name,
            'faculty_name' => $i->academicMentor?->user?->name ?? $i->academicMentor?->name,
            'start_date' => optional($i->start_date)->format('M d, Y'),
            'end_date' => optional($i->end_date)->format('M d, Y'),
            'status' => $i->status,
        ]);

        $counts = [
            'active' => Internship::where('status', \App\Support\InternshipStatus::IN_PROGRESS)->count(),
            'pending' => Internship::where('status', \App\Support\InternshipStatus::PENDING_VERIFICATION)->count(),
            'completed' => Internship::where('status', \App\Support\InternshipStatus::COMPLETED)->count(),
            'terminated' => Internship::where('status', \App\Support\InternshipStatus::TERMINATED)->count(),
            'disputed' => Internship::where('status', \App\Support\InternshipStatus::DISPUTED)->count(),
        ];

        $response = $this->paginated($items, $paginated);
        $data = $response->getData(true)['data'];
        $data['meta']['counts'] = $counts;

        return $this->ok($data);
    }

    /**
     * POST /admin/internships
     * Creates a new internship. FKs: student_id -> students.id, company_id -> companies.id,
     * academic_mentor_id -> faculty_supervisors.id, company_supervisor_id -> company_mentors.id.
     */
    public function storeInternship(StoreInternshipRequest $request): JsonResponse
    {
        $this->authorize('create', Internship::class);

        $validated = $request->validated();

        $validated['status'] = \App\Support\InternshipStatus::PENDING_ASSIGNMENT;
        $validated['created_by'] = Auth::id();
        $validated['company_name'] = Company::whereKey($validated['company_id'])->value('name');
        $validated['total_weeks'] ??= max(1, (int) ceil(
            \Illuminate\Support\Carbon::parse($validated['start_date'])
                ->diffInDays(\Illuminate\Support\Carbon::parse($validated['end_date'])) / 7
        ));

        $internship = Internship::create($validated);
        $internship->load(['student', 'company', 'companySupervisor', 'academicMentor']);

        ActivityLog::record(
            Auth::id(),
            'internship.created',
            Internship::class,
            $internship->id,
            "Internship created for {$internship->student?->name} at {$internship->company?->name}"
        );

        return $this->ok([
            'id' => $internship->id,
            'student_name' => $internship->student?->name,
            'company_name' => $internship->company?->name,
            'position_title' => $internship->position,
            'mentor_name' => $internship->companySupervisor?->name,
            'faculty_name' => $internship->academicMentor?->name,
            'status' => $internship->status,
        ]);
    }
    /** PATCH /admin/internships/{internship} — edit position, company, dates. */
    public function updateInternship(Request $request, Internship $internship): JsonResponse
    {
        $this->authorize('update', $internship); // 403 once completed/terminated

        $validated = $request->validate([
            // Active companies only, but keep the current one even if it was deactivated later.
            'company_id' => [
                'sometimes', 'required',
                Rule::exists('companies', 'id')
                    ->where(fn($q) => $q->where(fn($g) => $g->where('is_active', true)->orWhere('id', $internship->company_id)))
            ],
            'company_name' => ['sometimes', 'required', 'string', 'max:255'],
            'position' => ['sometimes', 'required', 'string', 'max:255'],
            'position_title' => ['sometimes', 'required', 'string', 'max:255'],
            'department' => ['sometimes', 'nullable', 'string', 'max:255'],
            'company_supervisor_id' => ['sometimes', 'nullable', 'integer', 'exists:company_mentors,id'],
            'academic_mentor_id' => ['sometimes', 'nullable', 'integer', 'exists:faculty_supervisors,id'],
            'company_supervisor_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'academic_mentor_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'start_date' => ['sometimes', 'required', 'date'],
            'end_date' => ['sometimes', 'required', 'date', 'after:' . ($request->input('start_date') ?: $internship->start_date?->toDateString() ?: 'today')],
            'total_weeks' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ]);

        if (!empty($validated['company_id'])) {
            $validated['company_name'] = Company::whereKey($validated['company_id'])->value('name');
        } elseif (!empty($validated['company_name'])) {
            $name = trim($validated['company_name']);
            $validated['company_id'] = Company::where('name', $name)->value('id')
                ?? Company::create(['name' => $name])->id;
            $validated['company_name'] = $name;
        }
        if (!isset($validated['position']) && isset($validated['position_title'])) {
            $validated['position'] = $validated['position_title'];
        }
        unset($validated['position_title']);

        // Resolve free-text mentor / faculty names to their existing records.
        $targetCompanyId = $validated['company_id'] ?? $internship->company_id;
        $targetCompanyName = Company::whereKey($targetCompanyId)->value('name')
            ?? $validated['company_name']
            ?? $internship->company_name
            ?? 'the selected company';

        if (array_key_exists('company_supervisor_name', $validated)) {
            $mentorName = trim(preg_replace('/\s+/', ' ', (string) $validated['company_supervisor_name']));
            if ($mentorName === '') {
                $validated['company_supervisor_id'] = null;
            } else {
                $matches = CompanyMentor::with(['user', 'company'])
                    ->whereHas('user', fn($q) => $q->whereRaw('LOWER(name) = ?', [mb_strtolower($mentorName)]))
                    ->get();
                if ($matches->isEmpty()) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'company_supervisor_name' => "No company mentor named \"{$mentorName}\" was found. Add the mentor under Company Mentors for \"{$targetCompanyName}\" first.",
                    ]);
                }
                $inCompany = $matches->filter(fn($m) => $m->company_id == $targetCompanyId);
                $mentor = $inCompany->firstWhere('is_active', true) ?? $inCompany->first();
                if ($mentor) {
                    $validated['company_supervisor_id'] = $mentor->id;
                } else {
                    $other = $matches->firstWhere('is_active', true) ?? $matches->first();
                    if ($other->id == $internship->company_supervisor_id) {
                        // Same person as the current mentor: a company move simply clears the link.
                        $validated['company_supervisor_id'] = null;
                    } else {
                        $otherName = $other->user?->name ?? $mentorName;
                        $otherCompany = $other->company?->name ?? 'another company';
                        throw \Illuminate\Validation\ValidationException::withMessages([
                            'company_supervisor_name' => "\"{$otherName}\" is a Company Mentor at \"{$otherCompany}\", not at \"{$targetCompanyName}\". Choose a mentor for \"{$targetCompanyName}\" or change the company.",
                        ]);
                    }
                }
            }
        }

        if (array_key_exists('academic_mentor_name', $validated)) {
            $facultyName = trim(preg_replace('/\s+/', ' ', (string) $validated['academic_mentor_name']));
            if ($facultyName === '') {
                $validated['academic_mentor_id'] = null;
            } else {
                $faculty = FacultySupervisor::with('user')
                    ->whereHas('user', fn($q) => $q->whereRaw('LOWER(name) = ?', [mb_strtolower($facultyName)]))
                    ->get()
                    ->first();
                if (!$faculty) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'academic_mentor_name' => "No faculty supervisor named \"{$facultyName}\" was found. Add them under Faculty Supervisors first.",
                    ]);
                }
                $validated['academic_mentor_id'] = $faculty->id;
            }
        }
        unset($validated['company_supervisor_name'], $validated['academic_mentor_name']);

        // A company mentor belongs to one company: reject an explicit mismatch and
        // clear the existing link when the internship moves to a different company.
        if (!empty($validated['company_id'])) {
            $mentorId = array_key_exists('company_supervisor_id', $validated)
                ? $validated['company_supervisor_id']
                : $internship->company_supervisor_id;
            $mentor = $mentorId ? CompanyMentor::with(['user', 'company'])->find($mentorId) : null;
            if ($mentor && $mentor->company_id != $validated['company_id']) {
                if (!empty($validated['company_supervisor_id'])) {
                    $otherName = $mentor->user?->name ?? 'This Company Mentor';
                    $otherCompany = $mentor->company?->name ?? 'another company';
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'company_supervisor_id' => "\"{$otherName}\" is a Company Mentor at \"{$otherCompany}\", not at \"{$targetCompanyName}\". Choose a mentor for \"{$targetCompanyName}\" or change the company.",
                    ]);
                }
                $validated['company_supervisor_id'] = null;
            }
        }

        $internship->update($validated);
        $internship->load(['student', 'company', 'companySupervisor.user', 'academicMentor.user']);

        ActivityLog::record(
            Auth::id(),
            'internship.updated',
            Internship::class,
            $internship->id,
            "Internship #{$internship->id} updated"
        );

        return $this->ok([
            'id' => $internship->id,
            'student_name' => $internship->student?->name,
            'company_id' => $internship->company_id,
            'company_name' => $internship->company?->name,
            'position_title' => $internship->position,
            'company_supervisor_id' => $internship->company_supervisor_id,
            'academic_mentor_id' => $internship->academic_mentor_id,
            'mentor_name' => $internship->companySupervisor?->user?->name ?? $internship->companySupervisor?->name,
            'faculty_name' => $internship->academicMentor?->user?->name ?? $internship->academicMentor?->name,
            'start_date' => $internship->start_date,
            'end_date' => $internship->end_date,
            'status' => $internship->status,
        ]);
    }

    /** POST /admin/companies */
    public function storeCompany(StoreCompanyRequest $request): JsonResponse
    {
        $company = Company::create($request->validated());

        ActivityLog::record(
            Auth::id(),
            'company.created',
            Company::class,
            $company->id,
            "Company \"{$company->name}\" registered"
        );

        return $this->ok([
            'id' => $company->id,
            'name' => $company->name,
            'industry' => $company->industry,
            'address' => $company->address,
            'active_interns_count' => 0,
        ]);
    }

    /** PATCH /admin/companies/{company} */
    public function updateCompany(StoreCompanyRequest $request, Company $company): JsonResponse
    {
        $company->update($request->validated());

        ActivityLog::record(
            Auth::id(),
            'company.updated',
            Company::class,
            $company->id,
            "Company \"{$company->name}\" updated"
        );

        return $this->ok([
            'id' => $company->id,
            'name' => $company->name,
            'industry' => $company->industry,
            'address' => $company->address,
            'is_active' => $company->is_active,
        ]);
    }

    /** POST /admin/companies/{company}/deactivate — flag only; past internships are kept. */
    public function deactivateCompany(Company $company): JsonResponse
    {
        $company->is_active = false;
        $company->save();

        ActivityLog::record(
            Auth::id(),
            'company.deactivated',
            Company::class,
            $company->id,
            "Company \"{$company->name}\" deactivated"
        );

        return $this->ok(['id' => $company->id, 'is_active' => false]);
    }

    /** GET /admin/api/companies */
    public function companies(Request $request): JsonResponse
    {
        $query = Company::withCount(['internships as active_interns_count' => fn($q) => $q->whereIn('status', \App\Support\InternshipStatus::OPEN)]);

        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('industry', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $perPage = (int) $request->query('per_page', 10);
        $paginated = $query->orderBy('name')->paginate($perPage);

        $items = collect($paginated->items())->map(fn(Company $c) => [
            'id' => $c->id,
            'name' => $c->name,
            'industry' => $c->industry,
            'address' => $c->address,
            'active_interns_count' => $c->active_interns_count,
            'is_active' => (bool) $c->is_active,
        ]);

        $totalPartners = Company::count();
        $activeInterns = Internship::whereIn('status', \App\Support\InternshipStatus::OPEN)->count();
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
     */
    public function facultySupervisors(): JsonResponse
    {
        $items = FacultySupervisor::with('user')
            ->withCount([
                'internships as assigned_students_count' => fn($q) => $q->whereIn('status', \App\Support\InternshipStatus::OPEN),
            ])
            ->get()
            ->map(fn(FacultySupervisor $f) => [
                'id' => $f->id,
                'user_id' => $f->user_id,
                'name' => $f->user?->name,
                'department' => $f->department,
                'is_active' => (bool) $f->user?->is_active,
                'assigned_students_count' => $f->assigned_students_count,
                'pending_reports_count' => Report::whereHas('internship', fn($q) => $q->where('academic_mentor_id', $f->id))
                    ->where('status', ReportStatus::SUBMITTED)->count(),
            ]);

        return $this->ok(['items' => $items]);
    }

    public function eligibleFacultySupervisorUsers(): JsonResponse
    {
        $existingUserIds = FacultySupervisor::pluck('user_id');

        // Only accounts that cannot already hold another role: never turn a student,
        // mentor or admin into a dual-role account, and never offer the integration user.
        $users = User::whereNotIn('id', $existingUserIds)
            ->where('email', '!=', 'job-portal-integration@system.local')
            ->whereDoesntHave('roles', fn($q) => $q->whereIn('name', ['admin', 'student', 'company_mentor']))
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn(User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
            ]);

        return $this->ok(['items' => $users]);
    }

    /**
     * POST /admin/faculty-supervisors
     * Creates the profile row for an EXISTING user and grants the Spatie
     * 'faculty_supervisor' role so role-gated routes/middleware pick them up.
     * fillable per FacultySupervisor.php: user_id, department, designation.
     */
    public function storeFacultySupervisor(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id', 'unique:faculty_supervisors,user_id'],
            'department' => ['required', 'string', 'max:255'],
            'designation' => ['nullable', 'string', 'max:255'],
        ]);

        $target = User::findOrFail($validated['user_id']);
        if ($target->hasAnyRole(['admin', 'student', 'company_mentor'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'user_id' => 'This account already holds another role and cannot become a faculty supervisor.',
            ]);
        }

        $supervisor = FacultySupervisor::create($validated);
        $supervisor->load('user');

        // Requires HasRoles trait on User — already relied on elsewhere (User::role('student')).
        $supervisor->user->syncRoles(['faculty_supervisor']);

        ActivityLog::record(
            Auth::id(),
            'faculty_supervisor.created',
            FacultySupervisor::class,
            $supervisor->id,
            "Faculty Supervisor profile created for {$supervisor->user?->name}"
        );

        return $this->ok([
            'id' => $supervisor->id,
            'user_id' => $supervisor->user_id,
            'name' => $supervisor->user?->name,
            'department' => $supervisor->department,
            'is_active' => (bool) $supervisor->user?->is_active,
            'assigned_students_count' => 0,
            'pending_reports_count' => 0,
        ]);
    }
    /**
     * GET /admin/api/company-mentors
     */
    public function companyMentors(): JsonResponse
    {
        $items = CompanyMentor::with(['user', 'company'])
            ->withCount(['internships as assigned_interns_count' => fn($q) => $q->whereIn('status', \App\Support\InternshipStatus::OPEN)])
            ->get()
            ->map(fn(CompanyMentor $m) => [
                'id' => $m->id,
                'name' => $m->user?->name,
                'company_name' => $m->company?->name,
                'company_id' => $m->company_id,
                'designation' => $m->designation,
                'assigned_interns_count' => $m->assigned_interns_count,
                'is_active' => $m->is_active,
            ]);

        return $this->ok(['items' => $items]);
    }

    /** GET /admin/api/weekly-reports */
    public function weeklyReports(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Report::class);
        // Your WeeklyReport.php uses user_id (not student_id) — corrected relation name below.
        $query = Report::with('user');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $items = $query->latest('submitted_at')->limit(50)->get()->map(fn(Report $r) => [
            'id' => $r->id,
            'student_name' => $r->user?->name,
            'week_number' => $r->week_number,
            'submitted_human' => optional($r->submitted_at)->diffForHumans(),
            'status' => $r->status,
        ]);

        return $this->ok(['items' => $items]);
    }

    /** GET /admin/api/documents */
    public function documents(): JsonResponse
    {
        $this->authorize('viewAny', Document::class);
        // Uses your real Document model: fillable is user_id, internship_id, name, file_path,
        // file_type, extension, file_size, category — column names below adjusted to match.
        $items = Document::with(['user', 'internship.student', 'internship.company'])
            ->latest('created_at')->limit(50)->get()
            ->map(fn(Document $d) => [
                'id' => $d->id,
                'file_name' => $d->name,
                'document_type' => $d->category,
                'uploaded_by_name' => $d->user?->name,
                'internship_label' => trim(($d->internship?->student?->name ?? '') . ' @ ' . ($d->internship?->company?->name ?? '')),
                'is_verified' => (bool) $d->is_verified,
            ]);

        return $this->ok(['items' => $items]);
    }

    /** POST /api/documents/{document}/verify */
    public function verifyDocument(Document $document): JsonResponse
    {
        $this->authorize('verify', $document); // admin, or the faculty supervisor assigned to this student

        $document->update(['is_verified' => true, 'verified_by' => Auth::id(), 'verified_at' => now()]);

        ActivityLog::record(
            Auth::id(),
            'document.verified',
            Document::class,
            $document->id,
            "Verified document \"{$document->name}\""
        );

        return $this->ok(['id' => $document->id, 'is_verified' => true]);
    }

    /**
     * GET /admin/api/evaluations
     */
    public function evaluations(): JsonResponse
    {
        $this->authorize('viewAny', Evaluation::class);
        $items = Evaluation::with(['internship.student', 'internship.company', 'companyMentor.user'])
            ->latest('submitted_at')->limit(50)->get()
            ->map(fn(Evaluation $e) => [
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

        // Badge-only call: skip loading/mapping 20 notification rows just for a count.
        if ($request->boolean('count_only')) {
            return $this->ok([
                'items' => [],
                'meta' => ['unread_count' => $user->unreadNotifications()->count()],
            ]);
        }

        $notifications = $request->boolean('unread_only')
            ? $user->unreadNotifications()->limit(20)->get()
            : $user->notifications()->limit(20)->get();

        $items = $notifications->map(fn($n) => [
            'id' => $n->id,
            // Notifications are App\Models\Notification rows (title/body/related_url), not Laravel's data JSON.
            'message' => trim(($n->title ?? '') . ($n->body ? ' — ' . $n->body : '')) ?: 'Notification',
            'related_url' => $n->related_url,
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
        $this->authorize('viewAny', Internship::class);
        $statusBreakdown = Internship::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')->pluck('total', 'status');

        // Last 6 weeks: reports submitted vs. reports due (active internships * 1 expected report/week)
        $weeks = collect(range(5, 0))->map(fn($i) => now()->subWeeks($i)->format('M d'));
        $activeInternshipCount = Internship::whereIn('status', \App\Support\InternshipStatus::OPEN)->count();
        $submittedPerWeek = collect(range(5, 0))->map(function ($i) {
            return Report::whereBetween('submitted_at', [now()->subWeeks($i)->startOfWeek(), now()->subWeeks($i)->endOfWeek()])->count();
        });

        $auditLog = ActivityLog::latest('created_at')->limit(20)->get()->map(fn(ActivityLog $log) => [
            'id' => $log->id,
            'description' => $log->description,
            'time_human' => optional($log->created_at)->diffForHumans(),
        ]);

        return $this->ok([
            'status_breakdown' => $statusBreakdown,
            'reports_weekly' => [
                'labels' => $weeks,
                'submitted' => $submittedPerWeek,
                'due' => collect(range(5, 0))->map(function ($i) {
                    $from = now()->subWeeks($i)->startOfWeek();
                    $to = now()->subWeeks($i)->endOfWeek();
                    // One report is due per internship that was running during that week.
                    return Internship::whereIn('status', [
                        \App\Support\InternshipStatus::IN_PROGRESS,
                        \App\Support\InternshipStatus::PENDING_VERIFICATION,
                        \App\Support\InternshipStatus::COMPLETED,
                    ])
                        ->where('start_date', '<=', $to)
                        ->where(fn($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $from))
                        ->count();
                }),
            ],
            'audit_log' => $auditLog,
        ]);
    }

    /**
     * GET /admin/api/sync-logs
     */
    public function syncLogs(): JsonResponse
    {
        $items = JobPortalSyncLog::with('syncedBy')->latest('synced_at')->limit(30)->get()
            ->map(fn(JobPortalSyncLog $log) => [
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

        ActivityLog::record(
            Auth::id(),
            'jobportal.sync_triggered',
            JobPortalSyncLog::class,
            0,
            "Job Portal sync triggered — {$result['imported']} imported, {$result['skipped']} skipped, {$result['failed']} failed"
        );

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

        ActivityLog::record(
            Auth::id(),
            'settings.token_rotated',
            User::class,
            $serviceUser->id,
            'Job Portal integration token rotated'
        );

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