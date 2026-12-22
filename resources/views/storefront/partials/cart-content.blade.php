@if ($cart->isEmpty())
    <div class="empty-cart"><span>🧺</span><h2>Your cart is waiting for cookies</h2><p>Pick a few favourites to share this Lunar New Year.</p><a class="button button-red" href="{{ route('products.index') }}">Explore the cookies</a></div>
@else
    <div class="cart-layout">
        <div class="cart-list">
            @foreach ($cart as $row)
                <article class="cart-row">
                    <img src="{{ $row['product']->image_url }}" alt="{{ $row['product']->name }}">
                    <div class="cart-item-name"><h2>{{ $row['product']->name }}</h2><span>{{ $row['product']->category }}</span></div>
                    <strong>RM {{ number_format($row['product']->price, 2) }}</strong>
                    <form action="{{ route('cart.update', $row['product']) }}" method="post" class="quantity-form" data-cart-form>
                        @csrf @method('PATCH')
                        <label class="sr-only" for="quantity-{{ $row['product']->id }}">Quantity</label>
                        <div class="quantity-stepper">
                            <button type="button" data-cart-step="-1" aria-label="Decrease quantity" @disabled($row['quantity'] <= 1)>−</button>
                            <input id="quantity-{{ $row['product']->id }}" type="number" name="quantity" min="1" max="{{ $row['product']->stock }}" value="{{ $row['quantity'] }}" readonly>
                            <button type="button" data-cart-step="1" aria-label="Increase quantity" @disabled($row['quantity'] >= $row['product']->stock)>+</button>
                        </div>
                    </form>
                    <strong>RM {{ number_format($row['product']->price * $row['quantity'], 2) }}</strong>
                    <form action="{{ route('cart.destroy', $row['product']) }}" method="post" data-cart-form>@csrf @method('DELETE')<button class="remove-link" type="submit">Remove</button></form>
                </article>
            @endforeach
        </div>
        <aside class="order-summary cart-order-summary-desktop">
            @include('storefront.partials.cart-summary')
        </aside>
    </div>
    <div class="mobile-summary-dock">
        <button class="mobile-summary-trigger" type="button" data-open-summary="cart-summary-dialog" aria-haspopup="dialog">
            <span class="mobile-summary-copy"><strong>Order summary</strong><small>View items and delivery</small></span>
            <strong class="mobile-summary-total">RM {{ number_format($total, 2) }}</strong>
            <span class="mobile-summary-chevron" aria-hidden="true">⌃</span>
        </button>
    </div>
    <dialog class="mobile-summary-dialog" id="cart-summary-dialog" data-summary-dialog aria-label="Cart order summary">
        <div class="mobile-summary-dialog-card order-summary">
            <button class="mobile-summary-close" type="button" data-close-summary aria-label="Close order summary">×</button>
            @include('storefront.partials.cart-summary')
        </div>
    </dialog>
@endif
