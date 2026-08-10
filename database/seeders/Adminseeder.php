<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@academiacollege.edu.np'],
            [
                'name' => 'System Admin',
                'password' => 'password', // hashed automatically via User's 'password' => 'hashed' cast
                'email_verified_at' => now(),
            ]
        );

        $admin->assignRole('admin');
    }
}