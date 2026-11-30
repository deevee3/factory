@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
    <div class="card">
        <h2>Sign in to {{ config('theme.name') }}</h2>
        <p class="muted">
            Sign-in runs through Albert Pass (WorkOS AuthKit): email, social login, magic links,
            passkeys and SSO. {{ config('theme.name') }} uses the shared Albert Pass application and
            registers only its own callback URL — there is no separate login for this app and no
            password stored here.
        </p>
        <div class="row" style="margin-top: 16px;">
            <a class="button" href="{{ route('auth.start') }}">Sign in with Albert Pass</a>
            <a class="button secondary" href="{{ route('home') }}">Back to the dock</a>
        </div>
        <p class="muted">
            First sign-in creates your Harbor Lobster Co-op profile and the default season dates.
        </p>
    </div>
@endsection
