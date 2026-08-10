<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReportRequest;
use App\Models\ActivityLog;
use App\Models\Internship;
use App\Models\Student;
use App\Models\WeeklyReport;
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

    $allReports = WeeklyReport::where('user_id', $user->id)->get();

    $reports = WeeklyReport::where('user_id', $user->id)
        ->orderByDesc('created_at')
        ->paginate(10);

    $totalReports = $allReports->count();

    $newThisMonth = $allReports
        ->where('created_at', '>=', now()->startOfMonth())
        ->count();

    $pendingCount = $allReports->where('status', 'PENDING')->count();

    $latestPending = $allReports->where('status', 'PENDING')->sortByDesc('created_at')->first();
    $latestSubmitted = $latestPending
        ? ($latestPending->report_type === 'final'
            ? 'Final Report submitted'
            : 'Week ' . $latestPending->week_number . ' submitted')
        : 'No pending reports';

    $avgWaitDays = $allReports
        ->where('status', 'PENDING')
        ->avg(fn ($r) => now()->diffInDays($r->submitted_at ?? $r->created_at));

    $reviewedCount = $allReports->whereIn('status', ['APPROVED', 'NEEDS_REVISION', 'REJECTED'])->count();
    $approvedCount = $allReports->where('status', 'APPROVED')->count();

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
        'completionDelta' => 0, // no historical snapshot to diff against yet — see note below
    ]);
}

public function show(WeeklyReport $report): View
{
    abort_unless($report->user_id === Auth::id(), 403);

    return view('reports.show', compact('report'));
}

public function edit(WeeklyReport $report): View
{
    abort_unless($report->user_id === Auth::id(), 403);
    abort_unless(
        in_array($report->status, ['PENDING', 'NEEDS_REVISION']),
        403,
        'This report has already been reviewed and can no longer be edited.'
    );

    return view('reports.edit', compact('report'));
}

public function update(StoreReportRequest $request, WeeklyReport $report): RedirectResponse
{
    abort_unless($report->user_id === Auth::id(), 403);
    abort_unless(
        in_array($report->status, ['PENDING', 'NEEDS_REVISION']),
        403,
        'This report has already been reviewed and can no longer be edited.'
    );

    $validated = $request->validated();
    $user = Auth::user();

    $report->update([
        'report_type' => $validated['report_type'],
        'week_number' => $validated['report_type'] === 'weekly' ? $validated['week_number'] : null,
        'start_date' => $validated['start_date'],
        'end_date' => $validated['end_date'],
        'summary' => $validated['summary'],
        'tasks_completed' => $validated['tasks_completed'] ?? null,
        'challenges_faced' => $validated['challenges_faced'] ?? null,
        'status' => 'PENDING',
        'submitted_at' => now(),
    ]);

    // Remove documents the student unchecked, verifying ownership before deleting
    if (! empty($validated['removed_documents'])) {
        $toRemove = $report->documents()->whereIn('id', $validated['removed_documents'])->get();

        foreach ($toRemove as $doc) {
            Storage::disk('documents')->delete($doc->file_path);
            $doc->delete();
        }
    }

    // Add newly uploaded attachments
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
        WeeklyReport::class,
        $report->id,
        ucfirst($validated['report_type']) . ' report updated and resubmitted'
    );

    return redirect()
        ->route('reports.index')
        ->with('success', 'Report updated and resubmitted for review.');
}
}