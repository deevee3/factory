<article class="place{{ $place->isFeatured() ? ' place-featured' : '' }}">
    <div class="place-head">
        <h3><a href="{{ route('places.show', $place) }}">{{ $place->name }}</a></h3>
        @if($place->isFeatured())
            <span class="badge">Featured</span>
        @endif
    </div>

    <p class="meta">
        {{ $place->type }} &middot; {{ $place->cost }} &middot; {{ $place->time }}
        &middot; {{ $place->distance_miles }} mi &middot; {{ $place->recurring }}
    </p>

    @if($place->description)
        <p class="desc">{{ $place->description }}</p>
    @endif

    @if($place->isFeatured())
        <p class="weekly">{{ $place->weeklyLine() ?? 'Happens every week &mdash; see the listing for the weekly line.' }}</p>
    @endif

    <p class="joins">{{ $place->joinCount() }} joining</p>

    <div class="place-actions">
        <a class="button button-quiet" href="{{ route('places.show', $place) }}">Details</a>

        @if(auth()->check())
            <form action="{{ route('places.rsvp', $place) }}" method="post" class="inline-form">
                {{ csrf_token() }}
                <button type="submit" class="button">Join</button>
            </form>
        @else
            <button type="button" class="button button-disabled" disabled>Join</button>
            <span class="muted">Sign in to join</span>
        @endif
    </div>
</article>
