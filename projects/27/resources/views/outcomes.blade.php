@extends('layouts.app')

@section('title', 'Outcome inbox')

@section('content')
    <div class="card">
        <h1>Outcome inbox</h1>
        <p class="muted">Everything an agent brought back from a call: the outcome, the transcript,
            the receipts, and the checklist of what to do next.</p>
    </div>

    @if ($completed->isEmpty())
        <div class="card">
            <h2>No completed tasks yet</h2>
            <p class="muted">Submit a task and pay for a call — the outcome lands here when the agent
                records it.</p>
            <div class="row">
                <a class="button" href="{{ route('tasks.create') }}">New task</a>
                <a class="button secondary" href="{{ route('billing') }}">Billing</a>
            </div>
        </div>
    @else
        @foreach ($completed as $task)
            <div class="card">
                <h2>{{ $task->title }}</h2>
                <p class="mono">Task #{{ $task->id }} · closed {{ $task->updated_at->toDateString() }}</p>
                <p><strong>Outcome:</strong> {{ $task->outcome ?: 'recorded without detail' }}</p>

                @if ($task->next_steps)
                    <h3>Next steps</h3>
                    <p>{{ $task->next_steps }}</p>
                @endif

                @if ($task->transcripts->count())
                    <h3>Transcript</h3>
                    <ul class="transcript">
                        @foreach ($task->transcripts as $line)
                            <li>{{ $line->timestamp->format('H:i') }} — {{ $line->line }}</li>
                        @endforeach
                    </ul>
                @endif

                @if ($task->documents->count())
                    <h3>Receipts</h3>
                    <ul>
                        @foreach ($task->documents as $document)
                            <li><a href="{{ route('attachments.download', $document) }}">{{ $document->filename }}</a></li>
                        @endforeach
                    </ul>
                @endif

                <div class="row" style="margin-top: 12px;">
                    <a class="button secondary" href="{{ route('tasks.show', $task) }}">Open task</a>
                </div>
            </div>
        @endforeach
    @endif

    @if ($failed->count())
        <div class="card">
            <h2>Not completed</h2>
            <ul>
                @foreach ($failed as $task)
                    <li>
                        <a href="{{ route('tasks.show', $task) }}">{{ $task->title }}</a>
                        — {{ $task->outcome ?: 'the agent could not complete the call' }}
                        <span class="mono">(credit returned)</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
@endsection
