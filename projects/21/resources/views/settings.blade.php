@extends('layouts.app')

@section('title', 'Account')

@section('content')
    <div class="card">
        <h2>Account</h2>
        <p class="label">WorkOS identity</p>
        <p>{{ $user->name }} — {{ $user->email }}</p>
        <p class="muted">WorkOS user id: {{ $user->workos_user_id ?? 'not linked' }}. Sign-in runs through the shared Albert Pass WorkOS application; there is no local password.</p>

        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')

            <label for="name">Display name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required>

            <label for="email">Email</label>
            <input type="email" id="email" value="{{ $user->email }}" readonly>
            <p class="muted">Email is managed in WorkOS and cannot be changed here.</p>

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">Save profile</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Billing status</h2>
        <p>Plan: <strong>{{ $membership?->planLabel() ?? 'Free' }}</strong></p>
        <p>Stripe membership status: <strong>{{ $membership?->status ?? 'free' }}</strong></p>
        @if ($membership?->stripe_subscription_id)
            <p class="muted">Stripe subscription: {{ $membership->stripe_subscription_id }}</p>
        @endif
        <p>Role in the app: <strong>{{ $user->role }}</strong></p>
        <div class="row" style="margin-top: 12px;">
            <a class="button secondary" href="{{ route('billing') }}">Billing</a>
        </div>
    </div>

    <div class="card">
        <h2>Sign out</h2>
        <p class="muted">Signing out ends this browser session. Handmark keeps no WorkOS session of its own.</p>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="button secondary">Sign out</button>
        </form>
    </div>
@endsection
