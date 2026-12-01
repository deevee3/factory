@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card">
        <h1>Billing</h1>
        <p class="muted">Products live in this app's own Stripe account:
            <code>second-act-full-plan</code> and <code>second-act-monthly-checkin</code>.
            Stripe is the source of truth; the webhook
            <code>POST {{ $webhookUrl }}</code> keeps <code>second_act_plan_access</code> current.</p>
    </div>

    <div class="card">
        <h2>Plans</h2>
        @foreach ($plans as $key => $plan)
            <div style="margin-bottom: 12px;">
                <strong>{{ $plan['label'] }}</strong>
                <span class="tag">{{ $plan['price'] === 0 ? 'free' : '$'.$plan['price'].' '.$plan['cadence'] }}</span>
                <p class="muted">{{ $plan['summary'] }}</p>
                @if ($key !== 'free')
                    <div class="row">
                        <form method="POST" action="{{ route('billing.subscribe') }}">
                            @csrf
                            <input type="hidden" name="plan" value="{{ $key }}">
                            <button type="submit" class="button">
                                {{ $key === 'full_plan' ? 'Buy the Full Plan ($99)' : 'Start monthly check-in ($29/mo)' }}
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        @endforeach

        @if (!$stripeConfigured)
            <p class="flash error">Stripe is not configured: set <code>STRIPE_KEY</code>,
                <code>STRIPE_SECRET</code>, <code>STRIPE_PRICE_FULL_PLAN</code> and
                <code>STRIPE_PRICE_MONTHLY_CHECKIN</code> in <code>.env</code>. Until then,
                checkout buttons report the missing configuration instead of charging.</p>
        @endif
    </div>

    <div class="card">
        <h2>Current plan status</h2>
        <table>
            <thead><tr><th>Plan</th><th>Status</th><th>Since</th><th>Details</th></tr></thead>
            <tbody>
                @foreach ($access as $row)
                    <tr>
                        <td>{{ config('second_act.plans')[$row->plan_type]['label'] ?? $row->plan_type }}</td>
                        <td>{{ $row->status }}</td>
                        <td>{{ $row->created_at->toDateString() }}</td>
                        <td>{{ $row->expires_at ? 'Access ends '.$row->expires_at->toDateString() : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="row" style="margin-top: 12px;">
            @if ($subscription)
                <form class="inline" method="POST" action="{{ route('billing.portal') }}">
                    @csrf
                    <button type="submit" class="button secondary">Manage subscription</button>
                </form>
                <form class="inline" method="POST" action="{{ route('billing.cancel') }}">
                    @csrf
                    <button type="submit" class="button danger">Cancel monthly check-in</button>
                </form>
            @endif
            <p class="muted">A failed monthly payment keeps features visible for
                {{ $graceDays }} days before locking. A purchased full plan is never locked.</p>
        </div>
    </div>
@endsection
