<?php

namespace App\Services;

class StorefrontPricing
{
    /**
     * @param  array<int, array{name: string, price: int|float, quantity: int}>  $items
     * @return array{subtotal: float, discount: float, delivery_fee: float, total: float}
     */
    public function totals(array $items, float $deliveryFee = 0): array
    {
        $subtotalCents = 0;
        $quantity = 0;
        $deliveryFeeCents = max(0, (int) round($deliveryFee * 100));

        foreach ($items as $item) {
            $subtotalCents += (int) round($item['price'] * 100) * $item['quantity'];
            $quantity += $item['quantity'];
        }

        $discountCents = $quantity >= 3
            ? min(500, max(0, $subtotalCents - $quantity))
            : 0;

        return [
            'subtotal' => $subtotalCents / 100,
            'discount' => $discountCents / 100,
            'delivery_fee' => $deliveryFeeCents / 100,
            'total' => ($subtotalCents - $discountCents + $deliveryFeeCents) / 100,
        ];
    }

    /**
     * Snapshot per-product commissions using the discounted item revenue.
     *
     * @param  array<int, array{name: string, price: int|float, quantity: int, commission_rate: int|float, commission_type?: string}>  $items
     * @return array<int, array{name: string, price: int|float, quantity: int, commission_rate: int|float, commission_type?: string, commission_amount: float}>
     */
    public function addCommissions(array $items, float $discount): array
    {
        $discountRemaining = (int) round($discount * 100);

        foreach ($items as &$item) {
            $unitPrice = (int) round($item['price'] * 100);
            $lineCapacity = ($unitPrice * $item['quantity']) - $item['quantity'];
            $lineDiscount = min($discountRemaining, $lineCapacity);
            $discountRemaining -= $lineDiscount;
            $netRevenueCents = ($unitPrice * $item['quantity']) - $lineDiscount;
            $commissionCents = ($item['commission_type'] ?? 'percentage') === 'fixed'
                ? (int) round((float) $item['commission_rate'] * 100) * $item['quantity']
                : (int) round($netRevenueCents * (float) $item['commission_rate'] / 100);
            $item['commission_amount'] = (float) ($commissionCents / 100);
        }
        unset($item);

        return $items;
    }

    public function deliveryFee(string $deliveryMethod): float
    {
        return $deliveryMethod === 'home'
            ? max(0, (int) round((float) config('storefront.delivery_fee', 8) * 100)) / 100
            : 0;
    }

    /**
     * Keep CHIP line items aligned with the order discount and delivery charge.
     *
     * @param  array<int, array{name: string, price: int|float, quantity: int}>  $items
     * @return array<int, array{name: string, price: int, quantity: int, discount: int}>
     */
    public function chipProducts(array $items, float $discount, float $deliveryFee = 0): array
    {
        $discountRemaining = (int) round($discount * 100);
        $lines = [];

        foreach ($items as $item) {
            $unitPrice = (int) round($item['price'] * 100);
            $lineCapacity = ($unitPrice * $item['quantity']) - $item['quantity'];
            $lineDiscount = min($discountRemaining, $lineCapacity);
            $discountRemaining -= $lineDiscount;
            $lines[] = [
                'name' => $item['name'],
                'price' => $unitPrice,
                'quantity' => $item['quantity'],
                'discount' => $lineDiscount,
            ];
        }

        $deliveryFeeCents = max(0, (int) round($deliveryFee * 100));
        if ($deliveryFeeCents > 0) {
            $lines[] = [
                'name' => 'Home delivery',
                'price' => $deliveryFeeCents,
                'quantity' => 1,
                'discount' => 0,
            ];
        }

        return $lines;
    }
}
