@extends('layouts.app')

@section('title', 'Admin review')

@section('content')
    <div class="card">
        <h2>Monthly summaries waiting for review</h2>
        <p class="muted">Signed in as {{ auth()->user()->email }} (staff). Only the allowlisted
            emails in <code>STAFF_EMAILS</code> can reach this page.</p>
    </div>

    @if ($summaries->isEmpty())
        <div class="card">
            <p>No monthly summaries yet. Pilot couples generate one when they open the monthly summary page.</p>
        </div>
    @else
        @foreach ($summaries as $summary)
            <div class="card summary">
                <h2>{{ $summary->week_start->toDateString() }} to {{ $summary->week_end->toDateString() }}</h2>
                <p class="muted">
                    Relationship {{ $summary->relationship_score }} · Stress {{ $summary->stress_score }} ·
                    Mood {{ $summary->mood_score }} · Conflict {{ $summary->conflict_score }} ·
                    status {{ $summary->review_status }}
                    @if ($summary->isReviewed())
                        · reviewed by {{ $summary->reviewed_by }} on {{ $summary->reviewed_at->toDateString() }}
                    @endif
                </p>

                <form method="POST" action="{{ route('admin.review', $summary->id) }}">
                    @csrf
                    <label for="summary-{{ $summary->id }}">Summary text</label>
                    <textarea id="summary-{{ $summary->id }}" name="summary_text" required>{{ old('summary_text', $summary->summary_text) }}</textarea>
                    <div class="row" style="margin-top: 12px;">
                        <button type="submit" class="button">Review summary</button>
                    </div>
                </form>
            </div>
        @endforeach
    @endif
@endsection
