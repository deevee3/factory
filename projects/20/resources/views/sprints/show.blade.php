@extends('layouts.app')

@section('title', 'Sprint detail')

@section('content')
    <div class="card">
        <h1>{{ $sprint->rule?->goal_category ?? 'Sprint' }}</h1>
        <p class="muted">Goal: {{ $sprint->goal_text }} — {{ $sprint->level }}, {{ $sprint->time_hours }} hrs/week · checkpoint: {{ $sprint->rule?->checkpoint }}</p>

        <div class="progress"><span style="width: {{ $sprint->progress_percent }}%"></span></div>
        <p>{{ $sprint->progress_percent }}% complete · status <span class="badge {{ $sprint->status }}">{{ $sprint->status }}</span></p>
        <p><strong>Next action:</strong> {{ $sprint->next_action }}</p>

        <div class="row" style="margin-top: 12px;">
            <form class="inline" method="POST" action="{{ route('sprints.checkpoint', $sprint) }}">
                @csrf
                <button type="submit" class="button {{ $sprint->checkpoint_completed ? 'secondary' : 'accent' }}">
                    {{ $sprint->checkpoint_completed ? 'Reopen checkpoint' : 'Mark checkpoint complete' }}
                </button>
            </form>
            @if ($sprint->artifact)
                <a class="button secondary" href="{{ route('artifacts.show', $sprint->artifact) }}>Artifact & review</a>
            @endif
        </div>
    </div>

    <div class="card">
        <h2>Checklist</h2>
        @foreach ($items as $item)
            <div class="task {{ $item->completed ? 'done' : '' }}">
                <form class="inline" method="POST" action="{{ route('sprints.task.toggle', [$sprint, $item]) }}">
                    @csrf
                    <input type="checkbox" name="completed" value="1" {{ $item->completed ? 'checked' : '' }}>
                    <span>{{ $item->task_order }}. {{ $item->task_text }}</span>
                    <button type="submit" class="button secondary">Update</button>
                </form>
            </div>
        @endforeach
    </div>

    <div class="card">
        <h2>Resources</h2>
        <ul class="resources">
            @foreach ($sprint->rule?->resources_json ?? [] as $resource)
                <li><a href="{{ $resource }}">{{ $resource }}</a></li>
            @endforeach
        </ul>
    </div>

    <div class="card">
        <h2>Submit the artifact</h2>
        <p class="muted">Paste the artifact text, attach a file, or both. {{ $sprint->artifact ? 'You can resubmit — the latest version is reviewed.' : 'Submission starts the review queue for paid plans.' }}</p>
        <form method="POST" action="{{ route('sprints.artifact', $sprint) }}" enctype="multipart/form-data">
            @csrf
            <label for="title">Artifact title</label>
            <input type="text" id="title" name="title" value="{{ old('title', $sprint->artifact?->title) }}" required>

            <label for="body">Artifact text</label>
            <textarea id="body" name="body">{{ old('body', $sprint->artifact?->body) }}</textarea>

            <label for="file">Artifact file (optional)</label>
            <input type="file" id="file" name="file">

            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Submit artifact</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Reflection</h2>
        <p class="muted">Saved to the shared database, not just this browser.</p>
        <form method="POST" action="{{ route('sprints.reflection', $sprint) }}">
            @csrf
            <label for="reflection_text">What did you learn this sprint?</label>
            <textarea id="reflection_text" name="reflection_text" required>{{ old('reflection_text', $reflection?->reflection_text) }}</textarea>
            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Save reflection</button>
            </div>
        </form>
    </div>
@endsection
