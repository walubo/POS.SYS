<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class POSCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Setup Roles
        Role::create(['name' => 'admin']);
        Role::create(['name' => 'cashier']);
    }

    public function test_cashier_can_complete_sale_and_stock_is_deducted()
    {
        $cashierRole = Role::where('name', 'cashier')->first();
        $cashier = User::factory()->create(['role_id' => $cashierRole->id]);

        $product = Product::create([
            'name' => 'Test Product',
            'sku' => 'TP001',
            'price' => 10.00,
            'stock' => 20,
        ]);

        $response = $this->actingAs($cashier)->postJson(route('cashier.pos.store'), [
            'items' => [
                ['id' => $product->id, 'quantity' => 5]
            ],
            'payment_amount' => 100.00,
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        // Verify stock deduction
        $this->assertEquals(15, $product->fresh()->stock);

        // Verify Sale record
        $this->assertDatabaseHas('sales', [
            'user_id' => $cashier->id,
            'total_amount' => 50.00,
            'payment_amount' => 100.00,
            'change_amount' => 50.00,
        ]);

        // Verify SaleItem record
        $this->assertDatabaseHas('sale_items', [
            'product_id' => $product->id,
            'quantity' => 5,
            'unit_price' => 10.00,
            'total_price' => 50.00,
        ]);
    }

    public function test_sale_fails_with_insufficient_stock()
    {
        $cashierRole = Role::where('name', 'cashier')->first();
        $cashier = User::factory()->create(['role_id' => $cashierRole->id]);

        $product = Product::create([
            'name' => 'Test Product',
            'sku' => 'TP001',
            'price' => 10.00,
            'stock' => 3,
        ]);

        $response = $this->actingAs($cashier)->postJson(route('cashier.pos.store'), [
            'items' => [
                ['id' => $product->id, 'quantity' => 5]
            ],
            'payment_amount' => 100.00,
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false, 'message' => 'Insufficient stock for Test Product']);

        // Verify stock not changed
        $this->assertEquals(3, $product->fresh()->stock);
    }

    public function test_admin_cannot_access_pos()
    {
        $adminRole = Role::where('name', 'admin')->first();
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        $response = $this->actingAs($admin)->get(route('cashier.pos.index'));

        $response->assertStatus(403);
    }
}
