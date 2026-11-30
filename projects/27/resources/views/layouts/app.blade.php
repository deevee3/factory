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
            --success: {{ config('theme.colors.success') }};
            --font-sans: {{ config('theme.fonts.sans') }};
            --font-display: {{ config('theme.fonts.display') }};
            --font-mono: {{ config('theme.fonts.mono') }};
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: var(--font-sans); background: var(--background); color: var(--text); line-height: 1.5; }
        a { color: var(--primary); }
        header { border-bottom: 2px solid var(--primary); background: var(--surface); }
        .header-inner { max-width: 900px; margin: 0 auto; padding: 14px 20px; display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--text); font-family: var(--font-display); font-weight: 700; font-size: 18px; margin-right: auto; }
        .brand img { height: 32px; width: 32px; }
        nav { display: flex; align-items: center; gap: 12px; font-size: 14px; flex-wrap: wrap; }
        nav a { text-decoration: none; color: var(--text); }
        nav a:hover { color: var(--accent); }
        main { max-width: 900px; margin: 0 auto; padding: 28px 20px 48px; }
        footer { max-width: 900px; margin: 0 auto; padding: 0 20px 28px; color: var(--muted); font-size: 13px; }
        h1 { font-family: var(--font-display); font-size: 26px; margin: 0 0 10px; }
        h2 { margin: 0 0 8px; font-size: 18px; font-family: var(--font-display); }
        h3 { margin: 14px 0 6px; font-size: 15px; }
        .card { background: var(--surface); border: 1px solid #d9d2c4; border-radius: 10px; padding: 18px 20px; margin-bottom: 18px; }
        .card p { margin: 6px 0; }
        .muted { color: var(--muted); font-size: 14px; }
        .mono { font-family: var(--font-mono); font-size: 13px; }
        .badge { display: inline-block; font-family: var(--font-mono); font-size: 12px; padding: 3px 8px; border-radius: 6px; background: var(--primary); color: #fff; }
        .badge.accent { background: var(--accent); color: var(--primary); }
        .badge.success { background: var(--success); color: #fff; }
        .button { display: inline-block; background: var(--primary); color: #fff; border: 0; border-radius: 8px; padding: 10px 16px; font-size: 14px; cursor: pointer; text-decoration: none; font-family: var(--font-sans); }
        .button.secondary { background: var(--surface); color: var(--text); border: 1px solid #c9c1b2; }
        .button.accent { background: var(--accent); color: var(--primary); }
        .button.danger { background: #b3261e; }
        .button:disabled { opacity: .55; cursor: not-allowed; }
        .flash { border-radius: 8px; padding: 10px 14px; margin-bottom: 18px; font-size: 14px; }
        .flash.status { background: #eef7f2; border: 1px solid #b7d8c4; color: #1f5a45; }
        .flash.error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        label { display: block; font-size: 13px; font-weight: 600; margin: 12px 0 4px; }
        input[type=text], input[type=email], input[type=tel], select, textarea { width: 100%; max-width: 520px; font: inherit; font-size: 14px; border: 1px solid #c9c1b2; border-radius: 8px; padding: 9px 11px; background: #fff; }
        textarea { min-height: 90px; }
        input[readonly] { background: var(--surface); color: var(--muted); }
        .row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        form.inline { display: inline; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #e2dbc9; }
        th { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); }
        ul { margin: 8px 0; }
        .alert { border-left: 4px solid var(--accent); background: #fff8ef; padding: 10px 12px; margin: 10px 0; font-size: 14px; }
        .transcript { font-family: var(--font-mono); font-size: 13px; }
        .transcript li { margin: 4px 0; }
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
            <a href="{{ route('help') }}">Help</a>
            @auth
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <a href="{{ route('tasks.create') }}">New task</a>
                <a href="{{ route('outcomes') }}">Outcomes</a>
                <a href="{{ route('attachments') }}">Attachments</a>
                <a href="{{ route('billing') }}">Billing</a>
                <a href="{{ route('settings') }}">Settings</a>
                @if (auth()->user()->isAgent())
                    <a href="{{ route('agent.desk') }}">Agent desk</a>
                @endif
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('rules.index') }}">Rules</a>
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
    {{ config('theme.name') }} — a human sits on the call, records the outcome, and sends you the receipt.
</footer>
</body>
</html>
