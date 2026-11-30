@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card">
        <h2>Billing</h2>
        <p class="muted">Plan: {{ $settings->plan }} · Stripe status: {{ $settings->subscription_status }}</p>

        @if ($settings->subscription_status === 'failed')
            <div class="flash error" style="margin-top: 12px;">
                The last Stripe payment failed, so Pilot features are disabled. Update a payment
                method in the billing portal or re-subscribe to get weekly card sets and exports back.
            </div>
        @endif

        @if (! $billingConfigured)
            <p><strong>Billing isn't set up yet.</strong></p>
            <p class="muted">
                Add real Stripe keys and the Pilot Price ID to the app's <code>.env</code>
                (STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET, STRIPE_PRICE_PILOT), then point the
                Stripe webhook at <code>POST /stripe/webhook</code>. Until then, checkout stays off.
            </p>
        @endif
    </div>

    <div class="card">
        <h2>Plans</h2>
        <div class="plans">
            <div>
                <p><strong>Free</strong> — $0</p>
                <p class="muted">Deck, draws, reactions, saves, history.</p>
            </div>
            <div>
                <p><strong>Pilot</strong> — $5/mo</p>
                <p class="muted">Weekly card sets in the draw, saved-card and weekly-set exports.</p>
            </div>
        </div>

        @if ($billingConfigured)
            <div class="row" style="margin-top: 14px;">
                @if (! $subscription || $subscription->ended())
                    <form method="POST" action="{{ route('billing.subscribe') }}">
                        @csrf
                        <input type="hidden" name="plan" value="pilot">
                        <button type="submit" class="button">
                            {{ $subscription ? 'Re-subscribe — Pilot, $5/mo' : 'Subscribe — Pilot, $5/mo' }}
                        </button>
                    </form>
                @endif

                @if ($subscription && ! $subscription->canceled())
                    <form method="POST" action="{{ route('billing.portal') }}">
                        @csrf
                        <button type="submit" class="button secondary">Manage billing</button>
                    </form>
                    <form method="POST" action="{{ route('billing.cancel') }}"
                          onsubmit="return confirm('Cancel the Pilot plan at the end of the billing period?');">
                        @csrf
                        <button type="submit" class="button danger">Cancel subscription</button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    <div class="card">
        <h2>Subscription status</h2>
        @if ($subscription)
            <p>Status: <strong>{{ $subscription->stripe_status }}</strong></p>
            @if ($subscription->onTrial())
                <p>Trial ends {{ $subscription->trial_ends_at?->toDateString() }}.</p>
            @elseif ($subscription->canceled())
                <p>Cancelled — access continues until {{ $subscription->ends_at?->toDateString() }}.</p>
            @elseif ($subscription->pastDue())
                <p>Payment failed — Stripe is past due. Pilot features are disabled until it is resolved.</p>
            @else
                <p>Active — renews automatically.</p>
            @endif
            @if ($subscription->pm_last_four)
                <p class="muted">Card ending in {{ $subscription->pm_last_four }}.</p>
            @endif
        @else
            <p>No Stripe subscription on this account.</p>
        @endif
    </div>

    <div class="card">
        <h2>Invoices</h2>
        @if (! $billingConfigured)
            <p class="muted">Invoices appear once Stripe keys are configured.</p>
        @elseif ($invoices)
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Due</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($invoices as $invoice)
                        <tr>
                            <td>{{ $invoice->date()->toDateString() }}</td>
                            <td>{{ $invoice->total() }}</td>
                            <td>{{ $invoice->dueDate()?->toDateString() ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="muted">No invoices yet.</p>
        @endif
    </div>
@endsection
