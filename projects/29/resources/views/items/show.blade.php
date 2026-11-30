@extends('layouts.app')

@section('title', $item->name)

@section('content')
    <h1>{{ $item->name }}</h1>
    <p class="muted">{{ $item->neighborhood->name }} · {{ $item->location }}</p>

    <div class="card">
        <h2>Why it only works here</h2>
        <p>{{ $item->why_only_works_here }}</p>
        @if ($matchedTerms)
            <p class="muted">Local-only rule matched on: {{ implode(', ', $matchedTerms) }}</p>
        @endif
    </div>

    @if ($item->isFeatured())
        <div class="card">
            <h2>@include('partials.featured-badge') {{ $item->neighborhood->name }}</h2>
            @if ($item->featured_story)
                <p>{{ $item->featured_story }}</p>
            @else
                <p class="muted">This listing is paid for but has no featured story yet.</p>
            @endif
            @if ($item->featured_until)
                <p class="muted">Featured until {{ $item->featured_until->toDateString() }}.</p>
            @endif
        </div>
    @endif

    <div class="row">
        @auth
            <form class="inline" method="POST" action="{{ route('items.save', $item) }}">
                @csrf
                <button type="submit" class="button">Save</button>
            </form>
        @else
            <a class="button secondary" href="{{ route('login') }}">Sign in to save</a>
        @endauth

        <a class="button secondary" href="{{ $item->mapsUrl() }}" rel="noopener noreferrer">Visit on Google Maps</a>
    </div>

    <p class="muted">No share link here — this item only makes sense on this street.</p>
@endsection
