<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMaintenanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'asset_id' => ['required', 'exists:assets,id'],
            'vendor_id' => ['nullable', 'exists:vendors,id'],
            'type' => ['required', 'in:preventive,corrective,upgrade,inspection'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'maintenance_date' => ['required', 'date'],
            'completion_date' => ['nullable', 'date', 'after_or_equal:maintenance_date'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:scheduled,in_progress,completed,cancelled'],
            'priority' => ['required', 'in:low,medium,high,critical'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
