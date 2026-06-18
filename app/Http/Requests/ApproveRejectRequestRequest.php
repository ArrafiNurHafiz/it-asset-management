<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApproveRejectRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'assigned_asset_id' => ['nullable', 'exists:assets,id'],
        ];

        if ($this->routeIs('*.reject')) {
            $rules['rejection_reason'] = ['required', 'string', 'max:1000'];
        }

        return $rules;
    }
}
