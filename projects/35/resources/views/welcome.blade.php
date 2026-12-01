@extends('layout')

@section('content')
    <section class="hero">
        <h1>{{ config('theme.name') }}</h1>
        <p>{{ config('theme.tagline') }}</p>
        <p class="muted">Same place, same time, every week. No accounts to chase, no feeds.</p>
    </section>

    <section class="filters" aria-label="Filters">
        @foreach($rules as $rule)
            <a class="chip" href="{{ route('places.index', ['filter' => $rule->keyword]) }}">{{ $rule->keyword }}</a>
        @endforeach
    </section>

    <section class="places">
        @foreach($places as $place)
            @include('partials/place-card')
        @endforeach
    </section>
@endsection
