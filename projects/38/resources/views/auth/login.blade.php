@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
    <div class="card">
        <h2>Sign in to {{ config('theme.name') }}</h2>
        <p class="muted">
            Sign-in is handled by Albert Pass by Glenride (WorkOS AuthKit): email, social
            login, magic links, passkeys, and SSO. One WorkOS application is shared by every
            factory app; this app registers only its own redirect URL under it. No password
            is stored here.
        </p>
        <div class="row" style="margin-top: 16px;">
            <a class="button" href="{{ route('auth.start') }}">Continue with Albert Pass</a>
            <a class="button secondary" href="{{ route('home') }}">Back to the ledger</a>
        </div>
    </div>
@endsection
