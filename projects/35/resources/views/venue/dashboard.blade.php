@extends('layout')

@section('content')
    <h1>Venue dashboard: {{ $venue->name }}</h1>

    <p class="muted">Host email: {{ $venue->email }}</p>
    <p class="muted">Subscription: {{ $subscription ? $subscription->status : 'none' }}</p>

    @if($subscription and $subscription->status === 'past_due')
        <p class="flash flash-error">Payment is past due. The featured badge stays for the grace period, then it is removed.</p>
    @endif

    @foreach($places as $place)
        <article class="place{{ $place->isFeatured() ? ' place-featured' : '' }}">
            <div class="place-head">
                <h2><a href="{{ route('places.show', $place) }}">{{ $place->name }}</a></h2>
                @if($place->isFeatured())<span class="badge">Featured</span>@endif
            </div>
            <p class="meta">{{ $place->type }} &middot; {{ $place->cost }} &middot; {{ $place->time }} &middot; {{ $place->distance_miles }} mi</p>
            <p class="joins">{{ $place->joinCount() }} joining</p>
            <p class="weekly">Weekly line: {{ $place->weeklyLine() ?? 'not set' }}</p>
            <a class="button button-quiet" href="{{ route('venue.editor', $place) }}">Edit listing</a>
        </article>
    @endforeach

    <p><a class="button button-quiet" href="{{ route('billing') }}">Billing</a></p>
@endsection
