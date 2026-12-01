@extends('layout')

@section('content')
    <article class="place-detail{{ $place->isFeatured() ? ' place-featured' : '' }}">
        <div class="place-head">
            <h1>{{ $place->name }}</h1>
            @if($place->isFeatured())
                <span class="badge">Featured</span>
            @endif
        </div>

        <p class="meta">
            {{ $place->type }} &middot; {{ $place->cost }} &middot; {{ $place->time }}
            &middot; {{ $place->distance_miles }} mi &middot; {{ $place->recurring }}
            &middot; {{ $place->neighborhood }}
        </p>

        @if($place->description)
            <p class="desc">{{ $place->description }}</p>
        @endif

        @if($place->isFeatured())
            <p class="weekly">{{ $place->weeklyLine() ?? 'This week: same time as always.' }}</p>
        @endif

        <p class="joins">{{ $place->joinCount() }} joining</p>

        @if(auth()->check())
            <div class="rsvp-box">
                @if($rsvp and $rsvp->isJoined())
                    <p class="status">You are on the list{{ $rsvp->bring_friend ? ', bringing a friend' : '' }}.</p>

                    <form action="{{ route('places.bring-friend', $place) }}" method="post" class="inline-form">
                        {{ csrf_token() }}
                        <input type="hidden" name="bring_friend" value="{{ $rsvp->bring_friend ? '0' : '1' }}">
                        <button type="submit" class="button button-quiet">
                            {{ $rsvp->bring_friend ? 'No, just me' : 'Bring a friend' }}
                        </button>
                    </form>

                    <form action="{{ route('places.cancel-rsvp', $place) }}" method="post" class="inline-form">
                        {{ csrf_token() }}
                        <button type="submit" class="button button-danger">Cancel RSVP</button>
                    </form>
                @else
                    <form action="{{ route('places.rsvp', $place) }}" method="post" class="inline-form">
                        {{ csrf_token() }}
                        <label>
                            <input type="checkbox" name="bring_friend" value="1">
                            Bring a friend
                        </label>
                        <button type="submit" class="button">Join</button>
                    </form>
                @endif
            </div>
        @else
            <p class="muted">Sign in to join this place.</p>
            <a class="button" href="{{ route('auth.start') }}">Sign in</a>
        @endif

        @if(auth()->check() and $place->venues()->where('email', auth()->user()->email)->exists())
            <p class="muted">You host this venue. <a href="{{ route('venue.editor', $place) }}">Edit the listing</a>.</p>
        @endif
    </article>
@endsection
