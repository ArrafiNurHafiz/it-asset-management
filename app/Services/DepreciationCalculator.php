<?php

namespace App\Services;

use App\Models\Asset;

class DepreciationCalculator
{
    public function calculateStraightLine(Asset $asset, int $usefulLifeYears): float
    {
        $purchasePrice = (float) ($asset->purchase_price ?? 0);

        if ($purchasePrice <= 0 || $usefulLifeYears <= 0) {
            return 0.0;
        }

        return $purchasePrice / $usefulLifeYears;
    }

    public function getCurrentValue(Asset $asset, int $usefulLifeYears): float
    {
        $purchasePrice = (float) ($asset->purchase_price ?? 0);

        if ($purchasePrice <= 0 || $usefulLifeYears <= 0 || !$asset->purchase_date) {
            return $purchasePrice;
        }

        $annualDepreciation = $this->calculateStraightLine($asset, $usefulLifeYears);
        $ageInYears = max(0, (int) $asset->purchase_date->diffInYears(now()));

        return max(0, $purchasePrice - ($annualDepreciation * $ageInYears));
    }
}
