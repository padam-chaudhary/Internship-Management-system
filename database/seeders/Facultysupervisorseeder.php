<?php

namespace Database\Seeders;

use App\Models\FacultySupervisor;
use App\Models\User;
use Illuminate\Database\Seeder;

class FacultySupervisorSeeder extends Seeder
{
    public function run(): void
    {
        $departments = ['Computer Science', 'Business Administration', 'Engineering', 'Information Technology'];

        foreach ($departments as $i => $department) {
            $user = User::firstOrCreate(
                ['email' => 'faculty' . ($i + 1) . '@academiacollege.edu.np'],
                [
                    'name' => fake()->name(),
                    'password' => 'password',
                    'email_verified_at' => now(),
                ]
            );

            $user->assignRole('faculty_supervisor');

            FacultySupervisor::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'department' => $department,
                    'designation' => fake()->randomElement(['Assistant Professor', 'Associate Professor', 'Professor']),
                ]
            );
        }
    }
}