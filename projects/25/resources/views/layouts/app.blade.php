<?php $theme = \App\Support\OrgTheme::for(auth()->user()); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $theme['name'] }} @hasSection('title') — @yield('title') @endif</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,400;9..144,600;9..144,700&family=Inter:wght@400;500;600&display=swap">
    <style>
        :root {
            --primary: {{ $theme['colors']['primary'] }};
            --accent: {{ $theme['colors']['accent'] }};
            --background: {{ $theme['colors']['background'] }};
            --surface: {{ $theme['colors']['surface'] }};
            --text: {{ $theme['colors']['text'] }};
            --muted: {{ $theme['colors']['muted'] }};
            --font-sans: {{ $theme['fonts']['sans'] }};
            --font-display: {{ $theme['fonts']['display'] }};
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: var(--font-sans); background: var(--background); color: var(--text); line-height: 1.5; }
        a { color: var(--primary); }
        header { border-bottom: 3px solid var(--primary); background: var(--surface); }
        .header-inner { max-width: 880px; margin: 0 auto; padding: 14px 20px; display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--text); font-family: var(--font-display); font-weight: 700; font-size: 18px; margin-right: auto; }
        .brand img { height: 32px; width: 32px; }
        nav { display: flex; align-items: center; gap: 12px; font-size: 14px; }
        nav a { text-decoration: none; color: var(--text); }
        nav a:hover { color: var(--primary); }
        main { max-width: 880px; margin: 0 auto; padding: 28px 20px 48px; }
        footer { max-width: 880px; margin: 0 auto; padding: 0 20px 28px; color: var(--muted); font-size: 13px; }
        h1 { font-family: var(--font-display); font-size: 28px; margin: 0 0 6px; }
        h2 { margin: 0 0 8px; font-size: 18px; font-family: var(--font-display); }
        h3 { margin: 12px 0 6px; font-size: 15px; font-family: var(--font-display); }
        .card { background: var(--surface); border: 1px solid var(--accent); border-radius: 10px; padding: 18px 20px; margin-bottom: 18px; }
        .card p { margin: 6px 0; }
        .muted { color: var(--muted); font-size: 14px; }
        .anchor-line { display: inline-block; width: 3px; height: 16px; background: var(--primary); border-radius: 2px; }
        .badge { display: inline-flex; align-items: center; gap: 6px; border-radius: 6px; padding: 4px 9px; font-size: 12px; border: 1px solid var(--muted); background: var(--surface); }
        .badge.done { border-color: var(--primary); background: var(--primary); color: #fff; }
        .button { display: inline-block; background: var(--primary); color: #fff; border: 0; border-radius: 8px; padding: 10px 16px; font-size: 14px; cursor: pointer; text-decoration: none; }
        .button.secondary { background: var(--surface); color: var(--text); border: 1px solid var(--muted); }
        .button.danger { background: #8f2f20; }
        .button:disabled { opacity: .55; cursor: not-allowed; }
        .flash { border-radius: 8px; padding: 10px 14px; margin-bottom: 18px; font-size: 14px; }
        .flash.status { background: #f7f2e6; border: 1px solid var(--accent); color: var(--text); }
        .flash.error { background: #f7e6e0; border: 1px solid var(--primary); color: #7c2c18; }
        label { display: block; font-size: 13px; font-weight: 600; margin: 12px 0 4px; }
        input[type=text], input[type=email], input[type=url], input[type=number], select, textarea {
            width: 100%; max-width: 460px; font: inherit; font-size: 14px;
            border: 1px solid var(--muted); border-radius: 8px; padding: 9px 11px;
            background: var(--surface); color: var(--text);
        }
        textarea { max-width: 560px; }
        input[readonly] { background: var(--background); color: var(--muted); }
        .row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        form.inline { display: inline; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 14px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid var(--accent); }
        th { font-family: var(--font-display); font-size: 13px; color: var(--muted); }
        ul { margin: 8px 0 0; padding-left: 18px; }
    </style>
</head>
<body>
<header>
    <div class="header-inner">
        <a class="brand" href="{{ route('home') }}">
            <img src="{{ $theme['logo'] }}" alt="{{ $theme['name'] }} logo">
            {{ $theme['name'] }}
            <span class="anchor-line" aria-hidden="true"></span>
        </a>
        <nav>
            @auth
                <a href="{{ route('dashboard') }}">Dashboard</a>
                @if (auth()->user()->isStaff())
                    <a href="{{ route('clients.index') }}">Clients</a>
                    <a href="{{ route('resources.index') }}">Resources</a>
                    <a href="{{ route('report.index') }}">Report</a>
                    <a href="{{ route('org.show') }}">Org</a>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('settings') }}">Settings</a>
                        <a href="{{ route('billing') }}">Billing</a>
                    @endif
                @endif
                <a href="{{ route('account.show') }}">Account</a>
                <a href="{{ route('help') }}">Help</a>
                <form class="inline" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="button secondary">Sign out</button>
                </form>
            @else
                <a href="{{ route('login') }}">Sign in</a>
                <a href="{{ route('help') }}">Help</a>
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
    @if (auth()->check() && auth()->user()->org)
        · {{ auth()->user()->org->name }} ({{ auth()->user()->org->license_status }})
    @endif
</footer>
</body>
</html>
