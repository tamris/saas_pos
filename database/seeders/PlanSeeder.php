<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Starter',
                'slug' => 'starter',
                'price_monthly' => 49000,
                'price_yearly' => 490000,
                'max_users' => 2,
                'max_products' => 35,
                'features' => [
                    'pos' => true,
                    'inventory_hpp' => false,
                    'self_order' => false,
                    'loyalty' => false,
                    'telegram' => false,
                    'multi_outlet' => false,
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Pro',
                'slug' => 'pro',
                'price_monthly' => 149000,
                'price_yearly' => 1490000,
                'max_users' => 10,
                'max_products' => 150,
                'features' => [
                    'pos' => true,
                    'inventory_hpp' => true,
                    'self_order' => true,
                    'loyalty' => true,
                    'telegram' => true,
                    'multi_outlet' => false,
                ],
                'is_active' => true,
            ],
            [
                'name' => 'Enterprise',
                'slug' => 'enterprise',
                'price_monthly' => 299000,
                'price_yearly' => 2990000,
                'max_users' => 100,
                'max_products' => null,
                'features' => [
                    'pos' => true,
                    'inventory_hpp' => true,
                    'self_order' => true,
                    'loyalty' => true,
                    'telegram' => true,
                    'multi_outlet' => true,
                ],
                'is_active' => true,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::query()->updateOrCreate(
                ['slug' => $plan['slug']],
                $plan
            );
        }
    }
}
