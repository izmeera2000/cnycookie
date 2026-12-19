<header class="receipt-header">
    <div class="receipt-logo">✿ <span>{{ config('app.name') }}</span></div>
    <div class="receipt-label"><strong>PAYMENT RECEIPT</strong><small>Year of the Fire Goat · 2027</small></div>
</header>
<div class="receipt-thanks"><h1>Thank you for sharing the luck!</h1><p>Your cookies are made with love. We hope they make your celebration a little sweeter.</p></div>
<section class="receipt-meta"><div><small>ORDER NUMBER</small><strong>{{ $order->order_number }}</strong></div><div><small>DATE PAID</small><strong>{{ optional($order->paid_at)->format('d M Y, h:i A') ?? now()->format('d M Y, h:i A') }}</strong></div></section>
<section class="receipt-customer"><div><small>PREPARED FOR</small><strong>{{ $order->customer_name }}</strong><span>{{ $order->email }}</span><span>{{ $order->phone }}</span></div><div><small>DELIVERY</small><strong>{{ $order->delivery_method === 'collection' ? 'Self-collection' : 'Home delivery' }}</strong>@if ($order->delivery_address)<span>{{ $order->delivery_address }}</span>@endif</div></section>
<table class="receipt-table"><thead><tr><th>Cookie</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead><tbody>
    @foreach ($order->items as $item)
        <tr><td>{{ $item['name'] }}</td><td>{{ $item['quantity'] }}</td><td>RM {{ number_format($item['price'], 2) }}</td><td>RM {{ number_format($item['price'] * $item['quantity'], 2) }}</td></tr>
    @endforeach
</tbody></table>
<div class="receipt-totals"><div><span>Subtotal</span><strong>RM {{ number_format($order->subtotal, 2) }}</strong></div>@if ($order->discount > 0)<div><span>Festive bundle saving</span><strong>− RM {{ number_format($order->discount, 2) }}</strong></div>@endif<div><span>Delivery charge</span><strong>{{ $order->delivery_method === 'collection' ? 'Free' : 'RM '.number_format((float) $order->delivery_fee, 2) }}</strong></div><div class="receipt-grand-total"><span>Total paid</span><strong>RM {{ number_format($order->total, 2) }}</strong></div></div>
<footer class="receipt-footer"><strong>Made fresh, wrapped with love.</strong><span>Thank you for supporting our family kitchen.</span><span>Questions? Contact us through our website.</span></footer>
