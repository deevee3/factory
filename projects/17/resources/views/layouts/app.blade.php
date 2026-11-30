<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('theme.name') }} @hasSection('title') — @yield('title') @endif</title>
    <style>
        :root {
            --primary: {{ config('theme.colors.primary') }};      /* Warm Amber */
            --accent: {{ config('theme.colors.accent') }};        /* Signal Green */
            --background: {{ config('theme.colors.background') }};/* Paper Cream */
            --surface: {{ config('theme.colors.surface') }};
            --text: {{ config('theme.colors.text') }};            /* Trust Slate */
            --muted: {{ config('theme.colors.muted') }};
            --line: {{ config('theme.colors.text') }};
            --font-sans: {{ config('theme.fonts.sans') }};
            --font-display: {{ config('theme.fonts.display') }};
            --font-mono: {{ config('theme.fonts.mono') }};
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: var(--font-sans); background: var(--background); color: var(--text); line-height: 1.5; }
        a { color: var(--text); }
        header { border-bottom: 1px solid var(--line); background: var(--background); }
        .header-inner { max-width: 880px; margin: 0 auto; padding: 14px 20px; display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--text); font-family: var(--font-display); font-weight: 700; font-size: 18px; margin-right: auto; }
        .brand img { height: 32px; width: 32px; }
        nav { display: flex; align-items: center; gap: 14px; font-size: 14px; }
        nav a { text-decoration: none; color: var(--text); }
        nav a:hover { color: var(--accent); }
        main { max-width: 880px; margin: 0 auto; padding: 28px 20px 48px; }
        footer { max-width: 880px; margin: 0 auto; padding: 0 20px 28px; color: var(--muted); font-size: 13px; }
        /* PRD brand rule: Paper Cream cards with Trust Slate borders. */
        .card { background: var(--surface); border: 1px solid var(--line); border-radius: 10px; padding: 18px 20px; margin-bottom: 18px; }
        .card h2 { margin: 0 0 8px; font-size: 18px; font-family: var(--font-display); }
        .card p { margin: 6px 0; }
        .muted { color: var(--muted); font-size: 14px; }
        /* PRD brand rule: checkout/CTA buttons Warm Amber, CSV download Signal Green.
           .button.accent is used for the CSV download. */
        .button { display: inline-block; background: var(--primary); color: var(--text); border: 0; border-radius: 8px; padding: 10px 16px; font-size: 14px; cursor: pointer; text-decoration: none; font-family: var(--font-sans); }
        .button.secondary { background: var(--background); color: var(--text); border: 1px solid var(--line); }
        .button.accent { background: var(--accent); color: #fff; }
        .button.danger { background: var(--text); color: var(--background); }
        .button:disabled { opacity: .55; cursor: not-allowed; }
        .flash { border-radius: 8px; padding: 10px 14px; margin-bottom: 18px; font-size: 14px; }
        .flash.status { background: #eaf5ef; border: 1px solid var(--accent); color: #233138; }
        .flash.error { background: #f7ecdf; border: 1px solid var(--primary); color: #233138; }
        label { display: block; font-size: 13px; font-weight: 600; margin: 12px 0 4px; }
        input[type=text], input[type=email] { width: 100%; max-width: 420px; font: inherit; font-size: 14px; border: 1px solid var(--line); border-radius: 8px; padding: 9px 11px; background: var(--background); color: var(--text); }
        input[readonly] { background: var(--surface); color: var(--muted); }
        select { font: inherit; font-size: 14px; border: 1px solid var(--line); border-radius: 8px; padding: 9px 11px; background: var(--background); color: var(--text); }
        .row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        form.inline { display: inline; }
        /* PRD brand rule: rule traces in Signal Green, set in the mono face. */
        .trace { font-family: var(--font-mono); font-size: 13px; color: var(--accent); background: var(--surface); border: 1px solid var(--accent); border-radius: 8px; padding: 8px 12px; margin: 8px 0; }
        /* PRD brand rule: plan badges Signal Green, active details Warm Amber,
           removed details Trust Slate, pending pilot Warm Amber. */
        .badge { display: inline-block; border-radius: 6px; padding: 4px 10px; font-size: 12px; font-weight: 600; font-family: var(--font-sans); }
        .badge.plan, .badge.pilot, .badge.team, .badge.paid { background: var(--accent); color: #fff; }
        .badge.active { background: var(--primary); color: var(--text); }
        .badge.pending { background: var(--primary); color: var(--text); }
        .badge.removed { background: var(--text); color: var(--background); }
        .badge.free { background: var(--background); color: var(--text); border: 1px solid var(--line); }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid var(--line); }
        th { font-family: var(--font-display); font-size: 13px; }
        ul.events { list-style: none; padding: 0; margin: 0; }
        ul.events li { padding: 8px 0; border-bottom: 1px solid var(--line); font-size: 14px; }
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
                <span class="badge {{ auth()->user()->plan() }}">{{ auth()->user()->planLabel() }}</span>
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
    {{ config('theme.name') }} — built on the factory starter kit.
</footer>
</body>
</html>
