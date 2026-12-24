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
        ])->assertRedirect(route('admin.orders.create'))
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

        $this->get(route('admin.orders.create'))
            ->assertOk()
            ->assertSee('Order '.$order->order_number.' created')
            ->assertSee('manual-order-product-grid', false)
            ->assertSee('data-quantity-input', false)
            ->assertSee('manual-order-submit-row', false);

        $this->get(route('admin.orders'))
            ->assertOk()
            ->assertSee('Pending payment')
            ->assertSee('value="paid"', false)
            ->assertSee('data-bs-target="#orderDetailsModal'.$order->id.'"', false)
            ->assertSee('id="orderDetailsModal'.$order->id.'"', false)
            ->assertSee('class="status-pill status-pending status-modal-trigger"', false)
            ->assertSee('class="order-detail-status-form"', false)
            ->assertSee('id="order-status-'.$order->id.'"', false)
            ->assertDontSee('id="updateOrderStatusForm'.$order->id.'"', false);

        $this->actingAs($admin)->patch(route('admin.orders.update', $order), ['status' => 'paid'])->assertRedirect();
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->paid_at);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Your commissions')
            ->assertSee('RM 10.00');
    }

    public function test_admin_manual_order_uses_fixed_commission_per_unit(): void
    {
        $admin = $this->admin();
        $product = $this->product([
            'commission_rate' => 2,
            'commission_type' => 'fixed',
        ]);

        $this->actingAs($admin)->post(route('admin.orders.store'), [
            'customer_name' => 'Jamie Tan',
            'email' => 'jamie@example.test',
            'phone' => '+60123456789',
            'delivery_method' => 'collection',
            'payment_method' => 'cash',
            'items' => [$product->id => 3],
        ])->assertRedirect(route('admin.orders.create'));

        $order = Order::query()->sole();
        $this->assertSame('6.00', $order->commission_total);
        $this->assertSame('fixed', $order->items[0]['commission_type']);
        $this->assertEquals(6.0, $order->items[0]['commission_amount']);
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
        ])->assertRedirect(route('admin.orders.create'))
            ->assertSessionHas('success', 'DuitNow QR order created. Show the QR code to the customer and confirm receipt before marking it paid.');

        $order = Order::query()->sole();
        $this->assertSame('qr', $order->payment_provider);
        $this->assertNull($order->chip_purchase_id);
        $this->assertNull($order->checkout_url);
        $this->assertSame('pending', $order->status);
        $this->assertNull($order->paid_at);

        $this->get(route('admin.orders.create'))
            ->assertOk()
            ->assertSee('DuitNow QR order created')
            ->assertSee('images/merchant-payment-qr.png')
            ->assertSee('Confirm the transfer in your DuitNow account before marking the order paid.');

        $this->get(route('admin.orders'))
            ->assertOk()
            ->assertSee('DuitNow QR')
            ->assertSee('images/merchant-payment-qr.png');

        $this->actingAs($admin)->patch(route('admin.orders.update', $order), ['status' => 'paid'])->assertRedirect();
        $this->assertSame('paid', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->paid_at);
    }

    public function test_duitnow_qr_orders_require_a_merchant_qr_image(): void
    {
        config(['storefront.face_to_face_qr_image' => '']);
        $admin = $this->admin();
        $product = $this->product();

        $this->actingAs($admin)->from(route('admin.orders.create'))->post(route('admin.orders.store'), [
            'customer_name' => 'Jamie Tan',
            'email' => 'jamie@example.test',
            'phone' => '+60123456789',
            'delivery_method' => 'collection',
            'payment_method' => 'qr',
            'items' => [$product->id => 1],
        ])->assertRedirect(route('admin.orders.create'))
            ->assertSessionHasErrors('payment_method');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 10]);
    }

    public function test_admin_can_mark_duitnow_online_order_paid(): void
    {
        $admin = $this->admin();
        $order = $this->order('CC27-ONLINE1001', 'pending', 'duitnow_online');

        $this->actingAs($admin)
            ->patch(route('admin.orders.update', $order), ['status' => 'paid'])
            ->assertRedirect();

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->paid_at);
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

        $this->actingAs($admin)->from(route('admin.orders.create'))->post(route('admin.orders.store'), [
            'customer_name' => 'Jamie Tan',
            'email' => 'jamie@example.test',
            'phone' => '+60123456789',
            'delivery_method' => 'collection',
            'payment_method' => 'cash',
            'items' => [$product->id => 11],
        ])->assertRedirect(route('admin.orders.create'))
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

    public function test_admin_order_pages_filter_orders_by_status_and_keep_creation_separate(): void
    {
        $admin = $this->admin();
        $pending = $this->order('CC27-PENDING', 'pending');
        $paid = $this->order('CC27-PAID', 'paid');
        $seller = $this->admin();
        $pending->update(['customer_name' => 'Mei Lin']);
        $paid->update(['customer_name' => 'Aisha Rahman']);
        $pending->update(['seller_id' => $seller->id]);
        $pending->forceFill(['created_at' => '2026-12-20 10:00:00'])->save();
        $paid->forceFill(['created_at' => '2026-12-21 10:00:00'])->save();

        $this->actingAs($admin)->get(route('admin.orders', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('data-bs-target="#orderFilterModal"', false)
            ->assertSee('name="customer_name"', false)
            ->assertSee('name="date"', false)
            ->assertSee('name="seller_id"', false)
            ->assertSee('CC27-PENDING')
            ->assertDontSee('CC27-PAID');

        $this->get(route('admin.orders', ['status' => 'paid']))
            ->assertOk()
            ->assertSee('CC27-PAID')
            ->assertDontSee('CC27-PENDING');

        $this->get(route('admin.orders', ['status' => 'unknown']))->assertSessionHasErrors('status');
        $this->get(route('admin.orders', ['date' => 'not-a-date']))->assertSessionHasErrors('date');
        $this->get(route('admin.orders', ['seller_id' => 999999]))->assertSessionHasErrors('seller_id');

        $this->get(route('admin.orders', ['customer_name' => 'Mei']))
            ->assertOk()
            ->assertSee('CC27-PENDING')
            ->assertDontSee('CC27-PAID');

        $this->get(route('admin.orders', ['date' => '2026-12-21']))
            ->assertOk()
            ->assertSee('CC27-PAID')
            ->assertDontSee('CC27-PENDING');

        $this->get(route('admin.orders', ['seller_id' => $seller->id]))
            ->assertOk()
            ->assertSee('CC27-PENDING')
            ->assertDontSee('CC27-PAID');

        $this->get(route('admin.orders.create'))
            ->assertOk()
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee('Add an order', false)
            ->assertSee('Add a face-to-face order')
            ->assertDontSee('class="button button-outline admin-header-button"', false)
            ->assertDontSee('CC27-PENDING')
            ->assertDontSee('CC27-PAID');
    }

    public function test_admin_order_filters_and_status_updates_use_json(): void
    {
        $admin = $this->admin();
        $pending = $this->order('CC27-AJAX-PENDING', 'pending', 'cash');
        $pending->update(['customer_name' => 'Mei Lin']);

        $filterResponse = $this->actingAs($admin)
            ->getJson(route('admin.orders', ['customer_name' => 'Mei']))
            ->assertOk()
            ->assertJsonStructure(['html', 'url']);
        $this->assertStringContainsString('CC27-AJAX-PENDING', $filterResponse->json('html'));

        $this->actingAs($admin)
            ->patchJson(route('admin.orders.update', $pending), ['status' => 'paid'])
            ->assertOk()
            ->assertJson([
                'message' => 'Order status updated.',
                'status' => 'paid',
            ]);

        $this->assertSame('paid', $pending->fresh()->status);
    }

    public function test_admin_can_open_a_dedicated_page_for_one_order(): void
    {
        $admin = $this->admin();
        $this->product();
        $selected = $this->order('CC27-SHOW', 'pending');
        $other = $this->order('CC27-OTHER', 'pending');

        $this->actingAs($admin)->get(route('admin.orders.show', $selected))
            ->assertOk()
            ->assertSee('Order CC27-SHOW')
            ->assertSee('Jamie Tan')
            ->assertSee('Pineapple Tarts')
            ->assertSee('https://example.test/tarts.jpg')
            ->assertSee('alt="Pineapple Tarts"', false)
            ->assertDontSee('CC27-OTHER');
    }

    public function test_orders_list_shows_five_orders_per_page(): void
    {
        $admin = $this->admin();

        for ($number = 1; $number <= 6; $number++) {
            $order = $this->order('CC27-PAGE'.$number, 'pending');
            $order->forceFill(['created_at' => now()->subMinutes(6 - $number)])->save();
        }

        $this->actingAs($admin)->get(route('admin.orders'))
            ->assertOk()
            ->assertSee('CC27-PAGE6')
            ->assertDontSee('CC27-PAGE1')
            ->assertSee('page=2')
            ->assertSee('class="page-link"', false)
            ->assertDontSee('sm:hidden', false)
            ->assertDontSee('class="w-5 h-5"', false);

        $this->get(route('admin.orders', ['page' => 2]))
            ->assertOk()
            ->assertSee('CC27-PAGE1')
            ->assertDontSee('CC27-PAGE6');
    }

    public function test_application_timezone_defaults_to_malaysia(): void
    {
        $this->assertSame('Asia/Kuala_Lumpur', config('app.timezone'));
    }

    public function test_order_list_groups_quantities_by_cookie_name(): void
    {
        $admin = $this->admin();
        $order = $this->order('CC27-GROUPED', 'pending');
        $order->update(['items' => [
            ['name' => 'Pineapple Tarts', 'quantity' => 2],
            ['name' => 'Almond Cookies', 'quantity' => 1],
            ['name' => 'Pineapple Tarts', 'quantity' => 3],
        ]]);

        $this->actingAs($admin)->get(route('admin.orders'))
            ->assertOk()
            ->assertSee('5 × Pineapple Tarts')
            ->assertSee('1 × Almond Cookies')
            ->assertDontSee('6 jars');
    }

    private function order(string $number, string $status, string $paymentProvider = 'chip'): Order
    {
        return Order::create([
            'order_number' => $number,
            'customer_name' => 'Jamie Tan',
            'email' => 'jamie@example.test',
            'phone' => '+60123456789',
            'delivery_method' => 'collection',
            'items' => [['product_id' => 1, 'name' => 'Pineapple Tarts', 'price' => 35, 'quantity' => 1]],
            'subtotal' => 35,
            'discount' => 0,
            'delivery_fee' => 0,
            'total' => 35,
            'commission_total' => 0,
            'status' => $status,
            'payment_provider' => $paymentProvider,
            'paid_at' => $status === 'paid' ? now() : null,
        ]);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('admin', 'web'));

        return $user;
    }

    private function product(array $overrides = []): Product
    {
        return Product::create(array_merge([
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
        ], $overrides));
    }
}
