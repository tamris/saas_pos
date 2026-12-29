<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Addon extends Model
{
    use BelongsToTenant;
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'name',
        'price',
        'harga_beli',
        'ingredient_id',
        'ingredient_amount',
        'ingredient_unit',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'harga_beli' => 'decimal:2',
        'ingredient_amount' => 'decimal:3',
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'addon_category')->withTimestamps();
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'addon_product')->withTimestamps();
    }

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class);
    }
}
