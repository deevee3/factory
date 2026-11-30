@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <h1>Billing</h1>
    <p class="muted">One-time Stripe charges. There is no subscription here to renew.</p>

    @if (! $stripeConfigured)
        <div class="card">
            <p><strong>Billing isn't set up yet.</strong> OwnPack needs this app's Stripe keys and
                Price IDs in .env before checkout can run. Until then, buy buttons say so instead of failing.</p>
        </div>
    @endif

    <div class="card">
        <h2>Orders</h2>
        @if ($orders->isEmpty())
            <p class="muted">No Stripe orders recorded for this account yet.</p>
        @else
            <table>
                <tr><th>Product</th><th>Amount</th><th>Status</th><th>Stripe reference</th><th>License access</th><th></th></tr>
                @foreach ($orders as $order)
                    <tr>
                        <td>{{ $order->product->name }}</td>
                        <td>{{ number_format($order->amount_cents / 100, 2) }}</td>
                        <td><span class="badge {{ $order->status }}">{{ $order->status }}</span></td>
                        <td class="muted">{{ $order->stripe_payment_intent_id ?: '—' }}</td>
                        <td>
                            @foreach ($licenses as $license)
                                @if ($license->product_id === $order->product_id)
                                    <span class="badge {{ $license->status }}">{{ $license->status }}</span>
                                @endif
                            @endforeach
                        </td>
                        <td>
                            @if ($order->status === 'paid')
                                <form class="inline" method="POST" action="{{ route('billing.refund') }}">
                                    @csrf
                                    <input type="hidden" name="order_id" value="{{ $order->id }}">
                                    <button type="submit" class="button danger">Request refund</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Pilot sign-ups</h2>
        @if ($pilotSignups->isEmpty())
            <p class="muted">No pilot sign-ups recorded.</p>
        @else
            <table>
                <tr><th>Buyer</th><th>Email</th><th>Amount</th><th>Status</th><th>Date</th></tr>
                @foreach ($pilotSignups as $signup)
                    <tr>
                        <td>{{ $signup->buyer_name }}</td>
                        <td>{{ $signup->buyer_email }}</td>
                        <td>{{ number_format($signup->amount_cents / 100, 2) }}</td>
                        <td><span class="badge {{ $signup->status }}">{{ $signup->status }}</span></td>
                        <td>{{ $signup->created_at->format('Y-m-d') }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>

    <div class="card">
        <p class="label">{{ $trustLabel }}</p>
        <p class="muted">A refund revokes the license and removes download access; a failed charge leaves no license, and you can try again.</p>
    </div>
@endsection
