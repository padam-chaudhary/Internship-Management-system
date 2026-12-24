<?php

namespace Database\Seeders;

use App\Models\Cohort;
use App\Models\Company;
use App\Models\Evaluation;
use App\Models\FacultyNotification;
use App\Models\FacultySupervisor;
use App\Models\Internship;
use App\Models\Message;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\User;
use App\Models\WeeklyReport;
use App\Support\ReportStatus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class FacultyDashboardSeeder extends Seeder
{
    public function run(): void
    {
        // 1. The logged-in faculty user (matches the "Dr. Eleanor Vance" profile screen).
        $user = User::firstOrCreate(
            ['email' => 'e.vance@university.edu'],
            ['name' => 'Dr. Eleanor Vance', 'password' => Hash::make('password'), 'email_verified_at' => now()]
        );

        $user->assignRole('faculty_supervisor');

        $supervisor = FacultySupervisor::firstOrCreate(
            ['user_id' => $user->id],
            [
                'department' => 'Computer Science & Engineering',
                'designation' => 'Associate Professor',
            ]
        );

        $cohort = Cohort::firstOrCreate(['name' => 'Batch 2024-B'], ['semester' => 'Fall 2024', 'year' => 2024]);

        $companies = collect(['Nexus Dynamics', 'Global FinTech Ltd.', 'Stellar Aerospace', 'Blue Ocean Logistics', 'TechFlow Solutions'])
            ->map(fn($name) => Company::firstOrCreate(['name' => $name]));

        $statuses = ['in_progress', 'in_progress', 'pending_verification', 'completed'];
        $names = ['Marcus Sterling', 'Elena Rodriguez', 'Ahmad Al-Fayed', 'Chloe Thompson', 'Jordan Smith'];

        foreach ($names as $i => $name) {
            $student = Student::firstOrCreate(
                ['student_code' => 'CS-2022-' . (941 + $i)],
                [
                    'name' => $name,
                    'email' => strtolower(str_replace(' ', '.', $name)) . '@student.university.edu',
                    'cohort_id' => $cohort->id,
                    'faculty_supervisor_id' => $supervisor->id,
                ]
            );

            $internship = Internship::firstOrCreate(
                ['student_id' => $student->id],
                [
                    'company_id' => $companies[$i % $companies->count()]->id,
                    'academic_mentor_id' => $supervisor->id,
                    'position' => 'Software Engineering Intern',
                    'status' => $statuses[$i % count($statuses)],
                    'start_date' => now()->subWeeks(9),
                    'current_week' => 9,
                    'total_weeks' => 12,
                    'completion_percent' => 75,
                ]
            );

            foreach (range(1, $internship->current_week) as $week) {
                WeeklyReport::firstOrCreate(
                    ['internship_id' => $internship->id, 'week_number' => $week],
                    [
                        'period_start' => now()->subWeeks($internship->current_week - $week + 1),
                        'period_end' => now()->subWeeks($internship->current_week - $week),
                        'submitted_at' => $week < $internship->current_week ? now()->subWeeks($internship->current_week - $week) : null,
                        'status' => $week === $internship->current_week ? ReportStatus::SUBMITTED : 'APPROVED',
                    ]
                );
            }

            Evaluation::firstOrCreate(
                ['student_id' => $student->id, 'internship_id' => $internship->id],
                [
                    'mentor_score' => 4.5 + ($i * 0.1),
                    'academic_rating' => 'Excellent (A)',
                    'status' => 'awaiting_input',
                    'term_deadline' => now()->addDays(15),
                ]
            );

            StudentDocument::firstOrCreate(
                ['student_id' => $student->id, 'file_name' => "Weekly_Report_{$student->student_code}.pdf"],
                [
                    'file_path' => "documents/{$student->student_code}/report.pdf",
                    'file_size_kb' => 2400,
                    'type' => 'report',
                    'status' => 'needs_review',
                    'uploaded_at' => now()->subDays(2),
                ]
            );
        }

        FacultyNotification::firstOrCreate(
            ['faculty_supervisor_id' => $supervisor->id, 'title' => 'Mid-term evaluation window closes in 24 hours'],
            ['type' => 'deadline', 'body' => 'Complete pending evaluations before the term deadline.']
        );

        Message::firstOrCreate(
            ['sender_id' => $user->id, 'recipient_id' => $user->id, 'body' => 'Seed placeholder message'],
        );
    }
}