<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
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
            'total' => '103.00',
        ]);
        $this->assertDatabaseHas('orders', ['order_number' => 'CC27-DEMO1004', 'status' => 'pending']);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(5, Order::query()->count());
        $this->assertSame($stockBefore, Product::query()->orderBy('slug')->pluck('stock', 'slug')->all());
    }
}
