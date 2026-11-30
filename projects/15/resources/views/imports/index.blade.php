@extends('layouts.app')

@section('title', 'Imports')

@section('content')
    <div class="card">
        <h1>Imports</h1>
        <p class="muted">
            CSV, JSON, and ICS. The app validates columns before storing rows; a failed import is
            recorded and can be retried from the stored file.
            Plan limit: {{ $profile?->isPro() ? 'unlimited (Pro)' : '1 import (Free)' }} —
            {{ $importCount }} used.
        </p>

        <form method="POST" action="{{ route('imports.store') }}" enctype="multipart/form-data">
            @csrf
            <label for="source_type">Source type</label>
            <select id="source_type" name="source_type" required>
                <option value="inbox">Inbox (CSV/JSON: sender, subject, body, received_at)</option>
                <option value="calendar">Calendar (ICS or CSV: title, start_at, end_at, attendees)</option>
                <option value="tasks">Tasks (CSV/JSON: title, due_at, priority, status)</option>
            </select>
            <label for="file">File to import</label>
            <input type="file" id="file" name="file" accept=".csv,.json,.ics" required>
            <div class="row" style="margin-top: 10px;">
                <button type="submit" class="button">Import</button>
                <a class="button secondary" href="{{ route('imports.sample', 'inbox') }}">Sample inbox CSV</a>
                <a class="button secondary" href="{{ route('imports.sample', 'calendar') }}">Sample calendar ICS</a>
                <a class="button secondary" href="{{ route('imports.sample', 'tasks') }}">Sample tasks JSON</a>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Import history</h2>
        <table>
            <thead>
                <tr>
                    <th>File</th>
                    <th>Type</th>
                    <th>Rows</th>
                    <th>Status</th>
                    <th>Retry</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($imports as $import)
                    <tr>
                        <td>{{ $import->file_name }}</td>
                        <td>{{ $import->file_type }}</td>
                        <td class="number">{{ $import->rows_imported }}</td>
                        <td>
                            <span class="badge {{ $import->status }}">{{ $import->status }}</span>
                            @if ($import->status === 'failed')
                                <div class="muted">{{ $import->error }}</div>
                            @endif
                        </td>
                        <td>
                            <form class="inline" method="POST" action="{{ route('imports.retry', $import) }}">
                                @csrf
                                <button type="submit" class="button secondary">Retry</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if ($imports->count() === 0)
            <p class="muted">Nothing imported yet.</p>
        @endif
    </div>
@endsection
