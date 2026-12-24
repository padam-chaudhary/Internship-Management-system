<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyMentor;
use App\Models\Document;
use App\Models\FacultySupervisor;
use App\Models\Internship;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $student;
    private User $faculty;
    private User $mentor;
    private Student $studentProfile;
    private FacultySupervisor $facultyProfile;
    private Company $company;
    private Internship $internship;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('documents');
        $this->seed(RoleSeeder::class);

        $this->admin = $this->makeUser('admin');
        $this->student = $this->makeUser('student');
        $this->faculty = $this->makeUser('faculty_supervisor');
        $this->mentor = $this->makeUser('company_mentor');

        $this->company = Company::create(['name' => 'Acme Corp']);
        $this->studentProfile = $this->makeStudentProfile($this->student, 'STU-1001');
        $this->facultyProfile = FacultySupervisor::create(['user_id' => $this->faculty->id]);
        $mentorProfile = CompanyMentor::create([
            'user_id' => $this->mentor->id,
            'company_id' => $this->company->id,
            'is_active' => true,
        ]);

        // The faculty supervisor is NOT assigned yet; tests that need it assign them.
        $this->internship = Internship::create([
            'student_id' => $this->studentProfile->id,
            'company_id' => $this->company->id,
            'company_supervisor_id' => $mentorProfile->id,
            'position' => 'Software Engineering Intern',
            'status' => 'in_progress',
            'start_date' => now()->subMonth(),
            'end_date' => now()->addMonths(2),
            'total_weeks' => 12,
        ]);
    }

    private function makeUser(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function makeStudentProfile(User $user, string $code): Student
    {
        return Student::create([
            'user_id' => $user->id,
            'student_code' => $code,
            'name' => $user->name,
            'email' => $user->email,
        ]);
    }

    private function makeDocument(): Document
    {
        Storage::disk('documents')->put('certificates/1/cert.pdf', 'pdf-bytes');

        return Document::create([
            'user_id' => $this->mentor->id,
            'internship_id' => $this->internship->id,
            'name' => 'cert.pdf',
            'file_path' => 'certificates/1/cert.pdf',
            'category' => 'certificate',
            'uploaded_by_role' => 'company_mentor',
        ]);
    }

    // ------------------------------------------------------------------
    // Role boundaries
    // ------------------------------------------------------------------

    public function test_non_admins_get_403_on_admin_routes(): void
    {
        foreach ([$this->student, $this->faculty, $this->mentor] as $user) {
            $this->actingAs($user);

            $this->getJson(route('admin.api.companies'))->assertForbidden();
            $this->postJson(route('admin.companies.store'), ['name' => 'Sneaky Ltd'])->assertForbidden();
            $this->postJson(route('admin.users.deactivate', $this->admin))->assertForbidden();
        }

        $this->assertDatabaseMissing('companies', ['name' => 'Sneaky Ltd']);
        $this->assertTrue($this->admin->fresh()->is_active);
    }

    public function test_other_roles_get_403_on_faculty_and_mentor_dashboards(): void
    {
        $this->actingAs($this->student);
        $this->getJson(route('faculty.api.overview'))->assertForbidden();
        $this->get(route('mentor.dashboard'))->assertForbidden();

        $this->actingAs($this->mentor);
        $this->getJson(route('faculty.api.overview'))->assertForbidden();

        $this->actingAs($this->faculty);
        $this->get(route('mentor.dashboard'))->assertForbidden();
    }

    public function test_admin_can_create_update_and_deactivate_a_company(): void
    {
        $this->actingAs($this->admin);

        $this->postJson(route('admin.companies.store'), ['name' => 'Globex'])->assertOk();
        $company = Company::where('name', 'Globex')->firstOrFail();

        $this->patchJson(route('admin.companies.update', $company), ['name' => 'Globex Intl', 'industry' => 'Tech'])
            ->assertOk();
        $this->assertDatabaseHas('companies', ['id' => $company->id, 'name' => 'Globex Intl', 'industry' => 'Tech']);

        $this->postJson(route('admin.companies.deactivate', $company))->assertOk();
        $this->assertDatabaseHas('companies', ['id' => $company->id, 'is_active' => false]);
    }

    public function test_deactivated_user_cannot_log_in(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_cannot_deactivate_self_but_can_deactivate_others(): void
    {
        $this->actingAs($this->admin);

        $this->postJson(route('admin.users.deactivate', $this->admin))->assertStatus(422);
        $this->assertTrue($this->admin->fresh()->is_active);

        $this->postJson(route('admin.users.deactivate', $this->student))->assertOk();
        $this->assertFalse($this->student->fresh()->is_active);
    }

    public function test_roles_can_only_be_assigned_when_the_matching_profile_exists(): void
    {
        $this->actingAs($this->admin);

        // $this->student has no company_mentor profile.
        $this->patchJson(route('admin.users.updateRoles', $this->student), ['roles' => ['company_mentor']])
            ->assertStatus(422);
        $this->assertTrue($this->student->fresh()->hasRole('student'));

        // The mentor does have one, so adding admin alongside is allowed.
        $this->patchJson(route('admin.users.updateRoles', $this->mentor), ['roles' => ['company_mentor', 'admin']])
            ->assertOk();
        $this->assertTrue($this->mentor->fresh()->hasRole('admin'));
    }

    public function test_faculty_can_only_verify_documents_of_assigned_students(): void
    {
        $document = $this->makeDocument();

        $this->actingAs($this->faculty)
            ->postJson(route('documents.verify', $document))
            ->assertForbidden();
        $this->assertFalse($document->fresh()->is_verified);

        $this->internship->update(['academic_mentor_id' => $this->facultyProfile->id]);

        $this->postJson(route('documents.verify', $document))->assertOk();
        $this->assertTrue($document->fresh()->is_verified);
    }

    // ------------------------------------------------------------------
    // Upload restrictions
    // ------------------------------------------------------------------

    public function test_student_can_upload_an_allowed_type(): void
    {
        $file = UploadedFile::fake()->create('weekly-log.pdf', 100, 'application/pdf');

        $this->actingAs($this->student)
            ->post(route('documents.store'), ['file' => $file, 'type' => 'weekly_report_attachment'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('documents', [
            'user_id' => $this->student->id,
            'uploaded_by_role' => 'student',
            'category' => 'weekly_report_attachment',
            'name' => 'weekly-log.pdf',
        ]);
    }
    public function test_student_cannot_upload_mentor_only_types_or_bad_extensions(): void
    {
        $this->actingAs($this->student);

        $this->post(route('documents.store'), [
            'file' => UploadedFile::fake()->create('cert.pdf', 100, 'application/pdf'),
            'type' => 'completion_certificate',
        ])->assertSessionHasErrors('type');

        $this->post(route('documents.store'), [
            'file' => UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload'),
            'type' => 'weekly_report_attachment',
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_student_cannot_use_the_mentor_upload_route(): void
    {
        $this->actingAs($this->student)
            ->post(route('mentor.documents.uploadFinal'), [
                'internship_id' => $this->internship->id,
                'document_type' => 'offer_letter',
                'file' => UploadedFile::fake()->create('offer.pdf', 100, 'application/pdf'),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_mentor_cannot_upload_to_an_internship_they_are_not_assigned_to(): void
    {
        $otherMentor = $this->makeUser('company_mentor');
        CompanyMentor::create([
            'user_id' => $otherMentor->id,
            'company_id' => $this->company->id,
            'is_active' => true,
        ]);

        $this->actingAs($otherMentor)
            ->post(route('mentor.documents.uploadFinal'), [
                'internship_id' => $this->internship->id,
                'document_type' => 'offer_letter',
                'file' => UploadedFile::fake()->create('offer.pdf', 100, 'application/pdf'),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('documents', 0);
    }

    // ------------------------------------------------------------------
    // Private downloads
    // ------------------------------------------------------------------

    public function test_official_document_download_is_limited_to_people_on_the_internship(): void
    {
        $document = $this->makeDocument();
        $url = route('documents.download', $document);

        $this->actingAs($this->student)->get($url)->assertOk();
        $this->actingAs($this->mentor)->get($url)->assertOk();
        $this->actingAs($this->admin)->get($url)->assertOk();

        // Unassigned faculty and an unrelated student are refused.
        $this->actingAs($this->faculty)->get($url)->assertForbidden();

        $stranger = $this->makeUser('student');
        $this->makeStudentProfile($stranger, 'STU-2002');
        $this->actingAs($stranger)->get($url)->assertForbidden();
    }

    public function test_student_attachment_download_is_limited_to_owner_and_staff(): void
    {
        Storage::disk('documents')->put('students/1/log.pdf', 'pdf-bytes');

        $attachment = StudentDocument::create([
            'student_id' => $this->studentProfile->id,
            'uploaded_by' => $this->student->id,
            'file_name' => 'log.pdf',
            'file_path' => 'students/1/log.pdf',
            'file_size_kb' => 1,
            'type' => 'logs',
            'status' => 'needs_review',
            'uploaded_at' => now(),
        ]);
        $url = route('documents.attachments.download', $attachment);

        $this->actingAs($this->student)->get($url)->assertOk();
        $this->actingAs($this->admin)->get($url)->assertOk();

        $stranger = $this->makeUser('student');
        $this->makeStudentProfile($stranger, 'STU-2002');
        $this->actingAs($stranger)->get($url)->assertForbidden();
    }
}