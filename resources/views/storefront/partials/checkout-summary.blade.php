<h2>Your cookies</h2>
@foreach ($products as $row)
    <div class="checkout-item"><img src="{{ $row['product']->image_url }}" alt=""><span>{{ $row['product']->name }} × {{ $row['quantity'] }}</span><strong>RM {{ number_format($row['product']->price * $row['quantity'], 2) }}</strong></div>
@endforeach
<div><span>Subtotal</span><strong>RM {{ number_format($subtotal, 2) }}</strong></div>
@if ($discount > 0)<div class="discount-line"><span>Festive bundle saving</span><strong>− RM {{ number_format($discount, 2) }}</strong></div>@endif
<div><span>Delivery charge <small data-delivery-label>{{ $deliveryMethod === 'home' ? 'Home delivery' : 'Self-collection' }}</small></span><strong data-delivery-fee>RM {{ number_format($delivery_fee, 2) }}</strong></div>
<div class="summary-total"><span>Total</span><strong data-checkout-total>RM {{ number_format($total, 2) }}</strong></div>
@if (session('payment_retry_url'))<a class="button button-outline button-full retry-button" href="{{ session('payment_retry_url') }}">Retry CHIP payment</a>@endif
<p class="secure-note">🔒 Your payment details stay with CHIP.</p>
