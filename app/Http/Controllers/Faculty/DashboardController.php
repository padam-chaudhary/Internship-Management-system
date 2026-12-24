<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\Evaluation;
use App\Models\FacultySupervisor;
use App\Models\Feedback;
use App\Models\FeedbackRequest;
use App\Models\Internship;
use App\Models\Notification;
use App\Models\Report;
use App\Models\Student;
use App\Models\User;
use App\Support\ReportStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class DashboardController extends Controller
{
    private function supervisorOrFail(): FacultySupervisor
    {
        return FacultySupervisor::where('user_id', Auth::id())->firstOrFail();
    }

    /**
     * Scope: internships.academic_mentor_id references faculty_supervisors.id.
     */
    private function scopedInternships()
    {
        $supervisor = $this->supervisorOrFail();

        return Internship::where('academic_mentor_id', $supervisor->id);
    }

    public function overview()
    {
        $this->supervisorOrFail();
        $this->authorize('viewAny', Internship::class);
        $internships = $this->scopedInternships()->get();

        return response()->json([
            'total_students' => $internships->count(),
            'active' => $internships->where('status', \App\Support\InternshipStatus::IN_PROGRESS)->count(),
            'pending' => $internships->where('status', \App\Support\InternshipStatus::PENDING_VERIFICATION)->count(),
            'completed' => $internships->where('status', \App\Support\InternshipStatus::COMPLETED)->count(),
            'terminated' => $internships->where('status', \App\Support\InternshipStatus::TERMINATED)->count(),
            'reports_pending' => Report::whereIn('internship_id', $internships->pluck('id'))
                ->where('status', ReportStatus::SUBMITTED)->count(),
        ]);
    }

    public function students()
    {
        $this->supervisorOrFail();
        $this->authorize('viewAny', Internship::class);

        // internships.student_id -> users.id -> students.user_id.
        // Any student whose students.user_id is null will never appear here —
        // that's the schema's fault (nullable FK), not a query bug.
        $internships = $this->scopedInternships()
            ->with(['studentProfile', 'company'])
            ->get();

        return response()->json(
            $internships->map(fn($i) => [
                'internship_id' => $i->id,
                'student_name' => $i->studentProfile?->name,
                'student_code' => $i->studentProfile?->student_code,
                'company' => $i->company?->name ?? $i->company_name,
                'position' => $i->position,
                'status' => $i->status,
                'start_date' => $i->start_date,
                'end_date' => $i->end_date,
            ])
        );
    }

    public function weeklyReports(Request $request)
    {
        $this->supervisorOrFail();
        $this->authorize('viewAny', Report::class);
        $internshipIds = $this->scopedInternships()->pluck('id');

        $reports = Report::whereIn('internship_id', $internshipIds)
            ->when($request->status, fn($q, $status) => $q->where('status', $status))
            ->with(['internship.studentProfile', 'documents'])
            ->orderByDesc('submitted_at')
            ->get();

        return response()->json($reports);
    }

    public function reviewReport(Request $request, Report $report)
    {
        $this->supervisorOrFail();

        $this->authorize('review', $report);

        $data = $request->validate([
            'status' => 'required|in:APPROVED,NEEDS_REVISION,REJECTED',
            'supervisor_feedback' => 'nullable|string',
        ]);

        $report->update($data);

        // Keep a permanent, per-report feedback history instead of only overwriting
        // the single supervisor_feedback column.
        if (!empty($data['supervisor_feedback'])) {
            Feedback::create([
                'weekly_report_id' => $report->id,
                'internship_id' => $report->internship_id,
                'reviewer_id' => Auth::id(),
                'reviewer_type' => 'FACULTY',
                'comment' => $data['supervisor_feedback'],
                'rating' => null,
            ]);
        }

        $label = $report->report_type === 'final' ? 'Final Report' : 'Week ' . $report->week_number . ' Report';
        $statusText = strtolower(str_replace('_', ' ', $data['status']));

        Notification::create([
            'notifiable_id' => $report->user_id,
            'notifiable_type' => User::class,
            'type' => 'submission',
            'title' => 'Report Reviewed by Faculty',
            'body' => "Your {$label} was marked as {$statusText}." . (!empty($data['supervisor_feedback']) ? ' Feedback: "' . $data['supervisor_feedback'] . '"' : ''),
            'related_url' => route('reports.show', $report->id),
        ]);

        ActivityLog::record(
            Auth::id(),
            'report.reviewed_faculty',
            Report::class,
            $report->id,
            "Faculty supervisor marked {$label} as {$data['status']}"
        );

        return response()->json(['success' => true, 'data' => $report]);
    }

    public function documents()
    {
        $this->supervisorOrFail();
        $this->authorize('viewAny', Document::class);
        $internshipIds = $this->scopedInternships()->pluck('id');

        return response()->json(
            Document::whereIn('internship_id', $internshipIds)
                ->with('user')
                ->latest()
                ->get()
        );
    }

    public function evaluations()
    {
        $this->supervisorOrFail();
        $this->authorize('viewAny', Evaluation::class);
        $internshipIds = $this->scopedInternships()->pluck('id');

        // Evaluations are mentor-authored (company_mentor_id, criteria json,
        // overall_score) — there is no faculty "finalize" workflow in this
        // schema. Faculty can only view them here, not edit/finalize.
        return response()->json(
            Evaluation::whereIn('internship_id', $internshipIds)
                ->with('companyMentor.user')
                ->latest('submitted_at')
                ->get()
        );
    }

    public function storeFeedback(Request $request, Internship $internship)
    {
        $this->supervisorOrFail();
        $this->authorize('giveFeedback', $internship);

        $data = $request->validate([
            'comment' => 'required|string|max:2000',
            'rating' => 'nullable|integer|min:1|max:5',
            'weekly_report_id' => 'nullable|integer|exists:reports,id',
        ]);

        // Report-level feedback must point at a report of THIS internship.
        if (!empty($data['weekly_report_id'])) {
            abort_unless(
                Report::where('id', $data['weekly_report_id'])->where('internship_id', $internship->id)->exists(),
                422,
                'That report does not belong to this internship.'
            );
        }

        $feedback = Feedback::create([
            'weekly_report_id' => $data['weekly_report_id'] ?? null,
            'comment' => $data['comment'],
            'rating' => $data['rating'] ?? null, // never invent a rating
            'internship_id' => $internship->id,
            'reviewer_id' => Auth::id(),
            'reviewer_type' => 'FACULTY',
        ]);

        FeedbackRequest::where('internship_id', $internship->id)
            ->where('reviewer_id', Auth::id())
            ->where('status', 'pending')
            ->update(['status' => 'fulfilled', 'fulfilled_at' => now()]);

        if ($studentUser = $internship->student?->user) {
            Notification::create([
                'notifiable_id' => $studentUser->id,
                'notifiable_type' => User::class,
                'type' => 'message',
                'title' => 'New Faculty Feedback',
                'body' => Auth::user()->name . ' left feedback on your internship.',
                'related_url' => route('feedback.index'),
            ]);
        }

        ActivityLog::record(
            Auth::id(),
            'feedback.created',
            Feedback::class,
            $feedback->id,
            'Faculty supervisor submitted feedback'
        );

        return response()->json(['success' => true, 'data' => $feedback]);
    }

    public function recommendCompletion(Internship $internship)
    {
        $this->supervisorOrFail();
        $this->authorize('recommendCompletion', $internship);

        if ($internship->status !== \App\Support\InternshipStatus::IN_PROGRESS) {
            return response()->json([
                'success' => false,
                'message' => 'Only active internships can be recommended for completion.',
            ], 422);
        }

        $internship->update(['completion_recommended_at' => now()]);

        $internship->loadMissing(['student', 'company']);
        $studentName = $internship->student?->name ?? 'Student';
        $companyName = $internship->company?->name ?? $internship->company_name ?? 'Company';

        ActivityLog::record(
            Auth::id(),
            'internship.completion_recommended',
            Internship::class,
            $internship->id,
            "Faculty supervisor recommended completion for {$studentName} at {$companyName}"
        );

        foreach (User::role('admin')->get() as $admin) {
            Notification::create([
                'notifiable_id' => $admin->id,
                'notifiable_type' => User::class,
                'type' => 'placement',
                'title' => 'Internship Ready for Completion',
                'body' => Auth::user()->name . " recommended marking {$studentName}'s internship at {$companyName} as completed.",
                'related_url' => route('admin.dashboard'),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Completion recommendation sent to administrators.',
        ]);
    }

    public function cohort()
    {
        $this->supervisorOrFail();
        $this->authorize('viewAny', Internship::class);

        // Groups your currently-assigned students by cohort. Depends on
        // Student::cohort() existing (belongsTo Cohort) — I haven't seen
        // your Student model, only the migration, so this assumes that
        // relation is named `cohort`. If it isn't, this 500s on ->cohort.
        $internships = $this->scopedInternships()
            ->with('studentProfile.cohort')
            ->get();

        $grouped = $internships
            ->filter(fn($i) => $i->studentProfile)
            ->groupBy(fn($i) => $i->studentProfile->cohort?->name ?? 'Unassigned Cohort')
            ->map(fn($group, $name) => [
                'cohort' => $name,
                'count' => $group->count(),
                'students' => $group->map(fn($i) => $i->studentProfile->name)->values(),
            ])
            ->values();

        return response()->json($grouped);
    }

    public function notifications()
    {
        $this->supervisorOrFail();
        $user = Auth::user();

        $items = $user->notifications()->latest()->limit(50)->get()->map(fn(Notification $n) => [
            'id' => $n->id,
            'type' => $n->type,
            'title' => $n->title,
            'body' => $n->body,
            'related_url' => $n->related_url,
            'read_at' => $n->read_at,
            'time_human' => optional($n->created_at)->diffForHumans(),
        ]);

        return response()->json([
            'items' => $items,
            'unread_count' => $user->unreadNotifications()->count(),
        ]);
    }

    public function markNotificationRead(Notification $notification)
    {
        $this->supervisorOrFail();
        abort_unless(
            $notification->notifiable_id === Auth::id()
            && $notification->notifiable_type === User::class,
            403
        );

        $notification->markAsRead();

        return response()->json(['success' => true]);
    }

    public function markAllNotificationsRead()
    {
        $this->supervisorOrFail();
        Auth::user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['success' => true]);
    }

    public function profile()
    {
        $supervisor = $this->supervisorOrFail();
        $supervisor->load('user');

        $supervisor->user->avatar_url = $supervisor->user->avatar_path
            ? asset('storage/' . $supervisor->user->avatar_path)
            : null;

        return response()->json($supervisor);
    }

    public function updateProfile(Request $request)
    {
        $supervisor = $this->supervisorOrFail();

        $validated = $request->validate([
            'department' => ['required', 'string', 'max:255'],
            'designation' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $supervisor->update([
            'department' => $validated['department'],
            'designation' => $validated['designation'] ?? null,
        ]);

        Auth::user()->update([
            'phone' => $validated['phone'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'data' => $supervisor->fresh('user'),
        ]);
    }

    public function updatePhoto(Request $request)
    {
        $this->supervisorOrFail();

        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpeg,jpg,png', 'max:2048'],
        ]);

        $user = Auth::user();

        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $path = $request->file('photo')->store('avatars', 'public');
        $user->update(['avatar_path' => $path]);

        return response()->json([
            'success' => true,
            'avatar_url' => asset('storage/' . $path),
        ]);
    }

    public function destroyPhoto()
    {
        $this->supervisorOrFail();
        $user = Auth::user();

        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
            $user->update(['avatar_path' => null]);
        }

        return response()->json(['success' => true]);
    }

    public function updatePassword(Request $request)
    {
        $this->supervisorOrFail();
        $user = Auth::user();

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => [
                'required',
                'confirmed',
                'max:16',
                \Illuminate\Validation\Rules\Password::min(8)->letters()->mixedCase()->numbers()->symbols(),
            ],
        ]);

        $user->update(['password' => \Illuminate\Support\Facades\Hash::make($data['password'])]);

        return response()->json(['success' => true, 'message' => 'Password updated.']);
    }

    public function requestDeactivation()
    {
        $this->supervisorOrFail();
        $user = Auth::user();

        $user->update(['deactivation_requested_at' => now()]);

        ActivityLog::record(
            $user->id,
            'faculty_supervisor.deactivation_requested',
            FacultySupervisor::class,
            $this->supervisorOrFail()->id,
            "Faculty supervisor {$user->name} requested account deactivation"
        );

        foreach (User::role('admin')->get() as $admin) {
            Notification::create([
                'notifiable_id' => $admin->id,
                'notifiable_type' => User::class,
                'type' => 'system',
                'title' => 'Deactivation Request',
                'body' => "Faculty supervisor {$user->name} requested account deactivation.",
                'related_url' => route('admin.dashboard'),
            ]);
        }

        return response()->json(['success' => true, 'message' => 'Deactivation requested. An admin will review this.']);
    }
}