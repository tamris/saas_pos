<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Setting;

class HppService
{
    /**
     * Calculate and persist HPP (harga_beli) for a product based on its recipe and tenant overhead %.
     */
    public function recalculateProductHpp(Product $product): float
    {
        $product->load('productIngredients.ingredient');

        $materialCost = $product->productIngredients->sum(function ($item): float {
            $unitCost = (float) ($item->ingredient?->cost_per_unit ?? 0);

            return (float) $item->qty * $unitCost;
        });

        $setting = Setting::query()->first();
        $overheadPercent = (float) ($setting?->hpp_overhead_percent ?? 0);
        $overheadCost = $materialCost * ($overheadPercent / 100);
        $totalHpp = round($materialCost + $overheadCost + (float) $product->operational_cost, 2);

        $product->update([
            'harga_beli' => $totalHpp,
        ]);

        return $totalHpp;
    }
}
