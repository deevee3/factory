@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
    <div class="card">
        <h2>Sign in to {{ config('theme.name') }}</h2>
        <p class="muted">
            Sign-in runs through Albert Pass (WorkOS AuthKit) — email, social login, magic links,
            passkeys, and SSO. Every factory app shares the same Albert Pass sign-in; this app
            only registers its own callback URL. No password is stored here.
        </p>
        <div class="row" style="margin-top: 16px;">
            <a class="button" href="{{ route('auth.start') }}">Continue with Albert Pass</a>
            <a class="button secondary" href="{{ route('home') }}">Back to home</a>
        </div>
    </div>
@endsection
