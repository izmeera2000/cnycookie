@extends('layouts.storefront')

@section('title', 'Checkout')
@section('meta_robots', 'noindex,nofollow')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="anonymous">
@endpush

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="anonymous" defer></script>
    <script src="{{ asset('js/checkout-map.js') }}?v={{ filemtime(public_path('js/checkout-map.js')) }}-{{ filesize(public_path('js/checkout-map.js')) }}" defer></script>
    <script src="{{ asset('js/checkout-payment.js') }}?v={{ filemtime(public_path('js/checkout-payment.js')) }}-{{ filesize(public_path('js/checkout-payment.js')) }}" defer></script>
@endpush

@section('content')
    <section class="section container checkout-section">
        <div class="section-heading"><div><span class="eyebrow">A few little details</span><h1>Ready for a lucky delivery?</h1></div></div>
        <div class="checkout-layout">
            <form class="form-card checkout-form" id="checkout-form" action="{{ route('checkout.store') }}" method="post" enctype="multipart/form-data">
                @csrf
                <span class="step-tag"><b>1</b> Your details</span>
                <label for="customer_name">Full name <span>*</span></label>
                <input id="customer_name" name="customer_name" value="{{ old('customer_name') }}" required autocomplete="name">
                <label for="email">Email address <span>*</span></label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
                <label for="phone">Phone number <span>*</span></label>
                <input id="phone" name="phone" value="{{ old('phone') }}" required autocomplete="tel">
                <span class="step-tag step-later"><b>2</b> Delivery</span>
                <label for="delivery_method">How should we get your cookies to you?</label>
                <select id="delivery_method" name="delivery_method" required>
                    <option value="home" @selected($deliveryMethod === 'home')>Home delivery (RM {{ number_format($homeDeliveryFee, 2) }})</option>
                    <option value="collection" @selected($deliveryMethod === 'collection')>Self-collection (Free)</option>
                </select>
                <div id="delivery-address-field">
                    <label for="delivery_address">Delivery address <span class="address-required">*</span></label>
                    <p class="delivery-map-note">Click the map to place a pin and suggest an address, or type the address below. Pin lookup uses OpenStreetMap's public Nominatim service.</p>
                    <div id="delivery-map" aria-label="Map for choosing a home delivery location"></div>
                    <p id="delivery-map-status" class="delivery-map-status" role="status" aria-live="polite">The map loads when home delivery is selected.</p>
                    <textarea id="delivery_address" name="delivery_address" rows="3" placeholder="House number, street, postcode, city">{{ old('delivery_address') }}</textarea>
                    <input id="delivery_latitude" type="hidden" name="delivery_latitude" value="{{ old('delivery_latitude') }}">
                    <input id="delivery_longitude" type="hidden" name="delivery_longitude" value="{{ old('delivery_longitude') }}">
                </div>
                <label for="notes">Order notes <span class="optional">(optional)</span></label>
                <textarea id="notes" name="notes" rows="2" placeholder="Any special requests?">{{ old('notes') }}</textarea>
                <span class="step-tag step-later"><b>3</b> Delivery handler</span>
                <label for="seller_id">Choose a delivery handler <span>*</span></label>
                <select id="seller_id" name="seller_id" required>
                    <option value="">Choose a delivery handler</option>
                    @foreach ($sellers as $seller)
                        <option value="{{ $seller->id }}" @selected((string) old('seller_id') === (string) $seller->id)>
                            {{ $seller->name }}
                        </option>
                    @endforeach
                </select>
                <p class="delivery-map-note">Your selected admin will coordinate your order and delivery.</p>
                <span class="step-tag step-later"><b>4</b> Payment</span>
                <div class="payment-options">
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="cash" @checked(old('payment_method', 'cash') === 'cash')>
                        <span><strong>Cash on Delivery / Collection</strong><small>Pay cash when you receive or collect your order.</small></span>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="duitnow_online" @checked(old('payment_method') === 'duitnow_online') @disabled(! filled($paymentQrImage))>
                        <span><strong>DuitNow Online</strong><small>{{ filled($paymentQrImage) ? 'Scan the QR and upload your payment proof.' : 'DuitNow Online is currently unavailable.' }}</small></span>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="qr" @checked(old('payment_method') === 'qr') @disabled(! filled($paymentQrImage))>
                        <span><strong>DuitNow on Delivery</strong><small>{{ filled($paymentQrImage) ? 'Pay with DuitNow when you receive or collect your order.' : 'DuitNow on delivery is currently unavailable.' }}</small></span>
                    </label>
                </div>
                <div class="payment-proof-panel" id="duitnow-online-proof" hidden>
                    @if (filled($paymentQrImage))
                        <img src="{{ asset($paymentQrImage) }}" alt="DuitNow Online payment QR">
                    @endif
                    <label for="payment_proof">Upload payment proof <span>*</span></label>
                    <input id="payment_proof" type="file" name="payment_proof" accept="image/jpeg,image/png,image/webp">
                    <small>Upload a clear screenshot or photo of your DuitNow payment confirmation.</small>
                </div>
                <button class="button button-red button-full" type="submit">Place order <span>→</span></button>
                <p class="secure-note">Your order will be confirmed after payment is received.</p>
            </form>
            <aside class="order-summary checkout-summary checkout-summary-desktop"
                data-home-delivery-fee="{{ number_format($homeDeliveryFee, 2, '.', '') }}"
                data-items-total="{{ number_format($subtotal - $discount, 2, '.', '') }}">
                @include('storefront.partials.checkout-summary')
            </aside>
        </div>
        <div class="mobile-summary-dock">
            <button class="mobile-summary-trigger" type="button" data-open-summary="checkout-summary-dialog" aria-haspopup="dialog">
                <span class="mobile-summary-copy"><strong>Order summary</strong><small>Review your cookies and total</small></span>
                <strong class="mobile-summary-total" data-checkout-total>RM {{ number_format($total, 2) }}</strong>
                <span class="mobile-summary-chevron" aria-hidden="true">⌃</span>
            </button>
        </div>
        <dialog class="mobile-summary-dialog" id="checkout-summary-dialog" data-summary-dialog aria-label="Checkout order summary">
            <div class="mobile-summary-dialog-card order-summary"
                data-home-delivery-fee="{{ number_format($homeDeliveryFee, 2, '.', '') }}"
                data-items-total="{{ number_format($subtotal - $discount, 2, '.', '') }}">
                <button class="mobile-summary-close" type="button" data-close-summary aria-label="Close order summary">×</button>
                @include('storefront.partials.checkout-summary')
                <button class="button button-red button-full mobile-summary-submit" type="button" data-submit-checkout>Place order</button>
            </div>
        </dialog>
    </section>
    <script>
        const method = document.getElementById('delivery_method');
        const address = document.getElementById('delivery_address');
        const addressField = document.getElementById('delivery-address-field');
        const summary = document.querySelector('[data-home-delivery-fee]');
        const deliveryFeeDisplays = document.querySelectorAll('[data-delivery-fee]');
        const deliveryLabels = document.querySelectorAll('[data-delivery-label]');
        const checkoutTotals = document.querySelectorAll('[data-checkout-total]');
        const homeDeliveryFee = Number(summary.dataset.homeDeliveryFee);
        const itemsTotal = Number(summary.dataset.itemsTotal);
        const currency = (amount) => `RM ${amount.toFixed(2)}`;

        function updateDeliverySummary() {
            const isHomeDelivery = method.value === 'home';
            const deliveryFee = isHomeDelivery ? homeDeliveryFee : 0;
            address.required = isHomeDelivery;
            addressField.hidden = !isHomeDelivery;
            deliveryLabels.forEach((label) => {
                label.textContent = isHomeDelivery ? 'Home delivery' : 'Self-collection';
            });
            deliveryFeeDisplays.forEach((display) => {
                display.textContent = currency(deliveryFee);
            });
            checkoutTotals.forEach((total) => {
                total.textContent = currency(itemsTotal + deliveryFee);
            });
        }

        method.addEventListener('change', updateDeliverySummary);
        updateDeliverySummary();
    </script>
@endsection
