<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name')) · {{ config('app.name') }}</title>
    <meta name="description" content="@yield('meta_description', 'Handmade Chinese New Year cookies and festive gift bundles from Tsiahjiuzhi, baked fresh in Malaysia for the 2027 Year of the Fire Goat.')">
    <meta name="robots" content="@yield('meta_robots', 'index,follow')">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta name="theme-color" content="#a93450">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:title" content="@yield('title', config('app.name')) · {{ config('app.name') }}">
    <meta property="og:description" content="@yield('meta_description', 'Handmade Chinese New Year cookies and festive gift bundles from Tsiahjiuzhi, baked fresh in Malaysia for the 2027 Year of the Fire Goat.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('images/newlogo.jpeg') }}">
    <meta property="og:image:alt" content="Food Just Know homemade cookies logo">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="@yield('title', config('app.name')) · {{ config('app.name') }}">
    <meta name="twitter:description" content="@yield('meta_description', 'Handmade Chinese New Year cookies and festive gift bundles from Tsiahjiuzhi, baked fresh in Malaysia for the 2027 Year of the Fire Goat.')">
    <meta name="twitter:image" content="{{ asset('images/newlogo.jpeg') }}">
    <link rel="icon" type="image/jpeg" href="{{ asset('images/newlogo.jpeg') }}">
    <link rel="preconnect" href="https://images.unsplash.com">
    <link rel="stylesheet" href="{{ asset('css/storefront.css') }}?v={{ filemtime(public_path('css/storefront.css')) }}-{{ filesize(public_path('css/storefront.css')) }}">
    @stack('head')
    <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@type": "WebSite",
            "name": @json(config('app.name')),
            "url": @json(route('home')),
            "inLanguage": "en-MY",
            "publisher": {
                "@type": "Organization",
                "name": @json(config('app.name')),
                "logo": {
                    "@type": "ImageObject",
                    "url": @json(asset('images/newlogo.jpeg'))
                }
            }
        }
    </script>
</head>
<body class="{{ request()->routeIs('checkout.show') ? 'is-checkout ' : '' }}{{ request()->routeIs('cart.index', 'checkout.show') ? 'has-mobile-summary' : '' }}">
    <header class="store-header">
        <div class="container header-inner">
            <a class="brand" href="{{ route('home') }}"><img class="brand-mark" src="{{ asset('images/newlogo.jpeg') }}" alt=""><span>{{ config('app.name') }}</span></a>
            <nav class="store-nav" aria-label="Main navigation">
                <a class="{{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">
                    <svg class="store-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7M5 9v12h14V9M9 21v-7h6v7"/></svg><span>Home</span>
                </a>
                <a class="{{ request()->routeIs('bundles.*') ? 'active' : '' }}" href="{{ route('bundles.index') }}">
                    <svg class="store-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9h18v12H3zM2 5h20v4H2zM12 5v16M12 5H8a2 2 0 1 1 2-2c0 1.1 2 2 2 2Zm0 0h4a2 2 0 1 0-2-2c0 1.1-2 2-2 2Z"/></svg><span>Bundles</span>
                </a>
                <a class="{{ request()->routeIs('products.*') ? 'active' : '' }}" href="{{ route('products.index') }}">
                    <svg class="store-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 13.5A8.5 8.5 0 1 1 10.5 3.2a5.5 5.5 0 0 0 10 10.3Z"/><circle cx="8" cy="10" r="1"/><circle cx="13" cy="7" r="1"/><circle cx="14" cy="15" r="1"/></svg><span>Products</span>
                </a>
                <a class="{{ request()->routeIs('how-it-works') ? 'active' : '' }}" href="{{ route('how-it-works') }}">
                    <svg class="store-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.8 9a2.3 2.3 0 1 1 3.8 1.7c-1 .9-1.6 1.2-1.6 2.8M12 17h.01"/></svg><span>How it works</span>
                </a>
                <a class="{{ request()->routeIs('contact*') ? 'active' : '' }}" href="{{ route('contact') }}">
                    <svg class="store-nav-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg><span>Contact</span>
                </a>
            </nav>
            <div class="header-utilities">
                <a class="cart-link" href="{{ route('cart.index') }}" aria-label="Shopping cart, {{ collect(session('cart', []))->sum() }} items">
                    <span aria-hidden="true">🛒</span><span class="cart-count">{{ collect(session('cart', []))->sum() }}</span>
                </a>
                <a class="header-admin-login" href="{{ route('admin.login') }}" aria-label="Login" title="Login">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="8" r="4"></circle>
                        <path d="M4 21a8 8 0 0 1 16 0"></path>
                    </svg>
                </a>
            </div>
        </div>
    </header>

    @if (session('success') || session('notice') || $errors->any())
        <div class="container alerts">
            @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
            @if (session('notice')) <div class="alert">{{ session('notice') }}</div> @endif
            @foreach ($errors->all() as $error) <div class="alert alert-error">{{ $error }}</div> @endforeach
        </div>
    @endif

    <div class="toast-container" id="toast-container" role="status" aria-live="polite" aria-atomic="true"></div>
    <main>@yield('content')</main>
    <footer class="store-footer">
        <div class="container footer-inner">
            <a class="brand" href="{{ route('home') }}"><img class="brand-mark" src="{{ asset('images/newlogo.jpeg') }}" alt=""><span>{{ config('app.name') }}</span></a>
            <p>Baked with love for a bright Year of the Fire Goat · 2027</p>
            <a href="{{ route('contact') }}">Questions? Say hello</a>
        </div>
    </footer>
    <script src="{{ asset('js/storefront-cart.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
