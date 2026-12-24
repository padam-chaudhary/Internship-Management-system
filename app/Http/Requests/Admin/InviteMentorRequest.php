<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InviteMentorRequest extends FormRequest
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
            'company_id' => ['required', Rule::exists('companies', 'id')->where('is_active', true)],
            'designation' => ['nullable', 'string', 'max:255'],
            'work_phone' => ['nullable', 'string', 'max:255'],
            'internship_id' => ['nullable', 'exists:internships,id'],
        ];
    }
}