<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        config(['ims.allow_public_registration' => true]);

        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        config(['ims.allow_public_registration' => true]);

        Role::firstOrCreate(['name' => 'student', 'guard_name' => 'web']);

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'student_id' => 'CS-2024-0001',
            'program' => 'Computer Science',
            'password' => 'Pa$$w0rd',
            'password_confirmation' => 'Pa$$w0rd',
            'terms' => true,
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }

    public function test_public_registration_is_closed_by_default(): void
    {
        config(['ims.allow_public_registration' => false]);

        $this->get('/register')->assertNotFound();
    }
}
