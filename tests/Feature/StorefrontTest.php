<?php

namespace Tests\Feature;

use App\Events\OrderReceived;
use App\Models\ContactMessage;
use App\Models\Product;
use App\Models\User;
use App\Services\PusherBeams;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_header_links_to_admin_login(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Home')
            ->assertSee(route('bundles.index'))
            ->assertSee(route('how-it-works'))
            ->assertSee('aria-label="Login"', false)
            ->assertSee('<svg', false)
            ->assertSee('store-nav-icon', false)
            ->assertSee('css/storefront.css?v=', false)
            ->assertSee('images/newlogo.jpeg')
            ->assertDontSee('has-mobile-summary', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('rel="canonical"', false)
            ->assertSee('application/ld+json')
            ->assertSee(route('admin.login'));
    }

    public function test_contact_form_saves_message_to_database(): void
    {
        $this->post(route('contact.store'), [
            'name' => 'Jamie Tan',
            'email' => 'jamie@example.test',
            'phone' => '+60123456789',
            'message' => 'Could you help with a large family order?',
        ])->assertRedirect(route('contact'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Jamie Tan',
            'email' => 'jamie@example.test',
            'phone' => '+60123456789',
            'message' => 'Could you help with a large family order?',
        ]);
    }

    public function test_admin_can_view_stored_contact_message_and_reply_by_email(): void
    {
        Role::findOrCreate('admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $contactMessage = ContactMessage::create([
            'name' => 'Jamie Tan',
            'email' => 'jamie@example.test',
            'phone' => '+60123456789',
            'message' => 'Please reply about my festive order.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.contact-messages'))
            ->assertOk()
            ->assertSee('Jamie Tan')
            ->assertSee('jamie@example.test');

        $this->actingAs($admin)
            ->get(route('admin.contact-messages.show', $contactMessage))
            ->assertOk()
            ->assertSee('Please reply about my festive order.')
            ->assertSee('mailto:jamie@example.test', false);

        $this->assertNotNull($contactMessage->fresh()->read_at);
    }

    public function test_home_bundle_and_product_pages_show_the_cookie_catalogue(): void
    {
        Product::create([
            'name' => 'Pineapple Tarts',
            'slug' => 'pineapple-tarts',
            'category' => 'Traditional',
            'description' => 'Buttery pineapple cookies.',
            'price' => 35,
            'image_url' => 'https://example.test/tarts.jpg',
            'stock' => 10,
            'is_featured' => true,
            'is_active' => true,
        ]);

        Product::create([
            'name' => 'Almond Cookies',
            'slug' => 'almond-cookies',
            'category' => 'Traditional',
            'description' => 'Crisp almond cookies.',
            'price' => 30,
            'image_url' => 'https://example.test/almonds.jpg',
            'stock' => 10,
            'is_featured' => false,
            'is_active' => true,
        ]);

        Product::create([
            'name' => 'Fire Goat Festive Box',
            'slug' => 'festive-cookie-box',
            'category' => 'Assorted',
            'description' => 'A gift box with festive favourites.',
            'price' => 78,
            'image_url' => 'https://example.test/gift-box.jpg',
            'stock' => 10,
            'is_featured' => false,
            'is_active' => true,
        ]);

        Product::create([
            'name' => 'KW01 Festive Bundle',
            'slug' => 'kw01-festive-bundle',
            'category' => 'Bundle',
            'description' => 'A ready-to-gift festive set.',
            'price' => 30,
            'image_url' => 'https://example.test/kw01.jpg',
            'stock' => 10,
            'is_featured' => false,
            'is_active' => true,
        ]);

        $this->get('/')->assertOk()
            ->assertSee('Shop cookies')
            ->assertSee('Pineapple Tarts')
            ->assertDontSee('Almond Cookies');
        $this->get('/bundles')->assertOk()
            ->assertSee('Choose your kind of bundle')
            ->assertSee('Fire Goat Festive Box')
            ->assertSee('READY TO GIFT')
            ->assertSee('RM 5 OFF')
            ->assertSee('Almond Cookies')
            ->assertSee('KW01 Festive Bundle');
        $this->get('/products')->assertOk()
            ->assertSee('Pineapple Tarts')
            ->assertDontSee('KW01 Festive Bundle');
    }

    public function test_how_it_works_has_a_dedicated_page(): void
    {
        $this->get('/how-it-works')->assertOk()
            ->assertSee('How your order comes together')
            ->assertSee('RM 5 off automatically')
            ->assertSee('Choose your payment')
            ->assertSee('complete DuitNow online')
            ->assertSee('DuitNow when you receive or collect')
            ->assertSee(route('bundles.index'));
    }

    public function test_product_show_page_displays_a_single_active_product(): void
    {
        $product = Product::create([
            'name' => 'Pineapple Tarts',
            'slug' => 'pineapple-tarts',
            'category' => 'Traditional',
            'description' => 'Buttery pineapple cookies.',
            'price' => 35,
            'image_url' => 'https://example.test/tarts.jpg',
            'stock' => 10,
            'is_featured' => true,
            'is_active' => true,
        ]);

        $this->get(route('products.show', ['product' => $product->slug]))
            ->assertOk()
            ->assertSee('Pineapple Tarts')
            ->assertSee('Buttery pineapple cookies.')
            ->assertSee('RM 35.00')
            ->assertSee('Add to cart');
    }

    public function test_cart_rejects_quantities_above_available_stock(): void
    {
        $product = Product::create([
            'name' => 'Almond Cookies',
            'slug' => 'almond-cookies',
            'category' => 'Traditional',
            'description' => 'Crisp almond cookies.',
            'price' => 30,
            'image_url' => 'https://example.test/almonds.jpg',
            'stock' => 1,
            'is_featured' => false,
            'is_active' => true,
        ]);

        $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => 2])
            ->assertRedirect()
            ->assertSessionHasErrors('cart');
    }

    public function test_ajax_cart_crud_returns_fresh_cart_content_and_totals(): void
    {
        $product = Product::create([
            'name' => 'Almond Cookies',
            'slug' => 'almond-cookies',
            'category' => 'Traditional',
            'description' => 'Crisp almond cookies.',
            'price' => 30,
            'image_url' => 'https://example.test/almonds.jpg',
            'stock' => 5,
            'is_featured' => false,
            'is_active' => true,
        ]);

        $this->postJson('/cart/items', ['product_id' => $product->id, 'quantity' => 1])
            ->assertOk()
            ->assertJsonPath('cart_count', 1)
            ->assertJsonPath('message', 'Almond Cookies added to your cart.');

        $update = $this->patchJson("/cart/items/{$product->id}", ['quantity' => 3])
            ->assertOk()
            ->assertJsonPath('cart_count', 3);

        $this->assertStringContainsString('Festive bundle saving', $update->json('cart_html'));
        $this->assertStringContainsString('RM 5.00', $update->json('cart_html'));
        $this->assertStringContainsString('cart-summary-dialog', $update->json('cart_html'));
        $this->assertStringContainsString('data-open-summary="cart-summary-dialog"', $update->json('cart_html'));
        $this->assertStringContainsString('data-cart-step="-1"', $update->json('cart_html'));
        $this->assertStringContainsString('data-cart-step="1"', $update->json('cart_html'));
        $this->assertStringNotContainsString('>Update</button>', $update->json('cart_html'));

        $remove = $this->deleteJson("/cart/items/{$product->id}")
            ->assertOk()
            ->assertJsonPath('cart_count', 0);

        $this->assertStringContainsString('Your cart is waiting for cookies', $remove->json('cart_html'));
    }

    public function test_ajax_add_to_cart_reports_stock_errors_as_json(): void
    {
        $product = Product::create([
            'name' => 'Almond Cookies',
            'slug' => 'almond-cookies',
            'category' => 'Traditional',
            'description' => 'Crisp almond cookies.',
            'price' => 30,
            'image_url' => 'https://example.test/almonds.jpg',
            'stock' => 1,
            'is_featured' => false,
            'is_active' => true,
        ]);

        $this->postJson('/cart/items', ['product_id' => $product->id, 'quantity' => 2])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Only 1 of Almond Cookies are available.');
    }

    public function test_checkout_accepts_cash_on_delivery_without_chip(): void
    {
        Event::fake([OrderReceived::class]);
        Role::findOrCreate('admin', 'web');
        $seller = User::factory()->create(['name' => 'Aisyah Seller']);
        $seller->assignRole('admin');
        $product = Product::create([
            'name' => 'Kuih Bangkit',
            'slug' => 'cash-kuih-bangkit',
            'category' => 'Traditional',
            'description' => 'Coconut biscuits.',
            'price' => 26,
            'commission_rate' => 2,
            'commission_type' => 'fixed',
            'image_url' => 'https://example.test/bangkit.jpg',
            'stock' => 10,
            'is_featured' => false,
            'is_active' => true,
        ]);
        $beams = \Mockery::mock(PusherBeams::class);
        $beams->shouldReceive('notifyAdminsAboutOrderReceived')->once();
        $this->app->instance(PusherBeams::class, $beams);

        $this->withSession(['cart' => [$product->id => 1]])
            ->post('/checkout', [
                'seller_id' => $seller->id,
                'customer_name' => 'Jamie Tan',
                'email' => 'jamie@example.test',
                'phone' => '+60123456789',
                'delivery_method' => 'collection',
                'payment_method' => 'cash',
            ])->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'customer_name' => 'Jamie Tan',
            'payment_provider' => 'cash',
            'chip_purchase_id' => null,
            'status' => 'pending',
        ]);
        Event::assertDispatched(OrderReceived::class);
        $order = \App\Models\Order::query()->where('customer_name', 'Jamie Tan')->sole();
        $this->assertSame('2.00', $order->commission_total);
        $this->assertSame('fixed', $order->items[0]['commission_type']);
        $this->assertEquals(2.0, $order->items[0]['commission_amount']);
    }

    public function test_checkout_requires_a_delivery_handler_before_payment(): void
    {
        $product = Product::create([
            'name' => 'Kuih Bangkit',
            'slug' => 'delivery-handler-kuih-bangkit',
            'category' => 'Traditional',
            'description' => 'Coconut biscuits.',
            'price' => 26,
            'image_url' => 'https://example.test/bangkit.jpg',
            'stock' => 10,
            'is_featured' => false,
            'is_active' => true,
        ]);

        $this->withSession(['cart' => [$product->id => 1]])
            ->post('/checkout', [
                'customer_name' => 'Jamie Tan',
                'email' => 'jamie@example.test',
                'phone' => '+60123456789',
                'delivery_method' => 'collection',
                'payment_method' => 'cash',
            ])
            ->assertSessionHasErrors('seller_id');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_shows_configured_duitnow_qr(): void
    {
        config(['storefront.face_to_face_qr_image' => 'images/duitnow-test.png']);
        Role::findOrCreate('admin', 'web');
        $seller = User::factory()->create(['name' => 'Aisyah Seller']);
        $seller->assignRole('admin');
        $product = Product::create([
            'name' => 'Kuih Bangkit',
            'slug' => 'qr-kuih-bangkit',
            'category' => 'Traditional',
            'description' => 'Coconut biscuits.',
            'price' => 26,
            'image_url' => 'https://example.test/bangkit.jpg',
            'stock' => 10,
            'is_featured' => false,
            'is_active' => true,
        ]);
        $beams = \Mockery::mock(PusherBeams::class);
        $beams->shouldReceive('notifyAdminsAboutOrderReceived')->once();
        $this->app->instance(PusherBeams::class, $beams);

        $this->withSession(['cart' => [$product->id => 1]])
            ->post('/checkout', [
                'seller_id' => $seller->id,
                'customer_name' => 'Jamie Tan',
                'email' => 'jamie@example.test',
                'phone' => '+60123456789',
                'delivery_method' => 'collection',
                'payment_method' => 'qr',
            ])->assertRedirect();

        $order = \App\Models\Order::query()->where('customer_name', 'Jamie Tan')->sole();
        $this->get(route('checkout.confirmation', ['order' => $order]))
            ->assertOk()
            ->assertSee('DuitNow QR')
            ->assertSee('images/duitnow-test.png');
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_provider' => 'qr',
            'chip_purchase_id' => null,
        ]);
    }

    public function test_checkout_accepts_duitnow_online_with_payment_proof(): void
    {
        config(['storefront.face_to_face_qr_image' => 'images/duitnow-test.png']);
        Role::findOrCreate('admin', 'web');
        $seller = User::factory()->create(['name' => 'Aisyah Seller']);
        $seller->assignRole('admin');
        $product = Product::create([
            'name' => 'Kuih Bangkit',
            'slug' => 'online-kuih-bangkit',
            'category' => 'Traditional',
            'description' => 'Coconut biscuits.',
            'price' => 26,
            'image_url' => 'https://example.test/bangkit.jpg',
            'stock' => 10,
            'is_featured' => false,
            'is_active' => true,
        ]);
        $beams = \Mockery::mock(PusherBeams::class);
        $beams->shouldReceive('notifyAdminsAboutOrderReceived')->once();
        $this->app->instance(PusherBeams::class, $beams);

        $proof = UploadedFile::fake()->image('duitnow-payment.jpg');
        $this->withSession(['cart' => [$product->id => 1]])
            ->post('/checkout', [
                'seller_id' => $seller->id,
                'customer_name' => 'Jamie Tan',
                'email' => 'jamie@example.test',
                'phone' => '+60123456789',
                'delivery_method' => 'collection',
                'payment_method' => 'duitnow_online',
                'payment_proof' => $proof,
            ])
            ->assertRedirect();

        $order = \App\Models\Order::query()->where('customer_name', 'Jamie Tan')->sole();
        $this->assertSame('duitnow_online', $order->payment_provider);
        $this->assertNotNull($order->payment_proof_path);
        $this->assertFileExists(public_path(ltrim($order->payment_proof_path, '/')));

        $this->get(route('checkout.confirmation', ['order' => $order]))
            ->assertOk()
            ->assertSee('Payment proof received')
            ->assertSee($order->payment_proof_path, false);

        unlink(public_path(ltrim($order->payment_proof_path, '/')));
    }

    public function test_checkout_requires_payment_proof_for_duitnow_online(): void
    {
        config(['storefront.face_to_face_qr_image' => 'images/duitnow-test.png']);
        Role::findOrCreate('admin', 'web');
        $seller = User::factory()->create(['name' => 'Aisyah Seller']);
        $seller->assignRole('admin');
        $product = Product::create([
            'name' => 'Kuih Bangkit',
            'slug' => 'online-proof-kuih-bangkit',
            'category' => 'Traditional',
            'description' => 'Coconut biscuits.',
            'price' => 26,
            'image_url' => 'https://example.test/bangkit.jpg',
            'stock' => 10,
            'is_featured' => false,
            'is_active' => true,
        ]);

        $this->withSession(['cart' => [$product->id => 1]])
            ->post('/checkout', [
                'seller_id' => $seller->id,
                'customer_name' => 'Jamie Tan',
                'email' => 'jamie@example.test',
                'phone' => '+60123456789',
                'delivery_method' => 'collection',
                'payment_method' => 'duitnow_online',
            ])
            ->assertSessionHasErrors('payment_proof');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_requires_chip_configuration(): void
    {
        config(['storefront.chip.ready' => false]);
        Role::findOrCreate('admin', 'web');
        $seller = User::factory()->create(['name' => 'Aisyah Seller']);
        $seller->assignRole('admin');
        $product = Product::create([
            'name' => 'Kuih Bangkit',
            'slug' => 'kuih-bangkit',
            'category' => 'Traditional',
            'description' => 'Coconut biscuits.',
            'price' => 26,
            'image_url' => 'https://example.test/bangkit.jpg',
            'stock' => 10,
            'is_featured' => false,
            'is_active' => true,
        ]);

        $this->withSession(['cart' => [$product->id => 1]])
            ->post('/checkout', [
                'seller_id' => $seller->id,
                'customer_name' => 'Jamie Tan',
                'email' => 'jamie@example.test',
                'phone' => '+60123456789',
                'delivery_method' => 'collection',
            ])->assertRedirect()->assertSessionHasErrors('payment');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_shows_delivery_fee_and_free_collection_option(): void
    {
        config(['storefront.delivery_fee' => 12]);
        config(['storefront.chip.ready' => true]);
        config(['storefront.face_to_face_qr_image' => 'images/duitnow-test.png']);
        Role::findOrCreate('admin', 'web');
        $seller = User::factory()->create(['name' => 'Aisyah Seller']);
        $seller->assignRole('admin');
        $product = Product::create([
            'name' => 'Pineapple Tarts',
            'slug' => 'pineapple-tarts',
            'category' => 'Traditional',
            'description' => 'Buttery pineapple cookies.',
            'price' => 35,
            'image_url' => 'https://example.test/tarts.jpg',
            'stock' => 10,
            'is_featured' => false,
            'is_active' => true,
        ]);

        $this->withSession(['cart' => [$product->id => 1]])
            ->get('/checkout')
            ->assertOk()
            ->assertSee('Home delivery (RM 12.00)')
            ->assertSee('Self-collection (Free)')
            ->assertSeeInOrder(['Choose a delivery handler', 'Payment'])
            ->assertSee('DuitNow Online')
            ->assertSee('DuitNow on Delivery')
            ->assertSee('name="payment_method" value="duitnow_online"', false)
            ->assertSee('name="payment_method" value="qr"', false)
            ->assertSee('name="payment_proof"', false)
            ->assertSee('<select id="seller_id" name="seller_id" required>', false)
            ->assertSee('Aisyah Seller')
            ->assertSee('id="delivery-address-field"', false)
            ->assertSee('id="delivery-map"', false)
            ->assertSee('is-checkout', false)
            ->assertSee('name="delivery_latitude"', false)
            ->assertSee('Nominatim')
            ->assertSee('addressField.hidden = !isHomeDelivery;', false)
            ->assertSee('checkout-summary-dialog')
            ->assertSee('has-mobile-summary', false)
            ->assertSee('data-submit-checkout', false)
            ->assertSee('data-checkout-total', false)
            ->assertSee('RM 47.00');
    }
}
