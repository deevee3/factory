@extends('layouts.app')

@section('title', 'Audit trail')

@section('content')
    <h1>Audit trail — {{ $team->name }}</h1>
    <p class="muted">Every action, effect, undo and blocked undo is stored with its reason and timestamp.</p>

    <div class="card">
        <form method="GET" action="{{ route('audit.index') }}" class="row">
            <label for="status" style="margin:0">Status</label>
            <select id="status" name="status">
                <option value="">all</option>
                <option value="proposed" {{ $filters['status'] === 'proposed' ? 'selected' : '' }}>proposed</option>
                <option value="executed" {{ $filters['status'] === 'executed' ? 'selected' : '' }}>executed</option>
                <option value="undone" {{ $filters['status'] === 'undone' ? 'selected' : '' }}>undone</option>
            </select>

            <label for="reversible" style="margin:0">Reversibility</label>
            <select id="reversible" name="reversible">
                <option value="">all</option>
                <option value="yes" {{ $filters['reversible'] === 'yes' ? 'selected' : '' }}>reversible</option>
                <option value="no" {{ $filters['reversible'] === 'no' ? 'selected' : '' }}>irreversible</option>
            </select>

            <label for="user" style="margin:0">User</label>
            <input type="text" id="user" name="user" value="{{ $filters['user'] }}" placeholder="email or name">

            <label for="from" style="margin:0">From</label>
            <input type="date" id="from" name="from" value="{{ $filters['from'] }}">

            <label for="to" style="margin:0">To</label>
            <input type="date" id="to" name="to" value="{{ $filters['to'] }}">

            <button type="submit" class="button secondary">Filter</button>
        </form>
        <p class="muted">Team: {{ $team->name }}. <a href="{{ route('audit.index', ['team' => $team->id]) }}">Filter by this team</a></p>
    </div>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Event</th>
                    <th>Action</th>
                    <th>Who</th>
                    <th>Before → after</th>
                    <th>Reason</th>
                    <th>When</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($events as $event)
                    <tr>
                        <td class="mono">{{ $event->event_type }}</td>
                        <td class="mono">{{ $event->action_id ? '#'.$event->action_id : '—' }}</td>
                        <td>{{ $event->user?->email ?? 'webhook' }}</td>
                        <td class="mono">{{ $event->status_before ?? '—' }} → {{ $event->status_after ?? '—' }}</td>
                        <td>{{ $event->reason }}</td>
                        <td class="mono">{{ $event->created_at->format('Y-m-d H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">No audit events match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="row" style="margin-top: 12px;">
            @if ($team->isPaid())
                <a class="button" href="{{ route('audit.export', request()->query()) }}">Export CSV</a>
            @else
                <span class="muted">CSV export is part of the Team pilot plan —
                    <a href="{{ route('billing') }}">subscribe</a> to unlock it.</span>
            @endif
            <a class="button secondary" href="{{ route('audit.api', request()->query()) }}">View as JSON</a>
        </div>
    </div>
@endsection
