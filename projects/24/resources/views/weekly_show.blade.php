@extends('layouts.app')

@section('title', 'Weekly card set')

@section('content')
    <div class="card">
        <h2>{{ $set->title }}</h2>
        <p class="muted">
            Week of {{ $set->week_start?->toDateString() }} — published {{ $set->published_at?->toDateString() }}
        </p>
        @if ($isPilot)
            <div class="row" style="margin-top: 12px;">
                <a class="button" href="{{ route('weekly.export', ['set' => $set->id, 'format' => 'csv']) }}">Export CSV</a>
                <a class="button secondary" href="{{ route('weekly.export', ['set' => $set->id, 'format' => 'json']) }}">Export JSON</a>
                <a class="button secondary" href="{{ route('draw', ['prompt' => 'weekly set']) }}">Draw with this set in the deck</a>
            </div>
        @else
            <p>Weekly card sets are part of the Pilot plan ($5/mo). Subscribe on the Billing page to open and export this set.</p>
            <div class="row" style="margin-top: 12px;">
                <a class="button" href="{{ route('billing') }}">Subscribe</a>
            </div>
        @endif
    </div>

    @if ($isPilot)
        <div class="deck">
            @foreach ($items as $item)
                <div class="deck-card">
                    <span class="tag">{{ $item->category }}</span>
                    <h3>{{ $item->title }}</h3>
                    <p>{{ $item->description }}</p>
                    <p class="muted">{{ $item->why_unexpected }}</p>
                </div>
            @endforeach
        </div>
    @endif
@endsection
