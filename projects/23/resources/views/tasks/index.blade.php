@extends('layouts.app')

@section('title', 'Care tasks')

@section('content')
    <div class="card">
        <h2>Add a task</h2>
        <p class="muted">Leave the category blank and CareLoop classifies the title from the
            keyword rules (meds, doctor, groceries, bills, call…).</p>
        <form method="POST" action="{{ route('tasks.store') }}">
            @csrf

            <label for="title">Title</label>
            <input type="text" id="title" name="title" value="{{ old('title') }}" required>

            <label for="due_date">Due date</label>
            <input type="date" id="due_date" name="due_date" value="{{ old('due_date') }}" required>

            <label for="category">Category</label>
            <select id="category" name="category">
                <option value="">Auto-classify from the title</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" {{ old('category') === $category ? 'selected' : '' }}>{{ $category }}</option>
                @endforeach
            </select>

            <label for="assigned_helper_id">Helper</label>
            <select id="assigned_helper_id" name="assigned_helper_id">
                <option value="">Nobody yet</option>
                @foreach ($helpers as $helper)
                    <option value="{{ $helper->id }}" {{ (int) old('assigned_helper_id') === $helper->id ? 'selected' : '' }}>{{ $helper->name }}</option>
                @endforeach
            </select>

            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="3">{{ old('notes') }}</textarea>

            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Save task</button>
            </div>
        </form>
        @if (! $isPaid && $tasks->count() >= 5)
            <p class="muted">Free plan is full ({{ $tasks->count() }} of 5 tasks).
                <a href="{{ route('billing') }}">Upgrade</a> for unlimited tasks.</p>
        @endif
    </div>

    <div class="card">
        <h2>Care tasks</h2>
        @if ($tasks->isEmpty())
            <p class="muted">No tasks yet. Add the first one above.</p>
        @else
            <ul class="care-list">
                @foreach ($tasks as $task)
                    <li>
                        <span class="status {{ str_replace(' ', '-', strtolower($task->dueStatus())) }}">{{ $task->dueStatus() }}</span>
                        <strong>{{ $task->title }}</strong>
                        <span class="muted">
                            — {{ $task->category ?? 'Uncategorised' }}
                            · due {{ $task->due_date->toDateString() }}
                            · {{ $task->helper ? 'assigned to ' . $task->helper->name : 'unassigned' }}
                        </span>
                        <div class="row" style="margin-top: 6px;">
                            @if ($task->status !== 'done')
                                <form class="inline" method="POST" action="{{ route('tasks.done', $task) }}">
                                    @csrf
                                    <button type="submit" class="button secondary">Mark done</button>
                                </form>
                            @endif
                            <a class="button secondary" href="{{ route('tasks.show', $task) }}">Edit</a>
                            <form class="inline" method="POST" action="{{ route('tasks.destroy', $task) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="button danger">Delete</button>
                            </form>
                        </div>
                        @if ($task->notes)
                            <p class="muted">{{ $task->notes }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
