<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReportRequest;
use App\Models\ActivityLog;
use App\Models\Internship;
use App\Models\Notification;
use App\Models\Report;
use App\Models\Student;
use App\Notifications\WeeklyReportSubmitted;
use App\Models\User;
use App\Support\InternshipStatus;
use App\Support\ReportStatus;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $allReports = Report::where('user_id', $user->id)->get();

        $reports = Report::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate(10);

        $totalReports = $allReports->count();

        $newThisMonth = $allReports
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();

        $pendingCount = $allReports->where('status', ReportStatus::SUBMITTED)->count();

        $latestPending = $allReports->where('status', ReportStatus::SUBMITTED)->sortByDesc('created_at')->first();
        $latestSubmitted = $latestPending
            ? ($latestPending->report_type === 'final'
                ? 'Final Report submitted'
                : 'Week ' . $latestPending->week_number . ' submitted')
            : 'No pending reports';

        $avgWaitDays = $allReports
            ->where('status', ReportStatus::SUBMITTED)
            ->avg(fn($r) => now()->diffInDays($r->submitted_at ?? $r->created_at));

        $reviewedCount = $allReports->whereIn('status', ReportStatus::REVIEWED)->count();
        $approvedCount = $allReports->where('status', ReportStatus::APPROVED)->count();

        $completionRate = $totalReports > 0
            ? round(($approvedCount / $totalReports) * 100)
            : 0;

        $totalProgress = $totalReports > 0
            ? min(100, round(($reviewedCount / $totalReports) * 100))
            : 0;

        return view('reports.index', [
            'reports' => $reports,
            'totalReports' => $totalReports,
            'newThisMonth' => $newThisMonth,
            'totalProgress' => $totalProgress,
            'pendingCount' => $pendingCount,
            'avgWait' => $avgWaitDays !== null ? round($avgWaitDays) : 0,
            'latestSubmitted' => $latestSubmitted,
            'completionRate' => $completionRate,
            'completionDelta' => 0,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        $user = Auth::user();
        $student = $user->student;

        if (!$student) {
            return redirect()
                ->route('reports.index')
                ->with('error', 'Student profile not found. Please contact your administrator.');
        }

        $internship = $student->internships()
            ->whereIn('status', [\App\Support\InternshipStatus::IN_PROGRESS, \App\Support\InternshipStatus::PENDING_VERIFICATION])
            ->latest()
            ->first();

        if ($internship) {
            $this->authorize('submit', [Report::class, $internship]);
        }

        if (!$internship) {
            $hasPending = $student->internships()->where('status', \App\Support\InternshipStatus::PENDING_VERIFICATION)->exists();
            $message = $hasPending
                ? 'Your internship is currently pending mentor verification. Once verified, you can submit weekly reports.'
                : 'You don\'t have an active internship yet. Contact your administrator to get started.';

            return redirect()
                ->route('reports.index')
                ->with('error', $message);
        }

        $nextWeekNumber = Report::where('internship_id', $internship->id)
            ->where('report_type', 'weekly')
            ->max('week_number') + 1;

        return view('reports.create', compact('internship', 'nextWeekNumber'));
    }

    public function store(StoreReportRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = Auth::user();
        $student = $user->student;

        if (!$student) {
            return redirect()
                ->route('reports.index')
                ->with('error', 'Student profile not found. Please contact your administrator.');
        }

        $internship = $student->internships()
            ->whereIn('status', [\App\Support\InternshipStatus::IN_PROGRESS, \App\Support\InternshipStatus::PENDING_VERIFICATION])
            ->with(['companySupervisor.user', 'academicMentor.user'])
            ->latest()
            ->first();

        if (!$internship) {
            $hasPending = $student->internships()->where('status', \App\Support\InternshipStatus::PENDING_VERIFICATION)->exists();
            $message = $hasPending
                ? 'Your internship is currently pending mentor verification.'
                : 'You don\'t have an active internship yet. Contact your administrator to get started.';

            return redirect()
                ->route('reports.index')
                ->with('error', $message);
        }

        $this->authorize('submit', [Report::class, $internship]);

        if ($validated['report_type'] === 'weekly') {
            $duplicate = Report::where('internship_id', $internship->id)
                ->where('report_type', 'weekly')
                ->where('week_number', $validated['week_number'])
                ->exists();

            if ($duplicate) {
                return back()
                    ->withErrors([
                        'week_number' => "A weekly report for Week {$validated['week_number']} already exists for this internship.",
                    ])
                    ->withInput();
            }
        }

        $report = Report::create([
            'internship_id' => $internship->id,
            'report_type' => $validated['report_type'],
            'user_id' => $user->id,
            'week_number' => $validated['report_type'] === 'weekly' ? $validated['week_number'] : null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'summary' => $validated['summary'],
            'tasks_completed' => $validated['tasks_completed'] ?? null,
            'challenges_faced' => $validated['challenges_faced'] ?? null,
            'status' => ReportStatus::SUBMITTED,
            'submitted_at' => now(),
        ]);

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $storedName = Str::uuid() . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('reports/' . $report->id, $storedName, 'documents');

                $report->documents()->create([
                    'student_id' => $student->id,
                    'uploaded_by' => $user->id,
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'file_size_kb' => intdiv($file->getSize(), 1024),
                    'type' => 'report',
                    'status' => 'needs_review',
                    'uploaded_at' => now(),
                ]);
            }
        }

        ActivityLog::record(
            $user->id,
            'report.created',
            Report::class,
            $report->id,
            ucfirst($validated['report_type']) . ' report submitted for review'
        );

        $this->notifySupervisorsOfReport($internship, $report, $user->name, false);

        return redirect()
            ->route('reports.index')
            ->with('success', 'Report submitted successfully for review.');
    }

    public function show(Report $report): View
    {
        $this->authorize('view', $report);

        return view('reports.show', compact('report'));
    }

    public function edit(Report $report): View
    {
        // Own report, internship in progress, and not yet reviewed (WeeklyReportPolicy::update).
        $this->authorize('update', $report);

        return view('reports.edit', compact('report'));
    }

    public function update(StoreReportRequest $request, Report $report): RedirectResponse
    {
        $this->authorize('update', $report);

        $validated = $request->validated();
        $user = Auth::user();

        if ($validated['report_type'] === 'weekly') {
            $duplicate = Report::where('internship_id', $report->internship_id)
                ->where('report_type', 'weekly')
                ->where('week_number', $validated['week_number'])
                ->where('id', '!=', $report->id)
                ->exists();

            if ($duplicate) {
                return back()
                    ->withErrors([
                        'week_number' => "A weekly report for Week {$validated['week_number']} already exists for this internship.",
                    ])
                    ->withInput();
            }
        }

        $report->update([
            'report_type' => $validated['report_type'],
            'week_number' => $validated['report_type'] === 'weekly' ? $validated['week_number'] : null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'summary' => $validated['summary'],
            'tasks_completed' => $validated['tasks_completed'] ?? null,
            'challenges_faced' => $validated['challenges_faced'] ?? null,
            'status' => ReportStatus::SUBMITTED,
            'submitted_at' => now(),
        ]);

        if (!empty($validated['removed_documents'])) {
            $toRemove = $report->documents()->whereIn('id', $validated['removed_documents'])->get();

            foreach ($toRemove as $doc) {
                Storage::disk('documents')->delete($doc->file_path);
                $doc->delete();
            }
        }

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $storedName = Str::uuid() . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('reports/' . $report->id, $storedName, 'documents');

                $report->documents()->create([
                    'student_id' => $report->internship->student_id,
                    'uploaded_by' => $user->id,
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'file_size_kb' => intdiv($file->getSize(), 1024),
                    'type' => 'report',
                    'status' => 'needs_review',
                    'uploaded_at' => now(),
                ]);
            }
        }

        ActivityLog::record(
            $user->id,
            'report.updated',
            Report::class,
            $report->id,
            ucfirst($validated['report_type']) . ' report updated and resubmitted'
        );

        $report->loadMissing(['internship.companySupervisor.user', 'internship.academicMentor.user']);
        if ($report->internship) {
            $this->notifySupervisorsOfReport($report->internship, $report, $user->name, true);
        }

        return redirect()
            ->route('reports.index')
            ->with('success', 'Report updated and resubmitted for review.');
    }

    private function notifySupervisorsOfReport(Internship $internship, Report $report, string $studentName, bool $isResubmission): void
    {
        $label = $report->report_type === 'final'
            ? 'Final Report'
            : 'Week ' . $report->week_number . ' Report';

        $verb = $isResubmission ? 'resubmitted' : 'submitted';

        // Weekly and final reports go to the Faculty Supervisor for review only.
        // The Company Mentor handles placement verification, documents, and evaluation — not reports.
        if ($facultyUser = $internship->academicMentor?->user) {
            Notification::create([
                'notifiable_id' => $facultyUser->id,
                'notifiable_type' => User::class,
                'type' => 'submission',
                'title' => $isResubmission ? 'Report Resubmitted' : 'New Report Submitted',
                'body' => "{$studentName} {$verb} {$label} for review.",
                'related_url' => route('faculty.dashboard') . '#reports',
            ]);
        }
    }
}