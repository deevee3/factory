@extends('layouts.app')

@section('title', 'Deliverable')

@section('content')
    <div class="card">
        <h1>{{ $deliverable->title }}</h1>
        <p class="meta">
            <span>{{ $deliverable->deliverable_type }}</span>
            <span class="badge {{ $deliverable->status }}">{{ $deliverable->status }}</span>
            <span class="badge {{ $deliverable->paid_status }}">{{ $deliverable->paid_status }}</span>
            <span>Risk level: {{ $deliverable->risk_level }}</span>
            <span>Deadline: {{ $deliverable->deadline?->toDateString() ?? 'none' }}</span>
        </p>

        <p><strong>Task</strong></p>
        <p>{{ $deliverable->task_text }}</p>

        @if ($deliverable->draft_text)
            <p><strong>Draft text</strong></p>
            <div class="quote">{{ $deliverable->draft_text }}</div>
        @endif

        <p class="muted">Contact: {{ $deliverable->contact_email }}</p>
    </div>

    <div class="card seal">
        <h2>Who is on the hook</h2>
        <p>{{ $humanPanel }}</p>
        <p class="muted">Liability rule for “{{ $deliverable->risk_level }}”: {{ $liabilityStatement }}</p>

        @if ($signOff)
            <div class="quote">
                “{{ $signOff->liability_statement }}” —
                {{ $signOff->reviewer?->name }}, {{ $signOff->reviewer?->role }},
                signed {{ $signOff->signed_at?->toDateString() }}
            </div>
            @if ($signOff->notes)
                <p class="muted">Reviewer notes: {{ $signOff->notes }}</p>
            @endif
        @else
            <p class="muted">
                {{ $deliverable->isPaid()
                    ? 'Paid. A reviewer has been assigned and has not signed off yet.'
                    : 'No human sign-off: this deliverable is ' . $deliverable->paid_status . '.' }}
            </p>
        @endif
    </div>

    <div class="card">
        <h2>Payment</h2>
        @if ($deliverable->isPaid())
            <p><span class="badge paid">paid</span> Human review unlocked.</p>
        @else
            <p class="muted">Pay to unlock a named human review. On payment, Stripe's webhook marks this deliverable paid and assigns a reviewer.</p>
            @foreach ($plans as $plan => $details)
                <form class="inline" method="POST" action="{{ route('deliverables.pay', $deliverable) }}">
                    @csrf
                    <input type="hidden" name="plan" value="{{ $plan }}">
                    <button type="submit" class="button">Pay {{ $details['label'] }} — ${{ number_format($details['amount'] / 100, 0) }}</button>
                </form>
            @endforeach
            @if ($deliverable->paid_status === 'failed')
                <p class="muted">Stripe reported a failed payment for this deliverable. Retry from <a href="{{ route('payments.history') }}">payment history</a>.</p>
            @endif
        @endif
    </div>

    <div class="card">
        <h2>Something went wrong</h2>
        <p class="muted">{{ $incidentBehavior }}</p>
        <div class="row">
            <a class="button danger" href="{{ route('incidents.create', $deliverable) }}">Report an incident</a>
        </div>

        @if ($deliverable->incidents->isNotEmpty())
            <table>
                <thead><tr><th>Incident</th><th>Severity</th><th>Status</th><th>Reviewer response</th></tr></thead>
                <tbody>
                    @foreach ($deliverable->incidents as $incident)
                        <tr>
                            <td><a href="{{ route('incidents.show', $incident) }}">{{ str()->limit($incident->description, 80) }}</a></td>
                            <td>{{ $incident->severity }}</td>
                            <td><span class="badge {{ $incident->status }}">{{ $incident->status }}</span></td>
                            <td>{{ $incident->reviewer_response ?: 'No response yet' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if ($deliverable->reviewer)
        <div class="card">
            <h2>Reviewer</h2>
            <p><a href="{{ route('reviewers.show', $deliverable->reviewer) }}">{{ $deliverable->reviewer->name }}</a> — {{ $deliverable->reviewer->role }}</p>
        </div>
    @endif

    <div class="card">
        <h2>Workflow trail</h2>
        <table>
            <thead><tr><th>Event</th><th>When</th><th>Note</th></tr></thead>
            <tbody>
                @foreach ($deliverable->events as $event)
                    <tr>
                        <td>{{ $event->event_type }}</td>
                        <td>{{ $event->created_at->toDateTimeString() }}</td>
                        <td>{{ $event->note }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if (auth()->user()->isReviewer() && auth()->user()->reviewer?->id === $deliverable->assigned_reviewer_id)
        <div class="card">
            <h2>Your review</h2>
            <form method="POST" action="{{ route('deliverables.review', $deliverable) }}">
                @csrf
                <label for="notes">Review notes</label>
                <textarea id="notes" name="notes" required>{{ $signOff?->notes ?? '' }}</textarea>
                <div class="row" style="margin-top: 12px;">
                    <button type="submit" class="button secondary">Mark reviewed</button>
                </div>
            </form>

            <form method="POST" action="{{ route('deliverables.sign-off', $deliverable) }}">
                @csrf
                <label for="liability_statement">Liability statement</label>
                <input type="text" id="liability_statement" name="liability_statement"
                       value="{{ old('liability_statement', $signOff?->liability_statement ?? $liabilityStatement) }}" required>
                <div class="row" style="margin-top: 12px;">
                    <button type="submit" class="button seal">Sign off — I am on the hook</button>
                </div>
            </form>
        </div>
    @endif
@endsection
