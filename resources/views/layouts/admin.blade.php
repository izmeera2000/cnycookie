<!doctype html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/newlogo.jpeg') }}">
    <link rel="stylesheet" href="{{ asset('vendors/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendors/bootstrap-icons/bootstrap-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}-{{ filesize(public_path('css/admin.css')) }}">
</head>
<body>
    <header class="header">
        <div class="header-left">
            <a href="{{ route('admin.dashboard') }}" class="header-logo"><img class="admin-brand-mark" src="{{ asset('images/newlogo.jpeg') }}" alt=""><span>{{ config('app.name') }}</span></a>
            <button class="sidebar-toggle" type="button" aria-label="Toggle navigation"><i class="bi bi-list"></i></button>
        </div>
        <div class="header-right">
            <div class="header-actions-desktop">
                <a class="header-action" href="{{ route('home') }}" target="_blank" rel="noopener" title="Open storefront"><i class="bi bi-box-arrow-up-right"></i></a>
            </div>
            <div class="dropdown admin-notifications">
                <button class="admin-notification-button" id="admin-notification-button" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Order notifications">
                    <i class="bi bi-bell"></i>
                    <span class="admin-notification-count d-none" id="admin-notification-count" aria-live="polite">0</span>
                </button>
                <div class="dropdown-menu dropdown-menu-end admin-notification-menu" aria-labelledby="admin-notification-button">
                    <div class="admin-notification-menu-header">
                        <h2 class="dropdown-header">Notifications</h2>
                        <button class="admin-mark-notifications-read" id="admin-mark-notifications-read" type="button" disabled>Mark all as read</button>
                    </div>
                    @if (filled(config('services.pusher_beams.instance_id')) && filled(config('services.pusher_beams.secret_key')))
                        <div class="px-3 pb-2">
                            <button class="dropdown-item px-0" id="admin-push-toggle" type="button">Enable browser notifications</button>
                            <small class="text-muted" id="admin-push-status" aria-live="polite">Browser notifications are off.</small>
                        </div>
                    @endif
                    <p class="dropdown-item-text admin-notification-empty" id="admin-notification-empty">Loading notifications...</p>
                    <div id="admin-notification-list"></div>
                </div>
            </div>
            <div class="dropdown">
                <button class="admin-user-label dropdown-toggle" id="adminUserMenu" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu for {{ auth()->user()->name }}">
                    <span class="admin-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end admin-user-menu" aria-labelledby="adminUserMenu">
                    <li><span class="dropdown-header admin-user-name">{{ auth()->user()->name }}</span></li>
                    <li><span class="dropdown-item-text">{{ auth()->user()->email }}</span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form id="admin-logout-form" action="{{ route('admin.logout') }}" method="post">
                            @csrf
                            <button class="dropdown-item admin-logout-button" type="submit"><i class="bi bi-box-arrow-right"></i> Log out</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </header>
    <div class="toast-container position-fixed bottom-0 end-0 p-3" id="admin-order-toast-container" aria-live="polite" aria-atomic="true"></div>

    <aside class="sidebar">
        <div class="sidebar-header">
            <a href="{{ route('admin.dashboard') }}" class="sidebar-logo">
                <img class="admin-brand-mark" src="{{ asset('images/newlogo.jpeg') }}" alt="">
                <span class="sidebar-logo-text"><span class="sidebar-logo-name">{{ config('app.name') }}</span><span class="sidebar-logo-tagline">Admin</span></span>
            </a>
            <button class="sidebar-close" type="button" aria-label="Close navigation"><i class="bi bi-x"></i></button>
        </div>
        <nav class="sidebar-nav">
            <ul class="nav-menu">
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}" data-tooltip="Dashboard"><i class="bi bi-grid-1x2"></i><span>Dashboard</span></a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.products') ? 'active' : '' }}" href="{{ route('admin.products') }}" data-tooltip="Products"><i class="bi bi-box-seam"></i><span>Cookie menu</span></a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.contact-messages*') ? 'active' : '' }}" href="{{ route('admin.contact-messages') }}" data-tooltip="Contact messages"><i class="bi bi-envelope"></i><span>Contact messages</span></a></li>
                @php
                    $ordersMenuActive = request()->routeIs('admin.orders*');
                @endphp
                <li class="nav-item has-submenu {{ $ordersMenuActive ? 'open' : '' }}">
                    <a class="nav-link {{ $ordersMenuActive ? 'active' : '' }}" href="#" aria-expanded="{{ $ordersMenuActive ? 'true' : 'false' }}" data-tooltip="Orders">
                        <i class="bi bi-receipt"></i><span>Orders</span><i class="bi bi-chevron-down nav-arrow"></i>
                    </a>
                    <ul class="nav-submenu {{ $ordersMenuActive ? 'show' : '' }}">
                        <li><a class="nav-link {{ request()->routeIs('admin.orders') && ! request()->query('status') ? 'active' : '' }}" href="{{ route('admin.orders') }}">All orders</a></li>
                        <li><a class="nav-link {{ request()->routeIs('admin.orders') && request()->query('status') === 'pending' ? 'active' : '' }}" href="{{ route('admin.orders', ['status' => 'pending']) }}">Pending payment</a></li>
                        <li><a class="nav-link {{ request()->routeIs('admin.orders') && request()->query('status') === 'paid' ? 'active' : '' }}" href="{{ route('admin.orders', ['status' => 'paid']) }}">Paid</a></li>
                        <li><a class="nav-link {{ request()->routeIs('admin.orders') && request()->query('status') === 'preparing' ? 'active' : '' }}" href="{{ route('admin.orders', ['status' => 'preparing']) }}">Preparing</a></li>
                        <li><a class="nav-link {{ request()->routeIs('admin.orders') && request()->query('status') === 'ready_for_pickup' ? 'active' : '' }}" href="{{ route('admin.orders', ['status' => 'ready_for_pickup']) }}">Ready for pickup</a></li>
                        <li><a class="nav-link {{ request()->routeIs('admin.orders') && request()->query('status') === 'shipped' ? 'active' : '' }}" href="{{ route('admin.orders', ['status' => 'shipped']) }}">Shipped</a></li>
                        <li><a class="nav-link {{ request()->routeIs('admin.orders') && request()->query('status') === 'cancelled' ? 'active' : '' }}" href="{{ route('admin.orders', ['status' => 'cancelled']) }}">Cancelled</a></li>
                        <li><a class="nav-link {{ request()->routeIs('admin.orders.create') ? 'active' : '' }}" href="{{ route('admin.orders.create') }}">Add an order</a></li>
                    </ul>
                </li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.qr-code') ? 'active' : '' }}" href="{{ route('admin.qr-code') }}" data-tooltip="QR code"><i class="bi bi-qr-code-scan"></i><span>QR code</span></a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.notifications.test') ? 'active' : '' }}" href="{{ route('admin.notifications.test') }}" data-tooltip="Notification test"><i class="bi bi-broadcast"></i><span>Notification test</span></a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.receipts.*') ? 'active' : '' }}" href="{{ route('admin.receipts.preview') }}" data-tooltip="Receipt template"><i class="bi bi-file-earmark-pdf"></i><span>Receipt template</span></a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.waybills.*') ? 'active' : '' }}" href="{{ route('admin.waybills.preview') }}" data-tooltip="Waybill template"><i class="bi bi-box-seam"></i><span>Waybill template</span></a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.email-templates.*') ? 'active' : '' }}" href="{{ route('admin.email-templates.preview') }}" data-tooltip="Order email template"><i class="bi bi-envelope-paper"></i><span>Order email template</span></a></li>
            </ul>
        </nav>
        <div class="sidebar-footer"><a href="{{ route('home') }}"><i class="bi bi-arrow-left"></i><span>Back to storefront</span></a></div>
    </aside>
    <div class="sidebar-overlay"></div>
    <main class="main">
        <div class="main-content">
            @php
                $adminBreadcrumbItems = [];
                if (request()->routeIs('admin.dashboard')) {
                    $adminBreadcrumbItems[] = ['label' => 'Dashboard', 'url' => null];
                } else {
                    $adminBreadcrumbItems[] = ['label' => 'Dashboard', 'url' => route('admin.dashboard')];
                    if (request()->routeIs('admin.products')) {
                        $adminBreadcrumbItems[] = ['label' => 'Cookie menu', 'url' => null];
                    } elseif (request()->routeIs('admin.contact-messages.show')) {
                        $adminBreadcrumbItems[] = ['label' => 'Contact messages', 'url' => route('admin.contact-messages')];
                        $adminBreadcrumbItems[] = ['label' => 'Message', 'url' => null];
                    } elseif (request()->routeIs('admin.contact-messages')) {
                        $adminBreadcrumbItems[] = ['label' => 'Contact messages', 'url' => null];
                    } elseif (request()->routeIs('admin.orders.create')) {
                        $adminBreadcrumbItems[] = ['label' => 'Orders', 'url' => route('admin.orders')];
                        $adminBreadcrumbItems[] = ['label' => 'Add an order', 'url' => null];
                    } elseif (request()->routeIs('admin.orders.show')) {
                        $adminBreadcrumbItems[] = ['label' => 'Orders', 'url' => route('admin.orders')];
                        $adminBreadcrumbItems[] = ['label' => 'Order details', 'url' => null];
                    } elseif (request()->routeIs('admin.orders')) {
                        $adminBreadcrumbItems[] = ['label' => 'Orders', 'url' => null];
                    } elseif (request()->routeIs('admin.qr-code')) {
                        $adminBreadcrumbItems[] = ['label' => 'QR code', 'url' => null];
                    } elseif (request()->routeIs('admin.notifications.test')) {
                        $adminBreadcrumbItems[] = ['label' => 'Notification test', 'url' => null];
                    } elseif (request()->routeIs('admin.receipts.preview')) {
                        $adminBreadcrumbItems[] = ['label' => 'Receipt template', 'url' => null];
                    } elseif (request()->routeIs('admin.waybills.preview')) {
                        $adminBreadcrumbItems[] = ['label' => 'Waybill template', 'url' => null];
                    } elseif (request()->routeIs('admin.email-templates.preview')) {
                        $adminBreadcrumbItems[] = ['label' => 'Order email template', 'url' => null];
                    }
                }
            @endphp
            <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                <ol>
                    @foreach ($adminBreadcrumbItems as $breadcrumb)
                        <li>
                            @if ($breadcrumb['url'])
                                <a href="{{ $breadcrumb['url'] }}">{{ $breadcrumb['label'] }}</a>
                            @else
                                <span class="admin-breadcrumb-current" aria-current="page">{{ $breadcrumb['label'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>
            @yield('content')
        </div>
    </main>
    <script src="{{ asset('vendors/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/main.js') }}"></script>
    <script src="{{ asset('assets/js/apps-sidebar-toggle.js') }}"></script>
    @php
        $pusherKey = config('broadcasting.connections.pusher.key');
        $pusherCluster = config('broadcasting.connections.pusher.options.cluster');
        $adminBroadcastConfig = [
            'enabled' => config('broadcasting.default') === 'pusher'
                && filled(config('broadcasting.connections.pusher.app_id'))
                && filled($pusherKey)
                && filled(config('broadcasting.connections.pusher.secret'))
                && filled($pusherCluster),
            'key' => $pusherKey,
            'cluster' => $pusherCluster,
            'authEndpoint' => '/broadcasting/auth',
            'csrfToken' => csrf_token(),
            'notificationsEndpoint' => '/admin/notifications',
            'markNotificationsReadEndpoint' => '/admin/notifications/read',
            'markNotificationReadEndpoint' => '/admin/notifications',
            'beams' => [
                'enabled' => filled(config('services.pusher_beams.instance_id'))
                    && filled(config('services.pusher_beams.secret_key')),
                'instanceId' => config('services.pusher_beams.instance_id'),
                'authEndpoint' => '/admin/beams-auth',
                'userId' => (string) auth()->id(),
                'promptForNotifications' => session()->pull('admin_just_logged_in', false),
            ],
        ];
    @endphp
    @php
        $adminSessionMessages = [];
        if (session('success')) {
            $adminSessionMessages[] = ['message' => session('success'), 'type' => 'success'];
        }
        if (session('error')) {
            $adminSessionMessages[] = ['message' => session('error'), 'type' => 'error'];
        }
        foreach ($errors->all() as $error) {
            $adminSessionMessages[] = ['message' => $error, 'type' => 'error'];
        }
    @endphp
    <script>
        window.adminSessionMessages = @json($adminSessionMessages);
        window.showAdminToast = (message, type = 'success') => {
            const container = document.getElementById('admin-order-toast-container');
            if (!container) {
                return;
            }

            const toast = document.createElement('div');
            toast.className = `toast admin-order-toast ${type === 'error' ? 'admin-session-toast-error' : ''}`;
            toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
            toast.setAttribute('aria-live', type === 'error' ? 'assertive' : 'polite');
            toast.addEventListener('hidden.bs.toast', () => toast.remove(), { once: true });

            const row = document.createElement('div');
            row.className = 'd-flex';
            const body = document.createElement('div');
            body.className = 'toast-body';
            body.textContent = message;
            const close = document.createElement('button');
            close.className = 'btn-close me-2 m-auto';
            close.type = 'button';
            close.setAttribute('data-bs-dismiss', 'toast');
            close.setAttribute('aria-label', 'Dismiss');
            row.append(body, close);
            toast.append(row);
            container.append(toast);
            window.bootstrap.Toast.getOrCreateInstance(toast, { delay: 5000 }).show();
        };

        document.addEventListener('DOMContentLoaded', () => {
            window.adminSessionMessages.forEach(({ message, type }) => window.showAdminToast(message, type));
        });
    </script>
    <script>
        window.adminBroadcastConfig = @json($adminBroadcastConfig);
    </script>
    @vite('resources/js/app.js')
    @stack('scripts')
</body>
</html>
