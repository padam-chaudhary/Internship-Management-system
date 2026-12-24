<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\CompanyMentor;
use App\Models\Internship;
use App\Models\Notification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class InternshipController extends Controller
{
    public function index(Request $request)
    {
        $studentId = auth()->user()->student->id ?? null;

        $internship = Internship::with(['company', 'academicMentor.user', 'companySupervisor.user'])
            ->where('student_id', $studentId)
            ->latest('start_date')
            ->first();

        if (!$internship) {
            return view('internship.index', [
                'internship' => null,
                'lifecycleSteps' => [],
                'weeklyReports' => collect(),
                'keyContacts' => [],
                'companies' => Company::orderBy('name')->get(['id', 'name']),
            ]);
        }

        return view('internship.index', [
            'internship' => $internship,
            'lifecycleSteps' => $this->buildLifecycle($internship),
            'weeklyReports' => $this->buildWeeklyReports($internship),
            'keyContacts' => $this->buildKeyContacts($internship),
        ]);
    }

    private function buildLifecycle(Internship $internship): array
    {
        $mentorVerified = filled($internship->mentor_verified_at);
        $isCompleted = $internship->status === \App\Support\InternshipStatus::COMPLETED;
        $isActive = $internship->status === \App\Support\InternshipStatus::IN_PROGRESS;

        return [
            [
                'title' => 'Onboarding',
                'date' => optional($internship->created_at)->format('M d, Y'),
                'state' => 'done',
            ],
            [
                'title' => 'Mentor Verification',
                'date' => $internship->disputed_at
                    ? 'Disputed — under admin review'
                    : ($mentorVerified
                        ? Carbon::parse($internship->mentor_verified_at)->format('M d, Y')
                        : 'Awaiting mentor'),
                'state' => $mentorVerified ? 'done' : ($isCompleted ? 'done' : 'current'),
            ],
            [
                'title' => 'In Progress',
                'date' => $internship->start_date
                    ? 'Started ' . $internship->start_date->format('M d, Y')
                    : '—',
                'state' => $isCompleted ? 'done' : ($isActive && $mentorVerified ? 'current' : 'upcoming'),
            ],
            [
                'title' => 'Completion',
                'date' => $isCompleted
                    ? optional($internship->completed_at ?? $internship->updated_at)->format('M d, Y')
                    : ($internship->end_date ? 'Expected ' . $internship->end_date->format('M d, Y') : 'TBD'),
                'state' => $isCompleted ? 'done' : 'upcoming',
            ],
        ];
    }

    private function buildWeeklyReports(Internship $internship)
    {
        return $internship->reports()
            ->orderByDesc('week_number')
            ->orderByDesc('created_at')
            ->take(5)
            ->get()
            ->map(function ($report) {
                return [
                    'id' => $report->id,
                    'week' => $report->report_type === 'final'
                        ? 'Final Report'
                        : 'Week ' . str_pad((string) ($report->week_number ?? 0), 2, '0', STR_PAD_LEFT),
                    'period' => optional($report->submitted_at)->format('M d, Y') ?? 'Not submitted yet',
                    'status' => $report->status,
                ];
            });
    }

    private function buildKeyContacts(Internship $internship): array
    {
        $contacts = [];

        if ($internship->companySupervisor?->user) {
            $contacts[] = $this->contactFor(
                $internship->companySupervisor->user,
                'Company Supervisor'
            );
        }

        if ($internship->academicMentor?->user) {
            $contacts[] = $this->contactFor(
                $internship->academicMentor->user,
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
            'name' => $user->name,
            'role' => $role,
            'avatar' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone ?? null,
            'actions' => $actions,
        ];
    }
}