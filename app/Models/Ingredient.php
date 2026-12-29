<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ingredient extends Model
{
    use BelongsToTenant;
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'name',
        'category',
        'sku',
        'stock',
        'unit',
        'min_stock',
        'cost_per_unit',
        'buy_price',
        'buy_amount',
        'buy_unit',
        'is_active',
        'is_prep',
        'yield_amount',
    ];

    protected $casts = [
        'stock' => 'decimal:2',
        'min_stock' => 'decimal:2',
        'cost_per_unit' => 'decimal:2',
        'buy_price' => 'decimal:2',
        'buy_amount' => 'decimal:2',
        'is_active' => 'boolean',
        'is_prep' => 'boolean',
        'yield_amount' => 'decimal:2',
    ];

    public function mutations()
    {
        return $this->hasMany(StockMutation::class);
    }

    public function productIngredients()
    {
        return $this->hasMany(ProductIngredient::class);
    }

    public function recipeItems()
    {
        return $this->hasMany(IngredientRecipe::class, 'parent_ingredient_id');
    }

    public function usedInPrepRecipes()
    {
        return $this->hasMany(IngredientRecipe::class, 'child_ingredient_id');
    }

    public function getStatusStockAttribute()
    {
        if ($this->stock <= 0) {
            return 'empty';
        }

        if ($this->stock <= $this->min_stock) {
            return 'warning';
        }

        return 'safe';
    }
}
