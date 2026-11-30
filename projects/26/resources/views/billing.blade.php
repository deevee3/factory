@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card">
        <h2>Billing</h2>

        @if ($subscription)
            <p>Plan: <strong>{{ $user->planName() }}</strong> — status: <strong>{{ $subscription->status }}</strong></p>
            @if ($subscription->isActive())
                <p class="muted">Paid features (copy review, build brief, export HTML) are unlocked.</p>
            @elseif ($subscription->status === 'failed')
                <p class="muted">The last payment failed. Try again below.</p>
            @else
                <p class="muted">Cancelled {{ $subscription->cancelled_at?->toDateString() }}. Published pages stay available.</p>
            @endif

            @if ($invoiceUrl)
                <p><a href="{{ $invoiceUrl }}">Invoice {{ $subscription->stripe_payment_id }} in Stripe</a></p>
            @endif

            <div class="row">
                @if ($subscription->isActive())
                    <form class="inline" method="POST" action="{{ route('billing.cancel') }}">
                        @csrf
                        <button type="submit" class="button danger">Cancel plan</button>
                    </form>
                @endif
                @if ($billingConfigured)
                    <form class="inline" method="POST" action="{{ route('billing.portal') }}">
                        @csrf
                        <button type="submit" class="button secondary">Manage billing in Stripe</button>
                    </form>
                @endif
            </div>
        @else
            <p>No plan yet. Free gives you one page. Pick a paid plan to unlock copy review, the build brief, and export.</p>
        @endif

        @if (! $billingConfigured)
            <p class="flag">Billing isn't set up yet.</p>
            <p class="muted">Add real Stripe keys and Price IDs to this app's <code>.env</code> (STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET, STRIPE_PRICE_TEMPLATE, STRIPE_PRICE_BUILD), then point the Stripe webhook at <code>POST /stripe/webhook</code>. Until then, checkout stays off.</p>
        @else
            <table>
                <tr><th>Plan</th><th>Price</th><th></th></tr>
                @foreach ($plans as $plan)
                    <tr>
                        <td>{{ $plan->name }}</td>
                        <td>{{ $plan->price() }} @if ($plan->price_cents > 0) one-time @endif</td>
                        <td>
                            @if ($plan->price_cents > 0)
                                <form class="inline" method="POST" action="{{ route('billing.subscribe') }}">
                                    @csrf
                                    <input type="hidden" name="plan" value="{{ $plan->id }}">
                                    <button type="submit" class="button">Subscribe</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>
@endsection
