<h2>Order summary</h2>
<div><span>Subtotal ({{ $quantity }} items)</span><strong>RM {{ number_format($subtotal, 2) }}</strong></div>
@if ($discount > 0)<div class="discount-line"><span>Festive bundle saving</span><strong>− RM {{ number_format($discount, 2) }}</strong></div>@endif
<div class="summary-total"><span>Items total</span><strong>RM {{ number_format($total, 2) }}</strong></div>
@if ($quantity < 3)<p class="bundle-hint">Add {{ 3 - $quantity }} more {{ \Illuminate\Support\Str::plural('item', 3 - $quantity) }} for RM 5 off.</p>@endif
<p class="delivery-hint">Home delivery RM {{ number_format((float) config('storefront.delivery_fee', 8), 2) }} · Self-collection is free.</p>
<a class="button button-red button-full" href="{{ route('checkout.show') }}">Continue to checkout <span>→</span></a>
<p class="secure-note">Pay by cash or scan a DuitNow QR</p>
