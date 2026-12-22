<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_seeder_synchronizes_the_database_catalogue(): void
    {
        Product::create([
            'name' => 'Outdated Name',
            'slug' => 'pineapple-tarts',
            'category' => 'Outdated',
            'description' => 'Outdated description.',
            'price' => 1,
            'commission_rate' => 10,
            'image_url' => 'https://example.test/outdated.jpg',
            'stock' => 1,
            'is_featured' => false,
            'is_active' => false,
        ]);

        $this->seed(ProductSeeder::class);

        $this->assertSame(6, Product::query()->count());
        $this->assertDatabaseHas('products', [
            'slug' => 'pineapple-tarts',
            'name' => 'Golden Pineapple Tarts',
            'category' => 'Traditional',
            'description' => 'Buttery, melt-in-your-mouth pastry wrapped around slow-cooked pineapple jam.',
            'price' => '35.00',
            'commission_rate' => '0.00',
            'commission_type' => 'percentage',
            'stock' => 48,
            'is_featured' => true,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('products', ['slug' => 'almond-cookies']);
        $this->assertDatabaseHas('products', ['slug' => 'chocolate-chip-cookies']);
        $this->assertDatabaseHas('products', ['slug' => 'kuih-bangkit']);
        $this->assertDatabaseHas('products', ['slug' => 'peanut-cookies']);
        $this->assertDatabaseHas('products', ['slug' => 'festive-cookie-box']);
    }
}
