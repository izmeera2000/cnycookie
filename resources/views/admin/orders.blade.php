@extends('layouts.admin')

@section('title', 'Orders')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">{{ $status ? ucfirst(str_replace('_', ' ', $status)).' orders' : 'All orders' }}</h1>
            <p class="page-subtitle">Manage the orders in this stage. Use the Orders menu to switch between order functions.</p>
        </div>
        <a class="button button-red admin-header-button" href="{{ route('admin.orders.create') }}"><i class="bi bi-plus-lg"></i> Add an order</a>
    </div>

    <section class="card admin-panel">
        <div class="admin-panel-heading"><div><h2>{{ $status ? ucfirst(str_replace('_', ' ', $status)).' orders' : 'All orders' }}</h2><p>{{ $orders->total() }} orders · newest first</p></div></div>
        <form class="row g-2 align-items-end mb-3" action="{{ route('admin.orders') }}" method="get">
            <div class="col-sm-5 col-md-4">
                <label class="form-label" for="order-status-filter">Filter by status</label>
                <select class="form-select" id="order-status-filter" name="status">
                    <option value="">All statuses</option>
                    @foreach (['pending', 'paid', 'preparing', 'ready_for_pickup', 'shipped', 'cancelled'] as $filterStatus)
                        <option value="{{ $filterStatus }}" @selected($status === $filterStatus)>{{ ucfirst(str_replace('_', ' ', $filterStatus)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto"><button class="button button-outline" type="submit">Filter</button></div>
            @if ($status)
                <div class="col-auto"><a class="button button-outline" href="{{ route('admin.orders') }}">Clear filter</a></div>
            @endif
        </form>
        <div class="table-responsive"><table class="table admin-table orders-table align-middle"><thead><tr><th>Order</th><th>Customer</th><th>Buying from</th><th>Cookies</th><th>Placed</th><th>Total</th><th>Commission</th><th>Payment</th><th>Status</th><th>More</th></tr></thead><tbody>
            @forelse ($orders as $order)
                <tr>
                    <td class="order-number">{{ $order->order_number }}<small>{{ $order->email }}</small></td>
                    <td>{{ $order->customer_name }}<small>{{ $order->phone }}</small></td>
                    <td>{{ $order->seller?->name ?? 'Unassigned' }}</td>
                    <td>
                        @php($cookieQuantities = collect($order->items ?? [])->groupBy(fn ($item) => $item['name'] ?? 'Unknown cookie')->map(fn ($items) => $items->sum(fn ($item) => (int) ($item['quantity'] ?? 0))))
                        @foreach ($cookieQuantities as $cookieName => $quantity)
                            <div>{{ $quantity }} × {{ $cookieName }}</div>
                        @endforeach
                    </td>
                    <td>{{ $order->created_at->format('d M · H:i') }}</td>
                    <td>RM {{ number_format($order->total, 2) }}@if ($order->delivery_fee > 0)<small>Includes RM {{ number_format($order->delivery_fee, 2) }} delivery</small>@endif</td>
                    <td>RM {{ number_format($order->commission_total, 2) }}@if (! $order->paid_at)<small>Pending payment</small>@endif</td>
                    <td>
                        @if ($order->payment_provider === 'duitnow_online')
                            DuitNow Online
                            @if ($order->payment_proof_path)
                                <a class="admin-order-qr-link" href="{{ asset($order->payment_proof_path) }}" target="_blank" rel="noopener noreferrer">
                                    <i class="bi bi-image"></i> View proof
                                </a>
                            @endif
                        @elseif ($order->payment_provider === 'qr')
                            DuitNow on Delivery
                            @if (! $order->paid_at && $paymentQrImage)
                                <a class="admin-order-qr-link" href="{{ asset($paymentQrImage) }}" target="_blank" rel="noopener noreferrer">
                                    <img src="{{ asset($paymentQrImage) }}" alt="Show DuitNow QR for {{ $order->order_number }}">
                                </a>
                            @endif
                        @else
                            {{ ucfirst($order->payment_provider) }}
                        @endif
                    </td>
                    <td>
                        <button class="status-pill status-{{ $order->status }} status-modal-trigger" type="button" aria-label="Update status for {{ $order->order_number }}" data-bs-toggle="modal" data-bs-target="#orderDetailsModal{{ $order->id }}">
                            {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                        </button>
                    </td>
                    <td>
                        <button class="order-more-button" type="button" title="See more details" aria-label="See more details for {{ $order->order_number }}" data-bs-toggle="modal" data-bs-target="#orderDetailsModal{{ $order->id }}">
                            <i class="bi bi-three-dots-vertical" aria-hidden="true"></i>
                        </button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="10" class="admin-empty">Your festive orders will show up here.</td></tr>
            @endforelse
        </tbody></table></div>
        @foreach ($orders as $order)
            <div class="modal fade" id="orderDetailsModal{{ $order->id }}" tabindex="-1" aria-labelledby="orderDetailsModalLabel{{ $order->id }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content order-details-modal">
                        <div class="modal-header">
                            <div>
                                <h2 class="modal-title fs-5" id="orderDetailsModalLabel{{ $order->id }}">More order details</h2>
                                <p class="modal-subtitle mb-0">{{ $order->order_number }}</p>
                            </div>
                            <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            @php($statuses = $order->paid_at ? ($order->delivery_method === 'collection' ? ['paid', 'preparing', 'ready_for_pickup'] : ['paid', 'preparing', 'shipped']) : ($order->status === 'cancelled' ? ['cancelled'] : (in_array($order->payment_provider, ['cash', 'qr'], true) ? ['pending', 'paid', 'cancelled'] : ['pending', 'cancelled'])))
                            <form class="order-detail-status-form" action="{{ route('admin.orders.update', $order) }}" method="post">
                                @csrf
                                @method('PATCH')
                                <label class="form-label" for="order-status-{{ $order->id }}">Update status</label>
                                <div class="order-detail-status-controls">
                                    <select class="form-select" id="order-status-{{ $order->id }}" name="status">
                                        @foreach ($statuses as $orderStatus)
                                            <option value="{{ $orderStatus }}" @selected($order->status === $orderStatus)>{{ ucfirst(str_replace('_', ' ', $orderStatus)) }}</option>
                                        @endforeach
                                    </select>
                                    <button class="button button-red" type="submit">Save</button>
                                </div>
                            </form>
                            @if (! $order->paid_at && in_array($order->payment_provider, ['cash', 'qr'], true))
                                <p class="small text-muted mt-2 mb-3">Confirm you received the cash or DuitNow transfer before marking this order paid.</p>
                            @endif
                            <hr>
                            <div class="order-detail-actions">
                                @if ($order->paid_at)
                                    <a class="button button-outline" href="{{ route('admin.orders.receipt', $order) }}" target="_blank" rel="noopener noreferrer">
                                        <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> View receipt PDF
                                    </a>
                                @else
                                    <span class="order-detail-unavailable">Receipt PDF is available after payment.</span>
                                @endif
                                @if ($order->paid_at && $order->delivery_method === 'home')
                                    <a class="button button-outline" href="{{ route('admin.orders.waybill', $order) }}">
                                        <i class="bi bi-box-seam" aria-hidden="true"></i> Download waybill
                                    </a>
                                    @if ($order->delivery_latitude !== null && $order->delivery_longitude !== null)
                                        <a class="button button-outline" href="https://www.openstreetmap.org/?mlat={{ $order->delivery_latitude }}&amp;mlon={{ $order->delivery_longitude }}#map=18/{{ $order->delivery_latitude }}/{{ $order->delivery_longitude }}" target="_blank" rel="noopener noreferrer">
                                            <i class="bi bi-geo-alt" aria-hidden="true"></i> Open delivery pin
                                        </a>
                                    @endif
                                @elseif ($order->delivery_method === 'home')
                                    <span class="order-detail-unavailable">Waybill is available after payment.</span>
                                @else
                                    <span class="order-detail-unavailable">Waybills are only available for home delivery.</span>
                                @endif
                            </div>
                        </div>
                        <div class="modal-footer">
                            <a class="button button-red" href="{{ route('admin.orders.show', $order) }}">
                                <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> View full order
                            </a>
                            <button class="btn btn-light" type="button" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
        <div class="admin-pagination">{{ $orders->links('pagination::bootstrap-5') }}</div>
    </section>
@endsection
