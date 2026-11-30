@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card">
        <h2>Subscription</h2>
        <p>Status: <strong>{{ $billingConfigured ? $planLabel : 'not set up' }}</strong></p>
        <p class="muted">Business Featured Listing — $25/mo, featured for one week. Cincinnati 30-Action Pack — $5 one-time.</p>

        @if (! $billingConfigured)
            <p class="muted">Billing isn't set up yet: the Stripe keys in .env are placeholders. Add this app's Stripe secret key and its two price IDs, then the buttons below work.</p>
        @else
            <div class="row" style="margin-top: 12px;">
                <form class="inline" method="POST" action="{{ route('billing.subscribe') }}">
                    @csrf
                    <button type="submit" class="button">Subscribe as a business</button>
                </form>

                @if ($subscription && $subscription->active())
                    <form class="inline" method="POST" action="{{ route('billing.portal') }}">
                        @csrf
                        <button type="submit" class="button secondary">Manage subscription</button>
                    </form>
                    <form class="inline" method="POST" action="{{ route('billing.cancel') }}">
                        @csrf
                        <button type="submit" class="button danger">Cancel</button>
                    </form>
                @elseif ($planLabel === 'failed')
                    <form class="inline" method="POST" action="{{ route('billing.subscribe') }}">
                        @csrf
                        <button type="submit" class="button">Retry payment</button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    <div class="card">
        <h2>Cincinnati 30-action pack</h2>
        <p class="muted">
            {{ $user->promo_unlocked ? 'Already unlocked by a promo code.' : 'Buy the pack for $5, or redeem a code in Settings.' }}
        </p>
        @if (! $user->promo_unlocked)
            <form method="POST" action="{{ route('billing.pack') }}">
                @csrf
                <button type="submit" class="button secondary">Buy the pack ($5)</button>
            </form>
        @endif
    </div>

    <div class="card">
        <h2>Stripe events</h2>
        @if ($events->isEmpty())
            <p class="muted">No Stripe events recorded yet.</p>
        @else
            <table>
                <tr><th>Event</th><th>Amount</th><th>Status</th><th>When</th></tr>
                @foreach ($events as $event)
                    <tr>
                        <td>{{ $event->stripe_event_type }}</td>
                        <td>{{ $event->amount === null ? '—' : '$'.number_format($event->amount / 100, 2) }}</td>
                        <td>{{ $event->status }}</td>
                        <td>{{ $event->created_at->format('Y-m-d H:i') }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>
@endsection
