@extends('layouts.app')

@section('title', 'Income experiment review')

@section('content')
    <div class="card">
        <h1>Income experiment review</h1>
        <p class="muted">Paid users submit the first income experiment they tried. A staff reviewer
            writes notes here and marks the review complete. Income figures are estimates — this is not
            investment, legal, or medical advice.</p>

        <form method="POST" action="{{ route('reviews.store') }}">
            @csrf
            <label for="experiment_text">What did you try, and what happened?</label>
            <textarea id="experiment_text" name="experiment_text" required>{{ old('experiment_text') }}</textarea>
            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Submit for review</button>
            </div>
        </form>

        @if (!$paid)
            <p class="muted">Human review is part of the $99 full plan or the $29/mo check-in.
                <a href="{{ route('billing') }}">See plans</a>.</p>
        @endif
    </div>

    @foreach ($reviews as $review)
        <div class="card">
            <h2>Review #{{ $review->id }} — {{ $review->status }}</h2>
            <p>{{ $review->experiment_text }}</p>
            @if ($review->status === 'reviewed')
                <p class="done">Reviewed on {{ $review->reviewed_at?->toDateString() }}</p>
                @foreach ($review->notes as $note)
                    <p>{{ $note->note }}</p>
                @endforeach
                @if ($review->admin_notes)
                    <p class="muted">Summary: {{ $review->admin_notes }}</p>
                @endif
            @else
                <p class="muted">Waiting for a staff review.</p>
            @endif
        </div>
    @endforeach
@endsection
