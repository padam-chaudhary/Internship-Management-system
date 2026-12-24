<?php

namespace Tests\Feature\Mentor;

use App\Models\Company;
use App\Models\CompanyMentor;
use App\Models\Document;
use App\Models\Internship;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MentorDocumentTest extends TestCase
{
    use RefreshDatabase;

    private function createMentorWithInternship(): array
    {
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $mentorUser = User::factory()->create();
        $mentorUser->assignRole('company_mentor');

        $company = Company::create([
            'name' => 'Acme Corp',
            'industry' => 'Tech',
            'email' => 'contact@acme.test',
            'phone' => '1234567890',
            'address' => '123 Main St',
        ]);

        $mentorProfile = CompanyMentor::create([
            'user_id' => $mentorUser->id,
            'company_id' => $company->id,
            'designation' => 'Tech Lead',
            'is_active' => true,
        ]);

        $studentUser = User::factory()->create();
        $studentUser->assignRole('student');

        $studentProfile = Student::create([
            'user_id' => $studentUser->id,
            'student_code' => 'STU-1001',
            'name' => $studentUser->name,
            'email' => $studentUser->email,
        ]);

        $internship = Internship::create([
            'student_id' => $studentProfile->id,
            'company_id' => $company->id,
            'company_supervisor_id' => $mentorProfile->id,
            'position' => 'Software Engineering Intern',
            'status' => 'in_progress',
            'start_date' => now()->subMonth(),
            'end_date' => now()->addMonths(2),
            'total_weeks' => 12,
        ]);

        return [$mentorUser, $internship];
    }

    public function test_mentor_can_view_documents_page_with_offer_letter_option(): void
    {
        [$mentorUser, $internship] = $this->createMentorWithInternship();

        $response = $this->actingAs($mentorUser)->get(route('mentor.documents.index'));

        $response->assertStatus(200);
        $response->assertSee('Company Offer Letter');
        $response->assertSee('offer_letter');
    }

    public function test_mentor_can_upload_pdf_offer_letter(): void
    {
        Storage::fake('documents');
        [$mentorUser, $internship] = $this->createMentorWithInternship();

        $file = UploadedFile::fake()->create('offer_letter.pdf', 500, 'application/pdf');

        $response = $this->actingAs($mentorUser)->post(route('mentor.documents.uploadFinal'), [
            'internship_id' => $internship->id,
            'document_type' => 'offer_letter',
            'file' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('documents', [
            'internship_id' => $internship->id,
            'user_id' => $mentorUser->id,
            'category' => 'offer_letter',
            'name' => 'offer_letter.pdf',
        ]);
    }

    public function test_mentor_can_upload_docx_offer_letter(): void
    {
        Storage::fake('documents');
        [$mentorUser, $internship] = $this->createMentorWithInternship();

        $file = UploadedFile::fake()->create('offer_letter.docx', 500, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        $response = $this->actingAs($mentorUser)->post(route('mentor.documents.uploadFinal'), [
            'internship_id' => $internship->id,
            'document_type' => 'offer_letter',
            'file' => $file,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('documents', [
            'internship_id' => $internship->id,
            'user_id' => $mentorUser->id,
            'category' => 'offer_letter',
            'name' => 'offer_letter.docx',
        ]);
    }

    public function test_uploading_non_pdf_or_docx_file_is_rejected(): void
    {
        Storage::fake('documents');
        [$mentorUser, $internship] = $this->createMentorWithInternship();

        $file = UploadedFile::fake()->create('offer_letter.png', 500, 'image/png');

        $response = $this->actingAs($mentorUser)->post(route('mentor.documents.uploadFinal'), [
            'internship_id' => $internship->id,
            'document_type' => 'offer_letter',
            'file' => $file,
        ]);

        $response->assertSessionHasErrors(['file']);
        $this->assertDatabaseCount('documents', 0);
    }
}
