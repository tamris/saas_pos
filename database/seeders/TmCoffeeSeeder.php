<?php

namespace Database\Seeders;

use App\Actions\ProvisionNewTenantAction;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class TmCoffeeSeeder extends Seeder
{
    public function run(): void
    {
        $enterprisePlan = Plan::query()->where('slug', 'enterprise')->first();
        $email = 'trizqi711@gmail.com';
        $phone = '081391497365';

        // Jika user dengan email ini sudah ada, upgrade tenant-nya ke Enterprise unlimited
        $existingUser = User::withTrashed()->where('email', $email)->first();
        if ($existingUser) {
            if ($existingUser->trashed()) {
                $existingUser->restore();
            }

            $tenant = $existingUser->tenant_id
                ? Tenant::withTrashed()->find($existingUser->tenant_id)
                : Tenant::withTrashed()->where('slug', 'tm-coffee')->first();

            if ($tenant) {
                if ($tenant->trashed()) {
                    $tenant->restore();
                }

                $tenant->update([
                    'name' => 'TM Coffee',
                    'owner_phone' => $phone,
                    'plan_id' => $enterprisePlan?->id,
                    'status' => 'active',
                    'trial_ends_at' => null,
                ]);
            }

            $existingUser->update([
                'email_verified_at' => $existingUser->email_verified_at ?? now(),
                'is_active' => true,
                'pin' => $existingUser->pin ?: '123456',
            ]);

            return;
        }

        $existingTenant = Tenant::withTrashed()->where('slug', 'tm-coffee')->first();
        if ($existingTenant) {
            if ($existingTenant->trashed()) {
                $existingTenant->restore();
            }

            $existingTenant->update([
                'name' => 'TM Coffee',
                'owner_phone' => $phone,
                'plan_id' => $enterprisePlan?->id,
                'status' => 'active',
                'trial_ends_at' => null,
            ]);

            return;
        }

        $provision = app(ProvisionNewTenantAction::class);

        $result = $provision->execute([
            'shop_name' => 'TM Coffee',
            'slug' => 'tm-coffee',
            'owner_name' => 'Owner TM Coffee',
            'owner_email' => $email,
            'owner_phone' => $phone,
            'password' => 'password',
            'plan_id' => $enterprisePlan?->id,
            'status' => 'active',
        ]);

        /** @var Tenant $tenant */
        $tenant = $result['tenant'];
        $tenant->update([
            'plan_id' => $enterprisePlan?->id,
            'status' => 'active',
            'trial_ends_at' => null,
        ]);

        if (! empty($result['owner'])) {
            $result['owner']->update([
                'email_verified_at' => now(),
                'pin' => $result['owner']->pin ?: '123456',
            ]);
        }
    }
}
