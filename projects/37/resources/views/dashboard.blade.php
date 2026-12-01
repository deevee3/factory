@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <h1>Action timeline for {{ $team->name }}</h1>
    <p class="muted">
        Plan:
        <span class="pill {{ $team->isPaid() ? 'paid' : 'free' }}">{{ $team->isPaid() ? 'Team pilot' : 'Free demo' }}</span>
        @if (count($teams) > 1)
            · <a href="{{ route('actions.index', ['team' => $teams[1]->id]) }}">switch to {{ $teams[1]->name }}</a>
        @endif
    </p>

    <div class="counters">
        <div class="counter"><strong>{{ count($pending) }}</strong> pending proposals</div>
        <div class="counter"><strong>{{ count($executed) }}</strong> executed actions</div>
        <div class="counter"><strong>{{ count($undone) }}</strong> undone actions</div>
        <div class="counter"><strong>{{ count($blocked) }}</strong> cannot be undone</div>
    </div>

    <div class="card">
        <h2>What the agent did</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Intent / target</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Control</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($actions as $action)
                    @include('partials.action-row', ['action' => $action])
                @empty
                    <tr><td colspan="5" class="muted">No actions recorded yet. Use "Start sample action" on the landing page.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Recent audit events</h2>
        <table>
            <thead>
                <tr>
                    <th>Event</th>
                    <th>Action</th>
                    <th>Reason</th>
                    <th>When</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($recentEvents as $event)
                    <tr>
                        <td class="mono">{{ $event->event_type }}</td>
                        <td class="mono">{{ $event->action_id ? '#'.$event->action_id : '—' }}</td>
                        <td>{{ $event->reason }}</td>
                        <td class="mono">{{ $event->created_at->format('Y-m-d H:i') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="row" style="margin-top: 12px;">
            <a class="button secondary" href="{{ route('audit.index') }}">Full audit trail</a>
            @if ($team->isPaid())
                <a class="button" href="{{ route('audit.export') }}">Export CSV</a>
            @else
                <span class="muted">CSV export is part of the Team pilot plan.</span>
            @endif
        </div>
    </div>

    <div class="card">
        <h2>Record a new action</h2>
        <form method="POST" action="{{ route('actions.store') }}">
            @csrf
            <label for="action_type">Action type</label>
            <input type="text" id="action_type" name="action_type" placeholder="draft_email" required>
            <label for="intent">Intent</label>
            <input type="text" id="intent" name="intent" placeholder="Reply to customer" required>
            <label for="target">Target</label>
            <input type="text" id="target" name="target" placeholder="customer@example.com" required>
            <label for="expected_effect">Expected effect</label>
            <input type="text" id="expected_effect" name="expected_effect" placeholder="Send email" required>
            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Record action</button>
            </div>
        </form>
        <p class="muted">The shipped rule for the action type decides immediately whether Undo will be
            available. Unknown action types have no undo rule, so their undo is blocked and the reason is logged.</p>
    </div>
@endsection
