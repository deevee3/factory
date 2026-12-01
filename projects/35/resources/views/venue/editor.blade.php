@extends('layout')

@section('content')
    <h1>Edit listing: {{ $place->name }}</h1>

    <form action="{{ route('venue.listings.update', $place) }}" method="post" class="form">
        {{ csrf_token() }}

        <label>Name <input type="text" name="name" value="{{ $place->name }}" required></label>
        <label>Type <input type="text" name="type" value="{{ $place->type }}" required></label>
        <label>Cost <input type="text" name="cost" value="{{ $place->cost }}" required></label>
        <label>Time <input type="text" name="time" value="{{ $place->time }}" required></label>
        <label>Distance (miles) <input type="number" name="distance_miles" step="0.1" min="0" max="10" value="{{ $place->distance_miles }}" required></label>
        <label>Recurring
            <select name="recurring">
                @foreach(config('thirdplace.recurring_values') as $value)
                    <option value="{{ $value }}"{{ $place->recurring === $value ? ' selected' : '' }}>{{ $value }}</option>
                @endforeach
            </select>
        </label>
        <label>Neighborhood <input type="text" name="neighborhood" value="{{ $place->neighborhood }}"></label>
        <label>Description <textarea name="description" rows="4">{{ $place->description }}</textarea></label>

        <label>
            <input type="checkbox" name="featured" value="1"{{ $place->featured ? ' checked' : '' }}>
            Featured
        </label>
        <label>Weekly "what's on" line
            <input type="text" name="weekly_line" value="{{ $place->weeklyLine() }}">
        </label>

        <button type="submit" class="button">Save</button>
    </form>

    @if(! $subscription or ! $subscription->countsAsPaid())
        <p class="muted">Featured is only available with an active subscription ({{ $subscription ? $subscription->status : 'none' }}).</p>
    @endif
@endsection
