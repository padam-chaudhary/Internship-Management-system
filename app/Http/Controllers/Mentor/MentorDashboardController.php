<?php

namespace App\Http\Controllers\Mentor;

use App\Exceptions\MentorVerificationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEvaluationRequest;
use App\Http\Requests\UploadDocumentRequest;
use App\Models\ActivityLog;
use App\Models\CompanyMentor;
use App\Models\Document;
use App\Models\Evaluation;
use App\Models\FeedbackRequest;
use App\Notifications\MentorDispute;
use App\Notifications\MentorVerification;
use App\Models\Internship;
use App\Models\Notification;
use App\Models\Report;
use App\Models\User;
use App\Support\InternshipStatus;
use App\Support\ReportStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MentorDashboardController extends Controller
{
    private function activeMentorOrFail(): CompanyMentor
    {
        $mentor = Auth::user()->companyMentorProfile;

        abort_unless($mentor, 403, 'No company mentor profile found for this account.');
        abort_unless($mentor->is_active, 403, 'Your mentor account has been deactivated.');

        return $mentor;
    }

    public function index(): View
    {
        $user = Auth::user();
        $mentor = $this->activeMentorOrFail();

        $baseQuery = Internship::where('company_supervisor_id', $mentor->id);

        $activeInternsCount = (clone $baseQuery)->where('status', \App\Support\InternshipStatus::IN_PROGRESS)->count();

        $newInternsThisMonth = (clone $baseQuery)
            ->where('status', \App\Support\InternshipStatus::IN_PROGRESS)
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();

        $internshipIds = (clone $baseQuery)->pluck('id');

        $reportsQueue = Report::whereIn('internship_id', $internshipIds)
            ->where('status', ReportStatus::SUBMITTED)
            ->with('internship.student')
            ->orderByDesc('submitted_at')
            ->get();

        $pendingApprovalsCount = $reportsQueue->count();

        $dueToday = $reportsQueue->filter(
            fn($r) => $r->submitted_at && $r->submitted_at->isToday()
        )->count();

        $avgScore = $mentor ? Evaluation::where('company_mentor_id', $mentor->id)->avg('overall_score') : null;
        $avgPerformance = $avgScore ? (int) round(($avgScore / 5) * 100) : 0;

        $totalCertificates = Document::where('user_id', $user->id)
            ->where('category', 'certificate')
            ->whereYear('created_at', now()->year)
            ->count();

        $evaluatedCount = Evaluation::whereIn('internship_id', $internshipIds)->count();
        $quarterlyProgress = $internshipIds->count() > 0
            ? (int) round(($evaluatedCount / $internshipIds->count()) * 100)
            : 0;

        $submittableInternships = (clone $baseQuery)
            ->whereIn('status', \App\Support\InternshipStatus::OPEN)
            ->with('student')
            ->get();

        return view('mentor.dashboard', [
            'mentor' => $mentor,
            'activeInternsCount' => $activeInternsCount,
            'newInternsThisMonth' => $newInternsThisMonth,
            'pendingApprovalsCount' => $pendingApprovalsCount,
            'dueToday' => $dueToday,
            'avgPerformance' => $avgPerformance,
            'totalCertificates' => $totalCertificates,
            'reportsQueue' => $reportsQueue,
            'quarterlyProgress' => $quarterlyProgress,
            'submittableInternships' => $submittableInternships,
        ]);
    }

    public function interns(Request $request): View
    {
        $mentor = $this->activeMentorOrFail();

        $baseQuery = Internship::where('company_supervisor_id', $mentor->id);

        $activeInternsCount = (clone $baseQuery)->where('status', \App\Support\InternshipStatus::IN_PROGRESS)->count();

        $internshipIds = (clone $baseQuery)->pluck('id');
        $pendingReportsCount = Report::whereIn('internship_id', $internshipIds)
            ->where('status', ReportStatus::SUBMITTED)
            ->count();

        $allInternships = (clone $baseQuery)->get();
        $avgCompletion = $allInternships->isNotEmpty()
            ? (int) round($allInternships->avg(fn($i) => $i->completion_percentage ?? 0))
            : 0;

        $listQuery = (clone $baseQuery)
            ->with(['student.user', 'reports' => fn($q) => $q->orderByDesc('week_number')->limit(1)]);

        if ($search = $request->query('search')) {
            $listQuery->whereHas('student', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('student_code', 'like', "%{$search}%");
            });
        }

        $internships = $listQuery->latest('start_date')->paginate(10)->withQueryString();

        return view('mentor.partials.assigned-interns', [
            'internships' => $internships,
            'activeInternsCount' => $activeInternsCount,
            'pendingReportsCount' => $pendingReportsCount,
            'avgCompletion' => $avgCompletion,
            'search' => $search ?? '',
            'mentor' => $mentor,
        ]);
    }

    public function verifyIndex(Request $request): View
    {
        $mentor = $this->activeMentorOrFail();
        $search = $request->query('student_code');

        $baseQuery = Internship::where('company_supervisor_id', $mentor->id)->with(['student.user']);

        if ($search) {
            $internship = (clone $baseQuery)
                ->whereHas('student', function ($q) use ($search) {
                    $q->where('student_code', $search)
                        ->orWhere('name', 'like', "%{$search}%");
                })
                ->latest('created_at')
                ->first();
        } else {
            $internship = (clone $baseQuery)
                ->where('status', \App\Support\InternshipStatus::PENDING_VERIFICATION)
                ->whereNull('mentor_verified_at')
                ->whereNull('disputed_at')
                ->oldest('created_at')
                ->first();
        }

        $pendingCount = (clone $baseQuery)
            ->where('status', \App\Support\InternshipStatus::PENDING_VERIFICATION)
            ->whereNull('mentor_verified_at')
            ->whereNull('disputed_at')
            ->whereNotIn('status', [\App\Support\InternshipStatus::PENDING_ASSIGNMENT])
            ->count();

        return view('mentor.partials.verify-students', [
            'mentor' => $mentor,
            'internship' => $internship,
            'pendingCount' => $pendingCount,
            'search' => $search ?? '',
        ]);
    }

    public function confirmVerification(Request $request, Internship $internship): RedirectResponse
    {
        $mentor = $this->activeMentorOrFail();
        $this->authorize('verify', $internship);

        if ($internship->disputed_at) {
            return back()->with('error', 'This placement is under admin review.');
        }

        // docs/error-handling.md §6: re-verifying is an invalid state transition (409).
        if (!is_null($internship->mentor_verified_at)) {
            throw new MentorVerificationException('This placement has already been verified.');
        }

        if (
            !in_array($internship->status, [
                \App\Support\InternshipStatus::PENDING_VERIFICATION,
                \App\Support\InternshipStatus::IN_PROGRESS,
            ], true)
        ) {
            throw new MentorVerificationException('This placement cannot be verified in its current state.');
        }

        $request->validate([
            'confirm' => ['accepted'],
        ]);

        $updates = [];
        if (is_null($internship->mentor_verified_at)) {
            $updates['mentor_verified_at'] = now();
            $updates['mentor_verified_by'] = $mentor->id;
        }
        if ($internship->status === \App\Support\InternshipStatus::PENDING_VERIFICATION) {
            $updates['status'] = \App\Support\InternshipStatus::IN_PROGRESS;
        }
        if (!empty($updates)) {
            $internship->update($updates);
        }

        $internship->loadMissing(['student.user', 'academicMentor.user', 'company']);
        $studentName = $internship->student?->name ?? 'Student';
        $companyName = $internship->company?->name ?? $internship->company_name ?? 'Company';

        ActivityLog::record(
            Auth::id(),
            'internship.mentor_verified',
            Internship::class,
            $internship->id,
            "Company mentor verified placement for {$studentName} at {$companyName}"
        );

        if ($studentUser = $internship->student?->user) {
            Notification::create([
                'notifiable_id' => $studentUser->id,
                'notifiable_type' => User::class,
                'type' => 'placement',
                'title' => 'Placement Verified',
                'body' => Auth::user()->name . " confirmed your placement at {$companyName}. Your internship is now active.",
                'related_url' => route('internship.index'),
            ]);

        }

        if ($facultyUser = $internship->academicMentor?->user) {
            Notification::create([
                'notifiable_id' => $facultyUser->id,
                'notifiable_type' => User::class,
                'type' => 'placement',
                'title' => 'Mentor Verification Complete',
                'body' => Auth::user()->name . " verified {$studentName} at {$companyName}.",
                'related_url' => route('faculty.dashboard') . '#students',
            ]);
        }

        foreach (User::role('admin')->get() as $admin) {
            Notification::create([
                'notifiable_id' => $admin->id,
                'notifiable_type' => User::class,
                'type' => 'placement',
                'title' => 'Mentor Verification Complete',
                'body' => Auth::user()->name . " verified {$studentName} at {$companyName}.",
                'related_url' => route('admin.dashboard'),
            ]);
        }

        return redirect()
            ->route('mentor.verify.index')
            ->with('success', 'Student verified and placement activated.');
    }

    public function disputeVerification(Request $request, Internship $internship): RedirectResponse
    {
        $mentor = $this->activeMentorOrFail();
        $this->authorize('verify', $internship);

        if ($internship->isReadOnly()) {
            throw new MentorVerificationException('This placement is closed and can no longer be disputed.');
        }

        if ($internship->status === InternshipStatus::DISPUTED) {
            throw new MentorVerificationException('This placement is already flagged and awaiting admin review.');
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $previouslyVerifiedAt = $internship->mentor_verified_at;

        // Placement moves to `disputed`; it leaves the mentor's verify queue and
        // waits for an Admin to reinstate (re-link a mentor) or terminate it.
        $internship->update([
            'status' => \App\Support\InternshipStatus::DISPUTED,
            'mentor_verified_at' => null,
            'disputed_at' => now(),
            'dispute_reason' => $validated['reason'],
        ]);

        $internship->loadMissing(['student.user', 'academicMentor.user', 'company']);
        $studentName = $internship->student?->name ?? 'Student';
        $companyName = $internship->company?->name ?? $internship->company_name ?? 'Company';

        ActivityLog::record(
            Auth::id(),
            'internship.verification_disputed',
            Internship::class,
            $internship->id,
            "Company mentor disputed placement for {$studentName} at {$companyName}: {$validated['reason']}"
            . ($previouslyVerifiedAt ? ' (had been verified on ' . $previouslyVerifiedAt->toDateTimeString() . ')' : '')
        );

        if ($studentUser = $internship->student?->user) {
            Notification::create([
                'notifiable_id' => $studentUser->id,
                'notifiable_type' => User::class,
                'type' => 'placement',
                'title' => 'Placement Under Review',
                'body' => "Your placement at {$companyName} was flagged by the mentor and is awaiting admin review.",
                'related_url' => route('internship.index'),
            ]);

        }

        if ($facultyUser = $internship->academicMentor?->user) {
            Notification::create([
                'notifiable_id' => $facultyUser->id,
                'notifiable_type' => User::class,
                'type' => 'placement',
                'title' => 'Placement Disputed by Mentor',
                'body' => "The company mentor disputed {$studentName}'s placement at {$companyName}. An admin will review it.",
                'related_url' => route('faculty.dashboard') . '#students',
            ]);
        }

        foreach (User::role('admin')->get() as $admin) {
            Notification::create([
                'notifiable_id' => $admin->id,
                'notifiable_type' => User::class,
                'type' => 'placement',
                'title' => 'Placement Disputed by Mentor',
                'body' => Auth::user()->name . " disputed {$studentName}'s placement at {$companyName}: {$validated['reason']}",
                'related_url' => route('admin.dashboard'),
            ]);
        }

        return redirect()
            ->route('mentor.verify.index')
            ->with('success', 'Placement flagged and sent to administrators for review.');
    }

    public function weeklyReports(Request $request): View
    {
        $mentor = $this->activeMentorOrFail();
        $search = $request->query('student_code');

        $baseQuery = Internship::where('company_supervisor_id', $mentor->id)->with(['student.user']);

        if ($search) {
            $internship = (clone $baseQuery)
                ->whereHas('student', function ($q) use ($search) {
                    $q->where('student_code', $search)
                        ->orWhere('name', 'like', "%{$search}%");
                })
                ->latest('created_at')
                ->first();
        } else {
            $internship = (clone $baseQuery)->where('status', \App\Support\InternshipStatus::IN_PROGRESS)->latest('created_at')->first()
                ?? (clone $baseQuery)->latest('created_at')->first();
        }

        $reports = collect();
        $pendingReviewsCount = 0;
        $totalWeeks = null;
        $currentWeek = 0;
        $percent = 0;

        if ($internship) {
            $reports = Report::where('internship_id', $internship->id)
                ->orderByDesc('week_number')
                ->get();

            $pendingReviewsCount = $reports->where('status', ReportStatus::SUBMITTED)->count();
            $totalWeeks = $internship->total_weeks;
            $currentWeek = (int) ($reports->max('week_number') ?? 0);
            $percent = $totalWeeks ? (int) round(($currentWeek / $totalWeeks) * 100) : 0;
        }

        return view('mentor.partials.weekly-reports', [
            'mentor' => $mentor,
            'internship' => $internship,
            'reports' => $reports,
            'pendingReviewsCount' => $pendingReviewsCount,
            'totalWeeks' => $totalWeeks,
            'currentWeek' => $currentWeek,
            'percent' => $percent,
            'search' => $search ?? '',
        ]);
    }

    public function documentsIndex(Request $request): View
    {
        $mentor = $this->activeMentorOrFail();

        $search = $request->query('student_code');

        $baseQuery = Internship::where('company_supervisor_id', $mentor->id)->with(['student.user']);

        if ($search) {
            $internship = (clone $baseQuery)
                ->whereHas('student', function ($q) use ($search) {
                    $q->where('student_code', $search)
                        ->orWhere('name', 'like', "%{$search}%");
                })
                ->latest('created_at')
                ->first();
        } else {
            $internship = (clone $baseQuery)->where('status', \App\Support\InternshipStatus::IN_PROGRESS)->latest('created_at')->first()
                ?? (clone $baseQuery)->latest('created_at')->first();
        }

        $certificateDoc = null;
        $evaluationDoc = null;
        $offerLetterDoc = null;
        $otherDocs = collect();
        $pendingCount = 0;

        if ($internship) {
            // All documents on this internship, not only the mentor's own uploads.
            $documents = Document::where('internship_id', $internship->id)
                ->latest()
                ->get();

            $certificateDoc = $documents->firstWhere('category', 'certificate');
            $evaluationDoc = $documents->firstWhere('category', 'evaluation_letter');
            $offerLetterDoc = $documents->firstWhere('category', 'offer_letter');
            $otherDocs = $documents->where('category', 'other')->values();

            $pendingCount = collect([$certificateDoc, $evaluationDoc, $offerLetterDoc])
                ->filter(fn($d) => is_null($d))
                ->count();
        }

        $submittableInternships = (clone $baseQuery)
            ->whereIn('status', \App\Support\InternshipStatus::OPEN)
            ->get();

        return view('mentor.partials.documents', [
            'mentor' => $mentor,
            'internship' => $internship,
            'certificateDoc' => $certificateDoc,
            'evaluationDoc' => $evaluationDoc,
            'offerLetterDoc' => $offerLetterDoc,
            'otherDocs' => $otherDocs,
            'pendingCount' => $pendingCount,
            'submittableInternships' => $submittableInternships,
            'search' => $search ?? '',
        ]);
    }

    public function uploadFinalDocument(UploadDocumentRequest $request): RedirectResponse
    {
        $mentor = $this->activeMentorOrFail();

        $validated = $request->validated();

        // 404 (not 403) for someone else's internship: no confirmation it exists.
        $internship = Internship::where('id', $validated['internship_id'])
            ->where('company_supervisor_id', $mentor->id)
            ->with(['student.user', 'academicMentor.user'])
            ->firstOrFail();

        // Read-only once completed/terminated (docs/architecture.md §13).
        if ($internship->isReadOnly()) {
            throw new \App\Exceptions\InvalidDocumentUploadException('This internship is closed; documents can no longer be uploaded.');
        }

        $this->authorize('upload', [Document::class, $internship, $validated['document_type']]);

        $uploadedFile = $request->file('file');
        $storedName = Str::uuid() . '.' . $uploadedFile->getClientOriginalExtension();
        $path = $uploadedFile->storeAs(
            'certificates/' . $internship->id,
            $storedName,
            'documents'
        );

        $doc = Document::create([
            'user_id' => Auth::id(),
            'internship_id' => $internship->id,
            'name' => $uploadedFile->getClientOriginalName(),
            'file_path' => $path,
            'file_type' => $uploadedFile->getMimeType(),
            'extension' => $uploadedFile->getClientOriginalExtension(),
            'file_size' => $uploadedFile->getSize(),
            'category' => $validated['document_type'],
            'uploaded_by_role' => 'company_mentor',
        ]);

        $typeLabel = str_replace('_', ' ', $validated['document_type']);
        ActivityLog::record(Auth::id(), 'document.uploaded', Document::class, $doc->id, "Mentor uploaded {$typeLabel} ({$doc->name})");

        if ($studentUser = $internship->student?->user) {
            Notification::create([
                'notifiable_id' => $studentUser->id,
                'notifiable_type' => User::class,
                'type' => 'submission',
                'title' => 'Document Uploaded by Mentor',
                'body' => Auth::user()->name . " uploaded {$typeLabel}: {$doc->name}.",
                'related_url' => route('documents.index'),
            ]);
        }

        if ($facultyUser = $internship->academicMentor?->user) {
            Notification::create([
                'notifiable_id' => $facultyUser->id,
                'notifiable_type' => User::class,
                'type' => 'submission',
                'title' => 'Mentor Uploaded Document',
                'body' => Auth::user()->name . " uploaded {$typeLabel} for {$internship->student?->name}.",
                'related_url' => route('faculty.dashboard') . '#documents',
            ]);
        }

        return back()->with('success', 'Document uploaded for registrar review.');
    }

    public function downloadDocument(Document $document): Response|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        $this->activeMentorOrFail();
        $document->loadMissing('internship');

        $this->authorize('download', $document);

        abort_unless(
            Storage::disk('documents')->exists($document->file_path),
            404,
            'File not found on disk.'
        );

        return Storage::disk('documents')->download($document->file_path, $document->name);
    }

    /** DELETE /mentor/documents/{document} - remove a mistaken upload before it is verified. */
    public function deleteDocument(Document $document): RedirectResponse
    {
        $this->activeMentorOrFail();
        $document->loadMissing('internship');

        abort_unless(
            (int) $document->user_id === (int) Auth::id() && $document->uploaded_by_role === 'company_mentor',
            403,
            'You can only remove documents you uploaded.'
        );
        $this->authorize('delete', $document); // blocks verified documents and closed internships

        Storage::disk('documents')->delete($document->file_path);
        ActivityLog::record(Auth::id(), 'document.deleted', Document::class, $document->id, "Mentor removed {$document->name}");
        $document->delete();

        return back()->with('success', 'Document removed.');
    }

    public function evaluationsIndex(Request $request): View
    {
        $mentor = $this->activeMentorOrFail();

        $search = $request->query('student_code');

        $baseQuery = Internship::where('company_supervisor_id', $mentor->id)
            ->with(['student', 'company']);

        $evaluatedInternshipIds = Evaluation::where('company_mentor_id', $mentor->id)
            ->pluck('internship_id');

        if ($search) {
            $internship = (clone $baseQuery)
                ->whereHas('student', function ($q) use ($search) {
                    $q->where('student_code', $search)
                        ->orWhere('name', 'like', "%{$search}%");
                })
                ->latest('created_at')
                ->first();
        } else {
            $internship = (clone $baseQuery)
                ->whereNotIn('id', $evaluatedInternshipIds)
                ->oldest('created_at')
                ->first()
                ?? (clone $baseQuery)->oldest('created_at')->first();
        }

        $existingEvaluation = $internship
            ? Evaluation::where('internship_id', $internship->id)
                ->where('company_mentor_id', $mentor->id)
                ->first()
            : null;

        $pendingCount = (clone $baseQuery)->whereNotIn('id', $evaluatedInternshipIds)->count();
        $completedCount = $evaluatedInternshipIds->count();

        $avgScoreGiven = Evaluation::where('company_mentor_id', $mentor->id)->avg('overall_score');
        $avgScoreGiven = $avgScoreGiven ? round($avgScoreGiven, 1) : null;

        $criteriaFields = [
            'technical_skills' => 'Technical Skills',
            'communication' => 'Communication',
            'teamwork' => 'Teamwork & Collaboration',
            'professionalism' => 'Professionalism',
            'problem_solving' => 'Initiative & Problem Solving',
        ];

        return view('mentor.partials.evaluations', [
            'mentor' => $mentor,
            'internship' => $internship,
            'existingEvaluation' => $existingEvaluation,
            'criteriaFields' => $criteriaFields,
            'pendingCount' => $pendingCount,
            'completedCount' => $completedCount,
            'avgScoreGiven' => $avgScoreGiven,
            'search' => $search ?? '',
        ]);
    }

    public function submitEvaluation(StoreEvaluationRequest $request, Internship $internship): RedirectResponse
    {
        $user = Auth::user();
        $mentor = $this->activeMentorOrFail();
        $this->authorize('create', [Evaluation::class, $internship]);

        $validated = $request->validated();

        $overallScore = round(collect($validated['scores'])->avg(), 2);

        $evaluation = Evaluation::updateOrCreate(
            [
                'internship_id' => $internship->id,
                'company_mentor_id' => $mentor->id,
            ],
            [
                'criteria' => array_merge($validated['scores'], [
                    'recommendation' => $validated['recommendation'],
                ]),
                'overall_score' => $overallScore,
                'comments' => $validated['comments'],
                'submitted_at' => now(),
            ]
        );

        FeedbackRequest::where('internship_id', $internship->id)
            ->where('reviewer_id', $user->id)
            ->where('status', 'pending')
            ->update(['status' => 'fulfilled', 'fulfilled_at' => now()]);

        $internship->loadMissing(['student.user', 'academicMentor.user']);
        $studentName = $internship->student?->name ?? 'Student';

        ActivityLog::record($user->id, 'evaluation.submitted', Evaluation::class, $evaluation->id, "Mentor submitted evaluation for {$studentName} (score {$overallScore}/5)");

        if ($studentUser = $internship->student?->user) {
            Notification::create([
                'notifiable_id' => $studentUser->id,
                'notifiable_type' => User::class,
                'type' => 'submission',
                'title' => 'Company Evaluation Submitted',
                'body' => "{$user->name} submitted your internship evaluation.",
                'related_url' => route('feedback.index'),
            ]);
        }

        if ($facultyUser = $internship->academicMentor?->user) {
            Notification::create([
                'notifiable_id' => $facultyUser->id,
                'notifiable_type' => User::class,
                'type' => 'submission',
                'title' => 'Mentor Evaluation Submitted',
                'body' => "{$user->name} submitted an evaluation for {$studentName} ({$overallScore}/5).",
                'related_url' => route('faculty.dashboard') . '#evaluations',
            ]);
        }

        // NOTE: submitting an evaluation never completes the internship. Completion is an
        // Admin action gated by InternshipCompletionService (docs/architecture.md §13).

        return redirect()
            ->route('mentor.evaluations.index')
            ->with('success', 'Evaluation submitted successfully.');
    }

    public function profilePage(): View
    {
        $mentor = Auth::user()->companyMentorProfile;

        abort_unless($mentor, 403, 'No company mentor profile found for this account.');

        return view('mentor.partials.profile', [
            'mentor' => $mentor,
        ]);
    }

    public function profileShow(): JsonResponse
    {
        $user = Auth::user();
        $mentor = $user->companyMentorProfile;

        abort_unless($mentor, 403, 'No company mentor profile found for this account.');

        return response()->json([
            'designation' => $mentor->designation,
            'work_phone' => $mentor->work_phone,
            'is_active' => (bool) $mentor->is_active,
            'company' => $mentor->company ? [
                'id' => $mentor->company->id,
                'name' => $mentor->company->name,
            ] : null,
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'avatar_url' => $user->profile_photo_path
                    ? asset('storage/' . $user->profile_photo_path)
                    : null,
                'created_at' => optional($user->created_at)->toIso8601String(),
            ],
        ]);
    }

    public function profileUpdate(Request $request): JsonResponse
    {
        $user = Auth::user();
        $mentor = $user->companyMentorProfile;

        abort_unless($mentor, 403, 'No company mentor profile found for this account.');

        $validated = $request->validate([
            'designation' => ['nullable', 'string', 'max:150'],
            'work_phone' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $mentor->update([
            'designation' => $validated['designation'] ?? null,
            'work_phone' => $validated['work_phone'] ?? null,
        ]);

        $user->update([
            'phone' => $validated['phone'] ?? null,
        ]);

        return response()->json(['message' => 'Profile updated.']);
    }


    public function profilePhotoUpdate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
        ]);

        $user = Auth::user();

        if ($user->profile_photo_path) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }

        $path = $request->file('photo')->store('profile-photos', 'public');
        $user->forceFill(['profile_photo_path' => $path])->save();

        return response()->json([
            'avatar_url' => asset('storage/' . $path),
        ]);
    }

    /**
     * JSON: remove the mentor's avatar, reverting to initials.
     */
    public function profilePhotoDestroy(): JsonResponse
    {
        $user = Auth::user();

        if ($user->profile_photo_path) {
            Storage::disk('public')->delete($user->profile_photo_path);
            $user->forceFill(['profile_photo_path' => null])->save();
        }

        return response()->json(['message' => 'Photo removed.']);
    }


    public function profilePasswordUpdate(Request $request): JsonResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => [
                'required',
                'string',
                'min:8',
                'max:16',
                'confirmed',
                'regex:/[A-Z]/',
                'regex:/[a-z]/',
                'regex:/[0-9]/',
                'regex:/[^A-Za-z0-9]/',
            ],
        ], [
            'password.regex' => 'Password must include an uppercase letter, a lowercase letter, a number, and a special character.',
        ]);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
        ])->save();

        return response()->json(['message' => 'Password updated.']);
    }

    public function profileDeactivate(): JsonResponse
    {
        $mentor = Auth::user()->companyMentorProfile;

        abort_unless($mentor, 403, 'No company mentor profile found for this account.');

        $user = Auth::user();

        $mentor->update(['is_active' => false]);
        $user->forceFill(['deactivation_requested_at' => now()])->save();

        ActivityLog::record(
            $user->id,
            'company_mentor.deactivation_requested',
            CompanyMentor::class,
            $mentor->id,
            "Company mentor {$user->name} deactivated their account"
        );

        foreach (User::role('admin')->get() as $admin) {
            Notification::create([
                'notifiable_id' => $admin->id,
                'notifiable_type' => User::class,
                'type' => 'system',
                'title' => 'Mentor Account Deactivated',
                'body' => "Company mentor {$user->name} deactivated their account.",
                'related_url' => route('admin.dashboard'),
            ]);
        }

        return response()->json(['message' => 'Account deactivated.']);
    }
}