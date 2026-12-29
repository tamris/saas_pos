<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Addon extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'ingredient_id',
        'ingredient_qty',
        'name',
        'price',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'ingredient_qty' => 'decimal:3',
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'addon_product');
    }
}
