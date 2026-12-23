<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_seeding_adds_demo_orders_once_without_reserving_stock(): void
    {
        $this->seed(DatabaseSeeder::class);
        $stockBefore = Product::query()->orderBy('slug')->pluck('stock', 'slug')->all();

        $this->assertSame(5, Order::query()->count());
        $this->assertDatabaseHas('orders', [
            'order_number' => 'CC27-DEMO1001',
            'status' => 'shipped',
            'delivery_fee' => '8.00',
            'total' => '63.00',
        ]);
        $this->assertDatabaseHas('orders', ['order_number' => 'CC27-DEMO1004', 'status' => 'pending']);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(5, Order::query()->count());
        $this->assertSame($stockBefore, Product::query()->orderBy('slug')->pluck('stock', 'slug')->all());
    }

    public function test_seeded_cookies_can_be_purchased_from_the_admin_order_form(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', config('storefront.admin_accounts.0.email'))->firstOrFail();
        $product = Product::query()->where('slug', 'kw04-german-cookies')->firstOrFail();

        $this->assertTrue($product->is_active);
        $this->assertGreaterThan(0, $product->stock);

        $this->actingAs($admin)->get(route('admin.orders.create'))
            ->assertOk()
            ->assertSee('items['.$product->id.']', false);

        $this->post(route('admin.orders.store'), [
            'customer_name' => 'Seeded Cookie Buyer',
            'email' => 'buyer@example.test',
            'phone' => '+60123456789',
            'delivery_method' => 'collection',
            'payment_method' => 'cash',
            'items' => [$product->id => 1],
        ])->assertRedirect(route('admin.orders.create'));

        $this->assertDatabaseHas('orders', [
            'customer_name' => 'Seeded Cookie Buyer',
            'seller_id' => $admin->id,
            'status' => 'pending',
        ]);
        $this->assertSame(23, $product->fresh()->stock);
    }
}
