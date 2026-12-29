<?php

namespace Database\Seeders;

use App\Actions\ProvisionNewTenantAction;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Ingredient;
use App\Models\Plan;
use App\Models\Product;
use App\Models\ProductIngredient;
use App\Models\Tenant;
use App\Models\User;
use App\Services\HppService;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;

class DemoTenantSeeder extends Seeder
{
    public function run(): void
    {
        $proPlan = Plan::query()->where('slug', 'pro')->first();

        $demos = [
            [
                'shop_name' => 'Cemara Sore',
                'slug' => 'cemara-sore',
                'owner_name' => 'Owner Cemara Sore',
                'owner_email' => 'owner@cemarasore.test',
                'owner_phone' => '081234567801',
                'cashier_email' => 'kasir@cemarasore.test',
                'password' => 'password',
                'plan_id' => $proPlan?->id,
                'status' => 'active',
                'products' => [
                    ['name' => 'Kopi Susu Cemara', 'category' => 'Espresso & Coffee', 'price' => 24000, 'beans_qty' => 18, 'milk_qty' => 150],
                    ['name' => 'Iced Americano', 'category' => 'Espresso & Coffee', 'price' => 20000, 'beans_qty' => 18, 'milk_qty' => 0],
                    ['name' => 'Matcha Latte', 'category' => 'Non-Coffee & Tea', 'price' => 26000, 'beans_qty' => 0, 'milk_qty' => 150],
                ],
            ],
            [
                'shop_name' => 'Noli Coffee & Space',
                'slug' => 'noli-coffee-space',
                'owner_name' => 'Owner Noli Coffee',
                'owner_email' => 'owner@nolicoffee.test',
                'owner_phone' => '081234567802',
                'cashier_email' => 'kasir@nolicoffee.test',
                'password' => 'password',
                'plan_id' => $proPlan?->id,
                'status' => 'active',
                'products' => [
                    ['name' => 'Americano', 'category' => 'Espresso & Coffee', 'price' => 16000, 'beans_qty' => 18, 'milk_qty' => 0],
                    ['name' => 'Berry Matcha', 'category' => 'Non-Coffee & Tea', 'price' => 22000, 'beans_qty' => 0, 'milk_qty' => 140],
                    ['name' => 'Chicken Strips', 'category' => 'Snacks & Sides', 'price' => 20000, 'beans_qty' => 0, 'milk_qty' => 0],
                ],
            ],
        ];

        $provision = app(ProvisionNewTenantAction::class);
        $context = app(TenantContext::class);
        $hppService = app(HppService::class);

        foreach ($demos as $demo) {
            if (Tenant::withTrashed()->where('slug', $demo['slug'])->exists()) {
                continue;
            }

            $result = $provision->execute([
                'shop_name' => $demo['shop_name'],
                'slug' => $demo['slug'],
                'owner_name' => $demo['owner_name'],
                'owner_email' => $demo['owner_email'],
                'owner_phone' => $demo['owner_phone'],
                'password' => $demo['password'],
                'plan_id' => $demo['plan_id'],
                'status' => $demo['status'],
            ]);

            $tenant = $result['tenant'];

            User::query()->create([
                'tenant_id' => $tenant->id,
                'name' => 'Kasir '.$demo['shop_name'],
                'email' => $demo['cashier_email'],
                'password' => $demo['password'],
                'pin' => '123456',
                'role' => 'cashier',
                'is_active' => true,
            ]);

            $context->set($tenant);

            try {
                $beans = Ingredient::query()->create([
                    'sku' => 'ING-BEANS',
                    'name' => 'Espresso House Blend',
                    'unit' => 'gr',
                    'stock' => 2000,
                    'min_stock' => 200,
                    'cost_per_unit' => 220,
                ]);

                $milk = Ingredient::query()->create([
                    'sku' => 'ING-MILK',
                    'name' => 'Fresh Milk',
                    'unit' => 'ml',
                    'stock' => 5000,
                    'min_stock' => 500,
                    'cost_per_unit' => 22,
                ]);

                $categoryMap = [];
                foreach ($demo['products'] as $item) {
                    $catName = $item['category'];
                    if (! isset($categoryMap[$catName])) {
                        $categoryMap[$catName] = Category::query()->create([
                            'name' => $catName,
                            'station' => $catName === 'Snacks & Sides' ? 'kitchen' : 'bar',
                            'is_active' => true,
                        ]);
                    }

                    $product = Product::query()->create([
                        'category_id' => $categoryMap[$catName]->id,
                        'name' => $item['name'],
                        'price' => $item['price'],
                        'is_active' => true,
                    ]);

                    if ($item['beans_qty'] > 0) {
                        ProductIngredient::query()->create([
                            'product_id' => $product->id,
                            'ingredient_id' => $beans->id,
                            'qty' => $item['beans_qty'],
                        ]);
                    }

                    if ($item['milk_qty'] > 0) {
                        ProductIngredient::query()->create([
                            'product_id' => $product->id,
                            'ingredient_id' => $milk->id,
                            'qty' => $item['milk_qty'],
                        ]);
                    }

                    $hppService->recalculateProductHpp($product);
                }

                Customer::query()->create([
                    'name' => 'Pelanggan '.$demo['shop_name'],
                    'phone' => $demo['owner_phone'],
                    'points_balance' => 10,
                ]);
            } finally {
                $context->clear();
            }
        }
    }
}
