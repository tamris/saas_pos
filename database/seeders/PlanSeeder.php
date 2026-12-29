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
                'price_monthly' => 99000,
                'price_yearly' => 990000,
                'max_users' => 3,
                'max_products' => 100,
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
                'price_monthly' => 199000,
                'price_yearly' => 1990000,
                'max_users' => 15,
                'max_products' => null,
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
                'price_monthly' => 399000,
                'price_yearly' => 3990000,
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
