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
            --primary: {{ config('theme.colors.primary') }};   /* Concrete */
            --accent: {{ config('theme.colors.accent') }};     /* Signal Orange */
            --background: {{ config('theme.colors.background') }}; /* Paper */
            --surface: {{ config('theme.colors.surface') }};
            --text: {{ config('theme.colors.text') }};
            --muted: {{ config('theme.colors.muted') }};       /* Slate */
            --success: {{ config('theme.colors.success') }};   /* Real Green */
            --font-sans: {{ config('theme.fonts.sans') }};
            --font-display: {{ config('theme.fonts.display') }};
            --font-mono: {{ config('theme.fonts.mono') }};
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: var(--font-sans); background: var(--background); color: var(--text); line-height: 1.5; }
        a { color: var(--primary); }
        header { border-bottom: 3px solid var(--primary); background: var(--surface); }
        .header-inner { max-width: 900px; margin: 0 auto; padding: 14px 20px; display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--text); font-family: var(--font-display); font-weight: 700; font-size: 18px; margin-right: auto; }
        .brand img { height: 32px; width: 32px; }
        nav { display: flex; align-items: center; gap: 14px; font-size: 14px; }
        nav a { text-decoration: none; color: var(--text); }
        nav a:hover { color: var(--accent); }
        main { max-width: 900px; margin: 0 auto; padding: 28px 20px 48px; }
        footer { max-width: 900px; margin: 0 auto; padding: 0 20px 28px; color: var(--muted); font-size: 13px; }
        h1 { font-family: var(--font-display); font-size: 30px; margin: 0 0 6px; }
        h2 { margin: 0 0 8px; font-size: 18px; font-family: var(--font-display); }
        h3 { margin: 12px 0 6px; font-size: 15px; font-family: var(--font-display); }
        .card { background: var(--surface); border: 1px solid var(--primary); border-radius: 8px; padding: 18px 20px; margin-bottom: 18px; }
        .card p { margin: 6px 0; }
        .muted { color: var(--muted); font-size: 14px; }
        .mono { font-family: var(--font-mono); }
        .number { font-family: var(--font-mono); font-weight: 600; }
        .score { font-family: var(--font-mono); font-size: 26px; font-weight: 600; color: var(--accent); }
        .button { display: inline-block; background: var(--primary); color: #fff; border: 0; border-radius: 8px; padding: 10px 16px; font-size: 14px; cursor: pointer; text-decoration: none; }
        .button:hover { background: var(--accent); color: var(--primary); }
        .button.secondary { background: var(--surface); color: var(--text); border: 1px solid var(--muted); }
        .button.success { background: var(--success); }
        .button:disabled { opacity: .55; cursor: not-allowed; }
        .flash { border-radius: 8px; padding: 10px 14px; margin-bottom: 18px; font-size: 14px; }
        .flash.status { background: #eef6ef; border: 1px solid var(--success); color: var(--success); }
        .flash.error { background: #fdf0ea; border: 1px solid var(--accent); color: var(--primary); }
        label { display: block; font-size: 13px; font-weight: 600; margin: 12px 0 4px; }
        input[type=text], input[type=email], input[type=number], input[type=date], input[type=url], select { width: 100%; max-width: 420px; font: inherit; font-size: 14px; border: 1px solid var(--muted); border-radius: 8px; padding: 9px 11px; background: var(--surface); color: var(--text); }
        textarea { width: 100%; max-width: 560px; font-family: var(--font-mono); font-size: 14px; border: 1px solid var(--muted); border-radius: 8px; padding: 9px 11px; background: var(--surface); color: var(--text); }
        input[readonly] { background: var(--background); color: var(--muted); }
        .row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        form.inline { display: inline; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 14px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid var(--muted); }
        th { font-family: var(--font-display); font-size: 13px; color: var(--muted); }
        td.number { font-family: var(--font-mono); font-weight: 600; }
        td.task { font-family: var(--font-mono); }
        .badge { display: inline-block; border-radius: 6px; padding: 3px 8px; font-family: var(--font-mono); font-size: 12px; border: 1px solid var(--muted); }
        .badge.real { background: #eef6ef; border-color: var(--success); color: var(--success); }
        .badge.theater { background: #fdf0ea; border-color: var(--accent); color: var(--primary); }
        .badge.unclear { background: var(--surface); border-color: var(--muted); color: var(--muted); }
        .badge.draft { background: var(--surface); border-color: var(--muted); color: var(--muted); }
        .badge.scored, .badge.unlocked, .badge.paid, .badge.accepted, .badge.complete { background: #eef6ef; border-color: var(--success); color: var(--success); }
        .badge.pending, .badge.submitted { background: var(--surface); border-color: var(--muted); color: var(--muted); }
        .badge.failed, .badge.cancelled, .badge.refunded { background: #fdf0ea; border-color: var(--accent); color: var(--primary); }
        .summary { font-family: var(--font-mono); font-size: 13px; white-space: pre-wrap; background: var(--surface); border: 1px solid var(--muted); border-radius: 8px; padding: 14px; margin-top: 12px; }
        ul { margin: 8px 0 0; padding-left: 20px; }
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
            <a href="{{ route('sample') }}">Sample audit</a>
            @auth
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <a href="{{ route('audit') }}">Audit</a>
                <a href="{{ route('billing') }}">Billing</a>
                <a href="{{ route('settings') }}">Settings</a>
                @if (auth()->user()->isStaff())
                    <a href="{{ route('review-queue') }}">Review queue</a>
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
    {{ config('theme.name') }} — {{ config('theme.tagline') }}
</footer>
</body>
</html>
