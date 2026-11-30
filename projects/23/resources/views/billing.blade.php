@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card">
        <h2>Your plan</h2>

        <p>Status: <strong>{{ $plan->status }}</strong> · Plan: <strong>{{ $plan->plan }}</strong></p>

        @if ($subscription)
            @if ($subscription->onTrial())
                <p class="muted">Trial ends {{ $subscription->trial_ends_at?->toDateString() }}.</p>
            @elseif ($subscription->canceled())
                <p class="muted">Cancelled — access continues until {{ $subscription->ends_at?->toDateString() }}.</p>
            @elseif ($plan->status === 'past_due')
                <p class="muted">Payment failed. Stripe is retrying; paid features stay on until the grace period ends.</p>
            @else
                <p class="muted">Active — renews automatically.</p>
            @endif
        @endif

        <div class="row" style="margin-top: 14px;">
            @if ($subscription && ! $subscription->canceled())
                <form method="POST" action="{{ route('billing.portal') }}">
                    @csrf
                    <button type="submit" class="button">Manage billing</button>
                </form>
                <form method="POST" action="{{ route('billing.cancel') }}" onsubmit="return confirm('Cancel at the end of the billing period?');">
                    @csrf
                    <button type="submit" class="button danger">Cancel subscription</button>
                </form>
            @endif
        </div>
    </div>

    <div class="card">
        <h2>Plans</h2>

        @if (! $billingConfigured)
            <p><strong>Billing is not set up yet.</strong></p>
            <p class="muted">Add real Stripe keys and this app's Price IDs to <code>.env</code>
                (<code>STRIPE_KEY</code>, <code>STRIPE_SECRET</code>, <code>STRIPE_WEBHOOK_SECRET</code>,
                <code>STRIPE_PRICE_FAMILY</code>, <code>STRIPE_PRICE_SETUP</code>), then point the Stripe
                webhook at <code>{{ config('app.url') }}/stripe/webhook</code>. Until then checkout stays off.</p>
        @endif

        @foreach ($plans as $key => $plan)
            <div class="plan" style="margin-top: 12px;">
                <strong>{{ $plan['label'] }}</strong> — {{ $plan['price'] }}
                <p class="muted">{{ $plan['description'] }}</p>
                <form method="POST" action="{{ route('billing.subscribe') }}">
                    @csrf
                    <input type="hidden" name="plan" value="{{ $key }}">
                    <button type="submit" class="button accent" @if (! $billingConfigured) disabled @endif>
                        Subscribe — {{ $plan['label'] }}
                    </button>
                </form>
            </div>
        @endforeach

        <p class="muted">Checkout runs through Stripe. Plan prices come from CareLoop's own
            Stripe products, not another app's.</p>
    </div>
@endsection
