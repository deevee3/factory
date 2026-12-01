@extends('layouts.app')

@section('title', 'Rate review')

@section('content')
    <h1>Rate review</h1>
    <p class="muted"><span class="number">$126</span> for one hour: your rate, your rates, and what
        to change, reviewed line by line.</p>

    @if ($review)
        <div class="card">
            <h2>Your booking</h2>
            <p>Status: <span class="badge {{ $review->status }}">{{ $review->status }}</span></p>
            <p class="mono">
                {{ $review->slot ? $review->slot->date->format('Y-m-d').' '.$review->slot->time : 'No slot assigned' }}
            </p>
            @if ($review->notes)
                <p class="muted">{{ $review->notes }}</p>
            @endif
        </div>
    @endif

    <div class="card">
        <h2>Open slots</h2>
        @if ($slots->count())
            <form method="POST" action="{{ route('review.book') }}">
                @csrf
                <label for="slot_id">Pick a slot</label>
                <select id="slot_id" name="slot_id">
                    @foreach ($slots as $slot)
                        <option value="{{ $slot->id }}">{{ $slot->date->format('Y-m-d') }} at {{ $slot->time }}</option>
                    @endforeach
                </select>
                <div class="row" style="margin-top: 14px;">
                    <button type="submit" class="button" @if (! $configured) disabled @endif>Pay $126 and book</button>
                </div>
            </form>
            @if (! $configured)
                <p class="muted">Stripe is not configured yet, so checkout stays off. Set
                    <span class="mono">STRIPE_PRICE_RATE_REVIEW</span> in .env.</p>
            @endif
        @else
            <p class="muted">No open slots right now. All three seeded slots are booked or closed.</p>
        @endif
    </div>
@endsection
