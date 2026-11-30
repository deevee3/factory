@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="card">
        <h1>Good to see you, {{ $user->name }}</h1>
        <p class="muted">{{ $user->email }} · plan: {{ $profile?->plan ?? 'free' }}</p>
        <p>
            These suggestions came from the rows already in your database. Nothing here needs
            a prompt — {{ config('theme.name') }} looked on its own.
        </p>
        <div class="row" style="margin-top: 12px;">
            <form method="POST" action="{{ route('rules.run') }}">
                @csrf
                <button type="submit" class="button">Run the rules now</button>
            </form>
            <span class="muted">
                Last rule run: {{ $lastRun ? $lastRun->started_at->format('M j, H:i') : 'not yet' }}
                · scheduled re-check every {{ $scheduleMinutes }} minutes
                ({{ $user->isPro() ? 'active on your plan' : 'Pro plan only' }})
            </span>
        </div>
    </div>

    @if ($billingRecord->status === 'canceled' || $billingRecord->status === 'past_due')
        <div class="flash error">
        Billing notice: your Stripe subscription is {{ $billingRecord->status }}. Pro features stay on
            until the current period ends ({{ $billingRecord->current_period_end ? $billingRecord->current_period_end->format('M j, Y') : 'now' }}), then the plan drops to Free.
        </div>
    @endif

    <div class="card">
        <h2>What I noticed today</h2>

        <form class="row" method="GET" action="{{ route('dashboard') }}">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="open" {{ $status === 'open' ? 'selected' : '' }}>Open</option>
                <option value="snoozed" {{ $status === 'snoozed' ? 'selected' : '' }}>Snoozed</option>
                <option value="accepted" {{ $status === 'accepted' ? 'selected' : '' }}>Accepted</option>
                <option value="ignored" {{ $status === 'ignored' ? 'selected' : '' }}>Ignored</option>
                <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All</option>
            </select>
            <label for="signal">Signal</label>
            <select id="signal" name="signal">
                <option value="">Any</option>
                @foreach ($signals as $availableSignal)
                    <option value="{{ $availableSignal }}" {{ $availableSignal === $signal ? 'selected' : '' }}>{{ $availableSignal }}</option>
                @endforeach
            </select>
            <button type="submit" class="button secondary">Filter</button>
        </form>

        @if ($suggestions->count() === 0)
            <p class="muted">No suggestions match this filter. Run the rules or import more rows.</p>
        @else
            @foreach ($suggestions as $suggestion)
                <div class="card suggestion">
                    <p>
                        <span class="number">{{ $suggestion->score }}</span>
                        <strong>{{ $suggestion->title }}</strong>
                        <span class="badge {{ $suggestion->status }}">{{ $suggestion->status }}</span>
                    </p>
                    <p>{{ $suggestion->body }}</p>
                    <p class="muted mono">
                        signal {{ $suggestion->signal }} · rule {{ $suggestion->rule?->name ?? 'manual' }} ·
                        created {{ $suggestion->created_at->format('M j, H:i') }}
                        @if ($suggestion->snoozed_until) · snoozed until {{ $suggestion->snoozed_until->format('M j, H:i') }} @endif
                    </p>
                    <div class="row" style="margin-top: 10px;">
                        <form class="inline" method="POST" action="{{ route('suggestions.accept', $suggestion) }}">
                            @csrf
                            <button type="submit" class="button">Accept</button>
                        </form>
                        <a class="button secondary" href="{{ route('suggestions.show', $suggestion) }}">Edit</a>
                        <form class="inline" method="POST" action="{{ route('suggestions.ignore', $suggestion) }}">
                            @csrf
                            <button type="submit" class="button secondary">Ignore</button>
                        </form>
                        <form class="inline" method="POST" action="{{ route('suggestions.snooze', $suggestion) }}">
                            @csrf
                            <input type="number" name="hours" value="4" min="1" max="168" style="max-width: 70px;">
                            <button type="submit" class="button secondary">Snooze h</button>
                        </form>
                    </div>
                </div>
            @endforeach
        @endif
    </div>

    <div class="card">
        <h2>Pending and sources</h2>
        <table>
            <thead>
                <tr>
                    <th>Open suggestions</th>
                    <th>Reminders pending</th>
                    <th>Unread inbox</th>
                    <th>Upcoming events</th>
                    <th>Open tasks</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="number">{{ $openCount }}</td>
                    <td class="number">{{ $pendingReminders }}</td>
                    <td class="number">{{ $inboxUnread }}</td>
                    <td class="number">{{ $calendarUpcoming }}</td>
                    <td class="number">{{ $tasksOpen }}</td>
                </tr>
            </tbody>
        </table>
        <p class="muted">
            <a href="{{ route('inbox.index') }}">Inbox</a> ·
            <a href="{{ route('calendar.index') }}">Calendar</a> ·
            <a href="{{ route('tasks.index') }}">Tasks</a> ·
            <a href="{{ route('reminders.index') }}">Reminders</a> ·
            <a href="{{ route('activity.index') }}">Activity log</a> ·
            <a href="{{ route('reports.index') }}">Reports</a>
        </p>
    </div>
@endsection
