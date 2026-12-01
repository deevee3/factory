@extends('layouts.app')

@section('title', 'Monthly summary')

@section('content')
    @if (! $summary)
        <div class="card">
            <h2>Monthly summary — Pilot plan</h2>
            <p>The monthly summary and its human review are part of the Pilot plan ($15/mo).</p>
            <div class="row" style="margin-top: 12px;">
                <a class="button" href="{{ route('billing') }}">See billing</a>
                <a class="button secondary" href="{{ route('summary.weekly') }}">Weekly summary</a>
            </div>
        </div>
    @else
        <div class="card summary">
            <h2>Monthly summary</h2>
            <p class="muted">{{ $summary->week_start->toDateString() }} to {{ $summary->week_end->toDateString() }}</p>
            <p class="score">{{ $summary->relationship_score }}/100 relationship score</p>
            <p class="muted">
                Stress {{ $summary->stress_score }} · Mood {{ $summary->mood_score }} · Conflict {{ $summary->conflict_score }}
            </p>

            @if ($summary->isReviewed())
                <p><span class="badge">Reviewed</span> by {{ $summary->reviewed_by }} on {{ $summary->reviewed_at->toDateString() }}</p>
            @else
                <p><span class="badge pending">Waiting for review</span> A Den staff member reads this and signs it off.</p>
            @endif

            <pre class="summary-text" id="summary-text">{{ $summary->summary_text }}</pre>

            <div class="row" style="margin-top: 12px;">
                <button type="button" class="button" id="copy-summary">Copy summary</button>
                <a class="button secondary" href="{{ route('export.show') }}">Export data</a>
            </div>
        </div>
    @endif
@endsection
