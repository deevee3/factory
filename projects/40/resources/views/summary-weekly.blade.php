@extends('layouts.app')

@section('title', 'Weekly summary')

@section('content')
    <div class="card summary">
        <h2>Weekly summary</h2>
        <p class="muted">{{ $summary->week_start->toDateString() }} to {{ $summary->week_end->toDateString() }}</p>

        <p class="score">{{ $summary->relationship_score }}/100 relationship score</p>
        <p class="muted">
            Stress {{ $summary->stress_score }} · Mood {{ $summary->mood_score }} · Conflict {{ $summary->conflict_score }}
        </p>

        <pre class="summary-text" id="summary-text">{{ $summary->summary_text }}</pre>

        <div class="row" style="margin-top: 12px;">
            <button type="button" class="button" id="copy-summary">Copy summary</button>
            <a class="button secondary" href="{{ route('summary.monthly') }}">Monthly summary</a>
        </div>
    </div>
@endsection
