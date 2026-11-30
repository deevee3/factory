@extends('layouts.app')

@section('title', 'Audit workspace')

@section('content')
    <div class="card">
        <h2>{{ $audit->name }}</h2>
        <p class="muted">
            Plan: <span class="badge plan">{{ ucfirst($plan) }}</span>
            · Created {{ $audit->created_at->toDateString() }}
        </p>
        <div class="row" style="margin-top: 12px;">
            <a class="button" href="{{ route('audits.preview', $audit) }}">Assistant preview</a>
            <a class="button secondary" href="{{ route('audits.rules', $audit) }}">Rules editor</a>
            <a class="button secondary" href="{{ route('audits.tasks', $audit) }}">Sample tasks</a>
            <a class="button secondary" href="{{ route('audits.report', $audit) }}">Audit report</a>
            <a class="button secondary" href="{{ route('audits.history', $audit) }}">Audit history</a>
            <a class="button secondary" href="{{ route('audits.details', $audit) }}">Detail ledger</a>
            <a class="button secondary" href="{{ route('audits.pilot', $audit) }}">Pilot status</a>
        </div>
    </div>

    <div class="card">
        <h2>Audit name</h2>
        <form method="POST" action="{{ route('audits.update', $audit) }}">
            @csrf
            @method('PUT')
            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $audit->name) }}" required>
            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Save name</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Sample tasks</h2>
        <form method="POST" action="{{ route('audits.tasks.store', $audit) }}">
            @csrf
            <label for="task_text">Task the assistant is asked to do</label>
            <input type="text" id="task_text" name="task_text" value="{{ old('task_text') }}" required>
            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Add sample task</button>
            </div>
        </form>

        @if ($audit->tasks->count())
            <table style="margin-top: 14px;">
                <tr><th>Task</th><th>Added</th><th></th></tr>
                @foreach ($audit->tasks as $task)
                    <tr>
                        <td>{{ $task->task_text }}</td>
                        <td class="muted">{{ $task->created_at->toDateString() }}</td>
                        <td>
                            <form class="inline" method="POST" action="{{ route('tasks.delete', $task) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="button secondary">Delete</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </table>
            <p class="muted">The assistant previews against the most recent task.</p>
        @else
            <p class="muted">No sample tasks yet. Add one — Ask me only works against a task.</p>
        @endif
    </div>

    <div class="card">
        <h2>Rules</h2>
        @foreach ($audit->rules as $rule)
            <p class="trace">if task contains "{{ $rule->keyword }}" → use detail "{{ $rule->detail }}"</p>
        @endforeach
        <div class="row" style="margin-top: 10px;">
            <a href="{{ route('audits.rules', $audit) }}">Edit rules</a>
        </div>
    </div>

    <div class="card">
        <h2>What has happened in this audit</h2>
        <ul class="events">
            @foreach ($trail as $item)
                <li>{{ $item['at']->format('Y-m-d H:i') }} — {{ $item['text'] }}</li>
            @endforeach
        </ul>
    </div>
@endsection
