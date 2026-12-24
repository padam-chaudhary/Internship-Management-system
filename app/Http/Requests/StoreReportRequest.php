<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // gated by 'auth' middleware; internship ownership checked in controller
    }

    public function rules(): array
    {
        return [
            'report_type' => ['required', Rule::in(['weekly', 'final'])],
            'week_number' => ['nullable', 'required_if:report_type,weekly', 'integer', 'min:1'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'summary' => ['required', 'string', 'max:5000'],
            'tasks_completed' => ['nullable', 'string', 'max:5000'],
            'challenges_faced' => ['nullable', 'string', 'max:5000'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:pdf,docx', 'max:10240'],
            'removed_documents' => ['nullable', 'array'],
            'removed_documents.*' => ['integer', 'exists:student_documents,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'week_number.required_if' => 'Week number is required for a weekly report.',
            'attachments.*.mimes' => 'Attachments must be PDF or DOCX files.',
            'attachments.*.max' => 'Each attachment must be under 10MB.',
        ];
    }
}