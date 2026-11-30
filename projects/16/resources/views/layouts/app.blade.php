<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('theme.name') }} @hasSection('title') — @yield('title') @endif</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;600;700&family=IBM+Plex+Sans:wght@400;500;600&display=swap">
    <style>
        :root {
            --primary: {{ config('theme.colors.primary') }};   /* Harbor Slate */
            --accent: {{ config('theme.colors.accent') }};      /* Tide Amber */
            --background: {{ config('theme.colors.background') }}; /* Foam White */
            --surface: {{ config('theme.colors.surface') }};
            --text: {{ config('theme.colors.text') }};          /* Deep Dock */
            --muted: {{ config('theme.colors.muted') }};
            --alert: {{ config('theme.colors.alert') }};        /* Rust */
            --font-sans: {{ config('theme.fonts.sans') }};
            --font-display: {{ config('theme.fonts.display') }};
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: var(--font-sans); background: var(--background); color: var(--text); line-height: 1.5; }
        a { color: var(--primary); }
        header { border-bottom: 3px solid var(--primary); background: var(--surface); }
        .header-inner { max-width: 900px; margin: 0 auto; padding: 14px 20px; display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--text); font-family: var(--font-display); font-weight: 700; font-size: 18px; margin-right: auto; }
        .brand img { height: 32px; width: 32px; }
        nav { display: flex; align-items: center; gap: 12px; font-size: 14px; flex-wrap: wrap; }
        nav a { text-decoration: none; color: var(--text); }
        nav a:hover { color: var(--accent); }
        main { max-width: 900px; margin: 0 auto; padding: 26px 20px 48px; }
        footer { max-width: 900px; margin: 0 auto; padding: 0 20px 28px; color: var(--muted); font-size: 13px; }
        h1 { font-family: var(--font-display); font-size: 28px; margin: 0 0 6px; }
        h2 { margin: 0 0 8px; font-size: 18px; font-family: var(--font-display); }
        h3 { margin: 12px 0 6px; font-size: 15px; font-family: var(--font-display); }
        .card { background: var(--surface); border: 1px solid var(--primary); border-radius: 10px; padding: 18px 20px; margin-bottom: 18px; }
        .card p { margin: 6px 0; }
        .muted { color: var(--muted); font-size: 14px; }
        .number { font-weight: 600; }
        .button { display: inline-block; background: var(--primary); color: #fff; border: 0; border-radius: 8px; padding: 10px 16px; font-size: 14px; cursor: pointer; text-decoration: none; }
        .button:hover { background: var(--accent); color: var(--text); }
        .button.secondary { background: var(--surface); color: var(--text); border: 1px solid var(--muted); }
        .button.danger { background: var(--alert); }
        .flash { border-radius: 8px; padding: 10px 14px; margin-bottom: 16px; font-size: 14px; }
        .flash.status { background: #f3efe3; border: 1px solid var(--accent); color: var(--primary); }
        .flash.warning { background: #fdf3e6; border: 1px solid var(--accent); color: var(--text); }
        .flash.error { background: #fdf0ef; border: 1px solid var(--alert); color: var(--alert); }
        label { display: block; font-size: 13px; font-weight: 600; margin: 12px 0 4px; }
        input[type=text], input[type=email], input[type=number], input[type=date], select, textarea { width: 100%; max-width: 420px; font: inherit; font-size: 14px; border: 1px solid var(--muted); border-radius: 8px; padding: 9px 11px; background: var(--surface); color: var(--text); }
        textarea { max-width: 560px; }
        input[readonly] { background: var(--background); color: var(--muted); }
        .row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        form.inline { display: inline; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 14px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid var(--muted); }
        th { font-family: var(--font-display); font-size: 13px; color: var(--muted); }
        .badge { display: inline-block; border-radius: 6px; padding: 3px 8px; font-size: 12px; border: 1px solid var(--muted); background: var(--surface); color: var(--muted); }
        .badge.paid { background: #f3efe3; border-color: var(--accent); color: var(--primary); }
        .badge.free { background: var(--surface); border-color: var(--muted); color: var(--muted); }
        .badge.risk { background: #fdf0ef; border-color: var(--alert); color: var(--alert); }
        .badge.open { background: #fdf0ef; border-color: var(--alert); color: var(--alert); }
        .badge.fixed { background: #f3efe3; border-color: var(--accent); color: var(--primary); }
        .totals { display: flex; gap: 18px; flex-wrap: wrap; margin: 10px 0; font-size: 14px; }
        .totals .number { font-size: 16px; }
    </style>
</head>
<body>
<header>
    <div class="header-inner">
        <a class="brand" href="{{ route('home') }}">
            <img src="{{ config('theme.logo') }}" alt="{{ config('theme.name') }} logo">
            {{ config('theme.name') }}
        </a>
        <nav>
            @auth
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <a href="{{ route('trips.create') }}">Trip log</a>
                <a href="{{ route('recommendations') }}">Recommendations</a>
                <a href="{{ route('gear_issues.index') }}">Gear issues</a>
                <a href="{{ route('market_prices.index') }}">Market prices</a>
                <a href="{{ route('logbook') }}">Logbook</a>
                <a href="{{ route('reviews.index') }}">Reviews</a>
                <a href="{{ route('export.index') }}">Export</a>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('rules.index') }}">Rules</a>
                @endif
                <a href="{{ route('billing') }}">Billing</a>
                <a href="{{ route('settings') }}">Settings</a>
                <form class="inline" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="button secondary">Sign out</button>
                </form>
            @else
                <a href="{{ route('login') }}">Sign in</a>
            @endauth
        </nav>
    </div>
</header>

<main>
    @if (session('status'))
        <div class="flash status">{{ session('status') }}</div>
    @endif
    @if (session('warnings'))
        @foreach (session('warnings') as $warning)
            <div class="flash warning">{{ $warning }}</div>
        @endforeach
    @endif
    @if (session('error'))
        <div class="flash error">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash error">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @yield('content')
</main>

<footer>
    {{ config('theme.name') }} — {{ config('theme.tagline') }} · Harbor Lobster Co-op
</footer>
</body>
</html>
