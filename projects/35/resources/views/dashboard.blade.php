@extends('layout')

@section('content')
    <h1>My dashboard</h1>
    <p class="muted">Signed in as {{ auth()->user()->display_name ?: auth()->user()->email }}</p>

    <section class="places">
        @foreach($places as $place)
            <article class="place{{ $place->isFeatured() ? ' place-featured' : '' }}">
                <div class="place-head">
                    <h3><a href="{{ route('places.show', $place) }}">{{ $place->name }}</a></h3>
                    @if($place->isFeatured())<span class="badge">Featured</span>@endif
                </div>
                <p class="meta">
                    {{ $place->type }} &middot; {{ $place->cost }} &middot; {{ $place->time }}
                    &middot; {{ $place->distance_miles }} mi
                </p>
                <p class="joins">{{ $place->joinCount() }} joining</p>
                @if($rsvpsByPlace[$place->id] ?? null)
                    <p class="status">
                        Your RSVP: {{ $rsvpsByPlace[$place->id]->status }}
                        {{ $rsvpsByPlace[$place->id]->bring_friend ? ' &middot; bringing a friend' : '' }}
                    </p>
                @endif
            </article>
        @endforeach
    </section>

    @if($venue)
        <section class="venue-summary">
            <h2>Venue: {{ $venue->name }}</h2>
            <p class="muted">Subscription status: {{ $venue->currentSubscription()?->status ?? 'none' }}</p>
            <a class="button button-quiet" href="{{ route('venue.dashboard') }}">Venue dashboard</a>
        </section>
    @else
        <p class="muted">You do not host a venue yet. <a href="{{ route('venue.claim') }}">Claim a place</a>.</p>
    @endif
@endsection
