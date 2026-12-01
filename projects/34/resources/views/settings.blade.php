@extends('layouts.app')

@section('title', 'Settings')

@section('content')
    <div class="card">
        <h1>Account</h1>
        <p class="meta">
            <span>Plan: <span class="number">{{ $user->isPaid() ? 'Pilot' : 'Free' }}</span></span>
            <span>WorkOS email: {{ $user->email }}</span>
            <span>Joined: {{ $user->created_at->toDateString() }}</span>
        </p>

        <form method="POST" action="{{ route('settings.update') }}" style="margin-top: 12px;">
            @csrf
            <label for="display_name">Display name</label>
            <input type="text" id="display_name" name="display_name" value="{{ $user->display_name }}">
            <div class="row" style="margin-top: 10px;">
                <button type="submit" class="button">Save</button>
            </div>
        </form>
        <p class="note">Sign-in and email are managed by Albert Pass (WorkOS). There is no local password.</p>
    </div>

    <div class="card">
        <h2>Your data</h2>
        <table>
            <thead>
                <tr><th>Records</th><th>Count</th></tr>
            </thead>
            <tbody>
                <tr><td>Saved items</td><td class="number">{{ $counts['saved'] }}</td></tr>
                <tr><td>Swaps</td><td class="number">{{ $counts['swaps'] }}</td></tr>
                <tr><td>Weekly plans</td><td class="number">{{ $counts['plans'] }}</td></tr>
                <tr><td>Feeling logs</td><td class="number">{{ $counts['logs'] }}</td></tr>
            </tbody>
        </table>

        <div class="row" style="margin-top: 12px;">
            <a class="button" href="{{ route('settings.export') }}">Export my data (CSV)</a>
            <form class="inline" method="POST" action="{{ route('settings.delete-data') }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="button danger">Delete my data</button>
            </form>
        </div>
        <p class="note">Export is part of the Pilot plan. Deleting removes saved items, swaps, plans, logs, and subscription records; your Albert Pass sign-in still works.</p>
    </div>

    <div class="card">
        <h2>Subscription</h2>
        @if ($subscriptions->isEmpty())
            <p class="muted">No subscription yet. <a href="{{ route('billing') }}">See the Pilot plan</a>.</p>
        @else
            <table>
                <thead>
                    <tr><th>Plan</th><th>Status</th><th>Price</th><th>Started</th><th>Ended</th></tr>
                </thead>
                <tbody>
                    @foreach ($subscriptions as $subscription)
                        <tr>
                            <td>{{ ucfirst($subscription->plan) }}</td>
                            <td>{{ $subscription->status }}</td>
                            <td class="number">{{ $subscription->priceLabel() }}</td>
                            <td>{{ $subscription->started_at ? $subscription->started_at->toDateString() : '—' }}</td>
                            <td>{{ $subscription->ended_at ? $subscription->ended_at->toDateString() : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
