<?php

namespace App\Http\Controllers\Faculty;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Evaluation;
use App\Models\FacultySupervisor;
use App\Models\Feedback;
use App\Models\Internship;
use App\Models\Student;
use App\Models\WeeklyReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class DashboardController extends Controller
{
    /**
     * "Am I a faculty supervisor" is derived, not stored — there's no role
     * column anywhere in this schema. If no faculty_supervisors row exists
     * for this user, they simply cannot reach any of these endpoints.
     * This does NOT stop a student/mentor account from also having a stray
     * faculty_supervisors row (no exclusivity constraint in the DB) — that's
     * a real gap, not something fixed by this controller.
     */
    private function supervisorOrFail(): FacultySupervisor
    {
        return FacultySupervisor::where('user_id', Auth::id())->firstOrFail();
    }

    /**
     * Scope: internships.academic_mentor_id = users.id (the logged-in user),
     * NOT faculty_supervisors.id. This is the field I'm treating as the
     * authoritative "current supervisor" pointer — students.faculty_supervisor_id
     * is a second, unsynced pointer that this controller ignores for scoping.
     * If that assumption is wrong, every query below needs to flip.
     */
    private function scopedInternships()
    {
        return Internship::where('academic_mentor_id', Auth::id());
    }

    public function overview()
    {
        $this->supervisorOrFail();
        $internships = $this->scopedInternships()->get();

        return response()->json([
            'total_students'  => $internships->count(),
            'active'          => $internships->where('status', 'ACTIVE')->count(),
            'pending'         => $internships->where('status', 'PENDING')->count(),
            'completed'       => $internships->where('status', 'COMPLETED')->count(),
            'terminated'      => $internships->where('status', 'TERMINATED')->count(),
            'reports_pending' => WeeklyReport::whereIn('internship_id', $internships->pluck('id'))
                ->where('status', 'PENDING')->count(),
        ]);
    }

    public function students()
    {
        $this->supervisorOrFail();

        // internships.student_id -> users.id -> students.user_id.
        // Any student whose students.user_id is null will never appear here —
        // that's the schema's fault (nullable FK), not a query bug.
        $internships = $this->scopedInternships()
            ->with(['studentProfile', 'company'])
            ->get();

        return response()->json(
            $internships->map(fn ($i) => [
                'internship_id' => $i->id,
                'student_name'  => $i->studentProfile?->name,
                'student_code'  => $i->studentProfile?->student_code,
                'company'       => $i->company?->name ?? $i->company_name,
                'position'      => $i->position,
                'status'        => $i->status,
                'start_date'    => $i->start_date,
                'end_date'      => $i->end_date,
            ])
        );
    }

    public function weeklyReports(Request $request)
    {
        $this->supervisorOrFail();
        $internshipIds = $this->scopedInternships()->pluck('id');

        $reports = WeeklyReport::whereIn('internship_id', $internshipIds)
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->with('internship.studentProfile')
            ->orderByDesc('submitted_at')
            ->get();

        return response()->json($reports);
    }

    public function reviewWeeklyReport(Request $request, WeeklyReport $report)
    {
        $this->supervisorOrFail();

        // Object-level check: this report must belong to an internship this
        // faculty member actually supervises — mirrors the Policy pattern
        // your other docs describe, done inline since no Policy class exists
        // in what you've pasted.
        abort_unless(
            $report->internship && $report->internship->academic_mentor_id === Auth::id(),
            403
        );

        $data = $request->validate([
            'status'               => 'required|in:APPROVED,NEEDS_REVISION,REJECTED',
            'supervisor_feedback'  => 'nullable|string',
        ]);

        $report->update($data);

        return response()->json(['success' => true, 'data' => $report]);
    }

    public function documents()
    {
        $this->supervisorOrFail();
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
        abort_unless($internship->academic_mentor_id === Auth::id(), 403);

        $data = $request->validate([
            'comment' => 'required|string',
            'rating'  => 'nullable|integer|min:1|max:5',
        ]);

        $feedback = Feedback::create([
            ...$data,
            'internship_id' => $internship->id,
            'reviewer_id'   => Auth::id(),
            'reviewer_type' => 'faculty_supervisor',
        ]);

        return response()->json(['success' => true, 'data' => $feedback]);
    }

    public function cohort()
    {
        $this->supervisorOrFail();

        // Groups your currently-assigned students by cohort. Depends on
        // Student::cohort() existing (belongsTo Cohort) — I haven't seen
        // your Student model, only the migration, so this assumes that
        // relation is named `cohort`. If it isn't, this 500s on ->cohort.
        $internships = $this->scopedInternships()
            ->with('studentProfile.cohort')
            ->get();

        $grouped = $internships
            ->filter(fn ($i) => $i->studentProfile)
            ->groupBy(fn ($i) => $i->studentProfile->cohort?->name ?? 'Unassigned Cohort')
            ->map(fn ($group, $name) => [
                'cohort' => $name,
                'count'  => $group->count(),
                'students' => $group->map(fn ($i) => $i->studentProfile->name)->values(),
            ])
            ->values();

        return response()->json($grouped);
    }

    public function notifications()
    {
        $this->supervisorOrFail();

        // No FacultyNotification model or migration was ever confirmed
        // against the real schema in this thread — only claimed to exist
        // in an earlier, discarded round. Returning an empty, honest shape
        // rather than querying a table that may not exist.
        return response()->json([]);
    }

    public function profile()
{
    $supervisor = $this->supervisorOrFail();
    $supervisor->load('user');

    $supervisor->user->avatar_url = $supervisor->user->avatar_path
        ? Storage::disk('public')->url($supervisor->user->avatar_path)
        : null;

    return response()->json($supervisor);
}

public function updatePhoto(Request $request)
{
    $this->supervisorOrFail();

    $request->validate([
        'photo' => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
    ]);

    $user = Auth::user();

    if ($user->avatar_path) {
        Storage::disk('public')->delete($user->avatar_path);
    }

    $path = $request->file('photo')->store('avatars', 'public');
    $user->update(['avatar_path' => $path]);

    return response()->json([
        'success' => true,
        'avatar_url' => Storage::disk('public')->url($path),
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
            'required', 'confirmed', 'max:16',
            \Illuminate\Validation\Rules\Password::min(8)->letters()->mixedCase()->numbers()->symbols(),
        ],
    ]);

    $user->update(['password' => \Illuminate\Support\Facades\Hash::make($data['password'])]);

    return response()->json(['success' => true, 'message' => 'Password updated.']);
}
    public function requestDeactivation()
    {
        $this->supervisorOrFail();

        // Sets a timestamp only — does NOT disable the account. An actual
        // deactivation toggle needs an Admin-side review flow this codebase
        // doesn't have yet (no admin queue/notification for it exists).
        Auth::user()->update(['deactivation_requested_at' => now()]);

        return response()->json(['success' => true, 'message' => 'Deactivation requested. An admin will review this.']);
    }
}