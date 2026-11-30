<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('theme.name') }} @hasSection('title') — @yield('title') @endif</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Space+Grotesk:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: {{ config('theme.colors.primary') }};
            --accent: {{ config('theme.colors.accent') }};
            --background: {{ config('theme.colors.background') }};
            --surface: {{ config('theme.colors.surface') }};
            --text: {{ config('theme.colors.text') }};
            --muted: {{ config('theme.colors.muted') }};
            --font-sans: {{ config('theme.fonts.sans') }};
            --font-display: {{ config('theme.fonts.display') }};
            --font-mono: {{ config('theme.fonts.mono') }};
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: var(--font-sans); background: var(--background); color: var(--text); line-height: 1.5; }
        a { color: var(--primary); }
        h1, h2, h3 { font-family: var(--font-display); margin: 0 0 10px; }
        header { border-bottom: 2px solid var(--text); background: var(--surface); }
        .header-inner { max-width: 900px; margin: 0 auto; padding: 14px 20px; display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--text); font-family: var(--font-display); font-weight: 700; font-size: 18px; margin-right: auto; }
        .brand img { height: 32px; width: 32px; }
        nav { display: flex; align-items: center; gap: 14px; font-size: 14px; font-family: var(--font-mono); }
        nav a { text-decoration: none; color: var(--text); }
        nav a:hover { color: var(--primary); }
        main { max-width: 900px; margin: 0 auto; padding: 28px 20px 48px; }
        footer { max-width: 900px; margin: 0 auto; padding: 0 20px 28px; color: var(--muted); font-size: 13px; font-family: var(--font-mono); }
        .card { background: var(--surface); border: 1px solid #d8d3c8; border-radius: 10px; padding: 18px 20px; margin-bottom: 18px; }
        .card h2 { margin: 0 0 8px; font-size: 18px; }
        .card p { margin: 6px 0; }
        .muted { color: var(--muted); font-size: 14px; }
        .label { font-family: var(--font-mono); font-size: 12px; letter-spacing: .06em; text-transform: uppercase; color: var(--muted); }
        .price { font-family: var(--font-display); font-size: 22px; font-weight: 700; }
        .key { font-family: var(--font-mono); font-size: 14px; background: var(--text); color: var(--background); padding: 6px 10px; border-radius: 6px; display: inline-block; }
        .badge { font-family: var(--font-mono); font-size: 12px; padding: 4px 8px; border-radius: 6px; border: 1px solid #d8d3c8; background: var(--background); }
        .badge.active { background: var(--accent); border-color: var(--accent); color: var(--text); }
        .badge.revoked, .badge.failed, .badge.refunded { background: #e9d7d2; border-color: #b0604f; color: #7a2f20; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; }
        .button { display: inline-block; background: var(--primary); color: #fff; border: 0; border-radius: 8px; padding: 10px 16px; font-size: 14px; cursor: pointer; text-decoration: none; font-family: var(--font-mono); }
        .button.accent { background: var(--accent); color: var(--text); }
        .button.secondary { background: var(--surface); color: var(--text); border: 1px solid #d8d3c8; }
        .button.danger { background: #b91c1c; color: #fff; }
        .button:disabled { opacity: .55; cursor: not-allowed; }
        .flash { border-radius: 8px; padding: 10px 14px; margin-bottom: 18px; font-size: 14px; }
        .flash.status { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }
        .flash.error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        label { display: block; font-family: var(--font-mono); font-size: 13px; font-weight: 600; margin: 12px 0 4px; }
        input[type=text], input[type=email], input[type=number], textarea { width: 100%; max-width: 420px; font: inherit; font-size: 14px; border: 1px solid #c9c3b8; border-radius: 8px; padding: 9px 11px; background: var(--surface); }
        input[readonly] { background: var(--background); color: var(--muted); }
        .row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        form.inline { display: inline; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #d8d3c8; }
        th { font-family: var(--font-mono); font-size: 12px; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); }
        ul.tools { margin: 8px 0 0; padding-left: 18px; }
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
            <a href="{{ route('catalog.index') }}">Catalog</a>
            <a href="{{ route('pilot') }}">Pilot</a>
            @auth
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <a href="{{ route('licenses.index') }}">My licenses</a>
                <a href="{{ route('billing.index') }}">Billing</a>
                <a href="{{ route('settings') }}">Settings</a>
                @if (request()->user()->isAdmin())
                    <a href="{{ route('admin.catalog.index') }}">Admin</a>
                @endif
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
    {{ config('theme.name') }} — {{ config('theme.tagline') }}
</footer>
</body>
</html>
