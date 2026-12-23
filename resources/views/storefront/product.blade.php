@extends('layouts.storefront')

@section('title', $product->name)
@section('meta_description', $product->description)

@section('content')
    <section class="section container product-detail">
        <nav class="product-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('products.index') }}">Products</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('products.index', ['category' => $product->category]) }}">{{ $product->category }}</a>
            <span aria-hidden="true">/</span>
            <span>{{ $product->name }}</span>
        </nav>

        <div class="product-detail-grid">
            <div class="product-detail-photo">
                <img src="{{ $product->image_url }}" alt="{{ $product->name }}">
                @if ($product->is_featured)<span class="product-badge">Bestseller</span>@endif
            </div>
            <div class="product-detail-copy">
                <p class="product-category">{{ $product->category }}</p>
                <h1>{{ $product->name }}</h1>
                <p class="product-detail-description">{{ $product->description }}</p>
                <div class="product-detail-price">
                    <strong>RM {{ number_format($product->price, 2) }}</strong>
                    <span>{{ $product->category === 'Bundle' ? 'per set' : ($product->category === 'Assorted' ? 'per box' : 'per jar') }}</span>
                </div>
                <p class="product-stock {{ $product->stock < 1 ? 'is-sold-out' : '' }}">
                    {{ $product->stock > 0 ? $product->stock.' jars available' : 'Currently sold out' }}
                </p>
                <form action="{{ route('cart.store') }}" method="post" data-cart-form>
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <div class="product-detail-actions">
                        <label for="product-quantity">Quantity</label>
                        <input id="product-quantity" type="number" name="quantity" min="1" max="{{ $product->stock }}" value="1" @disabled($product->stock < 1)>
                        <button class="button button-red" type="submit" @disabled($product->stock < 1)>
                            {{ $product->stock > 0 ? 'Add to cart' : 'Sold out' }}
                        </button>
                    </div>
                </form>
                <a class="text-link" href="{{ route('products.index', ['category' => $product->category]) }}">← Back to {{ $product->category }}</a>
            </div>
        </div>
    </section>

    @if ($relatedProducts->isNotEmpty())
        <section class="section container product-detail-related">
            <div class="section-heading">
                <div><span class="eyebrow">More to enjoy</span><h2>You may also like</h2></div>
            </div>
            <div class="product-grid">
                @foreach ($relatedProducts as $relatedProduct)
                    @include('storefront.partials.product-card', ['product' => $relatedProduct])
                @endforeach
            </div>
        </section>
    @endif
@endsection
