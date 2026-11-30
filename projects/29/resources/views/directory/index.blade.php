@extends('layouts.app')

@section('title', 'Neighborhood directory')

@section('content')
    <h1>{{ $neighborhood ? $neighborhood->name : 'All of Cincinnati' }}</h1>
    <p class="muted">
        Every item here was checked against the local-only rule tables: it names a specific
        Cincinnati place and cannot be franchised somewhere else.
    </p>

    <div class="card">
        <h2>Filter by neighborhood</h2>
        <div class="row">
            @foreach ($neighborhoods as $option)
                <a class="button secondary" href="{{ route('directory', ['neighborhood' => $option->slug]) }}">
                    {{ $option->name }}
                </a>
            @endforeach
            <a class="button secondary" href="{{ route('directory') }}">All neighborhoods</a>
        </div>
    </div>

    @if ($items->count())
        @foreach ($items as $item)
            <div class="card">
                <h2>
                    @if ($item->isFeatured())
                        @include('partials.featured-badge')
                    @endif
                    <a href="{{ route('items.show', $item) }}">{{ $item->name }}</a>
                </h2>
                <p>{{ $item->location }} · {{ $item->neighborhood->name }}</p>
                <p class="muted">{{ $item->why_only_works_here }}</p>
            </div>
        @endforeach
    @else
        <div class="card">
            <p>No items in this neighborhood pass the local-only rule yet.</p>
            <p class="muted"><a href="{{ route('listings.create') }}">Submit one</a> — it is reviewed
                against the rule tables before it appears.</p>
        </div>
    @endif
@endsection
