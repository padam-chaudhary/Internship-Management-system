<?php

namespace Database\Seeders;

use App\Models\CompanyMentor;
use App\Models\FacultySupervisor;
use App\Models\Internship;
use App\Models\User;
use Illuminate\Database\Seeder;

class InternshipSeeder extends Seeder
{
    public function run(): void
    {
        $students = User::role('student')->get();
        $companyMentors = CompanyMentor::all();
        $facultySupervisors = FacultySupervisor::all();

        if ($companyMentors->isEmpty() || $facultySupervisors->isEmpty()) {
            $this->command?->warn('Skipping InternshipSeeder — no company mentors or faculty supervisors found. Run CompanyMentorSeeder and FacultySupervisorSeeder first.');
            return;
        }

        $statuses = ['PENDING', 'ACTIVE', 'ACTIVE', 'COMPLETED']; // weighted toward ACTIVE

        $createdFirstActiveInternship = false;

        foreach ($students as $student) {
            // Ensure at least one seeded student has an active internship for report submission tests.
            if (! $createdFirstActiveInternship) {
                $status = 'ACTIVE';
                $createdFirstActiveInternship = true;
            } else {
                // Skip a few students so the "unassigned" case exists too, matching real life.
                if (fake()->boolean(15)) {
                    continue;
                }

                $status = fake()->randomElement($statuses);
            }

            $mentor = $companyMentors->random();
            $faculty = $facultySupervisors->random();
            $startDate = now()->subWeeks(rand(1, 10));

            Internship::create([
                'student_id' => $student->id,
                'company_id' => $mentor->company_id,
                'academic_mentor_id' => $faculty->user_id,
                'company_supervisor_id' => $mentor->user_id,
                'position' => fake()->jobTitle(),
                'department' => fake()->randomElement(['Engineering', 'Marketing', 'Operations', 'Finance', 'HR']),
                'start_date' => $startDate,
                'end_date' => (clone $startDate)->addWeeks(24),
                'total_weeks' => 24,
                'status' => $status,
                'mentor_verified_at' => $status === 'PENDING' ? null : now(),
            ]);
        }
    }
}