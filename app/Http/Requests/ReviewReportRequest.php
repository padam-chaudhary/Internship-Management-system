<?php

namespace App\Http\Requests;

use App\Support\ReportStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('faculty_supervisor') ?? false;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in([ReportStatus::APPROVED, ReportStatus::NEEDS_REVISION, ReportStatus::REJECTED])],
            'supervisor_feedback' => ['nullable', 'string', 'max:2000'],
        ];
    }
}