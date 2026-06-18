<?php

namespace App\Services;

use App\Models\Asset;

class AssetTagGenerator
{
    public function generate(): string
    {
        $lastAsset = Asset::withTrashed()
            ->where('asset_tag', 'like', 'AST-%')
            ->orderBy('asset_tag', 'desc')
            ->first();

        if (!$lastAsset) {
            return 'AST-00001';
        }

        $lastNumber = (int) substr($lastAsset->asset_tag, 4);
        $nextNumber = $lastNumber + 1;

        return 'AST-' . str_pad((string) $nextNumber, 5, '0', STR_PAD_LEFT);
    }
}
