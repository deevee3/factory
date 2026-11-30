@extends('layouts.app')

@section('title', 'Curator queue')

@section('content')
    <div class="card">
        <h2>Curator queue</h2>
        <p class="muted">Every answered or waiting ask, oldest first. The suggestion comes from the deterministic rules table; you can override it.</p>
    </div>

    @foreach ($asks as $ask)
        <div class="card">
            <h2>{{ $ask->city }} · {{ $ask->occasion }}</h2>
            <p class="muted">
                {{ $ask->budget_band }} · {{ $ask->vibe }} · {{ $ask->dietary_need }} · {{ $ask->time_available }}
                — <span class="badge {{ $ask->status }}">{{ $ask->status }}</span>
                by {{ $ask->user?->name ?? 'unknown' }}
            </p>

            @if ($suggestions[$ask->id])
                <p class="muted">Rules match: <strong>{{ $suggestions[$ask->id]->pick_name }}</strong></p>
            @endif

            @foreach ($ask->notes as $note)
                <p class="muted">Note: {{ $note->note }}</p>
            @endforeach

            <form method="POST" action="{{ route('curator.answer', $ask) }}">
                @csrf
                <label for="pick_name-{{ $ask->id }}">Pick</label>
                <input type="text" id="pick_name-{{ $ask->id }}" name="pick_name"
                       value="{{ $ask->pick?->pick_name ?? ($suggestions[$ask->id]?->pick_name ?? '') }}">
                <label for="reason-{{ $ask->id }}">Reason</label>
                <textarea id="reason-{{ $ask->id }}" name="reason" rows="3">{{ $ask->pick?->reason ?? ($suggestions[$ask->id]?->reason ?? '') }}</textarea>
                <input type="hidden" name="source_recommendation_id" value="{{ $suggestions[$ask->id]?->id ?? '' }}">
                <div class="row" style="margin-top: 12px;">
                    <button type="submit" class="button accent">Mark answered</button>
                    <a class="button secondary" href="{{ route('asks.show', $ask) }}">Open request</a>
                </div>
            </form>

            <form method="POST" action="{{ route('curator.note', $ask) }}" style="margin-top: 12px;">
                @csrf
                <label for="note-{{ $ask->id }}">Add a note before answering</label>
                <input type="text" id="note-{{ $ask->id }}" name="note" placeholder="Something to check before the pick">
                <button type="submit" class="button secondary">Save note</button>
            </form>
        </div>
    @endforeach
@endsection
