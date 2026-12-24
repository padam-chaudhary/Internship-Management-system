<?php

namespace Tests\Feature;

use App\Models\Internship;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class JobPortalSyncTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        config([
            'services.job_portal.url' => 'https://portal.test',
            'services.job_portal.token' => 'secret',
        ]);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('admin');
    }

    private function row(array $overrides = []): array
    {
        return array_merge([
            'id' => 'JP-1',
            'name' => 'Sita Sharma',
            'email' => 'sita@example.test',
            'student_id_number' => 'BCA-2024-001',
            'program' => 'BCA',
            'batch_year' => 2024,
            'company_name' => 'Globex',
            'position' => 'Backend Intern',
            'start_date' => '2026-01-05',
            'end_date' => '2026-03-30',
        ], $overrides);
    }

    private function fakePortal(array $rows): void
    {
        Http::fake([
            '*portal.test/api/selected-students/*' => Http::response([], 200), // ack
            '*portal.test/api/selected-students' => Http::response(['data' => $rows]),
        ]);
    }

    public function test_sync_imports_a_selected_student_with_their_internship(): void
    {
        $this->fakePortal([$this->row()]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.jobportal.sync'))
            ->assertOk()
            ->assertJsonPath('data.imported', 1);

        $this->assertDatabaseHas('students', [
            'job_portal_student_id' => 'JP-1',
            'source' => 'job_portal',
            'student_code' => 'BCA-2024-001',
        ]);
        $this->assertDatabaseHas('internships', ['company_name' => 'Globex', 'status' => 'pending_assignment']);
        $this->assertDatabaseHas('job_portal_sync_logs', ['job_portal_student_id' => 'JP-1', 'sync_status' => 'success']);
        $this->assertTrue(User::where('email', 'sita@example.test')->firstOrFail()->hasRole('student'));

        Http::assertSent(fn($request) => $request->hasHeader('Authorization', 'Bearer secret'));
    }

    public function test_re_importing_the_same_student_is_idempotent(): void
    {
        $this->fakePortal([$this->row()]);
        $this->actingAs($this->admin);

        $this->postJson(route('admin.jobportal.sync'))->assertJsonPath('data.imported', 1);
        $this->postJson(route('admin.jobportal.sync'))
            ->assertOk()
            ->assertJsonPath('data.imported', 0)
            ->assertJsonPath('data.skipped', 1);

        $this->assertSame(1, Student::count());
        $this->assertSame(1, Internship::count());
        $this->assertSame(2, User::count()); // the admin + the one imported student
        $this->assertDatabaseHas('job_portal_sync_logs', ['sync_status' => 'skipped_duplicate']);
    }

    public function test_a_bad_row_is_logged_as_failed_and_does_not_stop_the_batch(): void
    {
        $bad = $this->row(['id' => 'JP-BAD', 'email' => 'not-an-email', 'student_id_number' => 'BCA-BAD']);
        $good = $this->row(['id' => 'JP-2', 'email' => 'ram@example.test', 'student_id_number' => 'BCA-2024-002']);
        $this->fakePortal([$bad, $good]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.jobportal.sync'))
            ->assertOk()
            ->assertJsonPath('data.imported', 1)
            ->assertJsonPath('data.failed', 1);

        $this->assertDatabaseHas('students', ['job_portal_student_id' => 'JP-2']);
        $this->assertDatabaseMissing('students', ['job_portal_student_id' => 'JP-BAD']);
        $this->assertDatabaseHas('job_portal_sync_logs', ['job_portal_student_id' => 'JP-BAD', 'sync_status' => 'failed']);
    }

    public function test_rejected_portal_credentials_are_reported_and_logged(): void
    {
        Http::fake(['*' => Http::response([], 401)]);

        $this->actingAs($this->admin)
            ->postJson(route('admin.jobportal.sync'))
            ->assertJsonPath('success', false);

        $this->assertSame(0, Student::count());
        $this->assertDatabaseHas('job_portal_sync_logs', ['sync_status' => 'failed']);
    }

    public function test_only_admins_can_trigger_a_sync(): void
    {
        Http::fake();

        $student = User::factory()->create();
        $student->assignRole('student');

        $this->actingAs($student)->postJson(route('admin.jobportal.sync'))->assertForbidden();

        Http::assertNothingSent();
    }
}