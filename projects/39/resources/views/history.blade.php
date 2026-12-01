@extends('layouts.app')

@section('title', 'Session history')

@section('content')
    <div class="card">
        <h2>Session history</h2>
        <p class="muted">{{ $sessions->count() }} session(s) saved.</p>

        <form method="GET" action="{{ route('history') }}" class="row" style="margin-top: 10px;">
            <label for="content_type" style="margin: 0;">Filter by content type</label>
            <select id="content_type" name="content_type">
                <option value="">All</option>
                @foreach ($contentTypes as $type)
                    <option value="{{ $type->id }}" @if ((int) $filters['content_type'] === $type->id) selected @endif>{{ $type->name }}</option>
                @endforeach
            </select>

            <label for="from" style="margin: 0;">From</label>
            <input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}">

            <label for="to" style="margin: 0;">To</label>
            <input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}">

            <button type="submit" class="button">Apply filters</button>
        </form>

        <div class="row" style="margin-top: 12px;">
            <a class="button moss" href="{{ route('history.export', request()->query()) }}">Export CSV</a>
            <span class="muted">Export is part of the Finish-a-book pack.</span>
        </div>
    </div>

    @if ($sessions->count())
        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>Started</th>
                        <th>Content</th>
                        <th>Target</th>
                        <th>Elapsed</th>
                        <th>Distractions</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sessions as $session)
                        <tr>
                            <td>{{ $session->started_at->toDateString() }}</td>
                            <td><a href="{{ route('sessions.show', $session) }}">{{ $session->contentTypeName() }}</a>
                                @if ($session->pack_item_id)
                                    <span class="badge">pack</span>
                                @endif
                            </td>
                            <td>{{ $session->durationMinutes() }} min</td>
                            <td>{{ $session->elapsedSeconds() }} s</td>
                            <td>{{ $session->distraction_count }}</td>
                            <td>
                                @if ($session->completed)
                                    <span class="badge">saved</span>
                                    <span class="muted">{{ $session->reflection }}</span>
                                @else
                                    <span class="badge plain">open</span>
                                @endif
                            </td>
                            <td>
                                <form class="inline" method="POST" action="{{ route('history.delete', $session) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="button ember">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="card">
            <p class="muted">No sessions match. Start one from the dashboard.</p>
        </div>
    @endif
@endsection
