@extends('layouts.app')

@section('title', 'Review request')

@section('content')
    <div class="card">
        <h1>Review request</h1>
        <p>Artifact: <a href="{{ route('artifacts.show', $review->artifact) }}">{{ $review->artifact->title }}</a></p>
        <p>Status: <span class="badge {{ $review->status }}">{{ $review->status }}</span></p>
        @if ($review->scheduled_at)
            <p class="muted">Scheduled for {{ $review->scheduled_at->format('Y-m-d') }}</p>
        @endif
        @if ($review->notes)
            <p class="muted">Reviewer notes: {{ $review->notes }}</p>
        @endif
    </div>

    <div class="card">
        <h2>Request a schedule</h2>
        <p class="muted">Pick the day you want the one-hour review. Scheduling needs a paid review order.</p>

        <form method="POST" action="{{ route('reviews.schedule', $review) }}">
            @csrf
            <label for="requested_at">Requested date</label>
            <input type="date" id="requested_at" name="requested_at" value="{{ now()->addWeek()->format('Y-m-d') }}">
            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Request schedule</button>
            </div>
        </form>
    </div>
@endsection
