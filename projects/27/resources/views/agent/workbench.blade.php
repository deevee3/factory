@extends('layouts.app')

@section('title', 'Desk: task #'.$task->id)

@section('content')
    <div class="card">
        <h1>{{ $task->title }}</h1>
        <p>
            <span class="mono">Task #{{ $task->id }}</span>
            <span class="badge">{{ $task->status }}</span>
            @if ($expectedHold)
                <span class="badge accent">expected hold {{ $expectedHold }}s</span>
            @endif
        </p>
        <p class="muted">
            For {{ $task->user->name }} ({{ $task->user->email }}) —
            call {{ $task->provider }} at <span class="mono">{{ $task->phone_number }}</span>
            @if ($task->account_number)
                · account <span class="mono">{{ $task->account_number }}</span>
            @endif
        </p>
        <p><strong>Desired outcome:</strong> {{ $task->desired_outcome ?: 'not specified' }}</p>
        <p><strong>Constraints:</strong> {{ $task->constraints ?: 'none' }}</p>
        @if ($task->notes)
            <p><strong>Notes:</strong> {{ $task->notes }}</p>
        @endif

        @if ($task->assigned_agent_id === null)
            <div class="row" style="margin-top: 12px;">
                <form class="inline" method="POST" action="{{ route('agent.assign', $task) }}">
                    @csrf
                    <button type="submit" class="button accent">Claim this task</button>
                </form>
            </div>
        @endif
    </div>

    @if ($alerts)
        <div class="card">
            <h2>Rule alerts on this task</h2>
            @foreach ($alerts as $alert)
                <div class="alert">
                    <span class="mono">{{ $alert['scenario'] }} / "{{ $alert['keyword'] }}"</span>
                    <div>{{ $alert['message'] }}</div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="card">
        <h2>Update status</h2>
        <form method="POST" action="{{ route('agent.status', $task) }}">
            @csrf
            <label for="status">Status</label>
            <select id="status" name="status">
                @foreach (App\Models\Task::STATUSES as $status)
                    <option value="{{ $status }}" {{ $task->status === $status ? 'selected' : '' }}>{{ $status }}</option>
                @endforeach
            </select>
            <div class="row" style="margin-top: 10px;">
                <button type="submit" class="button">Set status</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Record the call</h2>
        <form method="POST" action="{{ route('agent.transcript', $task) }}">
            @csrf
            <label for="line">Transcript line</label>
            <input type="text" id="line" name="line" placeholder="On hold 3:07 — IVR option 2 selected" required>
            <div class="row" style="margin-top: 10px;">
                <button type="submit" class="button">Add line</button>
            </div>
        </form>

        @if ($task->transcripts->isEmpty())
            <p class="muted">No lines recorded yet.</p>
        @else
            <ul class="transcript">
                @foreach ($task->transcripts as $line)
                    <li>{{ $line->timestamp->format('H:i') }} — {{ $line->line }}</li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="card">
        <h2>Needs from the user</h2>
        <form method="POST" action="{{ route('agent.needs-user', $task) }}">
            @csrf
            <label for="needs_user_action">What do you need before you can continue?</label>
            <input type="text" id="needs_user_action" name="needs_user_action"
                   value="{{ old('needs_user_action', $task->needs_user_action ?? '') }}"
                   placeholder="Upload the bill PDF" required>
            <div class="row" style="margin-top: 10px;">
                <button type="submit" class="button accent">Mark needs-user</button>
            </div>
        </form>
        @if ($task->needs_user)
            <p class="muted">Currently flagged: {{ $task->needs_user_action }}</p>
        @endif
    </div>

    <div class="card">
        <h2>Outcome and next steps</h2>
        <form method="POST" action="{{ route('agent.outcome', $task) }}">
            @csrf
            <label for="outcome">Outcome</label>
            <input type="text" id="outcome" name="outcome" value="{{ old('outcome', $task->outcome ?? '') }}"
                   placeholder="Cancellation confirmed, reference 4471" required>

            <label for="next_steps">Next-step checklist for the user</label>
            <textarea id="next_steps" name="next_steps">{{ old('next_steps', $task->next_steps ?? '') }}</textarea>

            <div class="row" style="margin-top: 10px;">
                <button type="submit" class="button">Save outcome and close</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>If the call could not be completed</h2>
        <form method="POST" action="{{ route('agent.fail', $task) }}">
            @csrf
            <label for="reason">Why it failed</label>
            <input type="text" id="reason" name="reason" placeholder="Provider line disconnected four times" required>
            <div class="row" style="margin-top: 10px;">
                <button type="submit" class="button danger">Mark failed</button>
            </div>
        </form>
        <p class="muted">Marking a task failed returns one credit to the user and logs the refund.</p>
    </div>

    <div class="card">
        <h2>Attach the receipt</h2>
        <form method="POST" action="{{ route('agent.document', $task) }}" enctype="multipart/form-data">
            @csrf
            <label for="document">Receipt, confirmation, or bill PDF</label>
            <input type="file" id="document" name="document" accept=".pdf,.png,.jpg,.jpeg,.txt" required>
            <div class="row" style="margin-top: 10px;">
                <button type="submit" class="button secondary">Upload</button>
                <a class="button secondary" href="{{ route('agent.desk') }}">Back to desk</a>
            </div>
        </form>

        @if ($task->documents->isEmpty())
            <p class="muted">Nothing attached yet.</p>
        @else
            <ul>
                @foreach ($task->documents as $document)
                    <li><a href="{{ route('attachments.download', $document) }}">{{ $document->filename }}</a> <span class="mono">{{ $document->mime_type }}</span></li>
                @endforeach
            </ul>
        @endif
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
