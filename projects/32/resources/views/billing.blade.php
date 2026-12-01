@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <h1>Billing</h1>
    <p class="muted">SignalTeardown uses its own Stripe products and prices. Current plan:
        <span class="badge {{ $plan->plan === 'Pilot' ? 'pilot' : 'draft' }}">{{ $plan->plan }} ({{ $plan->status }})</span></p>

    @if (! $billingConfigured)
        <div class="card">
            <p class="mono">Stripe is not configured yet: STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET and
                STRIPE_PRICE_PILOT in .env are still placeholders. Checkout is off until real values are in
                place, so nothing fails silently.</p>
        </div>
    @endif

    <div class="card">
        <h2>Free — $0/mo</h2>
        <p>One manual target, message drafts, a manual check, and the sample data.</p>
        <p class="muted">No Stripe subscription needed.</p>
    </div>

    <div class="card">
        <h2>Pilot — $49/mo per seat</h2>
        <p>Unlimited targets, checks every 15 minutes, teardown generation, SMTP send and CSV export.</p>
        <div class="row" style="margin-top: 10px;">
            <form method="POST" action="{{ route('billing.subscribe') }}">
                @csrf
                <button type="submit" class="button">Subscribe</button>
            </form>
            @if ($subscription)
                <form method="POST" action="{{ route('billing.cancel') }}">
                    @csrf
                    <button type="submit" class="button danger">Cancel</button>
                </form>
                <form method="POST" action="{{ route('billing.portal') }}">
                    @csrf
                    <button type="submit" class="button secondary">Update payment method</button>
                </form>
            @endif
        </div>
        @if ($subscription)
            <p class="muted mono">Subscription {{ $subscription->stripe_id }}: {{ $subscription->stripe_status }}
            · ends {{ $subscription->ends_at ? $subscription->ends_at->format('Y-m-d') : 'ongoing' }}</p>
        @endif
    </div>

    <div class="card">
        <h2>Invoice history</h2>
        @if ($invoices)
            <table>
                <thead>
                    <tr><th>Invoice</th><th>Status</th><th>Total</th><th>Date</th></tr>
                </thead>
                <tbody>
                    @foreach ($invoices as $invoice)
                        <tr>
                            <td class="mono">{{ $invoice->number ?: $invoice->id }}</td>
                            <td>{{ $invoice->status }}</td>
                            <td class="number">${{ $invoice->total() }}</td>
                            <td class="mono">{{ $invoice->created ? $invoice->created->format('Y-m-d') : '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty">No invoices yet. Stripe issues the first invoice when the Pilot subscription starts,
                and the webhook at <span class="mono">POST /stripe/webhook</span> keeps this page in sync.</p>
        @endif
    </div>
@endsection
