<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('theme.name') }} @hasSection('title') — @yield('title') @endif</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Source+Serif+4:wght@600;700&display=swap" rel="stylesheet">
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
            /* Due-status colours from the PRD rule table. */
            --overdue: #B3261E;
            --due-today: #D9822B;
            --upcoming: #4F7A52;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: var(--font-sans); background: var(--background); color: var(--text); line-height: 1.5; }
        h1, h2 { font-family: var(--font-display); }
        a { color: var(--primary); }
        header { border-bottom: 1px solid #d8d0bf; background: var(--surface); }
        .header-inner { max-width: 900px; margin: 0 auto; padding: 14px 20px; display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--text); font-family: var(--font-display); font-weight: 700; font-size: 18px; margin-right: auto; }
        .brand img { height: 32px; width: 32px; }
        nav { display: flex; align-items: center; gap: 12px; font-size: 14px; flex-wrap: wrap; }
        nav a { text-decoration: none; color: var(--text); }
        nav a:hover { color: var(--primary); }
        main { max-width: 900px; margin: 0 auto; padding: 28px 20px 48px; }
        footer { max-width: 900px; margin: 0 auto; padding: 0 20px 28px; color: var(--muted); font-size: 13px; }
        .card { background: #fff; border: 1px solid #d8d0bf; border-radius: 10px; padding: 18px 20px; margin-bottom: 18px; }
        .card h2 { margin: 0 0 8px; font-size: 18px; }
        .card p { margin: 6px 0; }
        .muted { color: var(--muted); font-size: 14px; }
        .button { display: inline-block; background: var(--primary); color: #fff; border: 0; border-radius: 8px; padding: 10px 16px; font-size: 14px; cursor: pointer; text-decoration: none; }
        .button.accent { background: var(--accent); }
        .button.secondary { background: #fff; color: var(--text); border: 1px solid #c9c0ad; }
        .button.danger { background: var(--overdue); }
        .button:disabled { opacity: .55; cursor: not-allowed; }
        .flash { border-radius: 8px; padding: 10px 14px; margin-bottom: 18px; font-size: 14px; }
        .flash.status { background: #eaf3ec; border: 1px solid #b7d3b8; color: #24512c; }
        .flash.error { background: #fdeceb; border: 1px solid #e7b8b4; color: #8b2018; }
        label { display: block; font-size: 13px; font-weight: 600; margin: 12px 0 4px; }
        input[type=text], input[type=email], input[type=date], input[type=time], textarea, select { width: 100%; max-width: 420px; font: inherit; font-size: 14px; border: 1px solid #c9c0ad; border-radius: 8px; padding: 9px 11px; background: #fff; }
        input[readonly] { background: var(--surface); color: var(--muted); }
        .row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        form.inline { display: inline; }
        ul.care-list { list-style: none; margin: 8px 0 0; padding: 0; }
        ul.care-list li { padding: 8px 0; border-bottom: 1px solid #e3dbc9; font-size: 14px; }
        ul.care-list li:last-child { border-bottom: 0; }
        .status { display: inline-block; padding: 3px 8px; border-radius: 6px; font-size: 12px; font-weight: 600; }
        .status.overdue { background: #fdeceb; color: var(--overdue); }
        .status.due-today { background: #f9e8d5; color: #8a4b16; }
        .status.upcoming { background: #eaf3ec; color: var(--upcoming); }
        .status.done { background: var(--surface); color: var(--muted); }
        .summary-text { font-family: var(--font-display); white-space: pre-wrap; background: #fff; border: 1px solid #c9c0ad; border-radius: 8px; padding: 14px; margin-top: 12px; }
        .plans { display: flex; gap: 14px; flex-wrap: wrap; }
        .plan { background: #fff; border: 1px solid #c9c0ad; border-radius: 10px; padding: 14px 16px; min-width: 220px; }
        .plan strong { font-family: var(--font-display); }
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
                <a href="{{ route('tasks') }}">Tasks</a>
                <a href="{{ route('medications') }}">Medications</a>
                <a href="{{ route('appointments') }}">Appointments</a>
                <a href="{{ route('helpers') }}">Helpers</a>
                <a href="{{ route('notes') }}">Notes</a>
                <a href="{{ route('summary') }}">Summary</a>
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
