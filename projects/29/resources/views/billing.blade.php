@extends('layouts.app')

@section('title', 'Billing')

@section('content')
    <h1>Billing</h1>

    <div class="card">
        <h2>Plans</h2>
        <p><strong>Free</strong> — browse the directory, save items, submit a listing for review.</p>
        <p><strong>Featured Listing — {{ $priceLabel }}</strong> — your listing sits above the free
            items with a "why it only works here" story. Each featured item has its own Stripe
            subscription.</p>

        @if (! $billingConfigured)
            <p><strong>Stripe isn't set up for this app yet.</strong></p>
            <p class="muted">Put this app's own Stripe keys and Price ID in <code>.env</code>
                (STRIPE_KEY, STRIPE_SECRET, STRIPE_WEBHOOK_SECRET, STRIPE_PRICE_FEATURED_LISTING)
                and point the webhook at <code>{{ config('app.url') }}/stripe/webhook</code>.
                Subscribe stays off until then, so nothing breaks.</p>
        @endif
    </div>

    <div class="card">
        <h2>Feature a listing</h2>
        @if ($billingConfigured)
            <form method="POST" action="{{ route('billing.subscribe') }}">
                @csrf
                <label for="item_id">Listing to feature</label>
                <select id="item_id" name="item_id" required>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}">{{ $item->name }} — {{ $item->neighborhood->name }}</option>
                    @endforeach
                </select>
                <div class="row" style="margin-top: 12px;">
                    <button type="submit" class="button">Subscribe — {{ $priceLabel }}</button>
                </div>
            </form>
        @else
            <p class="muted">Checkout is disabled while the Stripe keys are placeholders.</p>
        @endif
    </div>

    @if ($listings->count())
        @foreach ($listings as $listing)
            <div class="card">
                <h2>
                    @if ($listing->isLive())
                        @include('partials.featured-badge')
                    @endif
                    {{ $listing->item->name }}
                </h2>
                <p class="muted">
                    Stripe status: {{ $listing->status }}
                    @if ($listing->featured_until)
                        · until {{ $listing->featured_until->toDateString() }}
                    @endif
                </p>
                <div class="row" style="margin-top: 12px;">
                    @if ($billingConfigured)
                        <form class="inline" method="POST" action="{{ route('billing.portal') }}">
                            @csrf
                            <button type="submit" class="button secondary">Manage billing</button>
                        </form>
                    @endif
                    @if (! in_array($listing->status, ['cancelled', 'cancelled_at_period_end'], true))
                        <form class="inline" method="POST" action="{{ route('billing.cancel') }}"
                              onsubmit="return confirm('Cancel this featured listing at the end of the billing period?');">
                            @csrf
                            <input type="hidden" name="listing_id" value="{{ $listing->id }}">
                            <button type="submit" class="button danger">Cancel at period end</button>
                        </form>
                    @endif
                    <a class="button secondary" href="{{ route('business') }}">Edit featured story</a>
                </div>
            </div>
        @endforeach
    @else
        <div class="card">
            <p class="muted">No featured listings yet.</p>
        </div>
    @endif

    <div class="card">
        <h2>Invoice history</h2>
        @if ($invoices)
            @foreach ($invoices as $invoice)
                <p>{{ $invoice->id }} — {{ $invoice->amount }} {{ strtoupper($invoice->currency) }} — {{ $invoice->created_at->toDateString() }}</p>
            @endforeach
        @else
            <p class="muted">No invoices yet. Invoice history appears once Stripe has charged a subscription.</p>
        @endif
    </div>
@endsection
