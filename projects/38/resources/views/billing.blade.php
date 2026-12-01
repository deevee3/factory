@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card">
        <h2>Plan</h2>
        <p class="muted">
            Current plan: <strong>{{ ucfirst($user->plan) }}</strong>
            @if ($subscription)
                · Stripe subscription status: {{ $subscription->stripe_status }}
            @endif
        </p>

        @if ($pastDue)
            <p class="flash error">
                Your last payment failed. Paid pages stay locked until Stripe confirms a
                successful payment — use the billing portal to update the payment method.
            </p>
        @endif

        <div class="row" style="margin-top: 12px;">
            @if ($subscription && $subscription->stripe_status === 'active')
                <form class="inline" method="POST" action="{{ route('billing.portal') }}">
                    @csrf
                    <button type="submit" class="button secondary">Manage in Stripe portal</button>
                </form>
                <form class="inline" method="POST" action="{{ route('billing.cancel') }}">
                    @csrf
                    <button type="submit" class="button danger">Cancel subscription</button>
                </form>
            @else
                <form method="POST" action="{{ route('billing.subscribe') }}" class="row">
                    @csrf
                    <input type="hidden" name="plan" value="recovery">
                    <button type="submit" class="button" {{ $billingConfigured ? '' : 'disabled' }}>
                        Subscribe — Hangover Recovery $9/mo
                    </button>
                </form>
            @endif

            @if ($user->plan !== 'pilot')
                <form method="POST" action="{{ route('billing.pilot') }}">
                    @csrf
                    <button type="submit" class="button cool" {{ $billingConfigured ? '' : 'disabled' }}>
                        Gamblers Anonymous pilot — $250 one-time
                    </button>
                </form>
            @endif
        </div>

        @unless ($billingConfigured)
            <p class="muted">
                Stripe keys for this app are still placeholders, so checkout is disabled.
                Set <code>STRIPE_KEY</code>, <code>STRIPE_SECRET</code>,
                <code>STRIPE_WEBHOOK_SECRET</code>, <code>STRIPE_PRICE_RECOVERY</code> and
                <code>STRIPE_PRICE_PILOT</code> in <code>.env</code>. Cashier handles
                <code>POST /stripe/webhook</code>, and the app's own listener records every
                event in <code>hangover_billing_events</code>.
            </p>
        @endunless
    </div>

    <div class="card">
        <h2>Plans</h2>
        <table>
            <thead>
                <tr><th>Plan</th><th>Price</th></tr>
            </thead>
            <tbody>
                @foreach ($plans as $key => $plan)
                    <tr>
                        <td>{{ $plan['name'] }}</td>
                        <td class="money">{{ $plan['price'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="muted">
            Subscription access comes from Stripe's webhook. Cancelling keeps your logs and
            the current recommendation, but locks the logbook, due list, and weekly review.
        </p>
    </div>

    <div class="card">
        <h2>Payment history</h2>
        @if ($events->isEmpty())
            <p class="muted">No billing events recorded yet.</p>
        @else
            <table>
                <thead>
                    <tr><th>Event</th><th>Amount</th><th>Status</th><th>Recorded</th></tr>
                </thead>
                <tbody>
                    @foreach ($events as $event)
                        <tr>
                            <td>{{ $event->stripe_event_type }}</td>
                            <td class="money">{{ $event->amount === null ? '—' : '$'.number_format($event->amount, 2) }}</td>
                            <td>{{ $event->status }}</td>
                            <td>{{ $event->created_at->format('Y-m-d H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
