@extends('layouts.admin')

@section('title', 'Add an order')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Add an order</h1>
            <p class="page-subtitle">Create a face-to-face order and record the customer's fulfilment and payment details.</p>
        </div>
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

    <section class="card admin-panel manual-order-panel">
        <div class="admin-panel-heading">
            <div>
                <h2>Add a face-to-face order</h2>
                <p>Choose cookies and enter the customer's details. Orders stay unpaid until you confirm cash or DuitNow QR payment.</p>
            </div>
        </div>
        @if ($errors->any())
            <div class="alert alert-danger manual-order-errors" role="alert">
                <strong>Please check the order details.</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="manual-order-form" action="{{ route('admin.orders.store') }}" method="post">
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

            <div class="manual-order-layout">
                <div class="manual-order-products">
                    <div class="manual-order-section-heading">
                        <div>
                            <h3>Cookies in this order</h3>
                            <p>Choose a cookie, then set its quantity.</p>
                        </div>
                        <span class="manual-order-selection-count" id="manual-order-selection-count">0 selected</span>
                    </div>
                    @if ($products->isNotEmpty())
                        <div class="manual-order-product-grid">
                            @foreach ($products as $product)
                                @php
                                    $quantity = (int) old('items.'.$product->id, 0);
                                @endphp
                                <article class="manual-order-product" data-product-card data-price="{{ $product->price }}" data-name="{{ $product->name }}">
                                    <div class="manual-order-product-image">
                                        @if (filled($product->image_url))
                                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy">
                                        @else
                                            <i class="bi bi-cookie" aria-hidden="true"></i>
                                        @endif
                                    </div>
                                    <div class="manual-order-product-copy">
                                        <div>
                                            <h4>{{ $product->name }}</h4>
                                            <p class="manual-order-product-price">RM {{ number_format($product->price, 2) }}</p>
                                        </div>
                                        <span class="manual-order-stock">{{ $product->stock }} in stock</span>
                                        <div class="manual-order-quantity">
                                            <button type="button" data-quantity-action="decrease" aria-label="Decrease quantity of {{ $product->name }}">
                                                <i class="bi bi-dash" aria-hidden="true"></i>
                                            </button>
                                            <input type="number" name="items[{{ $product->id }}]"
                                                value="{{ $quantity }}" min="0" max="{{ $product->stock }}"
                                                step="1" aria-label="Quantity of {{ $product->name }}" data-quantity-input>
                                            <button type="button" data-quantity-action="increase" aria-label="Increase quantity of {{ $product->name }}">
                                                <i class="bi bi-plus" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <p class="text-muted">There are no active cookies with stock available to add.</p>
                    @endif
                </div>

                <aside class="manual-order-summary" aria-labelledby="manual-order-summary-heading">
                    <h3 id="manual-order-summary-heading">Order summary</h3>
                    <div class="manual-order-summary-items" id="manual-order-summary-items" aria-live="polite">
                        <p>No cookies selected yet.</p>
                    </div>
                    <dl class="manual-order-totals">
                        <div><dt>Subtotal</dt><dd id="manual-order-subtotal">RM 0.00</dd></div>
                        <div id="manual-order-discount-row" hidden><dt>Bundle saving</dt><dd id="manual-order-discount">-RM 0.00</dd></div>
                        <div><dt>Delivery</dt><dd id="manual-order-delivery">RM 0.00</dd></div>
                        <div class="manual-order-total"><dt>Total</dt><dd id="manual-order-total">RM 0.00</dd></div>
                    </dl>
                    <div class="manual-order-submit-row">
                        <div>
                            <span>Order total</span>
                            <strong id="manual-order-submit-total">RM 0.00</strong>
                        </div>
                        <button class="button button-red" type="submit" @disabled($products->isEmpty())>
                            <i class="bi bi-check-circle" aria-hidden="true"></i>
                            Create order
                        </button>
                    </div>
                </aside>
            </div>
        </form>
    </section>
    <script>
        const fulfilment = document.getElementById('manual-delivery-method');
        const deliveryAddressField = document.getElementById('manual-delivery-address-field');
        const deliveryAddress = document.getElementById('manual-delivery-address');
        const deliveryFee = {{ (float) config('storefront.delivery_fee', 8) }};
        const productCards = Array.from(document.querySelectorAll('[data-product-card]'));
        const summaryItems = document.getElementById('manual-order-summary-items');
        const selectionCount = document.getElementById('manual-order-selection-count');
        const formatCurrency = (amount) => `RM ${amount.toFixed(2)}`;

        function updateManualDeliveryFields() {
            const isHomeDelivery = fulfilment.value === 'home';
            deliveryAddressField.hidden = !isHomeDelivery;
            deliveryAddress.required = isHomeDelivery;
            updateManualOrderSummary();
        }

        function updateManualOrderSummary() {
            let subtotalCents = 0;
            let quantityTotal = 0;
            const selectedItems = [];

            productCards.forEach((card) => {
                const input = card.querySelector('[data-quantity-input]');
                const quantity = Math.floor(Math.max(0, Math.min(Number(input.max), Number(input.value) || 0)));
                const priceCents = Math.round(Number(card.dataset.price) * 100);

                input.value = quantity;
                if (quantity > 0) {
                    subtotalCents += priceCents * quantity;
                    quantityTotal += quantity;
                    selectedItems.push({
                        name: card.dataset.name,
                        quantity,
                        lineTotal: (priceCents * quantity) / 100,
                    });
                }
            });

            const discountCents = quantityTotal >= 3
                ? Math.min(500, Math.max(0, subtotalCents - quantityTotal))
                : 0;
            const deliveryCents = fulfilment.value === 'home'
                ? Math.round(deliveryFee * 100)
                : 0;
            const totalCents = subtotalCents - discountCents + deliveryCents;

            selectionCount.textContent = `${quantityTotal} selected`;
            summaryItems.replaceChildren();
            if (selectedItems.length) {
                selectedItems.forEach((item) => {
                    const row = document.createElement('div');
                    const name = document.createElement('span');
                    const lineTotal = document.createElement('strong');
                    name.textContent = `${item.quantity} × ${item.name}`;
                    lineTotal.textContent = formatCurrency(item.lineTotal);
                    row.append(name, lineTotal);
                    summaryItems.append(row);
                });
            } else {
                const empty = document.createElement('p');
                empty.textContent = 'No cookies selected yet.';
                summaryItems.append(empty);
            }
            document.getElementById('manual-order-subtotal').textContent = formatCurrency(subtotalCents / 100);
            document.getElementById('manual-order-discount').textContent = `-${formatCurrency(discountCents / 100)}`;
            document.getElementById('manual-order-discount-row').hidden = discountCents === 0;
            document.getElementById('manual-order-delivery').textContent = formatCurrency(deliveryCents / 100);
            document.getElementById('manual-order-total').textContent = formatCurrency(totalCents / 100);
            document.getElementById('manual-order-submit-total').textContent = formatCurrency(totalCents / 100);
        }

        fulfilment.addEventListener('change', updateManualDeliveryFields);
        productCards.forEach((card) => {
            const input = card.querySelector('[data-quantity-input]');
            card.querySelectorAll('[data-quantity-action]').forEach((button) => {
                button.addEventListener('click', () => {
                    const step = button.dataset.quantityAction === 'increase' ? 1 : -1;
                    input.value = Math.max(0, Math.min(Number(input.max), (Number(input.value) || 0) + step));
                    updateManualOrderSummary();
                });
            });
            input.addEventListener('input', updateManualOrderSummary);
        });
        updateManualDeliveryFields();
    </script>
@endsection
