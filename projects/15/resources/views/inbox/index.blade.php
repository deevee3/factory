@extends('layouts.app')

@section('title', 'Inbox')

@section('content')
    <div class="card">
        <h1>Inbox</h1>
        <p class="muted">Imported messages with their sender, subject, received date, status, and the rules that hit them.</p>

        <form method="POST" action="{{ route('inbox.import') }}" enctype="multipart/form-data">
            @csrf
            <label for="file">Import inbox CSV or JSON (columns: sender, subject, body, received_at)</label>
            <input type="file" id="file" name="file" accept=".csv,.json" required>
            <div class="row" style="margin-top: 10px;">
                <button type="submit" class="button">Import</button>
                <a class="button secondary" href="{{ route('imports.sample', 'inbox') }}">Download sample file</a>
            </div>
        </form>
    </div>

    <form class="row" method="GET" action="{{ route('inbox.index') }}">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All</option>
            <option value="unread" {{ $status === 'unread' ? 'selected' : '' }}>Unread</option>
            <option value="read" {{ $status === 'read' ? 'selected' : '' }}>Read</option>
        </select>
        <button type="submit" class="button secondary">Filter</button>
    </form>

    <div class="card">
        <h2>Messages</h2>
        <table>
            <thead>
                <tr>
                    <th>Sender</th>
                    <th>Subject</th>
                    <th>Received</th>
                    <th>Status</th>
                    <th>Rule hits</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($messages as $index => $message)
                    <tr>
                        <td>{{ $message->sender }}</td>
                        <td><a href="{{ route('inbox.show', $message) }}">{{ $message->subject }}</a></td>
                        <td class="mono">{{ $message->received_at->format('M j, H:i') }}</td>
                        <td><span class="badge {{ $message->status }}">{{ $message->status }}</span></td>
                        <td>{{ $hits[$index] ? implode(', ', $hits[$index]) : 'none' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if ($messages->count() === 0)
            <p class="muted">No messages yet. Import a CSV or JSON export.</p>
        @endif
    </div>

    @if ($imports->count() > 0)
        <div class="card">
            <h2>Inbox imports</h2>
            <table>
                <thead>
                    <tr>
                        <th>File</th>
                        <th>Rows</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($imports as $import)
                        <tr>
                            <td>{{ $import->file_name }}</td>
                            <td class="number">{{ $import->rows_imported }}</td>
                            <td><span class="badge {{ $import->status }}">{{ $import->status }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
