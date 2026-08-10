<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\CompanyMentor;
use App\Models\User;
use Illuminate\Database\Seeder;

class CompanyMentorSeeder extends Seeder
{
    public function run(): void
    {
        $emailCounter = 1;

        foreach (Company::all() as $company) {
            $mentorCount = rand(1, 2);

            for ($i = 0; $i < $mentorCount; $i++) {
                $user = User::firstOrCreate(
                    ['email' => 'mentor' . $emailCounter . '@company.com'],
                    [
                        'name' => fake()->name(),
                        'password' => 'password',
                        'email_verified_at' => now(),
                    ]
                );

                $user->assignRole('company_mentor');

                CompanyMentor::firstOrCreate(
                    ['user_id' => $user->id],
                    [
                        'company_id' => $company->id,
                        'designation' => fake()->jobTitle(),
                        'work_phone' => fake()->phoneNumber(),
                        'is_active' => true,
                    ]
                );

                $emailCounter++;
            }
        }
    }
}