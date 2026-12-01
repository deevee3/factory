@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <h1>Billing</h1>
    <p class="muted">Plan: <span class="badge paid">{{ $plan }}</span>
        — {{ config('theme.name') }} sells one-time purchases, not recurring subscriptions.</p>

    @if (! $configured)
        <div class="flash error">
            Stripe is not configured. Set <span class="mono">STRIPE_KEY</span>,
            <span class="mono">STRIPE_SECRET</span>, <span class="mono">STRIPE_WEBHOOK_SECRET</span>,
            <span class="mono">STRIPE_PRICE_TEMPLATE_PACK</span> and
            <span class="mono">STRIPE_PRICE_RATE_REVIEW</span> in .env before purchases can go through.
        </div>
    @endif

    <div class="card">
        <h2>Plans</h2>
        <table>
            <thead>
                <tr>
                    <th>Plan</th>
                    <th>Price</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Free</td>
                    <td class="number">$0</td>
                    <td class="muted">Calculator and tool registry, no saved history.</td>
                </tr>
                @foreach ($plans as $key => $plan)
                    <tr>
                        <td>{{ $plan['label'] }}</td>
                        <td class="number">${{ $plan['amount'] }}</td>
                        <td>
                            <form method="POST" action="{{ route('billing.buy') }}">
                                @csrf
                                <input type="hidden" name="product" value="{{ $key }}">
                                <button type="submit" class="button" @if (! $configured) disabled @endif>Buy</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($failedOrders->count())
        <div class="flash error">
            Stripe could not process the charge. Nothing was delivered and no access was granted.
            @foreach ($failedOrders as $failed)
                <div class="mono">Order #{{ $failed->id }} ({{ $failed->product }}) — status: {{ $failed->status }}</div>
            @endforeach
        </div>
    @endif

    <div class="card">
        <h2>Order history</h2>
        @if ($orders->count())
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Product</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Placed</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <td class="number">{{ $order->id }}</td>
                            <td>{{ $order->product }}</td>
                            <td class="number">${{ number_format($order->amount, 2) }}</td>
                            <td><span class="badge {{ $order->status }}">{{ $order->status }}</span></td>
                            <td class="mono">{{ $order->created_at->format('Y-m-d H:i') }}</td>
                            <td>
                                @if ($order->product === 'rate_review' && in_array($order->status, ['pending', 'paid'], true))
                                    <form class="inline" method="POST" action="{{ route('billing.orders.cancel', $order->id) }}">
                                        @csrf
                                        <button type="submit" class="button danger">Cancel booking</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="muted">No orders yet. Buy the template pack or book a rate review above.</p>
        @endif
    </div>
@endsection
