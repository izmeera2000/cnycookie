@extends('layouts.admin')

@section('title', 'Orders')

@section('content')
    <div class="page-header"><div><h1 class="page-title">Festive orders</h1><p class="page-subtitle">Track payments, prep, and the next delivery run.</p></div></div>
    <section class="card admin-panel">
        <div class="admin-panel-heading"><div><h2>All orders</h2><p>{{ $orders->total() }} orders · newest first</p></div></div>
        <div class="table-responsive"><table class="table admin-table orders-table align-middle"><thead><tr><th>Order</th><th>Customer</th><th>Cookies</th><th>Placed</th><th>Total</th><th>Status</th><th>Update</th><th>Receipt</th><th>Waybill</th></tr></thead><tbody>
            @forelse ($orders as $order)
                <tr>
                    <td class="order-number">{{ $order->order_number }}<small>{{ $order->email }}</small></td>
                    <td>{{ $order->customer_name }}<small>{{ $order->phone }}</small></td>
                    <td>{{ collect($order->items)->sum('quantity') }} jars</td>
                    <td>{{ $order->created_at->format('d M · H:i') }}</td>
                    <td>RM {{ number_format($order->total, 2) }}@if ($order->delivery_fee > 0)<small>Includes RM {{ number_format($order->delivery_fee, 2) }} delivery</small>@endif</td>
                    <td><span class="status-pill status-{{ $order->status }}">{{ ucfirst(str_replace('_', ' ', $order->status)) }}</span></td>
                    <td><form class="status-form" action="{{ route('admin.orders.update', $order) }}" method="post">@csrf @method('PATCH')
                        <select name="status" aria-label="Update status for {{ $order->order_number }}">
                            @php($statuses = $order->paid_at ? ($order->delivery_method === 'collection' ? ['paid', 'preparing', 'ready_for_pickup'] : ['paid', 'preparing', 'shipped']) : ($order->status === 'cancelled' ? ['cancelled'] : ['pending', 'cancelled']))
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
                <tr><td colspan="9" class="admin-empty">Your festive orders will show up here.</td></tr>
            @endforelse
        </tbody></table></div>
        <div class="admin-pagination">{{ $orders->links() }}</div>
    </section>
@endsection
