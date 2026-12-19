<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\StorefrontPricing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request, StorefrontPricing $pricing): View
    {
        return view('storefront.cart', $this->cartData($request, $pricing));
    }

    public function store(Request $request, StorefrontPricing $pricing): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'between:1,99'],
        ]);
        $product = Product::query()->where('is_active', true)->findOrFail($data['product_id']);
        $cart = $request->session()->get('cart', []);
        $nextQuantity = ($cart[$product->id] ?? 0) + $data['quantity'];

        if ($nextQuantity > $product->stock) {
            return $this->stockError($request, $product);
        }

        $cart[$product->id] = $nextQuantity;
        $request->session()->put('cart', $cart);

        return $this->cartChangeResponse(
            $request,
            $pricing,
            "{$product->name} added to your cart.",
            back(),
        );
    }

    public function update(Request $request, Product $product, StorefrontPricing $pricing): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'between:1,99']]);

        if ($data['quantity'] > $product->stock) {
            return $this->stockError($request, $product);
        }

        $cart = $request->session()->get('cart', []);
        if (array_key_exists($product->id, $cart)) {
            $cart[$product->id] = $data['quantity'];
            $request->session()->put('cart', $cart);
        }

        return $this->cartChangeResponse(
            $request,
            $pricing,
            "{$product->name} quantity updated.",
            to_route('cart.index'),
        );
    }

    public function destroy(Request $request, Product $product, StorefrontPricing $pricing): RedirectResponse|JsonResponse
    {
        $cart = $request->session()->get('cart', []);
        unset($cart[$product->id]);
        $request->session()->put('cart', $cart);

        return $this->cartChangeResponse(
            $request,
            $pricing,
            "{$product->name} removed from your cart.",
            to_route('cart.index'),
        );
    }

    private function cartProducts(Request $request)
    {
        $cart = $request->session()->get('cart', []);

        return Product::query()->whereIn('id', array_keys($cart))->get()->map(
            fn (Product $product) => ['product' => $product, 'quantity' => (int) $cart[$product->id]],
        );
    }

    private function cartData(Request $request, StorefrontPricing $pricing): array
    {
        $cart = $this->cartProducts($request);
        $quantity = $cart->sum('quantity');
        $totals = $pricing->totals($cart->map(fn (array $row) => [
            'name' => $row['product']->name,
            'price' => (float) $row['product']->price,
            'quantity' => $row['quantity'],
        ])->all());

        return [...compact('cart', 'quantity'), ...$totals];
    }

    private function cartChangeResponse(
        Request $request,
        StorefrontPricing $pricing,
        string $message,
        RedirectResponse $fallback,
    ): JsonResponse|RedirectResponse {
        if (! $request->expectsJson()) {
            return $fallback->with('success', $message);
        }

        $data = $this->cartData($request, $pricing);

        return response()->json([
            'message' => $message,
            'cart_count' => $data['quantity'],
            'cart_html' => view('storefront.partials.cart-content', $data)->render(),
        ]);
    }

    private function stockError(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $message = "Only {$product->stock} of {$product->name} are available.";

        return $request->expectsJson()
            ? response()->json(['message' => $message], 422)
            : back()->withErrors(['cart' => $message]);
    }
}
