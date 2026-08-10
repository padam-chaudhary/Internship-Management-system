<?php

namespace App\Http\Controllers;

use App\Models\Internship;
use Carbon\Carbon;
use Illuminate\Http\Request;

class InternshipController extends Controller
{
    public function index(Request $request)
    {
        $internship = Internship::with(['company', 'academicMentor', 'companySupervisor'])
            ->where('student_id', auth()->id())
            ->latest('start_date')
            ->first();

        if (! $internship) {
            return view('internship.index', [
                'internship'     => null,
                'lifecycleSteps' => [],
                'weeklyReports'  => collect(),
                'keyContacts'    => [],
            ]);
        }

        return view('internship.index', [
            'internship'     => $internship,
            'lifecycleSteps' => $this->buildLifecycle($internship),
            'weeklyReports'  => $this->buildWeeklyReports($internship),
            'keyContacts'    => $this->buildKeyContacts($internship),
        ]);
    }

    private function buildLifecycle(Internship $internship): array
    {
        $mentorVerified = filled($internship->mentor_verified_at);
        $isCompleted    = $internship->status === 'COMPLETED';
        $isActive       = $internship->status === 'ACTIVE';

        return [
            [
                'title' => 'Onboarding',
                'date'  => optional($internship->created_at)->format('M d, Y'),
                'state' => 'done',
            ],
            [
                'title' => 'Mentor Verification',
                'date'  => $mentorVerified
                    ? Carbon::parse($internship->mentor_verified_at)->format('M d, Y')
                    : 'Awaiting mentor',
                'state' => $mentorVerified ? 'done' : ($isCompleted ? 'done' : 'current'),
            ],
            [
                'title' => 'In Progress',
                'date'  => $internship->start_date
                    ? 'Started '.$internship->start_date->format('M d, Y')
                    : '—',
                'state' => $isCompleted ? 'done' : ($isActive && $mentorVerified ? 'current' : 'upcoming'),
            ],
            [
                'title' => 'Completion',
                'date'  => $isCompleted
                    ? optional($internship->updated_at)->format('M d, Y')
                    : ($internship->end_date ? 'Expected '.$internship->end_date->format('M d, Y') : 'TBD'),
                'state' => $isCompleted ? 'done' : 'upcoming',
            ],
        ];
    }

    private function buildWeeklyReports(Internship $internship)
    {
        // NOTE: adjust column names (week_number / status / submitted_at)
        // to match your actual weekly_reports table — I don't have that
        // migration in front of me, only the internships one from the screenshot.
        return $internship->weeklyReports()
            ->orderByDesc('week_number')
            ->take(5)
            ->get()
            ->map(function ($report) {
                return [
                    'id'     => $report->id,
                    'week'   => 'Week '.str_pad($report->week_number, 2, '0', STR_PAD_LEFT),
                    'period' => optional($report->submitted_at)->format('M d, Y') ?? 'Not submitted yet',
                    'status' => $report->status,
                ];
            });
    }

    private function buildKeyContacts(Internship $internship): array
    {
        $contacts = [];

        if ($internship->companySupervisor) {
            $contacts[] = $this->contactFor(
                $internship->companySupervisor,
                'Company Supervisor'
            );
        }

        if ($internship->academicMentor) {
            $contacts[] = $this->contactFor(
                $internship->academicMentor,
                'Academic Mentor'
            );
        }

        return $contacts;
    }

    private function contactFor($user, string $role): array
    {
        $actions = ['Email'];
        if (filled($user->phone ?? null)) {
            $actions[] = 'Call';
        }

        return [
            'name'    => $user->name,
            'role'    => $role,
            'avatar'  => $user->name,
            'email'   => $user->email,
            'phone'   => $user->phone ?? null,
            'actions' => $actions,
        ];
    }
}