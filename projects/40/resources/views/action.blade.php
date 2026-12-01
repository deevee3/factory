@extends('layouts.app')

@section('title', 'Suggested action')

@section('content')
    <div class="card summary">
        <h2>{{ $action->action_type }}</h2>
        <p>{{ $action->action_text }}</p>
        <p class="muted">
            Due {{ $action->due_date ? $action->due_date->toDateString() : 'no due date' }} ·
            status: {{ $action->status }}
            @if ($action->isCompleted())
                · completed {{ $action->completed_at ? $action->completed_at->toDateString() : '' }}
            @endif
        </p>

        <div class="row" style="margin-top: 14px;">
            @if (! $action->isCompleted())
                <form class="inline" method="POST" action="{{ route('action.complete', $action->id) }}">
                    @csrf
                    <button type="submit" class="button">Complete action</button>
                </form>
            @else
                <span class="badge">Completed</span>
            @endif
            <a class="button secondary" href="{{ route('dashboard') }}">Back to dashboard</a>
        </div>
    </div>

    <div class="card">
        <h2>Add reflection</h2>
        <form method="POST" action="{{ route('action.reflect', $action->id) }}">
            @csrf
            <label for="reflection">How did it go?</label>
            <textarea id="reflection" name="reflection" required>{{ old('reflection', $action->reflection) }}</textarea>
            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Save reflection</button>
            </div>
        </form>
        @if ($action->reflection)
            <p class="muted">Saved: {{ $action->reflection }}</p>
        @endif
    </div>
@endsection
