@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
    <div class="card">
        <h2>Sign in to {{ config('theme.name') }}</h2>
        <p class="muted">
            Sign-in is handled by Albert Pass (WorkOS AuthKit) — the one WorkOS
            application every factory app shares. Email, social login, magic
            links, passkeys, and SSO all work; there is no password stored here.
        </p>
        @if (request('prompt') || session('prompt'))
            <p class="muted">Your prompt is kept: it is used for your first draw after signing in.</p>
        @endif
        <div class="row" style="margin-top: 16px;">
            <a class="button" href="{{ route('auth.start', ['prompt' => request('prompt', session('prompt', ''))]) }}">Continue with Albert Pass</a>
            <a class="button secondary" href="{{ route('home') }}">Back to home</a>
        </div>
    </div>
@endsection
