@extends('layouts.app')

@section('title', 'Action #'.$action->id)

@section('content')
    <h1>Action #{{ $action->id }} — {{ $action->intent }}</h1>
    <p class="muted">Team: {{ $action->team->name }} · recorded {{ $action->created_at->format('Y-m-d H:i') }}</p>

    <div class="card">
        <table>
            <tr><th>Action type</th><td class="mono">{{ $action->action_type }}</td></tr>
            <tr><th>Intent</th><td>{{ $action->intent }}</td></tr>
            <tr><th>Target</th><td>{{ $action->target }}</td></tr>
            <tr><th>Expected effect</th><td>{{ $action->expected_effect }}</td></tr>
            <tr><th>Status</th><td class="mono">{{ $action->status }}</td></tr>
            <tr><th>Undo state</th>
                <td>
                    <span class="pill {{ $action->reversible ? 'undone' : 'blocked' }}">
                        {{ $action->reversible ? 'reversible' : 'irreversible' }}
                    </span>
                    <div class="muted">{{ $action->undo_reason }}</div>
                </td>
            </tr>
            <tr><th>Rule applied</th><td class="muted">{{ $rule['source'] }} — {{ $rule['undo_behavior'] }}</td></tr>
            <tr><th>Executed at</th><td class="mono">{{ $action->executed_at ? $action->executed_at->format('Y-m-d H:i') : '—' }}</td></tr>
            <tr><th>Undone at</th><td class="mono">{{ $action->undone_at ? $action->undone_at->format('Y-m-d H:i') : '—' }}</td></tr>
        </table>
    </div>

    <div class="card">
        <h2>Effect preview</h2>
        @forelse ($action->effects as $effect)
            <p class="mono">{{ $effect->effect_type }} · {{ $effect->state }}</p>
            <p class="muted">{{ $effect->payload['description'] }} on {{ $effect->payload['target'] }}</p>
        @empty
            <p class="muted">No effect has been applied yet — this action is only proposed.</p>
        @endforelse

        <div class="row" style="margin-top: 14px;">
            @if ($action->status !== 'executed')
                <form class="inline" method="POST" action="{{ route('actions.execute', $action->id) }}">
                    @csrf
                    <button type="submit" class="button">Execute</button>
                </form>
            @endif

            @if ($action->status === 'executed')
                <a class="button accent" href="{{ route('actions.confirm', $action->id) }}">
                    {{ $action->reversible ? 'Undo this action' : 'Why it cannot be undone' }}
                </a>
            @endif

            <form class="inline" method="POST" action="{{ route('actions.destroy', $action->id) }}">
                @csrf
                <button type="submit" class="button danger"
                        onclick="return confirm('Delete action #{{ $action->id }} and its audit events?')">Delete</button>
            </form>
        </div>
    </div>

    @if ($action->status === 'proposed')
        <div class="card">
            <h2>Edit this proposal</h2>
            <p class="muted">Only a proposed action can be edited. Once it is executed the record is kept as it happened.</p>
            <form method="POST" action="{{ route('actions.update', $action->id) }}">
                @csrf
                <label for="intent">Intent</label>
                <input type="text" id="intent" name="intent" value="{{ $action->intent }}" required>
                <label for="target">Target</label>
                <input type="text" id="target" name="target" value="{{ $action->target }}" required>
                <label for="expected_effect">Expected effect</label>
                <input type="text" id="expected_effect" name="expected_effect" value="{{ $action->expected_effect }}" required>
                <div class="row" style="margin-top: 14px;">
                    <button type="submit" class="button">Save changes</button>
                </div>
            </form>
        </div>
    @endif

    <div class="card">
        <h2>Audit events</h2>
        <table>
            <thead>
                <tr>
                    <th>Event</th>
                    <th>Who</th>
                    <th>Before → after</th>
                    <th>Reason</th>
                    <th>When</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($action->auditEvents as $event)
                    <tr>
                        <td class="mono">{{ $event->event_type }}</td>
                        <td>{{ $event->user?->email ?? 'webhook' }}</td>
                        <td class="mono">{{ $event->status_before ?? '—' }} → {{ $event->status_after ?? '—' }}</td>
                        <td>{{ $event->reason }}</td>
                        <td class="mono">{{ $event->created_at->format('Y-m-d H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">No audit events for this action.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="row" style="margin-top: 12px;">
            @if ($action->team->isPaid())
                <a class="button secondary" href="{{ route('audit.export') }}">Export audit trail (CSV)</a>
            @else
                <span class="muted">CSV export is part of the Team pilot plan.</span>
            @endif
        </div>
    </div>
@endsection
