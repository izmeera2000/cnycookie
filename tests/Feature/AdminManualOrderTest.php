<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminManualOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_an_unpaid_cash_order_and_confirm_receipt_later(): void
    {
        config(['storefront.delivery_fee' => 8]);
        $admin = $this->admin();
        $product = $this->product();

        $this->actingAs($admin)->post(route('admin.orders.store'), [
            'customer_name' => 'Jamie Tan',
            'email' => 'jamie@example.test',
            'phone' => '+60123456789',
            'delivery_method' => 'home',
            'delivery_address' => '12 Jalan Cempaka, Kuala Lumpur',
            'payment_method' => 'cash',
            'items' => [$product->id => 3],
        ])->assertRedirect(route('admin.orders'))
            ->assertSessionHas('success', 'Cash order created. Confirm receipt before marking it paid.');

        $order = Order::query()->sole();
        $this->assertSame('cash', $order->payment_provider);
        $this->assertSame('pending', $order->status);
        $this->assertNull($order->paid_at);
        $this->assertNotNull($order->inventory_reserved_at);
        $this->assertSame('5.00', $order->discount);
        $this->assertSame('8.00', $order->delivery_fee);
        $this->assertSame('108.00', $order->total);
        $this->assertSame('10.00', $order->commission_total);
        $this->assertEquals(10, $order->items[0]['commission_amount']);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 7]);

        $this->get(route('admin.orders'))
            ->assertOk()
            ->assertSee('Payment pending')
            ->assertSee('value="paid"', false);

        $this->actingAs($admin)->patch(route('admin.orders.update', $order), ['status' => 'paid'])->assertRedirect();
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->paid_at);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Your commissions')
            ->assertSee('RM 10.00');
    }

    public function test_admin_can_create_an_unpaid_duitnow_qr_order_and_confirm_transfer_later(): void
    {
        config(['storefront.face_to_face_qr_image' => 'images/merchant-payment-qr.png']);
        $admin = $this->admin();
        $product = $this->product();

        $this->actingAs($admin)->post(route('admin.orders.store'), [
            'customer_name' => 'Jamie Tan',
            'email' => 'jamie@example.test',
            'phone' => '+60123456789',
            'delivery_method' => 'collection',
            'payment_method' => 'qr',
            'items' => [$product->id => 1],
        ])->assertRedirect(route('admin.orders'))
            ->assertSessionHas('success', 'DuitNow QR order created. Show the QR code to the customer and confirm receipt before marking it paid.');

        $order = Order::query()->sole();
        $this->assertSame('qr', $order->payment_provider);
        $this->assertNull($order->chip_purchase_id);
        $this->assertNull($order->checkout_url);
        $this->assertSame('pending', $order->status);
        $this->assertNull($order->paid_at);

        $this->get(route('admin.orders'))
            ->assertOk()
            ->assertSee('DuitNow QR order created')
            ->assertSee('images/merchant-payment-qr.png')
            ->assertSee('Confirm the transfer in your DuitNow account before marking the order paid.');

        $this->actingAs($admin)->patch(route('admin.orders.update', $order), ['status' => 'paid'])->assertRedirect();
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->paid_at);
    }

    public function test_duitnow_qr_orders_require_a_merchant_qr_image(): void
    {
        config(['storefront.face_to_face_qr_image' => '']);
        $admin = $this->admin();
        $product = $this->product();

        $this->actingAs($admin)->from(route('admin.orders'))->post(route('admin.orders.store'), [
            'customer_name' => 'Jamie Tan',
            'email' => 'jamie@example.test',
            'phone' => '+60123456789',
            'delivery_method' => 'collection',
            'payment_method' => 'qr',
            'items' => [$product->id => 1],
        ])->assertRedirect(route('admin.orders'))
            ->assertSessionHasErrors('payment_method');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 10]);
    }

    public function test_chip_storefront_orders_cannot_be_manually_marked_paid(): void
    {
        $admin = $this->admin();
        $order = Order::create([
            'order_number' => 'CC27-CHIP1234',
            'customer_name' => 'Jamie Tan',
            'email' => 'jamie@example.test',
            'phone' => '+60123456789',
            'delivery_method' => 'collection',
            'items' => [['product_id' => 1, 'name' => 'Pineapple Tarts', 'price' => 35, 'quantity' => 1]],
            'subtotal' => 35,
            'discount' => 0,
            'delivery_fee' => 0,
            'total' => 35,
            'status' => 'pending',
            'payment_provider' => 'chip',
            'chip_purchase_id' => 'chip-purchase-f2f-test',
            'inventory_reserved_at' => now(),
        ]);

        $this->actingAs($admin)->patch(route('admin.orders.update', $order), ['status' => 'paid'])
            ->assertSessionHasErrors('status');

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertNull($order->fresh()->paid_at);
    }

    public function test_manual_orders_cannot_be_created_without_sufficient_stock(): void
    {
        $admin = $this->admin();
        $product = $this->product();

        $this->actingAs($admin)->from(route('admin.orders'))->post(route('admin.orders.store'), [
            'customer_name' => 'Jamie Tan',
            'email' => 'jamie@example.test',
            'phone' => '+60123456789',
            'delivery_method' => 'collection',
            'payment_method' => 'cash',
            'items' => [$product->id => 11],
        ])->assertRedirect(route('admin.orders'))
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 10]);
    }

    public function test_non_admin_users_cannot_create_manual_orders(): void
    {
        $product = $this->product();

        $this->actingAs(User::factory()->create())
            ->post(route('admin.orders.store'), [
                'customer_name' => 'Jamie Tan',
                'email' => 'jamie@example.test',
                'phone' => '+60123456789',
                'delivery_method' => 'collection',
                'payment_method' => 'cash',
                'items' => [$product->id => 1],
            ])->assertForbidden();

        $this->assertDatabaseCount('orders', 0);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('admin', 'web'));

        return $user;
    }

    private function product(): Product
    {
        return Product::create([
            'name' => 'Pineapple Tarts',
            'slug' => 'pineapple-tarts',
            'category' => 'Traditional',
            'description' => 'Buttery pineapple cookies.',
            'price' => 35,
            'commission_rate' => 10,
            'image_url' => 'https://example.test/tarts.jpg',
            'stock' => 10,
            'is_featured' => true,
            'is_active' => true,
        ]);
    }
}
