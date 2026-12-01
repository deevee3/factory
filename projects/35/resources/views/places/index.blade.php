@extends('layout')

@section('content')
    <h1>Places near {{ config('thirdplace.neighborhood') }}</h1>

    <section class="filters" aria-label="Filters">
        <a class="chip{{ ! $selected ? ' chip-active' : '' }}" href="{{ route('places.index') }}">All</a>
        @foreach($rules as $rule)
            <a class="chip{{ $selected && $selected->keyword === $rule->keyword ? ' chip-active' : '' }}"
               href="{{ route('places.index', ['filter' => $rule->keyword]) }}">{{ $rule->keyword }}</a>
        @endforeach
    </section>

    @if($selected)
        <p class="muted">Filter: <strong>{{ $selected->keyword }}</strong> ({{ $selected->filter_type }} = {{ $selected->filter_value }})</p>
    @endif

    <section class="places">
        @if($places->isEmpty())
            <p class="empty">No places match that filter yet. Try another one.</p>
        @else
            @foreach($places as $place)
                @include('partials/place-card')
            @endforeach
        @endif
    </section>
@endsection
