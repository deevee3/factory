@extends('layouts.app')

@section('title', 'Review queue')

@section('content')
    <div class="card">
        <h1>Review queue</h1>
        @if ($reviewer)
            <p class="muted">{{ $reviewer->name }}, {{ $reviewer->role }} — deliverables assigned to you. Mark reviewed, then sign off with a liability statement.</p>
        @else
            <p class="muted">Factory admin view: every deliverable still waiting for a human sign-off.</p>
        @endif
    </div>

    <div class="card">
        <h2>Assigned deliverables</h2>
        @if ($deliverables->isEmpty())
            <p class="muted">Nothing in the queue. Paid deliverables get assigned to an active reviewer automatically.</p>
        @else
            <table>
                <thead>
                    <tr><th>Title</th><th>Type</th><th>Status</th><th>Payment</th><th>Deadline</th></tr>
                </thead>
                <tbody>
                    @foreach ($deliverables as $deliverable)
                        <tr>
                            <td><a href="{{ route('deliverables.show', $deliverable) }}">{{ $deliverable->title }}</a></td>
                            <td>{{ $deliverable->deliverable_type }}</td>
                            <td><span class="badge {{ $deliverable->status }}">{{ $deliverable->status }}</span></td>
                            <td><span class="badge {{ $deliverable->paid_status }}">{{ $deliverable->paid_status }}</span></td>
                            <td>{{ $deliverable->deadline?->toDateString() ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if ($openIncidents->isNotEmpty())
        <div class="card">
            <h2>Open incidents on these deliverables</h2>
            <table>
                <thead><tr><th>Incident</th><th>Severity</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($openIncidents as $incident)
                        <tr>
                            <td><a href="{{ route('incidents.show', $incident) }}">{{ str()->limit($incident->description, 80) }}</a></td>
                            <td>{{ $incident->severity }}</td>
                            <td><span class="badge open">{{ $incident->status }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
