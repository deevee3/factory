@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card summary">
        <h2>Billing</h2>

        @if (! $billingConfigured)
            <p><strong>Billing isn't set up yet.</strong></p>
            <p class="muted">Add this app's Stripe keys and the Pilot Price ID to
                <code>.env</code> (<code>STRIPE_KEY</code>, <code>STRIPE_SECRET</code>,
                <code>STRIPE_WEBHOOK_SECRET</code>, <code>STRIPE_PRICE_PILOT</code>) and point the
                webhook at <code>POST /stripe/webhook</code>. Until then checkout stays off.</p>
        @endif

        @if ($user->subscription_status === 'past_due')
            <div class="flash error">
                Stripe could not collect the last payment. It will retry; if the grace period runs
                out the plan reverts to Free. Open the billing portal to fix the payment method.
            </div>
        @endif

        <p>Current plan: <strong>{{ $user->plan }}</strong> · status: {{ $user->subscription_status }}</p>

        @if ($subscription)
            <p>Stripe subscription: <strong>{{ $subscription->stripe_status }}</strong></p>
            @if ($subscription->onTrial())
                <p class="muted">Trial ends {{ $subscription->trial_ends_at?->toDateString() }}.</p>
            @elseif ($subscription->canceled())
                <p class="muted">Cancelled — access continues until {{ $subscription->ends_at?->toDateString() }}.</p>
            @else
                <p class="muted">Active — renews automatically.</p>
            @endif
        @endif
    </div>

    <div class="card">
        <h2>Free</h2>
        <p class="muted">Daily check-ins, rule-based suggested actions, the weekly summary.</p>
    </div>

    <div class="card">
        <h2>Pilot — $15/mo</h2>
        <p class="muted">Guided weekly check-ins, the monthly summary, a reviewed monthly summary,
            and CSV export of everything stored.</p>

        @if ($billingConfigured)
            <div class="row" style="margin-top: 12px;">
                @if (! $subscription)
                    <form method="POST" action="{{ route('billing.subscribe') }}">
                        @csrf
                        <button type="submit" class="button">Subscribe — $15/mo</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('billing.portal') }}">
                        @csrf
                        <button type="submit" class="button">Manage billing</button>
                    </form>
                    @if (! $subscription->canceled())
                        <form method="POST" action="{{ route('billing.cancel') }}"
                              onsubmit="return confirm('Cancel at the end of the billing period?');">
                            @csrf
                            <button type="submit" class="button danger">Cancel subscription</button>
                        </form>
                    @endif
                @endif
            </div>
        @else
            <p class="muted">Checkout is disabled until real Stripe keys are in place.</p>
        @endif
    </div>
@endsection
