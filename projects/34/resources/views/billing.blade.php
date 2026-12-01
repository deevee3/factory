@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card">
        <h1>Plans</h1>
        <table>
            <thead>
                <tr><th>Plan</th><th>Price</th><th>What it unlocks</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td>Free</td>
                    <td class="number">$0</td>
                    <td>Sample items, {{ \App\Models\User::FREE_ITEM_LIMIT }} saved items, {{ \App\Models\User::FREE_PLAN_LIMIT }} swap plan, {{ \App\Models\User::FREE_LOG_LIMIT }} feeling logs.</td>
                </tr>
                <tr>
                    <td>Pilot</td>
                    <td class="number">$9/mo</td>
                    <td>Full item database, unlimited saves, weekly swap plans, full tracker history, and CSV export.</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Current status</h2>
        <p class="meta">
            <span>Plan: <span class="number">{{ $user->isPaid() ? 'Pilot' : 'Free' }}</span></span>
            @if ($subscription)
                <span>Stripe: {{ $subscription->stripe_status }}</span>
            @endif
        </p>

        @if ($appSubscriptions->isEmpty())
            <p class="muted">No subscription record yet.</p>
        @else
            <table>
                <thead>
                    <tr><th>Plan</th><th>Status</th><th>Price</th><th>Started</th><th>Ended</th></tr>
                </thead>
                <tbody>
                    @foreach ($appSubscriptions as $subscription)
                        <tr>
                            <td>{{ ucfirst($subscription->plan) }}</td>
                            <td>{{ $subscription->status }}</td>
                            <td class="number">{{ $subscription->priceLabel() }}</td>
                            <td>{{ $subscription->started_at ? $subscription->started_at->toDateString() : '—' }}</td>
                            <td>{{ $subscription->ended_at ? $subscription->ended_at->toDateString() : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @if ($billingConfigured)
            <div class="row" style="margin-top: 14px;">
                @if (! $user->isPaid())
                    <form method="POST" action="{{ route('billing.subscribe') }}">
                        @csrf
                        <button type="submit" class="button">Upgrade to Pilot ($9/mo)</button>
                    </form>
                @else
                    <form class="inline" method="POST" action="{{ route('billing.portal') }}">
                        @csrf
                        <button type="submit" class="button secondary">Manage in Stripe</button>
                    </form>
                    <form class="inline" method="POST" action="{{ route('billing.cancel') }}">
                        @csrf
                        <button type="submit" class="button danger">Cancel subscription</button>
                    </form>
                @endif
            </div>
        @else
            <p class="note">
                Billing isn't set up yet. Put real Stripe keys and the Pilot Price ID in
                <code>.env</code> (<code>STRIPE_KEY</code>, <code>STRIPE_SECRET</code>,
                <code>STRIPE_WEBHOOK_SECRET</code>, <code>STRIPE_PRICE_PILOT</code>) and
                upgrade here. Checkout stays off until then, so nothing is charged.
            </p>
        @endif
    </div>
@endsection
