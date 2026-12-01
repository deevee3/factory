<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('theme.name') }} @hasSection('title') — @yield('title') @endif</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Inter:wght@400;600&display=swap" rel="stylesheet">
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
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: var(--font-sans); background: var(--background); color: var(--text); line-height: 1.5; }
        a { color: var(--text); }
        header { border-bottom: 3px solid var(--primary); background: var(--text); }
        .header-inner { max-width: 900px; margin: 0 auto; padding: 14px 20px; display: flex; align-items: center; gap: 16px; flex-wrap: wrap; }
        .brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: #fff; font-family: var(--font-display); font-weight: 700; font-size: 18px; margin-right: auto; }
        .brand img { height: 32px; width: 32px; }
        nav { display: flex; align-items: center; gap: 12px; font-size: 14px; }
        nav a { text-decoration: none; color: #e9e3d8; }
        nav a:hover { color: var(--primary); }
        main { max-width: 900px; margin: 0 auto; padding: 28px 20px 48px; }
        footer { max-width: 900px; margin: 0 auto; padding: 0 20px 28px; color: var(--muted); font-size: 13px; }
        h1 { font-family: var(--font-display); font-size: 26px; margin: 0 0 6px; }
        h2 { font-family: var(--font-display); font-size: 18px; margin: 0 0 8px; }
        .card { background: var(--surface); border: 1px solid #d9d2c4; border-radius: 10px; padding: 18px 20px; margin-bottom: 18px; }
        .card.summary { background: var(--background); border-color: var(--accent); }
        .card p { margin: 6px 0; }
        .muted { color: var(--muted); font-size: 14px; }
        .score { font-family: var(--font-display); font-size: 28px; color: var(--text); }
        .badge { display: inline-block; background: var(--accent); color: #fff; border-radius: 6px; padding: 4px 10px; font-size: 12px; }
        .badge.pending { background: var(--primary); color: var(--text); }
        .button { display: inline-block; background: var(--primary); color: var(--text); border: 0; border-radius: 8px; padding: 10px 16px; font-size: 14px; font-weight: 600; cursor: pointer; text-decoration: none; }
        .button.secondary { background: var(--surface); color: var(--text); border: 1px solid var(--accent); }
        .button.danger { background: #b91c1c; color: #fff; }
        .button:disabled { opacity: .55; cursor: not-allowed; }
        .flash { border-radius: 8px; padding: 10px 14px; margin-bottom: 18px; font-size: 14px; }
        .flash.status { background: #eef6f2; border: 1px solid var(--accent); color: #234033; }
        .flash.error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        label { display: block; font-size: 13px; font-weight: 600; margin: 12px 0 4px; }
        input[type=text], input[type=email], input[type=time], input[type=date], select, textarea {
            width: 100%; max-width: 460px; font: inherit; font-size: 14px;
            border: 1px solid #d9d2c4; border-radius: 8px; padding: 9px 11px; background: #fff;
        }
        input[readonly] { background: var(--surface); color: var(--muted); }
        textarea { min-height: 90px; }
        .row { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        form.inline { display: inline; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #e3dccf; }
        th { font-size: 12px; color: var(--muted); }
        pre.summary-text { background: var(--background); border: 1px solid var(--accent); border-radius: 8px; padding: 12px 14px; font-family: var(--font-sans); white-space: pre-wrap; }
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
                <a href="{{ route('check-in.show') }}">Check-in</a>
                <a href="{{ route('summary.weekly') }}">Summary</a>
                <a href="{{ route('billing') }}">Billing</a>
                <a href="{{ route('settings') }}">Settings</a>
                @if (auth()->user()->isStaff())
                    <a href="{{ route('admin.reviews') }}">Admin review</a>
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

<script>
    // "Copy summary" on the weekly and monthly summary pages.
    const copyButton = document.getElementById('copy-summary');
    const summaryText = document.getElementById('summary-text');

    if (copyButton && summaryText) {
        copyButton.addEventListener('click', function () {
            const text = summaryText.textContent;

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(() => {
                    copyButton.textContent = 'Copied';
                });
            } else {
                const area = document.createElement('textarea');
                area.value = text;
                document.body.appendChild(area);
                area.select();
                document.execCommand('copy');
                document.body.removeChild(area);
                copyButton.textContent = 'Copied';
            }
        });
    }
</script>

<footer>
    {{ config('theme.name') }} — a check-in tool for couples, not therapy. It does not diagnose and does not replace professional care.
</footer>
</body>
</html>
