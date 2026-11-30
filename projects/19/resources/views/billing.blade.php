@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card">
        <h2>Billing</h2>

        @if (! $billingConfigured)
            <p><strong>Stripe is not configured for this app yet.</strong></p>
            <p class="muted">Put <code>STRIPE_SECRET</code>, <code>STRIPE_PRODUCT_STANDARD</code>, <code>STRIPE_PRICE_STANDARD</code>, <code>STRIPE_PRODUCT_PREMIUM</code>, <code>STRIPE_PRICE_PREMIUM</code> and <code>STRIPE_WEBHOOK_SECRET</code> in <code>projects/19/.env</code>, then create the webhook endpoint <code>https://&lt;your-domain&gt;/stripe/webhook</code> in Stripe. Until then, payment stays off and no deliverable can be marked paid, so no human sign-off happens.</p>
        @elseif ($subscription)
            <p>Status: <strong>{{ $subscription->stripe_status }}</strong></p>
            <p class="muted">Standard and Premium are separate Stripe Products, each with its own Price (and the app's webhook endpoint records every event in <code>hookline_webhook_events</code>).</p>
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
            <p>No subscription yet. Pay for a deliverable review to start.</p>
            <div class="row" style="margin-top: 16px;">
                @foreach ($plans as $plan => $details)
                    <form method="POST" action="{{ route('billing.subscribe') }}">
                        @csrf
                        <input type="hidden" name="price" value="{{ $plan }}">
                        <button type="submit" class="button">{{ $details['label'] }} — ${{ number_format($details['amount'] / 100, 0) }}</button>
                    </form>
                @endforeach
            </div>
            <p class="muted">Checkout runs through Stripe. Prices come from this app's Stripe Product/Price IDs.</p>
        @endif
    </div>

    <div class="card">
        <h2>Deliverables waiting for payment</h2>
        @if ($deliverables->isEmpty())
            <p class="muted">No deliverables yet. <a href="{{ route('deliverables.create') }}">Submit one</a>.</p>
        @else
            <table>
                <thead><tr><th>Deliverable</th><th>Payment</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($deliverables as $deliverable)
                        <tr>
                            <td><a href="{{ route('deliverables.show', $deliverable) }}">{{ $deliverable->title }}</a></td>
                            <td><span class="badge {{ $deliverable->paid_status }}">{{ $deliverable->paid_status }}</span></td>
                            <td>{{ $deliverable->status }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        <p><a href="{{ route('payments.history') }}">Payment history</a></p>
    </div>
@endsection
