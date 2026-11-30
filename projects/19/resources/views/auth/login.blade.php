@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
    <div class="card">
        <h2>Sign in to {{ config('theme.name') }}</h2>
        <p class="muted">Sign-in runs through WorkOS AuthKit on the shared Albert Pass application — email, social login, magic links, passkeys, and SSO. This app has no password of its own and no WorkOS application of its own.</p>
        <div class="row" style="margin-top: 16px;">
            <a class="button" href="{{ route('auth.start') }}">Continue with Albert Pass</a>
            <a class="button secondary" href="{{ route('home') }}">Back to home</a>
        </div>
        <p class="muted">Reviewers land in the review queue; everyone else lands on the dashboard.</p>
    </div>
@endsection
