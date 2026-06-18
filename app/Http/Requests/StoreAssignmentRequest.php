<?php

namespace App\Http\Requests;

use App\Models\Asset;
use App\Services\AssetStatusManager;
use Illuminate\Foundation\Http\FormRequest;

class StoreAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'asset_id' => [
                'required',
                'exists:assets,id',
                function ($attribute, $value, $fail) {
                    $asset = Asset::find($value);
                    if (!$asset) {
                        return;
                    }
                    $statusManager = app(AssetStatusManager::class);
                    if (!$statusManager->canBeAssigned($asset)) {
                        $fail('The asset is not available for assignment.');
                    }
                },
            ],
            'user_id' => ['required', 'exists:users,id'],
            'expected_return_at' => ['nullable', 'date', 'after:today'],
            'condition_on_assign' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
