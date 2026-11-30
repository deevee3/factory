@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card">
        <h1>Billing</h1>
        <p>
            <span class="badge">{{ $user->credits }} call credit{{ $user->credits === 1 ? '' : 's' }}</span>
            <span class="badge accent">plan: {{ $user->plan_status }}</span>
        </p>

        @if (! $billingConfigured)
            <p><strong>Billing isn't set up yet.</strong></p>
            <p class="muted">Add real Stripe keys and Price IDs to the app's <code>.env</code>
                (STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET, STRIPE_PRICE_PAY_PER_CALL,
                STRIPE_PRICE_MONTHLY), then point the Stripe webhook at
                <span class="mono">/stripe/webhook</span>. Until then, checkout stays off.</p>
        @endif
    </div>

    <div class="card">
        <h2>Plans</h2>
        @foreach ($plans as $key => $plan)
            <h3>{{ $plan['name'] }} — {{ $plan['price'] }}</h3>
            <p class="muted">{{ $plan['description'] }}</p>
            <form method="POST" action="{{ route('billing.subscribe') }}">
                @csrf
                <input type="hidden" name="plan" value="{{ $key }}">
                @if ($key === 'pay_per_call' && $draftTasks->count())
                    <label for="task_id">Task to queue right away</label>
                    <select id="task_id" name="task_id">
                        @foreach ($draftTasks as $task)
                            <option value="{{ $task->id }}">{{ $task->title }} (#{{ $task->id }})</option>
                        @endforeach
                    </select>
                @endif
                <div class="row" style="margin-top: 8px;">
                    <button type="submit" class="button">
                        {{ $key === 'monthly' ? 'Subscribe' : 'Pay for one call' }}
                    </button>
                </div>
            </form>
        @endforeach
    </div>

    <div class="card">
        <h2>Subscription</h2>
        @if ($subscription)
            <p>Status: <strong>{{ $subscription->stripe_status }}</strong></p>
            @if ($subscription->canceled())
                <p class="muted">Cancelled — access continues until {{ $subscription->ends_at?->toDateString() }}.
                    Renew by subscribing again above.</p>
            @else
                <p class="muted">Active — 3 credits per month, renews automatically.</p>
            @endif

            <div class="row" style="margin-top: 12px;">
                <form class="inline" method="POST" action="{{ route('billing.portal') }}">
                    @csrf
                    <button type="submit" class="button">Stripe billing portal</button>
                </form>
                @if (! $subscription->canceled())
                    <form class="inline" method="POST" action="{{ route('billing.cancel') }}"
                          onsubmit="return confirm('Cancel at the end of the billing period?');">
                        @csrf
                        <button type="submit" class="button danger">Cancel subscription</button>
                    </form>
                @endif
            </div>
        @else
            <p class="muted">No Stripe subscription on this account yet.</p>
        @endif
    </div>

    <div class="card">
        <h2>Invoices and credits</h2>
        @if ($payments->isEmpty())
            <p class="muted">No Stripe payments recorded for this account yet.</p>
        @else
            <table>
                <thead>
                    <tr><th>Stripe ID</th><th>Plan</th><th>Amount</th><th>Status</th><th>Credits</th><th>Date</th></tr>
                </thead>
                <tbody>
                    @foreach ($payments as $payment)
                        <tr>
                            <td class="mono">{{ $payment->stripe_payment_id }}</td>
                            <td>{{ $payment->plan }}</td>
                            <td class="mono">${{ number_format($payment->amount / 100, 2) }}</td>
                            <td><span class="badge {{ $payment->status === 'completed' ? 'success' : '' }}">{{ $payment->status }}</span></td>
                            <td class="mono">{{ $payment->credits_granted }}</td>
                            <td class="mono">{{ $payment->created_at->toDateString() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if ($payments->where('status', 'failed')->count())
                <p class="muted">A payment failed: no credits were granted and no task was assigned.
                    Retry with the plan buttons above.</p>
            @endif
        @endif
    </div>
@endsection
