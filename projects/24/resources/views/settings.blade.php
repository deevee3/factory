@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="card">
        <h2>Account</h2>
        <p class="muted">Your identity comes from Albert Pass (WorkOS). WorkOS fields are read-only here.</p>

        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')

            <label for="name">Display name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ $user->email }}" readonly>

            <label for="workos_id">WorkOS user ID</label>
            <input type="text" id="workos_id" value="{{ $user->workos_id ?? 'not linked yet' }}" readonly>

            <label for="plan">Plan</label>
            <select id="plan" name="plan">
                <option value="free" {{ $settings->plan === 'free' ? 'selected' : '' }}>Free</option>
                <option value="pilot" {{ $settings->plan === 'pilot' ? 'selected' : '' }}>Pilot</option>
            </select>
            <p class="muted">
                Plan status is stored in this app's settings table. Pilot features unlock only when the
                Stripe subscription is active — choosing Pilot here does not charge anything by itself.
            </p>

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">Save changes</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Plan status</h2>
        <p>
            Plan: <strong>{{ $settings->plan }}</strong>
            · Subscription: <strong>{{ $settings->subscription_status }}</strong>
            · Saved cards: {{ $savedCount }}
            @if ($settings->last_draw_at)
                · Last draw: {{ $settings->last_draw_at->toDateString() }}
            @endif
        </p>
        @if ($settings->isPilot())
            <div class="row" style="margin-top: 12px;">
                <a class="button" href="{{ route('saved.export', ['format' => 'csv']) }}">Export saved cards (CSV)</a>
                <a class="button secondary" href="{{ route('saved.export', ['format' => 'json']) }}">Export saved cards (JSON)</a>
            </div>
        @endif
        <p><a href="{{ route('billing') }}">Billing</a></p>
    </div>

    <div class="card">
        <h2>Sign out</h2>
        <p class="muted">Signing out ends this browser session. WorkOS keeps your account.</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="button secondary">Sign out</button>
        </form>
    </div>
@endsection
