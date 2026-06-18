<?php

namespace App\Services;

use App\Models\Asset;

class AssetStatusManager
{
    public function canBeAssigned(Asset $asset): bool
    {
        return $asset->status === 'available';
    }

    public function transition(Asset $asset, string $newStatus): void
    {
        $allowedTransitions = [
            'available' => ['assigned', 'maintenance', 'retired', 'lost'],
            'assigned' => ['available', 'maintenance', 'retired', 'lost'],
            'maintenance' => ['available', 'retired', 'lost'],
            'retired' => [],
            'lost' => [],
        ];

        $currentStatus = $asset->status;

        if ($currentStatus === $newStatus) {
            return;
        }

        if (!isset($allowedTransitions[$currentStatus])) {
            throw new \InvalidArgumentException("Invalid current status: {$currentStatus}");
        }

        if (!in_array($newStatus, $allowedTransitions[$currentStatus])) {
            throw new \InvalidArgumentException(
                "Cannot transition from '{$currentStatus}' to '{$newStatus}'"
            );
        }

        $asset->update(['status' => $newStatus]);
    }
}
