@extends('layout')

@section('content')
    <h1>Claim a venue</h1>
    <p class="muted">Run a recurring third place? Claim it here. A factory admin approves claims.</p>

    <form action="{{ route('venue.claim.store') }}" method="post" class="form">
        {{ csrf_token() }}

        <label>Venue name <input type="text" name="venue_name" required></label>
        <label>Host email <input type="email" name="email" required></label>
        <label>Matching place
            <select name="place_id">
                <option value="">New place (not listed yet)</option>
                @foreach($places as $place)
                    <option value="{{ $place->id }}">{{ $place->name }}</option>
                @endforeach
            </select>
        </label>

        <button type="submit" class="button">Submit claim</button>
    </form>

    @if($requests->isNotEmpty())
        <h2>Claims in review</h2>
        <ul class="claims">
            @foreach($requests as $claim)
                <li>{{ $claim->venue_name }} ({{ $claim->email }}) &mdash; {{ $claim->status }}</li>
            @endforeach
        </ul>
    @endif
@endsection
