<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMentor;
use App\Models\FacultySupervisor;
use App\Models\Internship;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Exercises the routes that use the Step 4 Form Requests, which no other test calls. */
class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $mentorUser;
    private Company $company;
    private CompanyMentor $mentor;
    private FacultySupervisor $faculty;
    private Internship $internship;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->admin = $this->user('admin');
        $this->mentorUser = $this->user('company_mentor');
        $facultyUser = $this->user('faculty_supervisor');
        $studentUser = $this->user('student');

        $this->company = Company::create(['name' => 'Acme Corp']);
        $this->mentor = CompanyMentor::create(['user_id' => $this->mentorUser->id, 'company_id' => $this->company->id, 'is_active' => true]);
        $this->faculty = FacultySupervisor::create(['user_id' => $facultyUser->id]);
        $student = Student::create(['user_id' => $studentUser->id, 'student_code' => 'STU-1', 'name' => $studentUser->name, 'email' => $studentUser->email]);

        $this->internship = Internship::create([
            'student_id' => $student->id,
            'company_id' => $this->company->id,
            'position' => 'Intern',
            'status' => 'pending_assignment',
            'start_date' => now()->subMonth(),
            'end_date' => now()->addMonths(2),
            'total_weeks' => 12,
        ]);
    }

    private function user(string $role): User
    {
        $u = User::factory()->create();
        $u->assignRole($role);

        return $u;
    }

    public function test_admin_assigns_supervisor_and_input_is_validated(): void
    {
        $this->actingAs($this->admin);
        $url = route('admin.internships.assignSupervisor', $this->internship);

        $this->postJson($url, [])->assertStatus(422);
        $this->postJson($url, ['faculty_supervisor_id' => $this->faculty->id])->assertOk();

        $this->assertSame($this->faculty->id, $this->internship->fresh()->academic_mentor_id);
    }

    public function test_admin_links_mentor_and_input_is_validated(): void
    {
        $this->actingAs($this->admin);
        $url = route('admin.internships.assignMentor', $this->internship);

        $this->postJson($url, [])->assertStatus(422);
        $this->postJson($url, ['company_mentor_id' => $this->mentor->id])->assertOk();

        $fresh = $this->internship->fresh();
        $this->assertSame($this->mentor->id, $fresh->company_supervisor_id);
        $this->assertSame('pending_verification', $fresh->status);
    }

    public function test_completion_is_refused_when_preconditions_are_unmet(): void
    {
        $this->internship->update(['status' => 'in_progress']);
        $this->actingAs($this->admin);

        $this->patchJson(route('admin.internships.updateStatus', $this->internship), ['status' => 'completed'])
            ->assertClientError();

        $this->assertSame('in_progress', $this->internship->fresh()->status);
    }

    public function test_admin_creates_a_user_and_duplicate_email_is_rejected(): void
    {
        $this->actingAs($this->admin);
        $payload = ['name' => 'New Student', 'email' => 'new@example.com', 'role' => 'student', 'student_code' => 'STU-2'];

        $this->postJson(route('admin.users.store'), $payload)->assertCreated();
        $this->assertTrue(User::where('email', 'new@example.com')->firstOrFail()->hasRole('student'));

        $this->postJson(route('admin.users.store'), $payload)->assertStatus(422);
    }

    public function test_admin_invites_a_mentor(): void
    {
        $this->actingAs($this->admin);

        $this->postJson(route('admin.companyMentors.invite'), [
            'name' => 'Mia Mentor',
            'email' => 'mia@example.com',
            'company_id' => $this->company->id,
        ])->assertCreated();

        $this->assertTrue(User::where('email', 'mia@example.com')->firstOrFail()->hasRole('company_mentor'));
    }

    public function test_assigned_mentor_submits_an_evaluation(): void
    {
        // Evaluations are only accepted once the company mentor has verified the placement.
        $this->internship->update([
            'status' => 'in_progress',
            'company_supervisor_id' => $this->mentor->id,
            'mentor_verified_at' => now(),
            'mentor_verified_by' => $this->mentor->id,
        ]);
        $this->actingAs($this->mentorUser);
        $url = route('mentor.evaluations.store', $this->internship);

        $this->post($url, [])->assertSessionHasErrors();

        $this->post($url, [
            'scores' => ['technical_skills' => 4, 'communication' => 5, 'teamwork' => 4, 'professionalism' => 5, 'problem_solving' => 4],
            'recommendation' => 'good',
            'comments' => 'Solid work.',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('evaluations', ['internship_id' => $this->internship->id, 'company_mentor_id' => $this->mentor->id]);
    }

    public function test_evaluation_is_refused_before_verification_and_after_completion(): void
    {
        $payload = [
            'scores' => ['technical_skills' => 4, 'communication' => 5, 'teamwork' => 4, 'professionalism' => 5, 'problem_solving' => 4],
            'recommendation' => 'good',
            'comments' => 'Solid work.',
        ];
        $this->actingAs($this->mentorUser);
        $url = route('mentor.evaluations.store', $this->internship);

        // Linked but not yet verified by the company.
        $this->internship->update(['status' => 'pending_verification', 'company_supervisor_id' => $this->mentor->id]);
        $this->post($url, $payload)->assertForbidden();

        // Verified and then completed: the record is closed.
        $this->internship->update([
            'status' => 'completed',
            'mentor_verified_at' => now(),
            'completed_at' => now(),
        ]);
        $this->post($url, $payload)->assertForbidden();

        $this->assertDatabaseMissing('evaluations', ['internship_id' => $this->internship->id]);
    }
}