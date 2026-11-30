@extends('layouts.app')

@section('title', 'Recommendations')

@section('content')
    <div class="card">
        <h1>Season recommendations</h1>
        <p class="muted">Every recommendation is a rule from lobster_rules that fired on one of your trips.</p>

        <form method="GET" action="{{ route('recommendations') }}" class="row" style="margin-top: 12px;">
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

            <label for="min_catch">Min catch</label>
            <input type="number" id="min_catch" name="min_catch" value="{{ $filters['min_catch'] }}">

            <label for="min_price">Min price</label>
            <input type="number" id="min_price" name="min_price" value="{{ $filters['min_price'] }}" step="0.01">

            <label for="risk">Risk</label>
            <input type="text" id="risk" name="risk" value="{{ $filters['risk'] }}">

            <button type="submit" class="button">Filter</button>
        </form>
    </div>

    <div class="card">
        @if ($recommendations->isEmpty())
            <p class="muted">No recommendations match. Log a trip to get one.</p>
        @else
            <table>
                <thead>
                    <tr><th>Date</th><th>Recommendation</th><th>Risk</th><th>Savings</th><th>Rule</th></tr>
                </thead>
                <tbody>
                    @foreach ($recommendations as $recommendation)
                        <tr>
                            <td>{{ $recommendation->trip?->trip_date->format('Y-m-d') }}</td>
                            <td><a href="{{ route('trips.show', $recommendation->trip_id) }}">{{ $recommendation->recommendation_text }}</a></td>
                            <td><span class="badge risk">{{ $recommendation->risk_warning }}</span></td>
                            <td>${{ $recommendation->estimated_savings }}</td>
                            <td class="muted">#{{ $recommendation->rule_id }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
