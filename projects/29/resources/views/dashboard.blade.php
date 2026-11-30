@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <h1>Welcome back, {{ $user->name }}</h1>
    <p class="muted">{{ $user->email }} · plan: {{ $user->role === 'business' ? 'Featured Listing (paid)' : 'Free' }}</p>

    <div class="card">
        <h2>Featured listings</h2>
        @if ($featuredItems->count())
            @foreach ($featuredItems as $item)
                <p>
                    @include('partials.featured-badge')
                    <a href="{{ route('items.show', $item) }}">{{ $item->name }}</a>
                    <span class="muted">— {{ $item->neighborhood->name }}</span>
                </p>
            @endforeach
        @else
            <p class="muted">Nothing is featured yet. Feature one of your listings from
                <a href="{{ route('billing') }}">Billing</a>.</p>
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
    </div>

    <div class="card">
        <h2>Saved by you</h2>
        @if ($saves->count())
            @foreach ($saves as $save)
                <p>
                    <a href="{{ route('items.show', $save->item) }}">{{ $save->item->name }}</a>
                    <span class="muted">— saved {{ $save->created_at->toDateString() }}</span>
                </p>
            @endforeach
            <p><a href="{{ route('saved') }}">Open your saved list</a></p>
        @else
            <p class="muted">You have not saved anything yet. Open an item and hit Save.</p>
        @endif
    </div>

    <div class="card">
        <h2>Local-only in Cincinnati</h2>
        @foreach ($items as $item)
            <p>
                <a href="{{ route('items.show', $item) }}">{{ $item->name }}</a>
                <span class="muted">— {{ $item->neighborhood->name }}</span>
            </p>
        @endforeach
        <div class="row" style="margin-top: 14px;">
            <a class="button" href="{{ route('listings.create') }}">Submit a local-only item</a>
            <a class="button secondary" href="{{ route('business') }}">My business</a>
        </div>
    </div>

    <div class="card">
        <h2>Your submissions</h2>
        @if ($submissions->count())
            @foreach ($submissions as $submission)
                <p>
                    {{ $submission->item->name }}
                    <span class="badge pending">{{ $submission->reviewer_status }}</span>
                </p>
            @endforeach
        @else
            <p class="muted">No submissions yet.</p>
        @endif
    </div>
@endsection
