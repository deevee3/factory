@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="card">
        <h1>Account and season</h1>
        <p class="muted">
            Identity comes from Albert Pass (WorkOS). {{ config('theme.name') }} stores only the
            co-op name and season dates in {{ config('factory.schema') }}.lobster_profiles.
        </p>

        <form method="POST" action="{{ route('settings.update') }}">
            @csrf
            @method('PUT')

            <label for="display_name">Name on the dock</label>
            <input type="text" id="display_name" name="display_name" value="{{ old('display_name', $user->display_name) }}" required>

            <label for="email">Email</label>
            <input type="email" id="email" value="{{ $user->email }}" readonly>
            <p class="muted">Email is managed in Albert Pass, not here.</p>

            <label for="co_op_name">Co-op name</label>
            <input type="text" id="co_op_name" name="co_op_name" value="{{ old('co_op_name', $profile?->co_op_name) }}" required>

            <label for="season_start">Season start</label>
            <input type="date" id="season_start" name="season_start" value="{{ old('season_start', $profile?->season_start?->format('Y-m-d')) }}">

            <label for="season_end">Season end</label>
            <input type="date" id="season_end" name="season_end" value="{{ old('season_end', $profile?->season_end?->format('Y-m-d')) }}">

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">Save</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Plan</h2>
        <p>Status: <strong>{{ $profile?->plan_status ?? 'free' }}</strong></p>
        @if ($subscription)
            <p>Stripe: {{ $subscription->stripe_status }} · renews {{ $subscription->next_billing_at?->toDateString() }}</p>
        @endif
        <p><a href="{{ route('billing') }}">Billing</a></p>
    </div>

    <div class="card">
        <h2>Sign out</h2>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="button secondary">Sign out</button>
        </form>
    </div>
@endsection
