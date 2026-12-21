@extends('layouts.admin')

@section('title', 'Orders')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Festive orders</h1>
            <p class="page-subtitle">Track payments, prep, and the next delivery run.</p>
        </div>
        <a class="button button-red admin-header-button" href="#manual-order"><i class="bi bi-plus-lg"></i> Add an order</a>
    </div>

    @if ($createdOrder)
        <section class="card admin-panel mb-4" aria-labelledby="created-order-heading">
            <div class="admin-panel-heading">
                <div>
                    <h2 id="created-order-heading">Order {{ $createdOrder->order_number }} created</h2>
                    <p>Total: RM {{ number_format($createdOrder->total, 2) }} · {{ $createdOrder->payment_provider === 'qr' ? 'DuitNow QR' : 'Cash' }} · Payment pending</p>
                </div>
            </div>
            @if ($createdOrder->payment_provider === 'qr' && $paymentQrImage)
                <div class="admin-order-qr">
                    <img src="{{ asset($paymentQrImage) }}" alt="Your DuitNow QR payment code">
                    <p class="mb-0">Show this QR code to the customer. Confirm the transfer in your DuitNow account before marking the order paid.</p>
                </div>
            @endif
        </section>
    @endif

    <section class="card admin-panel mb-4" id="manual-order">
        <div class="admin-panel-heading">
            <div>
                <h2>Add a face-to-face order</h2>
                <p>Choose cookies and enter the customer's details. Orders stay unpaid until you confirm cash or DuitNow QR payment.</p>
            </div>
        </div>
        <form action="{{ route('admin.orders.store') }}" method="post">
            @csrf
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label" for="manual-customer-name">Customer name</label>
                    <input class="form-control" id="manual-customer-name" name="customer_name" value="{{ old('customer_name') }}" maxlength="120" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="manual-email">Email address</label>
                    <input class="form-control" id="manual-email" type="email" name="email" value="{{ old('email') }}" maxlength="255" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="manual-phone">Phone number</label>
                    <input class="form-control" id="manual-phone" name="phone" value="{{ old('phone') }}" maxlength="40" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="manual-delivery-method">Fulfilment</label>
                    <select class="form-select" id="manual-delivery-method" name="delivery_method" required>
                        <option value="collection" @selected(old('delivery_method', 'collection') === 'collection')>Self-collection (Free)</option>
                        <option value="home" @selected(old('delivery_method') === 'home')>Home delivery (RM {{ number_format((float) config('storefront.delivery_fee', 8), 2) }})</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="manual-payment-method">Payment</label>
                    <select class="form-select" id="manual-payment-method" name="payment_method" required>
                        <option value="cash" @selected(old('payment_method', 'cash') === 'cash')>Cash</option>
                        <option value="qr" @selected(old('payment_method') === 'qr') @disabled(! filled($paymentQrImage))>DuitNow QR{{ filled($paymentQrImage) ? '' : ' (configure QR image first)' }}</option>
                    </select>
                </div>
                <div class="col-md-4" id="manual-delivery-address-field" @if (old('delivery_method', 'collection') !== 'home') hidden @endif>
                    <label class="form-label" for="manual-delivery-address">Delivery address</label>
                    <textarea class="form-control" id="manual-delivery-address" name="delivery_address" rows="2" maxlength="1000">{{ old('delivery_address') }}</textarea>
                </div>
                <div class="col-12">
                    <label class="form-label" for="manual-notes">Order notes <span class="text-muted">(optional)</span></label>
                    <textarea class="form-control" id="manual-notes" name="notes" rows="2" maxlength="1000">{{ old('notes') }}</textarea>
                </div>
            </div>

            @if (filled($paymentQrImage))
                <div class="admin-order-qr mb-4">
                    <img src="{{ asset($paymentQrImage) }}" alt="Your DuitNow QR payment code">
                    <p class="mb-0">Show this QR code to the customer and confirm the transfer before marking their order paid.</p>
                </div>
            @else
                <p class="small text-muted">To enable DuitNow QR orders, place your merchant QR image under <code>public</code> and set <code>FACE_TO_FACE_QR_IMAGE</code> in <code>.env</code>.</p>
            @endif

            <h3 class="h6 mb-2">Cookies in this order</h3>
            @if ($products->isNotEmpty())
                <div class="table-responsive mb-3">
                    <table class="table admin-table align-middle mb-0">
                        <thead><tr><th>Cookie</th><th>Price</th><th>In stock</th><th>Quantity</th></tr></thead>
                        <tbody>
                            @foreach ($products as $product)
                                <tr>
                                    <td>{{ $product->name }}</td>
                                    <td>RM {{ number_format($product->price, 2) }}</td>
                                    <td>{{ $product->stock }}</td>
                                    <td>
                                        <input class="form-control" type="number" name="items[{{ $product->id }}]"
                                            value="{{ old('items.'.$product->id, 0) }}" min="0" max="{{ $product->stock }}"
                                            step="1" aria-label="Quantity of {{ $product->name }}">
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted">There are no active cookies with stock available to add.</p>
            @endif

            <button class="button button-red" type="submit" @disabled($products->isEmpty())>Create order</button>
        </form>
    </section>

    <section class="card admin-panel">
        <div class="admin-panel-heading"><div><h2>All orders</h2><p>{{ $orders->total() }} orders · newest first</p></div></div>
        <div class="table-responsive"><table class="table admin-table orders-table align-middle"><thead><tr><th>Order</th><th>Customer</th><th>Buying from</th><th>Cookies</th><th>Placed</th><th>Total</th><th>Commission</th><th>Payment</th><th>Status</th><th>Update</th><th>Receipt</th><th>Waybill</th></tr></thead><tbody>
            @forelse ($orders as $order)
                <tr>
                    <td class="order-number">{{ $order->order_number }}<small>{{ $order->email }}</small></td>
                    <td>{{ $order->customer_name }}<small>{{ $order->phone }}</small></td>
                    <td>{{ $order->seller?->name ?? 'Unassigned' }}</td>
                    <td>{{ collect($order->items)->sum('quantity') }} jars</td>
                    <td>{{ $order->created_at->format('d M · H:i') }}</td>
                    <td>RM {{ number_format($order->total, 2) }}@if ($order->delivery_fee > 0)<small>Includes RM {{ number_format($order->delivery_fee, 2) }} delivery</small>@endif</td>
                    <td>RM {{ number_format($order->commission_total, 2) }}@if (! $order->paid_at)<small>Pending payment</small>@endif</td>
                    <td>
                        @if ($order->payment_provider === 'qr')
                            DuitNow QR
                            @if (! $order->paid_at && $paymentQrImage)
                                <a class="admin-order-qr-link" href="{{ asset($paymentQrImage) }}" target="_blank" rel="noopener noreferrer">
                                    <img src="{{ asset($paymentQrImage) }}" alt="Show DuitNow QR for {{ $order->order_number }}">
                                </a>
                            @endif
                        @else
                            {{ ucfirst($order->payment_provider) }}
                        @endif
                    </td>
                    <td><span class="status-pill status-{{ $order->status }}">{{ ucfirst(str_replace('_', ' ', $order->status)) }}</span></td>
                    <td><form class="status-form" action="{{ route('admin.orders.update', $order) }}" method="post">@csrf @method('PATCH')
                        <select name="status" aria-label="Update status for {{ $order->order_number }}">
                            @php($statuses = $order->paid_at ? ($order->delivery_method === 'collection' ? ['paid', 'preparing', 'ready_for_pickup'] : ['paid', 'preparing', 'shipped']) : ($order->status === 'cancelled' ? ['cancelled'] : (in_array($order->payment_provider, ['cash', 'qr'], true) ? ['pending', 'paid', 'cancelled'] : ['pending', 'cancelled'])))
                            @foreach ($statuses as $status)<option value="{{ $status }}" @selected($order->status === $status)>{{ ucfirst(str_replace('_', ' ', $status)) }}</option>@endforeach
                        </select><button class="button button-outline button-small" type="submit">Save</button>
                    </form></td>
                    <td>@if ($order->paid_at)<a class="admin-row-link" href="{{ route('admin.orders.receipt', $order) }}" target="_blank">PDF ↗</a>@else<span class="text-muted">Pending</span>@endif</td>
                    <td>
                        @if ($order->paid_at && $order->delivery_method === 'home')
                            <a class="admin-row-link" href="{{ route('admin.orders.waybill', $order) }}">PDF ↓</a>
                            @if ($order->delivery_latitude !== null && $order->delivery_longitude !== null)
                                <a class="admin-row-link" href="https://www.openstreetmap.org/?mlat={{ $order->delivery_latitude }}&amp;mlon={{ $order->delivery_longitude }}#map=18/{{ $order->delivery_latitude }}/{{ $order->delivery_longitude }}" target="_blank" rel="noopener noreferrer">Pin ↗</a>
                            @endif
                        @else
                            <span class="text-muted">{{ $order->delivery_method === 'home' ? 'Pending' : 'Collection' }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="12" class="admin-empty">Your festive orders will show up here.</td></tr>
            @endforelse
        </tbody></table></div>
        <div class="admin-pagination">{{ $orders->links() }}</div>
    </section>
    <script>
        const fulfilment = document.getElementById('manual-delivery-method');
        const deliveryAddressField = document.getElementById('manual-delivery-address-field');
        const deliveryAddress = document.getElementById('manual-delivery-address');

        function updateManualDeliveryFields() {
            const isHomeDelivery = fulfilment.value === 'home';
            deliveryAddressField.hidden = !isHomeDelivery;
            deliveryAddress.required = isHomeDelivery;
        }

        fulfilment.addEventListener('change', updateManualDeliveryFields);
        updateManualDeliveryFields();
    </script>
@endsection
