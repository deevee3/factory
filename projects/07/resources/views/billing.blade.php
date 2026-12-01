@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card">
        <h2>Billing</h2>

        @if (! $billingConfigured)
            <p><strong>Billing isn't set up yet.</strong></p>
            <p class="muted">Add real Stripe keys and Price IDs to the app's <code>.env</code> (STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET, STRIPE_PRICE_MONTHLY, STRIPE_PRICE_YEARLY), then set up the Stripe webhook endpoint. See the README for the steps. Until then, checkout stays off.</p>
        @elseif ($subscription)
            <p>Status: <strong>{{ $subscription->stripe_status }}</strong></p>
            @if ($subscription->onTrial())
                <p>Trial ends {{ $subscription->trial_ends_at?->toDateString() }}.</p>
            @elseif ($subscription->canceled())
                <p>Cancelled — access continues until {{ $subscription->ends_at?->toDateString() }}.</p>
            @else
                <p>Active — renews automatically.</p>
            @endif

            <div class="row" style="margin-top: 16px;">
                <form method="POST" action="{{ route('billing.portal') }}">
                    @csrf
                    <button type="submit" class="button">Manage billing</button>
                </form>
                @if (! $subscription->canceled())
                    <form method="POST" action="{{ route('billing.cancel') }}" onsubmit="return confirm('Cancel at the end of the billing period?');">
                        @csrf
                        <button type="submit" class="button danger">Cancel subscription</button>
                    </form>
                @endif
            </div>
        @else
            <p>No subscription yet. Choose a plan to start.</p>
            <div class="row" style="margin-top: 16px;">
                <form method="POST" action="{{ route('billing.subscribe') }}">
                    @csrf
                    <input type="hidden" name="price" value="monthly">
                    <button type="submit" class="button">Subscribe — monthly</button>
                </form>
                <form method="POST" action="{{ route('billing.subscribe') }}">
                    @csrf
                    <input type="hidden" name="price" value="yearly">
                    <button type="submit" class="button">Subscribe — yearly</button>
                </form>
            </div>
            <p class="muted">Checkout runs through Stripe. Plan prices come from the Stripe Price IDs in the app's <code>.env</code>.</p>
        @endif
    </div>
@endsection
