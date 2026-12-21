<!doctype html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/tsiahjiuzhi-logo.svg') }}">
    <link rel="stylesheet" href="{{ asset('easyadmin/vendors/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('easyadmin/vendors/bootstrap-icons/bootstrap-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('easyadmin/assets/css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}-{{ filesize(public_path('css/admin.css')) }}">
</head>
<body>
    <header class="header">
        <div class="header-left">
            <a href="{{ route('admin.dashboard') }}" class="header-logo"><img class="admin-brand-mark" src="{{ asset('images/tsiahjiuzhi-logo.svg') }}" alt=""><span>{{ config('app.name') }}</span></a>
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
                    <h2 class="dropdown-header">Notifications</h2>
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
                <button class="admin-user-label dropdown-toggle" id="adminUserMenu" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="admin-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                    <span>{{ auth()->user()->name }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end admin-user-menu" aria-labelledby="adminUserMenu">
                    <li><span class="dropdown-header">Signed in as</span></li>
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
    <div class="toast-container position-fixed top-0 end-0 p-3" id="admin-order-toast-container" aria-live="polite" aria-atomic="true"></div>

    <aside class="sidebar">
        <div class="sidebar-header">
            <a href="{{ route('admin.dashboard') }}" class="sidebar-logo">
                <img class="admin-brand-mark" src="{{ asset('images/tsiahjiuzhi-logo.svg') }}" alt="">
                <span class="sidebar-logo-text"><span class="sidebar-logo-name">{{ config('app.name') }}</span><span class="sidebar-logo-tagline">Admin</span></span>
            </a>
            <button class="sidebar-close" type="button" aria-label="Close navigation"><i class="bi bi-x"></i></button>
        </div>
        <nav class="sidebar-nav">
            <ul class="nav-menu">
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}" data-tooltip="Dashboard"><i class="bi bi-grid-1x2"></i><span>Dashboard</span></a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.products') ? 'active' : '' }}" href="{{ route('admin.products') }}" data-tooltip="Products"><i class="bi bi-box-seam"></i><span>Cookie menu</span></a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.orders') ? 'active' : '' }}" href="{{ route('admin.orders') }}" data-tooltip="Orders"><i class="bi bi-receipt"></i><span>Orders</span></a></li>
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
            @if (session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
            @if ($errors->any())<div class="alert alert-danger">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
            @yield('content')
        </div>
    </main>
    <script src="{{ asset('easyadmin/vendors/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('easyadmin/assets/js/main.js') }}"></script>
    <script src="{{ asset('easyadmin/assets/js/apps-sidebar-toggle.js') }}"></script>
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
            'beams' => [
                'enabled' => filled(config('services.pusher_beams.instance_id'))
                    && filled(config('services.pusher_beams.secret_key')),
                'instanceId' => config('services.pusher_beams.instance_id'),
                'authEndpoint' => '/admin/beams-auth',
                'userId' => (string) auth()->id(),
            ],
        ];
    @endphp
    <script>
        window.adminBroadcastConfig = @json($adminBroadcastConfig);
    </script>
    @vite('resources/js/app.js')
    @stack('scripts')
</body>
</html>
