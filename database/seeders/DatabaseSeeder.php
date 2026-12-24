<?php

namespace Database\Seeders;

use Database\Seeders\RoleSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,             // roles must exist before assignRole() calls
            AdminSeeder::class,
            FacultyDashboardSeeder::class, // faculty user needs role:faculty_supervisor before dashboard tests
            CompanySeeder::class,          // must run before CompanyMentorSeeder
            FacultySupervisorSeeder::class,
            CompanyMentorSeeder::class,    // needs Company records
            StudentSeeder::class,
            InternshipSeeder::class,       // needs students, mentors, and faculty supervisors — already includes the guaranteed user_id:14 ACTIVE internship fixture for ReportController testing
        ]);
    }
}
