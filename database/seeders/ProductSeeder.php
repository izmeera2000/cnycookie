<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'slug' => 'pineapple-tarts',
                'name' => 'Golden Pineapple Tarts',
                'category' => 'Traditional',
                'description' => 'Buttery, melt-in-your-mouth pastry wrapped around slow-cooked pineapple jam.',
                'price' => 35,
                'commission_rate' => 0,
                'commission_type' => 'percentage',
                'image_url' => 'https://images.unsplash.com/photo-1499636136210-6f4ee915583e?auto=format&fit=crop&w=900&q=85',
                'stock' => 48,
                'is_featured' => true,
                'is_active' => true,
            ],
            [
                'slug' => 'almond-cookies',
                'name' => 'Roasted Almond Cookies',
                'category' => 'Traditional',
                'description' => 'Crisp, fragrant almond cookies baked in small batches for the festive table.',
                'price' => 30,
                'commission_rate' => 0,
                'commission_type' => 'percentage',
                'image_url' => 'https://images.unsplash.com/photo-1558961363-fa8fdf82db35?auto=format&fit=crop&w=900&q=85',
                'stock' => 42,
                'is_featured' => true,
                'is_active' => true,
            ],
            [
                'slug' => 'chocolate-chip-cookies',
                'name' => 'Chocolate Chip Cookies',
                'category' => 'Crispy',
                'description' => 'Golden, crunchy cookies loaded with generous dark chocolate chips.',
                'price' => 28,
                'commission_rate' => 0,
                'commission_type' => 'percentage',
                'image_url' => 'https://images.unsplash.com/photo-1606313564200-e75d5e30476c?auto=format&fit=crop&w=900&q=85',
                'stock' => 36,
                'is_featured' => true,
                'is_active' => true,
            ],
            [
                'slug' => 'kuih-bangkit',
                'name' => 'Kuih Bangkit',
                'category' => 'Traditional',
                'description' => 'Delicate coconut biscuits with a tender, airy bite and a hint of pandan.',
                'price' => 26,
                'commission_rate' => 0,
                'commission_type' => 'percentage',
                'image_url' => 'https://images.unsplash.com/photo-1603532648955-039310d9ed75?auto=format&fit=crop&w=900&q=85',
                'stock' => 28,
                'is_featured' => true,
                'is_active' => true,
            ],
            [
                'slug' => 'peanut-cookies',
                'name' => 'Old-Fashioned Peanut Cookies',
                'category' => 'Traditional',
                'description' => 'A melt-away family favourite made with roasted peanuts and a little love.',
                'price' => 25,
                'commission_rate' => 0,
                'commission_type' => 'percentage',
                'image_url' => 'https://images.unsplash.com/photo-1499636136210-6f4ee915583e?auto=format&fit=crop&w=900&q=85',
                'stock' => 32,
                'is_featured' => false,
                'is_active' => true,
            ],
            [
                'slug' => 'festive-cookie-box',
                'name' => 'Fire Goat Festive Box',
                'category' => 'Assorted',
                'description' => 'A celebratory mix of three house favourites, wrapped and ready to share.',
                'price' => 78,
                'commission_rate' => 0,
                'commission_type' => 'percentage',
                'image_url' => 'https://images.unsplash.com/photo-1558961363-fa8fdf82db35?auto=format&fit=crop&w=900&q=85',
                'stock' => 20,
                'is_featured' => false,
                'is_active' => true,
            ],
        ];

        foreach ($products as $product) {
            Product::query()->updateOrCreate(['slug' => $product['slug']], $product);
        }
    }
}
