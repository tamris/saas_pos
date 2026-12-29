<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\ProductIngredient;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\Transaction;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\HppService;
use App\Services\ShiftService;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosInventorySelfOrderTest extends TestCase
{
    use RefreshDatabase;

    private function createTenantWithOwner(string $name, string $slug, string $email): array
    {
        $tenant = Tenant::query()->create([
            'name' => $name,
            'slug' => $slug,
            'status' => 'active',
            'owner_name' => $name.' Owner',
            'owner_email' => $email,
        ]);

        $owner = User::factory()->create([
            'tenant_id' => $tenant->id,
            'email' => $email,
            'role' => 'owner',
        ]);

        return [$tenant, $owner];
    }

    public function test_pos_checkout_calculates_hpp_deducts_stock_earns_loyalty_and_closes_shift(): void
    {
        [$tenant, $owner] = $this->createTenantWithOwner('Kopi Satu', 'kopi-satu', 'satu@test.com');
        $context = app(TenantContext::class);
        $context->set($tenant);

        Setting::query()->create([
            'shop_name' => 'Kopi Satu',
            'tax_enabled' => true,
            'tax_rate' => 10,
            'takeaway_fee' => 2000,
            'hpp_overhead_percent' => 10,
        ]);

        $category = Category::query()->create(['name' => 'Coffee', 'station' => 'bar']);
        $beans = Ingredient::query()->create(['name' => 'Espresso Beans', 'unit' => 'gr', 'stock' => 1000, 'cost_per_unit' => 200]);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Americano',
            'price' => 25000,
        ]);

        ProductIngredient::query()->create([
            'product_id' => $product->id,
            'ingredient_id' => $beans->id,
            'qty' => 18,
        ]);

        // HPP = 18 * 200 = 3600 + 10% overhead (360) = 3960
        $hpp = app(HppService::class)->recalculateProductHpp($product);
        $this->assertEquals(3960.0, $hpp);

        $customer = Customer::query()->create(['name' => 'Andi', 'phone' => '0811111111']);
        $shiftService = app(ShiftService::class);
        $shift = $shiftService->openShift($owner->id, 100000);
        $shiftService->recordMovement($shift, $owner->id, 'out', 15000, 'Beli es batu');

        $transaction = app(CheckoutService::class)->checkout(
            items: [['product_id' => $product->id, 'qty' => 2]],
            meta: [
                'cashier_shift_id' => $shift->id,
                'user_id' => $owner->id,
                'customer_id' => $customer->id,
                'order_type' => 'takeaway',
                'payment_method' => 'cash',
                'payment_status' => 'paid',
            ],
        );

        // Subtotal = 50000, Tax 10% = 5000, Takeaway = 2000 => Total = 57000
        $this->assertEquals(57000.0, (float) $transaction->total_amount);

        // Stock deducted: 1000 - (18 * 2) = 964
        $this->assertEquals(964.0, (float) $beans->refresh()->stock);

        // Loyalty earned: floor(57000 / 10000) = 5 points
        $this->assertSame(5, $customer->refresh()->points_balance);

        // Close shift: 100000 + 57000 - 15000 = 142000
        $closedShift = $shiftService->closeShift($shift->refresh(), 142000);
        $this->assertEquals(142000.0, (float) $closedShift->expected_cash);
        $this->assertEquals(0.0, (float) $closedShift->difference);

        $context->clear();
    }

    public function test_operational_models_are_strictly_isolated_between_tenants(): void
    {
        [$tenantA] = $this->createTenantWithOwner('Kafe A', 'kafe-a', 'a@test.com');
        [$tenantB] = $this->createTenantWithOwner('Kafe B', 'kafe-b', 'b@test.com');
        $context = app(TenantContext::class);

        $context->set($tenantA);
        $productA = Product::query()->create(['name' => 'Latte A', 'price' => 30000]);
        $customerA = Customer::query()->create(['name' => 'Cust A', 'phone' => '08120001']);

        $context->set($tenantB);
        $productB = Product::query()->create(['name' => 'Latte B', 'price' => 32000]);
        $customerB = Customer::query()->create(['name' => 'Cust B', 'phone' => '08120001']); // same phone allowed in different tenant

        $this->assertNull(Product::query()->find($productA->id));
        $this->assertNull(Customer::query()->find($customerA->id));
        $this->assertSame($productB->id, Product::query()->first()->id);
        $this->assertSame($customerB->id, Customer::query()->first()->id);

        $context->clear();
    }

    public function test_self_order_page_and_midtrans_webhook_are_scoped_per_tenant(): void
    {
        [$tenantA] = $this->createTenantWithOwner('Kafe SelfOrder', 'kafe-selforder', 'so@test.com');
        $context = app(TenantContext::class);
        $context->set($tenantA);

        Setting::query()->create([
            'shop_name' => 'Kafe SelfOrder',
            'is_online_order_active' => true,
            'midtrans_server_key' => 'SB-Mid-server-secret-A',
        ]);

        $cat = Category::query()->create(['name' => 'Signature', 'station' => 'bar']);
        $prod = Product::query()->create(['category_id' => $cat->id, 'name' => 'Kopi Susu', 'price' => 22000]);

        $transaction = app(CheckoutService::class)->checkout(
            items: [['product_id' => $prod->id, 'qty' => 1]],
            meta: ['order_source' => 'self_order', 'payment_method' => 'midtrans', 'payment_status' => 'pending'],
        );

        $context->clear();

        // Public self-order page
        $this->get(route('self-order.menu', ['tenant' => 'kafe-selforder']))
            ->assertOk()
            ->assertSee('Kafe SelfOrder')
            ->assertSee('Kopi Susu');

        // Invalid signature must be rejected (403)
        $this->postJson(route('api.webhooks.midtrans', ['tenant' => 'kafe-selforder']), [
            'order_id' => $transaction->invoice_number,
            'status_code' => '200',
            'gross_amount' => '22000.00',
            'signature_key' => 'invalid-sig',
            'transaction_status' => 'settlement',
        ])->assertForbidden();

        // Valid signature using Tenant A's encrypted server key settles the transaction
        $validSig = hash('sha512', $transaction->invoice_number.'200'.'22000.00'.'SB-Mid-server-secret-A');

        $this->postJson(route('api.webhooks.midtrans', ['tenant' => 'kafe-selforder']), [
            'order_id' => $transaction->invoice_number,
            'status_code' => '200',
            'gross_amount' => '22000.00',
            'signature_key' => $validSig,
            'transaction_status' => 'settlement',
        ])->assertOk();

        $this->assertSame('paid', Transaction::withoutGlobalScopes()->find($transaction->id)->payment_status);
    }
}
