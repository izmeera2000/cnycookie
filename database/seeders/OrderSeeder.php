<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Product;
use App\Services\StorefrontPricing;
use Illuminate\Database\Seeder;
use RuntimeException;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $products = Product::query()->get()->keyBy('slug');
        $pricing = app(StorefrontPricing::class);
        $samples = [
            [
                'order_number' => 'CC27-DEMO1001',
                'customer_name' => 'Mei Lin',
                'email' => 'mei.lin@example.test',
                'phone' => '+60 12-345 6789',
                'delivery_method' => 'home',
                'delivery_address' => '12 Jalan Cempaka, Kuala Lumpur, 50450',
                'notes' => 'Please keep the jars upright.',
                'status' => 'shipped',
                'days_ago' => 1,
                'items' => [['slug' => 'kw04-german-cookies', 'quantity' => 2], ['slug' => 'kw05-cornflakes-cookies', 'quantity' => 1]],
            ],
            [
                'order_number' => 'CC27-DEMO1002',
                'customer_name' => 'Arjun Nair',
                'email' => 'arjun.nair@example.test',
                'phone' => '+60 16-234 5678',
                'delivery_method' => 'home',
                'delivery_address' => '28 Jalan Damai, Petaling Jaya, 46000',
                'notes' => null,
                'status' => 'preparing',
                'days_ago' => 2,
                'items' => [['slug' => 'kw01-festive-bundle', 'quantity' => 1], ['slug' => 'kw06-pineapple-cookies', 'quantity' => 2]],
            ],
            [
                'order_number' => 'CC27-DEMO1003',
                'customer_name' => 'Aisha Rahman',
                'email' => 'aisha.rahman@example.test',
                'phone' => '+60 17-345 6789',
                'delivery_method' => 'collection',
                'delivery_address' => null,
                'notes' => 'Collect after 3 pm.',
                'status' => 'paid',
                'days_ago' => 3,
                'items' => [['slug' => 'kw07-shrimp-crisp', 'quantity' => 1], ['slug' => 'kw08-papiah', 'quantity' => 1]],
            ],
            [
                'order_number' => 'CC27-DEMO1004',
                'customer_name' => 'Daniel Lim',
                'email' => 'daniel.lim@example.test',
                'phone' => '+60 12-456 7890',
                'delivery_method' => 'home',
                'delivery_address' => '5 Persiaran Hijau, Shah Alam, 40000',
                'notes' => null,
                'status' => 'pending',
                'days_ago' => 0,
                'items' => [['slug' => 'kw09-papiah-seaweed', 'quantity' => 1]],
            ],
            [
                'order_number' => 'CC27-DEMO1005',
                'customer_name' => 'Sofia Tan',
                'email' => 'sofia.tan@example.test',
                'phone' => '+60 18-567 8901',
                'delivery_method' => 'collection',
                'delivery_address' => null,
                'notes' => null,
                'status' => 'cancelled',
                'days_ago' => 5,
                'items' => [['slug' => 'kw10-papiah-salted-egg', 'quantity' => 1]],
            ],
        ];

        foreach ($samples as $sample) {
            $order = Order::query()->firstOrNew(['order_number' => $sample['order_number']]);
            $deliveryFee = $pricing->deliveryFee($sample['delivery_method']);
            if ($order->exists) {
                if (! $order->chip_purchase_id && (float) $order->delivery_fee !== $deliveryFee) {
                    $order->forceFill([
                        'delivery_fee' => $deliveryFee,
                        'total' => (float) $order->subtotal - (float) $order->discount + $deliveryFee,
                    ])->save();
                }

                continue;
            }

            $items = array_map(function (array $item) use ($products): array {
                $product = $products->get($item['slug']);
                if (! $product) {
                    throw new RuntimeException("Cannot seed demo orders: product [{$item['slug']}] is missing.");
                }

                return [
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'price' => (float) $product->price,
                    'quantity' => $item['quantity'],
                ];
            }, $sample['items']);
            $totals = $pricing->totals($items, $deliveryFee);
            $createdAt = now()->subDays($sample['days_ago'])->setTime(10, 30);
            $paidAt = in_array($sample['status'], ['paid', 'preparing', 'shipped'], true)
                ? $createdAt->copy()->addMinutes(18)
                : null;

            $order->forceFill([
                'customer_name' => $sample['customer_name'],
                'email' => $sample['email'],
                'phone' => $sample['phone'],
                'delivery_method' => $sample['delivery_method'],
                'delivery_address' => $sample['delivery_address'],
                'notes' => $sample['notes'],
                'items' => $items,
                ...$totals,
                'status' => $sample['status'],
                'payment_provider' => 'chip',
                'paid_at' => $paidAt,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ])->save();
        }
    }
}
