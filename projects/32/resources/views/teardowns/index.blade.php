@extends('layouts.app')

@section('title', 'Teardowns')

@section('content')
    <h1>Teardowns</h1>
    <p class="muted">A teardown is built from the most recent triggered check for a target, and it
        produces the outreach message that lands in the queue.</p>

    <div class="card">
        <h2>Generate teardown</h2>
        @if ($targets->isEmpty())
            <p class="empty">Add a target first on the <a href="{{ route('targets.index') }}">Target URLs</a> page.</p>
        @else
            <form method="POST" action="{{ route('teardowns.generate') }}">
                @csrf
                <label for="target_id">Target</label>
                <select id="target_id" name="target_id" required>
                    @foreach ($targets as $target)
                        <option value="{{ $target->id }}">{{ $target->company }} ({{ $target->url }})</option>
                    @endforeach
                </select>
                <div class="row" style="margin-top: 12px;">
                    <button type="submit" class="button">Generate teardown</button>
                </div>
            </form>
        @endif
    </div>

    @if ($teardowns->isEmpty())
        <div class="card">
            <p class="empty">No teardowns yet. Run a check on a target, then generate a teardown from the triggered check.</p>
        </div>
    @else
        @foreach ($teardowns as $teardown)
            <div class="card">
                <h2>{{ $teardown->target->company }} <span class="badge {{ $teardown->trigger_type }}">{{ $teardown->trigger_type }}</span></h2>
                <p><strong>Issue:</strong> {{ $teardown->issue }}</p>
                <p><strong>Evidence:</strong> {{ $teardown->evidence }}</p>
                <p><strong>Why it matters:</strong> {{ $teardown->why_it_matters }}</p>
                <p><strong>Fix:</strong> {{ $teardown->fix }}</p>
                <p><strong>Estimated impact:</strong> {{ $teardown->estimated_impact }}</p>
                <p class="muted">Generated {{ $teardown->generated_at->format('Y-m-d H:i') }}</p>

                @foreach ($teardown->messages as $message)
                    <div class="message-body">{{ $message->body }}</div>
                    <div class="row">
                        <button class="button secondary" data-copy-message="{{ $message->body }}">Copy message</button>
                        <span class="badge {{ strtolower($message->status) }}">{{ $message->status }}</span>
                    </div>
                @endforeach
            </div>
        @endforeach
    @endif
@endsection
