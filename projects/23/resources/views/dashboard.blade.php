@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="card">
        <h2>{{ $workspace->workspace_name }}</h2>
        <p>Care loop for <strong>{{ $workspace->parent_name }}</strong> — {{ $taskCount }} task{{ $taskCount === 1 ? '' : 's' }} tracked.</p>
        <p class="muted">
            {{ $isPaid ? 'Family Plan active: unlimited tasks.' : 'Free plan: up to ' . $freeLimit . ' tasks. ' }}
            <a href="{{ route('billing') }}">Plans and billing</a>
        </p>
    </div>

    <div class="card">
        <h2>Next action</h2>
        @if ($nextAction)
            <p>
                <span class="status {{ str_replace(' ', '-', strtolower($nextAction->dueStatus())) }}">{{ $nextAction->dueStatus() }}</span>
                <strong>{{ $nextAction->title }}</strong>
                <span class="muted">— {{ $nextAction->category ?? 'Uncategorised' }}{{ $nextAction->helper ? ', assigned to ' . $nextAction->helper->name : '' }}</span>
            </p>
        @else
            <p>No next action yet.</p>
        @endif
        <div class="row" style="margin-top: 12px;">
            <a class="button" href="{{ route('tasks') }}">Add a task</a>
            <a class="button secondary" href="{{ route('summary') }}">Copy care summary</a>
        </div>
    </div>

    <div class="card">
        <h2>Quick add</h2>
        <form method="POST" action="{{ route('tasks.store') }}">
            @csrf
            <label for="quick-title">Task</label>
            <input type="text" id="quick-title" name="title" placeholder="Refill lisinopril" required>
            <label for="quick-due">Due date</label>
            <input type="date" id="quick-due" name="due_date" required>
            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Add task</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>What is due</h2>
        <ul class="care-list">
            @foreach ($overdue as $task)
                <li>
                    <span class="status overdue">Overdue</span>
                    {{ $task->title }}
                    <span class="muted">— {{ $task->due_date->toDateString() }}{{ $task->helper ? ', ' . $task->helper->name : ', unassigned' }}</span>
                </li>
            @endforeach
            @foreach ($dueToday as $task)
                <li>
                    <span class="status due-today">Due today</span>
                    {{ $task->title }}
                    <span class="muted">— {{ $task->helper ? $task->helper->name : 'unassigned' }}</span>
                </li>
            @endforeach
            @foreach ($upcoming as $task)
                <li>
                    <span class="status upcoming">Upcoming</span>
                    {{ $task->title }}
                    <span class="muted">— {{ $task->due_date->toDateString() }}</span>
                </li>
            @endforeach
            @if ($overdue->isEmpty() && $dueToday->isEmpty() && $upcoming->isEmpty())
                <li class="muted">Nothing due. Add a task to start the loop.</li>
            @endif
        </ul>
    </div>

    <div class="card">
        <h2>Completed</h2>
        @if ($completed->isEmpty())
            <p class="muted">Nothing completed yet.</p>
        @else
            <ul class="care-list">
                @foreach ($completed as $task)
                    <li><span class="status done">Done</span> {{ $task->title }}</li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="card">
        <h2>Medications</h2>
        @if ($medications->isEmpty())
            <p class="muted">No medications tracked. <a href="{{ route('medications') }}">Add one</a>.</p>
        @else
            <ul class="care-list">
                @foreach ($medications as $medication)
                    <li>
                        <span class="status {{ str_replace(' ', '-', strtolower($medication->dueStatus())) }}">{{ $medication->dueStatus() }}</span>
                        {{ $medication->medication_name }}
                        <span class="muted">— refill {{ $medication->refill_due_date ? $medication->refill_due_date->toDateString() : 'no date' }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="card">
        <h2>Appointments</h2>
        @if ($appointments->isEmpty())
            <p class="muted">No appointments logged. <a href="{{ route('appointments') }}">Add one</a>.</p>
        @else
            <ul class="care-list">
                @foreach ($appointments as $appointment)
                    <li>
                        <span class="status {{ str_replace(' ', '-', strtolower($appointment->dueStatus())) }}">{{ $appointment->dueStatus() }}</span>
                        {{ $appointment->provider }}
                        <span class="muted">— {{ $appointment->date->toDateString() }}{{ $appointment->time ? ' at ' . $appointment->time : '' }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="card">
        <h2>Helpers</h2>
        @if ($helpers->isEmpty())
            <p class="muted">No helpers yet. <a href="{{ route('helpers') }}">Add family helpers</a>.</p>
        @else
            <ul class="care-list">
                @foreach ($helpers as $helper)
                    <li>{{ $helper->name }} <span class="muted">— {{ $helper->role ?? 'helper' }}</span></li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
