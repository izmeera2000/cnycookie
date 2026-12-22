@extends('layouts.admin')

@section('title', 'Add an order')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Add an order</h1>
            <p class="page-subtitle">Create a face-to-face order and record the customer's fulfilment and payment details.</p>
        </div>
        <a class="button button-outline admin-header-button" href="{{ route('admin.orders') }}"><i class="bi bi-arrow-left"></i> All orders</a>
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

    <section class="card admin-panel">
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
