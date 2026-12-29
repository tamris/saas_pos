<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class IngredientRecipe extends Model
{
    use BelongsToTenant;
    protected $fillable = [
        'tenant_id',
        'parent_ingredient_id',
        'child_ingredient_id',
        'amount',
        'unit',
        'cost_subtotal',
    ];

    protected $casts = [
        'amount' => 'decimal:3',
        'cost_subtotal' => 'decimal:2',
    ];

    public function parentIngredient()
    {
        return $this->belongsTo(Ingredient::class, 'parent_ingredient_id');
    }

    public function childIngredient()
    {
        return $this->belongsTo(Ingredient::class, 'child_ingredient_id');
    }
}
