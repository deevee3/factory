@extends('layouts.app')

@section('title', 'The pick')

@section('content')
    <div class="card">
        <h2>Your pick: {{ $pick ? $pick->pick_name : 'waiting' }}</h2>
        <p>
            Status: <span class="badge {{ $ask->status }}">{{ $ask->status }}</span>
            <span class="muted">{{ $ask->city }} · {{ $ask->occasion }} · {{ $ask->budget_band }} · {{ $ask->vibe }} · {{ $ask->dietary_need }}</span>
        </p>

        @if ($pick)
            <div class="pick">
                <strong>{{ $pick->pick_name }}</strong>
                <p>{{ $pick->reason }}</p>
                <p class="muted">
                    Curator: {{ $pick->curator?->user?->name ?? 'D\'Vaughn' }}
                    @if ($pick->source_recommendation_id)
                    · drawn from recommendation row #{{ $pick->source_recommendation_id }}
                    @endif
                </p>
            </div>
        @elseif ($suggestion)
            <p class="muted">D'Vaughn has not answered yet. The deterministic match points at <strong>{{ $suggestion->pick_name }}</strong> as the working pick.</p>
        @else
            <p class="muted">Nothing in the recommendation table matches this ask yet.</p>
        @endif
    </div>

    <div class="card">
        <h2>Rate the pick and leave notes</h2>
        <form method="POST" action="{{ route('asks.rate', $ask) }}">
            @csrf
            <label for="rating">Did it work?</label>
            <select name="rating" id="rating">
                <option value="yes">Yes</option>
                <option value="no">No</option>
            </select>
            <label for="comment">Notes</label>
            <textarea name="comment" id="comment" rows="3"></textarea>
            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button accent">Save rating</button>
                <a class="button secondary" href="{{ route('asks.show', $ask) }}">Back to the request</a>
            </div>
        </form>
    </div>
@endsection
