<?php

namespace App\Actions;

use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProvisionNewTenantAction
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    /**
     * @param  array{
     *     shop_name: string,
     *     slug?: string|null,
     *     owner_name: string,
     *     owner_email: string,
     *     owner_phone?: string|null,
     *     password: string,
     *     plan_id?: int|null,
     *     trial_days?: int,
     *     status?: string
     * }  $data
     * @return array{tenant: Tenant, owner: User, setting: Setting}
     */
    public function execute(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $plan = ! empty($data['plan_id'])
                ? Plan::query()->find($data['plan_id'])
                : PlatformSetting::trialPlan();

            $slug = $this->generateUniqueSlug($data['slug'] ?? $data['shop_name']);
            $trialDays = $data['trial_days'] ?? PlatformSetting::trialDays();
            $status = $data['status'] ?? 'trial';

            $tenant = Tenant::query()->create([
                'plan_id' => $plan?->id,
                'name' => $data['shop_name'],
                'slug' => $slug,
                'status' => $status,
                'trial_ends_at' => $status === 'trial' ? now()->addDays($trialDays) : null,
                'expires_at' => $status === 'active' ? now()->addMonth() : null,
                'owner_name' => $data['owner_name'],
                'owner_phone' => $data['owner_phone'] ?? null,
                'owner_email' => $data['owner_email'],
            ]);

            $owner = User::query()->create([
                'tenant_id' => $tenant->id,
                'name' => $data['owner_name'],
                'email' => $data['owner_email'],
                'password' => $data['password'],
                'role' => 'owner',
                'is_active' => true,
            ]);

            $previousTenant = $this->tenantContext->get();
            $this->tenantContext->set($tenant);

            try {
                $setting = Setting::query()->create([
                    'tenant_id' => $tenant->id,
                    'shop_name' => $data['shop_name'],
                    'shop_phone' => $data['owner_phone'] ?? null,
                    'receipt_footer' => 'Terima kasih sudah berkunjung!',
                ]);
            } finally {
                $this->tenantContext->set($previousTenant);
            }

            return [
                'tenant' => $tenant,
                'owner' => $owner,
                'setting' => $setting,
            ];
        });
    }

    private function generateUniqueSlug(string $source): string
    {
        $base = Str::slug($source) ?: 'kafe';
        $slug = $base;
        $counter = 1;

        while (Tenant::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
