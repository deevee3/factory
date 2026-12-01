@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <h1>Billing — {{ $team->name }}</h1>
    <p class="muted">Stripe is the billing provider. Cashier handles
        <span class="mono">POST /stripe/webhook</span>, and this app listens to that event to turn the paid
        features on and off for the team.</p>

    <div class="card">
        <h2>Current plan</h2>
        <p>
            <span class="pill {{ $team->isPaid() ? 'paid' : 'free' }}">
                {{ $team->isPaid() ? 'Team pilot ($99/mo)' : 'Free demo' }}
            </span>
        </p>
        @if ($subscription)
            <p class="muted">Stripe subscription <span class="mono">{{ $subscription->stripe_id }}</span>
                — {{ $subscription->period_end ? 'renews ' . $subscription->period_end->format('Y-m-d') : 'ended' }}</p>
        @endif

        <div class="row" style="margin-top: 14px;">
            <form class="inline" method="POST" action="{{ route('billing.subscribe') }}">
                @csrf
                <button type="submit" class="button">Start Team pilot — $99/mo</button>
            </form>
            @if ($subscription)
                <form class="inline" method="POST" action="{{ route('billing.portal') }}">
                    @csrf
                    <button type="submit" class="button secondary">Stripe billing portal</button>
                </form>
                <form class="inline" method="POST" action="{{ route('billing.cancel') }}">
                    @csrf
                    <button type="submit" class="button danger"
                            onclick="return confirm('Cancel the Team pilot subscription?')">Cancel subscription</button>
                </form>
            @endif
        </div>

        @if (! $billingConfigured)
            <p class="flash error">Billing is not configured yet. Set
                <span class="mono">STRIPE_SECRET</span> and
                <span class="mono">STRIPE_PRICE_PILOT</span> in <span class="mono">.env</span>
                (the price id of the $99/mo Team pilot product) to enable checkout.</p>
        @elseif ($pilotPriceId === '' || str_contains($pilotPriceId, 'your_'))
            <p class="flash error">The Team pilot price is not set. Create the $99/mo product in Stripe and put
                its Price ID in <span class="mono">STRIPE_PRICE_PILOT</span>.</p>
        @endif
    </div>

    <div class="card">
        <h2>What is included</h2>
        <table>
            <thead>
                <tr>
                    <th>Free demo</th>
                    <th>Team pilot — $99/mo</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Action timeline, execute, undo, audit trail</td>
                    <td>Webhook action intake, audit trail CSV export, team rule overrides, team members, billing history</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Billing history</h2>
        <table>
            <thead>
                <tr>
                    <th>Plan</th>
                    <th>Status</th>
                    <th>Started</th>
                    <th>Stripe price</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($billingPlans as $plan)
                    <tr>
                        <td>{{ $plan->plan_name }}</td>
                        <td class="mono">{{ $plan->status }}</td>
                        <td class="mono">{{ $plan->started_at ? $plan->started_at->format('Y-m-d') : '—' }}</td>
                        <td class="mono">{{ $plan->stripe_price_id ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted">No billing records yet for this team.</td></tr>
                @endforelse
            </tbody>
        </table>
        <p class="muted">If the subscription expires or the payment fails, the team moves back to the free demo
            plan and the audit history stays available.</p>
    </div>
@endsection
