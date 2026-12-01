@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
    <div class="card">
        <h1>Sign in</h1>
        <p class="muted">
            Clear Plate uses the shared Albert Pass sign-in (WorkOS AuthKit).
            There is no separate Clear Plate account and no password to
            remember.
        </p>
        <div class="row" style="margin-top: 14px;">
            <a class="button" href="{{ route('auth.start') }}">Sign in with Albert Pass</a>
            <a class="button secondary" href="{{ route('home') }}">Back to the landing page</a>
        </div>
        <p class="note">
            New here? Your profile is created the first time you sign in, and
            your plan starts free.
        </p>
    </div>
@endsection
