<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use BelongsToTenant;
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'category_id',
        'name',
        'sku',
        'description',
        'price',
        'barcode',
        'harga_beli',
        'operational_cost',
        'ai_pricing_data',
        'is_active',
        'image'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'price' => 'decimal:2',
        'harga_beli' => 'decimal:2',
        'operational_cost' => 'decimal:2',
        'ai_pricing_data' => 'array',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function transactionDetails()
    {
        return $this->hasMany(TransactionDetail::class);
    }

    public function productIngredients()
    {
        return $this->hasMany(ProductIngredient::class);
    }

    public function ingredients()
    {
        return $this->hasMany(ProductIngredient::class);
    }

    public function directAddons()
    {
        return $this->belongsToMany(Addon::class, 'addon_product')->withTimestamps();
    }

    public function getAvailableAddonsAttribute()
    {
        // 1. Add-ons yang ditautkan khusus ke menu ini (misal: Beans khusus V60 & Japanese)
        $direct = $this->directAddons()->where('addons.is_active', true)->get();

        // 2. Add-ons kategori yang TIDAK dibatasi ke menu spesifik tertentu
        $categoryAddons = $this->category
            ? $this->category->addons()
                ->where('addons.is_active', true)
                ->whereDoesntHave('products')
                ->get()
            : collect();

        return $direct->merge($categoryAddons)->unique('id')->values();
    }
}
