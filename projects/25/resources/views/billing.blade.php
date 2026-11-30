@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card">
        <h1>Billing — {{ $org->name }}</h1>
        <p class="muted">The client never pays. The housing organization licensing Hearthline pays.</p>
        <table>
            <thead>
                <tr>
                    <th>Plan</th>
                    <th>Payment status</th>
                    <th>Max clients</th>
                    <th>Unlocks</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Pilot Org</td>
                    <td>$0</td>
                    <td>{{ $maxClients ?? 'unlimited (licensed)' }}</td>
                    <td>Core loop only: no CSV export, no pilot report template, no referral path, no branded report.</td>
                </tr>
                <tr>
                    <td>Org License</td>
                    <td>{{ $org->license_status }} (one-time ${{ number_format($licenseAmount) }})</td>
                    <td>unlimited</td>
                    <td>Branding, CSV export, pilot report template, referral path for client pages.</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Checkout</h2>
        <div class="row" style="margin-top: 10px;">
            <form class="inline" method="POST" action="{{ route('billing.license') }}">
                @csrf
                <button type="submit" class="button" {{ $org->isPaid() ? 'disabled' : '' }}>
                    {{ $org->isPaid() ? 'Org License already paid' : 'Buy Org License ($1,000 one-time)' }}
                </button>
            </form>
            <form class="inline" method="POST" action="{{ route('billing.pilot') }}">
                @csrf
                <button type="submit" class="button secondary">Start Pilot Org (free, 20 clients)</button>
            </form>
        </div>

        @if (! $billingConfigured)
            <p class="flash error" style="margin-top: 14px;">
                Stripe is not configured for this app yet. Set STRIPE_KEY, STRIPE_SECRET,
                STRIPE_PRICE_ORG_LICENSE, and STRIPE_PRICE_PILOT_ORG in .env, then retry the checkout.
                Pilot limits still apply while the keys are placeholders.
            </p>
        @endif

        @if (! $org->isPaid())
            <p class="muted" style="margin-top: 12px;">
                {{ $clientCount }} client{{ $clientCount === 1 ? '' : 's' }} in this org.
                @if ($maxClients && $clientCount >= $maxClients)
                    The pilot limit is reached. Buying the Org License removes the client limit.
                @endif
            </p>
        @endif
    </div>

    <div class="card">
        <h2>Payment history</h2>
        @if ($events->isEmpty())
            <p class="muted">No Stripe events recorded for this org yet.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Recorded</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($events as $event)
                        <tr>
                            <td>{{ $event->event_type }}</td>
                            <td>${{ number_format((float) $event->amount, 2) }}</td>
                            <td>{{ $event->status }}</td>
                            <td>{{ $event->created_at->format('M j, Y H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="muted">
                Last recorded payment:
                {{ $events->firstWhere('status', 'succeeded')?->created_at?->format('M j, Y') ?? 'none' }}.
                If a payment fails, paid features stay locked and this page keeps the retry button above.
            </p>
        @endif
    </div>
@endsection
