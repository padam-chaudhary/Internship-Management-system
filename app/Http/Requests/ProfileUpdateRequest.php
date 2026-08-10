<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->user();
        $student = $user->student ?? null;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'lowercase', 'email', 'max:255',
                Rule::unique(User::class)->ignore($user->id),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
        ];

        // Only externally-registered students may edit these —
        // job-portal-imported students keep them locked to the sync data.
        if ($student && $student->isExternal()) {
            $rules['student_id_number'] = [
                'required', 'string', 'max:50',
                Rule::unique('students', 'student_id_number')->ignore($student->id),
            ];
            $rules['program'] = ['required', 'string', 'max:150'];
        }

        return $rules;
    }
}