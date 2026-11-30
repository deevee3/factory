@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <h1>Settings</h1>

    <div class="card">
        <h2>Account</h2>
        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')

            <label for="name">Display name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ $user->email }}" readonly>
            <p class="muted">Email is managed by Albert Pass (WorkOS) and cannot be changed here.</p>

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">Save changes</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Albert Pass (WorkOS) connection</h2>
        <p>Signed in as <strong>{{ $user->name }}</strong> (WorkOS id: {{ $user->workos_id ?? 'not set' }}).</p>
        <p>Callback URL this app registered under the shared Albert Pass application:
            <code>{{ $callbackUrl }}</code></p>
        <p>
            @if ($workosConfigured)
                Status: configured.
            @else
                Status: not configured — set WORKOS_CLIENT_ID and WORKOS_API_KEY in .env, then
                register <code>{{ $callbackUrl }}</code> under the shared Albert Pass application.
            @endif
        </p>
    </div>

    <div class="card">
        <h2>Branding</h2>
        <p>{{ config('theme.name') }} — {{ config('theme.tagline') }}</p>
        <p class="muted">
            Colors: primary {{ config('theme.colors.primary') }}, accent {{ config('theme.colors.accent') }},
            background {{ config('theme.colors.background') }}, text {{ config('theme.colors.text') }}.
        </p>
        <p class="muted">Type: {{ config('theme.fonts.display') }} for headings,
            {{ config('theme.fonts.sans') }} for body.</p>
    </div>

    <div class="card">
        <h2>Shared database</h2>
        <p>
            @if ($sharedDbEnabled)
                Connected to the shared iMac database (host <code>{{ $dbHost }}</code>, schema
                <code>{{ $dbSchema }}</code>).
            @else
                Disconnected from the shared database — running on local SQLite
                (<code>{{ $dbConnection }}</code>). Flip SHARED_DB_ENABLED back to true to reconnect;
                the app itself is not lost.
            @endif
        </p>
        <p>Status: {{ $dbReachable ? 'reachable' : 'not reachable' }}
            · app tables: {{ $dbTablesPresent ? 'present' : 'missing (run php artisan migrate)' }}</p>
    </div>

    <div class="card">
        <h2>Sign out</h2>
        <p class="muted">Signing out ends this browser session. No app data is kept in the browser.</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="button secondary">Sign out</button>
        </form>
    </div>
@endsection
