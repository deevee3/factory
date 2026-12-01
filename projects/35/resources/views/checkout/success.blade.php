@extends('layout')

@section('content')
    <h1>Subscription confirmed</h1>

    @if($venue)
        <p>Venue: <strong>{{ $venue->name }}</strong></p>
        <p>App status: <strong>{{ $subscription ? $subscription->status : 'active' }}</strong></p>
        <p class="muted">The featured badge and weekly line are applied by the Stripe webhook.</p>
        <p><a class="button" href="{{ route('venue.dashboard') }}">Go to the venue dashboard</a></p>
    @else
        <p class="muted">Stripe confirmed the payment, but no venue is linked to this account yet. Claim a place first.</p>
    @endif

    @if($sessionId)
        <p class="muted">Stripe checkout session: {{ $sessionId }}</p>
    @endif
@endsection
