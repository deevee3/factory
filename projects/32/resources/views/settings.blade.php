@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <h1>Settings</h1>

    <div class="card">
        <h2>WorkOS profile</h2>
        <p>Name: {{ $user->name }}</p>
        <p>Email: {{ $user->email }}</p>
        <p class="muted mono">WorkOS user id: {{ $user->workos_id }}</p>
        <p class="muted">Sign-in is the shared Albert Pass WorkOS application; there is no local password.
            Email and password are managed in WorkOS.</p>

        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            <label for="name">Display name</label>
            <input type="text" id="name" name="name" value="{{ $user->name }}">
            <div class="row" style="margin-top: 10px;">
                <button type="submit" class="button">Save profile</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Plan</h2>
        <p>{{ $plan->plan }} — status <span class="badge {{ $plan->plan === 'Pilot' ? 'pilot' : 'draft' }}">{{ $plan->status }}</span></p>
        <p class="muted mono">Stripe subscription: {{ $plan->stripe_subscription_id ?: 'none' }}</p>
        <p class="muted">Pilot unlocks unlimited targets, scheduled checks, teardown generation, SMTP send and CSV export.</p>
        <div class="row">
            <a class="button secondary" href="{{ route('billing') }}">Billing</a>
        </div>
    </div>

    <div class="card">
        <h2>SMTP status</h2>
        @if ($smtpConfigured)
            <p>SMTP is configured: {{ config('mail.mailers.smtp.host') }}:{{ config('mail.mailers.smtp.port') }}
                (user {{ config('mail.mailers.smtp.username') }}). Outreach send will use it.</p>
        @else
            <p class="muted">SMTP is not configured. Messages stay queued and can be marked sent by hand.
                Set these variables in .env to enable sending: <span class="mono">{{ implode(', ', $smtpMissing) }}</span>.</p>
        @endif
    </div>

    <div class="card">
        <h2>Shared database status</h2>
        <p>{{ $sharedDbEnabled ? 'Connected to the shared iMac Postgres' : 'Disconnected — running on local SQLite' }}</p>
        <p class="muted mono">Connection: {{ $connection }} · schema: {{ $schema }} ·
            @if ($sharedDbEnabled) host: {{ $dbHost }} · database: {{ $dbName }} @endif</p>
        <form method="POST" action="{{ route('settings.test-db') }}">
            @csrf
            <button type="submit" class="button">Test database connection</button>
        </form>
    </div>
@endsection
