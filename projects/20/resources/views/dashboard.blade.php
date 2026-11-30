@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="card">
        <h1>Welcome back, {{ $user->name }}</h1>
        <p class="muted">{{ $user->email }}</p>
    </div>

    @if ($dbError)
        <div class="flash error">{{ $dbError }}</div>
    @endif

    @if ($active)
        <div class="card">
            <h2>Active sprint: {{ $active->rule?->goal_category ?? 'Sprint' }}</h2>
            <p class="muted">Goal: {{ $active->goal_text }} — {{ $active->level }}, {{ $active->time_hours }} hrs/week</p>
            <div class="progress"><span style="width: {{ $active->progress_percent }}%"></span></div>
            <p>{{ $active->progress_percent }}% of the checklist done · status: <span class="badge {{ $active->status }}">{{ $active->status }}</span></p>
            <p><strong>Next action:</strong> {{ $active->next_action }}</p>
            <div class="row" style="margin-top: 12px;">
                <a class="button" href="{{ route('sprints.show', $active) }}">Open the sprint</a>
                @if ($active->artifact)
                    <a class="button secondary" href="{{ route('artifacts.show', $active->artifact) }}">Artifact & review</a>
                @endif
            </div>
        </div>
    @else
        <div class="card">
            <h2>No sprint yet</h2>
            <p class="muted">Tell us your goal, level, and hours per week. The app picks the rule and builds the checklist.</p>
            <div class="row" style="margin-top: 12px;">
                <a class="button" href="{{ route('sprints.create') }}">Build a sprint</a>
            </div>
        </div>
    @endif

    <div class="card">
        <h2>Access</h2>
        @if ($user->paidAccess())
            <p>Paid access is active. Human review of your artifact is unlocked.</p>
        @else
            <p class="muted">Free plan: build a sprint, track the checklist, and submit an artifact. Human review needs the Sprint Pass or the Sprint Membership.</p>
        @endif
        @foreach ($billing as $record)
            <p class="muted">{{ $record->plan }} · {{ $record->status }}
                @if ($record->current_period_end) · period ends {{ $record->current_period_end->toDateString() }} @endif
            </p>
            @if ($record->status === 'past_due')
                <p class="flash error">Payment failed. Review is paused until you retry in the Stripe billing portal.</p>
            @endif
        @endforeach
        <p><a href="{{ route('billing') }}">Billing</a></p>
    </div>

    @if ($history->count() > 1)
        <div class="card">
            <h2>Sprint history</h2>
            <table>
                <tr><th>Goal</th><th>Rule</th><th>Progress</th><th>Status</th></tr>
                @foreach ($history as $sprint)
                    <tr>
                        <td><a href="{{ route('sprints.show', $sprint) }}">{{ $sprint->goal_text }}</a></td>
                        <td>{{ $sprint->rule?->goal_category }}</td>
                        <td>{{ $sprint->progress_percent }}%</td>
                        <td>{{ $sprint->status }}</td>
                    </tr>
                @endforeach
            </table>
            <p class="muted"><a href="{{ route('settings.export') }}">Download sprint history as CSV</a></p>
        </div>
    @endif
@endsection
