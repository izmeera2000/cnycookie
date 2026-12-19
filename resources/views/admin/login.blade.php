<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Login · {{ config('app.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/tsiahjiuzhi-logo.svg') }}">
    <link rel="stylesheet" href="{{ asset('easyadmin/vendors/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('easyadmin/assets/css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('css/storefront.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}-{{ filesize(public_path('css/admin.css')) }}">
</head>
<body class="admin-login-page">
    <div class="admin-login-watermark" aria-hidden="true">
        @for ($mark = 0; $mark < 8; $mark++)
            <img class="admin-login-watermark-mark" src="{{ asset('images/tsiahjiuzhi-logo.svg') }}" alt="">
        @endfor
    </div>
    <main class="admin-login-card">
        <a class="brand admin-login-brand" href="{{ route('home') }}"><img class="brand-mark" src="{{ asset('images/tsiahjiuzhi-logo.svg') }}" alt=""><span>{{ config('app.name') }}</span></a>
        <h1>Welcome back</h1>
        <p>Sign in to manage your festive cookie shop.</p>
        @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
        <form action="{{ route('admin.login.store') }}" method="post">
            @csrf
            <label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
            <label for="password">Password</label>
            <div class="password-field">
                <input id="password" name="password" type="password" autocomplete="current-password" required>
                <button class="password-toggle" id="toggle-password" type="button" aria-controls="password" aria-label="Show password" aria-pressed="false">Show</button>
            </div>
            <label class="remember-label"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
            <button class="button button-red button-full" type="submit">Login</button>
        </form>
        <a class="admin-login-back" href="{{ route('home') }}">← Back to {{ config('app.name') }}</a>
    </main>
    <script>
        const passwordInput = document.getElementById('password');
        const passwordToggle = document.getElementById('toggle-password');

        passwordToggle.addEventListener('click', () => {
            const isVisible = passwordInput.type === 'text';
            passwordInput.type = isVisible ? 'password' : 'text';
            passwordToggle.setAttribute('aria-pressed', String(!isVisible));
            passwordToggle.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
            passwordToggle.textContent = isVisible ? 'Show' : 'Hide';
        });
    </script>
</body>
</html>
