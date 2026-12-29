<?php

namespace App\Services;

use App\Models\Ingredient;
use App\Models\IngredientRecipe;
use App\Models\Product;
use App\Models\ProductIngredient;
use App\Models\StockMutation;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class IngredientService
{
    protected ?HppCalculationService $hppService = null;

    public function __construct(?HppCalculationService $hppService = null)
    {
        $this->hppService = $hppService ?? app(HppCalculationService::class);
    }

    /**
     * Konversi takaran dari satuan resep/beli ke satuan master stok bahan baku.
     */
    public function convertAmountToStockUnit(float $amount, ?string $fromUnit, ?string $toUnit): float
    {
        $amount = max(0, $amount);
        $normFrom = HppUnitService::normalizeUnit($fromUnit);
        $normTo = HppUnitService::normalizeUnit($toUnit);

        if ($normFrom === $normTo || empty($normFrom) || empty($normTo)) {
            return $amount;
        }

        if ($normFrom === 'gram' && $normTo === 'kg') {
            return $amount / 1000.0;
        }
        if ($normFrom === 'kg' && $normTo === 'gram') {
            return $amount * 1000.0;
        }
        if ($normFrom === 'ml' && $normTo === 'liter') {
            return $amount / 1000.0;
        }
        if ($normFrom === 'liter' && $normTo === 'ml') {
            return $amount * 1000.0;
        }

        return $amount;
    }

    /**
     * Hitung biaya modal per 1 satuan stok (misal Rp 150.000 / 1 Kg -> Rp 150 / gram).
     */
    public function calculateCostPerUnit(
        float $buyPrice,
        float $buyAmount,
        ?string $buyUnit,
        ?string $stockUnit
    ): float {
        if ($buyPrice <= 0 || $buyAmount <= 0) {
            return 0.0;
        }

        $totalInStockUnit = $this->convertAmountToStockUnit($buyAmount, $buyUnit, $stockUnit);
        if ($totalInStockUnit <= 0) {
            return 0.0;
        }

        return round($buyPrice / $totalInStockUnit, 2);
    }

    /**
     * Generate SKU unik bahan baku (misal BHN-001).
     */
    public function generateSku(?string $category = null): string
    {
        $prefix = match (strtolower(trim((string) $category))) {
            'kopi & non-kopi', 'kopi', 'non-kopi' => 'KOP',
            'susu & dairy' => 'SUS',
            'sirup & pemanis' => 'SIR',
            'bumbu & saus' => 'BMB',
            'bahan dapur & frozen', 'makanan & pastry' => 'DPR',
            'pastry & topping' => 'PST',
            'kemasan' => 'KMS',
            default => 'BHN',
        };

        $seq = 1;
        while (true) {
            $candidate = $prefix . '-' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            if (!Ingredient::withTrashed()->where('sku', $candidate)->exists()) {
                return $candidate;
            }
            $seq++;
        }
    }

    /**
     * Tebak kategori bahan baku otomatis dari nama bahan (saat auto-create dari HPP).
     */
    public function guessCategory(string $name): string
    {
        $n = strtolower($name);
        if (preg_match('/(cup|gelas|lid|tutup|sedotan|straw|filter|box|paper|kantong|liner)/i', $n)) {
            return 'Kemasan';
        }
        if (preg_match('/(es batu|air mineral|air galon|galon)/i', $n)) {
            return 'Lainnya';
        }
        if (preg_match('/(donat|salt bread|soft cookies|cookies|croissant|glaze|goldenfil|goldenfill|kacang cacah|meses|topping|gel )/i', $n)) {
            return 'Pastry & Topping';
        }
        if (preg_match('/(sirup|syrup|gula|sugar|aren|madu|honey|caramel|butterscotch|delifru|dripp|drip)/i', $n)) {
            return 'Sirup & Pemanis';
        }
        if (preg_match('/(kopi|coffee|espresso|arabika|arabica|robusta|beans|matcha|teh|tea|cocoa|kokona|taro|bubuk cokelat|cokelat bubuk|juice|powder)/i', $n)) {
            return 'Kopi & Non-Kopi';
        }
        if (preg_match('/(susu|milk|krim|krimer|cream|foam|whip|butter|mentega|keju|cheese)/i', $n)) {
            return 'Susu & Dairy';
        }
        if (preg_match('/(bawang|cabe|cabai|daun jeruk|daun bawang|garam|lada|ketumbar|paprika|penyedap|sasa|royco|kecap|saori|saus|sauce|mayon|minyak|oil|ebi|bumbu)/i', $n)) {
            return 'Bumbu & Saus';
        }
        if (preg_match('/(ayam|telur|telor|beras|nasi|tepung|bakso|sosis|nugget|nuget|cireng|kentang|jamur|pisang|tahu|tortila|kerupuk|smoked beef|spaghetti|mie)/i', $n)) {
            return 'Bahan Dapur & Frozen';
        }
        return 'Lainnya';
    }

    /**
     * Cari atau buat Master Bahan Baku dari 1 baris resep HPP.
     */
    public function findOrCreateFromRecipeRow(array $row): Ingredient
    {
        $name = trim((string) ($row['nama'] ?? $row['name'] ?? ''));
        $stockUnit = HppUnitService::normalizeUnit($row['satuan_takaran'] ?? $row['unit'] ?? 'gram');
        if (!in_array($stockUnit, ['gram', 'ml', 'pcs', 'sachet'], true)) {
            $stockUnit = $stockUnit === 'kg' ? 'gram' : ($stockUnit === 'liter' ? 'ml' : 'gram');
        }

        $buyUnit = HppUnitService::normalizeUnit($row['satuan_beli'] ?? $row['buy_unit'] ?? HppUnitService::recommendedBuyUnitForTakaran($stockUnit));
        $buyPrice = max(0, (float) ($row['harga_beli'] ?? $row['buy_price'] ?? 0));
        $buyAmount = max(0.01, (float) ($row['jumlah_beli'] ?? $row['buy_amount'] ?? 1));

        $existing = Ingredient::withTrashed()
            ->whereRaw('LOWER(name) = ?', [strtolower($name)])
            ->first();

        if ($existing) {
            if ($existing->trashed()) {
                $existing->restore();
            }
            return $existing;
        }

        $category = $this->guessCategory($name);
        $costPerUnit = $this->calculateCostPerUnit($buyPrice, $buyAmount, $buyUnit, $stockUnit);
        $defaultMinStock = match ($stockUnit) {
            'gram' => 500,
            'ml' => 1000,
            'pcs', 'sachet' => 20,
            default => 100,
        };

        return Ingredient::create([
            'name' => $name,
            'category' => $category,
            'sku' => $this->generateSku($category),
            'stock' => 0,
            'unit' => $stockUnit,
            'min_stock' => $defaultMinStock,
            'cost_per_unit' => $costPerUnit,
            'buy_price' => $buyPrice,
            'buy_amount' => $buyAmount,
            'buy_unit' => $buyUnit,
            'is_active' => true,
        ]);
    }

    /**
     * Catat Belanja Masuk (Restok) + opsional update Harga Beli Terakhir & sinkronisasi HPP menu terkait.
     */
    public function recordRestock(
        int $ingredientId,
        float $qtyBought,
        string $buyUnit,
        float $totalPurchasePrice,
        bool $updatePriceAndHpp = true,
        ?string $notes = null,
        ?int $userId = null
    ): array {
        return DB::transaction(function () use ($ingredientId, $qtyBought, $buyUnit, $totalPurchasePrice, $updatePriceAndHpp, $notes, $userId) {
            $ingredient = Ingredient::lockForUpdate()->findOrFail($ingredientId);

            $qtyBought = max(0.01, $qtyBought);
            $normBuyUnit = HppUnitService::normalizeUnit($buyUnit);
            $addedStock = round($this->convertAmountToStockUnit($qtyBought, $normBuyUnit, $ingredient->unit), 2);

            $stockBefore = (float) $ingredient->stock;
            $stockAfter = round($stockBefore + $addedStock, 2);

            $ingredient->stock = $stockAfter;

            $priceChanged = false;
            if ($updatePriceAndHpp && $totalPurchasePrice > 0) {
                $newCostPerUnit = $this->calculateCostPerUnit($totalPurchasePrice, $qtyBought, $normBuyUnit, $ingredient->unit);
                if (abs($newCostPerUnit - (float) $ingredient->cost_per_unit) > 0.001) {
                    $priceChanged = true;
                }
                $ingredient->buy_price = $totalPurchasePrice;
                $ingredient->buy_amount = $qtyBought;
                $ingredient->buy_unit = $normBuyUnit;
                $ingredient->cost_per_unit = $newCostPerUnit;
            }

            $ingredient->save();

            $ref = 'RST-' . now()->format('Ymd-His');
            $mutation = StockMutation::create([
                'ingredient_id' => $ingredient->id,
                'type' => 'in_purchase',
                'amount' => $addedStock,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'cost' => $totalPurchasePrice > 0 ? $totalPurchasePrice : round($addedStock * (float) $ingredient->cost_per_unit, 2),
                'reference' => $ref,
                'notes' => trim((string) $notes) ?: "Restok {$qtyBought} {$normBuyUnit}",
                'user_id' => $userId,
            ]);

            $syncedProductsCount = 0;
            if ($updatePriceAndHpp && $totalPurchasePrice > 0) {
                $syncedProductsCount = $this->syncLinkedProductsHpp($ingredient);
            }

            return [
                'ingredient' => $ingredient,
                'mutation' => $mutation,
                'added_stock' => $addedStock,
                'price_changed' => $priceChanged,
                'synced_products_count' => $syncedProductsCount,
            ];
        });
    }

    /**
     * Catat Pemakaian / Kerusakan / Spoilage (Waste).
     */
    public function recordWaste(
        int $ingredientId,
        float $qtyInStockUnit,
        string $reason,
        ?int $userId = null
    ): StockMutation {
        return DB::transaction(function () use ($ingredientId, $qtyInStockUnit, $reason, $userId) {
            $ingredient = Ingredient::lockForUpdate()->findOrFail($ingredientId);
            $qty = round(max(0.01, $qtyInStockUnit), 2);

            $stockBefore = (float) $ingredient->stock;
            $stockAfter = round($stockBefore - $qty, 2);

            $ingredient->stock = $stockAfter;
            $ingredient->save();

            return StockMutation::create([
                'ingredient_id' => $ingredient->id,
                'type' => 'out_waste',
                'amount' => -$qty,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'cost' => round($qty * (float) $ingredient->cost_per_unit, 2),
                'reference' => 'WST-' . now()->format('Ymd-His'),
                'notes' => trim($reason) ?: 'Bahan rusak / terbuang',
                'user_id' => $userId,
            ]);
        });
    }

    /**
     * Simpan 1 sesi Stok Opname secara atomic untuk semua bahan yang diisi stok fisiknya.
     */
    public function recordOpnameBatch(
        array $physicalCounts,
        array $rowNotes = [],
        ?string $batchNote = null,
        ?int $userId = null
    ): array {
        return DB::transaction(function () use ($physicalCounts, $rowNotes, $batchNote, $userId) {
            $ref = 'OPN-' . now()->format('Ymd-His');
            $auditedCount = 0;
            $adjustedCount = 0;
            $totalLossValue = 0.0;
            $totalSurplusValue = 0.0;

            foreach ($physicalCounts as $ingredientId => $rawPhysical) {
                if ($rawPhysical === '' || $rawPhysical === null || !is_numeric($rawPhysical)) {
                    continue;
                }

                $ingredient = Ingredient::lockForUpdate()->find((int) $ingredientId);
                if (!$ingredient) {
                    continue;
                }

                $physical = round(max(0.0, (float) $rawPhysical), 2);
                $stockBefore = (float) $ingredient->stock;
                $diff = round($physical - $stockBefore, 2);
                $varianceCost = round(abs($diff) * (float) $ingredient->cost_per_unit, 2);

                $ingredient->stock = $physical;
                $ingredient->save();

                $itemNote = trim((string) ($rowNotes[$ingredientId] ?? ''));
                $finalNote = $itemNote !== ''
                    ? $itemNote
                    : (trim((string) $batchNote) !== '' ? trim((string) $batchNote) : ($diff == 0.0 ? 'Stok fisik sesuai sistem' : 'Penyesuaian stok opname'));

                StockMutation::create([
                    'ingredient_id' => $ingredient->id,
                    'type' => 'opname',
                    'amount' => $diff,
                    'stock_before' => $stockBefore,
                    'stock_after' => $physical,
                    'cost' => $varianceCost,
                    'reference' => $ref,
                    'notes' => $finalNote,
                    'user_id' => $userId,
                ]);

                $auditedCount++;
                if (abs($diff) > 0.001) {
                    $adjustedCount++;
                    if ($diff < 0) {
                        $totalLossValue += $varianceCost;
                    } else {
                        $totalSurplusValue += $varianceCost;
                    }
                }
            }

            return [
                'reference' => $ref,
                'audited_count' => $auditedCount,
                'adjusted_count' => $adjustedCount,
                'total_loss_value' => round($totalLossValue, 2),
                'total_surplus_value' => round($totalSurplusValue, 2),
            ];
        });
    }

    /**
     * Simpan atau perbarui Bahan Olahan / Sub-Resep (Batch Recipe).
     * Otomatis menghitung total modal 1 batch, HPP per satuan hasil jadi (yield),
     * lalu menyinkronkan HPP semua menu yang memakai bahan olahan ini.
     */
    public function savePrepIngredient(?int $prepId, array $data, array $items): Ingredient
    {
        return DB::transaction(function () use ($prepId, $data, $items) {
            $name = trim((string) ($data['name'] ?? ''));
            $category = trim((string) ($data['category'] ?? 'Makanan & Pastry')) ?: 'Makanan & Pastry';
            $unit = $this->hppService->normalizeUnit($data['unit'] ?? 'gram');
            $yieldAmount = max(0.01, (float) ($data['yield_amount'] ?? 1));
            $minStock = max(0, (float) ($data['min_stock'] ?? 0));

            if ($prepId) {
                $prep = Ingredient::findOrFail($prepId);
            } else {
                $prep = new Ingredient();
                $prep->sku = !empty($data['sku']) ? trim((string) $data['sku']) : $this->generateSku($category);
                $prep->stock = max(0, (float) ($data['stock'] ?? 0));
                $prep->is_active = true;
            }

            // Dedup & validasi item bahan mentah
            $cleanRows = [];
            $seenChildIds = [];
            $totalBatchCost = 0.0;

            foreach ($items as $item) {
                $childId = (int) ($item['child_ingredient_id'] ?? 0);
                $amount = (float) ($item['amount'] ?? 0);
                if ($childId <= 0 || $amount <= 0) {
                    continue;
                }
                if ($prep->exists && $childId === (int) $prep->id) {
                    continue; // Cegah self-reference
                }
                if (isset($seenChildIds[$childId])) {
                    continue; // Cegah duplikat bahan di 1 batch
                }

                $child = Ingredient::find($childId);
                if (!$child || $child->is_prep) {
                    continue; // Hanya bahan mentah agar 100% bebas circular loop
                }

                $rowUnit = $this->hppService->normalizeUnit($item['unit'] ?? $child->unit);
                $eval = HppUnitService::evaluate($rowUnit, $child->buy_unit);
                if ($eval['compatible']) {
                    $subtotal = round($amount * $eval['multiplier'] * ((float) $child->buy_price / max(0.01, (float) $child->buy_amount)), 2);
                } else {
                    $amountInStock = $this->convertAmountToStockUnit($amount, $rowUnit, $child->unit);
                    $subtotal = round($amountInStock * (float) $child->cost_per_unit, 2);
                }

                $seenChildIds[$childId] = true;
                $totalBatchCost += $subtotal;

                $cleanRows[] = [
                    'child_ingredient_id' => $childId,
                    'amount' => $amount,
                    'unit' => $rowUnit,
                    'cost_subtotal' => $subtotal,
                ];
            }

            $totalBatchCost = round($totalBatchCost, 2);
            $costPerUnit = round($totalBatchCost / $yieldAmount, 2);

            $prep->fill([
                'name' => $name,
                'category' => $category,
                'unit' => $unit,
                'min_stock' => $minStock,
                'is_prep' => true,
                'yield_amount' => $yieldAmount,
                'buy_price' => $totalBatchCost,
                'buy_amount' => $yieldAmount,
                'buy_unit' => $unit,
                'cost_per_unit' => $costPerUnit,
            ]);
            $prep->save();

            // Replace detail komposisi batch secara atomik
            IngredientRecipe::where('parent_ingredient_id', $prep->id)->delete();
            foreach ($cleanRows as $row) {
                IngredientRecipe::create([
                    'parent_ingredient_id' => $prep->id,
                    'child_ingredient_id' => $row['child_ingredient_id'],
                    'amount' => $row['amount'],
                    'unit' => $row['unit'],
                    'cost_subtotal' => $row['cost_subtotal'],
                ]);
            }

            // Cascade update HPP ke semua menu yang memakai bahan olahan ini
            $this->syncLinkedProductsHpp($prep);

            return $prep->fresh('recipeItems.childIngredient');
        });
    }

    /**
     * Hitung ulang modal 1 batch & HPP per satuan Bahan Olahan saat harga bahan mentahnya berubah.
     */
    public function recalculatePrepIngredient(Ingredient $prep, array &$visited = []): int
    {
        if (!$prep->is_prep || isset($visited[$prep->id])) {
            return 0;
        }
        $visited[$prep->id] = true;

        $recipeItems = IngredientRecipe::with('childIngredient')
            ->where('parent_ingredient_id', $prep->id)
            ->get();

        $totalBatchCost = 0.0;
        foreach ($recipeItems as $row) {
            $child = $row->childIngredient;
            if (!$child) {
                continue;
            }
            $eval = HppUnitService::evaluate($row->unit, $child->buy_unit);
            if ($eval['compatible']) {
                $subtotal = round(((float) $row->amount) * $eval['multiplier'] * ((float) $child->buy_price / max(0.01, (float) $child->buy_amount)), 2);
            } else {
                $amountInStock = $this->convertAmountToStockUnit((float) $row->amount, $row->unit, $child->unit);
                $subtotal = round($amountInStock * (float) $child->cost_per_unit, 2);
            }

            if ((float) $row->cost_subtotal !== $subtotal) {
                $row->update(['cost_subtotal' => $subtotal]);
            }
            $totalBatchCost += $subtotal;
        }

        $yieldAmount = max(0.01, (float) ($prep->yield_amount ?: $prep->buy_amount ?: 1));
        $totalBatchCost = round($totalBatchCost, 2);
        $costPerUnit = round($totalBatchCost / $yieldAmount, 2);

        $prep->update([
            'buy_price' => $totalBatchCost,
            'buy_amount' => $yieldAmount,
            'buy_unit' => $prep->unit,
            'cost_per_unit' => $costPerUnit,
        ]);

        return $this->syncLinkedProductsHpp($prep, $visited);
    }

    /**
     * Sinkronisasi ulang HPP semua menu (dan Bahan Olahan) yang memakai bahan baku ini.
     * Harga jual kasir (products.price) TIDAK diubah agar tidak mengganggu harga menu.
     */
    public function syncLinkedProductsHpp(Ingredient $ingredient, array &$visited = []): int
    {
        $updatedCount = 0;

        // 1. Jika bahan mentah ini dipakai di Bahan Olahan (Sub-Resep), hitung ulang Bahan Olahan-nya dulu!
        $parentPrepIds = IngredientRecipe::where('child_ingredient_id', $ingredient->id)
            ->pluck('parent_ingredient_id')
            ->unique();

        foreach ($parentPrepIds as $parentPrepId) {
            $parentPrep = Ingredient::find($parentPrepId);
            if ($parentPrep && $parentPrep->is_prep) {
                $updatedCount += $this->recalculatePrepIngredient($parentPrep, $visited);
            }
        }

        // 2. Update semua menu yang langsung memakai bahan ini
        $recipes = ProductIngredient::where('ingredient_id', $ingredient->id)->get();
        if ($recipes->isEmpty()) {
            return $updatedCount;
        }

        $affectedProductIds = [];

        foreach ($recipes as $recipe) {
            $eval = HppUnitService::evaluate($recipe->unit, $ingredient->buy_unit);
            $newBuyPrice = (float) $ingredient->buy_price;
            $newBuyAmount = max(0.01, (float) $ingredient->buy_amount);
            $newBuyUnit = $ingredient->buy_unit;

            if ($eval['compatible']) {
                $newSubtotal = round(((float) $recipe->amount) * $eval['multiplier'] * ($newBuyPrice / $newBuyAmount), 2);
            } else {
                // Fallback via cost_per_unit terhadap satuan stok
                $amountInStock = $this->convertAmountToStockUnit((float) $recipe->amount, $recipe->unit, $ingredient->unit);
                $newSubtotal = round($amountInStock * (float) $ingredient->cost_per_unit, 2);
            }

            $recipe->update([
                'name' => $ingredient->name,
                'buy_price' => $newBuyPrice,
                'buy_amount' => $newBuyAmount,
                'buy_unit' => $newBuyUnit,
                'subtotal' => $newSubtotal,
            ]);

            $affectedProductIds[$recipe->product_id] = true;
        }

        foreach (array_keys($affectedProductIds) as $productId) {
            if ($this->recalculateProductHppById((int) $productId)) {
                $updatedCount++;
            }
        }

        return $updatedCount;
    }

    /**
     * Hitung ulang HPP 1 produk dari seluruh baris resep product_ingredients tanpa mengubah harga jual.
     */
    public function recalculateProductHppById(int $productId): bool
    {
        $product = Product::with('ingredients')->find($productId);
        if (!$product) {
            return false;
        }

        $totalVariable = (float) $product->ingredients->sum('subtotal');
        $opsCost = (float) ($product->operational_cost ?? 0);
        $meta = is_array($product->ai_pricing_data) ? $product->ai_pricing_data : [];
        $kenaikan = (float) ($meta['kenaikan_persen'] ?? 0);
        $simulatedHpp = round(($totalVariable * (1 + ($kenaikan / 100))) + $opsCost, 2);

        $product->update([
            'harga_beli' => $simulatedHpp,
        ]);

        return true;
    }

    /**
     * Hubungkan 1 Master Bahan Baku ke banyak menu sekaligus (beserta takaran per porsi masing-masing)
     * dan otomatis hitung ulang HPP seluruh menu yang terdampak tanpa mengubah harga jual kasir.
     *
     * @param  int   $ingredientId
     * @param  array<int, float> $productAmounts  Map [product_id => amount_in_stock_unit]
     */
    public function syncIngredientMenuLinks(int $ingredientId, array $productAmounts): array
    {
        return DB::transaction(function () use ($ingredientId, $productAmounts) {
            $ingredient = Ingredient::lockForUpdate()->findOrFail($ingredientId);
            $stockUnit = HppUnitService::normalizeUnit($ingredient->unit);
            $buyPrice = (float) $ingredient->buy_price;
            $buyAmount = max(0.01, (float) $ingredient->buy_amount);
            $buyUnit = HppUnitService::normalizeUnit($ingredient->buy_unit);
            $eval = HppUnitService::evaluate($stockUnit, $buyUnit);

            $desiredMap = [];
            foreach ($productAmounts as $pid => $rawAmt) {
                $pidInt = (int) $pid;
                $amt = round((float) $rawAmt, 2);
                if ($pidInt > 0 && $amt > 0) {
                    $desiredMap[$pidInt] = $amt;
                }
            }

            $existingRecipes = ProductIngredient::where('ingredient_id', $ingredient->id)
                ->get()
                ->keyBy('product_id');

            $affectedProductIds = [];
            $addedCount = 0;
            $updatedCount = 0;
            $removedCount = 0;

            // 1. Hapus relasi untuk menu yang tidak lagi dicentang
            foreach ($existingRecipes as $existingProductId => $existingRecipe) {
                if (!array_key_exists($existingProductId, $desiredMap)) {
                    $existingRecipe->delete();
                    $affectedProductIds[$existingProductId] = true;
                    $removedCount++;
                }
            }

            // 2. Tambah atau perbarui takaran untuk menu yang dicentang
            foreach ($desiredMap as $productId => $amount) {
                if ($eval['compatible']) {
                    $subtotal = round($amount * $eval['multiplier'] * ($buyPrice / $buyAmount), 2);
                } else {
                    $subtotal = round($amount * (float) $ingredient->cost_per_unit, 2);
                }

                $payload = [
                    'name' => $ingredient->name,
                    'amount' => $amount,
                    'unit' => $stockUnit,
                    'buy_price' => $buyPrice,
                    'buy_amount' => $buyAmount,
                    'buy_unit' => $buyUnit,
                    'subtotal' => $subtotal,
                ];

                if ($existingRecipes->has($productId)) {
                    $existing = $existingRecipes->get($productId);
                    $changed = abs((float) $existing->amount - $amount) > 0.001
                        || $existing->unit !== $stockUnit
                        || abs((float) $existing->subtotal - $subtotal) > 0.01
                        || $existing->name !== $ingredient->name;

                    $existing->update($payload);
                    if ($changed) {
                        $affectedProductIds[$productId] = true;
                        $updatedCount++;
                    }
                } else {
                    // Cegah duplikat jika ada baris lama belum ter-link dengan nama sama
                    $unlinkedMatch = ProductIngredient::where('product_id', $productId)
                        ->whereNull('ingredient_id')
                        ->whereRaw('LOWER(name) = ?', [strtolower($ingredient->name)])
                        ->first();

                    if ($unlinkedMatch) {
                        $unlinkedMatch->update(array_merge($payload, ['ingredient_id' => $ingredient->id]));
                    } else {
                        ProductIngredient::create(array_merge($payload, [
                            'product_id' => $productId,
                            'ingredient_id' => $ingredient->id,
                        ]));
                    }

                    $affectedProductIds[$productId] = true;
                    $addedCount++;
                }
            }

            // 3. Hitung ulang HPP seluruh produk terdampak
            $recalculatedCount = 0;
            foreach (array_keys($affectedProductIds) as $pid) {
                if ($this->recalculateProductHppById((int) $pid)) {
                    $recalculatedCount++;
                }
            }

            return [
                'linked_total' => count($desiredMap),
                'added_count' => $addedCount,
                'updated_count' => $updatedCount,
                'removed_count' => $removedCount,
                'recalculated_count' => $recalculatedCount,
            ];
        });
    }

    /**
     * Deduct stock based on a completed transaction's details.
     */
    public function deductStockForTransaction(Transaction $transaction)
    {
        if ($transaction->status !== 'completed') {
            return;
        }

        // Idempotency: cegah double potong stok jika method terpanggil ulang
        $alreadyDeducted = StockMutation::where('reference', $transaction->invoice_number)
            ->where('type', 'out_sale')
            ->exists();
        if ($alreadyDeducted) {
            return;
        }

        try {
            DB::transaction(function () use ($transaction) {
                $details = $transaction->details()->with('product')->get();

                foreach ($details as $detail) {
                    if (!$detail->product_id) continue;

                    $productIngredients = ProductIngredient::where('product_id', $detail->product_id)
                        ->whereNotNull('ingredient_id')
                        ->get();

                    foreach ($productIngredients as $recipe) {
                        $ingredient = Ingredient::lockForUpdate()->find($recipe->ingredient_id);
                        if (!$ingredient) continue;

                        $rawRecipeAmount = (float) $recipe->amount * (float) $detail->quantity;
                        $totalUsedInStockUnit = $this->convertAmountToStockUnit(
                            $rawRecipeAmount,
                            $recipe->unit,
                            $ingredient->unit
                        );

                        if ($totalUsedInStockUnit <= 0) continue;

                        $productName = $detail->product?->name ?? 'Menu';

                        // Jika bahan ini adalah Bahan Olahan (Sub-Resep), potong stok bahan mentah penyusunnya secara proporsional!
                        if ($ingredient->is_prep) {
                            $yieldAmount = max(0.01, (float) ($ingredient->yield_amount ?: $ingredient->buy_amount ?: 1));
                            $batchRatio = $totalUsedInStockUnit / $yieldAmount;
                            $subItems = IngredientRecipe::where('parent_ingredient_id', $ingredient->id)->get();

                            foreach ($subItems as $sub) {
                                $child = Ingredient::lockForUpdate()->find($sub->child_ingredient_id);
                                if (!$child) continue;

                                $childUsed = $this->convertAmountToStockUnit(
                                    (float) $sub->amount * $batchRatio,
                                    $sub->unit,
                                    $child->unit
                                );
                                $childUsed = round($childUsed, 3);
                                if ($childUsed <= 0) continue;

                                $childBefore = (float) $child->stock;
                                $childAfter = round($childBefore - $childUsed, 2);
                                $child->stock = $childAfter;
                                $child->save();

                                StockMutation::create([
                                    'ingredient_id' => $child->id,
                                    'type' => 'out_sale',
                                    'amount' => -$childUsed,
                                    'stock_before' => $childBefore,
                                    'stock_after' => $childAfter,
                                    'cost' => round($childUsed * (float) $child->cost_per_unit, 2),
                                    'reference' => $transaction->invoice_number,
                                    'notes' => "Penjualan menu {$productName} (x{$detail->quantity}) via {$ingredient->name}",
                                    'user_id' => $transaction->user_id,
                                ]);
                            }
                            continue;
                        }

                        $stockBefore = (float) $ingredient->stock;
                        $stockAfter = round($stockBefore - $totalUsedInStockUnit, 2);

                        $ingredient->stock = $stockAfter;
                        $ingredient->save();

                        StockMutation::create([
                            'ingredient_id' => $ingredient->id,
                            'type' => 'out_sale',
                            'amount' => -$totalUsedInStockUnit,
                            'stock_before' => $stockBefore,
                            'stock_after' => $stockAfter,
                            'cost' => round($totalUsedInStockUnit * (float) $ingredient->cost_per_unit, 2),
                            'reference' => $transaction->invoice_number,
                            'notes' => "Penjualan menu {$productName} (x{$detail->quantity})",
                            'user_id' => $transaction->user_id,
                        ]);
                    }

                    // Potong stok dari Add-ons / Varian (misal: Beans: Aceh Gayo 15 gr pada V60/Japanese)
                    if (!empty($detail->addons) && is_array($detail->addons)) {
                        $productName = $detail->product?->name ?? 'Menu';
                        foreach ($detail->addons as $addonRow) {
                            $addonId = (int) ($addonRow['id'] ?? 0);
                            if ($addonId <= 0) continue;

                            $addonModel = \App\Models\Addon::find($addonId);
                            if (!$addonModel || !$addonModel->ingredient_id || (float) $addonModel->ingredient_amount <= 0) {
                                continue;
                            }

                            $addonIng = Ingredient::lockForUpdate()->find($addonModel->ingredient_id);
                            if (!$addonIng) continue;

                            $addonUsed = $this->convertAmountToStockUnit(
                                (float) $addonModel->ingredient_amount * (float) $detail->quantity,
                                $addonModel->ingredient_unit ?: $addonIng->unit,
                                $addonIng->unit
                            );
                            $addonUsed = round($addonUsed, 3);
                            if ($addonUsed <= 0) continue;

                            $before = (float) $addonIng->stock;
                            $after = round($before - $addonUsed, 2);
                            $addonIng->stock = $after;
                            $addonIng->save();

                            StockMutation::create([
                                'ingredient_id' => $addonIng->id,
                                'type' => 'out_sale',
                                'amount' => -$addonUsed,
                                'stock_before' => $before,
                                'stock_after' => $after,
                                'cost' => round($addonUsed * (float) $addonIng->cost_per_unit, 2),
                                'reference' => $transaction->invoice_number,
                                'notes' => "Add-on {$addonModel->name} pada {$productName} (x{$detail->quantity})",
                                'user_id' => $transaction->user_id,
                            ]);
                        }
                    }
                }
            });
        } catch (\Throwable $e) {
            Log::error('[IngredientService] Failed deducting stock for transaction ' . $transaction->invoice_number . ': ' . $e->getMessage());
        }
    }

    /**
     * Return stock for a voided/cancelled transaction.
     */
    public function returnStockForVoidTransaction(Transaction $transaction)
    {
        if ($transaction->status !== 'cancelled') {
            return;
        }

        $existingMutations = StockMutation::where('reference', $transaction->invoice_number)
            ->where('type', 'out_sale')
            ->get();

        if ($existingMutations->isEmpty()) {
            return;
        }

        $alreadyReturned = StockMutation::where('reference', $transaction->invoice_number)
            ->where('type', 'void_return')
            ->exists();

        if ($alreadyReturned) {
            return;
        }

        try {
            DB::transaction(function () use ($transaction, $existingMutations) {
                // Kembalikan persis sesuai mutasi out_sale yang tercatat pada nota ini
                // (otomatis mencakup bahan mentah, turunan Bahan Olahan, & Add-ons!)
                foreach ($existingMutations as $mut) {
                    $returnAmount = round(abs((float) $mut->amount), 3);
                    if ($returnAmount <= 0 || !$mut->ingredient_id) {
                        continue;
                    }

                    $ingredient = Ingredient::lockForUpdate()->find($mut->ingredient_id);
                    if (!$ingredient) {
                        continue;
                    }

                    $stockBefore = (float) $ingredient->stock;
                    $stockAfter = round($stockBefore + $returnAmount, 2);

                    $ingredient->stock = $stockAfter;
                    $ingredient->save();

                    StockMutation::create([
                        'ingredient_id' => $ingredient->id,
                        'type' => 'void_return',
                        'amount' => $returnAmount,
                        'stock_before' => $stockBefore,
                        'stock_after' => $stockAfter,
                        'cost' => round((float) ($mut->cost ?? ($returnAmount * (float) $ingredient->cost_per_unit)), 2),
                        'reference' => $transaction->invoice_number,
                        'notes' => 'Pembatalan: ' . ($mut->notes ?: $transaction->invoice_number),
                        'user_id' => $transaction->cancelled_by ?? $transaction->user_id,
                    ]);
                }
            });
        } catch (\Throwable $e) {
            Log::error('[IngredientService] Failed returning stock for void transaction ' . $transaction->invoice_number . ': ' . $e->getMessage());
        }
    }
}
