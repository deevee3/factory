@extends('layouts.app')

@section('title', 'Message')

@section('content')
    <div class="card">
        <h1>{{ $message->subject }}</h1>
        <p class="muted mono">
            {{ $message->sender }} · {{ $message->received_at->format('M j, Y H:i') }} ·
            <span class="badge {{ $message->status }}">{{ $message->status }}</span>
            · source: {{ $message->source?->name ?? 'unknown' }}
        </p>
        <p>{{ $message->body }}</p>
    </div>

    <div class="card">
        <h2>Rules that fired on this message</h2>
        @if ($rules->count() === 0)
            <p class="muted">No stored rule matched this message.</p>
        @else
            <ul>
                @foreach ($rules as $rule)
                    <li>
                        <strong>{{ $rule->name }}</strong> ({{ $rule->type }}, score {{ $rule->score }}) —
                        {{ $rule->suggestion }}
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="card">
        <h2>Change status</h2>
        <form method="POST" action="{{ route('inbox.status', $message) }}">
            @csrf
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="unread" {{ $message->status === 'unread' ? 'selected' : '' }}>Unread</option>
                <option value="read" {{ $message->status === 'read' ? 'selected' : '' }}>Read</option>
            </select>
            <div class="row" style="margin-top: 10px;">
                <button type="submit" class="button">Save status</button>
                <a class="button secondary" href="{{ route('inbox.index') }}">Back to inbox</a>
            </div>
        </form>
    </div>
@endsection
