@extends('layouts.app')

@section('title', 'Trip log')

@section('content')
    <div class="card">
        <h1>Log a trip</h1>
        <p class="muted">Date, location, weather, catch, gear issue, market price. The rule engine
        runs as soon as you save.</p>

        @if (! $canLogMore)
            <div class="flash error">
                Free accounts log {{ $tripLimit }} trips and you have {{ $tripsUsed }}.
                Upgrade for $5/mo or $49 for the season to keep logging the whole season.
            </div>
        @endif

        <form method="POST" action="{{ route('trips.store') }}">
            @csrf

            <label for="trip_date">Trip date</label>
            <input type="date" id="trip_date" name="trip_date" value="{{ old('trip_date', now()->format('Y-m-d')) }}" required>

            <label for="location">Location</label>
            <input type="text" id="location" name="location" value="{{ old('location') }}" placeholder="Harbor A" required>

            <label for="weather">Weather (required)</label>
            <select id="weather" name="weather" required>
                @foreach ($weatherOptions as $value => $label)
                    <option value="{{ $value }}" {{ old('weather') === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>

            <label for="catch_count">Catch count</label>
            <input type="number" id="catch_count" name="catch_count" value="{{ old('catch_count', 0) }}" min="0" required>

            <label for="gear_issue_type">Gear issue</label>
            <select id="gear_issue_type" name="gear_issue_type">
                @foreach ($gearOptions as $value => $label)
                    <option value="{{ $value }}" {{ old('gear_issue_type') === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>

            <label for="market_price">Market price per lb ($)</label>
            <input type="number" id="market_price" name="market_price" value="{{ old('market_price') }}" min="0" step="0.01">
            <p class="muted">No price? The trip still saves; market-price rules are skipped and you get a warning.</p>

            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="4" value="{{ old('notes') }}"></textarea>

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button" {{ $canLogMore ? '' : 'disabled' }}>Save trip</button>
                <a class="button secondary" href="{{ route('dashboard') }}">Back</a>
            </div>
        </form>
    </div>
@endsection
