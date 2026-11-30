@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card">
        <h2>Plans</h2>

        @if (! $billingConfigured)
            <p><strong>Billing isn't set up yet.</strong></p>
            <p class="muted">Add this app's own Stripe keys and Price IDs to <code>.env</code> (<code>STRIPE_KEY</code>, <code>STRIPE_SECRET</code>, <code>STRIPE_WEBHOOK_SECRET</code>, <code>STRIPE_PRICE_SINGLE</code>, <code>STRIPE_PRICE_UNLIMITED</code>) and point the webhook at <code>{{ config('app.url') }}/stripe/webhook</code>. Until then checkout stays off rather than failing.</p>
        @endif

        <table>
            <thead>
                <tr><th>Plan</th><th>Price</th><th>Access</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ $plans['single'] }}</td>
                    <td>$5 one-time</td>
                    <td>One curator answer within 24 hours.</td>
                </tr>
                <tr>
                    <td>{{ $plans['unlimited'] }}</td>
                    <td>$15/mo (plan band $10–25)</td>
                    <td>Unlimited asks while the subscription is active.</td>
                </tr>
            </tbody>
        </table>

        <div class="row" style="margin-top: 14px;">
            @if ($billingConfigured)
                <form class="inline" method="POST" action="{{ route('billing.subscribe') }}">
                    @csrf
                    <input type="hidden" name="plan" value="single">
                    <button type="submit" class="button accent">Pay $5 for one pick</button>
                </form>
                <form class="inline" method="POST" action="{{ route('billing.subscribe') }}">
                    @csrf
                    <input type="hidden" name="plan" value="unlimited">
                    <button type="submit" class="button">Subscribe $15/mo</button>
                </form>
            @endif
            <a class="button secondary" href="{{ route('invoices') }}">Invoices and grants</a>
        </div>
    </div>

    <div class="card">
        <h2>Current access</h2>
        <p>
            Plan status:
            <span class="badge {{ $subscription ? $subscription->status : 'free' }}">
                {{ $subscription ? $subscription->status : 'no plan yet' }}
            </span>
            @if ($cashierSubscription)
                <span class="muted">Stripe subscription {{ $cashierSubscription->stripe_id }} — {{ $cashierSubscription->stripe_status }}</span>
            @endif
        </p>
        <p>
            Ask access: <span class="badge {{ $canAsk ? 'active' : 'draft' }}">{{ $canAsk ? 'unlocked' : 'locked' }}</span>
        </p>

        @if ($grants->isNotEmpty())
            <table>
                <thead>
                    <tr><th>Grant</th><th>Amount</th><th>Status</th><th>Expires</th></tr>
                </thead>
                <tbody>
                    @foreach ($grants as $grant)
                        <tr>
                            <td>{{ $grant->grant_type }}</td>
                            <td>${{ number_format($grant->amount / 100, 2) }}</td>
                            <td><span class="badge {{ $grant->status }}">{{ $grant->status }}</span></td>
                            <td>{{ $grant->expires_at ? $grant->expires_at->toDateString() : 'while the plan is active' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="row" style="margin-top: 14px;">
            @if ($subscription && $subscription->status !== 'canceled')
                <form class="inline" method="POST" action="{{ route('billing.cancel') }}"
                      onsubmit="return confirm('Cancel the unlimited plan? Asks close at once.');">
                    @csrf
                    <button type="submit" class="button danger">Cancel unlimited plan</button>
                </form>
            @endif
            @if ($cashierSubscription)
                <form class="inline" method="POST" action="{{ route('billing.portal') }}">
                    @csrf
                    <button type="submit" class="button secondary">Manage in Stripe</button>
                </form>
            @endif
        </div>
    </div>
@endsection
