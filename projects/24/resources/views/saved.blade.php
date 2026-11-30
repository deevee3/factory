@extends('layouts.app')

@section('title', 'Saved cards')

@section('content')
    <div class="card">
        <h2>Saved cards</h2>
        <p class="muted">{{ $saved->count() }} saved {{ $saved->count() === 1 ? 'card' : 'cards' }}.</p>
        <div class="row" style="margin-top: 12px;">
            @if ($isPilot)
                <a class="button" href="{{ route('saved.export', ['format' => 'csv']) }}">Export CSV</a>
                <a class="button secondary" href="{{ route('saved.export', ['format' => 'json']) }}">Export JSON</a>
            @else
                <a class="button secondary" href="{{ route('billing') }}">Subscribe to export</a>
            @endif
            <a class="button secondary" href="{{ route('draw') }}">Back to drawing</a>
        </div>
        @if (! $isPilot)
            <p class="muted">Exporting saved cards is part of the Pilot plan ($5/mo).</p>
        @endif
    </div>

    <div class="deck">
        @foreach ($saved as $row)
            <div class="deck-card">
                <span class="tag">{{ $row->item?->category }}</span>
                <h3>{{ $row->item?->title }}</h3>
                <p>{{ $row->item?->description }}</p>
                <p class="muted">{{ $row->item?->why_unexpected }} — saved {{ $row->created_at->toDateString() }}</p>
                <form method="POST" action="{{ route('saved.destroy', $row->id) }}" style="margin-top: 10px;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="button danger">Remove</button>
                </form>
            </div>
        @endforeach
        @if ($saved->isEmpty())
            <p class="muted">Nothing saved yet. Draw a hand and press "Save" on a card.</p>
        @endif
    </div>
@endsection
