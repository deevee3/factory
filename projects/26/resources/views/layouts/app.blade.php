<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('theme.name') }} @hasSection('title') — @yield('title') @endif</title>
    <style>
        :root {
            --primary: {{ config('theme.colors.primary') }};
            --accent: {{ config('theme.colors.accent') }};
            --background: {{ config('theme.colors.background') }};
            --surface: {{ config('theme.colors.surface') }};
            --text: {{ config('theme.colors.text') }};
            --muted: {{ config('theme.colors.muted') }};
            --rule: #d8d2c6;
            --font-sans: {{ config('theme.fonts.sans') }};
            --font-display: {{ config('theme.fonts.display') }};
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: var(--font-sans); background: var(--background); color: var(--text); line-height: 1.5; }
        h1, h2, h3 { font-family: var(--font-display); font-weight: 600; margin: 0 0 8px; }
        a { color: var(--text); }
        header { border-bottom: 1px solid var(--rule); background: var(--background); }
        .header-inner { max-width: 880px; margin: 0 auto; padding: 14px 20px; display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--text); font-family: var(--font-display); font-weight: 700; font-size: 18px; margin-right: auto; }
        .brand img { height: 32px; width: 32px; }
        nav { display: flex; align-items: center; gap: 14px; font-size: 14px; font-family: var(--font-display); }
        nav a { text-decoration: none; color: var(--muted); }
        nav a:hover { color: var(--text); }
        main { max-width: 880px; margin: 0 auto; padding: 24px 20px 48px; }
        footer { max-width: 880px; margin: 0 auto; padding: 0 20px 28px; color: var(--muted); font-size: 13px; font-family: var(--font-display); }
        .card { background: var(--surface); border: 1px solid var(--rule); padding: 16px 18px; margin-bottom: 16px; }
        .card h2 { font-size: 17px; }
        .card p { margin: 6px 0; }
        .muted { color: var(--muted); font-size: 14px; }
        .button { display: inline-block; background: var(--primary); color: #fff; border: 1px solid var(--primary); padding: 9px 14px; font-size: 14px; font-family: var(--font-display); cursor: pointer; text-decoration: none; }
        .button.secondary { background: var(--background); color: var(--text); border: 1px solid var(--rule); }
        .button.danger { background: var(--accent); color: #fff; border: 1px solid var(--accent); }
        .button:disabled { opacity: .55; cursor: not-allowed; }
        .flash { border: 1px solid var(--rule); background: var(--surface); padding: 10px 14px; margin-bottom: 16px; font-size: 14px; font-family: var(--font-display); }
        .flash.status { border-color: #b7c4b2; }
        .flash.error { border-color: var(--accent); color: var(--accent); }
        label { display: block; font-size: 13px; font-family: var(--font-display); margin: 12px 0 4px; }
        input[type=text], input[type=email], textarea { width: 100%; max-width: 560px; font: inherit; font-size: 14px; border: 1px solid var(--rule); background: var(--surface); padding: 9px 11px; }
        input[readonly] { background: var(--background); color: var(--muted); }
        .row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-top: 12px; }
        form.inline { display: inline; }
        .list { margin: 0; padding: 0; }
        .list li { list-style: none; border-bottom: 1px solid var(--rule); padding: 8px 0; font-size: 14px; }
        .plain-page h1 { font-size: 22px; }
        .plain-page p { margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { text-align: left; border-bottom: 1px solid var(--rule); padding: 8px 6px; font-family: var(--font-display); }
        .flag { color: var(--accent); font-family: var(--font-display); font-size: 13px; }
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
            <a href="{{ route('pricing') }}">Pricing</a>
            <a href="{{ route('rules') }}">Rules</a>
            @auth
                <a href="{{ route('dashboard') }}">Dashboard</a>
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
    {{ config('theme.name') }} — {{ config('theme.tagline') }}
</footer>
</body>
</html>
