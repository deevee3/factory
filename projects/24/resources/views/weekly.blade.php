@extends('layouts.app')

@section('title', 'Weekly card sets')

@section('content')
    <div class="card">
        <h2>Weekly card sets</h2>
        <p class="muted">Sets the factory adds to the deck each week. Pilot members see the cards, get them in their draws, and can export a set.</p>
        @if (! $isPilot)
            <form method="POST" action="{{ route('billing.subscribe') }}" style="margin-top: 12px;">
                @csrf
                <input type="hidden" name="plan" value="pilot">
                <button type="submit" class="button">Subscribe — Pilot, $5/mo</button>
            </form>
        @endif
    </div>

    <div class="deck">
        @foreach ($sets as $set)
            <div class="deck-card">
                <span class="tag">Week of {{ $set->week_start?->toDateString() }}</span>
                <h3>{{ $set->title }}</h3>
                <p class="muted">Published {{ $set->published_at?->toDateString() }}</p>
                @if ($isPilot)
                    <div class="row" style="margin-top: 10px;">
                        <a class="button" href="{{ route('weekly.show', $set->id) }}">Open set</a>
                        <a class="button secondary" href="{{ route('weekly.export', ['set' => $set->id, 'format' => 'csv']) }}">Export CSV</a>
                        <a class="button secondary" href="{{ route('weekly.export', ['set' => $set->id, 'format' => 'json']) }}">Export JSON</a>
                    </div>
                @else
                    <p class="muted">Open and export are part of the Pilot plan.</p>
                @endif
            </div>
        @endforeach
        @if ($sets->isEmpty())
            <p class="muted">No weekly sets published yet.</p>
        @endif
    </div>
@endsection
