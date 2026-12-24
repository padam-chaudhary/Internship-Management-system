<?php

namespace App\Http\Requests;

use App\Http\Controllers\DocumentController;
use App\Models\CompanyMentor;
use App\Models\Internship;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Support\DocumentCategory;
class UploadDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Students upload their own files (ownership = their profile); only mentors upload to an internship.
        if ($this->user()->hasRole('student')) {
            return true;
        }

        $mentorId = CompanyMentor::where('user_id', $this->user()->id)->value('id');

        if (!$mentorId) {
            return false;
        }

        return Internship::query()
            ->whereKey($this->input('internship_id'))
            ->where('company_supervisor_id', $mentorId)
            ->exists();
    }

    public function rules(): array
    {
        // Role-based whitelist: students may only choose their own types, never the mentor-only ones.
        if ($this->user()->hasRole('student')) {
            return [
                'file' => [
                    'required',
                    'file',
                    'max:' . config('ims.documents_max_kb', 10240),
                    'mimes:' . implode(',', DocumentController::ALLOWED_EXTENSIONS),
                    // Content sniffing, not just the extension (docs/security.md §3).
                    'mimetypes:' . implode(',', DocumentController::ALLOWED_MIME_TYPES),
                ],
                'type' => ['required', Rule::in(DocumentController::UPLOAD_TYPES)],
            ];
        }

        return [
            'internship_id' => ['required', 'integer', 'exists:internships,id'],
            'document_type' => ['required', 'string', Rule::in(DocumentCategory::COMPANY_OFFICIAL)],
            'file' => [
                'required',
                'file',
                'mimes:pdf,docx',
                'mimetypes:application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/zip',
                'max:5120',
            ],
        ];
    }
}