@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="card">
        <h1>Today's calls for {{ $profile?->co_op_name ?? 'Harbor Lobster Co-op' }}</h1>
        <p class="muted">
            {{ $user->display_name }} · {{ $user->email }} ·
            <span class="badge {{ $user->isPaid() ? 'paid' : 'free' }}">{{ $user->isPaid() ? 'Paid plan' : 'Free account' }}</span>
            · Season {{ $profile?->seasonLabel() }}
        </p>
    </div>

    <div class="card">
        <h2>Top 3 recommendations</h2>

        @forelse ($recommendations as $recommendation)
            <p>
                <span class="badge risk">{{ $recommendation->risk_warning }}</span>
                {{ $recommendation->recommendation_text }}
                <span class="number">${{ $recommendation->estimated_savings }} saved</span>
                <a href="{{ route('trips.show', $recommendation->trip_id) }}">trip {{ $recommendation->trip_id }}</a>
            </p>
        @empty
            <p class="muted">
                No recommendations yet. Log a trip and the rule engine will write one for you.
            </p>
        @endforelse

        <p><a href="{{ route('trips.create') }}">Log a trip</a> · <a href="{{ route('recommendations') }}">All season recommendations</a></p>
    </div>

    <div class="card">
        <h2>Season totals</h2>
        <div class="totals">
            <span><span class="number">{{ $tripCount }}</span> trips logged</span>
            <span><span class="number">{{ $totalCatch }}</span> lobsters</span>
            <span><span class="number">${{ $estimatedSavings }}</span> estimated savings</span>
        </div>
        <p class="muted">Counts come from {{ config('factory.schema') }}.lobster_trips and lobster_recommendations.</p>
    </div>

    <div class="card">
        <h2>Open gear issues</h2>
        @forelse ($openGearIssues as $issue)
            <p>
                <span class="badge open">open</span>
                {{ $issue->issue_type }} ({{ $issue->severity }}) on trip {{ $issue->trip_id }}
                <a href="{{ route('trips.show', $issue->trip_id) }}">open trip</a>
            </p>
        @empty
            <p class="muted">Nothing to fix. Gear is sound.</p>
        @endforelse
        <p><a href="{{ route('gear_issues.index') }}">Gear issues</a></p>
    </div>

    <div class="card">
        <h2>Last 5 trips</h2>
        @if ($trips->isEmpty())
            <p class="muted">No trips logged yet.</p>
        @else
            <table>
                <thead>
                    <tr><th>Date</th><th>Location</th><th>Weather</th><th>Catch</th><th>Gear</th><th>Price</th></tr>
                </thead>
                <tbody>
                    @foreach ($trips as $trip)
                        <tr>
                            <td>{{ $trip->trip_date->format('Y-m-d') }}</td>
                            <td><a href="{{ route('trips.show', $trip->id) }}">{{ $trip->location }}</a></td>
                            <td>{{ $trip->weatherLabel() }}</td>
                            <td>{{ $trip->catch_count }}</td>
                            <td>{{ $trip->gearIssueLabel() }}</td>
                            <td>{{ $trip->market_price ? '$'.number_format((float) $trip->market_price, 2).'/lb' : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @if (! $user->isPaid() && $tripCount >= $tripLimit)
            <p class="muted">
                Free accounts log {{ $tripLimit }} trips.
                <a href="{{ route('billing') }}">Upgrade for $5/mo or $49 for the season</a> to log the whole season and export it.
            </p>
        @endif
    </div>

    <div class="card">
        <h2>Billing</h2>
        <p>Plan status: <strong>{{ $profile?->plan_status ?? 'free' }}</strong></p>
        @if ($subscription)
            <p>Stripe subscription: <strong>{{ $subscription->stripe_status }}</strong></p>
        @endif
        <p><a href="{{ route('billing') }}">Billing</a></p>
    </div>
@endsection
