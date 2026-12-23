<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function home(): View
    {
        return view('storefront.home', [
            'products' => Product::query()->where('is_active', true)
                ->where('is_featured', true)->orderBy('name')->take(4)->get(),
        ]);
    }

    public function bundles(): View
    {
        $giftBox = Product::query()->where('is_active', true)->where('slug', 'festive-cookie-box')->first();
        $bundlePromotions = Product::query()->where('is_active', true)
            ->where('category', 'Bundle')->orderBy('name')->get();
        $products = Product::query()->where('is_active', true)
            ->where('category', '!=', 'Bundle')
            ->when($giftBox, fn ($query) => $query->where('id', '!=', $giftBox->id))
            ->orderByDesc('is_featured')->orderBy('name')->get();

        return view('storefront.bundles', [
            'giftBox' => $giftBox,
            'bundlePromotions' => $bundlePromotions,
            'products' => $products,
        ]);
    }

    public function howItWorks(): View
    {
        return view('storefront.how-it-works');
    }

    public function products(Request $request): View
    {
        $products = Product::query()->where('is_active', true)
            ->where('category', '!=', 'Bundle')
            ->when($request->filled('category'), fn ($query) => $query->where('category', $request->string('category')))
            ->when($request->filled('q'), fn ($query) => $query->where('name', 'like', '%'.$request->string('q').'%'))
            ->orderByDesc('is_featured')->orderBy('name')->get();

        return view('storefront.products', [
            'products' => $products,
            'categories' => Product::query()->where('is_active', true)
                ->where('category', '!=', 'Bundle')->distinct()->orderBy('category')->pluck('category'),
            'selectedCategory' => $request->string('category')->toString(),
            'search' => $request->string('q')->toString(),
        ]);
    }

    public function show(Product $product): View
    {
        abort_if(! $product->is_active, 404);

        return view('storefront.product', [
            'product' => $product,
            'relatedProducts' => Product::query()->where('is_active', true)
                ->whereKeyNot($product->id)
                ->where('category', $product->category)
                ->orderByDesc('is_featured')
                ->orderBy('name')
                ->take(4)
                ->get(),
        ]);
    }
}
