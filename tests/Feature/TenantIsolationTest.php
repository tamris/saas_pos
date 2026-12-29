<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Setting;
use App\Models\Tenant;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_scope_isolates_records_between_tenants(): void
    {
        $tenantA = Tenant::query()->create([
            'name' => 'Kopi Alpha',
            'slug' => 'kopi-alpha',
            'status' => 'active',
            'owner_name' => 'Alpha Owner',
            'owner_email' => 'alpha@example.com',
        ]);

        $tenantB = Tenant::query()->create([
            'name' => 'Kopi Beta',
            'slug' => 'kopi-beta',
            'status' => 'active',
            'owner_name' => 'Beta Owner',
            'owner_email' => 'beta@example.com',
        ]);

        $context = app(TenantContext::class);

        $context->set($tenantA);
        $settingA = Setting::query()->create([
            'shop_name' => 'Kopi Alpha',
            'midtrans_server_key' => 'SB-Mid-server-alpha',
        ]);

        $context->set($tenantB);
        $settingB = Setting::query()->create([
            'shop_name' => 'Kopi Beta',
            'midtrans_server_key' => 'SB-Mid-server-beta',
        ]);

        // Assert auto-filled tenant_id
        $this->assertSame($tenantA->id, $settingA->tenant_id);
        $this->assertSame($tenantB->id, $settingB->tenant_id);

        // When Tenant A is active, Tenant B's records must not be visible
        $context->set($tenantA);
        $this->assertCount(1, Setting::query()->get());
        $this->assertNull(Setting::query()->find($settingB->id));
        $this->assertSame('Kopi Alpha', Setting::query()->first()->shop_name);

        // When Tenant B is active, Tenant A's records must not be visible
        $context->set($tenantB);
        $this->assertCount(1, Setting::query()->get());
        $this->assertNull(Setting::query()->find($settingA->id));
        $this->assertSame('Kopi Beta', Setting::query()->first()->shop_name);

        $context->clear();
    }

    public function test_tenant_active_status_and_feature_gating(): void
    {
        $proPlan = Plan::query()->create([
            'name' => 'Pro',
            'slug' => 'pro',
            'price_monthly' => 199000,
            'max_users' => 15,
            'features' => [
                'inventory_hpp' => true,
                'self_order' => true,
                'multi_outlet' => false,
            ],
        ]);

        $activeTenant = Tenant::query()->create([
            'plan_id' => $proPlan->id,
            'name' => 'Kopi Aktif',
            'slug' => 'kopi-aktif',
            'status' => 'active',
            'expires_at' => now()->addMonth(),
            'owner_name' => 'Owner Aktif',
            'owner_email' => 'aktif@example.com',
        ]);

        $expiredTenant = Tenant::query()->create([
            'plan_id' => $proPlan->id,
            'name' => 'Kopi Expired',
            'slug' => 'kopi-expired',
            'status' => 'active',
            'expires_at' => now()->subDay(),
            'owner_name' => 'Owner Expired',
            'owner_email' => 'expired@example.com',
        ]);

        $this->assertTrue($activeTenant->isActive());
        $this->assertFalse($expiredTenant->isActive());
        $this->assertTrue($activeTenant->hasFeature('inventory_hpp'));
        $this->assertFalse($activeTenant->hasFeature('multi_outlet'));
    }
}
