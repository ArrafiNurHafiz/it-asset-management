<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'asset_id' => ['required', 'exists:assets,id'],
            'user_id' => ['required', 'exists:users,id'],
            'expected_return_at' => ['nullable', 'date'],
            'condition_on_assign' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
