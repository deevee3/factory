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
            --font-sans: {{ config('theme.fonts.sans') }};
            --font-display: {{ config('theme.fonts.display') }};
            --font-mono: {{ config('theme.fonts.mono') }};
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: var(--font-sans); background: var(--background); color: var(--text); line-height: 1.5; }
        a { color: var(--primary); }
        header { border-bottom: 1px solid #d7dde4; background: var(--surface); }
        .header-inner { max-width: 900px; margin: 0 auto; padding: 14px 20px; display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--text); font-family: var(--font-display); font-weight: 700; font-size: 18px; margin-right: auto; }
        .brand img { height: 32px; width: 32px; }
        nav { display: flex; align-items: center; gap: 12px; font-size: 14px; flex-wrap: wrap; }
        nav a { text-decoration: none; color: var(--text); }
        nav a:hover { color: var(--primary); }
        main { max-width: 900px; margin: 0 auto; padding: 28px 20px 48px; }
        footer { max-width: 900px; margin: 0 auto; padding: 0 20px 28px; color: var(--muted); font-size: 13px; }
        h1 { font-family: var(--font-display); font-size: 26px; margin: 0 0 6px; }
        h2 { margin: 0 0 8px; font-size: 18px; font-family: var(--font-display); }
        .card { background: var(--surface); border: 1px solid #d7dde4; border-radius: 10px; padding: 18px 20px; margin-bottom: 18px; }
        .card p { margin: 6px 0; }
        .muted { color: var(--muted); font-size: 14px; }
        .mono { font-family: var(--font-mono); font-size: 13px; }
        .button { display: inline-block; background: var(--primary); color: #fff; border: 0; border-radius: 8px; padding: 10px 16px; font-size: 14px; cursor: pointer; text-decoration: none; }
        .button.secondary { background: var(--surface); color: var(--text); border: 1px solid #c8d2dc; }
        .button.accent { background: var(--accent); color: #142133; }
        .button.danger { background: #b91c1c; color: #fff; }
        .button:disabled { opacity: .55; cursor: not-allowed; }
        .flash { border-radius: 8px; padding: 10px 14px; margin-bottom: 18px; font-size: 14px; }
        .flash.status { background: #f0f7f4; border: 1px solid #b7d8c8; color: #14532d; }
        .flash.error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        label { display: block; font-size: 13px; font-weight: 600; margin: 12px 0 4px; }
        input[type=text], input[type=email], input[type=date], select { width: 100%; max-width: 320px; font: inherit; font-size: 14px; border: 1px solid #c8d2dc; border-radius: 8px; padding: 9px 11px; }
        input[readonly] { background: var(--surface); color: var(--muted); }
        .row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        form.inline { display: inline; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #e3e8ef; vertical-align: top; }
        th { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); }
        .pill { display: inline-block; border-radius: 999px; padding: 4px 10px; font-size: 12px; font-family: var(--font-mono); }
        .pill.proposed { background: #eef2f6; color: #334155; }
        .pill.executed { background: #e8f0f7; color: #142133; }
        .pill.undone { background: #f6efe4; color: #7a4c14; }
        .pill.blocked { background: #fdeceb; color: #991b1b; }
        .pill.paid { background: #e8f0f7; color: #142133; }
        .pill.free { background: #eef2f6; color: #334155; }
        .counters { display: flex; gap: 14px; flex-wrap: wrap; margin-bottom: 18px; }
        .counter { background: var(--surface); border: 1px solid #d7dde4; border-radius: 10px; padding: 12px 16px; font-size: 13px; }
        .counter strong { display: block; font-size: 20px; font-family: var(--font-display); }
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
                <a href="{{ route('actions.index') }}">Timeline</a>
                <a href="{{ route('audit.index') }}">Audit trail</a>
                <a href="{{ route('team.workspace') }}">Team</a>
                <a href="{{ route('webhook.index') }}">Webhook</a>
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
    {{ config('theme.name') }} — every action, effect and undo is recorded in the ledger.
</footer>
</body>
</html>
