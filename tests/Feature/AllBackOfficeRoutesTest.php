<?php

namespace Tests\Feature;

use App\Actions\ProvisionNewTenantAction;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AllBackOfficeRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_pro_owner_backoffice_routes_return_200_ok(): void
    {
        $this->seed(PlanSeeder::class);

        $result = app(ProvisionNewTenantAction::class)->execute([
            'shop_name' => 'Kafe Audit',
            'owner_name' => 'Owner Audit',
            'owner_email' => 'audit@kafe.test',
            'password' => 'password123',
            'status' => 'active',
        ]);

        $owner = $result['owner'];

        $routes = [
            'dashboard',
            'transactions.index',
            'products.index',
            'categories.index',
            'addons.index',
            'ingredients.index',
            'hpp.index',
            'analytics.index',
            'reports.index',
            'stock-management.index',
            'shifts.index',
            'cash-flow.index',
            'users.index',
            'settings.index',
            'app.billing',
        ];

        foreach ($routes as $routeName) {
            $response = $this->actingAs($owner)->get(route($routeName));
            $response->assertOk();
        }
    }
}
