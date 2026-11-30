@extends('layouts.app')

@section('title', 'Edit trip')

@section('content')
    <div class="card">
        <h1>Edit trip — {{ $trip->location }}</h1>

        <form method="POST" action="{{ route('trips.update', $trip->id) }}">
            @csrf
            @method('PUT')

            <label for="trip_date">Trip date</label>
            <input type="date" id="trip_date" name="trip_date" value="{{ old('trip_date', $trip->trip_date->format('Y-m-d')) }}" required>

            <label for="location">Location</label>
            <input type="text" id="location" name="location" value="{{ old('location', $trip->location) }}" required>

            <label for="weather">Weather (required)</label>
            <select id="weather" name="weather" required>
                @foreach ($weatherOptions as $value => $label)
                    <option value="{{ $value }}" {{ old('weather', $trip->weather) === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>

            <label for="catch_count">Catch count</label>
            <input type="number" id="catch_count" name="catch_count" value="{{ old('catch_count', $trip->catch_count) }}" min="0" required>

            <label for="gear_issue_type">Gear issue</label>
            <select id="gear_issue_type" name="gear_issue_type">
                @foreach ($gearOptions as $value => $label)
                    <option value="{{ $value }}" {{ old('gear_issue_type', $trip->gear_issue_type) === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>

            <label for="market_price">Market price per lb ($)</label>
            <input type="number" id="market_price" name="market_price" value="{{ old('market_price', $trip->market_price) }}" min="0" step="0.01">

            <label for="outcome">Outcome</label>
            <input type="text" id="outcome" name="outcome" value="{{ old('outcome', $trip->outcome) }}">

            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="4">{{ old('notes', $trip->notes) }}</textarea>

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">Save changes</button>
                <a class="button secondary" href="{{ route('trips.show', $trip->id) }}">Cancel</a>
            </div>
        </form>
    </div>
@endsection
