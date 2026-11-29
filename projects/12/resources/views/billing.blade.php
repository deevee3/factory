@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card">
        <h1>Billing</h1>
        <p class="muted">Team <strong>{{ $team->name }}</strong> is on
            <strong>{{ ucfirst($team->plan) }}</strong> (billing status: {{ $team->billing_status }}).
            {{ $team->isPaid() ? 'Paid features — editable rules, audit CSV export, plan spend limits — are on.' : 'Free plan: 10 spend requests per month, read-only rules, no audit export.' }}</p>
    </div>

    <div class="card">
        <h2>Plans</h2>
        <table>
            <thead><tr><th>Plan</th><th>Price</th><th>Agent spend covered</th></tr></thead>
            <tbody>
                <tr><td>Free</td><td class="number">$0</td><td class="number">10 requests/mo</td></tr>
                @foreach ($plans as $key => $plan)
                    <tr>
                        <td>{{ $plan['name'] }}</td>
                        <td class="number">{{ $plan['price'] }}</td>
                        <td class="number">${{ number_format($plan['monthly_limit']) }}/mo</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($billingConfigured)
            <form method="POST" action="{{ route('billing.subscribe') }}" class="row" style="margin-top: 14px;">
                @csrf
                <label for="plan">Upgrade plan
                    <select id="plan" name="plan">
                        @foreach ($plans as $key => $plan)
                            <option value="{{ $key }}">{{ $plan['name'] }} — {{ $plan['price'] }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="button">Upgrade</button>
            </form>

            <div class="row" style="margin-top: 12px;">
                <form class="inline" method="POST" action="{{ route('billing.portal') }}">
                    @csrf
                    <button type="submit" class="button secondary">Update payment method</button>
                </form>
                <form class="inline" method="POST" action="{{ route('billing.cancel') }}">
                    @csrf
                    <button type="submit" class="button danger">Cancel subscription</button>
                </form>
            </div>
        @else
            <p class="flash error">Billing isn't set up yet: set STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET
                and the plan Price IDs (STRIPE_PRICE_STARTER / STRIPE_PRICE_GROWTH / STRIPE_PRICE_ENTERPRISE)
                in .env. Checkout stays off until then instead of failing.</p>
        @endif
    </div>

    <div class="card">
        <h2>Subscription &amp; invoices</h2>
        @if ($subscription)
            <p class="mono">Subscription {{ $subscription->stripe_id }} — {{ $subscription->stripe_status }}</p>
        @else
            <p class="muted">No active Stripe subscription on this account.</p>
        @endif

        @if (! empty($invoices))
            <table>
                <thead><tr><th>Invoice</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
                <tbody>
                    @foreach ($invoices as $invoice)
                        <tr>
                            <td class="mono">{{ $invoice->id }}</td>
                            <td class="number">${{ number_format($invoice->total() / 100, 2) }}</td>
                            <td>{{ $invoice->status }}</td>
                            <td class="mono">{{ $invoice->created_at?->toDateString() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="muted">No invoices yet.</p>
        @endif
    </div>
@endsection
