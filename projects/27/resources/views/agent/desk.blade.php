@extends('layouts.app')

@section('title', 'Agent desk')

@section('content')
    <div class="card">
        <h1>Agent desk</h1>
        <p class="muted">Signed in as {{ auth()->user()->name }} ({{ auth()->user()->role }}).
            Work the queue: claim a task, make the call, record every line.</p>
    </div>

    <div class="card">
        <h2>Assigned to you</h2>
        @if ($assigned->isEmpty())
            <p class="muted">Nothing assigned right now.</p>
        @else
            <table>
                <thead><tr><th>Task</th><th>Provider</th><th>Status</th><th>Needs user</th><th></th></tr></thead>
                <tbody>
                    @foreach ($assigned as $task)
                        <tr>
                            <td><a href="{{ route('agent.workbench', $task) }}">{{ $task->title }}</a> <span class="mono">#{{ $task->id }}</span></td>
                            <td>{{ $task->provider }}</td>
                            <td><span class="badge">{{ $task->status }}</span></td>
                            <td>{{ $task->needs_user ? $task->needs_user_action : 'no' }}</td>
                            <td><a class="button secondary" href="{{ route('agent.workbench', $task) }}">Open</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Waiting for an agent</h2>
        @if ($waiting->isEmpty())
            <p class="muted">The queue is empty.</p>
        @else
            <table>
                <thead><tr><th>Task</th><th>Provider</th><th>Expected hold</th><th></th></tr></thead>
                <tbody>
                    @foreach ($waiting as $task)
                        <tr>
                            <td>{{ $task->title }} <span class="mono">#{{ $task->id }}</span></td>
                            <td>{{ $task->provider }}</td>
                            <td class="mono">{{ $task->expectedHoldSeconds() ? $task->expectedHoldSeconds().'s' : '—' }}</td>
                            <td>
                                <form class="inline" method="POST" action="{{ route('agent.assign', $task) }}">
                                    @csrf
                                    <button type="submit" class="button accent">Claim</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Recently closed by you</h2>
        @if ($done->isEmpty())
            <p class="muted">No completed or failed tasks yet.</p>
        @else
            <ul>
                @foreach ($done as $task)
                    <li><a href="{{ route('agent.workbench', $task) }}">{{ $task->title }}</a> — {{ $task->status }} · {{ $task->outcome ?: 'no outcome text' }}</li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
