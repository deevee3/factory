@extends('layouts.app')

@section('title', 'Incident')

@section('content')
    <div class="card">
        <h1>Incident on “{{ $deliverable->title }}”</h1>
        <p class="meta">
            <span class="badge {{ $incident->status }}">{{ $incident->status }}</span>
            <span>Severity: {{ $incident->severity }}</span>
            <span>Opened by {{ $incident->reporter?->name ?? 'unknown' }} on {{ $incident->created_at->toDateString() }}</span>
        </p>
        <div class="quote">{{ $incident->description }}</div>
        @if ($incident->requested_fix)
            <p><strong>Requested fix:</strong> {{ $incident->requested_fix }}</p>
        @endif
    </div>

    <div class="card seal">
        <h2>Response history</h2>
        @if ($incident->responses->isEmpty())
            <p class="muted">No response yet.</p>
        @else
            @foreach ($incident->responses as $response)
                <div class="quote">
                    “{{ $response->response }}” — {{ $response->reviewer?->name ?? 'reviewer' }},
                    {{ $response->created_at->toDateString() }}
                </div>
            @endforeach
        @endif
    </div>

    @if (auth()->user()->isReviewer())
        <div class="card">
            <h2>Respond as the named reviewer</h2>
            <form method="POST" action="{{ route('incidents.respond', $incident) }}">
                @csrf
                <label for="response">Response</label>
                <textarea id="response" name="response" required>{{ old('response') }}</textarea>

                <label for="status">Set status</label>
                <select id="status" name="status" required>
                    @foreach (['open', 'resolved', 'closed'] as $status)
                        <option value="{{ $status }}" {{ old('status', $incident->status) === $status ? 'selected' : '' }}>{{ $status }}</option>
                    @endforeach
                </select>

                <div class="row" style="margin-top: 12px;">
                    <button type="submit" class="button seal">Send response</button>
                </div>
            </form>
        </div>
    @endif

    <div class="card">
        <p><a href="{{ route('deliverables.show', $deliverable) }}">Back to the deliverable</a></p>
    </div>
@endsection
