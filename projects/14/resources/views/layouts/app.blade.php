<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('theme.name') }} @hasSection('title') — @yield('title') @endif</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Inter:wght@400;600&display=swap" rel="stylesheet">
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
        a { color: var(--primary); }
        header { border-bottom: 2px solid var(--primary); background: var(--surface); }
        .header-inner { max-width: 900px; margin: 0 auto; padding: 14px 20px; display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--text); font-family: var(--font-display); font-weight: 700; font-size: 18px; margin-right: auto; }
        .brand img { height: 32px; width: 32px; }
        nav { display: flex; align-items: center; gap: 12px; font-size: 14px; flex-wrap: wrap; }
        nav a { text-decoration: none; color: var(--text); }
        nav a:hover { color: var(--accent); }
        main { max-width: 900px; margin: 0 auto; padding: 28px 20px 48px; }
        footer { max-width: 900px; margin: 0 auto; padding: 0 20px 28px; color: var(--muted); font-size: 13px; }
        h1, h2, h3 { font-family: var(--font-display); }
        h1 { font-size: 30px; margin: 0 0 10px; }
        .card { background: var(--surface); border: 1px solid #d8d2c6; border-radius: 12px; padding: 18px 20px; margin-bottom: 18px; }
        .card h2 { margin: 0 0 8px; font-size: 18px; }
        .card p { margin: 6px 0; }
        .muted { color: var(--muted); font-size: 14px; }
        .hero { background: var(--primary); color: var(--background); border-radius: 14px; padding: 26px 24px; margin-bottom: 20px; }
        .hero h1 { margin: 0 0 8px; }
        .hero p { margin: 0 0 14px; }
        .pick { background: var(--surface); border: 1px solid #d8d2c6; border-left: 4px solid var(--accent); border-radius: 10px; padding: 14px 16px; margin-bottom: 12px; }
        .pick strong { font-family: var(--font-display); font-size: 16px; }
        .button { display: inline-block; background: var(--primary); color: var(--background); border: 0; border-radius: 8px; padding: 10px 16px; font-size: 14px; cursor: pointer; text-decoration: none; font-family: var(--font-sans); }
        .button.accent { background: var(--accent); color: var(--primary); }
        .button.secondary { background: var(--background); color: var(--text); border: 1px solid #d8d2c6; }
        .button.danger { background: #b3261e; color: #fff; }
        .flash { border-radius: 8px; padding: 10px 14px; margin-bottom: 16px; font-size: 14px; }
        .flash.status { background: #f2f7f2; border: 1px solid var(--muted); color: var(--primary); }
        .flash.error { background: #fdf1f0; border: 1px solid #d8b3ad; color: #8c2016; }
        label { display: block; font-size: 13px; font-weight: 600; margin: 12px 0 4px; }
        input[type=text], input[type=email], select, textarea { width: 100%; max-width: 460px; font: inherit; font-size: 14px; border: 1px solid #d8d2c6; border-radius: 8px; padding: 9px 11px; background: #fff; }
        input[readonly] { background: var(--background); color: var(--muted); }
        textarea { max-width: 620px; }
        .row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        form.inline { display: inline; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 14px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #e3ddd2; }
        th { font-family: var(--font-display); font-size: 13px; }
        .badge { display: inline-block; border-radius: 6px; padding: 3px 8px; font-size: 12px; background: var(--background); border: 1px solid #d8d2c6; color: var(--text); }
        .badge.active, .badge.answered, .badge.paid { background: var(--accent); color: var(--primary); border-color: var(--accent); }
        .badge.pending, .badge.draft { background: #eef2f0; color: var(--muted); }
        .badge.canceled, .badge.expired, .badge.spent { background: #f6e9e7; color: #8c2016; }
        .tag-list { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 8px; }
        .rules { font-size: 13px; color: var(--muted); }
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
                <a href="{{ route('asks.create') }}">Ask</a>
                <a href="{{ route('history') }}">History</a>
                @if (auth()->user()->isCurator())
                    <a href="{{ route('curator.queue') }}">Curator queue</a>
                    <a href="{{ route('library.index') }}">Library</a>
                @endif
                <a href="{{ route('settings') }}">Settings</a>
                <a href="{{ route('billing') }}">Billing</a>
                <a href="{{ route('invoices') }}">Invoices</a>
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
    {{ config('theme.name') }} — one pick, no noise. Hosted on the iMac; data in the shared factory database.
</footer>
</body>
</html>
