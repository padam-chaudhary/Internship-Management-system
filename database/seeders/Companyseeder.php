<?php

namespace Database\Seeders;

use App\Models\Company;
use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    public function run(): void
    {
        $companies = [
            ['name' => 'Nimbus Technologies', 'industry' => 'Software'],
            ['name' => 'Everline Manufacturing', 'industry' => 'Manufacturing'],
            ['name' => 'Beacon Financial Group', 'industry' => 'Finance'],
            ['name' => 'Coral Health Systems', 'industry' => 'Healthcare'],
            ['name' => 'Northwind Logistics', 'industry' => 'Logistics'],
        ];

        foreach ($companies as $company) {
            Company::firstOrCreate(
                ['name' => $company['name']],
                [
                    'industry' => $company['industry'],
                    'email' => strtolower(str_replace(' ', '.', $company['name'])) . '@company.com',
                    'phone' => fake()->phoneNumber(),
                    'address' => fake()->address(),
                ]
            );
        }
    }
}