<?php

namespace Database\Seeders;

use App\Models\JobPortalSyncLog;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    /**
     * NOTE: your real pipeline imports students via
     * JobPortalService::pullSelectedStudents(), which presumably pulls richer
     * profile data (student ID number, program, etc.) from the external system.
     * Since 'student_id_number' / 'program' were never confirmed to exist as
     * columns on `users` (flagged earlier — the users migrations I've seen only
     * add profile_photo_path), this seeder does NOT set them. If those columns
     * do exist, add them to the User::create() call below and to a $fillable
     * update on User.php.
     */
    public function run(): void
    {
        $studentCount = 15;

        for ($i = 1; $i <= $studentCount; $i++) {
            $user = User::firstOrCreate(
                ['email' => "student{$i}@academiacollege.edu.np"],
                [
                    'name' => fake()->name(),
                    'password' => 'password',
                    'email_verified_at' => now(),
                ]
            );

            $user->assignRole('student');

            Student::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'source' => 'job_portal',
                    'student_code' => 'JP-' . str_pad((string) $i, 5, '0', STR_PAD_LEFT),
                    'job_portal_student_id' => 'JP-' . str_pad((string) $i, 5, '0', STR_PAD_LEFT),
                ]
            );

            // Simulates the audit trail a real job-portal-sourced student would have.
            JobPortalSyncLog::create([
                'job_portal_student_id' => 'JP-' . str_pad((string) $i, 5, '0', STR_PAD_LEFT),
                'sync_status' => 'success',
                'response_payload' => ['user_id' => $user->id, 'seeded' => true],
                'synced_by' => null,
                'synced_at' => now(),
            ]);
        }
    }
}