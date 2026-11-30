@extends('layouts.app')

@section('title', 'Calendar')

@section('content')
    <div class="card">
        <h1>Calendar</h1>
        <p class="muted">Imported events with title, time, participants, status. {{ config('theme.name') }} flags anything starting soon or still unscheduled.</p>

        <form method="POST" action="{{ route('calendar.import') }}" enctype="multipart/form-data">
            @csrf
            <label for="file">Import calendar ICS or CSV (columns: title, start_at, end_at, participants)</label>
            <input type="file" id="file" name="file" accept=".ics,.csv" required>
            <div class="row" style="margin-top: 10px;">
                <button type="submit" class="button">Import</button>
                <a class="button secondary" href="{{ route('imports.sample', 'calendar') }}">Download sample file</a>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Upcoming events</h2>
        <table>
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Start</th>
                    <th>Participants</th>
                    <th>Status</th>
                    <th>Assistant</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($events as $event)
                    <tr>
                        <td>{{ $event->title }}</td>
                        <td class="mono">{{ $event->start_at->format('M j, H:i') }}</td>
                        <td>{{ $event->attendees }}</td>
                        <td><span class="badge {{ $event->status }}">{{ $event->status }}</span></td>
                        <td>
                            <div class="row">
                                @if ($event->startingWithin(2))
                                    <span class="badge overdue">starts within 2 h</span>
                                    <form class="inline" method="POST" action="{{ route('calendar.snooze', $event) }}">
                                        @csrf
                                        <input type="number" name="hours" value="1" min="1" max="168" style="max-width: 70px;">
                                        <button type="submit" class="button secondary">Snooze prep</button>
                                    </form>
                                @endif
                                <form class="inline" method="POST" action="{{ route('calendar.reminder', $event) }}">
                                    @csrf
                                    <button type="submit" class="button secondary">Add reminder</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if ($events->count() === 0)
            <p class="muted">No events yet. Import an ICS or CSV export.</p>
        @endif
    </div>
@endsection
