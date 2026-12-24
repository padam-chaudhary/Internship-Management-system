<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(['admin', 'faculty_supervisor', 'company_mentor', 'student'])],
            'student_code' => ['required_if:role,student', 'nullable', 'string', 'max:255', 'unique:students,student_code'],
            'program' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'designation' => ['nullable', 'string', 'max:255'],
            'company_id' => ['required_if:role,company_mentor', 'nullable', Rule::exists('companies', 'id')->where('is_active', true)],
            'work_phone' => ['nullable', 'string', 'max:255'],
        ];
    }
}