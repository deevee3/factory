@extends('layouts.app')

@section('title', 'Season logbook')

@section('content')
    <div class="card">
        <h1>Season logbook — {{ $profile->seasonLabel() }}</h1>
        <p class="muted">{{ $profile->co_op_name }} · {{ $seasonTripCount }} trips in the season</p>

        <form method="GET" action="{{ route('logbook') }}" class="row" style="margin-top: 12px;">
            <label for="month">Month (YYYY-MM)</label>
            <input type="text" id="month" name="month" value="{{ $filters['month'] }}" placeholder="2026-06">

            <label for="location">Location</label>
            <input type="text" id="location" name="location" value="{{ $filters['location'] }}">

            <label for="weather">Weather</label>
            <select id="weather" name="weather">
                <option value="">All</option>
                @foreach ($weatherOptions as $value => $label)
                    <option value="{{ $value }}" {{ $filters['weather'] === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>

            <label for="gear">Gear issue</label>
            <select id="gear" name="gear">
                <option value="">All</option>
                @foreach ($gearOptions as $value => $label)
                    @if ($value !== '')
                        <option value="{{ $value }}" {{ $filters['gear'] === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endif
                @endforeach
            </select>

            <button type="submit" class="button">Filter</button>
        </form>
    </div>

    <div class="card">
        <h2>Totals</h2>
        <div class="totals">
            <span><span class="number">{{ count($trips) }}</span> trips shown</span>
            <span><span class="number">{{ $totalCatch }}</span> lobsters</span>
            <span><span class="number">${{ number_format($totalRevenue, 2) }}</span> dock revenue</span>
            <span><span class="number">${{ $estimatedSavings }}</span> estimated savings</span>
        </div>

        @if (! $isPaid)
            <p class="muted">
                Free accounts see the first {{ $tripLimit }} trips.
                <a href="{{ route('billing') }}">Upgrade</a> for the full season and the CSV export.
            </p>
        @endif
    </div>

    <div class="card">
        <h2>Trips</h2>
        @if ($trips->isEmpty())
            <p class="muted">No trips match this filter.</p>
        @else
            <table>
                <thead>
                    <tr><th>Date</th><th>Location</th><th>Weather</th><th>Catch</th><th>Gear</th><th>Price</th><th>Outcome</th></tr>
                </thead>
                <tbody>
                    @foreach ($trips as $trip)
                        <tr>
                            <td><a href="{{ route('trips.show', $trip->id) }}">{{ $trip->trip_date->format('Y-m-d') }}</a></td>
                            <td>{{ $trip->location }}</td>
                            <td>{{ $trip->weatherLabel() }}</td>
                            <td>{{ $trip->catch_count }}</td>
                            <td>{{ $trip->gearIssueLabel() }}</td>
                            <td>{{ $trip->market_price ? '$'.number_format((float) $trip->market_price, 2) : '—' }}</td>
                            <td>{{ $trip->outcome ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if ($ownerNotes)
        <div class="card">
            <h2>Co-op review notes</h2>
            @foreach ($ownerNotes as $note)
                <p>{{ $note }}</p>
            @endforeach
        </div>
    @endif
@endsection
