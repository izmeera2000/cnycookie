<article class="product-card">
    <a class="product-photo" href="{{ route('products.show', ['product' => $product->slug]) }}">
        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy">
        @if ($product->is_featured)<span class="product-badge">Bestseller</span>@endif
    </a>
    <div class="product-info">
        <p class="product-category">{{ $product->category }}</p>
        <h3>{{ $product->name }}</h3>
        <p class="product-description">{{ $product->description }}</p>
        <div class="product-buy-row"><strong>RM {{ number_format($product->price, 2) }}</strong><span>{{ $product->category === 'Bundle' ? 'per set' : ($product->category === 'Assorted' ? 'per box' : 'per jar') }}</span></div>
        <form action="{{ route('cart.store') }}" method="post" data-cart-form>
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <input type="hidden" name="quantity" value="1">
            <button class="button button-red button-full" type="submit" @disabled($product->stock < 1)>
                {{ $product->stock > 0 ? 'Add to cart' : 'Sold out' }}
            </button>
        </form>
    </div>
</article>
