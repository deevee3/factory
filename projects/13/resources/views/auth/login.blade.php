@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
    <div class="card">
        <h1>Sign in to {{ config('theme.name') }}</h1>
        <p class="muted">Sign-in runs through the shared Albert Pass WorkOS application — one WorkOS app for every factory app, no local passwords.</p>

        <div class="row" style="margin-top: 14px;">
            <a class="button" href="{{ route('auth.start') }}">Sign in with Albert Pass</a>
            <a class="button secondary" href="{{ route('sample') }}">View the sample audit first</a>
        </div>
    </div>
@endsection
