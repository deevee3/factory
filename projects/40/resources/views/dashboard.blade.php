@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @if ($databaseError)
        <div class="flash error">
            Database connection unavailable. Tether could not read your couple record.
            Run <code>php artisan factory:db-status</code> to see which database the app is
            using, or set <code>SHARED_DB_ENABLED=false</code> in .env to work on local SQLite.
        </div>
    @endif

    <div class="card">
        <h1>Hello, {{ $user->name }}</h1>
        <p class="muted">{{ $user->email }} · plan: {{ $user->plan }} · {{ $couple ? $couple->partner_a_name.' and '.$couple->partner_b_name : 'no couple profile yet' }}</p>
        <div class="row" style="margin-top: 12px;">
            <a class="button" href="{{ route('check-in.show') }}">Open check-in</a>
            <a class="button secondary" href="{{ route('conflict.show') }}">Open conflict</a>
            <a class="button secondary" href="{{ route('summary.weekly') }}">Weekly summary</a>
            <a class="button secondary" href="{{ route('couple.show') }}">Couple profile</a>
            <a class="button secondary" href="{{ route('settings') }}">Settings</a>
            <a class="button secondary" href="{{ route('billing') }}">Billing</a>
        </div>
    </div>

    @if (! $couple)
        <div class="card">
            <h2>Start with your couple profile</h2>
            <p>Tether needs both partners' names before the first check-in.</p>
            <a class="button" href="{{ route('couple.show') }}">Create couple profile</a>
        </div>
    @else
        <div class="card">
            <h2>Today's check-in ({{ $today }})</h2>
            <table>
                <tr><th>Partner</th><th>Mood</th><th>Stress</th><th>Need</th></tr>
                @foreach ([
                    ['A', $couple->partner_a_name],
                    ['B', $couple->partner_b_name],
                ] as [$partner, $name])
                    @php $checkIn = $checkIns->firstWhere('partner', $partner); @endphp
                    <tr>
                        <td>{{ $name }} ({{ $partner }})</td>
                        <td>{{ $checkIn ? $checkIn->mood : '— not yet' }}</td>
                        <td>{{ $checkIn ? $checkIn->stress : '—' }}</td>
                        <td>{{ $checkIn && $checkIn->need ? $checkIn->need : '—' }}</td>
                    </tr>
                @endforeach
            </table>
            <p class="muted">Reminder set for {{ $couple->reminder_time }} ({{ $couple->timezone }}).</p>
        </div>

        <div class="card summary">
            <h2>Relationship score</h2>
            <p class="score">{{ $scores['relationship_score'] }}/100</p>
            <p class="muted">
                Stress {{ $scores['stress_score'] }} · Mood {{ $scores['mood_score'] }} ·
                Conflict {{ $scores['conflict_score'] }} · {{ $scores['check_ins'] }} check-ins in the last 7 days
            </p>
            <p class="muted">Scores come from the stored rules, not from a guess.</p>
        </div>

        <div class="card">
            <h2>Suggested action</h2>
            @if ($action)
                <p><span class="badge pending">{{ $action->action_type }}</span></p>
                <p>{{ $action->action_text }}</p>
                <p class="muted">Due {{ $action->due_date->toDateString() }} · {{ $openActions }} open, {{ $completedActions }} completed</p>
                <a class="button" href="{{ route('action.show', $action->id) }}">Open action</a>
            @else
                <p>No rule has triggered yet. Each partner needs a check-in for the rules to have something to read.</p>
            @endif
        </div>

        @if ($prompts !== [])
            <div class="card summary">
                <h2>Guided weekly check-ins (Pilot)</h2>
                <p class="muted">Scheduled at {{ $couple->reminder_time }} {{ $couple->timezone }} this week.</p>
                <ol>
                    @foreach ($prompts as $prompt)
                        <li>{{ $prompt }}</li>
                    @endforeach
                </ol>
            </div>
        @endif
    @endif
@endsection
