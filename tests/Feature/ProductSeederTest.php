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

        $this->assertSame(13, Product::query()->count());
        $this->assertDatabaseMissing('products', ['slug' => 'pineapple-tarts']);
        $this->assertDatabaseHas('products', ['slug' => 'kw01-festive-bundle', 'price' => '30.00']);
        $this->assertDatabaseHas('products', ['slug' => 'kw02-festive-bundle', 'price' => '30.00']);
        $this->assertDatabaseHas('products', ['slug' => 'kw03-festive-bundle', 'price' => '30.00']);
        $this->assertDatabaseHas('products', ['slug' => 'kw04-german-cookies', 'price' => '20.00']);
        $this->assertDatabaseHas('products', ['slug' => 'kw05-cornflakes-cookies', 'price' => '20.00']);
        $this->assertDatabaseHas('products', ['slug' => 'kw06-pineapple-cookies', 'price' => '25.00']);
        $this->assertDatabaseHas('products', ['slug' => 'kw07-shrimp-crisp', 'price' => '20.00']);
        $this->assertDatabaseHas('products', ['slug' => 'kw08-papiah', 'price' => '13.00']);
        $this->assertDatabaseHas('products', ['slug' => 'kw09-papiah-seaweed', 'price' => '13.00']);
        $this->assertDatabaseHas('products', ['slug' => 'kw10-papiah-salted-egg', 'price' => '13.00']);
        $this->assertDatabaseHas('products', ['slug' => 'kw11-papiah-cheese', 'price' => '13.00']);
        $this->assertDatabaseHas('products', ['slug' => 'kw12-papiah-sugar', 'price' => '13.00']);
        $this->assertDatabaseHas('products', ['slug' => 'kw13-crab-crisp', 'price' => '13.00']);
    }
}
