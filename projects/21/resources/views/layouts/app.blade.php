<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('theme.name') }} @hasSection('title') — @yield('title') @endif</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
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
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: var(--font-sans); background: var(--background); color: var(--text); line-height: 1.5; }
        a { color: var(--accent); }
        header { border-bottom: 2px solid var(--text); background: var(--surface); }
        .header-inner { max-width: 880px; margin: 0 auto; padding: 14px 20px; display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--text); font-family: var(--font-display); font-weight: 700; font-size: 18px; margin-right: auto; }
        .brand img { height: 32px; width: 32px; }
        nav { display: flex; align-items: center; gap: 14px; font-size: 13px; }
        nav a { text-decoration: none; color: var(--text); }
        nav a:hover { color: var(--primary); }
        main { max-width: 880px; margin: 0 auto; padding: 28px 20px 48px; }
        footer { max-width: 880px; margin: 0 auto; padding: 0 20px 28px; color: var(--muted); font-size: 12px; }
        h1, h2 { font-family: var(--font-display); }
        .card { background: var(--surface); border: 1px solid var(--text); border-radius: 4px; padding: 18px 20px; margin-bottom: 18px; }
        .card h2 { margin: 0 0 8px; font-size: 18px; font-family: var(--font-display); }
        .card p { margin: 6px 0; }
        .muted { color: var(--muted); font-size: 13px; }
        .label { font-size: 11px; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); }
        .button { display: inline-block; background: var(--primary); color: #fff; border: 0; border-radius: 4px; padding: 10px 16px; font-size: 13px; font-family: var(--font-sans); cursor: pointer; text-decoration: none; }
        .button.secondary { background: var(--surface); color: var(--text); border: 1px solid var(--text); }
        .button.danger { background: #8f2b18; }
        .button:disabled { opacity: .55; cursor: not-allowed; }
        .badge { display: inline-block; padding: 6px 10px; border: 1px solid var(--text); border-radius: 4px; font-size: 12px; background: var(--background); }
        .badge.premium { background: var(--accent); color: #fff; border-color: var(--accent); }
        .badge.needs { background: var(--primary); color: #fff; border-color: var(--primary); }
        .badge.none { background: var(--surface); color: var(--muted); }
        .score { font-family: var(--font-display); font-size: 20px; }
        .flash { border-radius: 4px; padding: 10px 14px; margin-bottom: 18px; font-size: 13px; }
        .flash.status { background: #eaf3ee; border: 1px solid var(--accent); color: #1d3b37; }
        .flash.error { background: #fdece7; border: 1px solid var(--primary); color: #7a2415; }
        label { display: block; font-size: 12px; font-weight: 500; margin: 12px 0 4px; }
        input[type=text], input[type=email], input[type=number], select, textarea { width: 100%; max-width: 480px; font: inherit; font-size: 13px; border: 1px solid var(--text); border-radius: 4px; padding: 9px 11px; background: var(--surface); }
        input[readonly] { background: var(--background); color: var(--muted); }
        .row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        form.inline { display: inline; }
        table { border-collapse: collapse; width: 100%; font-size: 13px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #d8d3c6; }
        th { font-size: 11px; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); }
    </style>
</head>
<body>
<header>
    <div class="header-inner">
        <a class="brand" href="{{ route('home') }}">
            <img src="{{ config('theme.logo') }}" alt="{{ config('theme.name') }} mark">
            {{ config('theme.name') }}
        </a>
        <nav>
            <a href="{{ route('marketplace') }}">Marketplace</a>
            @auth
                <a href="{{ route('artifacts.create') }}">Submit an artifact</a>
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <a href="{{ route('settings') }}">Account</a>
                <a href="{{ route('billing') }}">Billing</a>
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
    {{ config('theme.name') }} — {{ config('theme.tagline') }} Score comes from the rules stored in the app, not from a guess.
</footer>
</body>
</html>
