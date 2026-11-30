@extends('layouts.app')

@section('title', 'Not allowed')

@section('content')
    <div class="card">
        <h2>You cannot sign off this deliverable</h2>
        <p class="muted">A human sign-off requires a named reviewer whose deliverable Stripe has marked paid. Either the payment is unpaid or failed, or the deliverable is not assigned to you as an active reviewer.</p>
        <p><a href="{{ route('dashboard') }}">Back to the dashboard</a></p>
    </div>
@endsection
