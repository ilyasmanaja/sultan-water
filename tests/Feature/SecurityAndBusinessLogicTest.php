<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\PriceTier;
use App\Models\Product;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityAndBusinessLogicTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $kasir;
    protected Product $refillProduct;
    protected Product $newGallonProduct;
    protected PriceTier $refillTier;
    protected PriceTier $newGallonTier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Test',
            'username' => 'admin_sec',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $this->kasir = User::create([
            'name' => 'Kasir Test',
            'username' => 'kasir_sec',
            'password' => Hash::make('password123'),
            'role' => 'kasir',
        ]);

        $this->refillProduct = Product::create([
            'name' => 'Air Isi Ulang',
            'type' => 'isi_ulang',
            'is_active' => true,
        ]);

        $this->newGallonProduct = Product::create([
            'name' => 'Galon Baru + Isi',
            'type' => 'galon_baru',
            'is_active' => true,
        ]);

        $this->refillTier = PriceTier::create([
            'code' => 'letak_kedai',
            'name' => 'Letak Kedai',
            'price' => 5000,
            'applies_to' => 'isi_ulang',
            'is_active' => true,
        ]);

        $this->newGallonTier = PriceTier::create([
            'code' => 'galon_baru',
            'name' => 'Galon Baru',
            'price' => 45000,
            'applies_to' => 'galon_baru',
            'is_active' => true,
        ]);

        Inventory::create([
            'item_type' => InventoryService::ITEM_CAP,
            'quantity' => 100,
            'low_stock_threshold' => 10,
        ]);

        Inventory::create([
            'item_type' => InventoryService::ITEM_FLEET_TOTAL,
            'quantity' => 50,
            'low_stock_threshold' => 0,
        ]);
    }

    public function test_kasir_cannot_access_customer_show_or_monthly_purchases(): void
    {
        $customer = Customer::create([
            'name' => 'Pelanggan A',
            'whatsapp_number' => '081234567890',
            'address' => 'Jl. Mawar No. 1',
            'borrowed_gallons' => 0,
        ]);

        $this->actingAs($this->kasir)->get(route('customers.show', $customer))->assertForbidden();
        $this->actingAs($this->kasir)->getJson(route('customers.monthly-purchases', $customer))->assertForbidden();

        $this->actingAs($this->admin)->get(route('customers.show', $customer))->assertOk();
        $this->actingAs($this->admin)->getJson(route('customers.monthly-purchases', $customer))->assertOk();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->from(route('login'))->post(route('login'), [
                'username' => 'kasir_sec',
                'password' => 'wrong-password',
            ])->assertRedirect(route('login'));
        }

        $response = $this->from(route('login'))->post(route('login'), [
            'username' => 'kasir_sec',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_order_endpoints_reject_mismatched_product_types(): void
    {
        // Kirim galon_baru ke endpoint refill -> 422
        $this->actingAs($this->kasir)->postJson(route('pos.order.refill'), [
            'order_type' => 'ambil_sendiri',
            'payment_method' => 'tunai',
            'items' => [[
                'product_id' => $this->newGallonProduct->id,
                'price_tier_id' => $this->newGallonTier->id,
                'quantity' => 1,
                'gallon_action' => 'tidak_ada',
                'gallon_qty' => 0,
            ]],
        ])->assertStatus(422);

        // Kirim isi_ulang ke endpoint new-gallon -> 422
        $this->actingAs($this->kasir)->postJson(route('pos.order.new-gallon'), [
            'order_type' => 'ambil_sendiri',
            'payment_method' => 'tunai',
            'items' => [[
                'product_id' => $this->refillProduct->id,
                'price_tier_id' => $this->refillTier->id,
                'quantity' => 1,
                'gallon_action' => 'tidak_ada',
                'gallon_qty' => 0,
            ]],
        ])->assertStatus(422);
    }

    public function test_quick_add_during_order_reuses_existing_customer_by_whatsapp(): void
    {
        $existing = Customer::create([
            'name' => 'Pelanggan Lama',
            'whatsapp_number' => '081299998888',
            'address' => 'Jl. Melati No. 5',
            'borrowed_gallons' => 0,
        ]);

        $this->actingAs($this->kasir)->postJson(route('pos.order.refill'), [
            'order_type' => 'pesan_antar',
            'payment_method' => 'tunai',
            'new_customer' => [
                'name' => 'Pelanggan Lama Duplikat',
                'whatsapp_number' => '081299998888',
                'address' => 'Jl. Melati No. 5',
            ],
            'items' => [[
                'product_id' => $this->refillProduct->id,
                'price_tier_id' => $this->refillTier->id,
                'quantity' => 2,
                'gallon_action' => 'tukar_seimbang',
                'gallon_qty' => 2,
            ]],
        ])->assertCreated();

        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseHas('orders', ['customer_id' => $existing->id]);
    }

    public function test_delivery_complete_adjusts_fleet_total_when_new_gallon_quantity_decreases(): void
    {
        $customer = Customer::create([
            'name' => 'Pelanggan Galon Baru',
            'whatsapp_number' => '081277776666',
            'address' => 'Jl. Kenanga No. 2',
            'borrowed_gallons' => 0,
        ]);

        // Buat order pesan antar galon baru qty 3 (cap: 100->97, fleet: 50->47)
        $createRes = $this->actingAs($this->kasir)->postJson(route('pos.order.new-gallon'), [
            'order_type' => 'pesan_antar',
            'customer_id' => $customer->id,
            'payment_method' => 'tunai',
            'items' => [[
                'product_id' => $this->newGallonProduct->id,
                'price_tier_id' => $this->newGallonTier->id,
                'quantity' => 3,
                'gallon_action' => 'tidak_ada',
                'gallon_qty' => 0,
            ]],
        ])->assertCreated();

        $orderId = $createRes->json('data.order_id');
        $order = Order::findOrFail($orderId);

        $this->actingAs($this->kasir)->postJson(route('delivery.start', $order))->assertOk();

        // Pelanggan hanya jadi beli 2 galon baru -> cap & fleet masing-masing dikembalikan +1
        $this->actingAs($this->kasir)->postJson(route('delivery.complete', $order), [
            'actual_quantity' => 2,
        ])->assertOk();

        $this->assertSame(98, Inventory::where('item_type', InventoryService::ITEM_CAP)->value('quantity'));
        $this->assertSame(48, Inventory::where('item_type', InventoryService::ITEM_FLEET_TOTAL)->value('quantity'));
        $this->assertDatabaseHas('inventory_logs', [
            'order_id' => $order->id,
            'reason' => 'rollback',
            'change_amount' => 1,
        ]);
    }

    public function test_export_excel_validates_date_parameters(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.reports.export.excel', [
                'start_date' => 'not-a-date',
                'end_date' => '2026-10-01',
            ]))
            ->assertSessionHasErrors('start_date');
    }

    public function test_whatsapp_number_is_normalized_and_deduplicated_between_08_and_628(): void
    {
        $first = $this->actingAs($this->kasir)->postJson(route('customers.quick-store'), [
            'name' => 'Pak Andi',
            'whatsapp_number' => '081234567890',
            'address' => 'Jl. Sudirman No. 1',
        ])->assertCreated();

        $this->assertSame('6281234567890', $first->json('data.whatsapp_number'));

        // Input ulang dengan format 628... harus mendeteksi pelanggan yang sama
        $second = $this->actingAs($this->kasir)->postJson(route('customers.quick-store'), [
            'name' => 'Pak Andi Lagi',
            'whatsapp_number' => '6281234567890',
        ])->assertOk();

        $this->assertTrue($second->json('is_existing'));
        $this->assertDatabaseCount('customers', 1);

        // Search pakai 0812 harus tetap menemukan 6281234567890
        $this->actingAs($this->kasir)
            ->getJson(route('customers.search', ['q' => '08123456']))
            ->assertOk()
            ->assertJsonCount(1);
    }

    public function test_admin_can_edit_customer_and_kasir_is_forbidden(): void
    {
        $customer = Customer::create([
            'name' => 'Pelanggan Awal',
            'whatsapp_number' => '628111122223',
            'address' => 'Jl. Lama No. 1',
            'borrowed_gallons' => 0,
        ]);

        $this->actingAs($this->kasir)->get(route('admin.customers.edit', $customer))->assertForbidden();
        $this->actingAs($this->kasir)->put(route('admin.customers.update', $customer), [
            'name' => 'Hack',
            'whatsapp_number' => '08111122223',
        ])->assertForbidden();

        $this->actingAs($this->admin)->get(route('admin.customers.edit', $customer))->assertOk();

        $this->actingAs($this->admin)->put(route('admin.customers.update', $customer), [
            'name' => 'Pelanggan Baru',
            'whatsapp_number' => '081999888777',
            'address' => 'Jl. Baru No. 99',
        ])->assertRedirect(route('customers.show', $customer->id));

        $customer->refresh();
        $this->assertSame('Pelanggan Baru', $customer->name);
        $this->assertSame('6281999888777', $customer->whatsapp_number);
        $this->assertSame('Jl. Baru No. 99', $customer->address);
    }
}
