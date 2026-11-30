@extends('layouts.app')

@section('title', 'Activity')

@section('content')
    <div class="card">
        <h1>Activity log</h1>
        <p class="muted">Everything the assistant did for you, in order. Filter by date, type, or status.</p>

        <form class="row" method="GET" action="{{ route('activity.index') }}">
            <label for="date">Date</label>
            <input type="date" id="date" name="date" value="{{ request('date') }}">
            <label for="type">Type</label>
            <select id="type" name="type">
                <option value="">All</option>
                @foreach ($types as $type)
                    <option value="{{ $type }}" {{ request('type') === $type ? 'selected' : '' }}>{{ $type }}</option>
                @endforeach
            </select>
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">All</option>
                <option value="accepted" {{ request('status') === 'accepted' ? 'selected' : '' }}>Accepted</option>
                <option value="edited" {{ request('status') === 'edited' ? 'selected' : '' }}>Edited</option>
                <option value="ignored" {{ request('status') === 'ignored' ? 'selected' : '' }}>Ignored</option>
                <option value="snoozed" {{ request('status') === 'snoozed' ? 'selected' : '' }}>Snoozed</option>
                <option value="imported" {{ request('status') === 'imported' ? 'selected' : '' }}>Imported</option>
            </select>
            <button type="submit" class="button secondary">Filter</button>
            <a class="button" href="{{ route('activity.export') }}">Export CSV</a>
        </form>
    </div>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>When</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>What happened</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($actions as $action)
                    <tr>
                        <td class="mono">{{ $action->created_at->format('M j, H:i') }}</td>
                        <td>{{ $action->action_type }}</td>
                        <td><span class="badge {{ $action->status }}">{{ $action->status }}</span></td>
                        <td class="mono">
                            {{ $action->payload['suggestion'] ?? $action->payload['task'] ?? $action->payload['rule'] ?? $action->payload['file'] ?? $action->payload['reminder'] ?? '' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if ($actions->count() === 0)
            <p class="muted">No activity recorded for this filter yet.</p>
        @endif
    </div>
@endsection
