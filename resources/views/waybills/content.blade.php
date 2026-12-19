<header>
    <table class="waybill-header">
        <tr>
            <td class="waybill-brand">
                <img class="waybill-logo" src="{{ $logoDataUri ?? asset('images/tsiahjiuzhi-logo.svg') }}" alt="">
                <span>{{ config('app.name') }}</span>
                <small>Festive cookie delivery</small>
            </td>
            <td class="waybill-title">
                <h1>WAYBILL</h1>
                <p>Packing slip · No prices shown</p>
            </td>
        </tr>
    </table>
</header>

<table class="waybill-addresses">
    <tr>
        <td>
            <span class="waybill-label">SHIP TO</span>
            <strong>{{ $order->customer_name }}</strong>
            <span>{{ $order->phone }}</span>
            <span>{{ $order->delivery_address }}</span>
            @if ($order->delivery_latitude !== null && $order->delivery_longitude !== null)
                <span><a href="https://www.openstreetmap.org/?mlat={{ $order->delivery_latitude }}&amp;mlon={{ $order->delivery_longitude }}#map=18/{{ $order->delivery_latitude }}/{{ $order->delivery_longitude }}" style="color:#a51d24;">Open pinned location in OpenStreetMap</a></span>
            @endif
        </td>
        <td>
            <span class="waybill-label">DELIVERY</span>
            <strong>Home delivery</strong>
            <span>Carrier: __________________________</span>
            <span>Tracking number: __________________</span>
        </td>
    </tr>
</table>

<table class="waybill-meta">
    <tr>
        <th>Order number</th>
        <td>{{ $order->order_number }}</td>
        <th>Order date</th>
        <td>{{ $order->created_at?->format('d M Y') ?? 'Sample order' }}</td>
    </tr>
</table>

<table class="waybill-items">
    <thead>
        <tr>
            <th>Cookie</th>
            <th>Package</th>
            <th>Quantity</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($order->items ?? [] as $item)
            <tr>
                <td>{{ $item['name'] }}</td>
                <td>Cookie jar</td>
                <td>{{ $item['quantity'] }} jar(s)</td>
            </tr>
        @endforeach
    </tbody>
</table>

@if ($order->notes)
    <div class="waybill-notes">
        <strong>Packing notes</strong>
        {{ $order->notes }}
    </div>
@endif

<table class="waybill-signatures">
    <tr>
        <td>Packed by: ____________________</td>
        <td>Handed to carrier: ____________________</td>
        <td>Received by: ____________________</td>
    </tr>
</table>

<footer class="waybill-footer">
    Please handle carefully. This waybill is for fulfilment and contains no item prices.
</footer>
