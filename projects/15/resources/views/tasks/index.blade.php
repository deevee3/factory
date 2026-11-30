@extends('layouts.app')

@section('title', 'Tasks')

@section('content')
    <div class="card">
        <h1>Tasks</h1>
        <p class="muted">Tasks come from a CSV/JSON import or from an accepted suggestion. Every change here writes an activity log entry.</p>

        <form method="POST" action="{{ route('tasks.store') }}">
            @csrf
            <label for="title">Add a task</label>
            <input type="text" id="title" name="title" required maxlength="255">
            <label for="due_at">Due date</label>
            <input type="date" id="due_at" name="due_at">
            <div class="row" style="margin-top: 10px;">
                <button type="submit" class="button">Add task</button>
                <a class="button secondary" href="{{ route('imports.sample', 'tasks') }}">Download sample task file</a>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Open tasks</h2>
        <table>
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Due</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tasks as $task)
                    <tr>
                        <td>{{ $task->title }}</td>
                        <td class="mono">{{ $task->due_at ? $task->due_at->format('M j, Y') : 'no date' }}</td>
                        <td><span class="badge {{ $task->status }}">{{ $task->status }}</span></td>
                        <td>
                            <div class="row">
                                @if ($task->status !== 'done')
                                    <form class="inline" method="POST" action="{{ route('tasks.complete', $task) }}">
                                        @csrf
                                        <button type="submit" class="button done">Done</button>
                                    </form>
                                @endif
                                <form class="inline" method="POST" action="{{ route('tasks.snooze', $task) }}">
                                    @csrf
                                    <input type="number" name="hours" value="24" min="1" max="720" style="max-width: 70px;">
                                    <button type="submit" class="button secondary">Snooze h</button>
                                </form>
                                <form class="inline" method="POST" action="{{ route('tasks.delete', $task) }}">
                                    @csrf
                                    <button type="submit" class="button danger">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if ($tasks->count() === 0)
            <p class="muted">No tasks yet. Import a task list or accept a suggestion.</p>
        @endif
    </div>
@endsection
