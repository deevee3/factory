@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
    <div class="card">
        <h2>Sign in to {{ config('theme.name') }}</h2>
        <p class="muted">
            Sign-in runs through Albert Pass — email, social login, magic links, and passkeys.
            No password is stored here. One Albert Pass account works across every factory app;
            this app only registers its own sign-in URL with it.
        </p>
        <div class="row" style="margin-top: 16px;">
            <a class="button" href="{{ route('auth.start') }}">Continue with Albert Pass</a>
            <a class="button secondary" href="{{ route('home') }}">Back to the landing page</a>
        </div>
        <p class="muted">Rooms are invite-only. After signing in you will need an invite code to open one.</p>
    </div>
@endsection
