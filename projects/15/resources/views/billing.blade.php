@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card">
        <h1>Billing</h1>
        <p class="muted">
            Plan: <strong>{{ $profile?->plan ?? 'free' }}</strong> ·
            {{ config('theme.name') }} has its own Stripe products and prices; sign-in stays on Albert Pass.
        </p>

        @if ($subscription)
            <p>
                Stripe subscription <span class="mono">{{ $subscription->stripe_id }}</span>
                is <span class="badge {{ $subscription->stripe_status }}">{{ $subscription->stripe_status }}</span>
                @if ($subscription->ends_at)
                    · ends {{ $subscription->ends_at->format('M j, Y') }}
                @endif
            </p>
        @else
            <p class="muted">No Stripe subscription on this account yet.</p>
        @endif

        <div class="row" style="margin-top: 14px;">
            @if (! $subscription || $subscription->stripe_status !== 'active')
                <form method="POST" action="{{ route('billing.subscribe') }}">
                    @csrf
                    <input type="hidden" name="plan" value="pro">
                    <button type="submit" class="button">Upgrade to Pro — $20/mo</button>
                </form>
            @endif

            @if ($subscription)
                <form method="POST" action="{{ route('billing.portal') }}">
                    @csrf
                    <button type="submit" class="button secondary">Manage payment methods</button>
                </form>
                <form method="POST" action="{{ route('billing.cancel') }}">
                    @csrf
                    <button type="submit" class="button danger">Cancel subscription</button>
                </form>
            @endif
        </div>

        @if (! $billingConfigured)
            <div class="flash error">
                Billing is not configured in this environment. Set STRIPE_KEY, STRIPE_SECRET,
                STRIPE_WEBHOOK_SECRET and STRIPE_PRICE_PRO in .env, then checkout will work.
                POST /stripe/webhook is registered by Cashier and updates the plan
                (afterthought_billing_subscriptions).
            </div>
        @endif
    </div>

    <div class="card">
        <h2>Payment history</h2>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Subscription</th>
                    <th>Status</th>
                    <th>Plan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($history as $item)
                    <tr>
                        <td class="mono">{{ $item->created_at->format('M j, Y') }}</td>
                        <td class="mono">{{ $item->stripe_id }}</td>
                        <td><span class="badge {{ $item->stripe_status }}">{{ $item->stripe_status }}</span></td>
                        <td>{{ $item->plan ?? 'pro' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if ($history->count() === 0)
            <p class="muted">
                No payments recorded. The Stripe webhook writes each subscription change into
                afterthought_billing_subscriptions (last seen:
                {{ $record->status }} · {{ $record->plan }} ·
                {{ $record->current_period_end ? $record->current_period_end->format('M j, Y') : 'no period yet' }}).
            </p>
        @endif
    </div>
@endsection
