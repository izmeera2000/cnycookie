@extends('layouts.admin')

@section('title', 'Store dashboard')

@section('content')
    <div class="page-header">
        <div><h1 class="page-title">Good day, {{ Str::before(auth()->user()->name, ' ') }} <span class="dashboard-wave">✿</span></h1><p class="page-subtitle">A little look at how your cookie house is doing.</p></div>
    </div>
    <div class="dashboard-grid dashboard-grid-4 admin-stats">
        <article class="card widget-stat"><div class="widget-stat-header"><div><div class="widget-stat-value">RM {{ number_format($sales, 2) }}</div><div class="widget-stat-label">Paid sales</div></div><div class="widget-stat-icon primary"><i class="bi bi-currency-exchange"></i></div></div><div class="widget-stat-footer"><span>All-time confirmed payments</span></div></article>
        <article class="card widget-stat"><div class="widget-stat-header"><div><div class="widget-stat-value">RM {{ number_format($commissionEarnings, 2) }}</div><div class="widget-stat-label">Your commissions</div></div><div class="widget-stat-icon success"><i class="bi bi-percent"></i></div></div><div class="widget-stat-footer"><span>Commission from your paid orders</span></div></article>
        <article class="card widget-stat"><div class="widget-stat-header"><div><div class="widget-stat-value">{{ number_format($orderCount) }}</div><div class="widget-stat-label">Orders</div></div><div class="widget-stat-icon success"><i class="bi bi-bag-check"></i></div></div><div class="widget-stat-footer"><span>Every order placed</span></div></article>
        <article class="card widget-stat"><div class="widget-stat-header"><div><div class="widget-stat-value">{{ number_format($pendingCount) }}</div><div class="widget-stat-label">Awaiting payment</div></div><div class="widget-stat-icon warning"><i class="bi bi-hourglass-split"></i></div></div><div class="widget-stat-footer"><span>Check payment status</span></div></article>
    </div>
    <div class="dashboard-grid dashboard-grid-2 admin-panels">
        <section class="card admin-panel"><div class="admin-panel-heading"><div><h2>Sales at a glance</h2><p>Confirmed orders · last 7 days</p></div><span class="panel-icon"><i class="bi bi-graph-up-arrow"></i></span></div><div id="salesChart" class="sales-chart"></div></section>
        <section class="card admin-panel"><div class="admin-panel-heading"><div><h2>Low on the shelf</h2><p>Fresh batches to plan for</p></div><a href="{{ route('admin.products') }}">Manage menu →</a></div>
            @forelse ($lowStock as $product)
                <div class="stock-row"><span class="stock-cookie">🍪</span><span class="stock-name">{{ $product->name }}<small>{{ $product->category }}</small></span><strong class="{{ $product->stock <= 3 ? 'stock-critical' : '' }}">{{ $product->stock }} left</strong></div>
            @empty
                <div class="admin-empty">All your cookie jars are nicely stocked.</div>
            @endforelse
        </section>
    </div>
    <section class="card admin-panel recent-orders">
        <div class="admin-panel-heading"><div><h2>Recent orders</h2><p>The latest from your cookie house</p></div><a href="{{ route('admin.orders') }}">View all orders →</a></div>
        <div class="table-responsive"><table class="table admin-table align-middle"><thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>
            @forelse ($orders as $order)
                <tr><td class="order-number">{{ $order->order_number }}</td><td>{{ $order->customer_name }}</td><td>{{ $order->created_at->format('d M Y') }}</td><td>RM {{ number_format($order->total, 2) }}</td><td><span class="status-pill status-{{ $order->status }}">{{ ucfirst($order->status) }}</span></td><td><a class="admin-row-link" href="{{ route('admin.orders.show', $order) }}">View</a></td></tr>
            @empty
                <tr><td colspan="6" class="admin-empty">Your first festive order will appear here.</td></tr>
            @endforelse
        </tbody></table></div>
    </section>
    <section class="card admin-panel recent-orders">
        <div class="admin-panel-heading"><div><h2>Recent contact messages</h2><p>{{ $unreadContactCount }} unread</p></div><a href="{{ route('admin.contact-messages') }}">View all messages →</a></div>
        <div class="table-responsive"><table class="table admin-table align-middle"><thead><tr><th>Name</th><th>Email</th><th>Date</th><th>Status</th><th></th></tr></thead><tbody>
            @forelse ($recentContactMessages as $contactMessage)
                <tr><td>{{ $contactMessage->name }}</td><td>{{ $contactMessage->email }}</td><td>{{ $contactMessage->created_at->format('d M Y') }}</td><td><span class="status-pill {{ $contactMessage->read_at ? 'status-paid' : 'status-pending' }}">{{ $contactMessage->read_at ? 'Read' : 'Unread' }}</span></td><td><a class="admin-row-link" href="{{ route('admin.contact-messages.show', $contactMessage) }}">View</a></td></tr>
            @empty
                <tr><td colspan="5" class="admin-empty">No contact messages yet.</td></tr>
            @endforelse
        </tbody></table></div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('vendors/apexcharts/apexcharts.min.js') }}"></script>
    <script>
        const chartData = @json($chartOrders);
        const chartLabels = Array.from({length: 7}, (_, index) => {
            const day = new Date();
            day.setDate(day.getDate() - 6 + index);
            return day.toLocaleDateString('en-MY', {weekday: 'short'});
        });
        const formatDate = (day) => [day.getFullYear(), String(day.getMonth() + 1).padStart(2, '0'), String(day.getDate()).padStart(2, '0')].join('-');
        const sales = new Map(chartData.map((item) => [item.day, Number(item.total)]));
        const chartValues = Array.from({length: 7}, (_, index) => {
            const day = new Date();
            day.setDate(day.getDate() - 6 + index);
            return sales.get(formatDate(day)) || 0;
        });
        new ApexCharts(document.querySelector('#salesChart'), {
            chart: {type: 'area', height: 245, toolbar: {show: false}, fontFamily: 'Inter, sans-serif'},
            series: [{name: 'Paid sales', data: chartValues}],
            xaxis: {categories: chartLabels, labels: {style: {colors: '#89756e'}}},
            yaxis: {min: 0, max: Math.max(...chartValues, 1), tickAmount: 4, labels: {formatter: (value) => 'RM ' + value.toFixed(0), style: {colors: '#89756e'}}},
            colors: ['#a93450'],
            stroke: {curve: 'smooth', width: 3},
            fill: {type: 'gradient', gradient: {opacityFrom: .28, opacityTo: .02}},
            dataLabels: {enabled: false},
            grid: {borderColor: '#f0e5df'},
            tooltip: {y: {formatter: (value) => 'RM ' + value.toFixed(2)}}
        }).render();
    </script>
@endpush
