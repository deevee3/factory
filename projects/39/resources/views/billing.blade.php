@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <div class="card">
        <h2>Plans</h2>
        <table>
            <thead>
                <tr>
                    <th>Plan</th>
                    <th>Price</th>
                    <th>What it unlocks</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Free</td>
                    <td>$0</td>
                    <td>Focus sessions, distraction logging, history, settings</td>
                </tr>
                <tr>
                    <td>Finish-a-book pack</td>
                    <td>$19 one-time</td>
                    <td>7-day pack templates, pack sessions, CSV export of history</td>
                </tr>
            </tbody>
        </table>
        <p class="muted">There is no recurring plan — nothing to cancel. A refund is the only way back, and it revokes pack access while keeping your saved sessions.</p>
    </div>

    <div class="card">
        <h2>Pack status</h2>
        @if ($user->hasPack())
            <p><span class="badge">Pack unlocked</span></p>
            <p class="muted"><a href="{{ route('pack') }}">Open the pack templates</a> · <a href="{{ route('history.export') }}">Export your history</a></p>
        @else
            <p class="muted">Pack not bought yet. Free features work now.</p>
            @if ($billingConfigured)
                <form method="POST" action="{{ route('billing.buy') }}">
                    @csrf
                    <div class="row" style="margin-top: 12px;">
                        <button type="submit" class="button ember">Buy the pack — $19</button>
                    </div>
                </form>
            @else
                <p><strong>Billing isn't set up yet.</strong></p>
                <p class="muted">Add real Stripe keys and the pack Price ID to this app's <code>.env</code> (STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET, STRIPE_PRICE_PACK) and point the Stripe webhook at <code>/stripe/webhook</code>. Until then, checkout stays off instead of failing.</p>
            @endif
        @endif
    </div>

    @if ($purchases->count())
        <div class="card">
            <h2>Receipts</h2>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Stripe payment</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($purchases as $purchase)
                        <tr>
                            <td>{{ $purchase->purchased_at?->toDateString() ?? '—' }}</td>
                            <td>${{ number_format($purchase->amount_cents / 100, 2) }}</td>
                            <td>
                                @if ($purchase->status === 'paid')
                                    <span class="badge">paid</span>
                                @elseif ($purchase->status === 'refunded')
                                    <span class="badge plain">refunded {{ $purchase->refunded_at?->toDateString() }}</span>
                                @elseif ($purchase->status === 'failed')
                                    <span class="badge ember">failed</span>
                                @else
                                    <span class="badge plain">pending</span>
                                @endif
                            </td>
                            <td class="muted">{{ $purchase->stripe_payment_intent_id ?? 'awaiting Stripe webhook' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
