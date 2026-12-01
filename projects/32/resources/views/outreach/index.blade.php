@extends('layouts.app')

@section('title', 'Outreach queue')

@section('content')
    <h1>Outreach queue</h1>
    <p class="muted">Messages move Draft → Queued → Sent. SMTP status:
        {{ $smtpConfigured ? 'configured — Send via SMTP will deliver' : 'not configured — set SMTP_HOST, SMTP_PORT, SMTP_USERNAME, SMTP_PASSWORD in .env; Send via SMTP will queue instead of delivering' }}.</p>

    <div class="row">
        <a class="button secondary" href="{{ route('outreach.export') }}">Export CSV</a>
    </div>

    @if ($messages->isEmpty())
        <div class="card">
            <p class="empty">Nothing in the queue yet. Generate a teardown to create a message.</p>
        </div>
    @else
        @foreach ($messages as $message)
            <div class="card">
                <h2>{{ $message->teardown->target->company }}
                    <span class="badge {{ strtolower($message->status) }}">{{ $message->status }}</span>
                </h2>
                <p class="muted">To: {{ $message->teardown->target->recipient_name }} &lt;{{ $message->teardown->target->recipient_email }}&gt;
                    · trigger {{ $message->teardown->trigger_type }}
                    · sent {{ $message->sent_at ? $message->sent_at->format('Y-m-d H:i') : 'not yet' }}</p>

                <form method="POST" action="{{ route('outreach.update', $message) }}">
                    @csrf
                    <label for="body-{{ $message->id }}">Message body</label>
                    <textarea id="body-{{ $message->id }}" name="body">{{ $message->body }}</textarea>
                    <div class="row" style="margin-top: 10px;">
                        <button type="submit" class="button secondary">Save draft</button>
                        <button type="button" class="button secondary" data-copy-message="{{ $message->body }}">Copy message</button>
                    </div>
                </form>

                <div class="row" style="margin-top: 10px;">
                    <form class="inline" method="POST" action="{{ route('outreach.send', $message) }}">
                        @csrf
                        <button type="submit" class="button">Send via SMTP</button>
                    </form>
                    <form class="inline" method="POST" action="{{ route('outreach.mark-sent', $message) }}">
                        @csrf
                        <button type="submit" class="button secondary">Mark sent</button>
                    </form>
                </div>

                @if ($message->events->isNotEmpty())
                    <p class="mono muted">
                        @foreach ($message->events as $event)
                            {{ $event->action }} by {{ $event->actor }} at {{ $event->created_at->format('Y-m-d H:i') }}
                            @if (! $loop->last) · @endif
                        @endforeach
                    </p>
                @endif
            </div>
        @endforeach
    @endif
@endsection
