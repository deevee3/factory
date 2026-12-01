<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('theme.name') }}</title>
    <link rel="icon" href="{{ config('theme.logo') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <header class="site-header">
        <a class="brand" href="{{ route('home') }}">
            <img src="{{ config('theme.logo') }}" alt="{{ config('theme.name') }} logo" width="34" height="34">
            <span class="brand-name">{{ config('theme.name') }}</span>
        </a>

        <nav class="nav">
            <a href="{{ route('places.index') }}">Places</a>
            @auth
                <a href="{{ route('dashboard') }}">My dashboard</a>
                <a href="{{ route('rsvps.index') }}">My RSVPs</a>
                <a href="{{ route('billing') }}">Billing</a>
                <a href="{{ route('settings') }}">Settings</a>
                <form action="{{ route('logout') }}" method="post" class="inline-form">
                    {{ csrf_token() }}
                    <button type="submit" class="link-button">Sign out</button>
                </form>
            @else
                <a href="{{ route('auth.start') }}">Sign in</a>
            @endauth
        </nav>
    </header>

    <main class="page">
        @if (session('status'))
            <p class="flash flash-status">{{ session('status') }}</p>
        @endif

        @if (session('error'))
            <p class="flash flash-error">{{ session('error') }}</p>
        @endif

        @yield('content')
    </main>

    <footer class="site-footer">
        <p>{{ config('theme.tagline') }}</p>
        <p class="muted">Neighborhood: {{ config('thirdplace.neighborhood') }}</p>
    </footer>
</body>
</html>
