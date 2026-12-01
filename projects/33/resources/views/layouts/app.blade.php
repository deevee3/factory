<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('theme.name') }} @hasSection('title') — @yield('title') @endif</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;600;700&family=IBM+Plex+Mono:wght@400;600&display=swap">
    <style>
        :root {
            --primary: {{ config('theme.colors.primary') }};
            --accent: {{ config('theme.colors.accent') }};
            --background: {{ config('theme.colors.background') }};
            --surface: {{ config('theme.colors.surface') }};
            --text: {{ config('theme.colors.text') }};
            --muted: {{ config('theme.colors.muted') }};
            --border: {{ config('theme.colors.border') }};
            --font-sans: {{ config('theme.fonts.sans') }};
            --font-display: {{ config('theme.fonts.display') }};
            --font-mono: {{ config('theme.fonts.mono') }};
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: var(--font-sans); background: var(--background); color: var(--text); line-height: 1.5; }
        a { color: var(--primary); }
        header { background: var(--primary); border-bottom: 3px solid var(--accent); }
        .header-inner { max-width: 920px; margin: 0 auto; padding: 14px 20px; display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--background); font-family: var(--font-display); font-weight: 700; font-size: 18px; margin-right: auto; }
        .brand img { height: 30px; width: 30px; }
        nav { display: flex; align-items: center; gap: 12px; font-size: 14px; }
        nav a { text-decoration: none; color: var(--background); }
        nav a:hover { color: var(--accent); }
        main { max-width: 920px; margin: 0 auto; padding: 28px 20px 48px; }
        footer { max-width: 920px; margin: 0 auto; padding: 0 20px 28px; color: var(--muted); font-size: 13px; }
        h1 { font-family: var(--font-display); font-size: 28px; margin: 0 0 6px; }
        h2 { margin: 0 0 8px; font-size: 18px; font-family: var(--font-display); }
        h3 { margin: 12px 0 6px; font-size: 15px; font-family: var(--font-display); }
        .card { background: var(--surface); border: 1px solid var(--border); border-radius: 10px; padding: 18px 20px; margin-bottom: 18px; }
        .card p { margin: 6px 0; }
        .muted { color: var(--muted); font-size: 14px; }
        .mono { font-family: var(--font-mono); }
        .number { font-family: var(--font-mono); font-weight: 600; }
        .button { display: inline-block; background: var(--accent); color: var(--primary); border: 0; border-radius: 8px; padding: 10px 16px; font-size: 14px; cursor: pointer; text-decoration: none; font-family: var(--font-display); font-weight: 600; }
        .button:hover { background: var(--primary); color: var(--background); }
        .button.secondary { background: var(--primary); color: var(--background); }
        .button.secondary:hover { background: var(--accent); color: var(--primary); }
        .button.danger { background: #B3261E; color: #fff; }
        .button:disabled { opacity: .55; cursor: not-allowed; }
        .flash { border-radius: 8px; padding: 10px 14px; margin-bottom: 18px; font-size: 14px; }
        .flash.status { background: var(--surface); border: 1px solid var(--accent); color: var(--primary); }
        .flash.error { background: #FDECEA; border: 1px solid #B3261E; color: #7A1A13; }
        label { display: block; font-size: 13px; font-weight: 600; margin: 12px 0 4px; }
        input[type=text], input[type=number], input[type=email], select { width: 100%; max-width: 420px; font-family: var(--font-mono); font-size: 14px; border: 1px solid var(--border); border-radius: 8px; padding: 9px 11px; background: var(--surface); color: var(--text); }
        textarea { width: 100%; max-width: 560px; font-family: var(--font-mono); font-size: 14px; border: 1px solid var(--border); border-radius: 8px; padding: 9px 11px; background: var(--surface); color: var(--text); }
        input[readonly] { background: var(--background); color: var(--muted); }
        .row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        form.inline { display: inline; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 14px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid var(--border); }
        th { font-family: var(--font-display); font-size: 13px; color: var(--muted); }
        td.number { font-family: var(--font-mono); font-weight: 600; }
        .badge { display: inline-block; border-radius: 6px; padding: 3px 8px; font-family: var(--font-mono); font-size: 12px; border: 1px solid var(--border); }
        .badge.paid { background: var(--surface); border-color: var(--accent); color: var(--primary); }
        .badge.pending { background: var(--surface); border-color: var(--border); color: var(--muted); }
        .badge.failed, .badge.cancelled { background: #FDECEA; border-color: #B3261E; color: #7A1A13; }
        .badge.locked { background: var(--primary); border-color: var(--primary); color: var(--background); }
        .rank { font-family: var(--font-mono); font-size: 12px; color: var(--muted); }
        .score { font-family: var(--font-mono); font-weight: 600; color: var(--accent); }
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
            <a href="{{ route('calculator') }}">Calculator</a>
            <a href="{{ route('templates') }}">Template pack</a>
            <a href="{{ route('review') }}">Rate review</a>
            @auth
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <a href="{{ route('tools') }}">Registry</a>
                <a href="{{ route('billing') }}">Billing</a>
                @if (Auth::user()->isAdmin())
                    <a href="{{ route('review.queue') }}">Review queue</a>
                @endif
                <a href="{{ route('settings') }}">Account</a>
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
