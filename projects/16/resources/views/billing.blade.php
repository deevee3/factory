@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card">
        <h1>Billing</h1>
        <p class="muted">
            Checkout runs through Stripe (Cashier) with this app's own
            <code>STRIPE_PRICE_MONTHLY</code> and <code>STRIPE_PRICE_SEASON</code> price IDs.
            Sign-in stays on the shared Albert Pass WorkOS application.
        </p>

        <p>
            Plan status: <strong>{{ $profile?->effectiveStatus() ?? 'free' }}</strong>
            @if ($profile?->plan_cycle) · {{ $profile->plan_cycle }} · {{ $profile->plan_started_at?->toDateString() }}
            @endif
        </p>

        @if (! $billingConfigured)
            <div class="flash warning">
                Billing is not configured yet. Put real Stripe keys and price IDs in
                <code>.env</code> (STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET,
                STRIPE_PRICE_MONTHLY, STRIPE_PRICE_SEASON) and point the Stripe webhook at
                <code>/stripe/webhook</code>. Until then checkout stays off, and free accounts keep
                trip logging, recommendations, gear issues, the 5-trip logbook and the review request.
            </div>
        @endif

        @if ($subscription && ! $subscription->canceled())
            <p>Active {{ $subscription->type }} subscription — Stripe status <strong>{{ $subscription->stripe_status }}</strong>.</p>
            <div class="row" style="margin-top: 14px;">
                <form method="POST" action="{{ route('billing.portal') }}">
                    @csrf
                    <button type="submit" class="button">Manage billing</button>
                </form>
                <form method="POST" action="{{ route('billing.cancel') }}" onsubmit="return confirm('Cancel at the end of the billing period?')">
                    @csrf
                    <button type="submit" class="button danger">Cancel subscription</button>
                </form>
            </div>
        @elseif ($billingConfigured)
            <div class="row" style="margin-top: 14px;">
                <form method="POST" action="{{ route('billing.subscribe') }}">
                    @csrf
                    <input type="hidden" name="plan" value="monthly">
                    <button type="submit" class="button">Subscribe — $5/mo</button>
                </form>
                <form method="POST" action="{{ route('billing.subscribe') }}">
                    @csrf
                    <input type="hidden" name="plan" value="season">
                    <button type="submit" class="button">Subscribe — $49/season</button>
                </form>
            </div>
            <p class="muted">Harbor Lobster Co-op members pilot the season plan first.</p>
        @endif

        @if ($subscription && $subscription->canceled())
            <p class="muted">
                Cancelled — paid features stay until {{ $subscription->ends_at?->toDateString() }}
                (the grace rule in the PRD).
            </p>
            <div class="row" style="margin-top: 12px;">
                <form method="POST" action="{{ route('billing.subscribe') }}">
                    @csrf
                    <input type="hidden" name="plan" value="{{ $subscription->type === 'season' ? 'season' : 'monthly' }}">
                    <button type="submit" class="button">Restart subscription</button>
                </form>
            </div>
        @endif
    </div>

    <div class="card">
        <h2>What each plan includes</h2>
        <table>
            <thead><tr><th>Feature</th><th>Free</th><th>$5/mo</th><th>$49/season</th></tr></thead>
            <tbody>
                <tr><td>Trip logging</td><td>5 trips</td><td>Unlimited</td><td>Unlimited</td></tr>
                <tr><td>Recommendations</td><td>Yes</td><td>Yes</td><td>Yes</td></tr>
                <tr><td>Gear issue tracker</td><td>Yes</td><td>Yes</td><td>Yes</td></tr>
                <tr><td>Market prices</td><td>Yes</td><td>Yes</td><td>Yes</td></tr>
                <tr><td>Season logbook</td><td>First 5 trips</td><td>Full season</td><td>Full season</td></tr>
                <tr><td>CSV export</td><td>No</td><td>Yes</td><td>Yes</td></tr>
                <tr><td>Quarterly review notes</td><td>Request only</td><td>Owner notes</td><td>Owner notes</td></tr>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Billing history ({{ config('factory.schema') }}.lobster_billing_events)</h2>
        @if ($events->isEmpty())
            <p class="muted">No billing events recorded yet.</p>
        @else
            <table>
                <thead><tr><th>Event</th><th>Plan</th><th>Status</th><th>Amount</th><th>When</th></tr></thead>
                <tbody>
                    @foreach ($events as $event)
                        <tr>
                            <td>{{ $event->event_type }}</td>
                            <td>{{ $event->plan ?? '—' }}</td>
                            <td>{{ $event->status }}</td>
                            <td>{{ $event->amount ? '$'.number_format((float) $event->amount, 2) : '—' }}</td>
                            <td>{{ $event->created_at->format('Y-m-d H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
