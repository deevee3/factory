@extends('layouts.app')

@section('title', 'Sample tasks')

@section('content')
    <div class="card">
        <h2>Sample tasks for “{{ $audit->name }}”</h2>
        <p class="muted">
            <a href="{{ route('audits.show', $audit) }}">Back to the workspace</a>
            · <a href="{{ route('audits.preview', $audit) }}">Assistant preview</a>
        </p>

        <form method="POST" action="{{ route('audits.tasks.store', $audit) }}">
            @csrf
            <label for="task_text">Task the assistant is asked to do</label>
            <input type="text" id="task_text" name="task_text" value="{{ old('task_text') }}" required>
            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Add sample task</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Tasks</h2>
        @if ($tasks->count())
            <table>
                <tr><th>Task</th><th>Added</th><th></th></tr>
                @foreach ($tasks as $task)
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
            <p class="muted">The assistant preview uses the most recent task.</p>
        @else
            <p class="muted">No sample tasks yet.</p>
        @endif
    </div>
@endsection
