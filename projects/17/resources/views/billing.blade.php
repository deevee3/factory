@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card">
        <h2>Billing</h2>
        <p>
            Current plan: <span class="badge plan">{{ ucfirst($plan) }}</span>
            @if ($subscription && $subscription->active())
                <span class="muted">Next billing date: {{ $subscription->next_payment()?->toDateString() }}</span>
            @elseif ($subscription && $subscription->ends_at)
                <span class="muted">Access runs until {{ $subscription->ends_at->toDateString() }}</span>
            @endif
        </p>
        @unless ($billingConfigured)
            <p class="muted">
                Stripe is not configured for this app yet — set STRIPE_SECRET, the Stripe Publishable key,
                STRIPE_PRICE_PILOT and STRIPE_PRICE_TEAM in .env (see .env.example). Sign-in still works,
                and the Free plan still runs one audit.
            </p>
        @endunless
    </div>

    <div class="card">
        <h2>Plans</h2>
        <table>
            <tr><th>Plan</th><th>Includes</th><th>Price</th><th></th></tr>
            @foreach ($plans as $key => $planConfig)
                <tr>
                    <td>{{ $planConfig['name'] }}</td>
                    <td class="muted">{{ implode(', ', $planConfig['unlocks']) }}</td>
                    <td>{{ $planConfig['amount'] ? '$'. number_format((float) $planConfig['amount'], 2) . ($planConfig['interval'] ? ' / '. $planConfig['interval'] : ' one-time') : 'Free' }}</td>
                    <td>
                        @if ($key === $plan)
                            <span class="badge plan">Current</span>
                        @elseif ($key !== 'free')
                            <form class="inline" method="POST" action="{{ route('billing.subscribe') }}">
                                @csrf
                                <input type="hidden" name="plan" value="{{ $key }}">
                                <button type="submit" class="button">Choose {{ $planConfig['name'] }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </table>
    </div>

    <div class="card">
        <h2>Manage the subscription</h2>
        <div class="row">
            @if ($subscription)
                <form class="inline" method="POST" action="{{ route('billing.portal') }}">
                    @csrf
                    <button type="submit" class="button secondary">Stripe billing portal</button>
                </form>
                @if ($subscription->active())
                    <form class="inline" method="POST" action="{{ route('billing.cancel') }}">
                        @csrf
                        <button type="submit" class="button danger">Cancel at end of billing period</button>
                    </form>
                @endif
            @endif
        </div>

        @if ($invoices)
            <h2 style="margin-top: 14px;">Receipts</h2>
            <table>
                <tr><th>Invoice</th><th>Amount</th><th>Date</th><th></th></tr>
                @foreach ($invoices as $invoice)
                    <tr>
                        <td>{{ $invoice['number'] }}</td>
                        <td>${{ number_format($invoice['amount'], 2) }}</td>
                        <td class="muted">{{ $invoice['date'] }}</td>
                        <td>@if ($invoice['pdf'])<a href="{{ $invoice['pdf'] }}">PDF</a>@endif</td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>
@endsection
