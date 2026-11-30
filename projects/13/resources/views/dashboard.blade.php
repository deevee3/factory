@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="card">
        <h1>{{ $user->display_name ?: 'Your exit ramp' }}</h1>
        <p class="muted">Plan status: <span class="badge {{ $user->planStatus() }}">{{ $user->planStatus() }}</span></p>
    </div>

    <div class="card">
        <h2>Audit</h2>
        @if ($audit)
            <p>Status: <span class="badge {{ $audit->status }}">{{ $audit->status }}</span></p>
            <p>Tasks logged: <span class="number">{{ $audit->tasks->count() }}</span></p>
            @if ($audit->fake_work_score !== null)
                <p class="score">{{ number_format($audit->fake_work_score, 1) }}% fake work</p>
                <p class="muted mono">{{ implode(', ', $audit->topPatterns()) ?: 'no patterns yet' }}</p>
            @else
                <p class="muted">Save the audit to get your score.</p>
            @endif
        @else
            <p class="muted">No audit yet. Log the seven tasks you did this week.</p>
        @endif
        <div class="row" style="margin-top: 12px;">
            <a class="button" href="{{ route('audit') }}">Audit</a>
            <a class="button secondary" href="{{ route('audits') }}">Audit history</a>
        </div>
    </div>

    <div class="card">
        <h2>Exit plan</h2>
        @if ($plan)
            <p>Status: <span class="badge {{ $plan->status }}">{{ $plan->status }}</span></p>
            <p>Deliverable: <span class="mono">{{ $plan->deliverable ?: 'not mapped' }}</span></p>
            <p class="muted">Skill: {{ $plan->skill ?: 'not mapped' }} · Role: {{ $plan->role ?: 'not mapped' }}</p>
        @else
            <p class="muted">Export an audit to create your exit plan draft.</p>
        @endif
        <div class="row" style="margin-top: 12px;">
            <a class="button" href="{{ route('exit-plan') }}">Exit plan</a>
        </div>
    </div>

    <div class="card">
        <h2>Artifact</h2>
        @if ($artifact)
            <p>{{ $artifact->title }} <span class="badge {{ $artifact->status }}">{{ $artifact->status }}</span></p>
        @else
            <p class="muted">Save the real thing you built in place of the theater.</p>
        @endif
        <div class="row" style="margin-top: 12px;">
            <a class="button" href="{{ route('artifacts') }}">Artifacts</a>
        </div>
    </div>

    <div class="card">
        <h2>Review</h2>
        @if ($review)
            <p>Status: <span class="badge {{ $review->status }}">{{ $review->status }}</span></p>
            @if ($review->scheduled_at)
                <p class="muted">Scheduled for {{ $review->scheduled_at->format('Y-m-d') }}</p>
            @endif
        @else
            <p class="muted">A one-hour review costs $126 and is booked after your artifact is ready.</p>
        @endif
        <div class="row" style="margin-top: 12px;">
            <a class="button secondary" href="{{ route('billing') }}">Billing</a>
        </div>
    </div>
@endsection
