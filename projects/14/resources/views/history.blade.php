@extends('layouts.app')

@section('title', 'History')

@section('content')
    <div class="card">
        <h2>Your asks</h2>
        <form method="GET" action="{{ route('history') }}">
            <label for="status">Status</label>
            <select name="status" id="status">
                <option value="">All</option>
                @foreach (['draft', 'pending', 'answered', 'rated'] as $status)
                    <option value="{{ $status }}" {{ (($filters['status'] ?? '') === $status) ? 'selected' : '' }}>{{ $status }}</option>
                @endforeach
            </select>

            <label for="city">City</label>
            <select name="city" id="city">
                <option value="">All</option>
                @foreach ($cities as $city)
                    <option value="{{ $city }}" {{ (($filters['city'] ?? '') === $city) ? 'selected' : '' }}>{{ $city }}</option>
                @endforeach
            </select>

            <label for="occasion">Occasion</label>
            <select name="occasion" id="occasion">
                <option value="">All</option>
                @foreach ($occasions as $occasion)
                    <option value="{{ $occasion }}" {{ (($filters['occasion'] ?? '') === $occasion) ? 'selected' : '' }}>{{ $occasion }}</option>
                @endforeach
            </select>

            <label for="rating">Rating</label>
            <select name="rating" id="rating">
                <option value="">Any</option>
                <option value="yes" {{ (($filters['rating'] ?? '') === 'yes') ? 'selected' : '' }}>Yes</option>
                <option value="no" {{ (($filters['rating'] ?? '') === 'no') ? 'selected' : '' }}>No</option>
            </select>

            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Filter</button>
            </div>
        </form>
    </div>

    <div class="card">
        @if ($asks->isEmpty())
            <p class="muted">Nothing matches that filter yet.</p>
        @else
            <table>
                <thead>
                    <tr><th>Ask</th><th>Status</th><th>Pick</th><th>Rating</th></tr>
                </thead>
                <tbody>
                    @foreach ($asks as $ask)
                        <tr>
                            <td><a href="{{ route('asks.show', $ask) }}">{{ $ask->city }} · {{ $ask->occasion }} · {{ $ask->vibe }}</a></td>
                            <td><span class="badge {{ $ask->status }}">{{ $ask->status }}</span></td>
                            <td>{{ $ask->pick?->pick_name ?? '—' }}</td>
                            <td>{{ $ask->ratings->pluck('rating')->join(', ') ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
