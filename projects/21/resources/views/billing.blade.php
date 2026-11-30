@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card">
        <h2>Plans</h2>
        @foreach ($plans as $key => $label)
            <p><strong>{{ $label }}</strong></p>
        @endforeach

        @if (! $billingConfigured)
            <p><strong>Billing isn't set up yet.</strong></p>
            <p class="muted">Add real Stripe keys and the Pro Collector Price ID to the app's <code>.env</code> (STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET, STRIPE_PRICE_PRO_COLLECTOR) and point the Stripe webhook at <code>/stripe/webhook</code>. Until then checkout stays off rather than failing.</p>
        @endif
    </div>

    <div class="card">
        <h2>Your membership</h2>
        <p>Plan: {{ $membership?->planLabel() ?? 'Free' }} · status {{ $membership?->status ?? 'free' }}</p>

        @if ($subscription)
            <p class="muted">Stripe says: {{ $subscription->stripe_status }}{{ $subscription->ends_at ? ' (ends '.$subscription->ends_at->toDateString().')' : '' }}</p>
        @endif

        <div class="row" style="margin-top: 16px;">
            @if ($billingConfigured)
                @if (! $subscription || $subscription->canceled())
                    <form method="POST" action="{{ route('billing.subscribe') }}">
                        @csrf
                        <input type="hidden" name="plan" value="pro_collector">
                        <button type="submit" class="button">Become a Pro Collector — $150/month</button>
                    </form>
                @endif

                <form method="POST" action="{{ route('billing.portal') }}">
                    @csrf
                    <button type="submit" class="button secondary">Manage membership</button>
                </form>

                @if ($subscription && ! $subscription->canceled())
                    <form method="POST" action="{{ route('billing.cancel') }}" onsubmit="return confirm('Cancel at the end of the billing period?');">
                        @csrf
                        <button type="submit" class="button danger">Cancel membership</button>
                    </form>
                @endif
            @endif
        </div>
    </div>

    <div class="card">
        <h2>Purchase history</h2>
        @if ($orders->isEmpty())
            <p class="muted">No artifact purchases yet.</p>
        @else
            <table>
                <thead><tr><th>Artifact</th><th>Amount</th><th>Stripe status</th><th>Date</th><th></th></tr></thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <td><a href="{{ route('orders.show', $order) }}">{{ $order->artifact?->title ?? 'withdrawn artifact' }}</a></td>
                            <td>{{ $order->amountDollars() }}</td>
                            <td>{{ $order->status }}</td>
                            <td>{{ $order->created_at->toDateString() }}</td>
                            <td>
                                @if ($order->status === 'failed' && $billingConfigured && $order->artifact)
                                    <form class="inline" method="POST" action="{{ route('orders.retry', $order) }}">
                                        @csrf
                                        <button type="submit" class="button secondary">Retry</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
