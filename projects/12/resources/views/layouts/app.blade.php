<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('theme.name') }} @hasSection('title') — @yield('title') @endif</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;600;700&family=IBM+Plex+Mono:wght@400;600&display=swap">
    <style>
        :root {
            --primary: {{ config('theme.colors.primary') }};
            --accent: {{ config('theme.colors.accent') }};
            --background: {{ config('theme.colors.background') }};
            --surface: {{ config('theme.colors.surface') }};
            --text: {{ config('theme.colors.text') }};
            --muted: {{ config('theme.colors.muted') }};
            --ok: {{ config('theme.colors.ok') }};
            --alert: {{ config('theme.colors.alert') }};
            --font-sans: {{ config('theme.fonts.sans') }};
            --font-display: {{ config('theme.fonts.display') }};
            --font-mono: {{ config('theme.fonts.mono') }};
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: var(--font-sans); background: var(--background); color: var(--text); line-height: 1.5; }
        a { color: var(--primary); }
        header { border-bottom: 2px solid var(--primary); background: var(--surface); }
        .header-inner { max-width: 900px; margin: 0 auto; padding: 14px 20px; display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--text); font-family: var(--font-display); font-weight: 700; font-size: 18px; margin-right: auto; }
        .brand img { height: 32px; width: 32px; }
        nav { display: flex; align-items: center; gap: 12px; font-size: 14px; }
        nav a { text-decoration: none; color: var(--text); }
        nav a:hover { color: var(--accent); }
        main { max-width: 900px; margin: 0 auto; padding: 28px 20px 48px; }
        footer { max-width: 900px; margin: 0 auto; padding: 0 20px 28px; color: var(--muted); font-size: 13px; }
        h1 { font-family: var(--font-display); font-size: 26px; margin: 0 0 6px; }
        h2 { margin: 0 0 8px; font-size: 18px; font-family: var(--font-display); }
        h3 { margin: 12px 0 6px; font-size: 15px; font-family: var(--font-display); }
        .card { background: var(--surface); border: 1px solid var(--primary); border-radius: 8px; padding: 18px 20px; margin-bottom: 18px; }
        .card p { margin: 6px 0; }
        .muted { color: var(--muted); font-size: 14px; }
        .mono { font-family: var(--font-mono); }
        .number { font-family: var(--font-mono); text-align: right; }
        .button { display: inline-block; background: var(--primary); color: #fff; border: 0; border-radius: 8px; padding: 10px 16px; font-size: 14px; cursor: pointer; text-decoration: none; }
        .button.secondary { background: var(--surface); color: var(--text); border: 1px solid var(--primary); }
        .button.accent { background: var(--accent); color: var(--primary); }
        .button.danger { background: var(--alert); color: #fff; }
        .button:disabled { opacity: .55; cursor: not-allowed; }
        .flash { border-radius: 8px; padding: 10px 14px; margin-bottom: 18px; font-size: 14px; }
        .flash.status { background: #eef7ef; border: 1px solid var(--ok); color: var(--ok); }
        .flash.error { background: #fdf0f1; border: 1px solid var(--alert); color: var(--alert); }
        label { display: block; font-size: 13px; font-weight: 600; margin: 12px 0 4px; }
        input[type=text], input[type=email], input[type=number], input[type=date], select, textarea {
            width: 100%; max-width: 420px; font: inherit; font-size: 14px;
            border: 1px solid var(--primary); border-radius: 8px; padding: 9px 11px; background: var(--surface);
        }
        input[readonly] { background: var(--background); color: var(--muted); }
        .row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        form.inline { display: inline; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 14px; }
        th, td { border-bottom: 1px solid #d8d3c4; padding: 8px 10px; text-align: left; vertical-align: top; }
        th { font-family: var(--font-display); font-size: 13px; background: var(--background); }
        .badge { display: inline-block; border-radius: 6px; padding: 3px 8px; font-size: 12px; font-family: var(--font-mono); }
        .badge.approve, .badge.approved { background: #eef7ef; color: var(--ok); border: 1px solid var(--ok); }
        .badge.limit, .badge.limited { background: #fdf3e3; color: #8a5a16; border: 1px solid var(--accent); }
        .badge.deny, .badge.denied { background: #fdf0f1; color: var(--alert); border: 1px solid var(--alert); }
        .badge.high { background: #fdf0f1; color: var(--alert); border: 1px solid var(--alert); }
        .badge.medium { background: #fdf3e3; color: #8a5a16; border: 1px solid var(--accent); }
        .badge.low { background: var(--background); color: var(--muted); border: 1px solid #d8d3c4; }
        .ledger { font-family: var(--font-mono); font-size: 13px; }
        .stat { display: flex; gap: 18px; flex-wrap: wrap; margin-top: 10px; }
        .stat div { background: var(--background); border: 1px solid #d8d3c4; border-radius: 8px; padding: 10px 14px; }
        .stat span { display: block; font-size: 12px; color: var(--muted); }
        .stat strong { font-family: var(--font-mono); font-size: 16px; }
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
                <a href="{{ route('requests.create') }}">Spend request</a>
                <a href="{{ route('transactions') }}">Transactions</a>
                <a href="{{ route('flags') }}">Fraud flags</a>
                <a href="{{ route('rules') }}">Rules</a>
                <a href="{{ route('api-keys') }}">API keys</a>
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
    {{ config('theme.name') }} — spend controls for agents. Data lives in the shared iMac database, namespaced
    <code class="mono">{{ config('factory.schema') }}</code>.
</footer>
</body>
</html>
