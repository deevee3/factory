@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card">
        <h1>Billing</h1>

        @if (! $billingConfigured)
            <p><strong>Billing isn't set up yet.</strong></p>
            <p class="muted">Add SprintLoop's Stripe keys and Price IDs to the app's <code>.env</code> (STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET, STRIPE_PRICE_SPRINT_PASS, STRIPE_PRICE_MEMBERSHIP) and point the webhook at <code>/stripe/webhook</code>. Until then, checkout stays off.</p>
        @endif

        @foreach ($plans as $key => $plan)
            <p><strong>{{ $plan['name'] }}</strong> — {{ $plan['label'] }}. {{ $plan['summary'] }}</p>
            @if ($billingConfigured)
                <form class="inline" method="POST" action="{{ route('billing.subscribe') }}">
                    @csrf
                    <input type="hidden" name="plan" value="{{ $key }}">
                    <button type="submit" class="button">Buy {{ $plan['name'] }}</button>
                </form>
            @endif
        @endforeach

        <p class="muted">Free plan: sprint creation, checklist tracking, artifact submission, and self-check. Paying adds a human review of your artifact and a next-sprint recommendation.</p>
    </div>

    @if ($records->count())
        <div class="card">
            <h2>Your billing status</h2>
            @foreach ($records as $record)
                <p>{{ $record->plan }} — <strong>{{ $record->status }}</strong>
                    @if ($record->current_period_end) · period ends {{ $record->current_period_end->toDateString() }} @endif
                </p>
            @endforeach

            @if ($cashierSubscription)
                <p class="muted">Stripe subscription: {{ $cashierSubscription->stripe_status }}</p>
            @endif

            <div class="row" style="margin-top: 14px;">
                <form method="POST" action="{{ route('billing.portal') }}">
                    @csrf
                    <button type="submit" class="button">Stripe billing portal</button>
                </form>
                @if ($cashierSubscription && ! $cashierSubscription->canceled())
                    <form method="POST" action="{{ route('billing.cancel') }}" onsubmit="return confirm('Cancel the membership at the end of the billing period?');">
                        @csrf
                        <button type="submit" class="button danger">Cancel membership</button>
                    </form>
                @endif
            </div>

            @if ($pastDue)
                <p class="flash error">The last payment failed. Use the Stripe billing portal to retry; review stays off until the payment succeeds.</p>
            @endif
        </div>
    @endif
@endsection
