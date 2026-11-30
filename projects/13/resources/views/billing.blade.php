@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card">
        <h1>Billing</h1>
        <p class="muted">Two one-time purchases. No subscription, no recurring charge.</p>

        @if (! $billingConfigured)
            <div class="flash error">
                Stripe is not configured for this app yet. Set STRIPE_KEY, STRIPE_SECRET,
                STRIPE_PRICE_EXIT_PLAN and STRIPE_PRICE_REVIEW in .env (per-app Stripe products,
                created in the shared Stripe account). Until then, Buy opens the billing page with
                this message instead of charging anyone.
            </div>
        @endif

        <table>
            <thead>
                <tr><th>Plan</th><th>Price</th><th>What you get</th><th></th></tr>
            </thead>
            <tbody>
                @foreach ($plans as $key => $plan)
                    <tr>
                        <td class="mono">{{ $plan['label'] }}</td>
                        <td class="number">${{{ number_format($plan['amount'], 2) }}</td>
                        <td>{{ $key === 'exit_plan' ? 'Full exit plan, export, artifact submission' : 'One-hour review of your artifact by a person' }}</td>
                        <td>
                            <form method="POST" action="{{ route('billing.buy') }}">
                                @csrf
                                <input type="hidden" name="plan" value="{{ $key }}">
                                <button type="submit" class="button">Buy</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Orders</h2>
        <table>
            <thead>
                <tr><th>Plan</th><th>Amount</th><th>Status</th><th>Stripe order</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td class="mono">{{ $order->plan }}</td>
                        <td class="number">${{ number_format($order->amount, 2) }}</td>
                        <td><span class="badge {{ $order->status }}">{{ $order->status }}</span></td>
                        <td class="mono">{{ $order->stripe_order_id ?? '—' }}</td>
                        <td>
                            @if ($order->status !== 'paid')
                                <form method="POST" action="{{ route('billing.retry', $order) }}">
                                    @csrf
                                    <button type="submit" class="button secondary">Retry</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="muted">No orders yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Unlock status</h2>
        <p>
            Exit plan: <span class="badge {{ $user->hasPaidPlan('exit_plan') ? 'unlocked' : 'draft' }}">
                {{ $user->hasPaidPlan('exit_plan') ? 'unlocked' : 'draft' }}
            </span>
        </p>
        <p>
            Review: <span class="badge {{ $user->hasPaidPlan('review') ? 'paid' : 'draft' }}">
                {{ $user->hasPaidPlan('review') ? 'paid' : 'not paid' }}
            </span>
        </p>
        <p class="muted">
            Stripe posts its events to <span class="mono">POST /stripe/webhook</span> (Laravel Cashier handles
            it); the app listens for completed, failed, and refunded payments to flip these statuses.
        </p>
    </div>
@endsection
