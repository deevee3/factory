@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="card">
        <h1>Your deliverables</h1>
        <p class="meta">
            <span>{{ $user->name }}</span>
            <span class="badge">{{ $profile->role }}</span>
            <span class="badge {{ $deliverables->count() }}">deliverables</span>
        </p>
        <div class="row" style="margin-top: 12px;">
            <a class="button" href="{{ route('deliverables.create') }}">Create deliverable</a>
            <a class="button secondary" href="{{ route('billing') }}">Billing status</a>
            <a class="button secondary" href="{{ route('payments.history') }}">Payment history</a>
        </div>
    </div>

    <div class="card">
        <h2>Account status</h2>
        <p>Role: <strong>{{ $profile->role }}</strong> —
            {{ $profile->role === 'paying' ? 'a paid review unlocks a named human sign-off.' : ($profile->role === 'reviewer' ? 'you review deliverables for others.' : 'no human sign-off yet: pay for a review.') }}</p>
        <p>Subscription:
            @if ($subscription)
                <strong>{{ $subscription->stripe_status }}</strong>
            @else
                none — the free tier has intake, rules, and incident reporting, but no sign-off.
            @endif
        </p>
        <p><a href="{{ route('billing') }}">Billing</a></p>
    </div>

    <div class="card">
        <h2>Deliverables</h2>
        @if ($deliverables->isEmpty())
            <p class="muted">Nothing submitted yet. <a href="{{ route('deliverables.create') }}">Submit a deliverable</a>.</p>
        @else
            <table>
                <thead>
                    <tr><th>Title</th><th>Type</th><th>Status</th><th>Payment</th><th>Reviewer</th><th>Deadline</th></tr>
                </thead>
                <tbody>
                    @foreach ($deliverables as $deliverable)
                        <tr>
                            <td><a href="{{ route('deliverables.show', $deliverable) }}">{{ $deliverable->title }}</a></td>
                            <td>{{ $deliverable->deliverable_type }}</td>
                            <td><span class="badge {{ $deliverable->status }}">{{ $deliverable->status }}</span></td>
                            <td><span class="badge {{ $deliverable->paid_status }}">{{ $deliverable->paid_status }}</span></td>
                            <td>{{ $deliverable->reviewer?->name ?? '—' }}</td>
                            <td>{{ $deliverable->deadline?->toDateString() ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if ($failedPayments->isNotEmpty())
        <div class="card">
            <h2>Failed payments — retry</h2>
            @foreach ($failedPayments as $payment)
                <p>
                    <span class="badge failed">failed</span>
                    {{ $payment->plan }} review, {{ $payment->amountFormatted() }}
                    <form class="inline" method="POST" action="{{ route('payments.retry', $payment) }}">
                        @csrf
                        <button type="submit" class="button">Retry payment</button>
                    </form>
                </p>
            @endforeach
        </div>
    @endif

    <div class="card">
        <h2>Incidents you opened</h2>
        @if ($incidents->isEmpty())
            <p class="muted">No incidents. Open one from a deliverable when something goes wrong.</p>
        @else
            <table>
                <thead><tr><th>Incident</th><th>Severity</th><th>Status</th><th>Response</th></tr></thead>
                <tbody>
                    @foreach ($incidents as $incident)
                        <tr>
                            <td><a href="{{ route('incidents.show', $incident) }}">{{ str()->limit($incident->description, 60) }}</a></td>
                            <td>{{ $incident->severity }}</td>
                            <td><span class="badge {{ $incident->status }}">{{ $incident->status }}</span></td>
                            <td>{{ $incident->reviewer_response ? str()->limit($incident->reviewer_response, 60) : 'No response yet' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
