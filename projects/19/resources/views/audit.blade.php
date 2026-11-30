@extends('layouts.app')

@section('title', 'Audit log')

@section('content')
    <div class="card">
        <h1>Deliverable audit trail</h1>
        <p class="muted">Read-only: workflow events, Stripe webhook events, reviewer assignments and incident responses. Nothing here deletes a deliverable or a review.</p>
    </div>

    <div class="card">
        <h2>Deliverable workflow events</h2>
        <table>
            <thead><tr><th>Event</th><th>Deliverable</th><th>When</th><th>Note</th></tr></thead>
            <tbody>
                @foreach ($deliverableEvents as $event)
                    <tr>
                        <td>{{ $event->event_type }}</td>
                        <td>{{ $event->deliverable?->title ?? '—' }}</td>
                        <td>{{ $event->created_at->toDateTimeString() }}</td>
                        <td>{{ $event->note }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Stripe webhook events</h2>
        @if ($webhookEvents->isEmpty())
            <p class="muted">No webhook events received yet. Register <code>/stripe/webhook</code> on this app's Stripe dashboard.</p>
        @else
            <table>
                <thead><tr><th>Type</th><th>Stripe event ID</th><th>Received</th><th>Processed</th></tr></thead>
                <tbody>
                    @foreach ($webhookEvents as $event)
                        <tr>
                            <td>{{ $event->event_type }}</td>
                            <td class="muted">{{ $event->stripe_event_id }}</td>
                            <td>{{ $event->received_at->toDateTimeString() }}</td>
                            <td>{{ $event->processed_at?->toDateTimeString() ?? 'no' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Reviewer assignments</h2>
        <table>
            <thead><tr><th>Deliverable</th><th>Reviewer</th><th>Status</th><th>Assigned</th></tr></thead>
            <tbody>
                @foreach ($assignments as $assignment)
                    <tr>
                        <td>{{ $assignment->deliverable?->title ?? '—' }}</td>
                        <td>{{ $assignment->reviewer?->name ?? '—' }}</td>
                        <td><span class="badge {{ $assignment->status }}">{{ $assignment->status }}</span></td>
                        <td>{{ $assignment->assigned_at?->toDateString() ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Incident responses</h2>
        @if ($responses->isEmpty())
            <p class="muted">No reviewer responses yet.</p>
        @else
            <table>
                <thead><tr><th>Reviewer</th><th>Response</th><th>When</th></tr></thead>
                <tbody>
                    @foreach ($responses as $response)
                        <tr>
                            <td>{{ $response->reviewer?->name ?? '—' }}</td>
                            <td>{{ str()->limit($response->response, 90) }}</td>
                            <td>{{ $response->created_at->toDateString() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
