<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('theme.name') }} @hasSection('title') — @yield('title') @endif</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Source+Serif+4:opsz,wght@8..60,400;8..60,600&family=IBM+Plex+Sans:wght@400;600&display=swap">
    <style>
        :root {
            --primary: {{ config('theme.colors.primary') }};   /* Ink */
            --accent: {{ config('theme.colors.accent') }};     /* Moss */
            --ember: {{ config('theme.colors.ember') }};       /* Ember */
            --background: {{ config('theme.colors.background') }}; /* Paper */
            --surface: {{ config('theme.colors.surface') }};
            --text: {{ config('theme.colors.text') }};
            --muted: {{ config('theme.colors.muted') }};
            --font-sans: {{ config('theme.fonts.sans') }};
            --font-display: {{ config('theme.fonts.display') }};
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: var(--font-sans); background: var(--background); color: var(--text); line-height: 1.5; }
        h1, h2 { font-family: var(--font-display); }
        a { color: var(--primary); }
        header { border-bottom: 1px solid #d8d2c4; background: var(--surface); }
        .header-inner { max-width: 880px; margin: 0 auto; padding: 14px 20px; display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--text); font-family: var(--font-display); font-weight: 600; font-size: 18px; margin-right: auto; }
        .brand img { height: 32px; width: 32px; }
        nav { display: flex; align-items: center; gap: 14px; font-size: 14px; }
        nav a { text-decoration: none; color: var(--text); }
        nav a:hover { color: var(--ember); }
        main { max-width: 880px; margin: 0 auto; padding: 28px 20px 48px; }
        footer { max-width: 880px; margin: 0 auto; padding: 0 20px 28px; color: var(--muted); font-size: 13px; }
        .card { background: var(--surface); border: 1px solid #d8d2c4; border-radius: 10px; padding: 18px 20px; margin-bottom: 18px; }
        .card h2 { margin: 0 0 8px; font-size: 18px; }
        .card p { margin: 6px 0; }
        .muted { color: var(--muted); font-size: 14px; }
        .button { display: inline-block; background: var(--primary); color: #fff; border: 0; border-radius: 8px; padding: 10px 16px; font-size: 14px; cursor: pointer; text-decoration: none; }
        .button.secondary { background: var(--surface); color: var(--text); border: 1px solid #c9c2b4; }
        .button.ember { background: var(--ember); }
        .button.moss { background: var(--accent); }
        .button:disabled { opacity: .55; cursor: not-allowed; }
        .flash { border-radius: 8px; padding: 10px 14px; margin-bottom: 18px; font-size: 14px; }
        .flash.status { background: #eef6f1; border: 1px solid #b7d5c5; color: #1d4a3a; }
        .flash.error { background: #fdf0ec; border: 1px solid #e6b8a8; color: #8a2f1c; }
        label { display: block; font-size: 13px; font-weight: 600; margin: 12px 0 4px; }
        input[type=text], input[type=email], input[type=number], input[type=date], select { width: 100%; max-width: 420px; font: inherit; font-size: 14px; border: 1px solid #c9c2b4; border-radius: 8px; padding: 9px 11px; background: var(--surface); color: var(--text); }
        input[readonly] { background: var(--surface); color: var(--muted); }
        .row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        form.inline { display: inline; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #d8d2c4; }
        th { font-size: 13px; color: var(--muted); }
        .timer { font-family: var(--font-display); font-size: 34px; font-weight: 600; margin: 10px 0 6px; }
        .progress { background: #e3dcce; border-radius: 8px; height: 12px; overflow: hidden; }
        .progress-fill { background: var(--accent); height: 100%; width: 0; }
        .badge { display: inline-block; background: var(--accent); color: #fff; border-radius: 6px; padding: 4px 10px; font-size: 12px; }
        .badge.ember { background: var(--ember); }
        .badge.plain { background: var(--surface); color: var(--muted); border: 1px solid #c9c2b4; }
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
                <a href="{{ route('history') }}">History</a>
                <a href="{{ route('pack') }}">Pack</a>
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
