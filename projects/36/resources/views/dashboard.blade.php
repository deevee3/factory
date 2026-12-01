@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="card">
        <h1>Your second act</h1>
        <p class="muted">{{ $user->name }} · {{ $user->email }}</p>
    </div>

    <div class="card">
        <h2>Assessment</h2>
        @if ($assessment)
            <p>Saved on {{ $assessment->created_at->toDateString() }}:
                age {{ $assessment->age }}, {{ $assessment->savingsDisplay() }} savings,
                health {{ $assessment->health_band }}/10,
                {{ $assessment->available_hours }} hours available.</p>
            <p>Path: <strong>{{ $assessment->path?->name }}</strong>
                (rule: {{ $assessment->matched_rule_label }})</p>
            <p class="estimate">${{ number_format($assessment->income_estimate) }}/mo estimated income</p>
            <p class="muted">Estimate only — not investment, legal, or medical advice.</p>
        @else
            <p>No assessment saved yet.</p>
        @endif
        <div class="row" style="margin-top: 12px;">
            <a class="button" href="{{ route('assessments.create') }}">
                {{ $assessment ? 'Start a new assessment' : 'Start assessment' }}
            </a>
            <a class="button secondary" href="{{ route('plan') }}">Open plan</a>
            <a class="button secondary" href="{{ route('checklist') }}">Open checklist</a>
            <a class="button secondary" href="{{ route('billing') }}">Billing</a>
        </div>
    </div>

    <div class="card">
        <h2>Checklist progress</h2>
        @if ($progress)
            <div class="progress"><span style="width: {{ $progress['percent'] }}%"></span></div>
            <p class="progress-label">{{ $progress['done'] }} of {{ $progress['total'] }} items done ({{ $progress['percent'] }}%)
                @if ($progress['next'])
                    — next: {{ $progress['next']->title }} (due day {{ $progress['next']->due_day }})
                @endif
            </p>
        @else
            <p class="muted">Save an assessment to generate your 30-day checklist.</p>
        @endif
        <div class="row" style="margin-top: 12px;">
            <a class="button secondary" href="{{ route('checklist') }}">Mark items complete</a>
        </div>
    </div>

    <div class="card">
        <h2>Plan status</h2>
        <p>
            <span class="tag">
                Full plan: {{ $hasFullPlan ? 'unlocked' : 'not unlocked' }}
            </span>
            <span class="tag">
                Monthly check-in: {{ $hasMonthly ? 'active' : 'not active' }}
            </span>
        </p>
        @if ($hasMonthly && $reminder)
            <p>Check-in for {{ $reminder->month }} is {{ $reminder->status }} —
                due {{ $reminder->due_date->toDateString() }}.</p>
        @endif
        @if ($review)
            <p>Income experiment review: <strong>{{ $review->status }}</strong>
                @if ($review->reviewed_at) on {{ $review->reviewed_at->toDateString() }} @endif</p>
        @endif
        <div class="row" style="margin-top: 12px;">
            <a class="button secondary" href="{{ route('reviews') }}">Income experiment review</a>
            <a class="button secondary" href="{{ route('checkins') }}">Monthly check-in</a>
        </div>
    </div>
@endsection
