<?php

namespace App\Http\Controllers;

use App\Models\Internship;
use App\Models\WeeklyReport;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $studentId = $user->student->id ?? null;

        $internship = Internship::where('student_id', $studentId)
            ->whereIn('status', ['ACTIVE', 'PENDING'])
            ->with([
                'company',
                'academicMentor.facultySupervisorProfile',
                'companySupervisor.companyMentorProfile',
            ])
            ->latest('start_date')
            ->first();

        $weeklyReports = collect();
        $lifecycleSteps = $this->defaultLifecycle();
        $keyContacts = [];

        if ($internship) {
            $weeklyReports = WeeklyReport::where('internship_id', $internship->id)
                ->orderByDesc('created_at')
                ->take(5)
                ->get()
                ->map(fn ($r) => [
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

        if ($internship->companySupervisor) {
            $contacts[] = [
                'name' => $internship->companySupervisor->name,
                'role' => $internship->companySupervisor->companyMentorProfile->designation ?? 'Company Supervisor',
                'tag' => 'COMPANY SUPERVISOR',
                'avatar' => str_replace(' ', '+', $internship->companySupervisor->name),
            ];
        }

        if ($internship->academicMentor) {
            $contacts[] = [
                'name' => $internship->academicMentor->name,
                'role' => $internship->academicMentor->facultySupervisorProfile->department ?? 'Academic Mentor',
                'tag' => 'ACADEMIC MENTOR',
                'avatar' => str_replace(' ', '+', $internship->academicMentor->name),
            ];
        }

        return $contacts;
    }

    private function buildLifecycle(Internship $internship): array
    {
        return [
            [
                'title' => 'Internship Started',
                'desc' => 'Began on ' . $internship->start_date->format('M d, Y'),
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
                'state' => $internship->status === 'ACTIVE' ? 'current' : ($internship->status === 'COMPLETED' ? 'done' : 'upcoming'),
            ],
            [
                'title' => 'Completion',
                'desc' => $internship->end_date ? 'Expected ' . $internship->end_date->format('M Y') : 'Date not yet set',
                'state' => $internship->status === 'COMPLETED' ? 'done' : 'upcoming',
            ],
        ];
    }

    private function defaultLifecycle(): array
    {
        return [
            ['title' => 'No Active Internship', 'desc' => 'Contact your administrator to get started', 'state' => 'upcoming'],
        ];
    }
}