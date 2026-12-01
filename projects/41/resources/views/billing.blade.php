@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card">
        <h2>Billing</h2>

        @if ($user->isPaid())
            <p><strong>The {{ config('factory.ownership_plan.name') }} is unlocked.</strong></p>
            <p class="muted">Full checklist, monthly progress review, and paid dashboard badges are live on this account.</p>
        @else
            <p><strong>Free tracker is active.</strong> Add expenses, see the estimate, and save a plan.</p>
        @endif
    </div>

    <div class="card">
        <h2>Plans</h2>
        <table>
            <thead>
                <tr>
                    <th>Plan</th>
                    <th>Price</th>
                    <th>What you get</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Free</td>
                    <td class="number">$0</td>
                    <td>Expense tracker, ownership estimate, saved plan, next action.</td>
                </tr>
                <tr>
                    <td>{{ config('factory.ownership_plan.name') }}</td>
                    <td class="number">${{ number_format($planAmountCents / 100, 0) }}</td>
                    <td>Full 12-month checklist, monthly progress review, paid dashboard badges. One-time.</td>
                </tr>
            </tbody>
        </table>

        @if (! $billingConfigured)
            <p><strong>Billing is not set up yet.</strong></p>
            <p class="muted">
                Add this app's own Stripe keys to <code>.env</code> (<code>STRIPE_KEY</code>,
                <code>STRIPE_SECRET</code>, <code>STRIPE_WEBHOOK_SECRET</code>,
                <code>STRIPE_PRICE_OWNERSHIP_PLAN</code>) and point the webhook at
                <code>{{ config('app.url') }}/stripe/webhook</code>. Until then checkout stays off, and the free
                tracker keeps working.
            </p>
        @elseif ($user->isPaid())
            <p class="muted">Nothing to pay again — the Ownership Plan is one-time.
                @if ($subscription)
                    <form class="inline" method="POST" action="{{ route('billing.portal') }}">
                        @csrf
                        <button type="submit" class="button secondary">Manage billing</button>
                    </form>
                @endif
            </p>
        @else
            <div class="row" style="margin-top: 16px;">
                <form method="POST" action="{{ route('billing.pay') }}">
                    @csrf
                    <button type="submit" class="button">Checkout — ${{ number_format($planAmountCents / 100, 0) }} Ownership Plan</button>
                </form>
                @if ($subscription)
                    <form method="POST" action="{{ route('billing.portal') }}">
                        @csrf
                        <button type="submit" class="button secondary">Manage billing</button>
                    </form>
                @endif
            </div>
            <p class="muted">Retry checkout if a payment failed — a failed payment is not charged, the free
                features stay available, and you can start again from here.</p>
        @endif
    </div>
@endsection
