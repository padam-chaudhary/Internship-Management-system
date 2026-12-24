<?php

namespace Database\Seeders;

use App\Models\JobPortalSyncLog;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    /**
     * UPDATED: aligned with the actual `students` migration, which stores
     * `name`/`email` directly on `students` (NOT NULL for `name`) rather than
     * only via the linked `users` row, and now also carries `source`,
     * `job_portal_student_id`, `program`, `batch_year`, and `address`
     * following the migration update. Make sure Student::$fillable includes
     * all of these or firstOrCreate() will silently drop them.
     */
    public function run(): void
    {
        $studentCount = 15;

        $programs = ['BCA', 'BSc CSIT', 'BBM', 'BBS'];

        for ($i = 1; $i <= $studentCount; $i++) {
            $name = fake()->name();
            $email = "student{$i}@academiacollege.edu.np";
            $jobPortalId = 'JP-' . str_pad((string) $i, 5, '0', STR_PAD_LEFT);

            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => 'password',
                    'email_verified_at' => now(),
                ]
            );

            $user->assignRole('student');

            Student::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'student_code' => $jobPortalId,
                    'name' => $name,
                    'email' => $email,
                    'source' => 'job_portal',
                    'job_portal_student_id' => $jobPortalId,
                    'program' => fake()->randomElement($programs),
                    'batch_year' => now()->year,
                    'address' => fake()->address(),
                ]
            );

            // Simulates the audit trail a real job-portal-sourced student would have.
            JobPortalSyncLog::create([
                'job_portal_student_id' => $jobPortalId,
                'sync_status' => 'success',
                'response_payload' => ['user_id' => $user->id, 'seeded' => true],
                'synced_by' => null,
                'synced_at' => now(),
            ]);
        }
    }
}