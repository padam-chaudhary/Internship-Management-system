<?php

namespace App\Http\Controllers;

use App\Models\Internship;
use App\Models\Report;
use App\Support\InternshipStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Post-login landing for every role: staff roles go to their own dashboard,
     * students get the student dashboard rendered here.
     */
    public function index(): View|RedirectResponse
    {
        $user = Auth::user();

        if ($user->hasRole('admin')) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->hasRole('faculty_supervisor')) {
            return redirect()->route('faculty.dashboard');
        }

        if ($user->hasRole('company_mentor')) {
            return redirect()->route('mentor.dashboard');
        }

        abort_unless($user->hasRole('student'), 403);

        $studentId = $user->student?->id;

        $internship = $studentId
            ? Internship::where('student_id', $studentId)
                ->whereIn('status', InternshipStatus::OPEN)
                ->with(['company', 'academicMentor.user', 'companySupervisor.user'])
                ->latest('start_date')
                ->first()
            : null;

        $weeklyReports = collect();
        $lifecycleSteps = [
            ['title' => 'No Active Internship', 'desc' => 'Contact your administrator to get started', 'state' => 'upcoming'],
        ];
        $keyContacts = [];

        if ($internship) {
            $weeklyReports = Report::where('internship_id', $internship->id)
                ->orderByDesc('created_at')
                ->take(5)
                ->get()
                ->map(fn($r) => [
                    'week' => $r->report_type === 'final'
                        ? 'Final Report'
                        : 'Week ' . str_pad((string) ($r->week_number ?? 0), 2, '0', STR_PAD_LEFT),
                    'period' => $r->start_date->format('M d') . ' - ' . $r->end_date->format('M d'),
                    'status' => $r->status,
                ]);

            $lifecycleSteps = $this->buildLifecycle($internship);
            $keyContacts = $this->buildKeyContacts($internship);
        }

        return view('dashboard', compact('internship', 'weeklyReports', 'lifecycleSteps', 'keyContacts'));
    }

    private function buildKeyContacts(Internship $internship): array
    {
        $contacts = [];

        if ($mentor = $internship->companySupervisor) {
            $name = $mentor->user?->name ?? 'Company Supervisor';
            $contacts[] = [
                'name' => $name,
                'role' => $mentor->designation ?: 'Company Supervisor',
                'tag' => 'COMPANY SUPERVISOR',
                'avatar' => urlencode($name),
            ];
        }

        if ($faculty = $internship->academicMentor) {
            $name = $faculty->user?->name ?? 'Academic Mentor';
            $contacts[] = [
                'name' => $name,
                'role' => $faculty->department ?: 'Academic Mentor',
                'tag' => 'ACADEMIC MENTOR',
                'avatar' => urlencode($name),
            ];
        }

        return $contacts;
    }

    private function buildLifecycle(Internship $internship): array
    {
        $inProgress = $internship->status === InternshipStatus::IN_PROGRESS;

        return [
            [
                'title' => 'Internship Started',
                'desc' => 'Begins on ' . $internship->start_date->format('M d, Y'),
                'state' => 'done',
            ],
            [
                'title' => 'Mentor Verification',
                'desc' => $internship->mentor_verified_at
                    ? 'Confirmed on ' . $internship->mentor_verified_at->format('M d, Y')
                    : 'Awaiting company mentor confirmation',
                'state' => $internship->mentor_verified_at ? 'done' : 'current',
            ],
            [
                'title' => 'In Progress',
                'desc' => "{$internship->completion_percentage}% complete, {$internship->days_remaining} days remaining",
                'state' => $inProgress ? 'current' : 'upcoming',
            ],
            [
                'title' => 'Completion',
                'desc' => $internship->end_date ? 'Expected ' . $internship->end_date->format('M Y') : 'Date not yet set',
                'state' => 'upcoming',
            ],
        ];
    }
}