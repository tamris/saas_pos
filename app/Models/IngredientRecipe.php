<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IngredientRecipe extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'parent_ingredient_id',
        'child_ingredient_id',
        'qty',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'decimal:3',
        ];
    }

    public function parentIngredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class, 'parent_ingredient_id');
    }

    public function childIngredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class, 'child_ingredient_id');
    }
}
