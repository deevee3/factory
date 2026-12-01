@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card">
        <h2>Plans</h2>
        <table>
            <thead><tr><th>Plan</th><th>Price</th><th>Variations</th><th>Ad accounts</th><th>Weekly packs</th><th></th></tr></thead>
            <tbody>
                @foreach ($plans as $plan)
                    <tr>
                        <td>{{ $plan['label'] }}</td>
                        <td class="mono">{{ $plan['price'] }} <span class="muted">{{ $plan['cadence'] }}</span></td>
                        <td>{{ $plan['max_variations'] }}</td>
                        <td>{{ $plan['max_ad_accounts'] }}</td>
                        <td>{{ $plan['max_weekly_packs'] }}</td>
                        <td>
                            @if ($plan['key'] !== 'free' && $billingConfigured && $plan['price_configured'])
                                <form class="inline" method="POST" action="{{ route('billing.subscribe') }}">
                                    @csrf
                                    <input type="hidden" name="plan" value="{{ $plan['key'] }}">
                                    <button type="submit" class="button">Subscribe</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="muted">The free proof-only pilot creates a Stripe customer record with a pilot flag and no charge.
            Checkout uses AdLoop's own Stripe products (STRIPE_PRICE_STARTER / STRIPE_PRICE_FULL / STRIPE_PRICE_SPRINT).</p>
    </div>

    <div class="card">
        <h2>Your subscription</h2>

        @if (! $billingConfigured)
            <p><strong>Billing isn't set up yet.</strong></p>
            <p class="muted">Add AdLoop's Stripe keys and Price IDs to <code>.env</code>
                (STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET, STRIPE_PRICE_STARTER, STRIPE_PRICE_FULL,
                STRIPE_PRICE_SPRINT) and point the webhook at <code>{{ config('app.url') }}/stripe/webhook</code>.
                Until then checkout stays off rather than failing.</p>
        @elseif ($subscription)
            <p>Status: <strong>{{ $subscription->stripe_status }}</strong></p>
            @if ($subscription->onTrial())
                <p>Trial ends {{ $subscription->trial_ends_at?->toDateString() }}.</p>
            @elseif ($subscription->canceled())
                <p>Cancelled — access continues until {{ $subscription->ends_at?->toDateString() }}, then limits drop to free.</p>
            @elseif ($subscription->stripe_status === 'past_due')
                <p>Payment failed. Stripe retries; invoices and retry live in the billing portal. After the grace
                    period the account downgrades to free.</p>
            @else
                <p>Active — {{ $user->plan }} limits apply ({{ $user->limits()->max_variations }} variations per pack).</p>
            @endif

            <div class="row" style="margin-top: 16px;">
                <form method="POST" action="{{ route('billing.portal') }}">
                    @csrf
                    <button type="submit" class="button">Manage billing, invoices, and payment retries</button>
                </form>
                @if (! $subscription->canceled())
                    <form method="POST" action="{{ route('billing.cancel') }}" onsubmit="return confirm('Cancel at the end of the billing period?');">
                        @csrf
                        <button type="submit" class="button danger">Cancel subscription</button>
                    </form>
                @endif
            </div>
        @else
            <p>No subscription yet — you are on the free proof-only pilot.</p>
            <p class="muted">Subscribe above to unlock 20 or 100 variations per week.</p>
        @endif
    </div>
@endsection
