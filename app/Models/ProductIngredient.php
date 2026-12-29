<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Model;

class ProductIngredient extends Model
{
    use BelongsToTenant;
    protected $fillable = [
        'tenant_id',
        'product_id',
        'ingredient_id',
        'name',
        'amount',
        'unit',
        'buy_price',
        'buy_amount',
        'buy_unit',
        'subtotal',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class)->withTrashed();
    }
}
