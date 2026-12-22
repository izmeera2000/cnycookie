@extends('layouts.storefront')

@section('title', $order->status === 'paid' ? 'Order confirmed' : 'Payment pending')
@section('meta_robots', 'noindex,nofollow')

@section('content')
    <section class="confirmation-section">
        <div class="container confirmation-card">
            <div class="confirmation-icon">{{ $order->status === 'paid' ? '✓' : '…' }}</div>
            <span class="eyebrow">{{ $order->status === 'paid' ? 'A little good fortune is on its way' : ($order->payment_provider === 'duitnow_online' ? 'Payment proof received' : ($order->payment_provider === 'qr' ? 'Scan to complete your payment' : 'Cash payment')) }}</span>
            <h1>{{ $order->status === 'paid' ? 'Thank you for your order!' : 'Your payment is not confirmed yet.' }}</h1>
            <p>{{ $order->status === 'paid' ? 'We are baking your favourites with love. Your order number is below.' : ($order->payment_provider === 'duitnow_online' ? 'Your DuitNow payment proof is uploaded. Our team will verify it before confirming your order.' : ($order->payment_provider === 'qr' ? 'Scan the DuitNow QR below, then complete the transfer.' : 'Please pay in cash when you receive or collect your order.')) }}</p>
            <div class="order-reference">
                <span>Order number</span><strong>{{ $order->order_number }}</strong>
                <div class="confirmation-price-row"><span>Subtotal</span><strong>RM {{ number_format($order->subtotal, 2) }}</strong></div>
                @if ($order->discount > 0)<div class="confirmation-price-row"><span>Festive bundle saving</span><strong>− RM {{ number_format($order->discount, 2) }}</strong></div>@endif
                <div class="confirmation-price-row"><span>Delivery charge</span><strong>{{ $order->delivery_method === 'collection' ? 'Free' : 'RM '.number_format((float) $order->delivery_fee, 2) }}</strong></div>
                <div class="confirmation-price-row confirmation-total-row"><span>Total</span><strong>RM {{ number_format($order->total, 2) }}</strong></div>
            </div>
            @if ($order->status === 'paid')
                <a class="button button-red" href="{{ URL::temporarySignedRoute('orders.receipt', now()->addDays(7), ['order' => $order->order_number]) }}">Download your receipt (PDF)</a>
            @elseif ($order->payment_provider === 'duitnow_online' && $order->payment_proof_path)
                <div class="confirmation-qr">
                    <img src="{{ asset($order->payment_proof_path) }}" alt="Uploaded DuitNow payment proof">
                </div>
            @elseif ($order->payment_provider === 'qr' && ! empty($paymentQrImage))
                <div class="confirmation-qr">
                    <img src="{{ asset($paymentQrImage) }}" alt="DuitNow QR payment code">
                </div>
            @elseif ($order->checkout_url)
                <a class="button button-red" href="{{ $order->checkout_url }}">Return to CHIP checkout</a>
            @endif
            @if ($order->status !== 'paid')
                <button class="button button-outline confirmation-print-button" type="button" onclick="window.print()">Print this page</button>
            @endif
            <a class="text-link confirmation-home" href="{{ route('home') }}">Back to the cookie house</a>
        </div>
    </section>
@endsection
