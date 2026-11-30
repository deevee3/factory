@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
    <div class="card">
        <h2>Sign in to Handmark</h2>
        <p class="muted">Sign-in runs through WorkOS AuthKit and the shared Albert Pass WorkOS application — one WorkOS application for every factory app, so there is no separate Handmark login and no password stored here.</p>
        <div class="row" style="margin-top: 16px;">
            <a class="button" href="{{ route('auth.start') }}">Continue with Albert Pass</a>
            <a class="button secondary" href="{{ route('marketplace') }}">Browse the marketplace first</a>
        </div>
    </div>
@endsection
