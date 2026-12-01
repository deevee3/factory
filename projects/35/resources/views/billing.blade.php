@extends('layout')

@section('content')
    <h1>Billing</h1>

    <section class="plan">
        <h2>{{ $plans['featured']['label'] }} &mdash; ${{ $plans['featured']['price_cents'] / 100 }}/mo</h2>
        <p>{{ $plans['featured']['unlocks'] }}</p>
        <p class="muted">Stripe product slug: {{ $plans['featured']['stripe_product_slug'] }}</p>
        <p class="muted">Grace period after a missed payment: {{ $graceDays }} days.</p>
    </section>

    <section class="billing-status">
        <h3>Current status</h3>

        @if($venue)
            <p>Venue: <strong>{{ $venue->name }}</strong></p>
            <p>App subscription status: <strong>{{ $subscription ? $subscription->status : 'none' }}</strong></p>

            @if($cashierSubscription)
                <p>Stripe subscription: {{ $cashierSubscription->name }} &middot; {{ $cashierSubscription->stripe_status }}</p>
                @if($cashierSubscription->next_payment_date)
                    <p>Next invoice: {{ $cashierSubscription->next_payment_date->format('Y-m-d') }}</p>
                @endif
                @if($cashierSubscription->ends_at)
                    <p>Ends: {{ $cashierSubscription->ends_at->format('Y-m-d') }}</p>
                @endif
            @else
                <p class="muted">No Stripe subscription on this account yet.</p>
            @endif
        @else
            <p class="muted">You do not host a venue, so there is nothing to bill. <a href="{{ route('venue.claim') }}">Claim a place</a> first.</p>
        @endif

        <div class="billing-actions">
            @if($venue)
                @if(! $subscription or $subscription->status !== 'active')
                    <form action="{{ route('billing.subscribe') }}" method="post" class="inline-form">
                        {{ csrf_token() }}
                        <input type="hidden" name="plan" value="featured">
                        <button type="submit" class="button">Subscribe</button>
                    </form>
                @else
                    <form action="{{ route('billing.portal') }}" method="post" class="inline-form">
                        {{ csrf_token() }}
                        <button type="submit" class="button button-quiet">Manage payment (Stripe portal)</button>
                    </form>

                    <form action="{{ route('billing.cancel') }}" method="post" class="inline-form">
                        {{ csrf_token() }}
                        <button type="submit" class="button button-danger">Cancel</button>
                    </form>
                @endif
            @endif
        </div>

        @if(! $billingConfigured)
            <p class="flash flash-error">
                Stripe is not configured yet: set STRIPE_KEY, STRIPE_SECRET and
                STRIPE_PRICE_FEATURED_MONTHLY in .env before checkout can run.
            </p>
        @endif
    </section>
@endsection
