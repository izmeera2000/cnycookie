@extends('layouts.admin')

@section('title', 'Order '.$order->order_number)

@section('content')
    <div class="page-header order-show-header">
        <div>
            <h1 class="page-title">Order {{ $order->order_number }}</h1>
            <p class="page-subtitle">Placed {{ $order->created_at->format('d M Y · H:i') }}</p>
        </div>
        <a class="button button-outline admin-header-button" href="{{ route('admin.orders') }}"><i class="bi bi-arrow-left"></i> All orders</a>
    </div>

    <div class="order-show-grid">
        <section class="card admin-panel order-show-main" aria-labelledby="order-items-heading">
            <div class="admin-panel-heading">
                <div>
                    <h2 id="order-items-heading">Cookies in this order</h2>
                    <p>{{ collect($order->items ?? [])->sum(fn ($item) => (int) ($item['quantity'] ?? 0)) }} item(s)</p>
                </div>
                <span class="status-pill status-{{ $order->status }}">{{ ucfirst(str_replace('_', ' ', $order->status)) }}</span>
            </div>
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead><tr><th>Cookie</th><th>Price</th><th>Quantity</th><th>Amount</th></tr></thead>
                    <tbody>
                        @foreach ($order->items ?? [] as $item)
                            @php
                                $itemName = $item['name'] ?? 'Unknown cookie';
                                $itemImage = $item['image_url']
                                    ?? ($productImagesById[(string) ($item['product_id'] ?? '')] ?? null)
                                    ?? ($productImagesByName[$itemName] ?? null);
                            @endphp
                            <tr>
                                <td class="order-item-cookie" data-label="Cookie">
                                    <div class="order-item-photo">
                                        @if ($itemImage)
                                            <img src="{{ $itemImage }}" alt="{{ $itemName }}" loading="lazy">
                                        @else
                                            <i class="bi bi-cookie" aria-hidden="true"></i>
                                        @endif
                                    </div>
                                    <span>{{ $itemName }}</span>
                                </td>
                                <td data-label="Price">RM {{ number_format((float) ($item['price'] ?? 0), 2) }}</td>
                                <td data-label="Quantity">{{ (int) ($item['quantity'] ?? 0) }}</td>
                                <td data-label="Amount">RM {{ number_format((float) ($item['price'] ?? 0) * (int) ($item['quantity'] ?? 0), 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <dl class="order-show-totals">
                <div><dt>Subtotal</dt><dd>RM {{ number_format($order->subtotal, 2) }}</dd></div>
                @if ($order->discount > 0)
                    <div><dt>Discount</dt><dd>- RM {{ number_format($order->discount, 2) }}</dd></div>
                @endif
                @if ($order->delivery_fee > 0)
                    <div><dt>Delivery fee</dt><dd>RM {{ number_format($order->delivery_fee, 2) }}</dd></div>
                @endif
                <div class="order-show-total"><dt>Total</dt><dd>RM {{ number_format($order->total, 2) }}</dd></div>
            </dl>
        </section>

        <aside class="order-show-sidebar">
            <section class="card admin-panel" aria-labelledby="order-status-heading">
                <div class="admin-panel-heading"><div><h2 id="order-status-heading">Order status</h2><p>Update this order's fulfilment stage.</p></div></div>
                <form class="order-show-status-form" action="{{ route('admin.orders.update', $order) }}" method="post">
                    @csrf
                    @method('PATCH')
                    <label class="form-label" for="order-show-status">Status</label>
                    <select class="form-select" id="order-show-status" name="status">
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected($order->status === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>
                        @endforeach
                    </select>
                    <button class="button button-red" type="submit">Save status</button>
                </form>
            </section>

            <section class="card admin-panel" aria-labelledby="customer-details-heading">
                <div class="admin-panel-heading"><div><h2 id="customer-details-heading">Customer</h2><p>Contact and fulfilment details.</p></div></div>
                <dl class="order-show-details">
                    <div><dt>Name</dt><dd>{{ $order->customer_name }}</dd></div>
                    <div><dt>Email</dt><dd><a href="mailto:{{ $order->email }}">{{ $order->email }}</a></dd></div>
                    <div><dt>Phone</dt><dd><a href="tel:{{ $order->phone }}">{{ $order->phone }}</a></dd></div>
                    <div><dt>Fulfilment</dt><dd>{{ $order->delivery_method === 'home' ? 'Home delivery' : 'Self-collection' }}</dd></div>
                    @if ($order->delivery_method === 'home')
                        <div><dt>Address</dt><dd>{{ $order->delivery_address ?: 'Not provided' }}</dd></div>
                    @endif
                    @if ($order->notes)
                        <div><dt>Notes</dt><dd>{{ $order->notes }}</dd></div>
                    @endif
                    <div><dt>Sold by</dt><dd>{{ $order->seller?->name ?? 'Unassigned' }}</dd></div>
                </dl>
            </section>

            <section class="card admin-panel" aria-labelledby="payment-details-heading">
                <div class="admin-panel-heading"><div><h2 id="payment-details-heading">Payment</h2><p>{{ $order->paid_at ? 'Paid '.$order->paid_at->format('d M Y · H:i') : 'Payment pending' }}</p></div></div>
                <dl class="order-show-details">
                    <div><dt>Method</dt><dd>{{ $order->payment_provider === 'duitnow_online' ? 'DuitNow Online' : ($order->payment_provider === 'qr' ? 'DuitNow on Delivery' : ucfirst($order->payment_provider)) }}</dd></div>
                    <div><dt>Commission</dt><dd>RM {{ number_format($order->commission_total, 2) }}</dd></div>
                </dl>
                @if ($order->payment_provider === 'qr' && ! $order->paid_at && $paymentQrImage)
                    <img class="order-show-qr" src="{{ asset($paymentQrImage) }}" alt="DuitNow QR payment code">
                @endif
                @if ($order->payment_provider === 'duitnow_online' && $order->payment_proof_path)
                    <a class="button button-outline order-payment-proof-link" href="{{ asset($order->payment_proof_path) }}" target="_blank" rel="noopener noreferrer">
                        <i class="bi bi-image"></i> View uploaded payment proof
                    </a>
                    <img class="order-show-qr" src="{{ asset($order->payment_proof_path) }}" alt="Uploaded DuitNow payment proof">
                @endif
                <div class="order-show-actions">
                    @if ($order->paid_at)
                        <a class="button button-outline" href="{{ route('admin.orders.receipt', $order) }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-file-earmark-pdf"></i> Receipt PDF</a>
                    @else
                        <span class="order-detail-unavailable">Receipt PDF is available after payment.</span>
                    @endif
                    @if ($order->paid_at && $order->delivery_method === 'home')
                        <a class="button button-outline" href="{{ route('admin.orders.waybill', $order) }}"><i class="bi bi-box-seam"></i> Download waybill</a>
                    @elseif ($order->delivery_method === 'home')
                        <span class="order-detail-unavailable">Waybill is available after payment.</span>
                    @else
                        <span class="order-detail-unavailable">Waybills are only available for home delivery.</span>
                    @endif
                    @if ($order->delivery_method === 'home' && $order->delivery_latitude !== null && $order->delivery_longitude !== null)
                        <a class="button button-outline" href="https://www.openstreetmap.org/?mlat={{ $order->delivery_latitude }}&amp;mlon={{ $order->delivery_longitude }}#map=18/{{ $order->delivery_latitude }}/{{ $order->delivery_longitude }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-geo-alt"></i> Open delivery pin</a>
                    @endif
                </div>
            </section>
        </aside>
    </div>
@endsection
