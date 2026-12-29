<?php

namespace App\Services;

use App\Models\Addon;
use App\Models\Ingredient;
use App\Models\StockMutation;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    public function adjustStock(
        Ingredient $ingredient,
        float $qtyDelta,
        string $type = 'adjustment',
        ?int $userId = null,
        ?string $notes = null,
        ?string $referenceType = null,
        ?int $referenceId = null,
    ): StockMutation {
        return DB::transaction(function () use ($ingredient, $qtyDelta, $type, $userId, $notes, $referenceType, $referenceId): StockMutation {
            $locked = Ingredient::query()->lockForUpdate()->findOrFail($ingredient->id);
            $before = (float) $locked->stock;
            $after = round($before + $qtyDelta, 3);

            $locked->update(['stock' => $after]);

            return StockMutation::query()->create([
                'ingredient_id' => $locked->id,
                'user_id' => $userId,
                'type' => $type,
                'qty' => abs($qtyDelta),
                'stock_before' => $before,
                'stock_after' => $after,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'notes' => $notes,
            ]);
        });
    }

    /**
     * Deduct ingredient stocks for all items and addons in a paid transaction.
     */
    public function deductForTransaction(Transaction $transaction, ?int $userId = null): void
    {
        $transaction->load('details.product.productIngredients.ingredient');

        foreach ($transaction->details as $detail) {
            $product = $detail->product;

            if ($product) {
                foreach ($product->productIngredients as $recipe) {
                    if (! $recipe->ingredient) {
                        continue;
                    }

                    $deductQty = (float) $recipe->qty * $detail->qty;

                    $this->adjustStock(
                        ingredient: $recipe->ingredient,
                        qtyDelta: -$deductQty,
                        type: 'sale',
                        userId: $userId,
                        notes: "Penjualan {$transaction->invoice_number} ({$detail->product_name} x{$detail->qty})",
                        referenceType: Transaction::class,
                        referenceId: $transaction->id,
                    );
                }
            }

            foreach (($detail->addons_json ?? []) as $addonItem) {
                if (empty($addonItem['id'])) {
                    continue;
                }

                $addon = Addon::query()->with('ingredient')->find($addonItem['id']);
                if (! $addon || ! $addon->ingredient || ! $addon->ingredient_qty) {
                    continue;
                }

                $deductQty = (float) $addon->ingredient_qty * $detail->qty;

                $this->adjustStock(
                    ingredient: $addon->ingredient,
                    qtyDelta: -$deductQty,
                    type: 'sale',
                    userId: $userId,
                    notes: "Addon {$addon->name} ({$transaction->invoice_number})",
                    referenceType: Transaction::class,
                    referenceId: $transaction->id,
                );
            }
        }
    }

    /**
     * Produce a prep ingredient from its child ingredients.
     */
    public function producePrep(Ingredient $prepIngredient, float $batchQty, ?int $userId = null): void
    {
        DB::transaction(function () use ($prepIngredient, $batchQty, $userId): void {
            $prepIngredient->load('prepRecipes.childIngredient');

            foreach ($prepIngredient->prepRecipes as $recipe) {
                if (! $recipe->childIngredient) {
                    continue;
                }

                $this->adjustStock(
                    ingredient: $recipe->childIngredient,
                    qtyDelta: -((float) $recipe->qty * $batchQty),
                    type: 'prep',
                    userId: $userId,
                    notes: "Bahan prep {$prepIngredient->name} (x{$batchQty})",
                    referenceType: Ingredient::class,
                    referenceId: $prepIngredient->id,
                );
            }

            $this->adjustStock(
                ingredient: $prepIngredient,
                qtyDelta: $batchQty,
                type: 'prep',
                userId: $userId,
                notes: "Hasil produksi prep (x{$batchQty})",
                referenceType: Ingredient::class,
                referenceId: $prepIngredient->id,
            );
        });
    }
}
