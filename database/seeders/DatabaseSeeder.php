<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,             // roles must exist before assignRole() calls
            AdminSeeder::class,
            CompanySeeder::class,          // must run before CompanyMentorSeeder
            FacultySupervisorSeeder::class,
            CompanyMentorSeeder::class,    // needs Company records
            StudentSeeder::class,
            InternshipSeeder::class,       // needs students, mentors, and faculty supervisors
        ]);
    }
}
