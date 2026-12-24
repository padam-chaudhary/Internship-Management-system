<?php

namespace Database\Seeders;

use App\Models\CompanyMentor;
use App\Models\FacultySupervisor;
use App\Models\Internship;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;

class InternshipSeeder extends Seeder
{
    public function run(): void
    {
        $companyMentors = CompanyMentor::all();
        $facultySupervisors = FacultySupervisor::all();

        if ($companyMentors->isEmpty() || $facultySupervisors->isEmpty()) {
            $this->command?->warn('Skipping InternshipSeeder — no company mentors or faculty supervisors found.');
            return;
        }

        // --- Guaranteed test-fixture internship (user id 14 / student id 1) ---
        $testUser = User::find(14);

        if ($testUser) {
            $testStudent = Student::where('user_id', $testUser->id)->first();

            if ($testStudent) {
                $mentor = $companyMentors->first();
                $faculty = $facultySupervisors->first();

                Internship::firstOrCreate(
                    ['student_id' => $testStudent->id],
                    [
                        'company_id' => $mentor->company_id,
                        'academic_mentor_id' => $faculty->id,
                        'company_supervisor_id' => $mentor->id,
                        'position' => 'Backend Developer Intern',
                        'department' => 'Engineering',
                        // --- UPDATED: Changed from 24 weeks total to 12 weeks total (3 months) ---
                        'start_date' => now()->subWeeks(4), // Started 4 weeks ago
                        'end_date' => now()->addWeeks(8),  // Finishes in 8 weeks
                        'total_weeks' => 12,                  // 4 + 8 = 12 weeks total
                        'status' => 'in_progress',
                        'mentor_verified_at' => now(),
                    ]
                );
            } else {
                $this->command?->warn('Test user 14 has no linked Student row — check StudentSeeder ran first.');
            }
        }

        // --- Position → Department map, weighted toward Engineering & Management ---
        $techPositions = [
            // Engineering
            'Frontend Developer Intern' => 'Engineering',
            'Backend Developer Intern' => 'Engineering',
            'Full Stack Developer Intern' => 'Engineering',
            'DevOps Intern' => 'Engineering',
            'Mobile App Developer Intern' => 'Engineering',
            'Data Engineering Intern' => 'Engineering',

            // Management
            'Project Management Intern' => 'Management',
            'Product Management Intern' => 'Management',
            'Operations Management Intern' => 'Management',
            'Business Analyst Intern' => 'Management',

            // Other departments
            'QA Intern' => 'Quality Assurance',
            'SEO Intern' => 'Marketing',
            'Digital Marketing Intern' => 'Marketing',
            'HR Management Intern' => 'HR',
            'Finance Intern' => 'Finance',
        ];

        $statuses = ['pending_verification', 'in_progress', 'in_progress', 'completed'];

        $students = User::role('student')->get()
            ->reject(fn($u) => $testUser && $u->id === $testUser->id);

        foreach ($students as $student) {
            if (fake()->boolean(15)) {
                continue;
            }

            $status = fake()->randomElement($statuses);
            $mentor = $companyMentors->random();
            $faculty = $facultySupervisors->random();

            // Generate a random past start date within the 3-month window
            $startDate = now()->subWeeks(rand(1, 6));

            $randomPosition = fake()->randomKey($techPositions);
            $correspondingDepartment = $techPositions[$randomPosition];

            $studentProfile = Student::where('user_id', $student->id)->first();
            if (!$studentProfile) {
                continue;
            }

            Internship::firstOrCreate(
                ['student_id' => $studentProfile->id],
                [
                    'company_id' => $mentor->company_id,
                    'academic_mentor_id' => $faculty->id,
                    'company_supervisor_id' => $mentor->id,
                    'position' => $randomPosition,
                    'department' => $correspondingDepartment,
                    'start_date' => $startDate,
                    'end_date' => (clone $startDate)->addWeeks(12),
                    'total_weeks' => 12,
                    'status' => $status,
                    'mentor_verified_at' => $status === 'pending_verification' ? null : now(),
                ]
            );
        }
    }
}