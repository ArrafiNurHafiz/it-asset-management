<?php

namespace App\Policies;

use App\Models\AssetRequest;
use App\Models\User;

class AssetRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, AssetRequest $assetRequest): bool
    {
        if ($user->hasAnyRole(['super-admin', 'admin'])) {
            return true;
        }

        if ($assetRequest->user_id === $user->id) {
            return true;
        }

        if ($user->hasRole('manager')) {
            return $assetRequest->user->department_id === $user->department_id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->hasRole('employee');
    }

    public function update(User $user, AssetRequest $assetRequest): bool
    {
        return false;
    }

    public function delete(User $user, AssetRequest $assetRequest): bool
    {
        return false;
    }

    public function cancel(User $user, AssetRequest $assetRequest): bool
    {
        return $assetRequest->user_id === $user->id && $assetRequest->status === 'pending';
    }

    public function approve(User $user, AssetRequest $assetRequest): bool
    {
        if ($user->hasAnyRole(['super-admin', 'admin'])) {
            return true;
        }

        if (!$user->hasRole('manager')) {
            return false;
        }

        return $assetRequest->user->department_id === $user->department_id
            || $assetRequest->user->department_id === $user->managedDepartment?->id;
    }

    public function reject(User $user, AssetRequest $assetRequest): bool
    {
        return $this->approve($user, $assetRequest);
    }
}
