<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInternshipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'exists:students,id'],
            'company_id' => ['required', Rule::exists('companies', 'id')->where('is_active', true)],
            'academic_mentor_id' => ['nullable', 'exists:faculty_supervisors,id'],
            'company_supervisor_id' => ['nullable', 'exists:company_mentors,id'],
            'position' => ['required', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'total_weeks' => ['nullable', 'integer', 'min:1'],
        ];
    }
}