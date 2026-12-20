<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ChipPaymentGateway
{
    /**
     * @return array{id: string, checkout_url: string}
     *
     * @throws ConnectionException
     */
    public function createCheckout(Order $order, StorefrontPricing $pricing): array
    {
        if (! config('storefront.chip.ready')) {
            throw new RuntimeException('CHIP payments are not configured. Add your CHIP API key and brand ID.');
        }

        $returnUrl = \URL::temporarySignedRoute(
            'checkout.return',
            now()->addDays(2),
            ['order' => $order->order_number],
        );

        $response = Http::acceptJson()
            ->withToken(config('storefront.chip.api_key'))
            ->post($this->apiUrl('purchases'), [
                'brand_id' => config('storefront.chip.brand_id'),
                'reference' => $order->order_number,
                'client' => [
                    'email' => $order->email,
                    'phone' => $order->phone,
                    'full_name' => $order->customer_name,
                ],
                'purchase' => [
                    'currency' => 'MYR',
                    'products' => collect($pricing->chipProducts(
                        $order->items,
                        (float) $order->discount,
                        (float) $order->delivery_fee,
                    ))
                        ->map(fn (array $item) => [
                            'name' => $item['name'],
                            'price' => $item['price'],
                            'quantity' => (string) $item['quantity'],
                            'discount' => $item['discount'],
                        ])->all(),
                    'total_override' => (int) round((float) $order->total * 100),
                ],
                'success_redirect' => $returnUrl,
                'failure_redirect' => $returnUrl,
                'success_callback' => config('storefront.chip.callback_url') ?: route('chip.webhook'),
            ])->throw();

        $purchaseId = $response->json('id');
        $checkoutUrl = $response->json('checkout_url');

        if (! is_string($purchaseId) || ! is_string($checkoutUrl)) {
            throw new RuntimeException('CHIP did not return a purchase ID and checkout URL.');
        }

        return ['id' => $purchaseId, 'checkout_url' => $checkoutUrl];
    }

    /**
     * Verify payment directly with CHIP; never trust a browser redirect or webhook payload alone.
     *
     * @throws ConnectionException
     */
    public function isPaid(Order $order): bool
    {
        if (! $order->chip_purchase_id || ! config('storefront.chip.ready')) {
            return false;
        }

        $purchase = Http::acceptJson()
            ->withToken(config('storefront.chip.api_key'))
            ->get($this->apiUrl('purchases/'.$order->chip_purchase_id))
            ->throw()
            ->json();

        if (($purchase['id'] ?? null) !== $order->chip_purchase_id) {
            return false;
        }

        $remoteTotal = data_get($purchase, 'purchase.total');
        if ($remoteTotal !== null && (! is_numeric($remoteTotal) || (int) $remoteTotal !== (int) round((float) $order->total * 100))) {
            return false;
        }

        return ($purchase['status'] ?? $purchase['state'] ?? null) === 'paid';
    }

    /**
     * CHIP guarantees a payable purchase cannot be paid after it is cancelled.
     *
     * @throws ConnectionException
     */
    public function cancelPendingPurchase(Order $order): void
    {
        if (! $order->chip_purchase_id || ! config('storefront.chip.ready')) {
            return;
        }

        Http::acceptJson()
            ->withToken(config('storefront.chip.api_key'))
            ->post($this->apiUrl('purchases/'.$order->chip_purchase_id.'/cancel'))
            ->throw();
    }

    private function apiUrl(string $path): string
    {
        $baseUrl = rtrim((string) config('storefront.chip.api_url'), '/');
        $path = ltrim($path, '/');

        if (str_ends_with($baseUrl, '/api/v1')) {
            return $baseUrl.'/'.$path.'/';
        }

        return $baseUrl.'/api/v1/'.$path.'/';
    }
}
