@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
    <div class="card">
        <h2>Sign in to {{ config('theme.name') }}</h2>
        <p class="muted">Sign-in is handled by Albert Pass (WorkOS AuthKit) — email, social login, magic links,
            passkeys and SSO. No password is stored here.</p>
        <div class="row" style="margin-top: 16px;">
            <a class="button" href="{{ route('auth.start') }}">Continue with Albert Pass</a>
            <a class="button secondary" href="{{ route('home') }}">Back to home</a>
        </div>
        @if (! $configured)
            <p class="muted">Sign-in is not configured yet: put the shared Albert Pass
                <span class="mono">WORKOS_CLIENT_ID</span> and <span class="mono">WORKOS_API_KEY</span>
                in <span class="mono">.env</span>, and register <span class="mono">{{ config('workos.redirect_url') }}</span>
                as this app's callback URL under Albert Pass.</p>
        @endif
    </div>
@endsection
