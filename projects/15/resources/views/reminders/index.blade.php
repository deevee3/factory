@extends('layouts.app')

@section('title', 'Reminders')

@section('content')
    <div class="card">
        <h1>Reminders</h1>
        <p class="muted">
            Accepting a suggestion schedules the follow-up reminder. Snooze it, complete it, or delete it —
            each action is written to the activity log.
        </p>
        <p>
            <span class="badge open">{{ $reminders->count() }} reminders</span>
            <span class="badge overdue">{{ $overdue }} overdue</span>
        </p>
    </div>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Reminder</th>
                    <th>Due</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($reminders as $reminder)
                    <tr>
                        <td>{{ $reminder->message }}</td>
                        <td class="mono">{{ $reminder->due_at->format('M j, H:i') }}</td>
                        <td><span class="badge {{ $reminder->status }}">{{ $reminder->status }}</span></td>
                        <td>
                            <div class="row">
                                <form class="inline" method="POST" action="{{ route('reminders.snooze', $reminder) }}">
                                    @csrf
                                    <input type="number" name="hours" value="24" min="1" max="168" style="max-width: 70px;">
                                    <button type="submit" class="button secondary">Snooze h</button>
                                </form>
                                <form class="inline" method="POST" action="{{ route('reminders.complete', $reminder) }}">
                                    @csrf
                                    <button type="submit" class="button done">Complete</button>
                                </form>
                                <form class="inline" method="POST" action="{{ route('reminders.delete', $reminder) }}">
                                    @csrf
                                    <button type="submit" class="button danger">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if ($reminders->count() === 0)
            <p class="muted">No reminders yet. Accept a suggestion to schedule one.</p>
        @endif
    </div>
@endsection
