<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('theme.name') }} @hasSection('title') — @yield('title') @endif</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700&family=IBM+Plex+Mono:wght@400;600&display=swap" rel="stylesheet">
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
        header { border-bottom: 1px solid #d8d3c8; background: var(--surface); }
        .header-inner { max-width: 880px; margin: 0 auto; padding: 14px 20px; display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--text); font-family: var(--font-display); font-weight: 700; font-size: 18px; margin-right: auto; }
        .brand img { height: 32px; width: 32px; }
        nav { display: flex; align-items: center; gap: 14px; font-size: 14px; }
        nav a { text-decoration: none; color: var(--text); }
        nav a:hover { color: var(--primary); }
        main { max-width: 880px; margin: 0 auto; padding: 28px 20px 48px; }
        footer { max-width: 880px; margin: 0 auto; padding: 0 20px 28px; color: var(--muted); font-size: 13px; }
        .card { background: var(--surface); border: 1px solid #d8d3c8; border-radius: 10px; padding: 18px 20px; margin-bottom: 18px; }
        .card h1 { margin: 0 0 8px; font-size: 22px; font-family: var(--font-display); }
        .card h2 { margin: 0 0 8px; font-size: 18px; font-family: var(--font-display); }
        .card h3 { margin: 12px 0 6px; font-size: 15px; font-family: var(--font-display); }
        .card p { margin: 6px 0; }
        .muted { color: var(--muted); font-size: 14px; }
        .number { font-family: var(--font-mono); }
        .button { display: inline-block; background: var(--primary); color: #fff; border: 0; border-radius: 8px; padding: 10px 16px; font-size: 14px; cursor: pointer; text-decoration: none; }
        .button.secondary { background: var(--surface); color: var(--text); border: 1px solid #c9c3b7; }
        .button.accent { background: var(--accent); }
        .button.danger { background: #b91c1c; }
        .button:disabled { opacity: .55; cursor: not-allowed; }
        .flash { border-radius: 8px; padding: 10px 14px; margin-bottom: 18px; font-size: 14px; }
        .flash.status { background: #eef6ef; border: 1px solid #b6d3bd; color: #24493a; }
        .flash.error { background: #fdf0ec; border: 1px solid #e6b3a6; color: #7c2b1d; }
        label { display: block; font-size: 13px; font-weight: 600; margin: 12px 0 4px; }
        input[type=text], input[type=email], input[type=number], textarea { width: 100%; max-width: 420px; font: inherit; font-size: 14px; border: 1px solid #c9c3b7; border-radius: 8px; padding: 9px 11px; background: #fff; }
        input[readonly] { background: var(--surface); color: var(--muted); }
        .row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        form.inline { display: inline; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #d8d3c8; }
        th { font-family: var(--font-display); font-size: 13px; }
        .score { font-family: var(--font-mono); font-size: 26px; font-weight: 600; }
        .progress { background: #e6e1d6; border-radius: 6px; height: 12px; overflow: hidden; margin-top: 8px; }
        .progress span { display: block; height: 100%; background: var(--accent); }
        .badge { display: inline-block; background: var(--accent); color: #fff; border-radius: 6px; padding: 4px 10px; font-size: 12px; }
        .badge.free { background: var(--muted); }
        .checklist { list-style: none; margin: 0; padding: 0; }
        .checklist li { display: flex; align-items: center; gap: 10px; padding: 8px 0; border-bottom: 1px solid #d8d3c8; }
        .done { color: var(--accent); font-weight: 600; }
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
                <a href="{{ route('expenses') }}">Expenses</a>
                <a href="{{ route('plans') }}">Ownership plan</a>
                <a href="{{ route('settings') }}">Settings</a>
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
    {{ config('theme.name') }} — estimates only, not financial advice.
</footer>
</body>
</html>
