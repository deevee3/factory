@extends('layouts.app')

@section('content')
    <h1>Log a trip in 30 seconds. Leave the dock with one clear call.</h1>
    <p class="muted">{{ config('theme.tagline') }} Built for independent lobster fishermen in the Harbor Lobster Co-op.</p>

    <div class="card">
        <h2>The problem</h2>
        <p>500 independent lobster fishermen are too small for vendors to serve, but every
        week the same things cost them money: wasted trips, gear that fails, the wrong day to
        sell, and local knowledge that lives in nobody's notebook.</p>
        <p>Dock Decision keeps the season log, runs the co-op's rules against each trip, and
        tells you the one thing to do next: fix this trap, sell today, or wait for weather.</p>
    </div>

    <div class="card">
        <h2>How the loop works</h2>
        <ol>
            <li>Log a trip: location, weather, catch, gear issue, market price.</li>
            <li>The rule engine matches the trip against the co-op's stored rules and writes
                one recommendation: where to fish, what to fix, or when to sell.</li>
            <li>Record the outcome. Season totals, gear issues and savings build up in the logbook.</li>
        </ol>
    </div>

    <div class="card">
        <h2>Sample recommendation from the seeded season</h2>
        <p class="muted">Read straight from the sample trips in the shared database — no sign-in needed.</p>

        @foreach ($sampleTrips as $trip)
            <p>
                <strong>{{ $trip->location }}, {{ $trip->trip_date->format('M j') }}</strong>
                — {{ $trip->weatherLabel() }}, {{ $trip->catch_count }} lobsters,
                {{ $trip->gearIssueLabel() }}, ${{ number_format((float) $trip->market_price, 2) }}/lb.
            </p>
        @endforeach

        @forelse ($sampleRecommendations as $recommendation)
            <p>
                <span class="badge risk">{{ $recommendation->risk_warning }}</span>
                {{ $recommendation->recommendation_text }}
                <span class="number">est. savings ${{ $recommendation->estimated_savings }}</span>
            </p>
        @empty
            <p class="muted">No seeded recommendations yet — run <code>php artisan migrate</code>.</p>
        @endforelse

        <p class="muted">
            In the seeded sample trips, the trips that carried a gear issue before departure
            landed the smallest catch. Sample data only — not live peer data.
        </p>
    </div>

    <div class="card">
        <h2>Rules the co-op uses ({{ $rules->count() }} rules in {{ config('factory.schema') }}.lobster_rules)</h2>
        <table>
            <thead>
                <tr>
                    <th>Weather</th>
                    <th>Catch</th>
                    <th>Gear</th>
                    <th>Market</th>
                    <th>Call</th>
                    <th>Savings</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rules as $rule)
                    <tr>
                        <td>{{ $rule->weatherLabel() }}</td>
                        <td>{{ $rule->catchBand() }}</td>
                        <td>{{ $rule->gearLabel() }}</td>
                        <td>{{ $rule->priceBand() }}</td>
                        <td>{{ $rule->recommendation_text }}</td>
                        <td>${{ $rule->estimated_savings }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Price</h2>
        <p><strong>Free</strong> — trip logging, recommendations, gear issues, 5-trip logbook, review request.</p>
        <p><strong>$5/mo</strong> — unlimited trips, CSV export, full season logbook, quarterly review notes.</p>
        <p><strong>$49/season</strong> — the same, for the whole season.</p>
        <p>
            <a class="button" href="{{ route('login') }}">Sign in with Albert Pass</a>
        </p>
        <p class="muted">Sign-in is through the shared Albert Pass WorkOS application. Harbor Lobster Co-op members pilot the season plan first.</p>
    </div>
@endsection
