@extends('layouts.app')

@section('title', 'Artifact review')

@section('content')
    <div class="card">
        <h1>{{ $artifact->title }}</h1>
        <p class="muted">Sprint: {{ $sprint->rule?->goal_category }} · submitted {{ $artifact->submitted_at?->toDateString() }}</p>
        <p>Review status: <span class="badge {{ $artifact->review_status }}">{{ $artifact->review_status }}</span></p>

        @if ($artifact->body)
            <pre class="artifact-body">{{ $artifact->body }}</pre>
        @endif

        @if ($artifact->file_path)
            <p><a href="{{ '/storage/'.$artifact->file_path }}">Download the attached file</a></p>
        @endif
    </div>

    @if ($reviews->count())
        <div class="card">
            <h2>Reviewer feedback</h2>
            @foreach ($reviews as $review)
                <p><strong>{{ $review->reviewer?->name ?? 'Reviewer' }}</strong> — {{ $review->created_at->toDateString() }}</p>
                <pre class="artifact-body">{{ $review->feedback }}</pre>
                <p>Next sprint goal: <strong>{{ $review->next_sprint_goal }}</strong></p>
            @endforeach
            <p class="muted">That is the next action rule: book the next sprint from the Sprint Generation Rule table.</p>
        </div>
    @else
        <div class="card">
            <h2>Review status</h2>
            @if ($sprint->owner->paidAccess())
                <p class="muted">Waiting for a staff reviewer. A reviewer will add feedback and the next sprint goal.</p>
            @else
                <p class="muted">Human review is part of the paid plans. Your submission is saved and you can keep working the checklist.</p>
            @endif
        </div>
    @endif

    @if ($canReview)
        <div class="card">
            <h2>Write the review</h2>
            @if (! $sprint->owner->paidAccess())
                <p class="flash error">This learner is on the free plan, so a review cannot be saved for them.</p>
            @else
                <form method="POST" action="{{ route('artifacts.review', $artifact) }}">
                    @csrf
                    <label for="feedback">Feedback</label>
                    <textarea id="feedback" name="feedback" required>{{ old('feedback') }}</textarea>

                    <label for="next_sprint_goal">Next sprint goal</label>
                    <input type="text" id="next_sprint_goal" name="next_sprint_goal" value="{{ old('next_sprint_goal') }}" required>

                    <div class="row" style="margin-top: 14px;">
                        <button type="submit" class="button accent">Save review</button>
                    </div>
                </form>
            @endif
        </div>
    @endif
@endsection
