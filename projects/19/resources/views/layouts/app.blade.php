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
            --primary: {{ config('theme.colors.primary') }};   /* Ink */
            --accent: {{ config('theme.colors.accent') }};      /* Signal */
            --background: {{ config('theme.colors.background') }}; /* Paper */
            --surface: {{ config('theme.colors.surface') }};
            --text: {{ config('theme.colors.text') }};
            --muted: {{ config('theme.colors.muted') }};
            --alert: {{ config('theme.colors.alert') }};
            --seal: {{ config('theme.colors.seal') }};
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
        nav { display: flex; align-items: center; gap: 12px; font-size: 14px; }
        nav a { text-decoration: none; color: var(--text); }
        nav a:hover { color: var(--accent); }
        main { max-width: 900px; margin: 0 auto; padding: 28px 20px 48px; }
        footer { max-width: 900px; margin: 0 auto; padding: 0 20px 28px; color: var(--muted); font-size: 13px; }
        h1 { font-family: var(--font-display); font-size: 30px; margin: 0 0 8px; }
        h2 { margin: 0 0 8px; font-size: 18px; font-family: var(--font-display); }
        h3 { margin: 14px 0 6px; font-size: 15px; font-family: var(--font-display); }
        .card { background: var(--surface); border: 1px solid var(--primary); border-radius: 10px; padding: 18px 20px; margin-bottom: 18px; }
        .card p { margin: 6px 0; }
        .muted { color: var(--muted); font-size: 14px; }
        .seal { border-left: 4px solid var(--seal); }
        .button { display: inline-block; background: var(--primary); color: #fff; border: 0; border-radius: 8px; padding: 10px 16px; font-size: 14px; cursor: pointer; text-decoration: none; }
        .button:hover { background: var(--accent); }
        .button.secondary { background: var(--surface); color: var(--text); border: 1px solid var(--muted); }
        .button.seal { background: var(--seal); }
        .button.danger { background: var(--alert); }
        .button:disabled { opacity: .55; cursor: not-allowed; }
        .flash { border-radius: 8px; padding: 10px 14px; margin-bottom: 18px; font-size: 14px; }
        .flash.status { background: #eef6f2; border: 1px solid var(--seal); color: var(--primary); }
        .flash.error { background: #fdf1ee; border: 1px solid var(--alert); color: var(--primary); }
        label { display: block; font-size: 13px; font-weight: 600; margin: 12px 0 4px; }
        input[type=text], input[type=email], input[type=date], input[type=number], select { width: 100%; max-width: 420px; font: inherit; font-size: 14px; border: 1px solid var(--muted); border-radius: 8px; padding: 9px 11px; background: var(--surface); color: var(--text); }
        textarea { width: 100%; max-width: 620px; font: inherit; font-size: 14px; border: 1px solid var(--muted); border-radius: 8px; padding: 9px 11px; background: var(--surface); color: var(--text); }
        input[readonly] { background: var(--background); color: var(--muted); }
        .row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        form.inline { display: inline; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 14px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid var(--muted); }
        th { font-family: var(--font-display); font-size: 13px; color: var(--muted); }
        .badge { display: inline-block; border-radius: 6px; padding: 3px 8px; font-size: 12px; border: 1px solid var(--muted); background: var(--surface); color: var(--muted); }
        .badge.paid, .badge.signed_off, .badge.resolved { border-color: var(--seal); color: var(--seal); background: #eef6f2; }
        .badge.unpaid, .badge.failed, .badge.draft, .badge.open { border-color: var(--alert); color: var(--alert); background: #fdf1ee; }
        .quote { border-left: 4px solid var(--accent); padding: 8px 12px; margin: 10px 0; font-size: 14px; }
        .meta { display: flex; gap: 12px; flex-wrap: wrap; margin: 8px 0; font-size: 13px; color: var(--muted); }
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
            <a href="{{ route('rules') }}">Rules</a>
            @auth
                <a href="{{ route('dashboard') }}">Dashboard</a>
                @if (auth()->user()->isReviewer() || auth()->user()->isAdmin())
                    <a href="{{ route('queue') }}">Review queue</a>
                @endif
                <a href="{{ route('billing') }}">Billing</a>
                <a href="{{ route('settings') }}">Settings</a>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('reviewers.index') }}">Reviewers</a>
                    <a href="{{ route('audit') }}">Audit</a>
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
    {{ config('theme.name') }} — {{ config('theme.tagline') }} · A named person reviewed this; this prototype carries no real legal liability.
</footer>
</body>
</html>
