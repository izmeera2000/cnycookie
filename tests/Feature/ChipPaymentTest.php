<?php

namespace Tests\Feature;

use App\Events\OrderConfirmed;
use App\Mail\OrderPaid;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\PusherBeams;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ChipPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'storefront.chip.ready' => true,
            'storefront.chip.api_key' => 'test-secret',
            'storefront.chip.brand_id' => 'test-brand',
            'storefront.chip.api_url' => 'https://gate.chip-in.asia',
        ]);
    }

    public function test_checkout_creates_a_chip_purchase_in_myr_cents(): void
    {
        $product = $this->createProduct(['commission_rate' => 10]);
        $otherProduct = $this->createProduct([
            'name' => 'Almond Cookies',
            'slug' => 'almond-cookies',
            'price' => 30,
            'commission_rate' => 20,
        ]);
        $seller = $this->createAdmin();
        $beams = \Mockery::mock(PusherBeams::class);
        $beams->shouldReceive('notifyAdminsAboutOrderReceived')->once()->with(\Mockery::on(
            fn (Order $order): bool => $order->chip_purchase_id === 'chip-purchase-123'
                && $order->paid_at === null,
        ));
        $this->app->instance(PusherBeams::class, $beams);
        Http::fake([
            'gate.chip-in.asia/api/v1/purchases/' => Http::response([
                'id' => 'chip-purchase-123',
                'checkout_url' => 'https://gate.chip-in.asia/p/chip-purchase-123/',
            ], 201),
        ]);

        $this->withSession(['cart' => [$product->id => 2, $otherProduct->id => 1]])
            ->post('/checkout', [
                'seller_id' => $seller->id,
                'customer_name' => 'Jamie Tan',
                'email' => 'jamie@example.test',
                'phone' => '+60123456789',
                'delivery_method' => 'collection',
                'delivery_latitude' => '3.139',
                'delivery_longitude' => '101.6869',
            ])->assertRedirect('https://gate.chip-in.asia/p/chip-purchase-123/');

        $this->assertDatabaseHas('orders', [
            'chip_purchase_id' => 'chip-purchase-123',
            'total' => '95.00',
            'commission_total' => '12.50',
            'delivery_fee' => '0.00',
            'status' => 'pending',
            'delivery_latitude' => null,
            'delivery_longitude' => null,
        ]);
        $order = Order::query()->where('chip_purchase_id', 'chip-purchase-123')->sole();
        $this->assertEquals(6.5, $order->items[0]['commission_amount']);
        $this->assertEquals(6, $order->items[1]['commission_amount']);

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/api/v1/purchases/')
            && $request['purchase']['currency'] === 'MYR'
            && $request['purchase']['products'][0]['price'] === 3500
            && $request['purchase']['products'][0]['quantity'] === '2'
            && $request['brand_id'] === 'test-brand');
    }

    public function test_chip_api_url_accepts_a_full_api_v1_base_url(): void
    {
        config(['storefront.chip.api_url' => 'https://gate.chip-in.asia/api/v1']);
        $product = $this->createProduct();
        $seller = $this->createAdmin();
        Http::fake([
            'gate.chip-in.asia/api/v1/purchases/' => Http::response([
                'id' => 'chip-purchase-full-url',
                'checkout_url' => 'https://gate.chip-in.asia/p/chip-purchase-full-url/',
            ], 201),
        ]);

        $this->withSession(['cart' => [$product->id => 1]])
            ->post('/checkout', [
                'seller_id' => $seller->id,
                'customer_name' => 'Jamie Tan',
                'email' => 'jamie@example.test',
                'phone' => '+60123456789',
                'delivery_method' => 'collection',
            ])->assertRedirect('https://gate.chip-in.asia/p/chip-purchase-full-url/');

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/api/v1/purchases/')
            && ! str_contains($request->url(), '/api/v1/api/v1/'));
    }

    public function test_home_delivery_fee_is_added_to_order_and_chip_purchase(): void
    {
        $product = $this->createProduct();
        $seller = $this->createAdmin();
        Http::fake([
            'gate.chip-in.asia/api/v1/purchases/' => Http::response([
                'id' => 'chip-purchase-delivery',
                'checkout_url' => 'https://gate.chip-in.asia/p/chip-purchase-delivery/',
            ], 201),
        ]);

        $this->withSession(['cart' => [$product->id => 1]])
            ->post('/checkout', [
                'seller_id' => $seller->id,
                'customer_name' => 'Jamie Tan',
                'email' => 'jamie@example.test',
                'phone' => '+60123456789',
                'delivery_method' => 'home',
                'delivery_address' => '12 Jalan Cempaka, Kuala Lumpur',
                'delivery_latitude' => '3.139',
                'delivery_longitude' => '101.6869',
            ])->assertRedirect('https://gate.chip-in.asia/p/chip-purchase-delivery/');

        $this->assertDatabaseHas('orders', [
            'chip_purchase_id' => 'chip-purchase-delivery',
            'subtotal' => '35.00',
            'delivery_fee' => '8.00',
            'total' => '43.00',
            'delivery_latitude' => '3.1390000',
            'delivery_longitude' => '101.6869000',
        ]);

        Http::assertSent(fn (Request $request) => $request['purchase']['total_override'] === 4300
            && $request['purchase']['products'][1]['name'] === 'Home delivery'
            && $request['purchase']['products'][1]['price'] === 800
            && $request['purchase']['products'][1]['discount'] === 0);
    }

    public function test_checkout_rejects_out_of_range_delivery_pin_coordinates(): void
    {
        $product = $this->createProduct();
        $seller = $this->createAdmin();

        $this->withSession(['cart' => [$product->id => 1]])
            ->post('/checkout', [
                'seller_id' => $seller->id,
                'customer_name' => 'Jamie Tan',
                'email' => 'jamie@example.test',
                'phone' => '+60123456789',
                'delivery_method' => 'home',
                'delivery_address' => '12 Jalan Cempaka, Kuala Lumpur',
                'delivery_latitude' => '91',
                'delivery_longitude' => '101.6869',
            ])->assertSessionHasErrors('delivery_latitude');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_payment_return_only_marks_orders_paid_after_chip_verification(): void
    {
        Mail::fake();
        Event::fake([OrderConfirmed::class]);
        $this->enablePusher();
        $this->createAdmin();
        $order = $this->createOrder();
        Http::fake([
            'gate.chip-in.asia/api/v1/purchases/chip-purchase-456/' => Http::response([
                'id' => 'chip-purchase-456',
                'status' => 'paid',
                'purchase' => ['total' => 5999],
            ]),
        ]);
        $url = URL::temporarySignedRoute('checkout.return', now()->addHour(), ['order' => $order->order_number]);

        $this->get($url)->assertOk()
            ->assertSee('not confirmed yet')
            ->assertSee('Print this page')
            ->assertSee('window.print()', false);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'pending', 'paid_at' => null]);
        Mail::assertNothingSent();
        Event::assertNothingDispatched();
    }

    public function test_confirmed_chip_payment_marks_an_order_paid(): void
    {
        Mail::fake();
        Event::fake([OrderConfirmed::class]);
        $this->enablePusher();
        $admin = $this->createAdmin();
        $order = $this->createOrder();
        Http::fake([
            'gate.chip-in.asia/api/v1/purchases/chip-purchase-456/' => Http::response([
                'id' => 'chip-purchase-456',
                'status' => 'paid',
                'purchase' => ['total' => 6000],
            ]),
        ]);
        $url = URL::temporarySignedRoute('checkout.return', now()->addHour(), ['order' => $order->order_number]);

        $this->withSession(['cart' => [1 => 1]])->get($url)->assertOk()->assertSee('Thank you for your order!')
            ->assertDontSee('Print this page')
            ->assertSessionMissing('cart');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'paid']);
        $this->assertNotNull($order->fresh()->paid_at);
        Mail::assertSent(OrderPaid::class, fn (OrderPaid $mail) => $mail->order->is($order)
            && $mail->hasTo($admin->email)
            && str_contains($mail->render(), 'Payment confirmed')
            && str_contains($mail->render(), $order->order_number));
        Event::assertDispatched(OrderConfirmed::class, fn (OrderConfirmed $event) => $event->order->is($order)
            && $event->broadcastAs() === 'order.confirmed'
            && $event->broadcastOn()[0]->name === 'private-admin-orders'
            && $event->broadcastWith()['order_number'] === $order->order_number
            && $event->broadcastWith()['total'] === '60.00');

        $this->get($url)->assertOk();
        Mail::assertSentCount(1);
        Event::assertDispatchedTimes(OrderConfirmed::class, 1);
    }

    public function test_confirmed_chip_webhook_emails_admins(): void
    {
        Mail::fake();
        Event::fake([OrderConfirmed::class]);
        $this->enablePusher();
        $admin = $this->createAdmin();
        $order = $this->createOrder();
        Http::fake([
            'gate.chip-in.asia/api/v1/purchases/chip-purchase-456/' => Http::response([
                'id' => 'chip-purchase-456',
                'status' => 'paid',
                'purchase' => ['total' => 6000],
            ]),
        ]);

        $this->postJson('/chip/webhook', ['id' => 'chip-purchase-456'])
            ->assertOk()
            ->assertSeeText('OK');

        Mail::assertSent(OrderPaid::class, fn (OrderPaid $mail) => $mail->order->is($order)
            && $mail->hasTo($admin->email));
        Event::assertDispatched(OrderConfirmed::class);
    }

    public function test_bundle_discount_matches_the_chip_purchase_total(): void
    {
        $product = $this->createProduct();
        $seller = $this->createAdmin();
        Http::fake([
            'gate.chip-in.asia/api/v1/purchases/' => Http::response([
                'id' => 'chip-purchase-789',
                'checkout_url' => 'https://gate.chip-in.asia/p/chip-purchase-789/',
            ], 201),
        ]);

        $this->withSession(['cart' => [$product->id => 3]])
            ->post('/checkout', [
                'seller_id' => $seller->id,
                'customer_name' => 'Jamie Tan',
                'email' => 'jamie@example.test',
                'phone' => '+60123456789',
                'delivery_method' => 'collection',
            ])->assertRedirect('https://gate.chip-in.asia/p/chip-purchase-789/');

        Http::assertSent(fn (Request $request) => $request['purchase']['total_override'] === 10000
            && $request['purchase']['products'][0]['discount'] === 500
            && $request['purchase']['products'][0]['quantity'] === '3');
        $this->assertDatabaseHas('orders', ['chip_purchase_id' => 'chip-purchase-789', 'total' => '100.00']);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 7]);
    }

    public function test_home_delivery_is_added_after_the_bundle_discount(): void
    {
        $product = $this->createProduct();
        $seller = $this->createAdmin();
        Http::fake([
            'gate.chip-in.asia/api/v1/purchases/' => Http::response([
                'id' => 'chip-purchase-bundle-delivery',
                'checkout_url' => 'https://gate.chip-in.asia/p/chip-purchase-bundle-delivery/',
            ], 201),
        ]);

        $this->withSession(['cart' => [$product->id => 3]])
            ->post('/checkout', [
                'seller_id' => $seller->id,
                'customer_name' => 'Jamie Tan',
                'email' => 'jamie@example.test',
                'phone' => '+60123456789',
                'delivery_method' => 'home',
                'delivery_address' => '12 Jalan Cempaka, Kuala Lumpur',
            ])->assertRedirect('https://gate.chip-in.asia/p/chip-purchase-bundle-delivery/');

        $this->assertDatabaseHas('orders', [
            'chip_purchase_id' => 'chip-purchase-bundle-delivery',
            'discount' => '5.00',
            'delivery_fee' => '8.00',
            'total' => '108.00',
        ]);
        Http::assertSent(fn (Request $request) => $request['purchase']['total_override'] === 10800
            && $request['purchase']['products'][0]['discount'] === 500
            && $request['purchase']['products'][1]['name'] === 'Home delivery'
            && $request['purchase']['products'][1]['price'] === 800);
    }

    public function test_cancelling_a_pending_chip_purchase_releases_reserved_stock(): void
    {
        Role::findOrCreate('admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $product = $this->createProduct();
        $product->update(['stock' => 8]);
        $order = $this->createOrder([
            'items' => [['product_id' => $product->id, 'name' => $product->name, 'price' => 35, 'quantity' => 2]],
            'inventory_reserved_at' => now(),
        ]);
        Http::fake([
            'gate.chip-in.asia/api/v1/purchases/chip-purchase-456/cancel/' => Http::response(['status' => 'cancelled']),
        ]);

        $this->actingAs($admin)->patch('/admin/orders/'.$order->order_number, ['status' => 'cancelled'])
            ->assertRedirect();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock' => 10]);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'cancelled', 'inventory_reserved_at' => null]);
    }

    public function test_paid_orders_can_be_viewed_as_pdf_by_an_admin(): void
    {
        Role::findOrCreate('admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $order = $this->createOrder([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/admin/orders/'.$order->order_number.'/receipt')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    private function createProduct(array $attributes = []): Product
    {
        return Product::create(array_merge([
            'name' => 'Pineapple Tarts',
            'slug' => 'pineapple-tarts',
            'category' => 'Traditional',
            'description' => 'Buttery pineapple cookies.',
            'price' => 35,
            'commission_rate' => 0,
            'image_url' => 'https://example.test/tarts.jpg',
            'stock' => 10,
            'is_featured' => true,
            'is_active' => true,
        ], $attributes));
    }

    private function createOrder(array $attributes = []): Order
    {
        return Order::create(array_merge([
            'order_number' => 'CC27-TEST1234',
            'customer_name' => 'Jamie Tan',
            'email' => 'jamie@example.test',
            'phone' => '+60123456789',
            'delivery_method' => 'collection',
            'items' => [['product_id' => 1, 'name' => 'Pineapple Tarts', 'price' => 60, 'quantity' => 1]],
            'subtotal' => 60,
            'discount' => 0,
            'total' => 60,
            'status' => 'pending',
            'chip_purchase_id' => 'chip-purchase-456',
        ], $attributes));
    }

    private function createAdmin(): User
    {
        Role::findOrCreate('admin', 'web');
        $admin = User::factory()->create(['email' => 'admin@example.test']);
        $admin->assignRole('admin');

        return $admin;
    }

    private function enablePusher(): void
    {
        config([
            'broadcasting.default' => 'pusher',
            'broadcasting.connections.pusher.app_id' => 'test-app',
            'broadcasting.connections.pusher.key' => 'test-key',
            'broadcasting.connections.pusher.secret' => 'test-secret',
            'broadcasting.connections.pusher.options.cluster' => 'ap1',
        ]);
    }
}
