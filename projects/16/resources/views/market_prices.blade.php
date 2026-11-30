@extends('layouts.app')

@section('title', 'Market prices')

@section('content')
    <div class="card">
        <h1>Market prices</h1>
        <p class="muted">What the dock is paying per pound. Recording a price updates the trip and re-runs the recommendations.</p>

        <form method="POST" action="{{ route('market_prices.store') }}">
            @csrf
            <label for="trip_id">Trip</label>
            <select id="trip_id" name="trip_id" required>
                @foreach ($trips as $trip)
                    <option value="{{ $trip->id }}">{{ $trip->trip_date->format('Y-m-d') }} — {{ $trip->location }}</option>
                @endforeach
            </select>

            <label for="price_per_lb">Price per lb ($)</label>
            <input type="number" id="price_per_lb" name="price_per_lb" min="0" step="0.01" required>

            <label for="source_note">Source</label>
            <input type="text" id="source_note" name="source_note" value="Dock price">

            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Record price</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Prices this season</h2>
        @if ($prices->isEmpty())
            <p class="muted">No prices recorded yet.</p>
        @else
            <table>
                <thead><tr><th>Trip</th><th>Price</th><th>Source</th><th>Recorded</th></tr></thead>
                <tbody>
                    @foreach ($prices as $price)
                        <tr>
                            <td><a href="{{ route('trips.show', $price->trip_id) }}">{{ $price->trip?->location }}</a></td>
                            <td>${{ number_format((float) $price->price_per_lb, 2) }}/lb</td>
                            <td>{{ $price->source_note }}</td>
                            <td>{{ $price->recorded_at?->format('Y-m-d H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
