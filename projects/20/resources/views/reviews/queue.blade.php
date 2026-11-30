@extends('layouts.app')

@section('title', 'Review queue')

@section('content')
    <div class="card">
        <h1>Review queue</h1>
        @if ($notReviewer)
            <p class="flash error">Your account does not have the reviewer role. Reviewers are listed in REVIEWER_EMAILS in the app's .env.</p>
        @else
            <p class="muted">Paid artifacts waiting for feedback. Free-plan artifacts are not reviewable.</p>
        @endif
    </div>

    @if (! $notReviewer)
        <div class="card">
            <h2>Waiting for review ({{ $pending->count() }})</h2>
            @if ($pending->count())
                <table>
                    <tr><th>Learner</th><th>Artifact</th><th>Sprint</th><th>Submitted</th></tr>
                    @foreach ($pending as $artifact)
                        <tr>
                            <td>{{ $artifact->sprint->owner->name }}</td>
                            <td><a href="{{ route('artifacts.show', $artifact) }}">{{ $artifact->title }}</a></td>
                            <td>{{ $artifact->sprint->rule?->goal_category }}</td>
                            <td>{{ $artifact->submitted_at?->toDateString() }}</td>
                        </tr>
                    @endforeach
                </table>
            @else
                <p class="muted">Nothing in the queue right now.</p>
            @endif
        </div>

        <div class="card">
            <h2>Recent reviews</h2>
            @if ($recent->count())
                @foreach ($recent as $review)
                    <p><strong>{{ $review->artifact->sprint->owner->name }}</strong> — {{ $review->next_sprint_goal }} ({{ $review->created_at->toDateString() }})</p>
                @endforeach
            @else
                <p class="muted">No reviews saved yet.</p>
            @endif
        </div>
    @endif
@endsection
