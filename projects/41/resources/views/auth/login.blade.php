@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
    <div class="card">
        <h2>Sign in to {{ config('theme.name') }}</h2>
        <p class="muted">Sign-in goes through the shared Albert Pass WorkOS application — email, social login, magic
            links, passkeys, and SSO. This app registers only its own callback URL under Albert Pass; there is no
            separate WorkOS client ID or API key, and no password stored here.</p>
        <div class="row" style="margin-top: 16px;">
            <a class="button" href="{{ route('auth.start') }}">Continue with Albert Pass</a>
            <a class="button secondary" href="{{ route('home') }}">Back to the calculator</a>
        </div>
    </div>
@endsection
