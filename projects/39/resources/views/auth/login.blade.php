@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
    <div class="card">
        <h2>Sign in to {{ config('theme.name') }}</h2>
        <p class="muted">Sign-in is handled by Albert Pass — email, social login, magic links, passkeys and SSO. No password is stored here. Sessions, history and settings need a signed-in account.</p>
        <div class="row" style="margin-top: 16px;">
            <a class="button" href="{{ route('auth.start') }}">Continue with Albert Pass</a>
            <a class="button secondary" href="{{ route('home') }}">Back to the landing page</a>
        </div>
    </div>
@endsection
