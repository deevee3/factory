@extends('layouts.app')

@section('title', 'Business dashboard')

@section('content')
    <h1>My business</h1>

    @if ($businesses->count())
        @foreach ($businesses as $business)
            <div class="card">
                <h2>{{ $business->name }}</h2>
                <p class="muted">{{ $business->contact_email }} · status: {{ $business->status }}</p>
            </div>
        @endforeach
    @else
        <div class="card">
            <p>You do not have a business record yet.</p>
            <p class="muted">A record is created when you submit a listing or claim a featured
                listing. <a href="{{ route('listings.create') }}">Submit a local-only item</a> to start.</p>
        </div>
    @endif

    @if ($listings->count())
        @foreach ($listings as $listing)
            <div class="card">
                <h2>
                    @if ($listing->isLive())
                        @include('partials.featured-badge')
                    @endif
                    <a href="{{ route('items.show', $listing->item) }}">{{ $listing->item->name }}</a>
                </h2>
                <p class="muted">
                    Stripe status: {{ $listing->status }}
                    @if ($listing->stripe_subscription_id)
                        · subscription {{ $listing->stripe_subscription_id }}
                    @endif
                    @if ($listing->featured_until)
                        · featured until {{ $listing->featured_until->toDateString() }}
                    @endif
                </p>

                <form method="POST" action="{{ route('business.story', $listing) }}">
                    @csrf
                    @method('PUT')
                    <label for="featured_story-{{ $listing->id }}">Featured story</label>
                    <textarea id="featured_story-{{ $listing->id }}" name="featured_story" maxlength="2000">{{ old('featured_story', $listing->featured_story) }}</textarea>
                    <div class="row" style="margin-top: 12px;">
                        <button type="submit" class="button">Save story</button>
                        <a class="button secondary" href="{{ route('billing') }}">Billing</a>
                    </div>
                </form>
            </div>
        @endforeach
    @else
        <div class="card">
            <p>No featured listings claimed yet.</p>
            <p class="muted">Pick a listing on <a href="{{ route('billing') }}">Billing</a> and subscribe
                for {{ \App\Services\StripeBilling::FEATURED_LISTING_PRICE }}.</p>
        </div>
    @endif

    @if ($submissions->count())
        <div class="card">
            <h2>My submissions</h2>
            @foreach ($submissions as $submission)
                <p>
                    <a href="{{ route('items.show', $submission->item) }}">{{ $submission->item->name }}</a>
                    <span class="badge pending">{{ $submission->reviewer_status }}</span>
                </p>
            @endforeach
        </div>
    @endif
@endsection
