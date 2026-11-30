@extends('layouts.app')

@section('title', 'Business listing')

@section('content')
    <div class="card">
        <h2>Feature your business</h2>
        <p class="muted">One physical action your customers can do, featured in the feed for one week. $25/mo through Stripe.</p>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('listing.store') }}">
            @csrf
            <label for="business_name">Business name</label>
            <input type="text" id="business_name" name="business_name" value="{{ $listing->business_name ?? '' }}">

            <label for="neighborhood">Neighborhood</label>
            <input type="text" id="neighborhood" name="neighborhood" value="{{ $listing->neighborhood ?? 'Over-the-Rhine' }}">

            <label for="action_text">The action</label>
            <textarea id="action_text" name="action_text">{{ $listing->action_text ?? '' }}</textarea>

            <label for="proof_type">Proof type</label>
            <select id="proof_type" name="proof_type">
                @foreach (['timestamp', 'note', 'photo'] as $type)
                    <option value="{{ $type }}" {{ ($listing->proof_type ?? 'note') === $type ? 'selected' : '' }}>{{ $type }}</option>
                @endforeach
            </select>

            <label for="nearby_place">Nearby place</label>
            <input type="text" id="nearby_place" name="nearby_place" value="{{ $listing->nearby_place ?? '' }}">

            <label for="promo_code">Promo code for the pack (optional)</label>
            <input type="text" id="promo_code" name="promo_code" value="{{ $listing->promo_code ?? '' }}">

            <label for="start_date">Featured from</label>
            <input type="date" id="start_date" name="start_date" value="{{ $listing?->start_date?->format('Y-m-d') ?? now()->toDateString() }}">

            <label for="end_date">Featured through</label>
            <input type="date" id="end_date" name="end_date" value="{{ $listing?->end_date?->format('Y-m-d') ?? now()->addDays(7)->toDateString() }}">

            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Pay and feature</button>
            </div>
            <p class="muted">This saves a draft listing and opens Stripe Checkout. Once the subscription is paid, the Stripe webhook makes the listing active for the dates above.</p>
        </form>
    </div>
@endsection
