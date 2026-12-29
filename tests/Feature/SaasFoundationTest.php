<?php

namespace Tests\Feature;

use App\Livewire\SuperAdmin\TenantManager;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SaasFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_displays_active_plans(): void
    {
        $this->seed(PlanSeeder::class);

        $response = $this->get(route('landing'));

        $response->assertOk();
        $response->assertSee('Tak Kasirin POS');
        $response->assertSee('Starter');
        $response->assertSee('Pro');
        $response->assertSee('Enterprise');
    }

    public function test_tenant_can_register_and_access_app_dashboard(): void
    {
        $this->seed(PlanSeeder::class);
        $proPlan = Plan::query()->where('slug', 'pro')->firstOrFail();

        $response = $this->post(route('register.store'), [
            'shop_name' => 'Kopi Senja',
            'owner_name' => 'Budi',
            'owner_email' => 'budi@kopisenja.test',
            'owner_phone' => '08123456789',
            'plan_id' => $proPlan->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('app.dashboard'));

        $tenant = Tenant::query()->where('slug', 'kopi-senja')->first();
        $this->assertNotNull($tenant);
        $this->assertSame('trial', $tenant->status);
        $this->assertNotNull(Setting::withoutGlobalScopes()->where('tenant_id', $tenant->id)->first());

        $this->get(route('app.pos'))
            ->assertOk()
            ->assertSee('Kopi Senja');
    }

    public function test_suspended_tenant_is_blocked_from_app_dashboard(): void
    {
        $tenant = Tenant::query()->create([
            'name' => 'Kopi Suspend',
            'slug' => 'kopi-suspend',
            'status' => 'suspended',
            'owner_name' => 'Owner',
            'owner_email' => 'suspend@example.com',
        ]);

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'owner',
        ]);

        $this->actingAs($user)
            ->get(route('app.dashboard'))
            ->assertForbidden();
    }

    public function test_only_super_admin_can_access_admin_panel_and_provision_tenants(): void
    {
        $this->seed(PlanSeeder::class);
        $proPlan = Plan::query()->where('slug', 'pro')->firstOrFail();

        $tenant = Tenant::query()->create([
            'name' => 'Kopi Biasa',
            'slug' => 'kopi-biasa',
            'status' => 'active',
            'owner_name' => 'Owner Biasa',
            'owner_email' => 'biasa@example.com',
        ]);

        $tenantUser = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'owner',
        ]);

        $this->actingAs($tenantUser)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $superAdmin = User::factory()->create([
            'tenant_id' => null,
            'role' => 'super_admin',
        ]);

        $this->actingAs($superAdmin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Kelola Tenant');

        Livewire::actingAs($superAdmin)
            ->test(TenantManager::class)
            ->set('shop_name', 'Kopi Baru Admin')
            ->set('owner_name', 'Siti')
            ->set('owner_email', 'siti@kopibaru.test')
            ->set('password', 'password123')
            ->set('plan_id', $proPlan->id)
            ->set('status', 'active')
            ->call('createTenant')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('tenants', [
            'slug' => 'kopi-baru-admin',
            'status' => 'active',
        ]);
    }
}
