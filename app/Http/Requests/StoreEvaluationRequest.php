<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEvaluationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('company_mentor') ?? false;
    }

    public function rules(): array
    {
        return [
            'scores' => ['required', 'array'],
            'scores.technical_skills' => ['required', 'integer', 'between:1,5'],
            'scores.communication' => ['required', 'integer', 'between:1,5'],
            'scores.teamwork' => ['required', 'integer', 'between:1,5'],
            'scores.professionalism' => ['required', 'integer', 'between:1,5'],
            'scores.problem_solving' => ['required', 'integer', 'between:1,5'],
            'recommendation' => ['required', Rule::in(['excellent', 'good', 'average', 'poor'])],
            'comments' => ['required', 'string', 'max:5000'],
        ];
    }
}