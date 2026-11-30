@extends('layouts.app')

@section('title', 'Task #'.$task->id)

@section('content')
    <div class="card">
        <h1>{{ $task->title }}</h1>
        <p>
            <span class="mono">Task #{{ $task->id }}</span>
            <span class="badge {{ $task->status === 'completed' ? 'success' : '' }}">{{ $task->status }}</span>
            @if ($expectedHold)
                <span class="badge accent">expected hold {{ $expectedHold }}s</span>
            @endif
        </p>
        <p class="muted">
            {{ ucfirst($task->category) }} — {{ $task->provider }} — <span class="mono">{{ $task->phone_number }}</span>
            @if ($task->account_number)
                · account <span class="mono">{{ $task->account_number }}</span>
            @endif
        </p>
        <p><strong>Desired outcome:</strong> {{ $task->desired_outcome ?: 'not specified' }}</p>
        <p><strong>Constraints:</strong> {{ $task->constraints ?: 'none' }}</p>
        @if ($task->notes)
            <p><strong>Notes:</strong> {{ $task->notes }}</p>
        @endif

        <div class="row" style="margin-top: 14px;">
            <a class="button secondary" href="{{ route('tasks.edit', $task) }}">Edit details</a>

            @if ($task->status === 'draft')
                <form class="inline" method="POST" action="{{ route('tasks.submit', $task) }}">
                    @csrf
                    <button type="submit" class="button">Submit for review</button>
                </form>
            @endif

            @if ($task->status === 'failed')
                <form class="inline" method="POST" action="{{ route('tasks.retry', $task) }}">
                    @csrf
                    <button type="submit" class="button accent">Retry this task</button>
                </form>
            @endif

            @if ($task->status !== 'completed')
                <form class="inline" method="POST" action="{{ route('tasks.resolve', $task) }}">
                    @csrf
                    <button type="submit" class="button secondary">Mark resolved</button>
                </form>
            @endif
        </div>
    </div>

    @if ($task->needs_user)
        <div class="card">
            <h2>We need something from you</h2>
            <div class="alert">{{ $task->needs_user_action ?: 'The agent is waiting on you.' }}</div>
            <p class="muted">Do it here, then the agent continues.</p>
        </div>
    @endif

    @if ($alerts)
        <div class="card">
            <h2>What the rules flagged</h2>
            @foreach ($alerts as $alert)
                <div class="alert">
                    <span class="mono">{{ $alert['scenario'] }} / "{{ $alert['keyword'] }}"</span>
                    <div>{{ $alert['message'] }}</div>
                </div>
            @endforeach

            @if ($task->offerAwaitingDecision())
                <div class="row" style="margin-top: 12px;">
                    <form class="inline" method="POST" action="{{ route('tasks.decide', $task) }}">
                        @csrf
                        <input type="hidden" name="decision" value="approve">
                        <button type="submit" class="button">Approve the offer</button>
                    </form>
                    <form class="inline" method="POST" action="{{ route('tasks.decide', $task) }}">
                        @csrf
                        <input type="hidden" name="decision" value="reject">
                        <button type="submit" class="button danger">Reject the offer</button>
                    </form>
                </div>
            @endif
        </div>
    @endif

    <div class="card">
        <h2>Call transcript</h2>
        @if ($task->transcripts->isEmpty())
            <p class="muted">Nothing recorded yet — the agent has not made the call.</p>
        @else
            <ul class="transcript">
                @foreach ($task->transcripts as $line)
                    <li>{{ $line->timestamp->format('H:i') }} — {{ $line->line }}</li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="card">
        <h2>Outcome</h2>
        @if ($task->outcome)
            <p><strong>{{ $task->outcome }}</strong></p>
            @if ($task->next_steps)
                <h3>Next steps</h3>
                <p>{{ $task->next_steps }}</p>
            @endif
        @else
            <p class="muted">No outcome recorded yet.</p>
        @endif
    </div>

    <div class="card">
        <h2>Documents</h2>
        @if ($task->documents->isEmpty())
            <p class="muted">No receipts or confirmations attached yet.</p>
        @else
            <table>
                <thead><tr><th>File</th><th>Type</th><th>Uploaded</th><th></th></tr></thead>
                <tbody>
                    @foreach ($task->documents as $document)
                        <tr>
                            <td><a href="{{ route('attachments.download', $document) }}">{{ $document->filename }}</a></td>
                            <td class="mono">{{ $document->mime_type }}</td>
                            <td class="mono">{{ $document->created_at->toDateString() }}</td>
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

        <form method="POST" action="{{ route('attachments.store') }}" enctype="multipart/form-data" style="margin-top: 12px;">
            @csrf
            <input type="hidden" name="task_id" value="{{ $task->id }}">
            <label for="document">Attach a document (PDF, PNG, JPG, or TXT)</label>
            <input type="file" id="document" name="document" accept=".pdf,.png,.jpg,.jpeg,.txt">
            <div class="row" style="margin-top: 10px;">
                <button type="submit" class="button secondary">Upload</button>
                <a class="button secondary" href="{{ route('attachments') }}">All attachments</a>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Activity</h2>
        <ul class="transcript">
            @foreach ($task->events as $event)
                <li>{{ $event->created_at->format('Y-m-d H:i') }} — {{ $event->event_type }}: {{ $event->message }}</li>
            @endforeach
        </ul>
    </div>
@endsection
