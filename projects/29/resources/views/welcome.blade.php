@extends('layouts.app')

@section('content')
    <h1>Only here. Not a franchise.</h1>
    <p class="muted">
        {{ config('theme.name') }} lists the places, rituals, and events that only work in a specific
        Cincinnati neighborhood — the block, the street, the crowd. If it can be copied somewhere else,
        it is not here.
    </p>

    <div class="card">
        <h2>The local-only rule</h2>
        <p>An item is listed only if it:</p>
        <ul>
            <li>is tied to a specific Cincinnati place, team, neighborhood, event, or habit;</li>
            <li>cannot be delivered, franchised, or copied in another city without losing its meaning;</li>
            <li>has a concrete location or neighborhood anchor.</li>
        </ul>
        <p class="muted">The rule is read from the app's rule tables, not written into this page.</p>
    </div>

    <div class="card">
        <h2>Featured listings</h2>
        @if ($featuredItems->count())
            @foreach ($featuredItems as $item)
                <p>
                    @include('partials.featured-badge')
                    <a href="{{ route('items.show', $item) }}">{{ $item->name }}</a>
                    <span class="muted">— {{ $item->neighborhood->name }}</span>
                </p>
                @if ($item->featured_story)
                    <p class="muted">{{ $item->featured_story }}</p>
                @endif
            @endforeach
        @else
            <p class="muted">
                No featured listings yet. Featured placement comes from a paid Stripe subscription
                ($25/mo per listing) — <a href="{{ route('login') }}">sign in</a> and feature one.
            </p>
        @endif
    </div>

    <div class="card">
        <h2>Pick a neighborhood</h2>
        <div class="row">
            @foreach ($neighborhoods as $neighborhood)
                <a class="button secondary" href="{{ route('directory', ['neighborhood' => $neighborhood->slug]) }}">
                    {{ $neighborhood->name }}
                </a>
            @endforeach
        </div>
        <p class="muted" style="margin-top: 10px;">
            <a href="{{ route('directory') }}">Browse the whole directory</a>
        </p>
    </div>

    <div class="card">
        <h2>Local-only right now</h2>
        @foreach ($items as $item)
            <p>
                <a href="{{ route('items.show', $item) }}">{{ $item->name }}</a>
                <span class="muted">— {{ $item->location }}</span>
            </p>
        @endforeach
        <div class="row" style="margin-top: 16px;">
            @auth
                <a class="button" href="{{ route('dashboard') }}">Go to your dashboard</a>
                <a class="button secondary" href="{{ route('listings.create') }}">Submit a local-only item</a>
            @else
                <a class="button" href="{{ route('login') }}">Sign in with Albert Pass</a>
            @endauth
        </div>
    </div>
@endsection
