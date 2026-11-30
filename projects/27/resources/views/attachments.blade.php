@extends('layouts.app')

@section('title', 'Attachments')

@section('content')
    <div class="card">
        <h1>Attachments</h1>
        <p class="muted">Receipts, confirmations, and bill PDFs live on the app host
            (storage/app/private). Only the task owner, the assigned agent, or an admin can open them.</p>

        @if ($tasks->isEmpty())
            <p class="muted">You have no tasks to attach files to yet. Create one first.</p>
        @else
            <form method="POST" action="{{ route('attachments.store') }}" enctype="multipart/form-data">
            @csrf
            <label for="task_id">Task</label>
            <select id="task_id" name="task_id" required>
                @foreach ($tasks as $task)
                    <option value="{{ $task->id }}">{{ $task->title }} (#{{ $task->id }})</option>
                @endforeach
            </select>

            <label for="document">File (PDF, PNG, JPG, or TXT)</label>
            <input type="file" id="document" name="document" accept=".pdf,.png,.jpg,.jpeg,.txt" required>

            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Upload</button>
            </div>
            </form>
        @endif
    </div>

    <div class="card">
        <h2>Stored documents</h2>
        @if ($documents->isEmpty())
            <p class="muted">Nothing uploaded yet.</p>
        @else
            <table>
                <thead>
                    <tr><th>File</th><th>Task</th><th>Type</th><th>Uploaded by</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($documents as $document)
                        <tr>
                            <td><a href="{{ route('attachments.download', $document) }}">{{ $document->filename }}</a></td>
                            <td class="mono">#{{ $document->task_id }}</td>
                            <td class="mono">{{ $document->mime_type }}</td>
                            <td>{{ $document->uploader?->name ?? 'unknown' }}</td>
                            <td>
                                <form class="inline" method="POST" action="{{ route('attachments.delete', $document) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="button danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
